<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default'=>'array']);
    }

    private function setUpCart(int $stock=5): array
    {
        $category=Category::create(['name'=>'Checkout category','is_active'=>true]);
        $product=Product::create(['category_id'=>$category->id,'name'=>'Checkout desk','sku'=>'CHK-'.strtoupper(bin2hex(random_bytes(3))),'price'=>2500,'is_active'=>true]);
        Inventory::create(['product_id'=>$product->id,'quantity'=>$stock]);
        $token=bin2hex(random_bytes(32));
        $cart=Cart::create(['guest_token_hash'=>hash('sha256',$token),'expires_at'=>now()->addDays(30)]);
        $cart->items()->create(['product_id'=>$product->id,'quantity'=>2]);
        return [$token,$cart,$product];
    }

    private function details(): array
    {
        return ['full_name'=>'Taylor Desk','email'=>'taylor@example.test','phone'=>'+628123456789','shipping_address'=>'12 Workspace Street, Central District'];
    }

    public function test_guest_checkout_creates_pending_order_snapshots_payment_and_clears_only_active_cart(): void
    {
        [$token,$cart,$product]=$this->setUpCart();
        $other=Cart::create(['guest_token_hash'=>hash('sha256',bin2hex(random_bytes(32))),'expires_at'=>now()->addDays(30)]);
        $response=$this->postJson('/api/checkout',$this->details(),['X-Guest-Cart-Token'=>$token])->assertCreated();
        $response->assertJsonPath('data.order_status','pending_payment')->assertJsonPath('data.payment_status','pending')->assertJsonPath('data.subtotal','5000.00');
        $this->assertDatabaseHas('orders',['id'=>$response->json('data.id'),'customer_name'=>'Taylor Desk','customer_email'=>'taylor@example.test']);
        $this->assertDatabaseHas('order_items',['order_id'=>$response->json('data.id'),'product_name'=>'Checkout desk','sku'=>$product->sku,'unit_price'=>'2500.00','quantity'=>2]);
        $payment=\App\Models\Payment::where('order_id',$response->json('data.id'))->firstOrFail();
        $this->assertSame('pending',$payment->payment_status);
        $this->assertNull($payment->payment_method);
        $this->assertTrue($payment->expires_at->equalTo($payment->created_at->copy()->addMinutes(5)));
        $this->assertSame(0,$cart->items()->count());
        $this->assertDatabaseHas('carts',['id'=>$other->id]);
        $this->assertSame(5,Inventory::where('product_id',$product->id)->value('quantity'));
        $tokenValue=$response->json('data.tracking_token');
        $this->assertSame(64,strlen($tokenValue));
        $this->assertDatabaseHas('orders',['id'=>$response->json('data.id'),'tracking_token_hash'=>hash('sha256',$tokenValue)]);
    }

    public function test_checkout_requires_guest_cookie_valid_customer_and_available_stock(): void
    {
        [$token,$cart]=$this->setUpCart(1);
        $this->postJson('/api/checkout',$this->details())->assertStatus(410);
        $this->postJson('/api/checkout',array_merge($this->details(),['email'=>'bad']),['X-Guest-Cart-Token'=>$token])->assertUnprocessable();
        $this->postJson('/api/checkout',$this->details(),['X-Guest-Cart-Token'=>$token])->assertUnprocessable();
        $this->assertSame(1,$cart->items()->count());
    }

    public function test_retry_with_same_guest_cart_does_not_create_another_order_and_tracking_is_private(): void
    {
        [$token]=$this->setUpCart();
        $response=$this->postJson('/api/checkout',$this->details(),['X-Guest-Cart-Token'=>$token])->assertCreated();
        $tracking=$response->json('data.tracking_token');
        $retry=$this->postJson('/api/checkout',$this->details(),['X-Guest-Cart-Token'=>$token]);
        $this->assertSame(201,$retry->status(),$retry->getContent());
        $retry->assertJsonPath('data.id',$response->json('data.id'))->assertJsonPath('data.tracking_token',$tracking);
        $this->assertDatabaseCount('orders',1);
        $this->getJson('/api/orders/track/'.$tracking)->assertOk()->assertJsonMissingPath('data.customer_email')->assertJsonMissingPath('data.customer_phone')->assertJsonMissingPath('data.shipping_address');
        $this->getJson('/api/orders/track/'.str_repeat('a',64))->assertNotFound();
    }

    public function test_admin_order_endpoints_require_auth_and_reject_unpaid_processing(): void
    {
        $this->getJson('/api/admin/orders')->assertUnauthorized();
        [$token]=$this->setUpCart();
        $created=$this->postJson('/api/checkout',$this->details(),['X-Guest-Cart-Token'=>$token])->assertCreated();
        $user=User::factory()->create();$auth=['Authorization'=>'Bearer '.$user->createToken('test')->plainTextToken];
        $this->getJson('/api/admin/orders',$auth)->assertOk()->assertJsonPath('data.0.order_number',$created->json('data.order_number'));
        $id=$created->json('data.id');
        $this->patchJson('/api/admin/orders/'.$id.'/status',['order_status'=>'processing','payment_status'=>'paid'],$auth)->assertUnprocessable();
        $this->assertDatabaseHas('orders',['id'=>$id,'order_status'=>'pending_payment']);
        $this->patchJson('/api/admin/orders/'.$id.'/status',['order_status'=>'cancelled'],$auth)->assertUnprocessable();
        $this->assertDatabaseHas('orders',['id'=>$id,'order_status'=>'pending_payment']);
    }
}

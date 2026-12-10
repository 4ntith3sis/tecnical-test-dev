<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SimulatedPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp():void{parent::setUp();config(['cache.default'=>'array']);}

    private function checkout(int $stock=5):array
    {
        $category=Category::create(['name'=>'Payment category','is_active'=>true]);
        $product=Product::create(['category_id'=>$category->id,'name'=>'Payment desk','sku'=>'PAY-'.strtoupper(bin2hex(random_bytes(3))),'price'=>1000,'is_active'=>true]);
        Inventory::create(['product_id'=>$product->id,'quantity'=>$stock]);
        $token=bin2hex(random_bytes(32));$cart=Cart::create(['guest_token_hash'=>hash('sha256',$token),'expires_at'=>now()->addDays(1)]);
        $cart->items()->create(['product_id'=>$product->id,'quantity'=>2]);
        $response=$this->postJson('/api/checkout',['full_name'=>'Payment Guest','email'=>'payment@example.test','phone'=>'+628123456789','shipping_address'=>'12 Payment Street, Central District'],['X-Guest-Cart-Token'=>$token])->assertCreated();
        return [$response->json('data.id'),$response->json('data.tracking_token'),$product,$cart];
    }
    private function auth(string $token):array{return ['X-Order-Tracking-Token'=>$token];}

    public function test_guest_can_select_whitelisted_methods_and_confirm_once_with_atomic_stock_movement():void
    {
        [$id,$token,$product,$cart]=$this->checkout();$headers=$this->auth($token);
        $this->assertSame(0,$cart->items()->count(),'Items should leave the cart when the order is created.');
        $detail=$this->getJson("/api/orders/$id/payment",$headers)->assertOk()->assertJsonPath('data.payment_status','pending')->assertJsonPath('data.payment_method',null);
        $deadline=Carbon::parse($detail->json('data.expires_at'));
        $this->assertTrue($deadline->equalTo(Carbon::parse($detail->json('data.created_at'))->addMinutes(5)));
        $this->patchJson("/api/orders/$id/payment/method",['payment_method'=>'bad'],$headers)->assertUnprocessable();
        foreach(['bank_transfer','e_wallet','virtual_account'] as $method)$this->patchJson("/api/orders/$id/payment/method",['payment_method'=>$method],$headers)->assertOk()->assertJsonPath('data.payment_method',$method);
        $this->travelTo($deadline->copy()->subSecond());
        $this->postJson("/api/orders/$id/payment/confirm",[],$headers)->assertOk()->assertJsonPath('data.payment_status','paid')->assertJsonPath('data.order_status','processing');
        $this->postJson("/api/orders/$id/payment/confirm",[],$headers)->assertOk()->assertJsonPath('data.payment_status','paid');
        $this->assertSame(3,(int)Inventory::where('product_id',$product->id)->value('quantity'));
        $this->assertSame(1,InventoryMovement::where('reference_type','payment')->where('reason','payment')->count());
        $this->assertSame(0,$cart->fresh()->items()->count(),'Paid order items must not reappear in the guest cart.');
        $this->assertDatabaseHas('orders',['id'=>$id,'order_status'=>'processing']);
    }

    public function test_deadline_expiry_and_scheduler_cancel_without_deducting_stock():void
    {
        [$id,$token,$product]=$this->checkout();$headers=$this->auth($token);
        $payment=Payment::where('order_id',$id)->firstOrFail();$this->travelTo($payment->expires_at->copy());
        $this->postJson("/api/orders/$id/payment/confirm",[],$headers)->assertStatus(409)->assertJsonPath('payment_status','expired');
        $this->assertSame('expired',$payment->fresh()->payment_status);
        $this->assertSame(5,(int)Inventory::where('product_id',$product->id)->value('quantity'));
        [$second,$token2]=$this->checkout();$pending=Payment::where('order_id',$second)->firstOrFail();
        $pending->update(['expires_at'=>now()->subSecond()]);
        $controller=app(\App\Http\Controllers\Api\SimulatedPaymentController::class);
        $this->assertSame(1,$controller->expireDue());$this->assertSame(0,$controller->expireDue());
        $this->assertDatabaseHas('orders',['id'=>$second,'order_status'=>'cancelled']);
    }

    public function test_payment_requires_secure_guest_capability_and_stock_failure_rolls_back():void
    {
        [$id,$token,$product]=$this->checkout();
        $this->getJson("/api/orders/$id/payment")->assertNotFound();
        $this->getJson("/api/orders/$id/payment",$this->auth(str_repeat('a',64)))->assertNotFound();
        $this->patchJson("/api/orders/$id/payment/method",['payment_method'=>'bank_transfer'],$this->auth($token))->assertOk();
        Inventory::where('product_id',$product->id)->update(['quantity'=>1]);
        $this->postJson("/api/orders/$id/payment/confirm",[],$this->auth($token))->assertStatus(409);
        $this->assertDatabaseHas('payments',['order_id'=>$id,'payment_status'=>'failed']);
        $this->assertDatabaseHas('orders',['id'=>$id,'order_status'=>'cancelled']);
        $this->assertSame(1,(int)Inventory::where('product_id',$product->id)->value('quantity'));
        $this->assertSame(0,InventoryMovement::where('reference_type','payment')->count());
    }

    public function test_payment_with_multiple_products_deducts_each_stock_once():void
    {
        [$id,$token,$first]=$this->checkout();
        $second=Product::create(['category_id'=>$first->category_id,'name'=>'Second payment item','sku'=>'PAY-SECOND-'.strtoupper(bin2hex(random_bytes(3))),'price'=>500,'is_active'=>true]);
        Inventory::create(['product_id'=>$second->id,'quantity'=>4]);
        $order=\App\Models\Order::findOrFail($id);
        $order->items()->create(['product_id'=>$second->id,'product_name'=>$second->name,'sku'=>$second->sku,'unit_price'=>500,'quantity'=>1,'subtotal'=>500]);
        Payment::where('order_id',$id)->update(['amount'=>2500]);
        $headers=$this->auth($token);
        $this->patchJson("/api/orders/$id/payment/method",['payment_method'=>'bank_transfer'],$headers)->assertOk();
        $this->postJson("/api/orders/$id/payment/confirm",[],$headers)->assertOk()->assertJsonPath('data.payment_status','paid');
        $this->postJson("/api/orders/$id/payment/confirm",[],$headers)->assertOk()->assertJsonPath('data.payment_status','paid');
        $this->assertSame(3,(int)Inventory::where('product_id',$first->id)->value('quantity'));
        $this->assertSame(3,(int)Inventory::where('product_id',$second->id)->value('quantity'));
        $this->assertSame(2,InventoryMovement::where('reference_type','payment')->where('reason','payment')->count());
    }

    public function test_admin_can_read_payment_but_cannot_set_its_status():void
    {
        [$id]=$this->checkout();$user=\App\Models\User::factory()->create();$auth=['Authorization'=>'Bearer '.$user->createToken('admin-test')->plainTextToken];
        $detail=$this->getJson('/api/admin/orders/'.$id,$auth)->assertOk()->assertJsonPath('data.payment.payment_status','pending')->assertJsonPath('data.payment.amount','2000.00');
        $this->patchJson('/api/orders/'.$id.'/payment/method',['payment_method'=>'bank_transfer'],$auth)->assertNotFound();
        $this->assertDatabaseHas('payments',['order_id'=>$id,'payment_status'=>'pending']);
    }
}

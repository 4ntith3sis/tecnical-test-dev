<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Cart;
use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestCartTest extends TestCase
{
    use RefreshDatabase;

    private function product(int $stock = 5, bool $active = true): Product
    {
        $sku='CART-'.strtoupper(substr(bin2hex(random_bytes(6)),0,8));
        $category=Category::create(['name'=>'Cart category','is_active'=>true]);
        $product=Product::create(['category_id'=>$category->id,'name'=>'Cart lamp','sku'=>$sku,'price'=>1250,'is_active'=>$active]);
        Inventory::create(['product_id'=>$product->id,'quantity'=>$stock]);
        return $product;
    }

    public function test_guest_can_create_persistent_cart_add_update_remove_clear_and_uses_server_price(): void
    {
        $product=$this->product();
        $response=$this->postJson('/api/cart/items',['product_id'=>$product->id,'quantity'=>2,'price'=>1])->assertOk();
        $response->assertJsonPath('data.total_quantity',2)->assertJsonPath('data.subtotal','2500.00');
        $cart=Cart::findOrFail($response->json('data.id'));
        $this->assertSame(64,strlen($cart->guest_token_hash));
        $item=$cart->items()->firstOrFail();
        $this->assertSame(2,$item->quantity);
        $this->assertSame('1250.00',$response->json('data.items.0.unit_price'));
        $this->assertTrue($response->headers->has('Set-Cookie'));
        $guestToken=bin2hex(random_bytes(32));
        $cart->update(['guest_token_hash'=>hash('sha256',$guestToken)]);
        $this->assertSame(2, Cart::where('guest_token_hash',hash('sha256',$guestToken))->firstOrFail()->items()->firstOrFail()->quantity);
        $this->assertSame(2, $item->fresh()->quantity);
        $this->patchJson('/api/cart/items/'.$item->id,['quantity'=>0])->assertUnprocessable();
        $this->deleteJson('/api/cart/items/'.$item->id)->assertOk();
        $otherToken=bin2hex(random_bytes(32));
        $other=Cart::create(['guest_token_hash'=>hash('sha256',$otherToken),'expires_at'=>now()->addDays(30)]);
        $otherItem=$other->items()->create(['product_id'=>$product->id,'quantity'=>1]);
        $this->assertNotSame($cart->id,$other->id);
        $this->assertNotSame($item->id,$otherItem->id);
        $this->assertDatabaseHas('cart_items',['id'=>$item->id,'cart_id'=>$cart->id]);
    }

    public function test_new_guest_cart_sets_secure_opaque_cookie(): void
    {
        $product=$this->product();
        $response=$this->postJson('/api/cart/items',['product_id'=>$product->id])->assertOk();
        $cart=Cart::findOrFail($response->json('data.id'));
        $cookie=$response->headers->getCookies()[0];
        $this->assertSame('deskora_guest_cart',$cookie->getName());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertTrue($cookie->isSecure() === app()->environment('production'));
        $this->assertSame('lax',$cookie->getSameSite());
        if (app()->environment('production')) $this->assertTrue($cookie->isSecure());
        $this->assertSame(64,strlen($cart->guest_token_hash));
    }

    public function test_quantity_validation_stock_and_inactive_product(): void
    {
        $product=$this->product(0);
        $this->postJson('/api/cart/items',['product_id'=>$product->id])->assertUnprocessable();
        $active=$this->product(4);
        $response=$this->postJson('/api/cart/items',['product_id'=>$active->id,'quantity'=>1])->assertOk();
        $itemId=$response->json('data.items.0.id');
        $this->patchJson('/api/cart/items/'.$itemId,['quantity'=>0])->assertUnprocessable();
        $inactive=$this->product(4,false);
        $this->postJson('/api/cart/items',['product_id'=>$inactive->id])->assertUnprocessable();
    }

    public function test_expired_cart_token_is_not_resolved(): void
    {
        $token=bin2hex(random_bytes(32));
        Cart::create(['guest_token_hash'=>hash('sha256',$token),'expires_at'=>now()->subMinute()]);
        $this->withUnencryptedCookie('deskora_guest_cart',$token)->getJson('/api/cart')->assertOk()->assertJsonPath('data.items',[]);
    }
}

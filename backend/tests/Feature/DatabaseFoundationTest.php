<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
class DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); config(['app.key' => 'base64:'.base64_encode(str_repeat('t', 32))]); }
    public function test_uuid_relations_and_guest_order_snapshot_are_supported(): void
    {
        $category=Category::create(['name'=>'Mats','slug'=>'mats']);
        $product=Product::create(['category_id'=>$category->id,'name'=>'Desk Mat','slug'=>'desk-mat','sku'=>'MAT-1','price'=>100,'is_active'=>true]);
        $this->assertTrue(Str::isUuid($product->id));
        $this->assertTrue($product->category->is($category));
        $order=Order::create(['order_number'=>'D-1','tracking_token_hash'=>hash('sha256',Str::random(64)),'customer_name'=>'Guest','customer_email'=>'g@example.test','customer_phone'=>'123','shipping_address'=>'Street 1','shipping_city'=>'Jakarta','shipping_province'=>'DKI','shipping_postal_code'=>'10000','subtotal'=>100,'shipping_cost'=>0,'grand_total'=>100]);
        $this->assertDatabaseHas('orders',['id'=>$order->id,'customer_name'=>'Guest']);
        $this->assertArrayNotHasKey('user_id',$order->getAttributes());
    }
    public function test_unique_admin_email_is_enforced(): void
    {
        \App\Models\User::create(['name'=>'A','email'=>'a@example.test','password'=>'secret']);
        $this->expectException(QueryException::class);
        \App\Models\User::create(['name'=>'B','email'=>'a@example.test','password'=>'secret']);
    }
    public function test_unique_product_sku_and_slug_are_enforced(): void
    {
        $category=Category::create(['name'=>'Mats','slug'=>'mats']);
        Product::create(['category_id'=>$category->id,'name'=>'Mat','slug'=>'mat','sku'=>'MAT','price'=>100]);
        try {
            Product::create(['category_id'=>$category->id,'name'=>'Another','slug'=>'another','sku'=>'MAT','price'=>100]);
            $this->fail('Duplicate SKU should be rejected.');
        } catch (QueryException) { $this->assertTrue(true); }
        try {
            Product::create(['category_id'=>$category->id,'name'=>'Mat','slug'=>'mat','sku'=>'MAT-2','price'=>100]);
            $this->fail('Duplicate slug should be rejected.');
        } catch (QueryException) { $this->assertTrue(true); }
    }
    public function test_inventory_rejects_two_or_zero_sources(): void
    {
        $category=Category::create(['name'=>'Mats','slug'=>'mats']);
        $product=Product::create(['category_id'=>$category->id,'name'=>'Mat','slug'=>'mat','sku'=>'MAT','price'=>100]);
        try {
            \Illuminate\Support\Facades\DB::table('inventory')->insert(['id'=>Str::uuid(),'product_id'=>null,'product_variant_id'=>null,'quantity'=>2,'created_at'=>now(),'updated_at'=>now()]);
            $this->fail('Inventory needs one stock source.');
        } catch (QueryException) {}
        $this->expectException(QueryException::class);
        \Illuminate\Support\Facades\DB::table('inventory')->insert(['id'=>Str::uuid(),'product_id'=>$product->id,'product_variant_id'=>Str::uuid(),'quantity'=>2,'created_at'=>now(),'updated_at'=>now()]);
    }
}

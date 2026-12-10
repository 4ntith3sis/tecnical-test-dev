<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAnalyticsTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp():void{parent::setUp();config(['cache.default'=>'array']);}
    public function test_dashboard_is_protected_and_reports_database_aggregates():void
    {
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
        $category=Category::create(['name'=>'Analytics category','is_active'=>true]);
        $product=\App\Models\Product::create(['category_id'=>$category->id,'name'=>'Analytics product','sku'=>'ANA-1','price'=>100,'is_active'=>true]);
        $inventory=\App\Models\Inventory::create(['product_id'=>$product->id,'quantity'=>2]);
        $order=Order::create(['order_number'=>'DSK-ANALYTICS-1','tracking_token_hash'=>hash('sha256',bin2hex(random_bytes(32))),'customer_name'=>'Demo Guest','customer_email'=>'demo@example.test','customer_phone'=>'+628123456789','shipping_address'=>'12 Demo Street','shipping_city'=>'City','shipping_province'=>'Province','shipping_postal_code'=>'00000','order_status'=>'processing','subtotal'=>100,'shipping_cost'=>0,'grand_total'=>100]);
        Payment::create(['order_id'=>$order->id,'transaction_reference'=>'SIM-ANALYTICS-1','payment_method'=>'e_wallet','amount'=>100,'payment_status'=>'paid','paid_at'=>now(),'expires_at'=>now()->addMinutes(5)]);
        $user=User::factory()->create();$headers=['Authorization'=>'Bearer '.$user->createToken('dashboard')->plainTextToken];
        $this->getJson('/api/admin/dashboard?days=30',$headers)->assertOk()->assertJsonPath('data.summary.total_products',1)->assertJsonPath('data.summary.total_categories',1)->assertJsonPath('data.summary.total_orders',1)->assertJsonPath('data.summary.paid_orders',1)->assertJsonPath('data.summary.pending_payments',0)->assertJsonPath('data.orders_by_status.processing',1)->assertJsonPath('data.low_stock_threshold',5);
    }
}

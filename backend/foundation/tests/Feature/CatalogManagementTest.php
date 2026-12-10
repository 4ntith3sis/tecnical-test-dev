<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void { parent::setUp(); config(['app.key'=>'base64:'.base64_encode(str_repeat('t',32))]); }

    private function adminToken(): string
    {
        $user = User::factory()->create();
        return $user->createToken('test')->plainTextToken;
    }

    public function test_admin_api_requires_authentication_and_generates_stable_unique_slugs(): void
    {
        $this->getJson('/api/admin/categories')->assertUnauthorized();
        $token = $this->adminToken();
        $first = $this->withToken($token)->postJson('/api/admin/categories',['name'=>'Monitor Stand','is_active'=>true])->assertCreated()->json('data');
        $second = $this->withToken($token)->postJson('/api/admin/categories',['name'=>'Monitor Stand','is_active'=>true])->assertCreated()->json('data');
        $this->assertSame('monitor-stand',$first['slug']); $this->assertSame('monitor-stand-2',$second['slug']);
        $this->withToken($token)->patchJson('/api/admin/categories/'.$first['id'],['name'=>'Desk Risers'])->assertOk()->assertJsonPath('data.slug','monitor-stand');
        $this->withToken($token)->getJson('/api/admin/categories')->assertOk();
    }

    public function test_admin_product_creation_stock_movements_and_public_visibility(): void
    {
        $token=$this->adminToken(); $category=Category::create(['name'=>'Desk Accessories','is_active'=>true]);
        $response=$this->withToken($token)->postJson('/api/admin/products',['name'=>'Wooden Laptop Stand','sku'=>'LAP-1','category_id'=>$category->id,'price'=>500,'initial_stock'=>4,'is_active'=>true])->assertCreated();
        $product=$response->json('data'); $this->assertSame('wooden-laptop-stand',$product['slug']); $this->assertSame(4,$product['inventory']['quantity']);
        $this->assertDatabaseHas('inventory_movements',['product_id'=>$product['id'],'quantity_change'=>4]);
        $this->getJson('/api/products?search=Wooden')->assertOk()->assertJsonPath('data.0.slug','wooden-laptop-stand');
        $this->withToken($token)->patchJson('/api/admin/products/'.$product['id'],['name'=>'Better Stand'])->assertOk()->assertJsonPath('data.slug','wooden-laptop-stand');
        $this->withToken($token)->postJson('/api/admin/inventory/'.$product['inventory']['id'].'/adjustments',['quantity_change'=>-5,'reason'=>'test'])->assertUnprocessable();
        $this->withToken($token)->postJson('/api/admin/inventory/'.$product['inventory']['id'].'/adjustments',['quantity_change'=>3,'reason'=>'restock'])->assertOk();
        $this->assertDatabaseHas('inventory_movements',['product_id'=>$product['id'],'quantity_change'=>3,'reason'=>'restock']);
        $this->withToken($token)->getJson('/api/admin/inventory/'.$product['inventory']['id'].'/movements')->assertOk()->assertJsonCount(2,'data');
        $this->withToken($token)->deleteJson('/api/admin/categories/'.$category->id)->assertStatus(409);
        $this->withToken($token)->patchJson('/api/admin/products/'.$product['id'],['is_active'=>false])->assertOk();
        $this->getJson('/api/products')->assertOk()->assertJsonCount(0,'data');
    }

    public function test_admin_can_create_category_product_and_restock_from_admin_workflow(): void
    {
        $token = $this->adminToken();
        $headers = ['Authorization' => 'Bearer '.$token];

        $category = $this->postJson('/api/admin/categories', [
            'name' => 'Test Workspace Storage',
            'description' => 'Storage created through the admin workflow.',
            'is_active' => true,
        ], $headers)->assertCreated()
            ->assertJsonPath('data.name', 'Test Workspace Storage')
            ->json('data');

        $product = $this->postJson('/api/admin/products', [
            'name' => 'Test Oak Organizer',
            'sku' => 'TEST-OAK-ORG-01',
            'category_id' => $category['id'],
            'price' => 125000,
            'initial_stock' => 6,
            'is_active' => true,
        ], $headers)->assertCreated()
            ->assertJsonPath('data.category.id', $category['id'])
            ->assertJsonPath('data.inventory.quantity', 6)
            ->json('data');

        $this->postJson('/api/admin/inventory/'.$product['inventory']['id'].'/adjustments', [
            'quantity_change' => 9,
            'reason' => 'Restocked from admin test',
        ], $headers)->assertOk();

        $this->getJson('/api/admin/products?search=TEST-OAK-ORG-01', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.id', $product['id'])
            ->assertJsonPath('data.0.inventory.quantity', 15);

        $this->getJson('/api/admin/inventory/'.$product['inventory']['id'].'/movements', $headers)
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_public_catalog_hides_products_under_inactive_categories_and_supports_filters(): void
    {
        $active=Category::create(['name'=>'Active Cat','is_active'=>true]); $inactive=Category::create(['name'=>'Inactive Cat','is_active'=>false]);
        Product::create(['category_id'=>$active->id,'name'=>'Alpha Mat','sku'=>'A-1','price'=>10,'is_active'=>true]);
        Product::create(['category_id'=>$inactive->id,'name'=>'Hidden Mat','sku'=>'H-1','price'=>5,'is_active'=>true]);
        $this->getJson('/api/categories')->assertOk()->assertJsonCount(1,'data');
        $this->getJson('/api/products?sort=price&direction=asc&per_page=1')->assertOk()->assertJsonCount(1,'data')->assertJsonPath('meta.per_page',1);
        $this->getJson('/api/products?category=inactive-cat')->assertOk()->assertJsonCount(0,'data');
        $this->getJson('/api/products?sort=password')->assertUnprocessable();
    }

    public function test_public_catalog_search_sort_pagination_and_stock_availability_are_backend_driven(): void
    {
        $category=Category::create(['name'=>'Filter Cat','is_active'=>true]);
        $a=Product::create(['category_id'=>$category->id,'name'=>'Search Alpha','sku'=>'SEARCH-A','price'=>200,'is_active'=>true]);
        $b=Product::create(['category_id'=>$category->id,'name'=>'Search Beta','sku'=>'SEARCH-B','price'=>100,'is_active'=>true]);
        Inventory::create(['product_id'=>$a->id,'quantity'=>3]);
        Inventory::create(['product_id'=>$b->id,'quantity'=>0]);
        $this->getJson('/api/products?search=Search&category=filter-cat&sort=price&direction=asc&per_page=1')
            ->assertOk()->assertJsonPath('meta.total',2)->assertJsonPath('meta.per_page',1)
            ->assertJsonPath('data.0.slug','search-beta')->assertJsonPath('data.0.available',false)
            ->assertJsonMissingPath('data.0.inventory');
        $this->getJson('/api/products?search=Alpha&sort=created_at&direction=desc')
            ->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.available',true);
    }

    public function test_public_product_detail_does_not_expose_inventory_and_archived_product_is_hidden(): void
    {
        $token=$this->adminToken(); $category=Category::create(['name'=>'Public Detail Cat','is_active'=>true]);
        $product=$this->withToken($token)->postJson('/api/admin/products',['name'=>'Detail Lamp','sku'=>'DETAIL-1','category_id'=>$category->id,'price'=>100,'initial_stock'=>7,'is_active'=>true])->assertCreated()->json('data');
        $this->getJson('/api/products/'.$product['slug'])->assertOk()->assertJsonPath('data.available',true)->assertJsonMissingPath('data.inventory')->assertJsonMissingPath('data.quantity');
        $this->getJson('/api/products')->assertOk()->assertJsonPath('data.0.available',true)->assertJsonMissingPath('data.0.inventory');
        $this->withToken($token)->deleteJson('/api/admin/products/'.$product['id'])->assertOk();
        $this->assertSoftDeleted('products',['id'=>$product['id']]);
        $this->getJson('/api/products/'.$product['slug'])->assertNotFound();
    }

    public function test_product_images_are_validated_stored_and_removable(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $token=$this->adminToken(); $category=Category::create(['name'=>'Image Cat','is_active'=>true]);
        $image=\Illuminate\Http\UploadedFile::fake()->create('desk.png', 1, 'image/png');
        $created=$this->withToken($token)->post('/api/admin/products', ['name'=>'Photo Stand','sku'=>'PHOTO-1','category_id'=>$category->id,'price'=>250,'initial_stock'=>0,'images'=>[$image]], ['Accept'=>'application/json'])->assertCreated();
        $productId=$created->json('data.id'); $path=$created->json('data.images.0.image_path');
        $this->assertNotEmpty($path); \Illuminate\Support\Facades\Storage::disk('public')->assertExists($path);
        $this->withToken($token)->post('/api/admin/products/'.$productId.'/multipart', ['delete_images'=>[$created->json('data.images.0.id')]], ['Accept'=>'application/json'])->assertOk();
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($path);
        $invalid=\Illuminate\Http\UploadedFile::fake()->create('invalid.txt', 10, 'text/plain');
        $this->withToken($token)->post('/api/admin/products', ['name'=>'Invalid Photo','sku'=>'PHOTO-2','category_id'=>$category->id,'price'=>1,'initial_stock'=>0,'images'=>[$invalid]], ['Accept'=>'application/json'])->assertUnprocessable();
        $oversized=\Illuminate\Http\UploadedFile::fake()->create('large.png', 5121, 'image/png');
        $this->withToken($token)->post('/api/admin/products', ['name'=>'Oversized Photo','sku'=>'PHOTO-3','category_id'=>$category->id,'price'=>1,'initial_stock'=>0,'images'=>[$oversized]], ['Accept'=>'application/json'])->assertUnprocessable();
    }

    public function test_public_category_list_excludes_inactive_categories(): void
    {
        Category::create(['name'=>'Store Active Category','is_active'=>true]);
        Category::create(['name'=>'Store Hidden Category','is_active'=>false]);
        $this->getJson('/api/categories')->assertOk()->assertJsonCount(1,'data')->assertJsonMissing(['name'=>'Store Hidden Category']);
    }

    public function test_demo_catalog_seeder_is_repeatable_and_products_have_no_demo_variants(): void
    {
        $seeder = new \Database\Seeders\DemoCatalogSeeder();
        $seeder->run();
        $seeder->run();

        $this->assertSame(4, Category::count());
        $this->assertSame(8, Product::count());
        $this->getJson('/api/categories')->assertOk()->assertJsonCount(4, 'data');
        $this->getJson('/api/products?per_page=20')->assertOk()->assertJsonCount(8, 'data');
        $this->getJson('/api/products/orbit-felt-desk-mat')->assertOk()
            ->assertJsonCount(0, 'data.variants');
        $this->postJson('/api/cart/items', [
            'product_id' => Product::where('sku', 'DEMO-MAT-001')->value('id'),
            'quantity' => 1,
        ])->assertOk()->assertJsonPath('data.items.0.variant_name', null);
    }


    public function test_admin_product_and_category_slug_collisions_are_independently_numbered(): void
    {
        $token=$this->adminToken(); $category=Category::create(['name'=>'Desk Gear','is_active'=>true]);
        $this->withToken($token)->postJson('/api/admin/products',['name'=>'Desk Lamp','sku'=>'LAMP-1','category_id'=>$category->id,'price'=>100,'initial_stock'=>0])->assertCreated()->assertJsonPath('data.slug','desk-lamp');
        $this->withToken($token)->postJson('/api/admin/products',['name'=>'Desk Lamp','sku'=>'LAMP-2','category_id'=>$category->id,'price'=>100,'initial_stock'=>0])->assertCreated()->assertJsonPath('data.slug','desk-lamp-2');
        $this->withToken($token)->postJson('/api/admin/categories',['name'=>'Desk Gear'])->assertCreated()->assertJsonPath('data.slug','desk-gear-2');
    }
}

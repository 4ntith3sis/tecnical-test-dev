<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class SeederTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); config(['app.key' => 'base64:'.base64_encode(str_repeat('t', 32)),'app.deskora_admin_password'=>'test-password']); putenv('DESKORA_ADMIN_PASSWORD=test-password'); $_ENV['DESKORA_ADMIN_PASSWORD']='test-password'; $_SERVER['DESKORA_ADMIN_PASSWORD']='test-password'; }
    public function test_seed_is_repeatable_and_creates_development_catalog_and_admin(): void
    {
        $this->seed(); $this->seed();
        $this->assertSame(1,User::where('email',env('DESKORA_ADMIN_EMAIL','admin@deskora.local'))->count());
        $this->assertSame(4,Category::count());
        $this->assertSame(8,Product::count());
    }
}

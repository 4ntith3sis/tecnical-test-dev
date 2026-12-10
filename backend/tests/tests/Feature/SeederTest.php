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
    public function test_seed_is_repeatable_and_creates_development_catalog_and_admin(): void
    {
        $this->seed(); $this->seed();
        $this->assertSame(1,User::where('email','admin@deskora.local')->count());
        $this->assertSame(8,Category::count());
        $this->assertSame(8,Product::count());
    }
}

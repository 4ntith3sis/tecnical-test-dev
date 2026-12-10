<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnsureDemoCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_seeds_only_an_empty_catalog_and_preserves_existing_edits(): void
    {
        $exitCode = \Illuminate\Support\Facades\Artisan::call('deskora:ensure-demo-catalog');
        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('8 products, 4 categories', \Illuminate\Support\Facades\Artisan::output());
        $this->assertSame(8, Product::count());
        $this->assertSame(4, Category::count());

        $product = Product::where('sku', 'DEMO-MAT-001')->firstOrFail();
        $product->update(['name' => 'My edited demo item']);
        $exitCode = \Illuminate\Support\Facades\Artisan::call('deskora:ensure-demo-catalog');
        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('left unchanged', \Illuminate\Support\Facades\Artisan::output());
        $this->assertSame('My edited demo item', $product->fresh()->name);
        $this->assertSame(8, Product::count());
    }
}

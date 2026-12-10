<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Local/demo catalog content. Safe to run repeatedly; prunes only unused DEMO-* catalog records. */
class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            ['Desk Mats', 'A considered surface for a calmer, more comfortable desk.', [
                ['Orbit Felt Desk Mat', 'DEMO-MAT-001', 349000, 429000, 18],
                ['Terra Vegan Leather Mat', 'DEMO-MAT-002', 289000, null, 12],
            ]],
            ['Monitor Lights', 'Focused task lighting designed to sit neatly above your display.', [
                ['Halo Screen Light', 'DEMO-LGT-002', 459000, 529000, 11],
                ['Luna Monitor Light Bar', 'DEMO-LGT-003', 389000, null, 7],
            ]],
            ['Storage & Shelving', 'Make room for a clear desk with considered storage.', [
                ['Stackable Desktop Shelf', 'DEMO-STO-001', 579000, null, 8],
                ['Oak Letter Tray', 'DEMO-STO-002', 219000, 259000, 13],
            ]],
            ['Desk Chairs', 'Support comfortable focus through long work sessions.', [
                ['Form Task Chair', 'DEMO-CHR-001', 1899000, 2199000, 4],
                ['Linen Seat Cushion', 'DEMO-CHR-002', 329000, null, 9],
            ]],
        ];

        foreach ($catalog as [$categoryName, $description, $products]) {
            $slug = str($categoryName)->slug()->toString();
            $category = Category::withTrashed()->firstOrCreate(['slug' => $slug], ['name' => $categoryName, 'description' => $description, 'is_active' => true]);
            if ($category->trashed()) $category->restore();
            if (!$category->is_active) $category->update(['is_active' => true]);

            foreach ($products as [$name, $sku, $price, $compareAtPrice, $quantity]) {
                $product = Product::withTrashed()->firstOrCreate(['sku' => $sku], [
                    'category_id' => $category->id,
                    'name' => $name,
                    'description' => "Demo catalog item for exploring Deskora's storefront. {$description}",
                    'price' => $price,
                    'compare_at_price' => $compareAtPrice,
                    'is_active' => true,
                ]);
                if ($product->trashed()) $product->restore();
                if (!$product->is_active) $product->update(['is_active' => true]);
                $demoDiscounts = ['DEMO-MAT-001'=>15, 'DEMO-LGT-002'=>10, 'DEMO-CHR-001'=>20];
                if (isset($demoDiscounts[$sku]) && $product->discount_percentage !== $demoDiscounts[$sku]) {
                    $product->update(['discount_percentage' => $demoDiscounts[$sku]]);
                }

                Inventory::firstOrCreate(['product_id' => $product->id], ['product_variant_id' => null, 'quantity' => $quantity]);

            }
        }

        // Demo products are single-SKU items; remove only the demo option when it is unused.
        $demoVariant = DB::table('product_variants')->where('sku', 'DEMO-MAT-001-SAND')->first();
        if ($demoVariant) {
            $referenced = DB::table('cart_items')->where('product_variant_id', $demoVariant->id)->exists()
                || DB::table('order_items')->where('product_variant_id', $demoVariant->id)->exists();
            if ($referenced) {
                throw new \RuntimeException('Cannot remove demo variant DEMO-MAT-001-SAND: it is referenced by a cart or order.');
            }
            DB::table('inventory')->where('product_variant_id', $demoVariant->id)->delete();
            DB::table('product_variants')->where('id', $demoVariant->id)->delete();
        }

        $keptSkus = collect($catalog)->flatMap(fn ($category) => collect($category[2])->pluck(1))->all();
        $removedProducts = Product::withTrashed()->where('sku', 'like', 'DEMO-%')->whereNotIn('sku', $keptSkus)->get();
        foreach ($removedProducts as $product) {
            $variantIds = $product->variants()->pluck('id');
            $hasCartReferences = DB::table('cart_items')->where('product_id', $product->id)->orWhereIn('product_variant_id', $variantIds)->exists();
            $hasOrderReferences = DB::table('order_items')->where('product_id', $product->id)->orWhereIn('product_variant_id', $variantIds)->exists();
            if ($hasCartReferences || $hasOrderReferences) {
                throw new \RuntimeException("Cannot remove demo product {$product->sku}: it is referenced by a cart or order.");
            }
            $product->forceDelete();
        }

        $keptCategorySlugs = collect($catalog)->map(fn ($category) => str($category[0])->slug()->toString())->all();
        Category::withTrashed()->whereIn('slug', ['desk-organizers','monitor-stands','laptop-stands','cable-management','desk-lighting','keyboard-mouse','desk-accessories','storage-shelving','tech-accessories'])->whereNotIn('slug', $keptCategorySlugs)->get()->each(function (Category $category): void {
            if ($category->products()->withTrashed()->exists()) return;
            $category->forceDelete();
        });
    }
}

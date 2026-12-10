<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    public function categories(): JsonResponse
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get(['id','name','slug','description','image']);
        $categories->each(fn (Category $category) => $category->setAttribute('products_count', $category->products()->where('is_active', true)->count()));
        return response()->json(['success'=>true,'message'=>'Categories retrieved','data'=>$categories]);
    }

    public function products(Request $request): JsonResponse
    {
        $data = $request->validate(['search'=>['nullable','string','max:100'],'category'=>['nullable','string','exists:categories,slug'],'sort'=>['nullable',Rule::in(['name','price','created_at'])],'direction'=>['nullable',Rule::in(['asc','desc'])],'page'=>['nullable','integer','min:1'],'per_page'=>['nullable','integer','min:1','max:100']]);
        $query = Product::where('is_active', true)->whereHas('category', fn ($q) => $q->where('is_active', true))->with(['category','images','inventory']);
        if (!empty($data['search'])) $query->where('name','ilike','%'.$data['search'].'%');
        if (!empty($data['category'])) $query->whereHas('category', fn ($q) => $q->where('slug',$data['category']));
        $items = $query->orderBy($data['sort'] ?? 'created_at', $data['direction'] ?? 'desc')->paginate($data['per_page'] ?? 15);
        $items->getCollection()->each(function (Product $product): void {
            $this->applyDiscountPrice($product);
            $product->setAttribute('available', (int) ($product->inventory?->quantity ?? 0) > 0);
            $product->makeHidden(['category_id', 'created_at', 'updated_at', 'deleted_at']);
            $product->setRelation('category', $product->category->makeHidden(['created_at', 'updated_at', 'deleted_at']));
            $product->unsetRelation('inventory');
        });
        return response()->json(['success'=>true,'message'=>'Products retrieved','data'=>$items->items(),'meta'=>['current_page'=>$items->currentPage(),'last_page'=>$items->lastPage(),'per_page'=>$items->perPage(),'total'=>$items->total()]]);
    }

    public function product(string $slug): JsonResponse
    {
        $product = Product::where('slug',$slug)->where('is_active',true)->whereHas('category',fn ($q) => $q->where('is_active',true))->with(['category','images','inventory','variants'=>fn ($q) => $q->where('is_active',true)->with('inventory')])->firstOrFail();
        $product->setAttribute('available', (int) ($product->inventory?->quantity ?? 0) > 0);
        $product->setAttribute('stock_quantity', (int) ($product->inventory?->quantity ?? 0));
        $this->applyDiscountPrice($product);
        $product->variants->each(function ($variant): void {
            $variant->setAttribute('available', (int) ($variant->inventory?->quantity ?? 0) > 0);
            $variant->setAttribute('stock_quantity', (int) ($variant->inventory?->quantity ?? 0));
            $variant->unsetRelation('inventory');
            $variant->makeHidden(['sku', 'product_id', 'created_at', 'updated_at']);
        });
        $product->category->makeHidden(['created_at', 'updated_at', 'deleted_at']);
        $product->makeHidden(['category_id', 'created_at', 'updated_at', 'deleted_at']);
        $product->unsetRelation('inventory');
        return response()->json(['success'=>true,'message'=>'Product retrieved','data'=>$product]);
    }

    private function applyDiscountPrice(Product $product): void
    {
        $percentage = (int) ($product->discount_percentage ?? 0);
        if ($percentage > 0) {
            $product->setAttribute('original_price', $product->getRawOriginal('price'));
            $product->setAttribute('price', number_format(round((float) $product->getRawOriginal('price') * (100 - $percentage) / 100, 2), 2, '.', ''));
        }
    }
}

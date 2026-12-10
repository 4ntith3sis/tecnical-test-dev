<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['category','images','inventory']);
        if ($request->boolean('with_trashed')) $query->withTrashed();
        if ($search = $request->query('search')) $query->where(fn ($q) => $q->where('name','ilike',"%{$search}%")->orWhere('sku','ilike',"%{$search}%"));
        if ($request->filled('category')) $query->whereHas('category', fn ($q) => $q->where('slug', $request->query('category')));
        if ($request->has('status')) $query->where('is_active', filter_var($request->query('status'), FILTER_VALIDATE_BOOLEAN));
        if ($request->query('stock') === 'out') $query->whereHas('inventory', fn ($q) => $q->where('quantity', 0));
        if ($request->query('stock') === 'low') $query->whereHas('inventory', fn ($q) => $q->whereBetween('quantity', [1, 5]));
        $sort = $request->query('sort', 'created_at');
        abort_unless(in_array($sort, ['name','price','created_at','stock'], true), 422, 'Unsupported product sort field.');
        if ($sort === 'stock') $query->leftJoin('inventory as i', 'products.id', '=', 'i.product_id')->select('products.*')->orderBy('i.quantity', $request->query('direction') === 'asc' ? 'asc' : 'desc');
        else $query->orderBy($sort, $request->query('direction') === 'asc' ? 'asc' : 'desc');
        $items = $query->paginate(min(max((int) $request->query('per_page', 15), 1), 100));
        return response()->json(['success'=>true,'message'=>'Products retrieved','data'=>$items->items(),'meta'=>['current_page'=>$items->currentPage(),'last_page'=>$items->lastPage(),'per_page'=>$items->perPage(),'total'=>$items->total()]]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['name'=>['required','string','max:255'],'sku'=>['required','string','max:255','unique:products,sku'],'category_id'=>['required','uuid','exists:categories,id'],'description'=>['nullable','string'],'price'=>['required','numeric','min:0'],'compare_at_price'=>['nullable','numeric','min:0'],'discount_percentage'=>['sometimes','integer','between:0,100'],'is_active'=>['sometimes','boolean'],'initial_stock'=>['required','integer','min:0'],'images'=>['sometimes','array','max:10'],'images.*'=>['image','mimes:jpg,jpeg,png,webp','max:5120'],'image_urls'=>['sometimes','array','max:10'],'image_urls.*'=>['url','max:2048','regex:/^https:\/\/(images\.unsplash\.com|plus\.unsplash\.com)\//'],'image_order'=>['sometimes','array']]);
        $storedPaths = [];
        try { $product = DB::transaction(function () use ($request, $data, &$storedPaths) {
            $product = Product::create(collect($data)->except(['initial_stock','images','image_urls','image_order'])->all());
            $stock = (int) $data['initial_stock'];
            $product->inventory()->create(['quantity'=>$stock]);
            if ($stock > 0) InventoryMovement::create(['product_id'=>$product->id,'quantity_change'=>$stock,'reason'=>'Initial stock','reference_type'=>'admin']);
            $this->storeImages($request, $product, $storedPaths);
            return $product;
        }); } catch (QueryException $exception) {
            foreach ($storedPaths as $path) Storage::disk('public')->delete($path);
            if (($exception->errorInfo[0] ?? '') === '23505') return response()->json(['success'=>false,'message'=>'SKU or generated slug already exists. Retry the request.'], 409);
            throw $exception;
        }
        return response()->json(['success'=>true,'message'=>'Product created','data'=>$product->load(['category','images','inventory'])], 201);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>'Product retrieved','data'=>$product->load(['category','images','variants','inventory'])]);
    }

    public function updateMultipart(Request $request, Product $product): JsonResponse
    {
        return $this->update($request, $product);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate(['name'=>['sometimes','required','string','max:255'],'sku'=>['sometimes','required','string','max:255',Rule::unique('products','sku')->ignore($product->id)],'category_id'=>['sometimes','required','uuid','exists:categories,id'],'description'=>['nullable','string'],'price'=>['sometimes','required','numeric','min:0'],'compare_at_price'=>['nullable','numeric','min:0'],'discount_percentage'=>['sometimes','integer','between:0,100'],'is_active'=>['sometimes','boolean'],'images'=>['sometimes','array','max:10'],'images.*'=>['image','mimes:jpg,jpeg,png,webp','max:5120'],'image_urls'=>['sometimes','array','max:10'],'image_urls.*'=>['url','max:2048','regex:/^https:\/\/(images\.unsplash\.com|plus\.unsplash\.com)\//'],'delete_images'=>['sometimes','array'],'delete_images.*'=>['uuid','exists:product_images,id'],'image_order'=>['sometimes','array']]);
        $storedPaths = []; $deletedPaths = [];
        try { DB::transaction(function () use ($request, $data, $product, &$storedPaths, &$deletedPaths) {
            $product->update(collect($data)->except(['images','image_urls','delete_images','image_order'])->all());
            foreach ($data['delete_images'] ?? [] as $imageId) {
                $image = $product->images()->find($imageId);
                if ($image) { $deletedPaths[] = $image->image_path; $image->delete(); }
            }
            foreach ($data['image_order'] ?? [] as $index => $imageId) $product->images()->whereKey($imageId)->update(['sort_order'=>(int) $index]);
            $this->storeImages($request, $product, $storedPaths);
        }); } catch (QueryException $exception) {
            foreach ($storedPaths as $path) Storage::disk('public')->delete($path);
            if (($exception->errorInfo[0] ?? '') === '23505') return response()->json(['success'=>false,'message'=>'SKU already exists.'], 409);
            throw $exception;
        }
        foreach ($deletedPaths as $path) Storage::disk('public')->delete($path);
        return response()->json(['success'=>true,'message'=>'Product updated','data'=>$product->fresh()->load(['category','images','variants','inventory'])]);
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->delete();
        return response()->json(['success'=>true,'message'=>'Product archived','data'=>null]);
    }

    private function storeImages(Request $request, Product $product, array &$storedPaths): void
    {
        foreach ($request->input('image_urls', []) as $index => $url) {
            ProductImage::create(['product_id'=>$product->id,'image_path'=>$url,'alt_text'=>$product->name,'sort_order'=>(int) ($request->input("image_order.$index") ?? ($product->images()->max('sort_order') ?? -1) + 1)]);
        }
        foreach ($request->file('images', []) as $index => $file) {
            $path = $file->store('products/'.$product->id, 'public');
            $storedPaths[] = $path;
            ProductImage::create(['product_id'=>$product->id,'image_path'=>$path,'alt_text'=>$product->name,'sort_order'=>(int) ($request->input("image_order.$index") ?? ($product->images()->max('sort_order') ?? -1) + 1)]);
        }
    }
}

<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Category::withCount('products');
        if ($search = $request->query('search')) $query->where(fn ($q) => $q->where('name', 'ilike', "%{$search}%")->orWhere('slug', 'ilike', "%{$search}%"));
        if ($request->has('status')) $query->where('is_active', filter_var($request->query('status'), FILTER_VALIDATE_BOOLEAN));
        $sort = $request->query('sort', 'created_at');
        abort_unless(in_array($sort, ['name', 'created_at', 'updated_at'], true), 422, 'Unsupported category sort field.');
        $items = $query->orderBy($sort, $request->query('direction') === 'asc' ? 'asc' : 'desc')->paginate(min(max((int) $request->query('per_page', 15), 1), 100));
        return response()->json(['success'=>true,'message'=>'Categories retrieved','data'=>$items->items(),'meta'=>['current_page'=>$items->currentPage(),'last_page'=>$items->lastPage(),'per_page'=>$items->perPage(),'total'=>$items->total()]]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['name'=>['required','string','max:255'],'description'=>['nullable','string'],'is_active'=>['sometimes','boolean'],'image'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120']]);
        $imagePath = $request->hasFile('image') ? $request->file('image')->store('categories', 'public') : null;
        if ($imagePath) $data['image'] = $imagePath;
        try { $category = Category::create($data); } catch (QueryException $exception) {
            if ($imagePath) Storage::disk('public')->delete($imagePath);
            if (($exception->errorInfo[0] ?? '') === '23505') return response()->json(['success'=>false,'message'=>'Generated category slug already exists. Retry the request.'], 409);
            throw $exception;
        }
        return response()->json(['success'=>true,'message'=>'Category created','data'=>$category], 201);
    }

    public function show(Category $category): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>'Category retrieved','data'=>$category->loadCount('products')]);
    }

    public function updateMultipart(Request $request, Category $category): JsonResponse
    {
        return $this->update($request, $category);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $data = $request->validate(['name'=>['sometimes','required','string','max:255'],'description'=>['nullable','string'],'is_active'=>['sometimes','boolean'],'image'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],'remove_image'=>['sometimes','boolean']]);
        $oldImage = $category->image;
        $newImage = null;
        if ($request->hasFile('image')) {
            $newImage = $request->file('image')->store('categories', 'public');
            $data['image'] = $newImage;
        } elseif (($data['remove_image'] ?? false) && $category->image) {
            $data['image'] = null;
        }
        unset($data['remove_image']);
        try { $category->update($data); } catch (QueryException $exception) {
            if ($newImage) Storage::disk('public')->delete($newImage);
            throw $exception;
        }
        if ($oldImage && ($newImage || array_key_exists('image', $data))) Storage::disk('public')->delete($oldImage);
        return response()->json(['success'=>true,'message'=>'Category updated','data'=>$category->fresh()]);
    }

    public function destroy(Category $category): JsonResponse
    {
        if ($category->products()->exists()) return response()->json(['success'=>false,'message'=>'Category is still assigned to products. Move products to another category first.'], 409);
        $category->delete();
        return response()->json(['success'=>true,'message'=>'Category deleted','data'=>null]);
    }
}

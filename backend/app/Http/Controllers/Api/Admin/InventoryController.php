<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data=$request->validate(['stock'=>['nullable','in:low,out'],'search'=>['nullable','string','max:120'],'category'=>['nullable','string','max:150'],'per_page'=>['nullable','integer','min:1','max:100']]);
        $threshold=max(1,(int)config('deskora.low_stock_threshold',5));
        $items = Inventory::with(['product.category','variant.product.category'])
            ->when(($data['stock']??null)==='out',fn($q)=>$q->where('quantity',0))
            ->when(($data['stock']??null)==='low',fn($q)=>$q->where('quantity','>',0)->where('quantity','<=',$threshold))
            ->when(!empty($data['search']),fn($q)=>$q->where(fn($sub)=>$sub->whereHas('product',fn($p)=>$p->where('name','ilike','%'.$data['search'].'%')->orWhere('sku','ilike','%'.$data['search'].'%'))->orWhereHas('variant',fn($v)=>$v->where('sku','ilike','%'.$data['search'].'%')->orWhereHas('product',fn($p)=>$p->where('name','ilike','%'.$data['search'].'%')))))
            ->when(!empty($data['category']),fn($q)=>$q->where(fn($sub)=>$sub->whereHas('product.category',fn($c)=>$c->where('slug',$data['category']))->orWhereHas('variant.product.category',fn($c)=>$c->where('slug',$data['category']))))
            ->orderBy('quantity')->paginate(min(max((int)($data['per_page']??15),1),100));
        return response()->json(['success'=>true,'message'=>'Inventory retrieved','data'=>$items->items(),'meta'=>['current_page'=>$items->currentPage(),'last_page'=>$items->lastPage(),'per_page'=>$items->perPage(),'total'=>$items->total(),'low_stock_threshold'=>$threshold]]);
    }

    public function movements(Inventory $inventory): JsonResponse
    {
        $query = InventoryMovement::query()->where(fn ($q) => $inventory->product_id ? $q->where('product_id',$inventory->product_id) : $q->where('product_variant_id',$inventory->product_variant_id))->orderByDesc('occurred_at')->paginate(30);
        return response()->json(['success'=>true,'message'=>'Inventory movements retrieved','data'=>$query->items(),'meta'=>['current_page'=>$query->currentPage(),'last_page'=>$query->lastPage(),'total'=>$query->total()]]);
    }

    public function adjust(Request $request, Inventory $inventory): JsonResponse
    {
        $data = $request->validate(['quantity_change'=>['required','integer','not_in:0'],'reason'=>['required','string','max:255']]);
        $result = DB::transaction(function () use ($inventory, $data,$request) {
            $locked = Inventory::whereKey($inventory->id)->lockForUpdate()->firstOrFail();
            $before = $locked->quantity;
            $after = $before + (int) $data['quantity_change'];
            if ($after < 0) abort(422, 'Adjustment would make stock negative.');
            $locked->update(['quantity'=>$after]);
            $movement = InventoryMovement::create(['product_id'=>$locked->product_id,'product_variant_id'=>$locked->product_variant_id,'quantity_change'=>(int) $data['quantity_change'],'reason'=>$data['reason'],'reference_type'=>'admin','reference_id'=>$request->user()->id]);
            return ['inventory'=>$locked->fresh(),'movement'=>$movement,'quantity_before'=>$before,'quantity_after'=>$after];
        });
        return response()->json(['success'=>true,'message'=>'Inventory adjusted','data'=>array_merge($result, ['admin'=>['id'=>$request->user()->id,'name'=>$request->user()->name]])]);
    }
}

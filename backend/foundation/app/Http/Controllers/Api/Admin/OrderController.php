<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request):JsonResponse
    {
        $request->validate([
            'order_status'=>['nullable','in:pending_payment,processing,shipped,completed,cancelled'],
            'payment_status'=>['nullable','in:pending,paid,expired,failed'],
            'from'=>['nullable','date'],'to'=>['nullable','date','after_or_equal:from'],
            'sort'=>['nullable','in:order_number,grand_total,order_status,created_at'],
            'direction'=>['nullable','in:asc,desc'],'per_page'=>['nullable','integer','min:1','max:100'],
        ]);
        $query=Order::query()->with('payments')->when($request->filled('search'),function($query)use($request){$term='%'.$request->string('search').'%';$query->where(fn($q)=>$q->where('order_number','ilike',$term)->orWhere('customer_name','ilike',$term)->orWhere('customer_email','ilike',$term));})
            ->when($request->filled('order_status'),fn($q)=>$q->where('order_status',$request->input('order_status')))
            ->when($request->filled('payment_status'),fn($q)=>$q->whereHas('payments',fn($p)=>$p->where('payment_status',$request->input('payment_status'))))
            ->when($request->filled('from'),fn($q)=>$q->whereDate('created_at','>=',$request->input('from')))
            ->when($request->filled('to'),fn($q)=>$q->whereDate('created_at','<=',$request->input('to')));
        $sort=in_array($request->input('sort'),['order_number','grand_total','order_status','created_at'],true)?$request->input('sort'):'created_at';
        $orders=$query->orderBy($sort,$request->input('direction')==='asc'?'asc':'desc')->paginate(min(max((int)$request->input('per_page',20),1),100));
        return response()->json(['success'=>true,'message'=>'Orders retrieved','data'=>$orders->getCollection()->map(fn($order)=>$this->summary($order)),'meta'=>['current_page'=>$orders->currentPage(),'last_page'=>$orders->lastPage(),'per_page'=>$orders->perPage(),'total'=>$orders->total()]]);
    }

    public function show(Order $order):JsonResponse
    {
        $order->load(['items','payments','statusHistories'=>fn($q)=>$q->orderBy('created_at')]);
        return response()->json(['success'=>true,'message'=>'Order retrieved','data'=>[
            'id'=>$order->id,'order_number'=>$order->order_number,'customer'=>['full_name'=>$order->customer_name,'email'=>$order->customer_email,'phone'=>$order->customer_phone,'shipping_address'=>$order->shipping_address],
            'order_status'=>$order->order_status,'payment_status'=>$order->payments->first()?->payment_status,'payment'=>$order->payments->first()?->only(['transaction_reference','payment_method','amount','payment_status','created_at','expires_at','paid_at']),'subtotal'=>$order->subtotal,'shipping_fee'=>$order->shipping_cost,'grand_total'=>$order->grand_total,
            'items'=>$order->items->map(fn($i)=>['product_name'=>$i->product_name,'sku'=>$i->sku,'product_slug'=>$i->product_slug,'product_image'=>$i->product_image,'quantity'=>$i->quantity,'unit_price'=>$i->unit_price,'subtotal'=>$i->subtotal]),
            'status_history'=>$order->statusHistories->map(fn($h)=>['status'=>$h->status,'note'=>$h->note,'changed_by'=>$h->changed_by,'created_at'=>$h->created_at?->toIso8601String()]),'created_at'=>$order->created_at?->toIso8601String(),
        ]]);
    }

    public function updateStatus(Request $request,Order $order):JsonResponse
    {
        $data=$request->validate(['order_status'=>['required','in:processing,shipped,completed,cancelled'],'note'=>['nullable','string','max:500']]);
        try{
            DB::transaction(function()use($order,$data,$request):void{
                $locked=Order::whereKey($order->id)->lockForUpdate()->with('payments')->firstOrFail();
                $current=$locked->order_status;$next=$data['order_status'];$paymentStatus=$locked->payments->first()?->payment_status;
                $transitions=['pending_payment'=>[],'processing'=>['shipped','cancelled'],'shipped'=>['completed']];
                if(!in_array($next,$transitions[$current]??[],true))throw new \DomainException('This order status transition is not allowed.');
                if(in_array($next,['processing','shipped','completed'],true)&&$paymentStatus!=='paid')throw new \DomainException('An unpaid order cannot be processed, shipped, or completed.');
                $locked->update(['order_status'=>$next]);
                if($next==='cancelled')$locked->update(['cancelled_at'=>now()]);
                $locked->statusHistories()->create(['status'=>$next,'note'=>$data['note']??null,'changed_by'=>$request->user()->id]);
            });
        }catch(\DomainException $exception){return response()->json(['success'=>false,'message'=>$exception->getMessage()],422);}
        return $this->show($order->fresh());
    }

    private function summary(Order $order):array{return['id'=>$order->id,'order_number'=>$order->order_number,'customer_name'=>$order->customer_name,'email'=>$order->customer_email,'created_at'=>$order->created_at?->toIso8601String(),'grand_total'=>$order->grand_total,'order_status'=>$order->order_status,'payment_status'=>$order->payments->first()?->payment_status];}
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;

class OrderTrackingController extends Controller
{
    public function show(string $trackingToken): JsonResponse
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $trackingToken)) return $this->notFound();
        $order=Order::where('tracking_token_hash',hash('sha256',$trackingToken))->with(['items','statusHistories'=>fn($query)=>$query->orderBy('created_at')])->first();
        if(!$order)return $this->notFound();
        return response()->json(['success'=>true,'message'=>'Order tracking retrieved','data'=>[
            'order_number'=>$order->order_number,'created_at'=>$order->created_at?->toIso8601String(),
            'order_status'=>$order->order_status,'payment_status'=>$order->payments()->value('payment_status'),
            'items'=>$order->items->map(fn($item)=>['product_name'=>$item->product_name,'sku'=>$item->sku,'product_image'=>$item->product_image,'unit_price'=>$item->unit_price,'quantity'=>$item->quantity,'subtotal'=>$item->subtotal]),
            'subtotal'=>$order->subtotal,'shipping_fee'=>$order->shipping_cost,'grand_total'=>$order->grand_total,
            'status_history'=>$order->statusHistories->map(fn($history)=>['status'=>$history->status,'note'=>$history->note,'created_at'=>$history->created_at?->toIso8601String()]),
        ]]);
    }

    private function notFound():JsonResponse{return response()->json(['success'=>false,'message'=>'Order not found.'],404);}
}

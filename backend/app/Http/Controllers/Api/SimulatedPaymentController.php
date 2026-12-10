<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SimulatedPaymentController extends Controller
{
    private const METHODS=['bank_transfer','e_wallet','virtual_account'];

    public function show(Request $request,string $orderId):JsonResponse
    {
        $order=$this->authorizedOrder($request,$orderId);
        if(!$order)return $this->notFound();
        $payment=$order->payments()->latest()->first();
        if(!$payment)return $this->notFound();
        $this->expireIfDue($payment);
        $payment->refresh();$order->refresh();
        return $this->detail($order,$payment);
    }

    public function selectMethod(Request $request,string $orderId):JsonResponse
    {
        $data=$request->validate(['payment_method'=>['required','in:bank_transfer,e_wallet,virtual_account']]);
        $order=$this->authorizedOrder($request,$orderId);
        if(!$order)return $this->notFound();
        try{
            $result=DB::transaction(function()use($order,$data):array{
                $locked=Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                $payment=Payment::where('order_id',$locked->id)->lockForUpdate()->firstOrFail();
                if($payment->payment_status!=='pending'||$locked->order_status!=='pending_payment')throw new \DomainException('This payment is no longer pending.');
                if(!$payment->expires_at||now()->greaterThanOrEqualTo($payment->expires_at)){
                    $this->expireLocked($locked,$payment);
                    return [$locked->fresh(),$payment->fresh(),false];
                }
                $payment->update(['payment_method'=>$data['payment_method']]);
                return [$locked->fresh(),$payment->fresh(),true];
            });
        }catch(\DomainException $e){return $this->error($e->getMessage(),409);}
        if(!$result[2])return $this->error('Payment deadline has passed. Payment expired.',409,['payment_status'=>'expired','order_status'=>'cancelled']);
        return $this->detail($result[0],$result[1]);
    }

    public function status(Request $request,string $orderId):JsonResponse
    {
        $order=$this->authorizedOrder($request,$orderId);
        if(!$order)return $this->notFound();
        $payment=$order->payments()->latest()->first();if(!$payment)return $this->notFound();
        $this->expireIfDue($payment);$payment->refresh();$order->refresh();
        $response=response()->json(['success'=>true,'message'=>'Payment status retrieved','data'=>[
            'payment_status'=>$payment->payment_status,'order_status'=>$order->order_status,
            'expires_at'=>$payment->expires_at?->toIso8601String(),'paid_at'=>$payment->paid_at?->toIso8601String(),
        ]]);
        $token=$request->header('X-Order-Tracking-Token')??$request->cookie('deskora_order_'.$order->id);
        return $token?$response->cookie('deskora_order_'.$order->id,$token,120,'/',null,app()->environment('production'),true,false,'Lax'):$response;
    }

    public function confirm(Request $request,string $orderId):JsonResponse
    {
        $order=$this->authorizedOrder($request,$orderId);
        if(!$order)return $this->notFound();
        try{
            $result=DB::transaction(function()use($order):array{
                $locked=Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                $payment=Payment::where('order_id',$locked->id)->lockForUpdate()->firstOrFail();
                if($payment->payment_status==='paid')return [$locked,$payment,'already_paid'];
                if($payment->payment_status!=='pending'||$locked->order_status!=='pending_payment')throw new \DomainException('This payment is no longer payable.');
                if($locked->items()->doesntExist())throw new \DomainException('This order has no payable items.');
                if(!$payment->expires_at||now()->greaterThanOrEqualTo($payment->expires_at)){
                    $this->expireLocked($locked,$payment);
                    return [$locked->fresh(),$payment->fresh(),'expired'];
                }
                if(!in_array($payment->payment_method,self::METHODS,true))throw new \DomainException('Select a payment method before confirming.');

                $items=$locked->items()->orderBy('id')->get();
                $inventoryRows=[];
                foreach($items as $item){
                    $source=$item->product_variant_id?'variant':'product';
                    $sourceId=$item->product_variant_id??$item->product_id;
                    $inventoryRows[$source.':'.$sourceId]=['source'=>$source,'source_id'=>$sourceId];
                }
                ksort($inventoryRows);
                $lockedInventory=[];
                foreach($inventoryRows as $key=>$source){
                    $column=$source['source']==='variant'?'product_variant_id':'product_id';
                    $lockedInventory[$key]=Inventory::query()->where($column,$source['source_id'])->lockForUpdate()->first();
                }
                $deductions=[];
                foreach($items as $item){
                    $source=$item->product_variant_id?'variant':'product';$sourceId=$item->product_variant_id??$item->product_id;$key=$source.':'.$sourceId;
                    $inventory=$lockedInventory[$key]??null;
                    $deductions[$key]=($deductions[$key]??0)+$item->quantity;
                    if(!$inventory||$inventory->quantity<$deductions[$key]){
                        $payment->update(['payment_status'=>'failed']);
                        $locked->update(['order_status'=>'cancelled','cancelled_at'=>now()]);
                        $locked->statusHistories()->create(['status'=>'cancelled','note'=>'Payment failed: insufficient stock at confirmation.']);
                        return [$locked->fresh(),$payment->fresh(),'stock_failed'];
                    }
                }
                foreach($items as $item){
                    $source=$item->product_variant_id?'variant':'product';$sourceId=$item->product_variant_id??$item->product_id;$key=$source.':'.$sourceId;
                    $movementQuery=InventoryMovement::where('reference_type','payment')->where('reason','payment')->where('reference_id',$payment->id);
                    if($item->product_variant_id)$movementQuery->where('product_variant_id',$item->product_variant_id);
                    else $movementQuery->where('product_id',$item->product_id);
                    if($movementQuery->exists())continue;
                    $inventory=$lockedInventory[$key];
                    $inventory->decrement('quantity',$item->quantity);
                    InventoryMovement::create([
                        'product_id'=>$item->product_variant_id?null:$item->product_id,
                        'product_variant_id'=>$item->product_variant_id,'quantity_change'=>-$item->quantity,
                        'reason'=>'payment','reference_type'=>'payment','reference_id'=>$payment->id,
                    ]);
                }
                $paidAt=now();
                $payment->update(['payment_status'=>'paid','paid_at'=>$paidAt]);
                $locked->update(['order_status'=>'processing','paid_at'=>$paidAt]);
                $locked->statusHistories()->create(['status'=>'processing','note'=>'Payment confirmed successfully.']);
                return [$locked->fresh(),$payment->fresh(),'paid'];
            },3);
        }catch(\DomainException $e){return $this->error($e->getMessage(),409);}
        [$order,$payment,$outcome]=$result;
        if($outcome==='expired')return $this->error('Payment deadline has passed. Payment expired.',409,['payment_status'=>'expired','order_status'=>'cancelled']);
        if($outcome==='stock_failed')return $this->error('Payment could not be completed because stock is no longer sufficient. No stock was deducted.',409,['payment_status'=>'failed','order_status'=>'cancelled']);
        $response=$this->paidResponse($order,$payment);
        $token=$request->header('X-Order-Tracking-Token')??$request->cookie('deskora_order_'.$order->id);
        return $token?$response->cookie('deskora_order_'.$order->id,$token,120,'/',null,app()->environment('production'),true,false,'Lax'):$response;
    }

    public function expireDue():int
    {
        $count=0;
        Payment::where('payment_status','pending')->whereNotNull('expires_at')->where('expires_at','<=',now())->orderBy('id')->chunkById(100,function($payments)use(&$count):void{
            foreach($payments as $payment){
                $changed=DB::transaction(function()use($payment):bool{
                    $order=Order::whereKey($payment->order_id)->lockForUpdate()->first();
                    $lockedPayment=Payment::whereKey($payment->id)->lockForUpdate()->first();
                    if(!$order||!$lockedPayment||$lockedPayment->payment_status!=='pending'||!$lockedPayment->expires_at||now()->lt($lockedPayment->expires_at))return false;
                    $this->expireLocked($order,$lockedPayment);return true;
                });
                if($changed)$count++;
            }
        });
        return $count;
    }

    private function expireIfDue(Payment $payment):void
    {
        if($payment->payment_status==='pending'&&$payment->expires_at&&now()->greaterThanOrEqualTo($payment->expires_at)){
            DB::transaction(function()use($payment):void{
                $order=Order::whereKey($payment->order_id)->lockForUpdate()->first();$locked=Payment::whereKey($payment->id)->lockForUpdate()->first();
                if($order&&$locked&&$locked->payment_status==='pending'&&$locked->expires_at&&now()->greaterThanOrEqualTo($locked->expires_at)){
                    if($order->order_status==='pending_payment')$this->expireLocked($order,$locked);
                    else{
                        $locked->update(['payment_status'=>'failed']);
                        $order->update(['order_status'=>'cancelled','cancelled_at'=>now()]);
                        $order->statusHistories()->create(['status'=>'cancelled','note'=>'Payment failed because the order was cancelled before expiry.']);
                    }
                }
            });
        }
    }

    private function expireLocked(Order $order,Payment $payment):void
    {
        if($payment->payment_status!=='pending')return;
        $payment->update(['payment_status'=>'expired']);
        if($order->order_status==='pending_payment'){
            $order->update(['order_status'=>'cancelled','cancelled_at'=>now()]);
            $order->statusHistories()->create(['status'=>'cancelled','note'=>'Payment expired before confirmation.']);
        }
    }

    private function authorizedOrder(Request $request,string $orderId):?Order
    {
        $token=$request->cookie('deskora_order_'.$orderId)??$request->header('X-Order-Tracking-Token');
        if(!is_string($token)||!preg_match('/^[a-f0-9]{64}$/',$token))return null;
        return Order::whereKey($orderId)->where('tracking_token_hash',hash('sha256',$token))->first();
    }

    private function detail(Order $order,Payment $payment):JsonResponse
    {
        $response=response()->json(['success'=>true,'message'=>'Payment retrieved','data'=>[
            'order_id'=>$order->id,'order_number'=>$order->order_number,'payment_id'=>$payment->id,
            'payment_status'=>$payment->payment_status,'order_status'=>$order->order_status,
            'payment_method'=>$payment->payment_method,'amount'=>$payment->amount,
            'transaction_reference'=>$payment->transaction_reference,'created_at'=>$payment->created_at?->toIso8601String(),
            'expires_at'=>$payment->expires_at?->toIso8601String(),'paid_at'=>$payment->paid_at?->toIso8601String(),
            'items'=>$order->items()->get()->map(fn($i)=>['product_name'=>$i->product_name,'sku'=>$i->sku,'quantity'=>$i->quantity,'unit_price'=>$i->unit_price,'subtotal'=>$i->subtotal]),
        ]]);
        $token=decrypt($order->tracking_token_ciphertext);
        return $response->cookie('deskora_order_'.$order->id,$token,120,'/',null,app()->environment('production'),true,false,'Lax');
    }

    private function paidResponse(Order $order,Payment $payment):JsonResponse
    {
        return response()->json(['success'=>true,'message'=>'Simulated payment successful','data'=>[
            'order_id'=>$order->id,'order_number'=>$order->order_number,'payment_status'=>$payment->payment_status,
            'order_status'=>$order->order_status,'payment_method'=>$payment->payment_method,'amount'=>$payment->amount,
            'transaction_reference'=>$payment->transaction_reference,'paid_at'=>$payment->paid_at?->toIso8601String(),
        ]]);
    }

    private function notFound():JsonResponse{return $this->error('Order or payment not found.',404);}
    private function error(string $message,int $status,array $details=[]):JsonResponse
    {
        return response()->json(['success'=>false,'message'=>$message]+$details,$status);
    }
}

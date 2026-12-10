<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request):JsonResponse
    {
        $period=max(1,min(365,(int)$request->query('days',30)));
        $since=now()->subDays($period);
        $statusCounts=Order::query()->select('order_status',DB::raw('count(*) as aggregate'))->groupBy('order_status')->pluck('aggregate','order_status');
        $paidQuery=Payment::query()->where('payment_status','paid')->whereNotNull('paid_at');
        $paidTotal=(clone $paidQuery)->sum('amount');
        $periodRevenue=(clone $paidQuery)->where('paid_at','>=',$since)->sum('amount');
        $previousRevenue=(clone $paidQuery)->whereBetween('paid_at',[$since->copy()->subDays($period),$since])->sum('amount');
        $recentOrders=Order::query()->with('payments')->latest()->limit(8)->get()->map(fn(Order $order)=>[
            'id'=>$order->id,'order_number'=>$order->order_number,'customer_name'=>$order->customer_name,
            'created_at'=>$order->created_at?->toIso8601String(),'grand_total'=>$order->grand_total,
            'payment_status'=>$order->payments->first()?->payment_status,'order_status'=>$order->order_status,
        ]);
        $lowThreshold=max(1,(int)config('deskora.low_stock_threshold',5));
        $lowStock=Inventory::with(['product.category','variant.product.category'])->where('quantity','<=',$lowThreshold)->orderBy('quantity')->limit(10)->get()->map(function(Inventory $inventory){
            $product=$inventory->product??$inventory->variant?->product;
            return ['inventory_id'=>$inventory->id,'product_name'=>$product?->name??'Unavailable product','sku'=>$inventory->variant?->sku??$product?->sku,'quantity'=>$inventory->quantity,'category'=>$product?->category?->name];
        });
        return response()->json(['success'=>true,'message'=>'Dashboard analytics retrieved','data'=>[
            'summary'=>['total_products'=>Product::count(),'total_categories'=>Category::count(),'total_orders'=>Order::count(),
                'pending_payments'=>Payment::where('payment_status','pending')->count(),'paid_orders'=>Order::whereHas('payments',fn($q)=>$q->where('payment_status','paid'))->count(),
                'total_revenue'=>(string)$paidTotal],
            'revenue'=>['period_days'=>$period,'current'=>(string)$periodRevenue,'previous'=>(string)$previousRevenue],
            'orders_by_status'=>collect(['pending_payment','processing','shipped','completed','cancelled'])->mapWithKeys(fn($status)=>[$status=>(int)($statusCounts[$status]??0)]),
            'recent_orders'=>$recentOrders,'low_stock_threshold'=>$lowThreshold,'low_stock'=>$lowStock,
        ]]);
    }
}

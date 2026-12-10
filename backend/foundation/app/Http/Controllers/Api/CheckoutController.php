<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    private const COOKIE = 'deskora_guest_cart';

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'full_name' => ['required','string','min:2','max:120','regex:/^[\pL\pM .\'-]+$/u'],
            'email' => ['required','email:rfc','max:254'],
            'phone' => ['required','string','min:8','max:24','regex:/^[+()\d .-]+$/'],
            'shipping_address' => ['required','string','min:12','max:1000'],
        ]);
        $token = $this->cartToken($request);
        if (!$token) return $this->error('Your cart has expired. Please return to your cart.', 410);
        $tokenHash = hash('sha256', $token);
        $idempotencyKey = trim((string) $request->header('Idempotency-Key'));
        if ($idempotencyKey === '') $idempotencyKey = 'deskora-checkout|'.hash('sha256',$tokenHash);
        if (strlen($idempotencyKey) > 255) return $this->error('Invalid idempotency key.', 422);
        $idempotencyKey = hash('sha256',$tokenHash.'|'.$idempotencyKey);
        $persistedIdempotencyKey = substr($idempotencyKey, 0, 64);

        try {
            $order = DB::transaction(function () use ($data, $tokenHash, $persistedIdempotencyKey): Order {
                $cart = Cart::where('guest_token_hash', $tokenHash)->where('expires_at', '>', now())->lockForUpdate()->first();
                if (!$cart) {
                    if ($existing = Order::where('idempotency_key',$persistedIdempotencyKey)->first()) {
                        if ($existing->customer_email !== $data['email']) throw new \DomainException('This idempotency key has already been used.');
                        $existing->setAttribute('issued_tracking_token',decrypt($existing->tracking_token_ciphertext));
                        return $existing->load(['items','payments']);
                    }
                    throw new \DomainException('Your cart has expired. Please return to your cart.');
                }
                if ($existing = Order::where('idempotency_key', $persistedIdempotencyKey)->first()) {
                    if ($existing->customer_email !== $data['email']) throw new \DomainException('This idempotency key has already been used.');
                    $existing->setAttribute('issued_tracking_token', decrypt($existing->tracking_token_ciphertext));
                    return $existing->load(['items','payments']);
                }
                if ($cart->items()->doesntExist()) throw new \DomainException('Your cart is empty.');
                $items = CartItem::where('cart_id', $cart->id)->with(['product'=>fn($query)=>$query->withTrashed()->with(['category','images']),'variant'])->lockForUpdate()->get();
                if ($items->isEmpty()) throw new \DomainException('Your cart is empty.');

                $lines = [];
                $subtotal = 0;
                foreach ($items as $item) {
                    $product = $item->product;
                    $variant = $item->variant;
                    $active = $product && !$product->trashed() && $product->is_active && $product->category?->is_active
                        && (!$item->product_variant_id || ($variant && $variant->is_active));
                    if (!$active) throw new \DomainException(($product?->name ?? 'A product').' is no longer available. Refresh your cart.');
                    if (!$item->product_variant_id && $product->variants()->where('is_active',true)->exists()) throw new \DomainException('Choose an available option for '.$product->name.'.');
                    $inventoryQuery = Inventory::where($item->product_variant_id ? 'product_variant_id' : 'product_id', $item->product_variant_id ?? $product->id)->lockForUpdate();
                    $stock = (int) ($inventoryQuery->value('quantity') ?? 0);
                    if ($item->quantity < 1 || $item->quantity > $stock) throw new \DomainException($product->name.' has only '.$stock.' item(s) available.');
                    $unitPrice = (float) ($item->product_variant_id ? ($variant->price ?? $product->price) : $product->price);
                    if (!$item->product_variant_id && (int) $product->discount_percentage > 0) $unitPrice = round($unitPrice * (100 - (int) $product->discount_percentage) / 100, 2);
                    $lineSubtotal = round($unitPrice * $item->quantity, 2);
                    $subtotal += $lineSubtotal;
                    $lines[] = ['item'=>$item,'product'=>$product,'variant'=>$variant,'unit_price'=>$unitPrice,'subtotal'=>$lineSubtotal];
                }

                $trackingToken = bin2hex(random_bytes(32));
                $orderNumber='DSK-'.now()->format('Ymd').'-'.strtoupper(Str::random(12));
                $order = Order::create([
                    'order_number' => $orderNumber,
                    'tracking_token_hash' => hash('sha256', $trackingToken),
                    'tracking_token_ciphertext' => encrypt($trackingToken),
                    'customer_name' => $data['full_name'], 'customer_email' => $data['email'],
                    'customer_phone' => $data['phone'], 'shipping_address' => $data['shipping_address'],
                    'shipping_city' => 'Not specified', 'shipping_province' => 'Not specified', 'shipping_postal_code' => '',
                    'order_status' => 'pending_payment', 'subtotal' => $subtotal,
                    'shipping_cost' => 0, 'grand_total' => $subtotal,
                    'idempotency_key' => $persistedIdempotencyKey,
                ]);

                foreach ($lines as $line) {
                    $product = $line['product']; $variant = $line['variant']; $item = $line['item'];
                    OrderItem::create([
                        'order_id'=>$order->id, 'product_id'=>$product->id, 'product_variant_id'=>$variant?->id,
                        'product_name'=>$product->name, 'sku'=>$variant?->sku ?? $product->sku,
                        'product_slug'=>$product->slug, 'product_image'=>$product->images->first()?->url,
                        'unit_price'=>$line['unit_price'], 'quantity'=>$item->quantity, 'subtotal'=>$line['subtotal'],
                    ]);
                }
                $order->statusHistories()->create(['status'=>'pending_payment','note'=>'Order placed; awaiting payment.']);
                $paymentCreatedAt=now();
                Payment::create([
                    'order_id'=>$order->id, 'transaction_reference'=>'SIM-'.strtoupper(Str::random(16)),
                    'payment_method'=>null,'amount'=>$subtotal,'payment_status'=>'pending',
                    'created_at'=>$paymentCreatedAt,'expires_at'=>$paymentCreatedAt->copy()->addMinutes(5),'idempotency_key'=>null,
                ]);
                $order->update(['expires_at'=>$order->payments()->value('expires_at')]);
                CartItem::where('cart_id',$cart->id)->delete();
                $order->setAttribute('issued_tracking_token', $trackingToken);
                return $order->load(['items','payments']);
            }, 3);
        } catch (\DomainException $exception) {
            return $this->error($exception->getMessage(), 422);
        } catch (QueryException $exception) {
            if ($exception->getCode() === '23505') {
                $existing = Order::where('idempotency_key',$persistedIdempotencyKey)->with(['items','payments'])->first();
                if ($existing && $existing->tracking_token_hash === $tokenHash && $existing->customer_email === $data['email']) return $this->createdResponse($existing, $existing->tracking_token_ciphertext ? decrypt($existing->tracking_token_ciphertext) : null);
            }
            throw $exception;
        }

        $trackingToken = $order->getAttribute('issued_tracking_token');
        return $this->createdResponse($order, $trackingToken);
    }

    private function cartToken(Request $request): ?string
    {
        $token = $request->cookie(self::COOKIE);
        if (!is_string($token)) $token = $request->header('X-Guest-Cart-Token');
        if (!is_string($token)) return null;
        $token = trim($token, '"');
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            try { $token = decrypt($token); } catch (\Throwable) { return null; }
        }
        return preg_match('/^[a-f0-9]{64}$/', $token) ? $token : null;
    }

    private function createdResponse(Order $order, ?string $trackingToken): JsonResponse
    {
        $response=response()->json(['success'=>true,'message'=>'Order created','data'=>[
            'id'=>$order->id,'order_number'=>$order->order_number,'tracking_token'=>$trackingToken,
            'order_status'=>$order->order_status,'payment_status'=>$order->payments->first()?->payment_status,
            'items'=>$order->items->map(fn(OrderItem $item)=>[
                'product_name'=>$item->product_name,'sku'=>$item->sku,'product_slug'=>$item->product_slug,
                'product_image'=>$item->product_image,'unit_price'=>$item->unit_price,'quantity'=>$item->quantity,'subtotal'=>$item->subtotal,
            ]),'subtotal'=>$order->subtotal,'shipping_fee'=>$order->shipping_cost,'grand_total'=>$order->grand_total,
            'created_at'=>$order->created_at?->toIso8601String(),'payment_expires_at'=>$order->payments->first()?->expires_at?->toIso8601String(),
        ]],201);
        if($trackingToken) $response->cookie('deskora_order_'.$order->id,$trackingToken,120,'/',null,app()->environment('production'),true,false,'Lax');
        return $response;
    }

    private function error(string $message,int $status): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>$message],$status);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    private const COOKIE = 'deskora_guest_cart';
    private const TTL_DAYS = 30;

    public function show(Request $request): JsonResponse
    {
        $cart = $this->resolveCart($request, false);
        return response()->json(['success' => true, 'message' => 'Cart retrieved', 'data' => $this->serializeCart($cart)]);
    }

    public function add(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'uuid', 'exists:products,id'],
            'product_variant_id' => ['nullable', 'uuid', 'exists:product_variants,id'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:1000'],
        ]);

        $cart = $this->resolveCart($request, true);
        $newToken = $cart->getAttribute('plain_token');
        $quantity = (int) ($data['quantity'] ?? 1);
        $product = Product::query()->withTrashed()->findOrFail($data['product_id']);
        $variantId = $data['product_variant_id'] ?? null;
        $variant = $variantId ? ProductVariant::where('product_id', $product->id)->where('is_active', true)->find($variantId) : null;
        if (!$product->is_active || $product->trashed() || !$product->category()->where('is_active', true)->exists()) {
            return $this->failure('This product is no longer available.', 422);
        }
        if ($variantId && !$variant) return $this->failure('This product option is no longer available.', 422);
        if (!$variantId && $product->variants()->where('is_active', true)->exists()) {
            return $this->failure('Choose an available product option before adding it.', 422);
        }

        try {
            DB::transaction(function () use ($cart, $product, $variant, $variantId, $quantity): void {
                $stock = $this->stock($product->id, $variantId, true);
                $itemQuery = CartItem::where('cart_id', $cart->id)->where('product_id', $product->id);
                if ($variantId) $itemQuery->where('product_variant_id', $variantId); else $itemQuery->whereNull('product_variant_id');
                $item = $itemQuery->lockForUpdate()->first();
                $newQuantity = ($item?->quantity ?? 0) + $quantity;
                if ($stock < $newQuantity) throw new \DomainException('Only '.$stock.' item(s) are currently available.');
                if ($item) $item->update(['quantity' => $newQuantity]);
                else CartItem::create(['cart_id' => $cart->id, 'product_id' => $product->id, 'product_variant_id' => $variant?->id, 'quantity' => $quantity]);
            });
        } catch (\DomainException $e) {
            return $this->failure($e->getMessage(), 422);
        } catch (QueryException $e) {
            if (!$this->cartIsActive($cart)) return $this->failure('This cart has expired. Please start a new cart.', 410);
            if ($e->getCode() === '23505') {
                $itemQuery=CartItem::where('cart_id',$cart->id)->where('product_id',$product->id);if($variantId)$itemQuery->where('product_variant_id',$variantId);else$itemQuery->whereNull('product_variant_id');$item=$itemQuery->first();
                if ($item && $item->quantity+$quantity <= $this->stock($product->id,$variantId)) {
                    DB::transaction(fn () => CartItem::whereKey($item->id)->lockForUpdate()->firstOrFail()->increment('quantity',$quantity));
                } else return $this->failure('Cart changed concurrently or stock is no longer sufficient. Refresh and try again.',409);
            } else throw $e;
        }

        $response = response()->json(['success' => true, 'message' => 'Product added to cart', 'data' => $this->serializeCart($cart->fresh())]);
        return $newToken ? $response->withCookie($this->cartCookie($newToken)) : $response;
    }

    public function update(Request $request, string $itemId): JsonResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:1000']]);
        $cart = $this->resolveCart($request, false);
        if (!$cart) return $this->failure('Cart item not found.', 404);
        $item = CartItem::where('cart_id', $cart->id)->whereKey($itemId)->first();
        if (!$item) return $this->failure('Cart item not found.', 404);
        $product = Product::withTrashed()->find($item->product_id);
        $variant = $item->product_variant_id ? ProductVariant::find($item->product_variant_id) : null;
        if (!$product || $product->trashed() || !$product->is_active || ($item->product_variant_id && (!$variant || !$variant->is_active))) {
            return $this->failure('This product is no longer available.', 422);
        }
        try {
            DB::transaction(function () use ($cart, $item, $data): void {
                $this->stock($item->product_id, $item->product_variant_id, true);
                $stock = $this->stock($item->product_id, $item->product_variant_id);
                if ($data['quantity'] > $stock) throw new \DomainException('Only '.$stock.' item(s) are currently available.');
                CartItem::where('cart_id', $cart->id)->whereKey($item->id)->lockForUpdate()->firstOrFail()->update(['quantity' => $data['quantity']]);
            });
        } catch (\DomainException $e) { return $this->failure($e->getMessage(), 422); }
        return response()->json(['success' => true, 'message' => 'Cart updated', 'data' => $this->serializeCart($cart->fresh())]);
    }

    public function remove(Request $request, ?string $itemId = null): JsonResponse
    {
        $cart = $this->resolveCart($request, false);
        if (!$cart) return response()->json(['success' => true, 'message' => 'Cart is empty', 'data' => $this->emptyCart()]);
        if ($itemId) CartItem::where('cart_id', $cart->id)->whereKey($itemId)->delete();
        else CartItem::where('cart_id', $cart->id)->delete();
        return response()->json(['success' => true, 'message' => 'Cart updated', 'data' => $this->serializeCart($cart->fresh())]);
    }

    private function resolveCart(Request $request, bool $create): ?Cart
    {
        $plain = $request->cookie(self::COOKIE);
        if (is_string($plain)) {
            $plain = trim($plain, '"');
            if (!preg_match('/^[a-f0-9]{64}$/', $plain)) {
                try {
                    $decrypted = decrypt($plain);
                    if (is_string($decrypted)) $plain = $decrypted;
                } catch (\Throwable) {
                    // The guest cart cookie is intentionally an opaque raw token.
                }
            }
        }
        if (is_string($plain) && preg_match('/^[a-f0-9]{64}$/', $plain)) {
            $cart = Cart::where('guest_token_hash', hash('sha256', $plain))->first();
            if ($cart && $cart->expires_at->isFuture()) return $cart;
            if ($cart) {
                $cart->delete();
                if (!$create) return null;
            }
        }
        if (!$create) return null;
        $plain = bin2hex(random_bytes(32));
        $cart = Cart::create(['guest_token_hash' => hash('sha256', $plain), 'expires_at' => now()->addDays(self::TTL_DAYS)]);
        $cart->setAttribute('plain_token', $plain);
        return $cart;
    }

    private function cartCookie(?string $plain)
    {
        if (!$plain) return null;
        // The storefront and API are on separate HTTPS domains in staging; allow
        // the guest-cart token on cross-site fetches (CORS + credentials).
        $secure = app()->environment('production', 'staging');
        return cookie(self::COOKIE, $plain, self::TTL_DAYS * 24 * 60, '/', null, $secure, true, false, $secure ? 'none' : 'lax');
    }

    private function stock(string $productId, ?string $variantId, bool $lock = false): int
    {
        $query = Inventory::query()->where($variantId ? 'product_variant_id' : 'product_id', $variantId ?? $productId);
        if ($lock) $query->lockForUpdate();
        return (int) ($query->value('quantity') ?? 0);
    }

    private function serializeCart(?Cart $cart): array
    {
        if (!$cart) return $this->emptyCart();
        $items = CartItem::where('cart_id', $cart->id)->with(['product' => fn ($q) => $q->withTrashed()->with(['category','images']), 'variant'])->orderBy('created_at')->get();
        $data = $items->map(function (CartItem $item): array {
            $product = $item->product;
            $variant = $item->variant;
            $active = $product && !$product->trashed() && $product->is_active && $product->category?->is_active && (!$item->product_variant_id || ($variant && $variant->is_active));
            $unitPrice = (float) ($variant?->price ?? $product?->price ?? 0);
            if (!$variant && $product && (int) $product->discount_percentage > 0) $unitPrice = round($unitPrice * (100 - (int) $product->discount_percentage) / 100, 2);
            $stock = $active ? $this->stock($product->id, $item->product_variant_id) : 0;
            $image = $product?->images?->first();
            return [
                'id' => $item->id, 'product_id' => $item->product_id, 'product_variant_id' => $item->product_variant_id,
                'product_name' => $product?->name ?? 'Unavailable product', 'product_slug' => $product?->slug,
                'variant_name' => $variant?->name, 'image' => $image?->url, 'sku' => $variant?->sku ?? $product?->sku,
                'unit_price' => number_format($unitPrice, 2, '.', ''), 'quantity' => $item->quantity,
                'subtotal' => number_format($unitPrice * $item->quantity, 2, '.', ''),
                'available' => $active && $stock > 0, 'stock_quantity' => $stock,
                'quantity_exceeds_stock' => $active && $item->quantity > $stock,
                'price_changed' => false,
            ];
        });
        $totalQuantity = $data->sum('quantity');
        $subtotal = $data->sum(fn ($item) => (float) $item['subtotal']);
        return ['id' => $cart->id, 'items' => $data->values(), 'total_quantity' => $totalQuantity, 'subtotal' => number_format($subtotal, 2, '.', ''), 'total' => number_format($subtotal, 2, '.', ''), 'expires_at' => $cart->expires_at->toIso8601String()];
    }

    private function emptyCart(): array { return ['id' => null, 'items' => [], 'total_quantity' => 0, 'subtotal' => '0.00', 'total' => '0.00', 'expires_at' => null]; }

    private function failure(string $message, int $status): JsonResponse { return response()->json(['success' => false, 'message' => $message], $status); }
}

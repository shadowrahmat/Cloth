<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\GuestSession;
use Illuminate\Http\Request;

class CartService
{
    public function getOrCreateCart(Request $request): Cart
    {
        $userId = $request->user('sanctum')?->id;
        $sessionId = GuestSession::id($request);

        if ($userId) {
            $cart = Cart::where('user_id', $userId)->first();
            if (! $cart) {
                $cart = Cart::create([
                    'user_id' => $userId,
                    'session_id' => $sessionId,
                ]);
            }

            return $cart;
        }

        $cart = Cart::where('session_id', $sessionId)->first();
        if (! $cart) {
            $cart = Cart::create([
                'session_id' => $sessionId,
            ]);
        }

        return $cart;
    }

    /**
     * What one unit costs right now. The cart row keeps the price from the day the item was
     * added, so the cart page and checkout ask this instead; otherwise a finished sale or a
     * price change would never reach a bag that was filled earlier.
     */
    public function currentPrice(Product $product, ?ProductVariant $variant = null): float
    {
        $price = $product->effective_price;

        // A variant price only wins when it is a genuinely different price for that variant.
        // Variants that just repeat the product's regular price must not cancel its sale price.
        if ($variant && $variant->price && $variant->price > 0 && abs((float) $variant->price - (float) $product->price) > 0.009) {
            $price = (float) $variant->price;
        }

        return $price;
    }

    public function getCartDetails(Cart $cart): array
    {
        $cart->load(['items.product.category', 'items.variant']);

        $items = $cart->items->map(function ($item) {
            $product = $item->product;
            $variant = $item->variant;
            $price = $product ? $this->currentPrice($product, $variant) : (float) $item->price;

            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'variant_id' => $item->variant_id,
                'name' => $product?->name ?? 'Unknown item',
                'slug' => $product?->slug ?? '',
                'sku' => $variant?->sku ?? $product?->sku ?? '',
                'price' => $price,
                'quantity' => (int) $item->quantity,
                'color' => $item->color,
                'size' => $item->size,
                'image' => $variant?->image ?: $product?->featured_image,
                'subtotal' => round($price * $item->quantity, 2),
                'stock' => $variant ? $variant->stock : ($product ? $product->stock : 0),
            ];
        });

        $subtotal = round($items->sum('subtotal'), 2);
        $totalItems = $items->sum('quantity');

        return [
            'id' => $cart->id,
            'items' => $items,
            'subtotal' => $subtotal,
            'total_items' => $totalItems,
        ];
    }

    public function addItem(Cart $cart, int $productId, ?int $variantId = null, int $quantity = 1, ?string $color = null, ?string $size = null): CartItem
    {
        $product = Product::where('id', $productId)->where('status', 'published')->first();
        if (! $product) {
            throw new BusinessException('Product is unavailable or has not been published yet.');
        }

        $variant = null;

        if ($variantId) {
            $variant = ProductVariant::where('product_id', $productId)->where('id', $variantId)->first();
            if (! $variant || ! $variant->is_active) {
                throw new BusinessException('The selected product option is inactive or unavailable.');
            }
            if (! $color && $variant->color) {
                $color = $variant->color;
            }
            if (! $size && $variant->size) {
                $size = $variant->size;
            }
        }

        $availableStock = $variant ? $variant->stock : $product->stock;
        if ($product->track_inventory && $availableStock < $quantity) {
            throw new BusinessException("Insufficient stock available for '{$product->name}' (Requested: {$quantity}, In stock: {$availableStock}).");
        }

        $price = $this->currentPrice($product, $variant);

        // Check if item already in cart with same variant or color/size
        $existing = $cart->items()
            ->where('product_id', $productId)
            ->where('variant_id', $variantId)
            ->where('color', $color)
            ->where('size', $size)
            ->first();

        if ($existing) {
            $newQuantity = $existing->quantity + $quantity;
            if ($product->track_inventory && $availableStock < $newQuantity) {
                throw new BusinessException("Cannot add more units. Total in bag ({$newQuantity}) exceeds available stock ({$availableStock}).");
            }
            $existing->increment('quantity', $quantity);

            return $existing->fresh();
        }

        return $cart->items()->create([
            'product_id' => $productId,
            'variant_id' => $variantId,
            'quantity' => $quantity,
            'price' => $price,
            'color' => $color,
            'size' => $size,
        ]);
    }

    public function updateQuantity(Cart $cart, int $itemId, int $quantity): ?CartItem
    {
        $item = $cart->items()->find($itemId);
        if (! $item) {
            return null;
        }

        if ($quantity <= 0) {
            $item->delete();

            return null;
        }

        $product = $item->product ?: Product::find($item->product_id);
        $variant = $item->variant ?: ($item->variant_id ? ProductVariant::find($item->variant_id) : null);

        if ($product && $product->track_inventory) {
            $availableStock = $variant ? $variant->stock : $product->stock;
            if ($availableStock < $quantity) {
                throw new BusinessException("Cannot set quantity to {$quantity}. Only {$availableStock} units available in stock.");
            }
        }

        $item->update(['quantity' => $quantity]);

        return $item->fresh();
    }

    public function removeItem(Cart $cart, int $itemId): bool
    {
        return (bool) $cart->items()->where('id', $itemId)->delete();
    }

    public function clearCart(Cart $cart): void
    {
        $cart->items()->delete();
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCartRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class CartController extends Controller
{
    /**
     * List the items of the current visitor's cart.
     */
    public function index(): JsonResponse
    {
        return response()->json($this->payload());
    }

    /**
     * Add a product to the current visitor's cart.
     */
    public function store(AddToCartRequest $request): JsonResponse
    {
        $cart = Cart::resolve();
        $product = Product::query()->whereKey($request->integer('product_id'))->firstOrFail();
        $delta = $request->integer('quantity');

        $available = (int) $product->batches()->sum('quantity');
        $requested = $delta + (int) ($cart->items()->where('product_id', $product->id)->value('quantity') ?? 0);

        if ($requested > $available) {
            return response()->json([
                'message' => "Solo hay {$available} unidades disponibles de {$product->name}.",
            ], 422);
        }

        $item = $cart->items()->where('product_id', $product->id)->first();

        if ($item === null) {
            $cart->items()->create(['product_id' => $product->id, 'quantity' => $delta]);
        } else {
            $item->increment('quantity', $delta);
        }

        return response()->json($this->payload(), 201);
    }

    /**
     * Replace the quantity of a product in the cart.
     */
    public function update(UpdateCartItemRequest $request, Product $product): JsonResponse
    {
        $cart = Cart::resolve();
        $item = $cart->items()->where('product_id', $product->id)->firstOrFail();

        $quantity = $request->integer('quantity');
        $available = (int) $product->batches()->sum('quantity');

        if ($quantity > $available) {
            return response()->json([
                'message' => "Solo hay {$available} unidades disponibles de {$product->name}.",
            ], 422);
        }

        $item->update(['quantity' => $quantity]);

        return response()->json($this->payload());
    }

    /**
     * Remove a product from the cart.
     */
    public function destroy(Product $product): JsonResponse
    {
        Cart::resolve()->items()->where('product_id', $product->id)->delete();

        return response()->json($this->payload());
    }

    /**
     * The cart summary shared by every endpoint.
     *
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $items = Cart::resolve()->items()->with('product')->get();

        return [
            'items' => $items->map(fn (CartItem $item): array => [
                'product_id' => $item->product_id,
                'name' => $item->product->name,
                'price' => (float) $item->product->price,
                'quantity' => $item->quantity,
            ]),
            'total' => (float) $items->sum(
                fn (CartItem $item): float => (float) $item->product->price * $item->quantity,
            ),
            'count' => (int) $items->sum('quantity'),
        ];
    }
}

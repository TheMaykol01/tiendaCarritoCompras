<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCartRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * List the items of the authenticated user's cart.
     */
    public function index(Request $peticion): JsonResponse
    {
        return response()->json($this->payload(Cart::forUser($peticion->user())));
    }

    /**
     * Add a product to the authenticated user's cart.
     */
    public function store(AddToCartRequest $peticion): JsonResponse
    {
        $carrito = Cart::forUser($peticion->user());
        $producto = Product::query()->whereKey($peticion->integer('product_id'))->firstOrFail();
        $incremento = $peticion->integer('quantity');

        $unidadesDisponibles = (int) $producto->batches()->sum('quantity');
        $unidadesSolicitadas = $incremento + (int) ($carrito->items()->where('product_id', $producto->id)->value('quantity') ?? 0);

        if ($unidadesSolicitadas > $unidadesDisponibles) {
            return response()->json([
                'message' => "Solo hay {$unidadesDisponibles} unidades disponibles de {$producto->name}.",
            ], 422);
        }

        $lineaCarrito = $carrito->items()->where('product_id', $producto->id)->first();

        if ($lineaCarrito === null) {
            $carrito->items()->create(['product_id' => $producto->id, 'quantity' => $incremento]);
        } else {
            $lineaCarrito->increment('quantity', $incremento);
        }

        return response()->json($this->payload($carrito), 201);
    }

    /**
     * Replace the quantity of a product in the cart.
     */
    public function update(UpdateCartItemRequest $peticion, Product $producto): JsonResponse
    {
        $carrito = Cart::forUser($peticion->user());
        $lineaCarrito = $carrito->items()->where('product_id', $producto->id)->firstOrFail();

        $cantidad = $peticion->integer('quantity');
        $unidadesDisponibles = (int) $producto->batches()->sum('quantity');

        if ($cantidad > $unidadesDisponibles) {
            return response()->json([
                'message' => "Solo hay {$unidadesDisponibles} unidades disponibles de {$producto->name}.",
            ], 422);
        }

        $lineaCarrito->update(['quantity' => $cantidad]);

        return response()->json($this->payload($carrito));
    }

    /**
     * Remove a product from the cart.
     */
    public function destroy(Request $peticion, Product $producto): JsonResponse
    {
        $carrito = Cart::forUser($peticion->user());
        $carrito->items()->where('product_id', $producto->id)->delete();

        return response()->json($this->payload($carrito));
    }

    /**
     * The cart summary shared by every endpoint.
     *
     * @return array<string, mixed>
     */
    private function payload(Cart $carrito): array
    {
        $lineasCarrito = $carrito->items()->with('product')->get();

        return [
            'items' => $lineasCarrito->map(fn (CartItem $lineaCarrito): array => [
                'product_id' => $lineaCarrito->product_id,
                'name' => $lineaCarrito->product->name,
                'price' => (float) $lineaCarrito->product->price,
                'quantity' => $lineaCarrito->quantity,
            ]),
            'total' => (float) $lineasCarrito->sum(
                fn (CartItem $lineaCarrito): float => (float) $lineaCarrito->product->price * $lineaCarrito->quantity,
            ),
            'count' => (int) $lineasCarrito->sum('quantity'),
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Actions\RegisterStockMovement;
use App\Enums\MovementType;
use App\Enums\OrderStatus;
use App\Exceptions\InsufficientStock;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    /**
     * Turn the authenticated user's cart into a paid order, reserving the batch units.
     */
    public function store(RegisterStockMovement $movimiento, Request $peticion): JsonResponse
    {
        $usuario = $peticion->user();
        $carrito = Cart::forUser($usuario);
        $lineasCarrito = $carrito->items()->with('product')->get();

        if ($lineasCarrito->isEmpty()) {
            return response()->json(['message' => 'Tu carrito está vacío.'], 422);
        }

        $productoNoDisponible = $lineasCarrito->first(
            fn (CartItem $lineaCarrito): bool => $lineaCarrito->product === null || ! $lineaCarrito->product->is_active,
        );

        if ($productoNoDisponible !== null) {
            return response()->json([
                'message' => "{$productoNoDisponible->product->name} ya no está disponible en el catálogo.",
            ], 422);
        }

        try {
            $pedido = DB::transaction(function () use ($movimiento, $lineasCarrito, $usuario): Order {
                $pedido = Order::create([
                    'user_id' => $usuario->id,
                    'status' => OrderStatus::Pending,
                    'customer_name' => $usuario->name,
                    'customer_email' => $usuario->email,
                    'total' => 0,
                ]);

                $total = 0.0;

                foreach ($lineasCarrito as $lineaCarrito) {
                    $movimiento($lineaCarrito->product->stockBatch(), MovementType::Out, $lineaCarrito->quantity, $usuario);

                    $pedido->items()->create([
                        'product_id' => $lineaCarrito->product_id,
                        'product_name' => $lineaCarrito->product->name,
                        'unit_price' => $lineaCarrito->product->price,
                        'quantity' => $lineaCarrito->quantity,
                    ]);

                    $total += (float) $lineaCarrito->product->price * $lineaCarrito->quantity;
                }

                $pedido->update(['status' => OrderStatus::Paid, 'total' => $total]);

                return $pedido;
            });
        } catch (InsufficientStock $excepcion) {
            $lote = $excepcion->lote;
            $nombre = $lote->product?->name ?? $lote->batch_number;

            return response()->json([
                'message' => "Solo hay {$lote->quantity} unidades disponibles de {$nombre}.",
            ], 422);
        }

        $carrito->items()->delete();

        return response()->json([
            'message' => "¡Pedido #{$pedido->id} completado!",
            'redirect' => route('orders.show', $pedido),
        ]);
    }
}

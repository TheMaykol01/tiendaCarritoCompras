<?php

namespace App\Http\Controllers;

use App\Actions\RegisterStockMovement;
use App\Enums\MovementType;
use App\Enums\OrderStatus;
use App\Exceptions\InsufficientStock;
use App\Http\Requests\CheckoutRequest;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    /**
     * Turn the current cart into a paid order, reserving the batch units.
     */
    public function store(RegisterStockMovement $movement, CheckoutRequest $request): JsonResponse
    {
        $items = Cart::resolve()->items()->with('product')->get();

        if ($items->isEmpty()) {
            return response()->json(['message' => 'Tu carrito está vacío.'], 422);
        }

        $unavailable = $items->first(
            fn (CartItem $item): bool => $item->product === null || ! $item->product->is_active,
        );

        if ($unavailable !== null) {
            return response()->json([
                'message' => "{$unavailable->product->name} ya no está disponible en el catálogo.",
            ], 422);
        }

        try {
            $order = DB::transaction(function () use ($movement, $items, $request): Order {
                $order = Order::create([
                    'user_id' => $request->user()?->id,
                    'status' => OrderStatus::Pending,
                    'customer_name' => $request->user()?->name ?? (string) $request->string('customer_name'),
                    'customer_email' => $request->user()?->email ?? (string) $request->string('customer_email'),
                    'total' => 0,
                ]);

                $total = 0.0;

                foreach ($items as $item) {
                    $movement($item->product->stockBatch(), MovementType::Out, $item->quantity, $request->user());

                    $order->items()->create([
                        'product_id' => $item->product_id,
                        'product_name' => $item->product->name,
                        'unit_price' => $item->product->price,
                        'quantity' => $item->quantity,
                    ]);

                    $total += (float) $item->product->price * $item->quantity;
                }

                $order->update(['status' => OrderStatus::Paid, 'total' => $total]);

                return $order;
            });
        } catch (InsufficientStock $exception) {
            $batch = $exception->batch;
            $name = $batch->product?->name ?? $batch->batch_number;

            return response()->json([
                'message' => "Solo hay {$batch->quantity} unidades disponibles de {$name}.",
            ], 422);
        }

        Cart::resolve()->items()->delete();

        return response()->json([
            'message' => "¡Pedido #{$order->id} completado!",
            'redirect' => route('orders.show', $order),
        ]);
    }

    /**
     * Show the confirmation page of the given order.
     */
    public function show(Order $order): View
    {
        return view('pages.orders.show', [
            'order' => $order->load('items.product'),
        ]);
    }
}

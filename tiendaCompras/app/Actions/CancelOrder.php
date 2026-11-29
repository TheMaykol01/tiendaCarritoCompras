<?php

namespace App\Actions;

use App\Enums\MovementType;
use App\Enums\OrderStatus;
use App\Exceptions\OrderCannotBeCancelled;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Cancels an order and returns the units reserved at checkout to the inventory.
 */
final class CancelOrder
{
    public function __construct(private RegisterStockMovement $movimiento) {}

    /**
     * Cancel the order inside a transaction, refusing statuses that are already closed.
     *
     * @throws OrderCannotBeCancelled When the order is delivered or already cancelled.
     */
    public function __invoke(Order $pedido, User $usuario): Order
    {
        return DB::transaction(function () use ($pedido, $usuario): Order {
            $pedidoBloqueado = Order::query()
                ->whereKey($pedido->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $pedidoBloqueado->status->isCancellable()) {
                throw OrderCannotBeCancelled::forStatus($pedidoBloqueado->status);
            }

            $pedidoBloqueado->load('items.product');

            foreach ($pedidoBloqueado->items as $lineaPedido) {
                ($this->movimiento)(
                    $lineaPedido->product->stockBatch(),
                    MovementType::In,
                    $lineaPedido->quantity,
                    $usuario,
                );
            }

            $pedidoBloqueado->update(['status' => OrderStatus::Cancelled]);

            return $pedidoBloqueado;
        });
    }
}

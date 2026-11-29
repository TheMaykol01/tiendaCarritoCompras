<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /**
     * The label shown in the Spanish interface.
     */
    public function label(): string
    {
        return match ($this) {
            OrderStatus::Pending => 'Pendiente de pago',
            OrderStatus::Paid => 'Pagado',
            OrderStatus::Delivered => 'Entregado',
            OrderStatus::Cancelled => 'Cancelado',
        };
    }

    /**
     * Whether the customer can still cancel an order in this status.
     */
    public function isCancellable(): bool
    {
        return match ($this) {
            OrderStatus::Pending, OrderStatus::Paid => true,
            OrderStatus::Delivered, OrderStatus::Cancelled => false,
        };
    }

    /**
     * Whether the order has already been cancelled.
     */
    public function isCancelled(): bool
    {
        return $this === OrderStatus::Cancelled;
    }
}

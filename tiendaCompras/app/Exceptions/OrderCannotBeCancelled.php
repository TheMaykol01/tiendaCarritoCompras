<?php

namespace App\Exceptions;

use App\Enums\OrderStatus;
use Exception;

/**
 * Raised when an order is in a status that no longer allows cancellation.
 */
final class OrderCannotBeCancelled extends Exception
{
    public static function forStatus(OrderStatus $estado): self
    {
        return new self("No puedes cancelar un pedido en estado {$estado->label()}.");
    }
}

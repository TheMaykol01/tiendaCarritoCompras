<?php

namespace App\Exceptions;

use App\Models\Batch;
use RuntimeException;

/**
 * Signals a stock movement that would take more units than a batch holds.
 */
final class InsufficientStock extends RuntimeException
{
    /**
     * Create the exception for the given batch and requested amount.
     */
    public function __construct(
        public readonly Batch $lote,
        public readonly int $cantidadSolicitada,
    ) {
        parent::__construct("El lote {$this->lote->batch_number} solo tiene {$this->lote->quantity} unidades.");
    }
}

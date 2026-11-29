<?php

namespace App\Actions;

use App\Enums\MovementType;
use App\Exceptions\InsufficientStock;
use App\Models\Batch;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Applies a stock movement to a batch atomically and records it in the inventory log.
 */
final class RegisterStockMovement
{
    /**
     * Apply the movement inside a database transaction.
     *
     * @throws InsufficientStock When the movement would take more units than the batch holds.
     */
    public function __invoke(Batch $lote, MovementType $tipo, int $cantidad, ?User $usuario = null): void
    {
        DB::transaction(function () use ($lote, $tipo, $cantidad, $usuario): void {
            if ($tipo === MovementType::In) {
                $incremento = $cantidad;
            } else {
                $incremento = -$cantidad;
            }

            $filasAfectadas = Batch::query()
                ->whereKey($lote->getKey())
                ->when(
                    $tipo === MovementType::Out,
                    fn (Builder $consulta): Builder => $consulta->where('quantity', '>=', $cantidad),
                )
                ->increment('quantity', $incremento);

            if ($filasAfectadas === 0) {
                throw new InsufficientStock($lote, $cantidad);
            }

            $lote->setAttribute('quantity', $lote->quantity + $incremento);

            $lote->logs()->create([
                'type' => $tipo,
                'quantity' => $cantidad,
                'user_id' => $usuario?->id,
            ]);
        });
    }
}

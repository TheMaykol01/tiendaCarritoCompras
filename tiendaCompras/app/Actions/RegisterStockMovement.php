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
    public function __invoke(Batch $batch, MovementType $type, int $quantity, ?User $actor = null): void
    {
        DB::transaction(function () use ($batch, $type, $quantity, $actor): void {
            if ($type === MovementType::In) {
                $delta = $quantity;
            } else {
                $delta = -$quantity;
            }

            $affected = Batch::query()
                ->whereKey($batch->getKey())
                ->when(
                    $type === MovementType::Out,
                    fn (Builder $query): Builder => $query->where('quantity', '>=', $quantity),
                )
                ->increment('quantity', $delta);

            if ($affected === 0) {
                throw new InsufficientStock($batch, $quantity);
            }

            $batch->setAttribute('quantity', $batch->quantity + $delta);

            $batch->logs()->create([
                'type' => $type,
                'quantity' => $quantity,
                'user_id' => $actor?->id,
            ]);
        });
    }
}

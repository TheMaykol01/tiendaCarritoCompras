<?php

namespace App\Models;

use App\Enums\MovementType;
use Database\Factories\InventoryLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property MovementType $type
 * @property int $quantity
 * @property int|null $user_id
 */
class InventoryLog extends Model
{
    /** @use HasFactory<InventoryLogFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'batch_id',
        'type',
        'quantity',
        'user_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'quantity' => 'integer',
        ];
    }

    /**
     * The batch this movement belongs to.
     *
     * @return BelongsTo<Batch, InventoryLog>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /**
     * The user that registered the movement.
     *
     * @return BelongsTo<User, InventoryLog>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

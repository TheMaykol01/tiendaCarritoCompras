<?php

namespace App\Models;

use Database\Factories\BatchFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Batch extends Model
{
    /** @use HasFactory<BatchFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'batch_number',
        'expiry_date',
        'barcode',
        'quantity',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expiry_date' => 'date',
            'quantity' => 'integer',
        ];
    }

    /**
     * Assign a batch number and barcode before the batch is first stored.
     */
    protected static function booted(): void
    {
        static::creating(function (Batch $lote): void {
            $lote->batch_number ??= static::uniqueValue('LOTE-', 'batch_number');
            $lote->barcode ??= static::uniqueValue('AZ', 'barcode');
        });
    }

    /**
     * The product this batch belongs to.
     *
     * @return BelongsTo<Product, Batch>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * The stock movements recorded for this batch.
     *
     * @return HasMany<InventoryLog>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(InventoryLog::class);
    }

    /**
     * Build a batch number or barcode that is not already taken.
     */
    protected static function uniqueValue(string $prefijo, string $columna): string
    {
        do {
            $valor = $prefijo.strtoupper(Str::random(9));
        } while (static::query()->where($columna, $valor)->exists());

        return $valor;
    }
}

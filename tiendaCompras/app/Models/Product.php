<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'sku',
        'category_id',
        'price',
        'slug',
        'description',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Scope a query to only include products available to customers.
     *
     * @param  Builder  $consulta
     * @return Builder
     */
    public function scopeActive($consulta)
    {
        return $consulta->where('is_active', true);
    }

    /**
     * The batches that make up this product's inventory.
     *
     * @return HasMany<Batch>
     */
    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    /**
     * The category that groups this product in the store.
     *
     * @return BelongsTo<Category, Product>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * The batch that receives the stock movements made from the product card,
     * created on demand when the product has no batches yet.
     */
    public function stockBatch(): Batch
    {
        return $this->batches()->latest('id')->first()
            ?? $this->batches()->create(['quantity' => 0]);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaperType extends Model
{
    use HasFactory;

    protected $fillable = [
        'paper_category_id',
        'name',
        'code',
        'course',
        'specification',
        'price',
        'unit',
        'sheets_per_unit',
        'stock',
        'min_stock',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2', // kolom decimal(10,2)
            'sheets_per_unit' => 'integer',
            'stock' => 'integer',
            'min_stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PaperCategory::class, 'paper_category_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest('id');
    }

    // Dipakai form pesanan: PaperType::active()->get()
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Stok di bawah atau sama dengan batas minimum. */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('stock', '<=', 'min_stock');
    }

    public function getIsLowStockAttribute(): bool
    {
        return (int) $this->stock <= (int) $this->min_stock;
    }
}

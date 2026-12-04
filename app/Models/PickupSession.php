<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PickupSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'start_time',
        'end_time',
        'capacity',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('start_time');
    }

    /** Contoh: "09:00 – 11:30 WIB". */
    public function getTimeRangeAttribute(): string
    {
        return substr((string) $this->start_time, 0, 5)
            .' – '.substr((string) $this->end_time, 0, 5).' WIB';
    }
}

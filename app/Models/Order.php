<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;

class Order extends Model
{
    // Dipakai halaman cek status: butuh kode DAN NIM supaya kode tidak bisa ditebak
public function scopeLookup(Builder $query, string $code, string $studentId): Builder
{
    return $query
        ->where('code', strtoupper(trim($code)))
        ->where('student_id', trim($studentId));
}
    use HasFactory;
    protected $fillable = [
        'code',
        'name',
        'student_id',
        'contact',
        'pickup_date',
        'status',
        'payment_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'pickup_date' => 'date',
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    // Total dihitung dari item, tidak disimpan di database
    public function getTotalAttribute(): int
    {
        return (int) $this->items->sum(
            fn ($item) => $item->quantity * $item->unit_price
        );
    }
}
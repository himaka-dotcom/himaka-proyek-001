<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    /**
     * Default level model. Default DB tidak dihidrasi Eloquent setelah INSERT,
     * jadi tanpa ini $order->status bernilai null sampai di-refresh.
     */
    protected $attributes = [
        'status' => 'ordered',
        'payment_status' => 'unpaid',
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
    public function getTotalAttribute(): float
    {
        return round((float) $this->items->sum(
            fn ($item) => (float) $item->quantity * (float) $item->unit_price
        ), 2);
    }
}

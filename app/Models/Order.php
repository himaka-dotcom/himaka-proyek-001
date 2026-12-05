<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'user_id',
        'code',
        'name',
        'student_id',
        'contact',
        'class_name',
        'pickup_date',
        'pickup_session',
        'pickup_session_id',
        'rack_number',
        'queue_number',
        'status',
        'payment_status',
        'payment_method',
        'paid_at',
        'printed_at',
        'ready_at',
        'picked_up_at',
        'cancelled_at',
        'cancelled_reason',
        'notes',
        'total_amount',
        'idempotency_key',
        'created_by',
        'updated_by',
    ];

    /**
     * Default level model. Default DB tidak dihidrasi Eloquent setelah INSERT,
     * jadi tanpa ini $order->status bernilai null sampai di-refresh.
     */
    protected $attributes = [
        'status' => 'ordered',
        'payment_status' => 'unpaid',
        'total_amount' => 0,
    ];

    protected function casts(): array
    {
        return [
            'pickup_date' => 'date',
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'payment_method' => PaymentMethod::class,
            'total_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'printed_at' => 'datetime',
            'ready_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'queue_number' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pickupSession(): BelongsTo
    {
        return $this->belongsTo(PickupSession::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(OrderPayment::class)->latest('id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(OrderFile::class)->latest('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Total dihitung dari item yang sudah di-eager-load. Jika item belum
     * dimuat, pakai total_amount tersimpan agar tidak memicu N+1.
     */
    public function getTotalAttribute(): float
    {
        if ($this->relationLoaded('items')) {
            return round((float) $this->items->sum(
                fn ($item) => (float) $item->quantity * (float) $item->unit_price
            ), 2);
        }

        return round((float) ($this->attributes['total_amount'] ?? 0), 2);
    }
}

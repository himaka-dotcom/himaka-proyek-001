<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'uploaded_by',
        'kind',
        'original_filename',
        'stored_path',
        'disk',
        'mime_type',
        'size_bytes',
        'is_verified',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'is_verified' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

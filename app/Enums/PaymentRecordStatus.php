<?php

namespace App\Enums;

enum PaymentRecordStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Paid => 'Lunas',
            self::Refunded => 'Dikembalikan',
        };
    }
}

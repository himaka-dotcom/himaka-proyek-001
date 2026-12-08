<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Ordered = 'ordered';
    case Printed = 'printed';
    case Ready = 'ready';
    case PickedUp = 'picked_up';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Ordered => 'Dalam Antrean Cetak',
            self::Printed => 'Sedang Dicetak & Dijilid',
            self::Ready => 'Siap Diambil di Loket',
            self::PickedUp => 'Sudah Diambil',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Ordered, self::Printed => 'print',
            self::Ready => 'inventory_2',
            self::PickedUp => 'check_circle',
            self::Cancelled => 'cancel',
        };
    }
}

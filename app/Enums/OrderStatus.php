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
            self::Ordered => 'Dipesan',
            self::Printed => 'Dicetak',
            self::Ready => 'Siap diambil',
            self::PickedUp => 'Sudah diambil',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
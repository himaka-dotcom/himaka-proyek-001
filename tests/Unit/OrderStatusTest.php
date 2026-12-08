<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    public function test_icon_memetakan_setiap_status(): void
    {
        $this->assertSame('print', OrderStatus::Ordered->icon());
        $this->assertSame('print', OrderStatus::Printed->icon());
        $this->assertSame('inventory_2', OrderStatus::Ready->icon());
        $this->assertSame('check_circle', OrderStatus::PickedUp->icon());
        $this->assertSame('cancel', OrderStatus::Cancelled->icon());
    }
}

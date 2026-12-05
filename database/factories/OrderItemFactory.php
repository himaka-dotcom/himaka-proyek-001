<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaperType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        $paperType = PaperType::active()->inRandomOrder()->first()
            ?? PaperType::create([
                'name' => 'Kertas Dummy',
                'course' => 'Praktikum Dummy',
                'price' => 5000,
                'is_active' => true,
            ]);

        return [
            'order_id' => Order::factory(),
            'paper_type_id' => $paperType->id,
            'quantity' => fake()->numberBetween(1, 5),
            'unit_price' => $paperType->price,
        ];
    }
}

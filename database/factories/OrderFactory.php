<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaperType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'HMK-' . strtoupper(Str::random(6)),
            'name' => fake()->name(),
            'student_id' => (string) fake()->numerify('2########'),
            'contact' => fake()->boolean(70) ? fake()->numerify('08##########') : null,
            'pickup_date' => fake()->dateTimeBetween('now', '+14 days'),
            'status' => fake()->randomElement(OrderStatus::cases()),
            'payment_status' => PaymentStatus::Unpaid,
            'notes' => fake()->boolean(30) ? fake()->sentence() : null,
        ];
    }

    // Pesanan yang sudah diambil otomatis lunas
    public function pickedUp(): static
    {
        return $this->state(fn () => [
            'status' => OrderStatus::PickedUp,
            'payment_status' => PaymentStatus::Paid,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => OrderStatus::Cancelled,
            'payment_status' => PaymentStatus::Unpaid,
        ]);
    }

    // Buat 1-3 item dengan jenis kertas berbeda (tidak ganda dalam satu pesanan)
    public function withItems(?int $count = null): static
    {
        return $this->afterCreating(function (Order $order) use ($count) {
            $types = PaperType::active()->get();

            if ($types->isEmpty()) {
                return;
            }

            $count = min($count ?? fake()->numberBetween(1, 3), $types->count());

            foreach ($types->random($count) as $type) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'paper_type_id' => $type->id,
                    'quantity' => fake()->numberBetween(1, 5),
                    'unit_price' => $type->price,
                ]);
            }
        });
    }
}
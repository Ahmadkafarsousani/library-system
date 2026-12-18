<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'idempotency_key' => (string) Str::uuid(),
            'delivery_address' => fake()->address(),
            'contact_phone' => fake()->numerify('09########'),
            'payment_method' => fake()->randomElement(['cash_on_delivery', 'sham_cash', 'bank_transfer']),
            'payment_reference' => null,
            'payment_status' => PaymentStatus::Unpaid,
            'order_status' => OrderStatus::UnderReview,
            'total_price' => 0,
            'inventory_deducted' => false,
            'shipped_at' => null,
        ];
    }
}

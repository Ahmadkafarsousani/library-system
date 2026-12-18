<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OrderItem>
 */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'book_id' => Book::factory(),
            'quantity' => fake()->numberBetween(1, 2),
            'unit_price' => fake()->randomFloat(2, 5, 80),
            'return_date' => now()->addDays(14)->toDateString(),
            'returned_at' => null,
        ];
    }
}

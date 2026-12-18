<?php

namespace Database\Factories;

use App\Enums\MovementType;
use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\InventoryMovement>
 */
class InventoryMovementFactory extends Factory
{
    public function definition(): array
    {
        $before = fake()->numberBetween(5, 20);
        $change = -1;

        return [
            'book_id' => Book::factory(),
            'order_id' => null,
            'user_id' => User::factory()->librarian(),
            'movement_type' => MovementType::ManualAdjustment,
            'quantity_change' => $change,
            'quantity_before' => $before,
            'quantity_after' => $before + $change,
            'notes' => fake()->sentence(),
        ];
    }
}

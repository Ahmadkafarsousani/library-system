<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Book>
 */
class BookFactory extends Factory
{
    public function definition(): array
    {
        $available = fake()->numberBetween(3, 25);
        $reserved = fake()->numberBetween(0, min(3, $available));

        return [
            'book_title' => fake()->sentence(3),
            'author_name' => fake()->name(),
            'description' => fake()->paragraph(),
            'cover_image' => null,
            'price' => fake()->randomFloat(2, 5, 80),
            'available_quantity' => $available,
            'reserved_quantity' => $reserved,
        ];
    }
}

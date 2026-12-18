<?php

namespace Database\Factories;

use App\Enums\Language;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Profile>
 */
class ProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'image' => null,
            'address' => fake()->address(),
            'language' => fake()->randomElement(Language::cases()),
        ];
    }
}

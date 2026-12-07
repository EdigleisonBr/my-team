<?php

namespace Database\Factories;

use App\Models\Athlete;
use App\Models\Club;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Athlete>
 */
class AthleteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'club_id' => Club::factory(),
            'nickname' => fake()->unique()->firstName(),
            'full_name' => fake()->name(),
            'is_goalkeeper' => false,
            'is_active' => true,
        ];
    }
}

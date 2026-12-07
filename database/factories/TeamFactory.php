<?php

namespace Database\Factories;

use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->lastName().' FC',
            'reference' => fake()->city(),
            'primary_color' => fake()->hexColor(),
            'secondary_color' => '#ffffff',
        ];
    }
}

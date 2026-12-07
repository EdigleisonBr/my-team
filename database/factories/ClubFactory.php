<?php

namespace Database\Factories;

use App\Models\Club;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Club>
 */
class ClubFactory extends Factory
{
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'slug' => fake()->unique()->slug(2),
            'responsible_name' => fake()->name(),
            'active_until' => today()->addYear(),
            'onboarded_at' => now(),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => ['active_until' => today()->subDay()]);
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['suspended_at' => now()]);
    }

    public function notOnboarded(): static
    {
        return $this->state(fn () => ['onboarded_at' => null]);
    }
}

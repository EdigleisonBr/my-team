<?php

namespace Database\Factories;

use App\Enums\CompetitionStatus;
use App\Models\Club;
use App\Models\Competition;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Competition>
 */
class CompetitionFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Campeonato '.fake()->unique()->numberBetween(2000, 2999);

        return [
            'club_id' => Club::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'status' => CompetitionStatus::Ongoing,
        ];
    }
}

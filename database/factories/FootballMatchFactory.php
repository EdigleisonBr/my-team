<?php

namespace Database\Factories;

use App\Enums\MatchStatus;
use App\Enums\Venue;
use App\Models\Club;
use App\Models\Competition;
use App\Models\FootballMatch;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FootballMatch>
 */
class FootballMatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'club_id' => Club::factory(),
            'competition_id' => fn (array $attributes) => Competition::factory()->create(['club_id' => $attributes['club_id']]),
            'opponent_team_id' => Team::factory(),
            'played_on' => today()->subWeek(),
            'venue' => Venue::Home,
            'status' => MatchStatus::Played,
            'goals_for' => 2,
            'goals_against' => 1,
        ];
    }
}

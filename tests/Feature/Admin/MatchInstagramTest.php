<?php

namespace Tests\Feature\Admin;

use App\Enums\GoalType;
use App\Enums\MatchStatus;
use App\Enums\Venue;
use App\Models\Athlete;
use App\Models\Club;
use App\Models\Competition;
use App\Models\FootballMatch;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchInstagramTest extends TestCase
{
    use RefreshDatabase;

    private Club $club;

    private Competition $competition;

    protected function setUp(): void
    {
        parent::setUp();

        $this->club = Club::factory()->create();
        $this->club->team->update(['name' => 'Nonô FC']);
        $this->competition = Competition::factory()->create(['club_id' => $this->club->id, 'name' => 'Campeonato de Domingo 2026']);
        $this->actingAs(User::factory()->forClub($this->club)->create());
    }

    private function match(array $attributes): FootballMatch
    {
        return FootballMatch::factory()->create(array_merge([
            'club_id' => $this->club->id,
            'competition_id' => $this->competition->id,
            'opponent_team_id' => Team::factory()->create(['name' => 'Mega Star'])->id,
        ], $attributes));
    }

    public function test_caption_follows_the_template_with_home_team_first(): void
    {
        $match = $this->match(['status' => MatchStatus::Played, 'goals_for' => 4, 'goals_against' => 1, 'venue' => Venue::Away]);
        $bebel = Athlete::factory()->create(['club_id' => $this->club->id, 'nickname' => 'Bebel', 'instagram' => 'bebel10']);
        $tizil = Athlete::factory()->create(['club_id' => $this->club->id, 'nickname' => 'Tizil', 'instagram' => null]);
        $match->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $tizil->id, 'quantity' => 1]);
        $match->goals()->create(['type' => GoalType::OwnGoal, 'quantity' => 1]);
        $match->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $bebel->id, 'quantity' => 2]);

        $this->getJson(route('admin.matches.instagram', $match))
            ->assertOk()
            ->assertExactJson(['text' => "⚽ Mega Star 1 x 4 Nonô FC\n🏆 Campeonato de Domingo 2026\n\nGols: @bebel10 (2) · Tizil · Gol contra\n\n#NonôFC #FutebolAmador"]);
    }

    public function test_caption_without_assigned_goals_skips_the_goals_line(): void
    {
        $match = $this->match(['status' => MatchStatus::Walkover, 'goals_for' => 1, 'goals_against' => 0, 'venue' => Venue::Home]);

        $this->getJson(route('admin.matches.instagram', $match))
            ->assertExactJson(['text' => "⚽ Nonô FC 1 x 0 Mega Star\n🏆 Campeonato de Domingo 2026\n\n#NonôFC #FutebolAmador"]);
    }

    public function test_scheduled_match_has_no_caption_and_list_shows_button_only_for_played(): void
    {
        $scheduled = $this->match(['status' => MatchStatus::Scheduled, 'goals_for' => null, 'goals_against' => null]);
        $played = $this->match(['status' => MatchStatus::Played, 'goals_for' => 1, 'goals_against' => 0]);

        $this->getJson(route('admin.matches.instagram', $scheduled))->assertNotFound();
        $this->get(route('admin.matches.index', ['competition' => $this->competition->id]))
            ->assertSee(route('admin.matches.instagram', $played))
            ->assertDontSee(route('admin.matches.instagram', $scheduled));
    }

    public function test_caption_of_another_club_match_is_not_reachable(): void
    {
        $other = Club::factory()->create();
        $match = FootballMatch::factory()->create([
            'club_id' => $other->id,
            'competition_id' => Competition::factory()->create(['club_id' => $other->id])->id,
            'status' => MatchStatus::Played, 'goals_for' => 1, 'goals_against' => 0,
        ]);

        $this->getJson(route('admin.matches.instagram', $match))->assertNotFound();
    }
}

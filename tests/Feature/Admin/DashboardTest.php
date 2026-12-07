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
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Club $club;

    private Competition $competition;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 10:00');
        $this->club = Club::factory()->create();
        $this->club->team->update(['name' => 'Nonô FC']);
        $this->competition = Competition::factory()->create(['club_id' => $this->club->id, 'name' => 'Amistosos 2026']);
        $this->actingAs(User::factory()->forClub($this->club)->create(['name' => 'Edigleison Silva']));
    }

    private function match(array $attributes): FootballMatch
    {
        return FootballMatch::factory()->create(array_merge([
            'club_id' => $this->club->id,
            'competition_id' => $this->competition->id,
        ], $attributes));
    }

    public function test_dashboard_shows_numbers_last_matches_and_scorers(): void
    {
        $match = $this->match(['status' => MatchStatus::Played, 'goals_for' => 2, 'goals_against' => 0, 'played_on' => '2026-12-06',
            'opponent_team_id' => Team::factory()->create(['name' => 'Mega Star'])->id]);
        $match->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => Athlete::factory()->create(['club_id' => $this->club->id, 'nickname' => 'Bebel'])->id, 'quantity' => 2]);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Olá, Edigleison')
            ->assertSee('Vitória: Nonô FC 2, Mega Star 0')
            ->assertSee('Bebel (2)')
            ->assertSee('100,0%')
            ->assertSee('1º')
            ->assertSee('Bebel')
            ->assertSee('Nenhuma pendência');
    }

    public function test_dashboard_lists_pending_goals_and_past_scheduled_matches(): void
    {
        $this->match(['status' => MatchStatus::Played, 'goals_for' => 3, 'goals_against' => 0,
            'opponent_team_id' => Team::factory()->create(['name' => 'Borracharia'])->id]);
        $this->match(['status' => MatchStatus::Scheduled, 'goals_for' => null, 'goals_against' => null, 'played_on' => '2026-12-06',
            'opponent_team_id' => Team::factory()->create(['name' => 'Furacão'])->id]);

        $this->get(route('admin.dashboard'))
            ->assertSee('Faltam atribuir 3 gols')
            ->assertSee('Lançar gols')
            ->assertSee('Jogo agendado que já passou')
            ->assertSee('Lançar resultado');
    }

    public function test_dashboard_shows_next_match_and_birthdays(): void
    {
        $this->match(['status' => MatchStatus::Scheduled, 'goals_for' => null, 'goals_against' => null, 'played_on' => '2026-12-13',
            'opponent_team_id' => Team::factory()->create(['name' => 'Juventude'])->id]);
        Athlete::factory()->create(['club_id' => $this->club->id, 'nickname' => 'Tizil', 'birth_date' => '1990-12-10']);

        $this->get(route('admin.dashboard'))
            ->assertSee('Nonô FC × Juventude')
            ->assertSee('Aniversariantes de dezembro')
            ->assertSee('10/12 · Tizil', false)
            ->assertSee('hoje');
    }

    // Pendências e próximo jogo seguem a regra do admin: o time primeiro, placar do ponto de vista do time
    public function test_pending_and_next_match_show_own_team_first(): void
    {
        $this->match(['status' => MatchStatus::Played, 'goals_for' => 0, 'goals_against' => 2, 'venue' => Venue::Away,
            'played_on' => '2026-12-06', 'opponent_team_id' => Team::factory()->create(['name' => 'Furacão'])->id]);
        $this->match(['status' => MatchStatus::Scheduled, 'goals_for' => null, 'goals_against' => null, 'venue' => Venue::Away,
            'played_on' => '2026-12-13', 'opponent_team_id' => Team::factory()->create(['name' => 'Juventude'])->id]);

        $this->get(route('admin.dashboard'))
            ->assertSee('Nonô FC × Furacão')
            ->assertSee('06/12 · 0 × 2', false)
            ->assertSee('Nonô FC × Juventude')
            ->assertDontSee('Furacão × Nonô FC');
    }

    public function test_dashboard_without_competitions_asks_to_create_one(): void
    {
        $this->competition->delete();

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Nenhum campeonato cadastrado');
    }
}

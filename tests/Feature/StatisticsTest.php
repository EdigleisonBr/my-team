<?php

namespace Tests\Feature;

use App\Enums\GoalType;
use App\Enums\MatchStatus;
use App\Models\Athlete;
use App\Models\Club;
use App\Models\Competition;
use App\Models\FootballMatch;
use App\Services\ClubStatsService;
use App\Services\MatchGoalService;
use App\Services\ScorerRankingService;
use App\Support\CurrentClub;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StatisticsTest extends TestCase
{
    use RefreshDatabase;

    private Club $club;

    private Competition $competition;

    protected function setUp(): void
    {
        parent::setUp();

        $this->club = Club::factory()->create();
        $this->competition = Competition::factory()->create(['club_id' => $this->club->id]);
        app(CurrentClub::class)->set($this->club);
    }

    private function match(MatchStatus $status, ?int $for = null, ?int $against = null, array $extra = []): FootballMatch
    {
        return FootballMatch::factory()->create(array_merge([
            'club_id' => $this->club->id,
            'competition_id' => $this->competition->id,
            'status' => $status,
            'goals_for' => $for,
            'goals_against' => $against,
        ], $extra));
    }

    private function athlete(string $nickname, array $extra = []): Athlete
    {
        return Athlete::factory()->create(array_merge(['club_id' => $this->club->id, 'nickname' => $nickname], $extra));
    }

    private function goal(FootballMatch $match, ?Athlete $athlete, int $quantity, GoalType $type = GoalType::Athlete): void
    {
        $match->goals()->create(['type' => $type, 'athlete_id' => $athlete?->id, 'quantity' => $quantity]);
    }

    private function stats()
    {
        return app(ClubStatsService::class)->forCompetition($this->competition);
    }

    private function ranking(): array
    {
        return app(ScorerRankingService::class)->forCompetition($this->competition)
            ->map(fn ($row) => "{$row->position}º {$row->nickname} {$row->goals}")
            ->all();
    }

    public function test_scheduled_and_cancelled_matches_do_not_count_but_walkover_does(): void
    {
        $this->match(MatchStatus::Played, 3, 1);      // vitória
        $this->match(MatchStatus::Played, 2, 2);      // empate
        $this->match(MatchStatus::Walkover, 0, 3);    // derrota por W.O.
        $this->match(MatchStatus::Scheduled);         // não conta (no sistema antigo virava 0×0)
        $this->match(MatchStatus::Cancelled);

        $stats = $this->stats();

        $this->assertSame(3, $stats->played);
        $this->assertSame([1, 1, 1], [$stats->wins, $stats->draws, $stats->losses]);
        $this->assertSame(5, $stats->goalsFor);
        $this->assertSame(6, $stats->goalsAgainst);
        $this->assertSame(-1, $stats->balance());
    }

    public function test_success_rate_uses_three_points_per_win(): void
    {
        $this->match(MatchStatus::Played, 2, 0);
        $this->match(MatchStatus::Played, 1, 0);
        $this->match(MatchStatus::Played, 0, 1);

        // (2 × 3 + 0) / (3 × 3) = 66,7%
        $this->assertSame(66.7, $this->stats()->successRate());
        $this->assertSame('66,7%', $this->stats()->successRateText());
    }

    public function test_success_rate_without_matches_is_a_dash(): void
    {
        $this->match(MatchStatus::Scheduled);

        $this->assertNull($this->stats()->successRate());
        $this->assertSame('—', $this->stats()->successRateText());
    }

    public function test_stats_are_per_competition(): void
    {
        $this->match(MatchStatus::Played, 5, 0);
        $other = Competition::factory()->create(['club_id' => $this->club->id]);
        $this->match(MatchStatus::Played, 0, 5, ['competition_id' => $other->id]);

        $this->assertSame(1, $this->stats()->wins);
        $this->assertSame(0, $this->stats()->losses);
    }

    public function test_last_and_next_match(): void
    {
        Carbon::setTestNow('2026-12-10');
        $this->match(MatchStatus::Played, 1, 0, ['played_on' => '2026-11-29']);
        $last = $this->match(MatchStatus::Walkover, 3, 0, ['played_on' => '2026-12-06']);
        $this->match(MatchStatus::Scheduled, extra: ['played_on' => '2026-12-01']); // passou sem resultado
        $next = $this->match(MatchStatus::Scheduled, extra: ['played_on' => '2026-12-13']);
        $this->match(MatchStatus::Scheduled, extra: ['played_on' => '2026-12-20']);

        $this->assertSame($last->id, $this->stats()->lastMatch->id);
        $this->assertSame($next->id, $this->stats()->nextMatch->id);
    }

    public function test_tied_scorers_share_the_position_in_alphabetical_order(): void
    {
        $match = $this->match(MatchStatus::Played, 9, 0);
        $this->goal($match, $this->athlete('Wiliam'), 3);
        $this->goal($match, $this->athlete('Bebel'), 3);
        $this->goal($match, $this->athlete('Tizil'), 2);
        $this->goal($match, $this->athlete('Zé'), 1);

        $this->assertSame(['1º Bebel 3', '1º Wiliam 3', '3º Tizil 2', '4º Zé 1'], $this->ranking());
        $this->assertSame('Bebel e Wiliam', app(ScorerRankingService::class)
            ->leaderNames(app(ScorerRankingService::class)->forCompetition($this->competition)));
    }

    public function test_own_goal_and_guest_are_out_of_the_ranking_and_inactive_athlete_stays(): void
    {
        $match = $this->match(MatchStatus::Played, 6, 0);
        $this->goal($match, $this->athlete('Aposentado', ['is_active' => false]), 2);
        $this->goal($match, null, 3, GoalType::OwnGoal);
        $this->goal($match, null, 1, GoalType::Guest);

        $this->assertSame(['1º Aposentado 2'], $this->ranking());
    }

    public function test_ranking_sums_goals_across_matches_of_the_competition(): void
    {
        $bebel = $this->athlete('Bebel');
        $this->goal($this->match(MatchStatus::Played, 2, 0), $bebel, 2);
        $this->goal($this->match(MatchStatus::Walkover, 1, 0), $bebel, 1);
        $other = Competition::factory()->create(['club_id' => $this->club->id]);
        $this->goal($this->match(MatchStatus::Played, 5, 0, ['competition_id' => $other->id]), $bebel, 5);

        $this->assertSame(['1º Bebel 3'], $this->ranking());
    }

    public function test_cache_is_cleared_when_goals_are_saved(): void
    {
        $match = $this->match(MatchStatus::Played, 2, 0);
        $bebel = $this->athlete('Bebel');
        $this->assertSame([], $this->ranking()); // guarda em cache vazio

        app(MatchGoalService::class)->save($match, [$bebel->id => 2], 0, 0, []);

        $this->assertSame(['1º Bebel 2'], $this->ranking());
    }

    public function test_cache_is_cleared_when_a_match_is_saved(): void
    {
        $match = $this->match(MatchStatus::Played, 1, 0);
        $this->assertSame(1, $this->stats()->wins);

        $match->update(['goals_against' => 3]);

        $this->assertSame(0, $this->stats()->wins);
        $this->assertSame(1, $this->stats()->losses);
    }

    public function test_birthdays_are_only_active_athletes_of_the_month_by_day(): void
    {
        $this->athlete('Tizil', ['birth_date' => '1990-12-20']);
        $this->athlete('Bebel', ['birth_date' => '1995-12-03']);
        $this->athlete('Aposentado', ['birth_date' => '1980-12-10', 'is_active' => false]);
        $this->athlete('Janeiro', ['birth_date' => '1992-01-10']);
        $this->athlete('Sem data');

        $names = Athlete::birthdaysInMonth(Carbon::parse('2026-12-07'))->pluck('nickname')->all();

        $this->assertSame(['Bebel', 'Tizil'], $names);
    }
}

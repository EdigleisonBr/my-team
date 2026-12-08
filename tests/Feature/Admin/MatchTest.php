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

class MatchTest extends TestCase
{
    use RefreshDatabase;

    private Club $club;

    private Competition $competition;

    private Team $opponent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->club = Club::factory()->create();
        $this->club->team->update(['name' => 'Nonô FC']);
        $this->competition = Competition::factory()->create(['club_id' => $this->club->id, 'name' => 'Amistosos 2026']);
        $this->opponent = Team::factory()->create(['name' => 'Mega Star']);
        $this->actingAs(User::factory()->forClub($this->club)->create());
    }

    private function data(array $overrides = []): array
    {
        return array_merge([
            'competition_id' => $this->competition->id,
            'played_on' => '2026-12-13',
            'kickoff_at' => '09:00',
            'venue' => 'home',
            'opponent_team_id' => $this->opponent->id,
            'status' => 'played',
            'goals_for' => 3,
            'goals_against' => 1,
        ], $overrides);
    }

    private function match(array $attributes = []): FootballMatch
    {
        return FootballMatch::factory()->create(array_merge([
            'club_id' => $this->club->id,
            'competition_id' => $this->competition->id,
            'opponent_team_id' => $this->opponent->id,
        ], $attributes));
    }

    // Lança gols de atleta e sofridos para a partida
    private function assignGoals(FootballMatch $match, int $for, int $against = 0): void
    {
        $athlete = Athlete::factory()->create(['club_id' => $this->club->id, 'is_goalkeeper' => true]);
        if ($for > 0) {
            $match->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $athlete->id, 'quantity' => $for]);
        }
        if ($against > 0) {
            $match->concededGoals()->create(['athlete_id' => $athlete->id, 'quantity' => $against]);
        }
    }

    public function test_list_shows_matches_of_the_selected_competition(): void
    {
        $this->match(['venue' => Venue::Home, 'goals_for' => 3, 'goals_against' => 1]);
        $other = Competition::factory()->create(['club_id' => $this->club->id]);
        $this->match(['competition_id' => $other->id, 'opponent_team_id' => Team::factory()->create(['name' => 'Borracharia'])->id]);

        $this->get(route('admin.matches.index', ['competition' => $this->competition->id]))
            ->assertOk()
            ->assertSee('Vitória: Nonô FC 3, Mega Star 1')
            ->assertDontSee('Borracharia');
    }

    // No admin o time fica sempre à esquerda; a casinha marca o mandante
    public function test_away_match_keeps_own_team_on_the_left_and_marks_the_home_team(): void
    {
        $this->match(['venue' => Venue::Away, 'goals_for' => 2, 'goals_against' => 0]);

        $this->get(route('admin.matches.index'))
            ->assertSee('Vitória: Nonô FC 2, Mega Star 0')
            ->assertSeeInOrder(['Nonô FC', 'Mega Star', '(mandante)'], false);
    }

    public function test_list_shows_scorers_and_tab_counts(): void
    {
        $match = $this->match(['status' => MatchStatus::Played, 'goals_for' => 3, 'goals_against' => 0]);
        $bebel = Athlete::factory()->create(['club_id' => $this->club->id, 'nickname' => 'Bebel']);
        $match->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $bebel->id, 'quantity' => 2]);
        $match->goals()->create(['type' => GoalType::OwnGoal, 'quantity' => 1]);
        $this->match(['status' => MatchStatus::Walkover, 'goals_for' => 3, 'goals_against' => 0]);
        $this->match(['status' => MatchStatus::Scheduled, 'goals_for' => null, 'goals_against' => null]);

        $counts = $this->get(route('admin.matches.index'))
            ->assertSee('Bebel (2) · Gol contra')
            ->viewData('tabCounts');

        $this->assertSame(['all' => 3, 'played' => 2, 'scheduled' => 1, 'cancelled' => 0], $counts);
    }

    public function test_played_tab_includes_walkover(): void
    {
        $this->match(['status' => MatchStatus::Walkover, 'goals_for' => 3, 'goals_against' => 0]);
        $this->match(['status' => MatchStatus::Scheduled, 'goals_for' => null, 'goals_against' => null,
            'opponent_team_id' => Team::factory()->create(['name' => 'Futuro FC'])->id]);

        $this->get(route('admin.matches.index', ['status' => 'played']))
            ->assertSee('W.O.')
            ->assertDontSee('Futuro FC');
    }

    public function test_list_shows_pending_goals(): void
    {
        $match = $this->match(['goals_for' => 3, 'goals_against' => 1]);
        $this->assignGoals($match, 2, 1);

        $this->get(route('admin.matches.index'))->assertSee('falta 1 gol');
    }

    public function test_create_form_comes_with_last_used_competition(): void
    {
        $last = Competition::factory()->create(['club_id' => $this->club->id, 'name' => 'Copa de Sábado']);
        $this->match(['competition_id' => $last->id]);

        $this->get(route('admin.matches.create'))
            ->assertOk()
            ->assertSee('<option value="'.$last->id.'" selected', false);
    }

    public function test_played_match_is_created_with_score(): void
    {
        $this->post(route('admin.matches.store'), $this->data())->assertSessionHasNoErrors()->assertRedirect();

        $match = FootballMatch::firstOrFail();
        $this->assertSame(MatchStatus::Played, $match->status);
        $this->assertSame(3, $match->goals_for);
        $this->assertSame(1, $match->goals_against);
        $this->assertSame($this->club->id, $match->club_id);
        $this->assertSame('win', $match->result());
    }

    public function test_score_is_required_only_for_played_and_walkover(): void
    {
        $this->post(route('admin.matches.store'), $this->data(['status' => 'played', 'goals_for' => '', 'goals_against' => '']))
            ->assertSessionHasErrors(['goals_for', 'goals_against']);
        $this->post(route('admin.matches.store'), $this->data(['status' => 'walkover', 'goals_for' => '', 'goals_against' => '']))
            ->assertSessionHasErrors(['goals_for', 'goals_against']);

        // Agendada e Cancelada ignoram o placar enviado
        $this->post(route('admin.matches.store'), $this->data(['status' => 'scheduled', 'goals_for' => 5, 'goals_against' => 5]))
            ->assertSessionHasNoErrors();
        $this->post(route('admin.matches.store'), $this->data(['status' => 'cancelled', 'goals_for' => '', 'goals_against' => '']))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, FootballMatch::whereNull('goals_for')->whereNull('goals_against')->count());
    }

    public function test_required_fields_and_opponent_rules(): void
    {
        $this->post(route('admin.matches.store'), $this->data([
            'competition_id' => '', 'played_on' => '', 'venue' => '', 'opponent_team_id' => '', 'status' => '',
        ]))->assertSessionHasErrors(['competition_id', 'played_on', 'venue', 'opponent_team_id', 'status']);

        // O adversário não pode ser o próprio time
        $this->post(route('admin.matches.store'), $this->data(['opponent_team_id' => $this->club->team_id]))
            ->assertSessionHasErrors('opponent_team_id');
    }

    public function test_competition_of_another_club_is_refused(): void
    {
        $foreign = Competition::factory()->create(['club_id' => Club::factory()->create()->id]);

        $this->post(route('admin.matches.store'), $this->data(['competition_id' => $foreign->id]))
            ->assertSessionHasErrors('competition_id');
    }

    public function test_finished_competition_does_not_accept_new_matches(): void
    {
        $existing = $this->match(['goals_for' => 2, 'goals_against' => 0]);
        $open = Competition::factory()->create(['club_id' => $this->club->id, 'name' => 'Copa Aberta']);
        $openMatch = $this->match(['competition_id' => $open->id]);
        $this->competition->update(['status' => 'finished']);

        // Nova partida e partida movida para ele: recusadas
        $this->post(route('admin.matches.store'), $this->data())->assertSessionHasErrors('competition_id');
        $this->put(route('admin.matches.update', $openMatch), $this->data())->assertSessionHasErrors('competition_id');
        $this->assertSame(2, FootballMatch::count());

        // A partida que já está nele continua editável
        $this->put(route('admin.matches.update', $existing), $this->data(['goals_for' => 4]))->assertSessionHasNoErrors();
        $this->assertSame(4, $existing->fresh()->goals_for);

        // O formulário de nova partida só oferece campeonatos em andamento, e a lista desabilita o botão
        $this->get(route('admin.matches.create', ['competition' => $this->competition->id]))
            ->assertOk()->assertSee('Copa Aberta')->assertDontSee('Amistosos 2026');
        $this->get(route('admin.matches.index', ['competition' => $this->competition->id]))
            ->assertSee('Campeonato encerrado. Para incluir partidas, reabra-o em Campeonatos.');

        // Reaberto, volta a aceitar
        $this->competition->update(['status' => 'ongoing']);
        $this->post(route('admin.matches.store'), $this->data())->assertSessionHasNoErrors();
        $this->assertSame(3, FootballMatch::count());
    }

    public function test_create_form_warns_when_all_competitions_are_finished(): void
    {
        $this->competition->update(['status' => 'finished']);

        $this->get(route('admin.matches.create'))->assertOk()->assertSee('Todos os campeonatos estão encerrados.');
    }

    public function test_score_cannot_be_reduced_below_assigned_goals(): void
    {
        $match = $this->match(['goals_for' => 3, 'goals_against' => 2]);
        $this->assignGoals($match, 3, 2);

        $this->put(route('admin.matches.update', $match), $this->data(['goals_for' => 2, 'goals_against' => 2]))
            ->assertSessionHasErrors(['goals_for' => 'Já existem 3 gols atribuídos. Remova gols na tela de gols antes de reduzir o placar.']);
        $this->put(route('admin.matches.update', $match), $this->data(['goals_for' => 3, 'goals_against' => 1]))
            ->assertSessionHasErrors('goals_against');

        // Aumentar pode
        $this->put(route('admin.matches.update', $match), $this->data(['goals_for' => 4, 'goals_against' => 2]))
            ->assertSessionHasNoErrors();
        $this->assertSame(4, $match->fresh()->goals_for);
    }

    public function test_leaving_played_status_requires_confirmation_and_removes_goals(): void
    {
        $match = $this->match(['goals_for' => 2, 'goals_against' => 1]);
        $this->assignGoals($match, 2, 1);

        $this->put(route('admin.matches.update', $match), $this->data(['status' => 'scheduled']))
            ->assertSessionHasErrors('status');
        $this->assertSame(MatchStatus::Played, $match->fresh()->status);

        $this->put(route('admin.matches.update', $match), $this->data(['status' => 'scheduled', 'confirm_remove_goals' => '1']))
            ->assertSessionHasNoErrors();

        $match->refresh();
        $this->assertSame(MatchStatus::Scheduled, $match->status);
        $this->assertNull($match->goals_for);
        $this->assertSame(0, $match->goals()->count() + $match->concededGoals()->count());
    }

    public function test_delete_removes_match_and_its_goals(): void
    {
        $match = $this->match();
        $this->assignGoals($match, 2, 1);

        $this->delete(route('admin.matches.destroy', $match))->assertSessionHas('success');

        $this->assertModelMissing($match);
        $this->assertDatabaseCount('match_goals', 0);
        $this->assertDatabaseCount('match_conceded_goals', 0);
    }

    public function test_matches_of_another_club_return_404(): void
    {
        $foreign = FootballMatch::factory()->create(['club_id' => Club::factory()->create()->id]);

        $this->get(route('admin.matches.edit', $foreign))->assertNotFound();
        $this->put(route('admin.matches.update', $foreign), $this->data())->assertNotFound();
        $this->delete(route('admin.matches.destroy', $foreign))->assertNotFound();

        $this->assertModelExists($foreign);
    }
}

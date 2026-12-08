<?php

namespace Tests\Feature\Admin;

use App\Enums\GoalType;
use App\Enums\MatchStatus;
use App\Models\Athlete;
use App\Models\Club;
use App\Models\FootballMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchGoalTest extends TestCase
{
    use RefreshDatabase;

    private Club $club;

    private FootballMatch $match;

    private Athlete $bebel;

    private Athlete $tizil;

    private Athlete $keeper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->club = Club::factory()->create();
        $this->actingAs(User::factory()->forClub($this->club)->create());
        $this->match = FootballMatch::factory()->create(['club_id' => $this->club->id, 'goals_for' => 3, 'goals_against' => 2]);
        $this->bebel = Athlete::factory()->create(['club_id' => $this->club->id, 'nickname' => 'Bebel']);
        $this->tizil = Athlete::factory()->create(['club_id' => $this->club->id, 'nickname' => 'Tizil']);
        $this->keeper = Athlete::factory()->create(['club_id' => $this->club->id, 'nickname' => 'Paredão', 'is_goalkeeper' => true]);
    }

    private function save(array $data)
    {
        return $this->put(route('admin.matches.goals.update', $this->match), $data);
    }

    public function test_screen_lists_active_athletes_special_rows_and_keepers(): void
    {
        Athlete::factory()->create(['club_id' => $this->club->id, 'nickname' => 'Aposentado', 'is_active' => false]);

        $this->get(route('admin.matches.goals.edit', $this->match))
            ->assertOk()
            ->assertSee('Quem marcou?')
            ->assertSee('Bebel')
            ->assertSee('Gol contra (do adversário)')
            ->assertSee('Convidado / não cadastrado')
            ->assertSee('Quem sofreu os gols?')
            ->assertSee('name="conceded['.$this->keeper->id.']"', false)
            ->assertDontSee('Aposentado');
    }

    public function test_goals_are_saved_by_type(): void
    {
        $this->save([
            'scored' => [$this->bebel->id => 2, $this->tizil->id => 0],
            'own_goals' => 1,
            'guest_goals' => 0,
            'conceded' => [$this->keeper->id => 2],
        ])->assertSessionHasNoErrors()->assertSessionHas('success', 'Gols salvos. Tudo certo com o placar.');

        $this->assertSame(2, $this->match->goals()->where('type', GoalType::Athlete)->where('athlete_id', $this->bebel->id)->value('quantity'));
        $this->assertSame(1, $this->match->goals()->where('type', GoalType::OwnGoal)->value('quantity'));
        $this->assertSame(0, $this->match->goals()->where('athlete_id', $this->tizil->id)->count()); // zero não grava linha
        $this->assertSame(2, $this->match->concededGoals()->where('athlete_id', $this->keeper->id)->value('quantity'));
        $this->assertSame(0, $this->match->fresh()->pendingGoals());
    }

    public function test_cannot_assign_more_goals_than_the_score(): void
    {
        $this->save(['scored' => [$this->bebel->id => 3], 'guest_goals' => 1])->assertSessionHasErrors('goals');
        $this->save(['conceded' => [$this->keeper->id => 3]])->assertSessionHasErrors('goals');

        $this->assertSame(0, $this->match->goals()->count() + $this->match->concededGoals()->count());
    }

    public function test_partial_save_shows_pending_goals(): void
    {
        $this->save(['scored' => [$this->bebel->id => 1], 'conceded' => [$this->keeper->id => 2]])
            ->assertSessionHas('success', 'Gols salvos. Faltam 2 gols para atribuir.');

        $this->assertSame(2, $this->match->fresh()->pendingGoals());
        $this->get(route('admin.matches.index'))->assertSee('faltam 2 gols');
    }

    public function test_saving_twice_does_not_duplicate(): void
    {
        $data = ['scored' => [$this->bebel->id => 2, $this->tizil->id => 1], 'conceded' => [$this->keeper->id => 2]];

        $this->save($data)->assertSessionHasNoErrors();
        $this->save($data)->assertSessionHasNoErrors();

        $this->assertSame(2, $this->match->goals()->count());
        $this->assertSame(3, (int) $this->match->goals()->sum('quantity'));
        $this->assertSame(1, $this->match->concededGoals()->count());
    }

    public function test_save_replaces_previous_entries(): void
    {
        $this->save(['scored' => [$this->bebel->id => 3]]);
        $this->save(['scored' => [$this->tizil->id => 1]]);

        $this->assertSame([$this->tizil->id => 1], $this->match->goals()->pluck('quantity', 'athlete_id')->all());
    }

    public function test_athlete_of_another_club_is_refused(): void
    {
        $foreign = Athlete::factory()->create(['club_id' => Club::factory()->create()->id]);

        $this->save(['scored' => [$foreign->id => 1]])->assertSessionHasErrors('goals');
        $this->assertSame(0, $this->match->goals()->count());
    }

    public function test_inactive_athlete_keeps_existing_goals_but_cannot_receive_new_ones(): void
    {
        $this->match->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $this->tizil->id, 'quantity' => 1]);
        $this->tizil->update(['is_active' => false]);
        $retired = Athlete::factory()->create(['club_id' => $this->club->id, 'is_active' => false]);

        $this->get(route('admin.matches.goals.edit', $this->match))->assertSee('Tizil')->assertSee('(inativo)');
        $this->save(['scored' => [$this->tizil->id => 1]])->assertSessionHasNoErrors();
        $this->save(['scored' => [$retired->id => 1]])->assertSessionHasErrors('goals');
    }

    public function test_scorers_are_ordered_by_goals_in_the_competition(): void
    {
        $zeca = Athlete::factory()->create(['club_id' => $this->club->id, 'nickname' => 'Zeca']);
        $previous = FootballMatch::factory()->create(['club_id' => $this->club->id, 'competition_id' => $this->match->competition_id]);
        $previous->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $zeca->id, 'quantity' => 3]);
        $previous->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $this->tizil->id, 'quantity' => 1]);

        // Gols de outro campeonato não contam
        $otherCompetition = FootballMatch::factory()->create(['club_id' => $this->club->id]);
        $otherCompetition->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $this->bebel->id, 'quantity' => 9]);

        $this->get(route('admin.matches.goals.edit', $this->match))
            ->assertSeeInOrder(['Zeca', 'Tizil', 'Bebel', 'Paredão']);

        // Quem já tem gol nesta partida continua no topo
        $this->match->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $this->keeper->id, 'quantity' => 1]);
        $this->get(route('admin.matches.goals.edit', $this->match))
            ->assertSeeInOrder(['Paredão', 'Zeca', 'Tizil', 'Bebel']);
    }

    public function test_jump_shortcut_appears_only_with_goals_on_both_sides(): void
    {
        $this->get(route('admin.matches.goals.edit', $this->match))
            ->assertSee('id="quem-sofreu"', false)
            ->assertSee('data-jump', false);

        $this->match->update(['goals_against' => 0]);
        $this->get(route('admin.matches.goals.edit', $this->match))->assertDontSee('data-jump', false);
    }

    public function test_line_player_can_be_set_as_keeper(): void
    {
        $this->save(['conceded' => [$this->bebel->id => 1, $this->keeper->id => 1]])->assertSessionHasNoErrors();

        $this->assertSame(2, (int) $this->match->concededGoals()->sum('quantity'));
        $this->get(route('admin.matches.goals.edit', $this->match))->assertSee('(na linha)');
    }

    public function test_match_without_score_redirects_to_edit(): void
    {
        $scheduled = FootballMatch::factory()->create(['club_id' => $this->club->id, 'status' => MatchStatus::Scheduled, 'goals_for' => null, 'goals_against' => null]);

        $this->get(route('admin.matches.goals.edit', $scheduled))->assertRedirect(route('admin.matches.edit', $scheduled));
        $this->put(route('admin.matches.goals.update', $scheduled), ['own_goals' => 1])->assertRedirect(route('admin.matches.edit', $scheduled));
        $this->assertSame(0, $scheduled->goals()->count());
    }

    public function test_saving_a_played_match_opens_the_goals_screen(): void
    {
        $this->put(route('admin.matches.update', $this->match), [
            'competition_id' => $this->match->competition_id,
            'played_on' => '2026-12-13',
            'venue' => 'home',
            'opponent_team_id' => $this->match->opponent_team_id,
            'status' => 'played',
            'goals_for' => 3,
            'goals_against' => 2,
        ])->assertRedirect(route('admin.matches.goals.edit', $this->match));
    }

    public function test_goals_of_another_club_match_return_404(): void
    {
        $foreign = FootballMatch::factory()->create(['club_id' => Club::factory()->create()->id]);

        $this->get(route('admin.matches.goals.edit', $foreign))->assertNotFound();
        $this->put(route('admin.matches.goals.update', $foreign), ['own_goals' => 1])->assertNotFound();
    }
}

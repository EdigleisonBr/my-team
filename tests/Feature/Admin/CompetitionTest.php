<?php

namespace Tests\Feature\Admin;

use App\Enums\CompetitionStatus;
use App\Models\Club;
use App\Models\Competition;
use App\Models\FootballMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompetitionTest extends TestCase
{
    use RefreshDatabase;

    private Club $club;

    protected function setUp(): void
    {
        parent::setUp();

        $this->club = Club::factory()->create(['slug' => 'nono-fc']);
        $this->actingAs(User::factory()->forClub($this->club)->create());
    }

    private function competition(array $attributes = []): Competition
    {
        return Competition::factory()->create(array_merge(['club_id' => $this->club->id], $attributes));
    }

    public function test_list_shows_matches_count_and_public_address(): void
    {
        $competition = $this->competition(['name' => 'Copa Sertãozinho', 'slug' => 'copa-sertaozinho']);
        FootballMatch::factory()->count(2)->create(['club_id' => $this->club->id, 'competition_id' => $competition->id]);
        Competition::factory()->create(['club_id' => Club::factory()->create()->id, 'name' => 'Copa de Outro Time']);

        $this->get(route('admin.competitions.index'))
            ->assertOk()
            ->assertSee('Copa Sertãozinho')
            ->assertSee('2 partidas')
            ->assertSee('/nono-fc/copa-sertaozinho')
            ->assertDontSee('Copa de Outro Time');
    }

    public function test_competition_is_created_with_slug(): void
    {
        $this->post(route('admin.competitions.store'), ['name' => '  Campeonato de   Sábado 2027 ', 'is_ongoing' => '1'])
            ->assertRedirect(route('admin.competitions.index'))
            ->assertSessionHas('success');

        $competition = Competition::firstOrFail();
        $this->assertSame('Campeonato de Sábado 2027', $competition->name);
        $this->assertSame('campeonato-de-sabado-2027', $competition->slug);
        $this->assertSame($this->club->id, $competition->club_id);
        $this->assertSame(CompetitionStatus::Ongoing, $competition->status);
    }

    public function test_competition_can_be_created_as_finished(): void
    {
        $this->post(route('admin.competitions.store'), ['name' => 'Copa 2025', 'is_ongoing' => '0']);

        $this->assertSame(CompetitionStatus::Finished, Competition::firstOrFail()->status);
    }

    public function test_name_is_required(): void
    {
        $this->post(route('admin.competitions.store'), ['name' => '   '])->assertSessionHasErrors('name');

        $this->assertSame(0, Competition::count());
    }

    public function test_repeated_name_in_the_club_is_refused(): void
    {
        $this->competition(['name' => 'Amistosos 2026']);

        $this->post(route('admin.competitions.store'), ['name' => 'amistosos 2026', 'is_ongoing' => '1'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Competition::count());
    }

    public function test_same_name_is_allowed_in_another_club(): void
    {
        Competition::factory()->create(['club_id' => Club::factory()->create()->id, 'name' => 'Amistosos 2026', 'slug' => 'amistosos-2026']);

        $this->post(route('admin.competitions.store'), ['name' => 'Amistosos 2026', 'is_ongoing' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame('amistosos-2026', Competition::firstOrFail()->slug);
    }

    public function test_rename_updates_the_slug(): void
    {
        $competition = $this->competition(['name' => 'Copa', 'slug' => 'copa']);

        $this->put(route('admin.competitions.update', $competition), ['name' => 'Copa Regional', 'is_ongoing' => '1'])
            ->assertSessionHasNoErrors();

        $competition->refresh();
        $this->assertSame('Copa Regional', $competition->name);
        $this->assertSame('copa-regional', $competition->slug);
    }

    public function test_saving_the_same_name_keeps_the_slug(): void
    {
        $competition = $this->competition(['name' => 'Copa', 'slug' => 'copa-antiga']);

        $this->put(route('admin.competitions.update', $competition), ['name' => 'Copa', 'is_ongoing' => '0'])
            ->assertSessionHasNoErrors();

        $competition->refresh();
        $this->assertSame('copa-antiga', $competition->slug);
        $this->assertSame(CompetitionStatus::Finished, $competition->status);
    }

    public function test_rename_to_another_competition_name_is_refused(): void
    {
        $this->competition(['name' => 'Copa A']);
        $competition = $this->competition(['name' => 'Copa B']);

        $this->put(route('admin.competitions.update', $competition), ['name' => 'Copa A', 'is_ongoing' => '1'])
            ->assertSessionHasErrors('name');
    }

    public function test_competition_is_finished_and_reopened(): void
    {
        $competition = $this->competition(['status' => CompetitionStatus::Ongoing]);

        $this->put(route('admin.competitions.status', $competition))->assertSessionHas('success');
        $this->assertSame(CompetitionStatus::Finished, $competition->fresh()->status);

        $this->put(route('admin.competitions.status', $competition))->assertSessionHas('success');
        $this->assertSame(CompetitionStatus::Ongoing, $competition->fresh()->status);
    }

    public function test_competition_without_matches_is_deleted(): void
    {
        $competition = $this->competition();

        $this->delete(route('admin.competitions.destroy', $competition))->assertSessionHas('success');

        $this->assertModelMissing($competition);
    }

    public function test_competition_with_matches_cannot_be_deleted(): void
    {
        $competition = $this->competition();
        FootballMatch::factory()->create(['club_id' => $this->club->id, 'competition_id' => $competition->id]);

        $this->get(route('admin.competitions.index'))->assertSee('Tem partidas: só pode encerrar.');
        $this->delete(route('admin.competitions.destroy', $competition))->assertSessionHas('error');

        $this->assertModelExists($competition);
    }

    public function test_competitions_of_another_club_cannot_be_changed(): void
    {
        $other = Competition::factory()->create(['club_id' => Club::factory()->create()->id]);

        $this->put(route('admin.competitions.update', $other), ['name' => 'Invasão', 'is_ongoing' => '1'])->assertNotFound();
        $this->put(route('admin.competitions.status', $other))->assertNotFound();
        $this->delete(route('admin.competitions.destroy', $other))->assertNotFound();

        $this->assertModelExists($other);
    }
}

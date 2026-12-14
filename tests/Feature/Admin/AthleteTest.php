<?php

namespace Tests\Feature\Admin;

use App\Enums\GoalType;
use App\Models\Athlete;
use App\Models\Club;
use App\Models\FootballMatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AthleteTest extends TestCase
{
    use RefreshDatabase;

    private Club $club;

    protected function setUp(): void
    {
        parent::setUp();

        $this->club = Club::factory()->create();
        $this->actingAs(User::factory()->forClub($this->club)->create());
    }

    private function athlete(array $attributes = []): Athlete
    {
        return Athlete::factory()->create(array_merge(['club_id' => $this->club->id], $attributes));
    }

    public function test_list_shows_active_athletes_by_default(): void
    {
        $this->athlete(['nickname' => 'Bebel', 'is_goalkeeper' => true]);
        $this->athlete(['nickname' => 'Tizil', 'is_active' => false]);

        $this->get(route('admin.athletes.index'))
            ->assertOk()
            ->assertSee('Bebel')
            ->assertSee('Goleiro')
            ->assertDontSee('Tizil');

        $this->get(route('admin.athletes.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Tizil')
            ->assertDontSee('Bebel');
    }

    public function test_list_does_not_show_athletes_of_another_club(): void
    {
        Athlete::factory()->create(['club_id' => Club::factory()->create()->id, 'nickname' => 'Intruso']);

        $this->get(route('admin.athletes.index'))->assertOk()->assertDontSee('Intruso');
    }

    public function test_athlete_is_created_with_only_the_nickname(): void
    {
        $this->post(route('admin.athletes.store'), ['nickname' => '  Bebel  ', 'is_active' => '1'])
            ->assertRedirect(route('admin.athletes.index'))
            ->assertSessionHas('success');

        $athlete = Athlete::firstOrFail();
        $this->assertSame('Bebel', $athlete->nickname);
        $this->assertSame($this->club->id, $athlete->club_id);
        $this->assertNull($athlete->full_name);
        $this->assertNull($athlete->birth_date);
        $this->assertNull($athlete->phone);
        $this->assertNull($athlete->instagram);
        $this->assertFalse($athlete->is_goalkeeper);
        $this->assertTrue($athlete->is_active);
    }

    public function test_optional_fields_are_normalized(): void
    {
        $this->post(route('admin.athletes.store'), [
            'nickname' => 'Bebel',
            'full_name' => 'Gabriel Souza',
            'birth_date' => '1990-04-12',
            'phone' => '16991335152',
            'instagram' => 'https://www.instagram.com/Bebel.10/',
            'is_goalkeeper' => '1',
            'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $athlete = Athlete::firstOrFail();
        $this->assertSame('(16) 99133-5152', $athlete->phone);
        $this->assertSame('bebel.10', $athlete->instagram);
        $this->assertSame('1990-04-12', $athlete->birth_date->format('Y-m-d'));
        $this->assertTrue($athlete->is_goalkeeper);
    }

    public function test_instagram_is_stored_without_at_sign(): void
    {
        $this->post(route('admin.athletes.store'), ['nickname' => 'Bebel', 'instagram' => '@bebel', 'is_active' => '1']);

        $this->assertSame('bebel', Athlete::firstOrFail()->instagram);
    }

    public function test_invalid_optional_fields_are_refused(): void
    {
        $this->post(route('admin.athletes.store'), [
            'nickname' => '',
            'birth_date' => today()->addDay()->format('Y-m-d'),
            'phone' => '123',
            'instagram' => 'nome com espaço',
        ])->assertSessionHasErrors(['nickname', 'birth_date', 'phone', 'instagram']);

        $this->assertSame(0, Athlete::count());
    }

    public function test_nickname_must_be_unique_among_active_athletes(): void
    {
        $this->athlete(['nickname' => 'Bebel']);

        $this->post(route('admin.athletes.store'), ['nickname' => 'bebel', 'is_active' => '1'])
            ->assertSessionHasErrors('nickname');

        // Inativo com o mesmo apelido pode
        $this->post(route('admin.athletes.store'), ['nickname' => 'Bebel', 'is_active' => '0'])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Athlete::count());
    }

    public function test_nickname_can_repeat_an_inactive_athlete_or_another_club(): void
    {
        $this->athlete(['nickname' => 'Bebel', 'is_active' => false]);
        Athlete::factory()->create(['club_id' => Club::factory()->create()->id, 'nickname' => 'Tizil']);

        $this->post(route('admin.athletes.store'), ['nickname' => 'Bebel', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->post(route('admin.athletes.store'), ['nickname' => 'Tizil', 'is_active' => '1'])->assertSessionHasNoErrors();
    }

    public function test_athlete_is_updated_keeping_own_nickname(): void
    {
        $athlete = $this->athlete(['nickname' => 'Bebel', 'phone' => '(16) 99999-9999']);

        $this->put(route('admin.athletes.update', $athlete), ['nickname' => 'Bebel', 'full_name' => 'Gabriel', 'is_active' => '1'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.athletes.index'));

        $athlete->refresh();
        $this->assertSame('Gabriel', $athlete->full_name);
        $this->assertNull($athlete->phone); // campo apagado no formulário fica vazio
    }

    public function test_athlete_is_inactivated_and_reactivated(): void
    {
        $athlete = $this->athlete(['nickname' => 'Bebel']);

        $this->put(route('admin.athletes.status', $athlete))->assertSessionHas('success');
        $this->assertFalse($athlete->fresh()->is_active);

        $this->put(route('admin.athletes.status', $athlete))->assertSessionHas('success');
        $this->assertTrue($athlete->fresh()->is_active);
    }

    public function test_list_has_an_active_switch_per_athlete(): void
    {
        $athlete = $this->athlete(['nickname' => 'Bebel']);

        $this->get(route('admin.athletes.index'))
            ->assertOk()
            ->assertSee('data-status-switch', false)
            ->assertSee('action="'.route('admin.athletes.status', $athlete).'"', false)
            ->assertSee('Bebel ativo');
    }

    public function test_list_has_instagram_copy_buttons(): void
    {
        $this->athlete(['nickname' => 'Bebel', 'instagram' => 'bebel.10']);
        $this->athlete(['nickname' => 'Tizil']);

        $this->get(route('admin.athletes.index'))
            ->assertOk()
            ->assertSee('data-copy-all-instagram', false)
            ->assertSee('data-copy-instagram="@bebel.10"', false)
            ->assertSee('data-instagram="bebel.10"', false)
            ->assertSee('Copiar o Instagram de Bebel');
    }

    public function test_copy_all_button_is_hidden_without_instagrams(): void
    {
        $this->athlete(['nickname' => 'Tizil']);

        $this->get(route('admin.athletes.index'))->assertOk()->assertDontSee('data-copy-all-instagram', false);
    }

    public function test_reactivation_is_refused_when_nickname_is_in_use(): void
    {
        $inactive = $this->athlete(['nickname' => 'Bebel', 'is_active' => false]);
        $this->athlete(['nickname' => 'Bebel']);

        $this->put(route('admin.athletes.status', $inactive))->assertSessionHas('error');
        $this->assertFalse($inactive->fresh()->is_active);
    }

    public function test_athlete_without_goals_is_deleted(): void
    {
        $athlete = $this->athlete();

        $this->delete(route('admin.athletes.destroy', $athlete))->assertSessionHas('success');

        $this->assertModelMissing($athlete);
    }

    public function test_athlete_with_goals_cannot_be_deleted(): void
    {
        $scorer = $this->athlete(['nickname' => 'Bebel']);
        $goalkeeper = $this->athlete(['nickname' => 'Paredão', 'is_goalkeeper' => true]);
        $match = FootballMatch::factory()->create(['club_id' => $this->club->id]);
        $match->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $scorer->id, 'quantity' => 2]);
        $match->concededGoals()->create(['athlete_id' => $goalkeeper->id, 'quantity' => 1]);

        $this->get(route('admin.athletes.index'))->assertSee('Tem gols lançados: só pode inativar.');

        $this->delete(route('admin.athletes.destroy', $scorer))->assertSessionHas('error');
        $this->delete(route('admin.athletes.destroy', $goalkeeper))->assertSessionHas('error');

        $this->assertModelExists($scorer);
        $this->assertModelExists($goalkeeper);
    }

    public function test_athletes_of_another_club_cannot_be_changed(): void
    {
        $other = Athlete::factory()->create(['club_id' => Club::factory()->create()->id]);

        $this->put(route('admin.athletes.update', $other), ['nickname' => 'Hacker', 'is_active' => '1'])->assertNotFound();
        $this->put(route('admin.athletes.status', $other))->assertNotFound();
        $this->delete(route('admin.athletes.destroy', $other))->assertNotFound();

        $this->assertModelExists($other);
    }
}

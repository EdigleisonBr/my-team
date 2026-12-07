<?php

namespace Tests\Feature\Platform;

use App\Enums\MatchStatus;
use App\Models\Club;
use App\Models\Competition;
use App\Models\FootballMatch;
use App\Models\Team;
use App\Models\User;
use App\Services\PublicPageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TeamCatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->platformAdmin()->create();
        $this->actingAs($this->admin);
    }

    private function matchAgainst(Team $opponent, ?Club $club = null): FootballMatch
    {
        $club ??= Club::factory()->create();

        return FootballMatch::factory()->create([
            'club_id' => $club->id,
            'competition_id' => Competition::factory()->create(['club_id' => $club->id])->id,
            'opponent_team_id' => $opponent->id,
            'status' => MatchStatus::Played, 'goals_for' => 1, 'goals_against' => 0,
        ]);
    }

    public function test_only_platform_admin_reaches_the_catalog(): void
    {
        $club = Club::factory()->create();
        $this->actingAs(User::factory()->forClub($club)->create());

        $this->get(route('platform.teams.index'))->assertForbidden();
    }

    public function test_index_searches_by_name_and_reference(): void
    {
        Team::factory()->create(['name' => 'Juventude', 'reference' => 'Bairro Ipiranga']);
        Team::factory()->create(['name' => 'Juventude', 'reference' => 'Centro']);
        Team::factory()->create(['name' => 'Mega Star']);

        $this->get(route('platform.teams.index', ['q' => 'juventude ipiranga']))
            ->assertOk()
            ->assertSee('Bairro Ipiranga')
            ->assertDontSee('Centro')
            ->assertDontSee('Mega Star');
    }

    public function test_admin_edits_any_team_and_colors_only_when_changed(): void
    {
        $team = Team::factory()->create(['name' => 'Mega Star', 'primary_color' => null]);

        $this->put(route('platform.teams.update', $team), [
            'name' => 'Mega Star FC', 'reference' => 'Vila Nova',
            'primary_color' => '#0f766e', 'secondary_color' => '#ffffff', 'tertiary_color' => '#134e4a', 'colors_changed' => 0,
        ])->assertRedirect(route('platform.teams.index'));

        $team->refresh();
        $this->assertSame(['Mega Star FC', 'Vila Nova', null], [$team->name, $team->reference, $team->primary_color]);

        $this->put(route('platform.teams.update', $team), [
            'name' => 'Mega Star FC', 'primary_color' => '#b91c1c', 'secondary_color' => '#ffffff', 'tertiary_color' => '#111827', 'colors_changed' => 1,
        ]);
        $this->assertSame('#b91c1c', $team->fresh()->primary_color);
    }

    public function test_admin_uploads_a_shield_for_any_team(): void
    {
        $team = Club::factory()->create()->team; // até o time de um cliente

        $this->put(route('platform.teams.update', $team), [
            'name' => $team->name,
            'shield' => UploadedFile::fake()->image('escudo.png', 400, 300),
        ])->assertRedirect(route('platform.teams.index'));

        $path = $team->fresh()->shield_path;
        $this->assertNotNull($path);
        $file = public_path(config('meutime.shield.directory').'/'.$path);
        $this->assertFileExists($file);
        File::delete($file);
    }

    public function test_admin_creates_a_catalog_team_with_shield_and_colors(): void
    {
        $this->get(route('platform.teams.create'))->assertOk()->assertSee('Novo time');

        $this->post(route('platform.teams.store'), [
            'name' => '  Mega   Star ', 'reference' => 'Vila Nova',
            'shield' => UploadedFile::fake()->image('escudo.png', 300, 300),
            'primary_color' => '#b91c1c', 'secondary_color' => '#ffffff', 'tertiary_color' => '#111827', 'colors_changed' => 1,
        ])->assertRedirect(route('platform.teams.index', ['q' => 'Mega Star']))
            ->assertSessionHas('success', 'Mega Star cadastrado no catálogo.');

        $team = Team::where('name', 'Mega Star')->firstOrFail();
        $this->assertSame(['Vila Nova', '#b91c1c', null], [$team->reference, $team->primary_color, $team->created_by_club_id]);
        $file = public_path(config('meutime.shield.directory').'/'.$team->shield_path);
        $this->assertFileExists($file);
        File::delete($file);
    }

    public function test_new_team_without_touching_colors_keeps_the_default_shield(): void
    {
        $this->post(route('platform.teams.store'), [
            'name' => 'Juventude', 'primary_color' => '#0f766e', 'secondary_color' => '#ffffff', 'tertiary_color' => '#134e4a', 'colors_changed' => 0,
        ]);

        $team = Team::where('name', 'Juventude')->firstOrFail();
        $this->assertSame([null, null], [$team->primary_color, $team->shield_path]);
    }

    public function test_new_team_follows_the_unique_name_and_reference_rule(): void
    {
        Team::factory()->create(['name' => 'Juventude', 'reference' => null]);

        $this->from(route('platform.teams.create'))
            ->post(route('platform.teams.store'), ['name' => 'Juventude'])
            ->assertSessionHasErrors('reference');
        $this->assertSame(1, Team::where('name', 'Juventude')->count());

        $this->getJson(route('platform.teams.check', ['name' => 'juventude']))
            ->assertOk()
            ->assertJsonPath('reference_required', true)
            ->assertJsonPath('similar.0.name', 'Juventude');
    }

    public function test_club_admin_cannot_create_in_the_platform_catalog(): void
    {
        $club = Club::factory()->create();
        $this->actingAs(User::factory()->forClub($club)->create());

        $this->get(route('platform.teams.create'))->assertForbidden();
        $this->post(route('platform.teams.store'), ['name' => 'Intruso'])->assertForbidden();
        $this->getJson(route('platform.teams.check', ['name' => 'Intruso']))->assertForbidden();
    }

    public function test_edit_respects_the_unique_name_and_reference(): void
    {
        Team::factory()->create(['name' => 'Juventude', 'reference' => null]);
        $team = Team::factory()->create(['name' => 'Juventude', 'reference' => 'Centro']);

        $this->from(route('platform.teams.edit', $team))
            ->put(route('platform.teams.update', $team), ['name' => 'Juventude', 'reference' => ''])
            ->assertSessionHasErrors('reference');
    }

    public function test_delete_only_without_matches_and_not_client(): void
    {
        $free = Team::factory()->create();
        $played = Team::factory()->create();
        $this->matchAgainst($played);
        $client = Club::factory()->create()->team;

        $this->delete(route('platform.teams.destroy', $free))->assertSessionHas('success');
        $this->delete(route('platform.teams.destroy', $played))->assertSessionHas('error');
        $this->delete(route('platform.teams.destroy', $client))->assertSessionHas('error');

        $this->assertModelMissing($free);
        $this->assertModelExists($played);
        $this->assertModelExists($client);
    }

    public function test_merge_confirmation_shows_how_many_matches_move(): void
    {
        $leaving = Team::factory()->create(['name' => 'MegaStar', 'reference' => 'Duplicado']);
        $staying = Team::factory()->create(['name' => 'Mega Star', 'reference' => 'Vila Nova']);
        $this->matchAgainst($leaving);
        $this->matchAgainst($leaving);

        $this->get(route('platform.teams.merge', $leaving))->assertOk()->assertSee('Vila Nova'); // parecido sugerido
        $this->get(route('platform.teams.merge', [$leaving, 'into' => $staying->id]))
            ->assertOk()
            ->assertSee('2 partidas')
            ->assertSee('de 2 clientes');
    }

    public function test_merge_moves_matches_deletes_the_duplicate_and_refreshes_caches(): void
    {
        $leaving = Team::factory()->create(['name' => 'MegaStar']);
        $staying = Team::factory()->create(['name' => 'Mega Star']);
        $match = $this->matchAgainst($leaving);
        $other = $this->matchAgainst($staying);
        $key = PublicPageService::cacheKey($match->club_id, $match->competition_id);
        Cache::put($key, ['velho'], 600);

        $this->post(route('platform.teams.merge.store', $leaving), ['into' => $staying->id])
            ->assertRedirect()
            ->assertSessionHas('success', 'MegaStar mesclado em Mega Star: 1 partida movida.');

        $this->assertModelMissing($leaving);
        $this->assertSame($staying->id, $match->fresh()->opponent_team_id);
        $this->assertSame($staying->id, $other->fresh()->opponent_team_id);
        $this->assertFalse(Cache::has($key));
    }

    public function test_staying_team_without_shield_keeps_the_leaving_shield(): void
    {
        $directory = public_path(config('meutime.shield.directory'));
        File::ensureDirectoryExists($directory);
        File::put("{$directory}/teste-mesclar.webp", 'x');
        $leaving = Team::factory()->create(['shield_path' => 'teste-mesclar.webp']);
        $staying = Team::factory()->create(['shield_path' => null]);

        $this->post(route('platform.teams.merge.store', $leaving), ['into' => $staying->id]);

        $this->assertSame('teste-mesclar.webp', $staying->fresh()->shield_path);
        $this->assertFileExists("{$directory}/teste-mesclar.webp");
        File::delete("{$directory}/teste-mesclar.webp");
    }

    public function test_client_team_cannot_leave_and_client_cannot_play_itself(): void
    {
        $client = Club::factory()->create();
        $duplicate = Team::factory()->create();
        $this->matchAgainst($duplicate, $client); // o cliente já jogou contra o duplicado dele mesmo

        $this->post(route('platform.teams.merge.store', $client->team), ['into' => $duplicate->id])->assertSessionHas('error');
        $this->post(route('platform.teams.merge.store', $duplicate), ['into' => $client->team->id])->assertSessionHas('error');
        $this->post(route('platform.teams.merge.store', $duplicate), ['into' => $duplicate->id])->assertSessionHas('error');

        $this->assertModelExists($duplicate);
    }
}

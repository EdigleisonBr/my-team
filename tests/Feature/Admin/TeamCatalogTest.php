<?php

namespace Tests\Feature\Admin;

use App\Models\Club;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeamCatalogTest extends TestCase
{
    use RefreshDatabase;

    private Club $club;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('shields');
        $this->club = Club::factory()->create();
        $this->actingAs(User::factory()->forClub($this->club)->create());
    }

    private function team(string $name, ?string $reference = null): Team
    {
        return Team::factory()->create(['name' => $name, 'reference' => $reference]);
    }

    private function searchNames(string $query): array
    {
        return collect($this->getJson(route('admin.teams.search', ['q' => $query]))->assertOk()->json('data'))
            ->map(fn ($team) => trim($team['name'].' '.$team['reference']))
            ->all();
    }

    public function test_search_ignores_case_accents_spaces_and_fc(): void
    {
        $this->team('Mega Star', 'Sertãozinho');
        $this->team('Borracharia');

        $this->assertSame(['Mega Star Sertãozinho'], $this->searchNames('megastar'));
        $this->assertSame(['Mega Star Sertãozinho'], $this->searchNames('MEGA-STAR FC'));
    }

    public function test_search_matches_name_plus_reference(): void
    {
        $this->team('Juventude', 'Bairro Ipiranga');
        $this->team('Juventude', 'Vila Virgínia');

        $this->assertSame(['Juventude Bairro Ipiranga'], $this->searchNames('juventude ipiranga'));
        $this->assertCount(2, $this->searchNames('juventude'));
    }

    public function test_search_does_not_return_the_club_own_team(): void
    {
        $this->club->team->update(['name' => 'Nonô FC']);

        $this->assertSame([], $this->searchNames('nono'));
    }

    public function test_search_returns_shield_data(): void
    {
        $this->team('Mega Star');

        $this->getJson(route('admin.teams.search', ['q' => 'mega']))
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'name', 'reference', 'shield_url', 'colors']]]);
    }

    public function test_check_lists_similar_teams(): void
    {
        $this->team('Mega Star');      // mesmo nome normalizado
        $this->team('Megastar Veteranos'); // um contém o outro
        $this->team('Megatron');       // 4 primeiros caracteres iguais
        $this->team('Borracharia');

        $similar = collect($this->getJson(route('admin.teams.check', ['name' => 'Megastar']))->json('similar'))->pluck('name');

        $this->assertEqualsCanonicalizing(['Mega Star', 'Megastar Veteranos', 'Megatron'], $similar->all());
    }

    public function test_check_requires_reference_when_name_exists(): void
    {
        $this->team('Juventude');

        $this->getJson(route('admin.teams.check', ['name' => 'juventude']))
            ->assertJson(['reference_required' => true, 'problem' => 'Já existe time com esse nome. Informe uma referência para diferenciar.']);

        $this->getJson(route('admin.teams.check', ['name' => 'juventude', 'reference' => 'Ipiranga']))
            ->assertJson(['reference_required' => true, 'problem' => null]);

        $this->getJson(route('admin.teams.check', ['name' => 'Borracharia']))
            ->assertJson(['reference_required' => false, 'problem' => null]);
    }

    public function test_quick_create_adds_team_to_catalog(): void
    {
        $this->postJson(route('admin.teams.store'), [
            'name' => 'Borracharia',
            'reference' => 'Jardim Ipê',
            'shield' => UploadedFile::fake()->image('escudo.png', 400, 400),
        ])->assertCreated()->assertJsonPath('data.name', 'Borracharia');

        $team = Team::where('name', 'Borracharia')->firstOrFail();
        $this->assertSame($this->club->id, $team->created_by_club_id);
        $this->assertSame('jardimipe', $team->normalized_reference);
        Storage::disk('shields')->assertExists($team->shield_path);
    }

    public function test_second_team_with_same_name_needs_a_different_reference(): void
    {
        $this->team('Juventude', 'Ipiranga');

        $this->postJson(route('admin.teams.store'), ['name' => 'Juventude'])
            ->assertUnprocessable()->assertJsonValidationErrors('reference');

        $this->postJson(route('admin.teams.store'), ['name' => 'JUVENTUDE FC', 'reference' => 'ipiranga'])
            ->assertUnprocessable()->assertJsonValidationErrors('reference');

        $this->postJson(route('admin.teams.store'), ['name' => 'Juventude', 'reference' => 'Vila Virgínia'])
            ->assertCreated();

        $this->assertSame(2, Team::where('normalized_name', 'juventude')->count());
    }

    public function test_quick_create_requires_a_name(): void
    {
        $this->postJson(route('admin.teams.store'), ['name' => ' - '])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_catalog_endpoints_require_a_club_admin(): void
    {
        auth()->logout();

        $this->getJson(route('admin.teams.search', ['q' => 'mega']))->assertUnauthorized();
        $this->postJson(route('admin.teams.store'), ['name' => 'Teste'])->assertUnauthorized();
    }
}

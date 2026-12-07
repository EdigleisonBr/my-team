<?php

namespace Tests\Feature\Admin;

use App\Models\Club;
use App\Models\FootballMatch;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OpponentTest extends TestCase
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

    private function createdByClub(array $attributes = []): Team
    {
        $team = Team::factory()->create($attributes);
        $team->forceFill(['created_by_club_id' => $this->club->id])->save();

        return $team;
    }

    private function matchAgainst(Team $team, ?Club $club = null, int $count = 1): void
    {
        FootballMatch::factory()->count($count)->create(['club_id' => ($club ?? $this->club)->id, 'opponent_team_id' => $team->id]);
    }

    public function test_list_shows_faced_and_created_teams_with_badges(): void
    {
        $faced = Team::factory()->create(['name' => 'Mega Star']);
        $this->matchAgainst($faced, count: 3);
        $mine = $this->createdByClub(['name' => 'Borracharia']);
        Team::factory()->create(['name' => 'Time Desconhecido']);

        $this->get(route('admin.opponents.index'))
            ->assertOk()
            ->assertSee('Mega Star')
            ->assertSee('3 jogos contra')
            ->assertSee('Borracharia')
            ->assertSee('nenhum jogo ainda')
            ->assertSee('Criado por você')
            ->assertSee('Catálogo (só leitura)')
            ->assertDontSee('Time Desconhecido');
    }

    public function test_creator_edits_name_reference_and_shield(): void
    {
        $team = $this->createdByClub(['name' => 'Borracharia', 'reference' => null]);
        $this->matchAgainst($team);

        $this->put(route('admin.opponents.update', $team), [
            'name' => 'Borracharia do Zé',
            'reference' => 'Jardim Ipê',
            'shield' => UploadedFile::fake()->image('escudo.png', 300, 300),
        ])->assertRedirect(route('admin.opponents.index'))->assertSessionHas('success');

        $team->refresh();
        $this->assertSame('Borracharia do Zé', $team->name);
        $this->assertSame('Jardim Ipê', $team->reference);
        Storage::disk('shields')->assertExists($team->shield_path);
    }

    public function test_shield_can_be_removed(): void
    {
        Storage::disk('shields')->put('antigo.webp', 'x');
        $team = $this->createdByClub(['shield_path' => 'antigo.webp']);

        $this->put(route('admin.opponents.update', $team), ['name' => $team->name, 'reference' => $team->reference, 'remove_shield' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertNull($team->fresh()->shield_path);
        Storage::disk('shields')->assertMissing('antigo.webp');
    }

    public function test_team_used_by_another_client_becomes_read_only(): void
    {
        $team = $this->createdByClub(['name' => 'Borracharia']);
        $this->matchAgainst($team);
        $this->matchAgainst($team, Club::factory()->create());

        $this->get(route('admin.opponents.index'))->assertSee('Catálogo (só leitura)')->assertDontSee('Criado por você');

        $this->put(route('admin.opponents.update', $team), ['name' => 'Outro Nome'])->assertForbidden();
        $this->assertSame('Borracharia', $team->fresh()->name);
    }

    public function test_team_created_by_another_club_cannot_be_edited(): void
    {
        $team = Team::factory()->create(['name' => 'Mega Star']);
        $team->forceFill(['created_by_club_id' => Club::factory()->create()->id])->save();
        $this->matchAgainst($team);

        $this->put(route('admin.opponents.update', $team), ['name' => 'Hackeado'])->assertForbidden();
    }

    public function test_client_team_cannot_be_edited_as_opponent(): void
    {
        $client = Club::factory()->create();
        $client->team->forceFill(['created_by_club_id' => $this->club->id])->save();

        $this->put(route('admin.opponents.update', $client->team), ['name' => 'Hackeado'])->assertForbidden();
    }

    public function test_edit_respects_the_identity_rule(): void
    {
        Team::factory()->create(['name' => 'Juventude', 'reference' => 'Ipiranga']);
        $team = $this->createdByClub(['name' => 'Juve', 'reference' => 'Ipiranga']);

        $this->put(route('admin.opponents.update', $team), ['name' => 'Juventude', 'reference' => 'Ipiranga'])
            ->assertSessionHasErrors('reference');

        // Manter os próprios dados não conflita com ele mesmo
        $this->put(route('admin.opponents.update', $team), ['name' => 'Juve', 'reference' => 'Ipiranga'])
            ->assertSessionHasNoErrors();
    }
}

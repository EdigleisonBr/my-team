<?php

namespace Tests\Feature\Admin;

use App\Models\Club;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClubSettingsTest extends TestCase
{
    use RefreshDatabase;

    private Club $club;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('shields');
        $this->club = Club::factory()->create(['slug' => 'nono-fc', 'responsible_name' => 'Seu Nonô']);
        $this->actingAs(User::factory()->forClub($this->club)->create());
    }

    private function data(array $overrides = []): array
    {
        return array_merge([
            'name' => $this->club->team->name,
            'reference' => $this->club->team->reference,
            'primary_color' => '#0b3d91',
            'secondary_color' => '#ffffff',
            'tertiary_color' => '#111827',
            'responsible_name' => 'Seu Nonô',
            'slug' => 'nono-fc',
        ], $overrides);
    }

    public function test_page_shows_current_data(): void
    {
        $this->get(route('admin.club.edit'))
            ->assertOk()
            ->assertSee('Dados do time')
            ->assertSee('value="nono-fc"', false)
            ->assertSee('value="Seu Nonô"', false);
    }

    public function test_team_data_and_slug_are_updated(): void
    {
        $this->put(route('admin.club.update'), $this->data(['name' => 'Nonô Futebol', 'slug' => 'nono-futebol']))
            ->assertRedirect(route('admin.club.edit'))
            ->assertSessionHas('success');

        $club = $this->club->fresh();
        $this->assertSame('nono-futebol', $club->slug);
        $this->assertSame('Nonô Futebol', $club->team->name);
        $this->assertSame('nonofutebol', $club->team->normalized_name);
    }

    public function test_keeping_own_slug_and_name_is_allowed(): void
    {
        $this->put(route('admin.club.update'), $this->data())->assertSessionHasNoErrors();
    }

    public function test_replacing_shield_deletes_the_old_file(): void
    {
        $this->put(route('admin.club.update'), $this->data(['shield' => UploadedFile::fake()->image('a.png', 300, 300)]));
        $first = $this->club->fresh()->team->shield_path;

        $this->put(route('admin.club.update'), $this->data(['shield' => UploadedFile::fake()->image('b.png', 300, 300)]));
        $second = $this->club->fresh()->team->shield_path;

        $this->assertNotSame($first, $second);
        Storage::disk('shields')->assertMissing($first);
        Storage::disk('shields')->assertExists($second);
    }

    public function test_removing_shield_goes_back_to_generated_one(): void
    {
        $this->put(route('admin.club.update'), $this->data(['shield' => UploadedFile::fake()->image('a.png', 300, 300)]));
        $path = $this->club->fresh()->team->shield_path;

        $this->put(route('admin.club.update'), $this->data(['remove_shield' => '1']));

        $this->assertNull($this->club->fresh()->team->shield_path);
        Storage::disk('shields')->assertMissing($path);
        $this->get(route('admin.club.edit'))->assertSee('Escudo '.$this->club->team->name);
    }

    public function test_menu_links_to_club_settings_and_public_page(): void
    {
        $this->get('/admin')
            ->assertSee(route('admin.club.edit'), false)
            ->assertSee(route('club.show', $this->club), false);
    }
}

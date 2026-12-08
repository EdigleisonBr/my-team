<?php

namespace Tests\Feature\Tenancy;

use App\Models\Club;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SubscriptionAccessTest extends TestCase
{
    use RefreshDatabase;

    private const SUSPENDED_MESSAGE = 'O acesso deste time está suspenso. Entre em contato com o suporte.';

    public static function inactiveClubs(): array
    {
        return [
            'vencida ontem' => [['active_until' => '-1 day']],
            'suspensa' => [['suspended' => true]],
        ];
    }

    private function makeClub(array $state = []): Club
    {
        return Club::factory()->create([
            'active_until' => today()->modify($state['active_until'] ?? '+1 year'),
            'suspended_at' => ! empty($state['suspended']) ? now() : null,
        ]);
    }

    public function test_active_club_admin_logs_in_and_uses_admin(): void
    {
        $user = User::factory()->forClub($this->makeClub())->create();

        $this->post('/login', ['login' => $user->email, 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertOk()->assertSee($user->club->team->name);
    }

    public function test_club_expiring_today_is_still_active(): void
    {
        $club = $this->makeClub(['active_until' => 'today']);
        $user = User::factory()->forClub($club)->create();

        $this->assertTrue($club->isActive());
        $this->post('/login', ['login' => $user->email, 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
        $this->get('/'.$club->slug)->assertOk();
    }

    #[DataProvider('inactiveClubs')]
    public function test_login_is_refused_for_inactive_club(array $state): void
    {
        $user = User::factory()->forClub($this->makeClub($state))->create();

        $this->from('/login')
            ->post('/login', ['login' => $user->email, 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['login' => self::SUSPENDED_MESSAGE]);

        $this->assertGuest();
    }

    #[DataProvider('inactiveClubs')]
    public function test_logged_in_admin_is_logged_out_when_club_becomes_inactive(array $state): void
    {
        $club = $this->makeClub();
        $user = User::factory()->forClub($club)->create();
        $this->actingAs($user)->get('/admin')->assertOk();

        $club->forceFill([
            'active_until' => today()->modify($state['active_until'] ?? '+1 year'),
            'suspended_at' => ! empty($state['suspended']) ? now() : null,
        ])->save();
        $user->unsetRelation('club'); // em uso real o usuário é recarregado a cada requisição

        $this->get('/admin')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['login' => self::SUSPENDED_MESSAGE]);

        $this->assertGuest();
    }

    #[DataProvider('inactiveClubs')]
    public function test_public_page_is_unavailable_for_inactive_club(array $state): void
    {
        $club = $this->makeClub($state);

        $this->get('/'.$club->slug)
            ->assertForbidden()
            ->assertSee('Página indisponível no momento')
            ->assertDontSee($club->team->name);
    }

    public function test_public_page_requires_finished_onboarding(): void
    {
        $club = Club::factory()->notOnboarded()->create();

        $this->get('/'.$club->slug)->assertForbidden();
    }

    public function test_reactivation_restores_access(): void
    {
        $club = $this->makeClub(['suspended' => true]);
        $this->get('/'.$club->slug)->assertForbidden();

        $club->forceFill(['suspended_at' => null])->save();

        $this->get('/'.$club->slug)->assertOk()->assertSee($club->team->name);
    }

    public function test_unknown_slug_returns_404(): void
    {
        $this->get('/time-que-nao-existe')->assertNotFound();
    }

    public function test_admin_is_sent_to_onboarding_until_it_is_finished(): void
    {
        $user = User::factory()->forClub(Club::factory()->notOnboarded()->create())->create();

        $this->actingAs($user)->get('/admin')->assertRedirect(route('admin.onboarding'));
        $this->get('/admin/onboarding')->assertOk();
    }

    public function test_platform_admin_opening_admin_area_goes_to_platform(): void
    {
        $this->actingAs(User::factory()->platformAdmin()->create())
            ->get('/admin')
            ->assertRedirect(route('platform.dashboard'));
    }
}

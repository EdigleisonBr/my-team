<?php

namespace Tests\Feature\Auth;

use App\Models\Club;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_is_rendered(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Área do administrador')
            ->assertSee('Esqueci a senha');
    }

    public function test_team_admin_logs_in_with_valid_credentials(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', ['login' => $user->email, 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('admin.dashboard'));
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_platform_admin_is_redirected_to_platform_area(): void
    {
        $user = User::factory()->platformAdmin()->create();

        $this->post('/login', ['login' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('platform.dashboard'));
    }

    public function test_login_fails_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->from('/login')
            ->post('/login', ['login' => $user->email, 'password' => 'wrong-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['login' => 'Celular, e-mail ou senha incorretos.']);

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => $user->email, 'password' => 'wrong-password']);
        }

        $this->post('/login', ['login' => $user->email, 'password' => 'password'])
            ->assertStatus(429);

        $this->assertGuest();
    }

    public function test_admin_logs_in_with_the_phone_typed_in_any_format(): void
    {
        $user = User::factory()->forClub(Club::factory()->create())->create(['phone' => '5516991335152', 'email' => null]);

        foreach (['(16) 99133-5152', '16991335152', '+55 16 99133 5152'] as $typed) {
            $this->post('/login', ['login' => $typed, 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
            $this->assertAuthenticatedAs($user);
            auth()->logout();
        }

        $this->post('/login', ['login' => '(16) 99999-0000', 'password' => 'password'])
            ->assertSessionHasErrors(['login' => 'Celular, e-mail ou senha incorretos.']);
        $this->assertGuest();
    }

    public function test_forgot_password_offers_whatsapp_and_email(): void
    {
        config(['meutime.sales_whatsapp' => '5516991335152']);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Pedir link novo no WhatsApp')
            ->assertSee('https://wa.me/5516991335152?text=', false)
            ->assertSee('Enviar link por e-mail');
    }

    public function test_user_logs_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_register_route_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Intruso',
            'email' => 'intruso@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertStatus(405); // o caminho cai na rota GET /{club}, que não aceita POST

        $this->assertDatabaseMissing('users', ['email' => 'intruso@example.com']);
    }

    public function test_guest_is_redirected_to_login_from_admin_areas(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/platform/clubs')->assertRedirect('/login');
    }

    public function test_team_admin_cannot_open_platform_area(): void
    {
        $this->actingAs(User::factory()->create())->get('/platform/clubs')->assertForbidden();
    }

    public function test_admin_layout_uses_petroleum_theme(): void
    {
        $this->actingAs(User::factory()->forClub(Club::factory()->create())->create())
            ->get('/admin')
            ->assertOk()
            ->assertSee('assets/sneat/vendor/css/core.css', false)
            ->assertSee('Painel');

        // O CSS publicado do tema usa a cor primária verde-petróleo, sem o roxo original
        $css = file_get_contents(public_path('assets/sneat/vendor/css/core.css'));
        $this->assertStringContainsString('#0f766e', $css);
        $this->assertStringNotContainsStringIgnoringCase('#696cff', $css);
    }
}

<?php

namespace Tests\Feature\Auth;

use App\Models\Club;
use App\Models\User;
use App\Notifications\InvitationNotification;
use App\Services\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->user = User::factory()->forClub(Club::factory()->notOnboarded()->create())->invited()->create();
    }

    // Envia o convite e devolve o link que foi no e-mail
    private function sendInvitation(): string
    {
        app(InvitationService::class)->send($this->user->fresh());

        $url = null;
        Notification::assertSentTo($this->user, InvitationNotification::class, function ($notification) use (&$url) {
            $url = $notification->url;

            return true;
        });

        return $url;
    }

    public function test_invitation_email_is_sent_with_signed_link(): void
    {
        $url = $this->sendInvitation();

        $this->assertStringContainsString('/invite/'.$this->user->id, $url);
        $this->assertStringContainsString('signature=', $url);
        $this->assertStringContainsString('expires=', $url);
    }

    public function test_user_sets_password_and_is_sent_to_onboarding(): void
    {
        $url = $this->sendInvitation();

        $this->get($url)->assertOk()->assertSee('Crie a sua senha');

        $this->post($url, ['password' => 'nova-senha-123', 'password_confirmation' => 'nova-senha-123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($this->user);
        $this->assertTrue(Hash::check('nova-senha-123', $this->user->fresh()->password));
        $this->get('/admin')->assertRedirect(route('admin.onboarding'));
    }

    public function test_password_must_have_eight_characters_and_confirmation(): void
    {
        $url = $this->sendInvitation();

        $this->post($url, ['password' => 'curta', 'password_confirmation' => 'curta'])->assertSessionHasErrors('password');
        $this->post($url, ['password' => 'nova-senha-123', 'password_confirmation' => 'outra'])->assertSessionHasErrors('password');
        $this->assertNull($this->user->fresh()->password);
    }

    public function test_link_expires_after_seven_days(): void
    {
        $url = $this->sendInvitation();

        $this->travel(7)->days();
        $this->travel(1)->minutes();

        $this->get($url)->assertForbidden();
    }

    public function test_tampered_link_is_rejected(): void
    {
        $url = $this->sendInvitation();
        $other = User::factory()->forClub($this->user->club)->invited()->create();

        $this->get(str_replace('/invite/'.$this->user->id, '/invite/'.$other->id, $url))->assertForbidden();
    }

    public function test_used_link_cannot_be_used_again(): void
    {
        $url = $this->sendInvitation();
        $this->post($url, ['password' => 'nova-senha-123', 'password_confirmation' => 'nova-senha-123']);
        auth()->logout();

        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_resending_invalidates_previous_link(): void
    {
        $first = $this->sendInvitation();
        $this->travel(1)->minutes();
        $second = $this->sendInvitation();

        $this->get($first)->assertRedirect(route('login'))->assertSessionHasErrors('login');
        $this->get($second)->assertOk();
    }

    public function test_active_admin_creates_a_new_password_with_a_fresh_link(): void
    {
        $user = User::factory()->forClub(Club::factory()->create())->create(['phone' => '5516991335152']);
        $url = app(InvitationService::class)->issue($user);

        // Enquanto não usa o link, a senha antiga continua valendo
        $this->post('/login', ['login' => '16991335152', 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
        auth()->logout();

        $this->get($url)->assertOk()->assertSee('Crie uma senha nova')->assertSee('(16) 99133-5152');
        $this->post($url, ['password' => 'outra-senha-123', 'password_confirmation' => 'outra-senha-123'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success', 'Senha nova criada.');
        auth()->logout();

        $this->assertTrue(Hash::check('outra-senha-123', $user->fresh()->password));
        $this->assertNull($user->fresh()->invited_at);
        $this->get($url)->assertRedirect(route('login')); // o link vale uma vez só
    }

    public function test_current_link_is_rebuilt_the_same_until_a_new_one_is_issued(): void
    {
        $service = app(InvitationService::class);
        $issued = $service->issue($this->user);

        $this->assertSame($issued, $service->url($this->user->fresh()));

        $this->travel(7)->days();
        $this->travel(1)->minutes();
        $this->assertNull($service->url($this->user->fresh())); // vencido: a plataforma oferece "Gerar novo convite"
    }

    public function test_invited_user_cannot_log_in_before_setting_password(): void
    {
        $this->post('/login', ['login' => $this->user->email, 'password' => ''])->assertSessionHasErrors();
        $this->assertGuest();
    }
}

<?php

namespace Tests\Feature\Platform;

use App\Models\Club;
use App\Models\Team;
use App\Models\User;
use App\Notifications\InvitationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ClubManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $platformAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->platformAdmin = User::factory()->platformAdmin()->create();
    }

    private function newClubData(array $overrides = []): array
    {
        return array_merge([
            'team_name' => 'Nonô FC',
            'reference' => 'Vila Virgínia',
            'responsible_name' => 'Seu Nonô',
            'phone' => '(16) 99133-5152',
            'email' => 'Nono@Example.com',
            'active_until' => today()->addYear()->toDateString(),
        ], $overrides);
    }

    public function test_platform_admin_creates_client_and_invitation_is_sent(): void
    {
        $response = $this->actingAs($this->platformAdmin)->post(route('platform.clubs.store'), $this->newClubData());

        $club = Club::sole();
        $response->assertRedirect(route('platform.clubs.edit', $club));

        $this->assertSame('nono-fc', $club->slug);
        $this->assertSame('Nonô FC', $club->team->name);
        $this->assertSame('nono', $club->team->normalized_name);
        $this->assertSame('Seu Nonô', $club->responsible_name);
        $this->assertNull($club->onboarded_at);

        $admin = $club->users()->sole();
        $this->assertSame('nono@example.com', $admin->email);
        $this->assertSame('5516991335152', $admin->phone);
        $this->assertSame('(16) 99133-5152', $club->responsible_phone);
        $this->assertTrue($admin->hasPendingInvitation());
        $this->assertNotNull($admin->invited_at);
        Notification::assertSentTo($admin, InvitationNotification::class);

        // A tela do cliente já mostra o botão do WhatsApp com o convite pronto para o celular dele
        $this->get(route('platform.clubs.edit', $club))
            ->assertOk()
            ->assertSee('Enviar convite pelo WhatsApp')
            ->assertSee('https://wa.me/5516991335152?text=', false);
    }

    public function test_client_without_email_gets_only_the_whatsapp_invitation(): void
    {
        $this->actingAs($this->platformAdmin)->post(route('platform.clubs.store'), $this->newClubData(['email' => '', 'phone' => '16 99133 5152']));

        $admin = Club::sole()->users()->sole();
        $this->assertSame(['5516991335152', null], [$admin->phone, $admin->email]);
        $this->assertNotNull($admin->invited_at);
        Notification::assertNothingSent();
    }

    public function test_phone_is_required_valid_and_unique(): void
    {
        User::factory()->create(['phone' => '5516991335152']);
        $this->actingAs($this->platformAdmin);

        $this->post(route('platform.clubs.store'), $this->newClubData(['phone' => '']))->assertSessionHasErrors('phone');
        $this->post(route('platform.clubs.store'), $this->newClubData(['phone' => '9913']))->assertSessionHasErrors('phone');
        $this->post(route('platform.clubs.store'), $this->newClubData(['phone' => '+55 (16) 99133-5152']))
            ->assertSessionHasErrors(['phone' => 'Esse celular já é usado por outro usuário.']);
        $this->assertSame(0, Club::count());
    }

    public function test_existing_opponent_in_catalog_becomes_the_client_team(): void
    {
        $opponent = Team::factory()->create(['name' => 'Mega Star', 'reference' => 'Sertãozinho']);

        $this->actingAs($this->platformAdmin)
            ->post(route('platform.clubs.store'), $this->newClubData(['team_name' => 'MEGA-STAR FC', 'reference' => 'sertaozinho']));

        $this->assertSame($opponent->id, Club::sole()->team_id);
        $this->assertSame(1, Team::count());
    }

    public function test_team_that_is_already_a_client_is_refused(): void
    {
        $this->actingAs($this->platformAdmin)->post(route('platform.clubs.store'), $this->newClubData());

        $this->post(route('platform.clubs.store'), $this->newClubData(['email' => 'outro@example.com', 'phone' => '(16) 98888-7777']))
            ->assertSessionHasErrors('team_name');

        $this->assertSame(1, Club::count());
    }

    public function test_same_name_with_other_reference_gets_a_new_slug(): void
    {
        $this->actingAs($this->platformAdmin)->post(route('platform.clubs.store'), $this->newClubData());
        $this->post(route('platform.clubs.store'), $this->newClubData(['reference' => 'Centro', 'email' => 'outro@example.com', 'phone' => '(16) 98888-7777']));

        $this->assertEqualsCanonicalizing(['nono-fc', 'nono-fc-2'], Club::pluck('slug')->all());
    }

    public function test_email_already_used_is_refused(): void
    {
        User::factory()->create(['email' => 'nono@example.com']);

        $this->actingAs($this->platformAdmin)
            ->post(route('platform.clubs.store'), $this->newClubData())
            ->assertSessionHasErrors('email');
    }

    public function test_required_fields_are_validated(): void
    {
        $this->actingAs($this->platformAdmin)
            ->post(route('platform.clubs.store'), [])
            ->assertSessionHasErrors(['team_name', 'responsible_name', 'phone', 'active_until'])
            ->assertSessionDoesntHaveErrors('email');
    }

    public function test_list_filters_by_subscription_status_and_search(): void
    {
        $active = Club::factory()->create(['active_until' => today()->addMonths(6)]);
        $expiring = Club::factory()->create(['active_until' => today()->addDays(10)]);
        $expired = Club::factory()->expired()->create();
        $suspended = Club::factory()->suspended()->create();

        $this->actingAs($this->platformAdmin);

        $this->get(route('platform.clubs.index'))->assertOk()
            ->assertSee([$active->team->name, $expiring->team->name, $expired->team->name, $suspended->team->name]);

        $this->get(route('platform.clubs.index', ['status' => 'expiring']))
            ->assertSee($expiring->team->name)->assertDontSee($active->team->name)->assertSee('Vence em 10 dia(s)');

        $this->get(route('platform.clubs.index', ['status' => 'expired']))
            ->assertSee($expired->team->name)->assertDontSee($suspended->team->name);

        $this->get(route('platform.clubs.index', ['status' => 'suspended']))
            ->assertSee($suspended->team->name)->assertDontSee($expired->team->name);

        $this->get(route('platform.clubs.index', ['q' => $active->slug]))
            ->assertSee($active->team->name)->assertDontSee($expired->team->name);
    }

    public function test_platform_admin_updates_active_until(): void
    {
        $club = Club::factory()->expired()->create();

        $this->actingAs($this->platformAdmin)
            ->put(route('platform.clubs.update', $club), ['active_until' => '2027-12-31'])
            ->assertSessionHas('success');

        $this->assertSame('2027-12-31', $club->fresh()->active_until->toDateString());
        $this->assertTrue($club->fresh()->isActive());
    }

    public function test_platform_admin_suspends_and_reactivates_without_losing_data(): void
    {
        $club = Club::factory()->create();

        $this->actingAs($this->platformAdmin)->put(route('platform.clubs.suspend', $club));
        $this->assertFalse($club->fresh()->isActive());

        $this->put(route('platform.clubs.reactivate', $club));
        $this->assertTrue($club->fresh()->isActive());
        $this->assertNotNull($club->fresh()->team);
    }

    public function test_new_link_is_an_invitation_while_pending_and_a_new_password_link_after(): void
    {
        $club = Club::factory()->create();
        $pending = User::factory()->forClub($club)->invited()->create();
        $accepted = User::factory()->forClub($club)->create(['phone' => '5516988887777']);

        $this->actingAs($this->platformAdmin);

        $this->post(route('platform.clubs.invite', $club), ['user_id' => $pending->id])->assertSessionHas('success');
        Notification::assertSentTo($pending, InvitationNotification::class);

        // Já tem senha: só cria o link de nova senha, para mandar pelo WhatsApp (sem e-mail)
        $this->post(route('platform.clubs.invite', $club), ['user_id' => $accepted->id])
            ->assertSessionHas('success', 'Link de nova senha criado. Envie pelo WhatsApp.');
        Notification::assertNotSentTo($accepted, InvitationNotification::class);
        $this->assertNotNull($accepted->fresh()->invited_at);
        $this->assertNotNull($accepted->fresh()->password);
        $this->get(route('platform.clubs.edit', $club))->assertSee('Enviar link de nova senha pelo WhatsApp');
    }

    public function test_cannot_resend_invitation_to_user_of_another_club(): void
    {
        $club = Club::factory()->create();
        $other = User::factory()->forClub(Club::factory()->create())->invited()->create();

        $this->actingAs($this->platformAdmin)
            ->post(route('platform.clubs.invite', $club), ['user_id' => $other->id])
            ->assertNotFound();
    }

    public function test_platform_admin_adds_another_admin(): void
    {
        $club = Club::factory()->create();

        $this->actingAs($this->platformAdmin)
            ->post(route('platform.clubs.admins.store', $club), ['name' => 'Vice', 'phone' => '(16) 97777-6666', 'email' => 'vice@example.com'])
            ->assertSessionHas('success');

        $vice = User::where('email', 'vice@example.com')->sole();
        $this->assertSame($club->id, $vice->club_id);
        $this->assertSame('5516977776666', $vice->phone);
        $this->assertFalse($vice->is_platform_admin);
        Notification::assertSentTo($vice, InvitationNotification::class);
    }

    public function test_platform_admin_removes_access_and_open_sessions(): void
    {
        $club = Club::factory()->create();
        $stays = User::factory()->forClub($club)->create();
        $leaves = User::factory()->forClub($club)->create(['phone' => '5516988887777']);
        DB::table('sessions')->insert(['id' => 'sessao-teste', 'user_id' => $leaves->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($this->platformAdmin)
            ->delete(route('platform.clubs.admins.destroy', [$club, $leaves]))
            ->assertSessionHas('success', "Acesso de {$leaves->name} removido.");

        $this->assertModelMissing($leaves);
        $this->assertModelExists($stays);
        $this->assertDatabaseMissing('sessions', ['id' => 'sessao-teste']);

        // Sem o usuário, o celular dele não entra mais
        auth()->logout();
        $this->post('/login', ['login' => '16988887777', 'password' => 'password'])->assertSessionHasErrors('login');
    }

    public function test_last_admin_cannot_be_removed_nor_one_from_another_club(): void
    {
        $club = Club::factory()->create();
        $only = User::factory()->forClub($club)->create();
        $other = User::factory()->forClub(Club::factory()->create())->create();

        $this->actingAs($this->platformAdmin);
        $this->get(route('platform.clubs.edit', $club))->assertDontSee('data-remove-admin', false);
        $this->delete(route('platform.clubs.admins.destroy', [$club, $only]))->assertSessionHas('error');
        $this->delete(route('platform.clubs.admins.destroy', [$club, $other]))->assertNotFound();

        $this->assertModelExists($only);
        $this->assertModelExists($other);
    }

    public function test_team_admin_cannot_access_platform(): void
    {
        $user = User::factory()->forClub(Club::factory()->create())->create();

        $this->actingAs($user)->get(route('platform.clubs.index'))->assertForbidden();
        $this->post(route('platform.clubs.store'), $this->newClubData())->assertForbidden();
        $this->assertSame(1, Club::count());
    }
}

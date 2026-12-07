<?php

namespace Tests\Feature\Auth;

use App\Models\Club;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_club_admin_changes_password_with_the_current_one(): void
    {
        $user = User::factory()->forClub(Club::factory()->create())->create(['password' => Hash::make('senha-antiga-123')]);

        $this->actingAs($user)->get(route('admin.password.edit'))->assertOk()->assertSee('Senha atual');

        $this->from(route('admin.password.edit'))->put(route('admin.password.update'), [
            'current_password' => 'senha-antiga-123',
            'password' => 'senha-nova-456',
            'password_confirmation' => 'senha-nova-456',
        ])->assertRedirect(route('admin.password.edit'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('senha-nova-456', $user->fresh()->password));
    }

    public function test_wrong_current_password_or_bad_confirmation_is_refused(): void
    {
        $user = User::factory()->forClub(Club::factory()->create())->create(['password' => Hash::make('senha-antiga-123')]);
        $this->actingAs($user);

        $this->put(route('admin.password.update'), ['current_password' => 'errada', 'password' => 'senha-nova-456', 'password_confirmation' => 'senha-nova-456'])
            ->assertSessionHasErrors(['current_password' => 'A senha atual está incorreta.']);
        $this->put(route('admin.password.update'), ['current_password' => 'senha-antiga-123', 'password' => 'curta', 'password_confirmation' => 'outra'])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('senha-antiga-123', $user->fresh()->password));
    }

    public function test_platform_admin_has_its_own_password_screen(): void
    {
        $admin = User::factory()->platformAdmin()->create(['password' => Hash::make('senha-antiga-123')]);

        $this->actingAs($admin)->get(route('platform.password.edit'))->assertOk()->assertSee(route('platform.password.update'));
        $this->put(route('platform.password.update'), [
            'current_password' => 'senha-antiga-123', 'password' => 'senha-nova-456', 'password_confirmation' => 'senha-nova-456',
        ])->assertSessionHas('success');
    }
}

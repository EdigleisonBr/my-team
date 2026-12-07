<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PlatformAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_platform_admin_from_config(): void
    {
        config()->set('meutime.platform_admin', [
            'name' => 'Dono',
            'email' => 'Dono@Example.com',
            'password' => 'secret-password',
        ]);

        $this->seed(PlatformAdminSeeder::class);
        $this->seed(PlatformAdminSeeder::class); // rodar de novo não duplica

        $user = User::sole();
        $this->assertSame('dono@example.com', $user->email);
        $this->assertTrue($user->is_platform_admin);
        $this->assertTrue(Hash::check('secret-password', $user->password));
    }
}

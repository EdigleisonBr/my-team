<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class PlatformAdminSeeder extends Seeder
{
    // Cria (ou atualiza) o administrador da plataforma a partir das variáveis do .env
    public function run(): void
    {
        ['name' => $name, 'email' => $email, 'password' => $password] = config('meutime.platform_admin');

        if (blank($name) || blank($email) || blank($password)) {
            throw new RuntimeException('Defina PLATFORM_ADMIN_NAME, PLATFORM_ADMIN_EMAIL e PLATFORM_ADMIN_PASSWORD no .env.');
        }

        $user = User::firstOrNew(['email' => mb_strtolower($email)]);
        $user->name = $name;

        // Não sobrescreve a senha de um administrador que já existe
        if (! $user->exists) {
            $user->password = $password;
        }

        $user->is_platform_admin = true;
        $user->save();

        $this->command?->info("Administrador da plataforma: {$user->email}");
    }
}

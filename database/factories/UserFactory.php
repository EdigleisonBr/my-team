<?php

namespace Database\Factories;

use App\Models\Club;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    // Senha usada pela factory (gerada uma única vez por execução)
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    // Administrador de um time cliente
    public function forClub(Club $club): static
    {
        return $this->state(fn () => ['club_id' => $club->id]);
    }

    // Convidado que ainda não definiu a senha
    public function invited(): static
    {
        return $this->state(fn () => ['password' => null, 'invited_at' => now()]);
    }

    // Administrador da plataforma (dono do produto)
    public function platformAdmin(): static
    {
        return $this->state(fn () => ['is_platform_admin' => true]);
    }
}

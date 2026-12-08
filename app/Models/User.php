<?php

namespace App\Models;

use App\Support\PhoneNumber;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    // club_id e is_platform_admin ficam fora do fillable: só a plataforma e o seeder os definem
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
            'invited_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    // Login pelo celular (em qualquer formato) ou pelo e-mail
    public static function findForLogin(?string $login): ?self
    {
        $login = trim((string) $login);

        if ($login === '') {
            return null;
        }

        if (str_contains($login, '@')) {
            return static::where('email', mb_strtolower($login))->first();
        }

        $phone = PhoneNumber::normalize($login);

        return $phone ? static::where('phone', $phone)->first() : null;
    }

    // Time cliente que o usuário administra (no máximo um, PER-02)
    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    // Convite pendente: o usuário ainda não definiu a senha
    public function hasPendingInvitation(): bool
    {
        return $this->password === null;
    }

    // Celular para exibir: (16) 99133-5152
    public function phoneDisplay(): ?string
    {
        return PhoneNumber::display($this->phone);
    }

    // Iniciais para o avatar do menu do usuário (ex.: "Edigleison Silva" → "ES")
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];
        $first = mb_substr($words[0] ?? '', 0, 1);
        $last = count($words) > 1 ? mb_substr(end($words), 0, 1) : mb_substr($words[0] ?? '', 1, 1);

        return mb_strtoupper($first.$last);
    }
}

<?php

namespace App\Models;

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

    // Iniciais para o avatar do menu do usuário (ex.: "Edigleison Silva" → "ES")
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];
        $first = mb_substr($words[0] ?? '', 0, 1);
        $last = count($words) > 1 ? mb_substr(end($words), 0, 1) : mb_substr($words[0] ?? '', 1, 1);

        return mb_strtoupper($first.$last);
    }
}

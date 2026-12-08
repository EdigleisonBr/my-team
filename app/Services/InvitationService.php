<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\InvitationNotification;
use Illuminate\Support\Facades\URL;

// Link de acesso (RN-C02): convite para criar a senha ou link de nova senha, enviado pelo WhatsApp (e por e-mail, se houver)
class InvitationService
{
    // Validade do link (RN-C02)
    public const VALID_DAYS = 7;

    // Cria um link novo; o anterior deixa de valer
    public function issue(User $user): string
    {
        $user->forceFill(['invited_at' => now()])->save();

        return $this->url($user);
    }

    // Link ainda válido e não usado, refeito a partir de invited_at (sempre o mesmo endereço); nulo se usado ou vencido
    public function url(User $user): ?string
    {
        if ($user->invited_at === null) {
            return null;
        }

        $expires = $user->invited_at->copy()->addDays(self::VALID_DAYS);

        if ($expires->isPast()) {
            return null;
        }

        return URL::temporarySignedRoute('invitation.show', $expires, [
            'user' => $user->id,
            'sent' => $user->invited_at->timestamp,
        ]);
    }

    // Cria o link e, quando o usuário tem e-mail, também manda por e-mail
    public function send(User $user): string
    {
        $url = $this->issue($user);

        if (filled($user->email)) {
            $user->notify(new InvitationNotification($url, $user->club?->team?->name ?? 'seu time'));
        }

        return $url;
    }

    // O link só vale para o mais recente e enquanto não for usado
    public function matchesLatest(User $user, mixed $sent): bool
    {
        return $user->invited_at !== null && (string) $user->invited_at->timestamp === (string) $sent;
    }

    // Senha criada: o link deixa de valer
    public function consume(User $user): void
    {
        $user->forceFill(['invited_at' => null])->save();
    }
}

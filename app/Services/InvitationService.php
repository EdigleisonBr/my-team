<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\InvitationNotification;
use Illuminate\Support\Facades\URL;

class InvitationService
{
    // Validade do link do convite (RN-C02)
    public const VALID_DAYS = 7;

    // Envia (ou reenvia) o convite; um reenvio invalida os links anteriores
    public function send(User $user): void
    {
        $user->forceFill(['invited_at' => now()])->save();

        $url = URL::temporarySignedRoute('invitation.show', now()->addDays(self::VALID_DAYS), [
            'user' => $user->id,
            'sent' => $user->invited_at->timestamp,
        ]);

        $user->notify(new InvitationNotification($url, $user->club?->team?->name ?? 'seu time'));
    }

    // O link só vale para o convite mais recente
    public function matchesLatest(User $user, mixed $sent): bool
    {
        return $user->invited_at !== null && (string) $user->invited_at->timestamp === (string) $sent;
    }
}

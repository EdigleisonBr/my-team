<?php

namespace App\Enums;

// Situação da partida (RN-P02)
enum MatchStatus: string
{
    case Scheduled = 'scheduled';
    case Played = 'played';
    case Walkover = 'walkover';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Agendada',
            self::Played => 'Realizada',
            self::Walkover => 'W.O.',
            self::Cancelled => 'Cancelada',
        };
    }

    // Só Realizadas e W.O. entram nas estatísticas (seção 5.8)
    public function countsInStats(): bool
    {
        return $this === self::Played || $this === self::Walkover;
    }
}

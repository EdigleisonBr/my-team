<?php

namespace App\Enums;

// Situação do campeonato (RN-K01)
enum CompetitionStatus: string
{
    case Ongoing = 'ongoing';
    case Finished = 'finished';

    public function label(): string
    {
        return match ($this) {
            self::Ongoing => 'Em andamento',
            self::Finished => 'Encerrado',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Ongoing => 'bg-label-success',
            self::Finished => 'bg-label-secondary',
        };
    }
}

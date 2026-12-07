<?php

namespace App\Enums;

// Tipo de gol marcado (RN-G01)
enum GoalType: string
{
    case Athlete = 'athlete';
    case OwnGoal = 'own_goal';
    case Guest = 'guest';

    public function label(): string
    {
        return match ($this) {
            self::Athlete => 'Atleta',
            self::OwnGoal => 'Gol contra',
            self::Guest => 'Convidado',
        };
    }
}

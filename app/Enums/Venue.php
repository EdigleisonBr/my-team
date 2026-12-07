<?php

namespace App\Enums;

// Mando de campo
enum Venue: string
{
    case Home = 'home';
    case Away = 'away';

    public function label(): string
    {
        return match ($this) {
            self::Home => 'Casa',
            self::Away => 'Fora',
        };
    }
}

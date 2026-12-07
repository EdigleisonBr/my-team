<?php

namespace App\Support;

use App\Models\FootballMatch;

// Resumo de um campeonato (seção 5.8): só partidas Realizadas e W.O.
final class CompetitionStats
{
    public function __construct(
        public readonly int $played,
        public readonly int $wins,
        public readonly int $draws,
        public readonly int $losses,
        public readonly int $goalsFor,
        public readonly int $goalsAgainst,
        public readonly ?FootballMatch $lastMatch,
        public readonly ?FootballMatch $nextMatch,
    ) {}

    public function balance(): int
    {
        return $this->goalsFor - $this->goalsAgainst;
    }

    // Calcula o aproveitamento do time no campeonato (vitória = 3 pontos, empate = 1)
    public function successRate(): ?float
    {
        if ($this->played === 0) {
            return null; // sem jogos não há aproveitamento
        }

        return round((($this->wins * 3) + $this->draws) / ($this->played * 3) * 100, 1);
    }

    // "66,7%" ou "—" quando ainda não há jogos
    public function successRateText(): string
    {
        $rate = $this->successRate();

        return $rate === null ? '—' : number_format($rate, 1, ',', '').'%';
    }
}

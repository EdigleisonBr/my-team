<?php

namespace App\Support;

use App\Enums\MatchStatus;
use App\Enums\Venue;
use App\Models\Team;
use Illuminate\Support\Carbon;

// Partida da página pública, montada a partir do cache (só dados públicos: nada de celular, Instagram ou nome completo)
final class PublicMatch
{
    public readonly Carbon $date;

    public readonly ?string $kickoff;

    public readonly Venue $venue;

    public readonly MatchStatus $status;

    public readonly ?int $goalsFor;

    public readonly ?int $goalsAgainst;

    // Objeto com name, reference, shield_path e cores, aceito pelo componente <x-shield>
    public readonly object $opponent;

    /** @var list<array{0: string, 1: int}> Autores dos gols: [rótulo, quantidade] */
    public readonly array $scorers;

    /** @var list<array{0: int, 1: string, 2: int}> Gols por atleta: [id, apelido, quantidade] */
    public readonly array $athleteGoals;

    public function __construct(array $data)
    {
        $this->date = Carbon::parse($data['played_on']);
        $this->kickoff = $data['kickoff_at'];
        $this->venue = Venue::from($data['venue']);
        $this->status = MatchStatus::from($data['status']);
        $this->goalsFor = $data['goals_for'];
        $this->goalsAgainst = $data['goals_against'];
        $this->opponent = (object) $data['opponent'];
        $this->scorers = $data['scorers'];
        $this->athleteGoals = $data['athlete_goals'] ?? [];
    }

    public function countsInStats(): bool
    {
        return $this->status->countsInStats();
    }

    // RN-P07: win, draw ou loss (só Realizada e W.O.)
    public function result(): ?string
    {
        if (! $this->countsInStats()) {
            return null;
        }

        return match ($this->goalsFor <=> $this->goalsAgainst) {
            1 => 'win',
            0 => 'draw',
            -1 => 'loss',
        };
    }

    public function resultLabel(): ?string
    {
        return match ($this->result()) {
            'win' => 'Vitória',
            'draw' => 'Empate',
            'loss' => 'Derrota',
            default => null,
        };
    }

    // Classe da faixa lateral: resultado, agendado ou cancelado
    public function stripClass(): string
    {
        return $this->result() ?? $this->status->value;
    }

    /**
     * Mandante primeiro: [['team' => objeto do escudo, 'goals' => ?int, 'loser' => bool], ...].
     *
     * @return list<array{team: object, goals: ?int, loser: bool}>
     */
    public function sides(Team $own): array
    {
        $ownSide = ['team' => $own, 'goals' => $this->goalsFor, 'loser' => $this->result() === 'loss'];
        $opponentSide = ['team' => $this->opponent, 'goals' => $this->goalsAgainst, 'loser' => $this->result() === 'win'];

        return $this->venue === Venue::Home ? [$ownSide, $opponentSide] : [$opponentSide, $ownSide];
    }

    // "Bebel (2) · Wiliam · Gol contra"
    public function scorersText(): string
    {
        return collect($this->scorers)
            ->map(fn (array $scorer) => $scorer[0].($scorer[1] > 1 ? " ({$scorer[1]})" : ''))
            ->join(' · ');
    }
}

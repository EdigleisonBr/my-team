<?php

namespace App\Models;

use App\Enums\GoalType;
use App\Enums\MatchStatus;
use App\Enums\Venue;
use App\Models\Concerns\BelongsToClub;
use App\Services\ClubStatsService;
use Database\Factories\FootballMatchFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Partida do time cliente ("Match" é palavra reservada no PHP 8)
class FootballMatch extends Model
{
    /** @use HasFactory<FootballMatchFactory> */
    use BelongsToClub, HasFactory;

    protected $table = 'matches';

    // Salvar ou excluir partida (e salvar gols, que toca a partida) limpa o cache das estatísticas
    protected static function booted(): void
    {
        $forget = function (self $match) {
            ClubStatsService::forget($match->club_id, $match->competition_id);

            // Partida que trocou de campeonato também muda o campeonato anterior
            if ($match->wasChanged('competition_id') && $match->getOriginal('competition_id')) {
                ClubStatsService::forget($match->club_id, $match->getOriginal('competition_id'));
            }
        };

        static::saved($forget);
        static::deleted($forget);
    }

    protected $fillable = [
        'competition_id',
        'opponent_team_id',
        'played_on',
        'kickoff_at',
        'venue',
        'status',
        'goals_for',
        'goals_against',
    ];

    protected function casts(): array
    {
        return [
            'played_on' => 'date',
            'venue' => Venue::class,
            'status' => MatchStatus::class,
            'goals_for' => 'integer',
            'goals_against' => 'integer',
        ];
    }

    // RN-K05: campeonato da partida lançada ou alterada por último
    public static function lastUsedCompetitionId(): ?int
    {
        return static::query()->latest('updated_at')->latest('id')->value('competition_id');
    }

    public function countsInStats(): bool
    {
        return $this->status->countsInStats();
    }

    // RN-P07: vitória, empate ou derrota (só para Realizada e W.O.)
    public function result(): ?string
    {
        if (! $this->countsInStats()) {
            return null;
        }

        return match ($this->goals_for <=> $this->goals_against) {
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

    // Cor da faixa lateral: resultado ou situação
    public function stripClass(): string
    {
        return $this->result() ?? $this->status->value;
    }

    // Confronto com o mandante primeiro
    public function title(Team $own): string
    {
        return $this->venue === Venue::Home
            ? "{$own->name} × {$this->opponent->name}"
            : "{$this->opponent->name} × {$own->name}";
    }

    // Placar com o mandante primeiro
    public function scoreText(): ?string
    {
        if (! $this->countsInStats()) {
            return null;
        }

        return $this->venue === Venue::Home
            ? "{$this->goals_for} × {$this->goals_against}"
            : "{$this->goals_against} × {$this->goals_for}";
    }

    // Placar com o time primeiro (listas do admin)
    public function ownScoreText(): ?string
    {
        return $this->countsInStats() ? "{$this->goals_for} × {$this->goals_against}" : null;
    }

    // Gols já lançados na tela de gols (marcados e sofridos)
    public function assignedGoals(): array
    {
        return [
            'for' => (int) ($this->goals_sum_quantity ?? $this->goals()->sum('quantity')),
            'against' => (int) ($this->conceded_goals_sum_quantity ?? $this->concededGoals()->sum('quantity')),
        ];
    }

    // RN-G04: gols do placar ainda sem dono (só em partida Realizada)
    public function pendingGoals(): int
    {
        if ($this->status !== MatchStatus::Played) {
            return 0;
        }

        $assigned = $this->assignedGoals();

        return max(0, $this->goals_for - $assigned['for']) + max(0, $this->goals_against - $assigned['against']);
    }

    // Autores dos gols para as listas do admin: "Bebel (2) · Tizil · Gol contra"
    // (atletas por quantidade e apelido; convidado e gol contra no fim). Use com goals.athlete carregado.
    public function scorersSummary(): string
    {
        $order = [GoalType::Athlete->value => 0, GoalType::Guest->value => 1, GoalType::OwnGoal->value => 2];

        return $this->goals
            ->groupBy(fn (MatchGoal $goal) => $goal->type === GoalType::Athlete ? 'a'.$goal->athlete_id : $goal->type->value)
            ->map(fn ($group) => [
                'type' => $group->first()->type->value,
                'label' => $group->first()->type === GoalType::Athlete ? (string) $group->first()->athlete?->nickname : $group->first()->type->label(),
                'quantity' => (int) $group->sum('quantity'),
            ])
            ->sort(fn (array $a, array $b) => [$order[$a['type']], -$a['quantity'], mb_strtolower($a['label'])]
                <=> [$order[$b['type']], -$b['quantity'], mb_strtolower($b['label'])])
            ->map(fn (array $scorer) => $scorer['label'].($scorer['quantity'] > 1 ? " ({$scorer['quantity']})" : ''))
            ->join(' · ');
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function opponent(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'opponent_team_id');
    }

    public function goals(): HasMany
    {
        return $this->hasMany(MatchGoal::class, 'match_id');
    }

    public function concededGoals(): HasMany
    {
        return $this->hasMany(MatchConcededGoal::class, 'match_id');
    }
}

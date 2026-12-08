<?php

namespace App\Services;

use App\Enums\GoalType;
use App\Enums\MatchStatus;
use App\Models\Competition;
use App\Models\FootballMatch;
use App\Models\MatchGoal;
use App\Support\CompetitionStats;
use App\Support\PublicMatch;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

// Dados da página pública de um campeonato (seção 6.2.1). A lista de jogos e a artilharia ficam em cache
// por time e campeonato, só com dados públicos, para a página caber em até 5 consultas (seção 8.7)
class PublicPageService
{
    public function __construct(private ScorerRankingService $scorers) {}

    /**
     * @return array{matches: Collection<int, PublicMatch>, stats: CompetitionStats, lastMatch: ?PublicMatch,
     *               nextMatch: ?PublicMatch, ranking: Collection<int, object>}
     */
    public function forCompetition(Competition $competition): array
    {
        $data = Cache::remember(
            self::cacheKey($competition->club_id, $competition->id),
            now()->endOfDay(),
            fn () => $this->build($competition),
        );

        $matches = collect($data['matches'])->map(fn (array $match) => new PublicMatch($match));
        $counted = $matches->filter(fn (PublicMatch $match) => $match->countsInStats());

        return [
            'matches' => $matches,
            'stats' => new CompetitionStats(
                played: $counted->count(),
                wins: $counted->filter(fn (PublicMatch $match) => $match->result() === 'win')->count(),
                draws: $counted->filter(fn (PublicMatch $match) => $match->result() === 'draw')->count(),
                losses: $counted->filter(fn (PublicMatch $match) => $match->result() === 'loss')->count(),
                goalsFor: (int) $counted->sum('goalsFor'),
                goalsAgainst: (int) $counted->sum('goalsAgainst'),
                lastMatch: null,
                nextMatch: null,
            ),
            // RN-E03: a lista vem da mais recente para a mais antiga
            'lastMatch' => $counted->first(),
            'nextMatch' => $matches
                ->filter(fn (PublicMatch $match) => $match->status === MatchStatus::Scheduled && $match->date->gte(today()))
                ->last(),
            'ranking' => collect($data['ranking'])->map(fn (array $row) => (object) $row),
        ];
    }

    public static function cacheKey(int $clubId, int $competitionId): string
    {
        return "public.v2.{$clubId}.{$competitionId}";
    }

    private function build(Competition $competition): array
    {
        $matches = FootballMatch::withoutGlobalScopes()
            ->where('club_id', $competition->club_id)
            ->where('competition_id', $competition->id)
            ->with([
                'opponent:id,name,reference,shield_path,primary_color,secondary_color,tertiary_color',
                // Só o apelido do atleta: nenhum dado pessoal entra no cache da página pública (RN-A05)
                'goals' => fn ($query) => $query
                    ->leftJoin('athletes', 'athletes.id', '=', 'match_goals.athlete_id')
                    ->select('match_goals.match_id', 'match_goals.type', 'match_goals.quantity', 'match_goals.athlete_id', 'athletes.nickname'),
            ])
            ->orderByDesc('played_on')
            ->orderByDesc('kickoff_at')
            ->orderByDesc('id')
            ->get();

        return [
            'matches' => $matches->map(fn (FootballMatch $match) => [
                'played_on' => $match->played_on->toDateString(),
                'kickoff_at' => $match->kickoff_at ? substr($match->kickoff_at, 0, 5) : null,
                'venue' => $match->venue->value,
                'status' => $match->status->value,
                'goals_for' => $match->goals_for,
                'goals_against' => $match->goals_against,
                'opponent' => $match->opponent->only(['name', 'reference', 'shield_path', 'primary_color', 'secondary_color', 'tertiary_color']),
                'scorers' => $match->countsInStats() ? $this->scorersOf($match->goals) : [],
                // Replay da artilharia: [id do atleta, apelido, gols]. O id separa atletas de mesmo apelido
                'athlete_goals' => $match->countsInStats() ? $this->athleteGoalsOf($match->goals) : [],
            ])->all(),
            'ranking' => $this->scorers->forCompetition($competition)
                ->map(fn (object $row) => ['nickname' => $row->nickname, 'goals' => $row->goals, 'position' => $row->position])
                ->all(),
        ];
    }

    /** @return list<array{0: int, 1: string, 2: int}> */
    private function athleteGoalsOf(Collection $goals): array
    {
        return $goals
            ->filter(fn (MatchGoal $goal) => $goal->type === GoalType::Athlete && $goal->athlete_id)
            ->groupBy('athlete_id')
            ->map(fn (Collection $group) => [(int) $group->first()->athlete_id, $group->first()->nickname, (int) $group->sum('quantity')])
            ->values()
            ->all();
    }

    // Atletas por quantidade e apelido; convidado e gol contra no fim
    private function scorersOf(Collection $goals): array
    {
        $order = [GoalType::Athlete->value => 0, GoalType::Guest->value => 1, GoalType::OwnGoal->value => 2];

        return $goals
            ->groupBy(fn (MatchGoal $goal) => $goal->type === GoalType::Athlete ? 'a:'.$goal->nickname : $goal->type->value)
            ->map(fn (Collection $group) => [
                'type' => $group->first()->type->value,
                'label' => $group->first()->type === GoalType::Athlete ? $group->first()->nickname : $group->first()->type->label(),
                'quantity' => (int) $group->sum('quantity'),
            ])
            ->sort(fn (array $a, array $b) => [$order[$a['type']], -$a['quantity'], mb_strtolower($a['label'])]
                <=> [$order[$b['type']], -$b['quantity'], mb_strtolower($b['label'])])
            ->map(fn (array $scorer) => [$scorer['label'], $scorer['quantity']])
            ->values()
            ->all();
    }
}

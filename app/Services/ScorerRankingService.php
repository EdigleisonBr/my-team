<?php

namespace App\Services;

use App\Enums\GoalType;
use App\Enums\MatchStatus;
use App\Models\Competition;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

// Artilharia do campeonato (RN-E01 e RN-E02)
class ScorerRankingService
{
    /**
     * Ranking com empate dividindo a posição (1º, 2º, 2º, 4º); inclui inativos.
     *
     * @return Collection<int, object{athlete_id: int, nickname: string, goals: int, position: int}>
     */
    public function forCompetition(Competition $competition): Collection
    {
        return Cache::remember(
            self::cacheKey($competition->club_id, $competition->id),
            now()->endOfDay(),
            fn () => $this->calculate($competition),
        );
    }

    // RN-E02: o(s) primeiro(s) colocado(s), para o card de artilheiro
    public function leaders(Collection $ranking): Collection
    {
        return $ranking->where('position', 1)->values();
    }

    // "Bebel e Wiliam", "Bebel, Tizil e Wiliam"
    public function leaderNames(Collection $ranking): ?string
    {
        $names = $this->leaders($ranking)->pluck('nickname');

        return $names->isEmpty() ? null : $names->join(', ', ' e ');
    }

    public static function cacheKey(int $clubId, int $competitionId): string
    {
        return "scorers.{$clubId}.{$competitionId}";
    }

    private function calculate(Competition $competition): Collection
    {
        // Só gols do tipo Atleta (RN-G06) de partidas Realizadas e W.O. do campeonato
        $rows = DB::table('match_goals')
            ->join('matches', 'matches.id', '=', 'match_goals.match_id')
            ->join('athletes', 'athletes.id', '=', 'match_goals.athlete_id')
            ->where('matches.club_id', $competition->club_id)
            ->where('matches.competition_id', $competition->id)
            ->whereIn('matches.status', [MatchStatus::Played->value, MatchStatus::Walkover->value])
            ->where('match_goals.type', GoalType::Athlete->value)
            ->groupBy('athletes.id', 'athletes.nickname')
            ->selectRaw('athletes.id AS athlete_id, athletes.nickname, SUM(match_goals.quantity) AS goals')
            ->get()
            ->map(fn ($row) => (object) [
                'athlete_id' => (int) $row->athlete_id,
                'nickname' => $row->nickname,
                'goals' => (int) $row->goals,
            ])
            // Mais gols primeiro; no empate, ordem alfabética pelo apelido
            ->sort(fn ($a, $b) => [$b->goals, mb_strtolower($a->nickname)] <=> [$a->goals, mb_strtolower($b->nickname)])
            ->values();

        $position = 0;
        $previous = null;

        return $rows->map(function ($row, $index) use (&$position, &$previous) {
            if ($row->goals !== $previous) {
                $position = $index + 1;
                $previous = $row->goals;
            }
            $row->position = $position;

            return $row;
        });
    }
}

<?php

namespace App\Services;

use App\Enums\GoalType;
use App\Enums\MatchStatus;
use App\Models\Athlete;
use App\Models\FootballMatch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Gols da partida (RN-G01 a RN-G07): o salvamento substitui tudo em uma transação, sem somas incrementais
class MatchGoalService
{
    // Atletas que podem receber gols nesta partida: os ativos e quem já tem lançamento nela (mesmo inativo)
    public function eligibleAthletes(FootballMatch $match): Collection
    {
        $withRecords = $match->goals()->whereNotNull('athlete_id')->pluck('athlete_id')
            ->merge($match->concededGoals()->pluck('athlete_id'))
            ->unique();

        return Athlete::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $withRecords))
            ->orderBy('nickname')
            ->get();
    }

    /**
     * Gols de cada atleta no campeonato da partida, sem contar a própria partida
     * (assim a ordem da tela não muda ao salvar e reabrir o mesmo jogo).
     *
     * @return SupportCollection<int, int> atleta => gols
     */
    public function competitionGoals(FootballMatch $match): SupportCollection
    {
        return DB::table('match_goals')
            ->join('matches', 'matches.id', '=', 'match_goals.match_id')
            ->where('matches.club_id', $match->club_id)
            ->where('matches.competition_id', $match->competition_id)
            ->where('matches.id', '!=', $match->id)
            ->whereIn('matches.status', [MatchStatus::Played->value, MatchStatus::Walkover->value])
            ->where('match_goals.type', GoalType::Athlete->value)
            ->groupBy('match_goals.athlete_id')
            ->selectRaw('match_goals.athlete_id AS athlete_id, SUM(match_goals.quantity) AS goals')
            ->pluck('goals', 'athlete_id')
            ->map(fn ($goals) => (int) $goals);
    }

    /**
     * @param  array<int, int>  $scored  gols por atleta (id => quantidade)
     * @param  array<int, int>  $conceded  gols sofridos por atleta (id => quantidade)
     */
    public function save(FootballMatch $match, array $scored, int $ownGoals, int $guestGoals, array $conceded): void
    {
        $scored = $this->positive($scored);
        $conceded = $this->positive($conceded);

        // Só atletas do time (o escopo do tenant já restringe) e aptos para esta partida
        $allowed = $this->eligibleAthletes($match)->modelKeys();
        $unknown = array_diff(array_keys($scored + $conceded), $allowed);
        if ($unknown !== []) {
            throw ValidationException::withMessages(['goals' => 'Há atletas que não podem receber gols nesta partida. Recarregue a página e tente de novo.']);
        }

        // RN-G03: a soma lançada nunca passa do placar
        $totalFor = array_sum($scored) + $ownGoals + $guestGoals;
        $totalAgainst = array_sum($conceded);
        if ($totalFor > $match->goals_for) {
            throw ValidationException::withMessages(['goals' => "Foram lançados {$totalFor} gols marcados, mas o placar tem {$match->goals_for}."]);
        }
        if ($totalAgainst > $match->goals_against) {
            throw ValidationException::withMessages(['goals' => "Foram lançados {$totalAgainst} gols sofridos, mas o placar tem {$match->goals_against}."]);
        }

        DB::transaction(function () use ($match, $scored, $ownGoals, $guestGoals, $conceded) {
            $match->goals()->delete();
            $match->concededGoals()->delete();

            foreach ($scored as $athleteId => $quantity) {
                $match->goals()->create(['type' => GoalType::Athlete, 'athlete_id' => $athleteId, 'quantity' => $quantity]);
            }
            if ($ownGoals > 0) {
                $match->goals()->create(['type' => GoalType::OwnGoal, 'athlete_id' => null, 'quantity' => $ownGoals]);
            }
            if ($guestGoals > 0) {
                $match->goals()->create(['type' => GoalType::Guest, 'athlete_id' => null, 'quantity' => $guestGoals]);
            }
            foreach ($conceded as $athleteId => $quantity) {
                $match->concededGoals()->create(['athlete_id' => $athleteId, 'quantity' => $quantity]);
            }

            $match->touch(); // RN-K05: conta como partida usada por último
        });
    }

    // Descarta quantidades zeradas e normaliza chaves e valores para inteiros
    private function positive(array $values): array
    {
        $result = [];
        foreach ($values as $athleteId => $quantity) {
            if ((int) $quantity > 0) {
                $result[(int) $athleteId] = (int) $quantity;
            }
        }

        return $result;
    }
}

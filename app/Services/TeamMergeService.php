<?php

namespace App\Services;

use App\Models\FootballMatch;
use App\Models\Team;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

// Mesclar times duplicados do catálogo (RN-T07): as partidas do que sai passam para o que fica, em uma transação
class TeamMergeService
{
    public function __construct(private ShieldUploader $shields) {}

    // Motivo que impede a mesclagem, ou null quando pode mesclar
    public function problem(Team $leaving, Team $staying): ?string
    {
        if ($leaving->is($staying)) {
            return 'Escolha um time diferente para ficar no lugar.';
        }

        if ($leaving->club()->exists()) {
            return "{$leaving->name} é um time cliente e não pode sair na mesclagem. Escolha-o como o time que fica.";
        }

        // O cliente que fica não pode passar a jogar contra si mesmo
        $stayingClub = $staying->club()->first();
        if ($stayingClub && FootballMatch::withoutGlobalScopes()->where('club_id', $stayingClub->id)->where('opponent_team_id', $leaving->id)->exists()) {
            return "{$staying->name} tem partidas contra {$leaving->name}. Depois de mesclar, ele jogaria contra si mesmo.";
        }

        return null;
    }

    /**
     * Quantas partidas e de quantos clientes serão movidas, para a tela de confirmação.
     *
     * @return array{matches: int, clubs: int}
     */
    public function summary(Team $leaving): array
    {
        $matches = FootballMatch::withoutGlobalScopes()->where('opponent_team_id', $leaving->id);

        return [
            'matches' => (clone $matches)->count(),
            'clubs' => (clone $matches)->distinct()->count('club_id'),
        ];
    }

    // Devolve quantas partidas foram movidas
    public function merge(Team $leaving, Team $staying): int
    {
        $affected = FootballMatch::withoutGlobalScopes()
            ->where('opponent_team_id', $leaving->id)
            ->distinct()
            ->get(['club_id', 'competition_id']);

        $keptShield = false;

        $moved = DB::transaction(function () use ($leaving, $staying, &$keptShield) {
            $moved = FootballMatch::withoutGlobalScopes()
                ->where('opponent_team_id', $leaving->id)
                ->update(['opponent_team_id' => $staying->id, 'updated_at' => now()]);

            // O que fica sem escudo herda o escudo do que sai
            if ($staying->shield_path === null && $leaving->shield_path !== null) {
                $staying->shield_path = $leaving->shield_path;
                $staying->save();
                $keptShield = true;
            }

            $leaving->delete();

            return $moved;
        });

        if (! $keptShield) {
            $this->shields->delete($leaving->shield_path);
        }

        // A atualização em massa não dispara os eventos do model: limpa o cache dos campeonatos afetados
        $affected->each(fn (FootballMatch $match) => ClubStatsService::forget($match->club_id, $match->competition_id));

        return $moved;
    }

    // Times que podem ficar no lugar: parecidos primeiro, ou o resultado da busca
    public function candidates(Team $leaving, string $query, TeamCatalogService $catalog): Collection
    {
        $builder = Team::query()->whereKeyNot($leaving->id)->with('club')->withCount('matchesAsOpponent');

        return $query !== ''
            ? $catalog->applySearch($builder, $query)->orderBy('name')->orderBy('reference')->limit(20)->get()
            : $builder->whereIn('id', $catalog->similar($leaving->name, null, 12)->modelKeys())->orderBy('name')->orderBy('reference')->get();
    }
}

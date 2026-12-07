<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Models\Competition;
use App\Models\FootballMatch;
use App\Support\CompetitionStats;
use Illuminate\Support\Facades\Cache;

// Estatísticas por campeonato (seção 5.8 e 8.5): agregação SQL em uma consulta, com cache por time e campeonato
class ClubStatsService
{
    public function forCompetition(Competition $competition): CompetitionStats
    {
        // Guarda só números e IDs; vale até o fim do dia porque o "próximo jogo" depende da data de hoje
        $data = Cache::remember(
            self::cacheKey($competition->club_id, $competition->id),
            now()->endOfDay(),
            fn () => $this->calculate($competition),
        );

        $matches = FootballMatch::withoutGlobalScopes()
            ->whereIn('id', array_filter([$data['last_match_id'], $data['next_match_id']]))
            ->with('opponent')
            ->get()
            ->keyBy('id');

        return new CompetitionStats(
            played: $data['played'],
            wins: $data['wins'],
            draws: $data['draws'],
            losses: $data['losses'],
            goalsFor: $data['goals_for'],
            goalsAgainst: $data['goals_against'],
            lastMatch: $matches->get($data['last_match_id']),
            nextMatch: $matches->get($data['next_match_id']),
        );
    }

    // Chamado ao salvar ou excluir partida, ao salvar gols, ao trocar apelido de atleta e ao editar adversário
    public static function forget(int $clubId, int $competitionId): void
    {
        Cache::forget(self::cacheKey($clubId, $competitionId));
        Cache::forget(ScorerRankingService::cacheKey($clubId, $competitionId));
        Cache::forget(PublicPageService::cacheKey($clubId, $competitionId));
    }

    public static function cacheKey(int $clubId, int $competitionId): string
    {
        return "stats.{$clubId}.{$competitionId}";
    }

    private function calculate(Competition $competition): array
    {
        $counted = [MatchStatus::Played->value, MatchStatus::Walkover->value];

        $totals = FootballMatch::withoutGlobalScopes()
            ->where('club_id', $competition->club_id)
            ->where('competition_id', $competition->id)
            ->whereIn('status', $counted)
            ->selectRaw('COUNT(*) AS played')
            ->selectRaw('SUM(CASE WHEN goals_for > goals_against THEN 1 ELSE 0 END) AS wins')
            ->selectRaw('SUM(CASE WHEN goals_for = goals_against THEN 1 ELSE 0 END) AS draws')
            ->selectRaw('SUM(CASE WHEN goals_for < goals_against THEN 1 ELSE 0 END) AS losses')
            ->selectRaw('COALESCE(SUM(goals_for), 0) AS goals_for')
            ->selectRaw('COALESCE(SUM(goals_against), 0) AS goals_against')
            ->toBase()
            ->first();

        $base = fn () => FootballMatch::withoutGlobalScopes()
            ->where('club_id', $competition->club_id)
            ->where('competition_id', $competition->id);

        // RN-E03: último Realizado/W.O. e próximo Agendado a partir de hoje
        $lastMatchId = $base()->whereIn('status', $counted)
            ->orderByDesc('played_on')->orderByDesc('kickoff_at')->orderByDesc('id')->value('id');
        $nextMatchId = $base()->where('status', MatchStatus::Scheduled)->whereDate('played_on', '>=', today())
            ->orderBy('played_on')->orderBy('kickoff_at')->orderBy('id')->value('id');

        return [
            'played' => (int) $totals->played,
            'wins' => (int) $totals->wins,
            'draws' => (int) $totals->draws,
            'losses' => (int) $totals->losses,
            'goals_for' => (int) $totals->goals_for,
            'goals_against' => (int) $totals->goals_against,
            'last_match_id' => $lastMatchId,
            'next_match_id' => $nextMatchId,
        ];
    }
}

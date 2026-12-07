<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CompetitionStatus;
use App\Enums\MatchStatus;
use App\Http\Controllers\Controller;
use App\Models\Athlete;
use App\Models\Competition;
use App\Models\FootballMatch;
use App\Services\ClubStatsService;
use App\Services\ScorerRankingService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

// Painel do administrador do time (seção 6.3.3): tudo por campeonato, menos as pendências e os aniversariantes
class DashboardController extends Controller
{
    public function __construct(private ClubStatsService $stats, private ScorerRankingService $scorers) {}

    public function __invoke(Request $request): View
    {
        $competitions = Competition::query()
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [CompetitionStatus::Ongoing->value])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        $competition = $competitions->firstWhere('id', $request->integer('competition'))
            ?? $competitions->firstWhere('id', FootballMatch::lastUsedCompetitionId())
            ?? $competitions->first();

        return view('admin.dashboard', [
            'competitions' => $competitions,
            'competition' => $competition,
            'stats' => $competition ? $this->stats->forCompetition($competition) : null,
            'lastMatches' => $competition ? $this->lastMatches($competition) : collect(),
            'ranking' => $competition ? $this->scorers->forCompetition($competition)->take(6) : collect(),
            'pending' => $this->pending(),
            'birthdays' => Athlete::birthdaysInMonth(today()),
        ]);
    }

    // Últimas 5 partidas Realizadas e W.O. do campeonato
    private function lastMatches(Competition $competition): Collection
    {
        return FootballMatch::query()
            ->where('competition_id', $competition->id)
            ->whereIn('status', [MatchStatus::Played, MatchStatus::Walkover])
            ->with(['opponent', 'goals.athlete:id,nickname'])
            ->orderByDesc('played_on')
            ->orderByDesc('kickoff_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();
    }

    // Pendências de todos os campeonatos: gols sem dono e jogos agendados que já passaram ("lançar resultado")
    private function pending(): Collection
    {
        $withoutScorers = FootballMatch::query()
            ->where('status', MatchStatus::Played)
            ->with(['opponent', 'competition'])
            ->withSum('goals', 'quantity')
            ->withSum('concededGoals', 'quantity')
            ->orderByDesc('played_on')
            ->get()
            ->filter(fn (FootballMatch $match) => $match->pendingGoals() > 0);

        $withoutResult = FootballMatch::query()
            ->where('status', MatchStatus::Scheduled)
            ->whereDate('played_on', '<', today())
            ->with(['opponent', 'competition'])
            ->orderByDesc('played_on')
            ->get();

        return $withoutResult->concat($withoutScorers)->values();
    }
}

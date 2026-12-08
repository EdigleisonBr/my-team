<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CompetitionStatus;
use App\Enums\MatchStatus;
use App\Enums\Venue;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MatchRequest;
use App\Models\Competition;
use App\Models\FootballMatch;
use App\Models\Team;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

// Partidas (seções 6.3.4 e 6.3.5)
class MatchController extends Controller
{
    // Abas da lista: Realizadas inclui W.O.
    private const TABS = [
        'all' => [],
        'played' => [MatchStatus::Played, MatchStatus::Walkover],
        'scheduled' => [MatchStatus::Scheduled],
        'cancelled' => [MatchStatus::Cancelled],
    ];

    public function index(Request $request): View
    {
        $competitions = $this->competitions();
        $competition = $competitions->firstWhere('id', $request->integer('competition'))
            ?? $competitions->firstWhere('id', FootballMatch::lastUsedCompetitionId())
            ?? $competitions->first();
        $tab = array_key_exists($request->query('status'), self::TABS) ? $request->query('status') : 'all';

        $matches = $competition === null ? new Collection : FootballMatch::query()
            ->where('competition_id', $competition->id)
            ->when(self::TABS[$tab], fn ($query, $statuses) => $query->whereIn('status', $statuses))
            ->with(['opponent', 'goals.athlete:id,nickname'])
            ->withSum('goals', 'quantity')
            ->withSum('concededGoals', 'quantity')
            ->orderByDesc('played_on')
            ->orderByDesc('kickoff_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.matches.index', [
            'competitions' => $competitions,
            'competition' => $competition,
            'matches' => $matches,
            'tab' => $tab,
            'tabCounts' => $this->tabCounts($competition),
            'goalsRoute' => Route::has('admin.matches.goals.edit') ? 'admin.matches.goals.edit' : null,
        ]);
    }

    // Quantidade de partidas de cada aba, em uma consulta
    private function tabCounts(?Competition $competition): array
    {
        $byStatus = $competition === null ? collect() : FootballMatch::query()
            ->where('competition_id', $competition->id)
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(self::TABS)
            ->map(fn (array $statuses, string $tab) => $tab === 'all'
                ? (int) $byStatus->sum()
                : collect($statuses)->sum(fn (MatchStatus $status) => (int) ($byStatus[$status->value] ?? 0)))
            ->all();
    }

    public function create(Request $request): View
    {
        // RN-K05: vem com o último campeonato usado, desde que esteja em andamento
        $open = $this->competitions()->filter->isOngoing();
        $competitionId = collect([$request->integer('competition'), FootballMatch::lastUsedCompetitionId()])
            ->first(fn ($id) => $id && $open->contains('id', $id)) ?? $open->first()?->id;

        $match = new FootballMatch([
            'competition_id' => $competitionId,
            'played_on' => today(),
            'venue' => Venue::Home,
            'status' => MatchStatus::Scheduled,
        ]);

        return $this->form($match);
    }

    public function store(MatchRequest $request): RedirectResponse
    {
        $match = FootballMatch::create($request->matchData());

        return $this->afterSave($match, 'Partida cadastrada.');
    }

    public function edit(FootballMatch $match): View
    {
        return $this->form($match);
    }

    public function update(MatchRequest $request, FootballMatch $match): RedirectResponse
    {
        DB::transaction(function () use ($request, $match) {
            $match->update($request->matchData());

            // RN-P05: fora de Realizada/W.O. a partida fica sem gols lançados (já confirmado no formulário)
            if (! $match->countsInStats()) {
                $match->goals()->delete();
                $match->concededGoals()->delete();
            }
        });

        return $this->afterSave($match, 'Partida atualizada.');
    }

    // RN-P06: exclui a partida e os gols dela (cascata no banco), sempre por DELETE com confirmação
    public function destroy(FootballMatch $match): RedirectResponse
    {
        DB::transaction(function () use ($match) {
            $match->goals()->delete();
            $match->concededGoals()->delete();
            $match->delete();
        });

        return redirect()
            ->route('admin.matches.index', ['competition' => $match->competition_id])
            ->with('success', 'Partida excluída.');
    }

    private function form(FootballMatch $match): View
    {
        $opponentId = old('opponent_team_id', $match->opponent_team_id);

        return view('admin.matches.form', [
            'match' => $match,
            // Campeonato encerrado não recebe partidas; a partida que já está nele mantém o seu
            'competitions' => $this->competitions()->filter(fn ($competition) => $competition->isOngoing() || $competition->id === $match->competition_id)->values(),
            'hasCompetitions' => Competition::query()->exists(),
            'opponent' => $opponentId ? Team::find($opponentId) : null,
            'assigned' => $match->exists ? array_sum($match->assignedGoals()) : 0,
        ]);
    }

    // Partida Realizada vai direto para a tela de gols (seção 6.3.5), quando ela existir
    private function afterSave(FootballMatch $match, string $message): RedirectResponse
    {
        if ($match->status === MatchStatus::Played && Route::has('admin.matches.goals.edit')) {
            return redirect()->route('admin.matches.goals.edit', $match)->with('success', $message);
        }

        return redirect()
            ->route('admin.matches.index', ['competition' => $match->competition_id])
            ->with('success', $message);
    }

    // Em andamento primeiro, depois os encerrados
    private function competitions(): Collection
    {
        return Competition::query()
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [CompetitionStatus::Ongoing->value])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();
    }
}

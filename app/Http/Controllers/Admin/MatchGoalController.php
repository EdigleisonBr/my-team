<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GoalType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MatchGoalsRequest;
use App\Models\FootballMatch;
use App\Services\MatchGoalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// Gols da partida (seção 6.3.6): "Quem marcou?" e "Quem sofreu os gols?"
class MatchGoalController extends Controller
{
    public function __construct(private MatchGoalService $goals) {}

    public function edit(FootballMatch $match): View|RedirectResponse
    {
        if ($redirect = $this->rejectWithoutScore($match)) {
            return $redirect;
        }

        $match->load(['competition', 'opponent', 'goals', 'concededGoals']);
        $athletes = $this->goals->eligibleAthletes($match);

        $scored = $match->goals->where('type', GoalType::Athlete)->pluck('quantity', 'athlete_id');
        $conceded = $match->concededGoals->pluck('quantity', 'athlete_id');

        // Quem tem gol nesta partida aparece primeiro (seção 6.3.6); depois quem fez mais gols no campeonato;
        // no empate, ordem alfabética
        $competitionGoals = $this->goals->competitionGoals($match);
        $scorers = $athletes->sortBy(fn ($athlete) => [
            ($scored[$athlete->id] ?? 0) > 0 ? 0 : 1,
            -($competitionGoals[$athlete->id] ?? 0),
            mb_strtolower($athlete->nickname),
        ])->values();

        // Gols sofridos: goleiros e quem já tem lançamento; os demais ficam em "Outro atleta foi para o gol"
        $keepers = $athletes->filter(fn ($athlete) => $athlete->is_goalkeeper || isset($conceded[$athlete->id]))->values();

        return view('admin.matches.goals', [
            'match' => $match,
            'scorers' => $scorers,
            'scored' => $scored,
            'ownGoals' => (int) $match->goals->where('type', GoalType::OwnGoal)->sum('quantity'),
            'guestGoals' => (int) $match->goals->where('type', GoalType::Guest)->sum('quantity'),
            'keepers' => $keepers,
            'otherAthletes' => $athletes->diff($keepers)->where('is_active', true)->values(),
            'conceded' => $conceded,
        ]);
    }

    public function update(MatchGoalsRequest $request, FootballMatch $match): RedirectResponse
    {
        if ($redirect = $this->rejectWithoutScore($match)) {
            return $redirect;
        }

        $this->goals->save(
            $match,
            $request->validated('scored', []),
            (int) $request->validated('own_goals', 0),
            (int) $request->validated('guest_goals', 0),
            $request->validated('conceded', []),
        );

        // RN-G04: salvar parcialmente é permitido; a pendência aparece na lista
        $pending = $match->refresh()->pendingGoals();
        $message = $pending > 0
            ? "Gols salvos. Falta{$this->plural($pending, 'm')} {$pending} gol{$this->plural($pending, 's')} para atribuir."
            : 'Gols salvos. Tudo certo com o placar.';

        return redirect()
            ->route('admin.matches.index', ['competition' => $match->competition_id])
            ->with('success', $message);
    }

    // Só partidas Realizadas e W.O. têm placar para distribuir
    private function rejectWithoutScore(FootballMatch $match): ?RedirectResponse
    {
        if ($match->countsInStats()) {
            return null;
        }

        return redirect()
            ->route('admin.matches.edit', $match)
            ->with('error', 'Só partidas Realizadas ou W.O. têm gols. Altere a situação e informe o placar primeiro.');
    }

    private function plural(int $count, string $suffix): string
    {
        return $count > 1 ? $suffix : '';
    }
}

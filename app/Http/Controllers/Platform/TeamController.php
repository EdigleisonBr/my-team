<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\TeamRequest;
use App\Models\Team;
use App\Services\ShieldUploader;
use App\Services\TeamCatalogService;
use App\Services\TeamMergeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Catálogo de times da plataforma (seção 6.4): busca, cadastro, edição de qualquer time, exclusão (RN-T06) e mesclar (RN-T07)
class TeamController extends Controller
{
    public function __construct(private TeamCatalogService $catalog, private TeamMergeService $merger) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $teams = Team::query()
            ->with(['club', 'createdByClub.team'])
            ->withCount('matchesAsOpponent')
            ->when($search !== '', fn ($query) => $this->catalog->applySearch($query, $search))
            ->orderBy('name')
            ->orderBy('reference')
            ->paginate(30)
            ->withQueryString();

        return view('platform.teams.index', ['teams' => $teams, 'search' => $search]);
    }

    public function create(): View
    {
        return view('platform.teams.create', ['team' => new Team]);
    }

    // Time cadastrado pela plataforma entra no catálogo sem clube de origem ("Catálogo")
    public function store(TeamRequest $request): RedirectResponse
    {
        $team = $this->catalog->create(null, $request->teamData(), $request->file('shield'));

        return redirect()->route('platform.teams.index', ['q' => $team->name])
            ->with('success', "{$team->name} cadastrado no catálogo.");
    }

    // GET /platform/teams/check?name=&reference= — regra RN-T03 em tempo real e times parecidos
    public function check(Request $request): JsonResponse
    {
        $name = mb_substr(trim((string) $request->query('name')), 0, 80);
        $reference = mb_substr(trim((string) $request->query('reference')), 0, 80);

        if ($name === '') {
            return response()->json(['reference_required' => false, 'problem' => null, 'similar' => []]);
        }

        return response()->json([
            'reference_required' => $this->catalog->sameNameExists($name),
            'problem' => $this->catalog->identityProblem($name, $reference),
            'similar' => $this->catalog->similar($name)
                ->map(fn (Team $team) => $team->toCatalogArray() + ['edit_url' => route('platform.teams.edit', $team)])
                ->values(),
        ]);
    }

    public function edit(Team $team): View
    {
        $team->load(['club', 'createdByClub.team'])->loadCount('matchesAsOpponent');

        return view('platform.teams.edit', ['team' => $team]);
    }

    public function update(TeamRequest $request, Team $team): RedirectResponse
    {
        $this->catalog->update($team, $request->teamData(), $request->file('shield'));

        return redirect()->route('platform.teams.index', array_filter(['q' => $request->query('q')]))
            ->with('success', "{$team->name} atualizado.");
    }

    // RN-T06: só time sem partidas e que não seja cliente
    public function destroy(Team $team, ShieldUploader $shields): RedirectResponse
    {
        if (! request()->user()->can('delete', $team)) {
            return back()->with('error', "{$team->name} tem partidas ou é um time cliente. Use \"Mesclar\" para juntar com outro time.");
        }

        $team->delete();
        $shields->delete($team->shield_path);

        return redirect()->route('platform.teams.index')->with('success', "{$team->name} excluído do catálogo.");
    }

    // Tela de confirmação: escolhe o time que fica e mostra quantas partidas serão movidas
    public function merge(Request $request, Team $team): View
    {
        $search = trim((string) $request->query('q'));
        $staying = $request->filled('into') ? Team::with('club')->find($request->integer('into')) : null;

        return view('platform.teams.merge', [
            'team' => $team->load('club'),
            'search' => $search,
            'candidates' => $staying ? collect() : $this->merger->candidates($team, $search, $this->catalog),
            'staying' => $staying,
            'problem' => $staying ? $this->merger->problem($team, $staying) : null,
            'summary' => $this->merger->summary($team),
        ]);
    }

    public function mergeStore(Request $request, Team $team): RedirectResponse
    {
        $staying = Team::findOrFail($request->validate(['into' => ['required', 'integer']])['into']);

        if ($problem = $this->merger->problem($team, $staying)) {
            return back()->with('error', $problem);
        }

        $name = $team->name;
        $moved = $this->merger->merge($team, $staying);

        return redirect()->route('platform.teams.index', ['q' => $staying->name])
            ->with('success', "{$name} mesclado em {$staying->name}: {$moved} ".($moved === 1 ? 'partida movida' : 'partidas movidas').'.');
    }
}

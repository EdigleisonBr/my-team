<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AthleteRequest;
use App\Models\Athlete;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Elenco do time (seção 6.3.7): lista com filtro, criar e editar no painel lateral
class AthleteController extends Controller
{
    public function index(Request $request): View
    {
        $active = $request->query('status') !== 'inactive';

        $athletes = Athlete::query()
            ->where('is_active', $active)
            ->withCount(['goals', 'concededGoals'])
            ->orderBy('nickname')
            ->get();

        return view('admin.athletes.index', [
            'athletes' => $athletes,
            'active' => $active,
            'activeCount' => Athlete::active()->count(),
            'inactiveCount' => Athlete::where('is_active', false)->count(),
        ]);
    }

    public function store(AthleteRequest $request): RedirectResponse
    {
        $athlete = Athlete::create($request->validated());

        return $this->backToList($athlete, "{$athlete->nickname} cadastrado.");
    }

    public function update(AthleteRequest $request, Athlete $athlete): RedirectResponse
    {
        $athlete->update($request->validated());

        return $this->backToList($athlete, "{$athlete->nickname} atualizado.");
    }

    // Inativa ou reativa; ao reativar, o apelido não pode repetir outro ativo (RN-A03)
    public function toggleStatus(Athlete $athlete): RedirectResponse
    {
        if (! $athlete->is_active && Athlete::nicknameTaken($athlete->nickname, $athlete->id)) {
            return back()->with('error', "Já existe um atleta ativo com o apelido {$athlete->nickname}. Mude o apelido antes de reativar.");
        }

        $athlete->update(['is_active' => ! $athlete->is_active]);

        return back()->with('success', $athlete->is_active
            ? "{$athlete->nickname} reativado."
            : "{$athlete->nickname} inativado. Continua na artilharia dos jogos em que marcou.");
    }

    // RN-A06: com gols lançados não exclui, só inativa
    public function destroy(Athlete $athlete): RedirectResponse
    {
        if ($athlete->hasGoalRecords()) {
            return back()->with('error', "{$athlete->nickname} tem gols lançados e não pode ser excluído. Use \"Inativar\".");
        }

        $athlete->delete();

        return back()->with('success', "{$athlete->nickname} excluído.");
    }

    // Volta para a aba onde o atleta ficou (ativos ou inativos)
    private function backToList(Athlete $athlete, string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.athletes.index', $athlete->is_active ? [] : ['status' => 'inactive'])
            ->with('success', $message);
    }
}

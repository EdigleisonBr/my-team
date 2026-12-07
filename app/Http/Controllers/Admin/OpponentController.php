<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OpponentRequest;
use App\Models\FootballMatch;
use App\Models\Team;
use App\Services\TeamCatalogService;
use App\Support\CurrentClub;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Adversários (seção 6.3.9): times já enfrentados ou cadastrados pelo time, com a regra de edição RN-T05
class OpponentController extends Controller
{
    public function __construct(private TeamCatalogService $catalog, private CurrentClub $currentClub) {}

    public function index(Request $request): View
    {
        $club = $this->currentClub->get();
        $this->flashQuickCreateResult($request);

        // Quantidade de jogos contra cada adversário (a consulta já fica restrita ao time)
        $games = FootballMatch::query()
            ->selectRaw('opponent_team_id, COUNT(*) AS total')
            ->groupBy('opponent_team_id')
            ->pluck('total', 'opponent_team_id');

        // Inclui os cadastrados pelo time que ainda não têm partida, para poder corrigir antes do primeiro jogo
        $teams = Team::query()
            ->where(fn ($query) => $query->whereIn('id', $games->keys())->orWhere('created_by_club_id', $club->id))
            ->whereKeyNot($club->team_id)
            ->orderBy('name')
            ->orderBy('reference')
            ->get();

        return view('admin.opponents.index', [
            'teams' => $teams,
            'games' => $games,
            'editable' => $this->catalog->editableIds($teams, $club),
        ]);
    }

    // O cadastro rápido é por fetch: ao voltar para a lista, a mensagem vem pela URL
    private function flashQuickCreateResult(Request $request): void
    {
        if ($team = Team::find($request->integer('created'))) {
            $request->session()->now('success', "{$team->name} cadastrado no catálogo.");
        } elseif ($team = Team::find($request->integer('existing'))) {
            $request->session()->now('success', "{$team->name} já está no catálogo. É só escolher ao lançar a partida.");
        }
    }

    // A permissão (RN-T05) é conferida no OpponentRequest, antes da validação
    public function update(OpponentRequest $request, Team $team): RedirectResponse
    {
        $this->catalog->update($team, $request->validated(), $request->file('shield'));

        return redirect()->route('admin.opponents.index')->with('success', "{$team->name} atualizado.");
    }
}

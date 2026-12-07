<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OpponentRequest;
use App\Models\Team;
use App\Services\TeamCatalogService;
use App\Support\CurrentClub;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Catálogo em JSON para o campo de adversário e o cadastro rápido (RN-T04)
class TeamCatalogController extends Controller
{
    public function __construct(private TeamCatalogService $catalog, private CurrentClub $currentClub) {}

    // GET /admin/teams/search?q=
    public function search(Request $request): JsonResponse
    {
        $query = mb_substr(trim((string) $request->query('q')), 0, 80);
        $teams = $query === '' ? collect() : $this->catalog->search($query, $this->currentClub->get());

        return response()->json(['data' => $teams->map->toCatalogArray()->values()]);
    }

    // GET /admin/teams/check?name=&reference= — regra RN-T03 em tempo real e times parecidos
    public function check(Request $request): JsonResponse
    {
        $name = mb_substr(trim((string) $request->query('name')), 0, 80);
        $reference = mb_substr(trim((string) $request->query('reference')), 0, 80);
        $ignoreId = $request->integer('ignore') ?: null;

        if ($name === '') {
            return response()->json(['reference_required' => false, 'problem' => null, 'similar' => []]);
        }

        $similar = $this->catalog->similar($name, $this->currentClub->get())
            ->reject(fn (Team $team) => $team->id === $ignoreId);

        return response()->json([
            'reference_required' => $this->catalog->sameNameExists($name, $ignoreId),
            'problem' => $this->catalog->identityProblem($name, $reference, $ignoreId),
            'similar' => $similar->map->toCatalogArray()->values(),
        ]);
    }

    // POST /admin/teams — cadastro rápido de adversário
    public function store(OpponentRequest $request): JsonResponse
    {
        $team = $this->catalog->create($this->currentClub->get(), $request->validated(), $request->file('shield'));

        return response()->json(['data' => $team->toCatalogArray()], 201);
    }
}

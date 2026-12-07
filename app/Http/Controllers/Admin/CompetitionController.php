<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CompetitionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CompetitionRequest;
use App\Models\Competition;
use App\Support\CurrentClub;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

// Campeonatos (seção 6.3.8): criar e renomear em modal, encerrar/reabrir e excluir (RN-K03)
class CompetitionController extends Controller
{
    public function __construct(private CurrentClub $currentClub) {}

    public function index(): View
    {
        $competitions = Competition::query()
            ->withCount('matches')
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [CompetitionStatus::Ongoing->value])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        return view('admin.competitions.index', ['competitions' => $competitions]);
    }

    public function store(CompetitionRequest $request): RedirectResponse
    {
        $name = $request->validated('name');

        $competition = Competition::create([
            'name' => $name,
            'slug' => Competition::generateSlug($name, $this->currentClub->get()->id),
            'status' => $this->status($request),
        ]);

        return redirect()->route('admin.competitions.index')->with('success', "{$competition->name} criado.");
    }

    // Renomear também troca o endereço público, que acompanha o nome (RN-S04)
    public function update(CompetitionRequest $request, Competition $competition): RedirectResponse
    {
        $name = $request->validated('name');

        if ($name !== $competition->name) {
            $competition->slug = Competition::generateSlug($name, $competition->club_id, $competition->id);
        }

        $competition->fill(['name' => $name, 'status' => $this->status($request)])->save();

        return redirect()->route('admin.competitions.index')->with('success', "{$competition->name} atualizado.");
    }

    public function toggleStatus(Competition $competition): RedirectResponse
    {
        $competition->update([
            'status' => $competition->isOngoing() ? CompetitionStatus::Finished : CompetitionStatus::Ongoing,
        ]);

        return back()->with('success', $competition->isOngoing()
            ? "{$competition->name} reaberto."
            : "{$competition->name} encerrado.");
    }

    // RN-K03: com partidas não exclui
    public function destroy(Competition $competition): RedirectResponse
    {
        if ($competition->matches()->exists()) {
            return back()->with('error', "{$competition->name} tem partidas e não pode ser excluído. Use \"Encerrar\".");
        }

        $competition->delete();

        return back()->with('success', "{$competition->name} excluído.");
    }

    private function status(CompetitionRequest $request): CompetitionStatus
    {
        return $request->validated('is_ongoing') ? CompetitionStatus::Ongoing : CompetitionStatus::Finished;
    }
}

<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Athlete;
use App\Models\Club;
use App\Models\Competition;
use App\Services\PublicPageService;
use App\Services\ScorerRankingService;
use App\Support\TeamTheme;
use Illuminate\Http\Response;

// Página pública do time (seção 6.2.1): /{club} abre o campeonato padrão e /{club}/{competition} um campeonato
class ClubPageController extends Controller
{
    public function __construct(private PublicPageService $pages, private ScorerRankingService $scorers) {}

    public function __invoke(Club $club, ?string $competition = null): Response
    {
        // RN-W02: só com assinatura ativa e passo a passo concluído
        if (! $club->isActive() || ! $club->isOnboarded()) {
            return response()->view('public.unavailable', [], 403);
        }

        $team = $club->team;
        $competitions = Competition::forPublicPage($club->id);

        $selected = $competition === null
            ? Competition::publicDefault($competitions)
            : $competitions->firstWhere('slug', $competition);

        abort_if($competition !== null && $selected === null, 404);

        $page = $selected ? $this->pages->forCompetition($selected) : null;

        return response()->view('public.club', [
            'club' => $club,
            'team' => $team,
            'theme' => TeamTheme::for($team),
            'competitions' => $competitions,
            'competition' => $selected,
            'page' => $page,
            'leaders' => $page ? $this->scorers->leaders($page['ranking']) : collect(),
            'birthdays' => Athlete::birthdaysInMonth(today(), $club->id),
            'url' => $selected && $competition !== null
                ? route('club.competition', [$club, $selected->slug])
                : route('club.show', $club),
        ]);
    }
}

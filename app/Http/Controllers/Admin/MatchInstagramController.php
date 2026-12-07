<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FootballMatch;
use App\Services\InstagramCaptionBuilder;
use App\Support\CurrentClub;
use Illuminate\Http\JsonResponse;

// Texto do Instagram em JSON para o modal da lista de partidas (RN-I01)
class MatchInstagramController extends Controller
{
    public function __invoke(FootballMatch $match, InstagramCaptionBuilder $builder, CurrentClub $currentClub): JsonResponse
    {
        // Só partidas Realizadas e W.O. têm placar para publicar
        abort_unless($match->countsInStats(), 404);

        return response()->json(['text' => $builder->build($match, $currentClub->get()->team)]);
    }
}

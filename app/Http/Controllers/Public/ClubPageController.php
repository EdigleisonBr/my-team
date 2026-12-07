<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Club;
use Illuminate\Http\Response;

class ClubPageController extends Controller
{
    // Página pública do time (o conteúdo completo entra na etapa E9)
    public function __invoke(Club $club): Response
    {
        // RN-W02: só com assinatura ativa e passo a passo concluído
        if (! $club->isActive() || ! $club->isOnboarded()) {
            return response()->view('public.unavailable', [], 403);
        }

        $club->load('team');

        return response()->view('public.club', ['club' => $club, 'team' => $club->team]);
    }
}

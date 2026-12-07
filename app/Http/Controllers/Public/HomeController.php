<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Club;
use Illuminate\View\View;

class HomeController extends Controller
{
    // Página inicial da plataforma (seção 6.2.2): só times clientes ativos e com o passo a passo concluído
    public function __invoke(): View
    {
        $clubs = Club::query()
            ->active()
            ->whereNotNull('onboarded_at')
            ->with('team')
            ->get()
            ->sortBy(fn (Club $club) => mb_strtolower($club->team->name))
            ->values();

        return view('public.home', [
            'clubs' => $clubs,
            'salesWhatsapp' => config('meutime.sales_whatsapp'),
        ]);
    }
}

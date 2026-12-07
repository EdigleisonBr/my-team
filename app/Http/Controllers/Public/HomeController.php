<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class HomeController extends Controller
{
    // Página inicial da plataforma (a busca de times entra na etapa E9)
    public function __invoke(): View
    {
        return view('public.home', [
            'salesWhatsapp' => config('meutime.sales_whatsapp'),
        ]);
    }
}

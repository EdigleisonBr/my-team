<?php

namespace App\Http\Middleware;

use App\Support\CurrentClub;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboarded
{
    public function __construct(private CurrentClub $currentClub) {}

    // RN-C03: enquanto o passo a passo não for concluído, o admin só acessa o onboarding
    public function handle(Request $request, Closure $next): Response
    {
        $club = $this->currentClub->get();

        if ($club !== null && ! $club->isOnboarded() && ! $request->routeIs('admin.onboarding*')) {
            $request->session()->reflash(); // mantém a mensagem da tela anterior (ex.: "Senha criada")

            return redirect()->route('admin.onboarding');
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Support\CurrentClub;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureClubIsActive
{
    public function __construct(private CurrentClub $currentClub) {}

    // Rotas /admin: exige um time cliente com assinatura ativa e o define como tenant da requisição
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $club = $user->club;

        if ($club === null) {
            // O administrador da plataforma não tem time: vai para a área dele
            if ($user->is_platform_admin) {
                return redirect()->route('platform.dashboard');
            }

            abort(403);
        }

        // RN-C05: assinatura inativa encerra a sessão com a mensagem de suporte
        if (! $club->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['login' => __('auth.club_suspended')]);
        }

        $this->currentClub->set($club);

        // Layout do admin: identidade do time no menu e data da assinatura
        View::share(['club' => $club, 'team' => $club->team]);

        return $next($request);
    }
}

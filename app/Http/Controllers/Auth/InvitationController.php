<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AcceptInvitationRequest;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function __construct(private InvitationService $invitations) {}

    // Tela de definição de senha a partir do link assinado do convite
    public function show(Request $request, User $user): View|RedirectResponse
    {
        if ($redirect = $this->rejectInvalid($request, $user)) {
            return $redirect;
        }

        return view('auth.accept-invitation', ['user' => $user]);
    }

    public function store(AcceptInvitationRequest $request, User $user): RedirectResponse
    {
        if ($redirect = $this->rejectInvalid($request, $user)) {
            return $redirect;
        }

        $user->forceFill(['password' => $request->validated('password')])->save();

        Auth::login($user);
        $request->session()->regenerate();

        // O administrador do time segue para o passo a passo do primeiro acesso (RN-C03)
        return redirect()->route($user->is_platform_admin ? 'platform.dashboard' : 'admin.dashboard')
            ->with('success', 'Senha criada. Bem-vindo ao Meu Time!');
    }

    // Convite já usado ou substituído por um reenvio
    private function rejectInvalid(Request $request, User $user): ?RedirectResponse
    {
        if (! $user->hasPendingInvitation()) {
            return redirect()->route('login')->with('status', 'Este convite já foi usado. Entre com o seu e-mail e senha.');
        }

        if (! $this->invitations->matchesLatest($user, $request->query('sent'))) {
            return redirect()->route('login')->withErrors(['email' => 'Este link de convite foi substituído por um mais recente. Use o último e-mail recebido.']);
        }

        return null;
    }
}

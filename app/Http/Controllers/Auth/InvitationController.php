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

// Link de acesso recebido pelo WhatsApp ou e-mail: criar a senha (convite) ou uma senha nova
class InvitationController extends Controller
{
    public function __construct(private InvitationService $invitations) {}

    public function show(Request $request, User $user): View|RedirectResponse
    {
        if ($redirect = $this->rejectInvalid($request, $user)) {
            return $redirect;
        }

        return view('auth.accept-invitation', ['user' => $user, 'firstAccess' => $user->hasPendingInvitation()]);
    }

    public function store(AcceptInvitationRequest $request, User $user): RedirectResponse
    {
        if ($redirect = $this->rejectInvalid($request, $user)) {
            return $redirect;
        }

        $firstAccess = $user->hasPendingInvitation();
        $user->forceFill(['password' => $request->validated('password')])->save();
        $this->invitations->consume($user);

        Auth::login($user);
        $request->session()->regenerate();

        // O administrador do time segue para o passo a passo do primeiro acesso (RN-C03)
        return redirect()->route($user->is_platform_admin ? 'platform.dashboard' : 'admin.dashboard')
            ->with('success', $firstAccess ? 'Senha criada. Bem-vindo ao Meu Time!' : 'Senha nova criada.');
    }

    // Link já usado ou substituído por um mais recente
    private function rejectInvalid(Request $request, User $user): ?RedirectResponse
    {
        if ($user->invited_at === null) {
            return redirect()->route('login')->with('status', 'Este link já foi usado. Entre com o seu celular e senha.');
        }

        if (! $this->invitations->matchesLatest($user, $request->query('sent'))) {
            return redirect()->route('login')->withErrors(['login' => 'Este link foi substituído por um mais recente. Use o último link recebido.']);
        }

        return null;
    }
}

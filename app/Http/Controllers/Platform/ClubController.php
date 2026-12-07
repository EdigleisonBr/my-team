<?php

namespace App\Http\Controllers\Platform;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StoreClubAdminRequest;
use App\Http\Requests\Platform\StoreClubRequest;
use App\Http\Requests\Platform\UpdateClubRequest;
use App\Models\Club;
use App\Services\ClubRegistrationService;
use App\Services\InvitationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

// Clientes e assinaturas (seção 6.4)
class ClubController extends Controller
{
    public function index(Request $request): View
    {
        $status = SubscriptionStatus::tryFrom((string) $request->query('status'));
        $search = trim((string) $request->query('q'));

        $clubs = Club::query()
            ->with(['team', 'users'])
            ->when($status, fn (Builder $query) => $query->withSubscriptionStatus($status))
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('slug', 'like', "%{$search}%")
                        ->orWhere('responsible_name', 'like', "%{$search}%")
                        ->orWhereHas('team', fn (Builder $team) => $team
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('reference', 'like', "%{$search}%"))
                        ->orWhereHas('users', fn (Builder $user) => $user->where('email', 'like', "%{$search}%"));
                });
            })
            ->orderBy('active_until')
            ->paginate(20)
            ->withQueryString();

        return view('platform.clubs.index', [
            'clubs' => $clubs,
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('platform.clubs.create');
    }

    public function store(StoreClubRequest $request, ClubRegistrationService $registration): RedirectResponse
    {
        $club = $registration->register($request->validated());

        return redirect()->route('platform.clubs.edit', $club)
            ->with('success', "Cliente {$club->team->name} criado. O convite foi enviado para {$request->validated('email')}.");
    }

    public function edit(Club $club): View
    {
        $club->load(['team', 'users' => fn ($query) => $query->orderBy('name')]);

        return view('platform.clubs.edit', ['club' => $club]);
    }

    public function update(UpdateClubRequest $request, Club $club): RedirectResponse
    {
        $club->active_until = Carbon::parse($request->validated('active_until'));
        $club->save();

        return back()->with('success', 'Data "ativo até" atualizada para '.$club->active_until->format('d/m/Y').'.');
    }

    // RN-C05/C06: suspender bloqueia o acesso sem apagar nada
    public function suspend(Club $club): RedirectResponse
    {
        $club->forceFill(['suspended_at' => now()])->save();

        return back()->with('success', 'Cliente suspenso. O admin e a página pública ficam bloqueados.');
    }

    public function reactivate(Club $club): RedirectResponse
    {
        $club->forceFill(['suspended_at' => null])->save();

        return back()->with('success', 'Suspensão retirada.');
    }

    public function invite(Request $request, Club $club, InvitationService $invitations): RedirectResponse
    {
        $user = $club->users()->findOrFail($request->integer('user_id'));

        if (! $user->hasPendingInvitation()) {
            return back()->with('error', "{$user->name} já criou a senha. Para recuperar o acesso, use \"Esqueci a senha\".");
        }

        $invitations->send($user);

        return back()->with('success', "Convite reenviado para {$user->email}.");
    }

    public function storeAdmin(StoreClubAdminRequest $request, Club $club, ClubRegistrationService $registration): RedirectResponse
    {
        $user = $registration->addAdmin($club, $request->validated('name'), $request->validated('email'));

        return back()->with('success', "Administrador adicionado. O convite foi enviado para {$user->email}.");
    }
}

<?php

namespace App\Http\Controllers\Platform;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StoreClubAdminRequest;
use App\Http\Requests\Platform\StoreClubRequest;
use App\Http\Requests\Platform\UpdateClubRequest;
use App\Models\Club;
use App\Models\User;
use App\Services\ClubRegistrationService;
use App\Services\InvitationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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
                        ->orWhereHas('users', fn (Builder $user) => $user->where('email', 'like', "%{$search}%")
                            ->when(preg_replace('/\D/', '', $search) !== '', fn (Builder $user) => $user->orWhere('phone', 'like', '%'.preg_replace('/\D/', '', $search).'%')));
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
            ->with('success', "Cliente {$club->team->name} criado. Agora envie o convite pelo WhatsApp.")
            ->with('send_link_to', $club->users()->sole()->id);
    }

    public function edit(Club $club, InvitationService $invitations): View
    {
        $club->load(['team', 'users' => fn ($query) => $query->orderBy('name')]);

        return view('platform.clubs.edit', [
            'club' => $club,
            // Link de acesso ainda válido de cada administrador (convite ou nova senha)
            'links' => $club->users->mapWithKeys(fn ($user) => [$user->id => $invitations->url($user)]),
        ]);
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

        // Convite pendente: link novo (e e-mail, se houver). Já tem senha: link para criar uma senha nova
        if ($user->hasPendingInvitation()) {
            $invitations->send($user);
            $message = 'Novo link de convite criado'.($user->email ? " e enviado para {$user->email}" : '').'. Envie pelo WhatsApp.';
        } else {
            $invitations->issue($user);
            $message = 'Link de nova senha criado. Envie pelo WhatsApp.';
        }

        return back()->with('success', $message)->with('send_link_to', $user->id);
    }

    public function storeAdmin(StoreClubAdminRequest $request, Club $club, ClubRegistrationService $registration): RedirectResponse
    {
        $user = $registration->addAdmin($club, $request->validated('name'), $request->validated('phone'), $request->validated('email'));

        return back()->with('success', 'Administrador adicionado. Agora envie o convite pelo WhatsApp.')->with('send_link_to', $user->id);
    }

    // Remover acesso: apaga o usuário e derruba as sessões abertas; o time nunca fica sem administrador
    public function destroyAdmin(Club $club, User $user): RedirectResponse
    {
        abort_unless($user->club_id === $club->id, 404);

        if ($club->users()->count() === 1) {
            return back()->with('error', 'O time precisa de pelo menos um administrador. Adicione outro antes de remover este.');
        }

        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->delete();

        return back()->with('success', "Acesso de {$user->name} removido.");
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

// Alterar senha do usuário logado, no admin do time e na plataforma
class PasswordController extends Controller
{
    public function edit(Request $request): View
    {
        return view('auth.password', [
            'layout' => $request->routeIs('platform.*') ? 'layouts.platform' : 'layouts.admin',
            'action' => route($request->routeIs('platform.*') ? 'platform.password.update' : 'admin.password.update'),
        ]);
    }

    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->forceFill(['password' => Hash::make($request->validated('password'))])->save();

        // Encerra as sessões abertas em outros aparelhos (sessões ficam no banco, seção 8.3)
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return back()->with('success', 'Senha alterada. Os outros aparelhos conectados precisarão entrar de novo.');
    }
}

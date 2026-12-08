<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Http\Responses\LoginResponse;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Redireciona cada perfil para a sua área após o login
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
    }

    public function boot(): void
    {
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // Login pelo celular (qualquer formato) ou e-mail; recusa convite pendente e time com assinatura inativa (RN-C05)
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::findForLogin($request->input(Fortify::username()));

            if (! $user || $user->hasPendingInvitation() || ! Hash::check($request->input('password'), $user->password)) {
                return null;
            }

            if ($user->club && ! $user->club->isActive()) {
                throw ValidationException::withMessages([Fortify::username() => __('auth.club_suspended')]);
            }

            return $user;
        });

        // Telas Blade no estilo do Sneat
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));

        // 5 tentativas por minuto por login e IP (seção 8.6); o celular conta igual em qualquer formato
        RateLimiter::for('login', function (Request $request) {
            $login = (string) $request->input(Fortify::username());
            $throttleKey = Str::transliterate(Str::lower(PhoneNumber::normalize($login) ?? $login).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        // Envio de convites: no máximo 10 por minuto por administrador
        RateLimiter::for('invitations', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));
    }
}

<?php

namespace App\Providers;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Datas e meses em pt-BR via translatedFormat (RN-E05)
        Carbon::setLocale(config('app.locale'));

        // Senhas com no mínimo 8 caracteres (seção 8.6)
        Password::defaults(fn () => Password::min(8));

        // Registra o último acesso do usuário
        Event::listen(Login::class, function (Login $event) {
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
        });
    }
}

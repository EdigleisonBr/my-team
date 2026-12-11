<?php

use App\Http\Middleware\EnsureClubIsActive;
use App\Http\Middleware\EnsureOnboarded;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\NoIndexOutsideProduction;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'club.active' => EnsureClubIsActive::class,
            'club.onboarded' => EnsureOnboarded::class,
            'platform.admin' => EnsurePlatformAdmin::class,
        ]);

        // O tenant precisa estar definido antes do route model binding, senão o binding
        // encontraria registros de outro time (seção 8.4)
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureClubIsActive::class);

        // Ambiente de desenvolvimento/testes não aparece no Google
        $middleware->append(NoIndexOutsideProduction::class);

        // Usuário já logado que abre /login vai direto para a sua área
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->is_platform_admin
            ? route('platform.dashboard')
            : route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false]);
        }

        // Administrador da plataforma vai para /platform; administrador do time, para /admin
        $home = $request->user()->is_platform_admin
            ? route('platform.dashboard')
            : route('admin.dashboard');

        return redirect()->intended($home);
    }
}

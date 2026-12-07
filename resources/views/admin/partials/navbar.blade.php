{{-- Barra superior do admin: título da tela, página pública e menu do usuário --}}
@php($publicUrl = isset($club) && Route::has('club.show') ? route('club.show', $club) : null)
<nav class="layout-navbar container-xxl navbar navbar-expand-xl navbar-detached align-items-center bg-navbar-theme" id="layout-navbar">
    <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
        <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)" aria-label="Abrir menu"><i class="bx bx-menu bx-sm"></i></a>
    </div>
    <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
        <div class="navbar-nav align-items-center fw-semibold">@yield('title')</div>
        <ul class="navbar-nav flex-row align-items-center ms-auto">
            @if ($publicUrl)
                <li class="nav-item me-2 d-none d-md-block">
                    <a class="btn btn-sm btn-outline-primary" href="{{ $publicUrl }}" target="_blank" rel="noopener">
                        <i class="bx bx-link-external me-1"></i>Página pública
                    </a>
                </li>
            @endif
            @include('layouts.partials.user-menu', [
                'profile' => isset($team) ? 'Administrador · '.$team->name : 'Administrador',
                'activeUntil' => $club->active_until ?? null,
            ])
        </ul>
    </div>
</nav>

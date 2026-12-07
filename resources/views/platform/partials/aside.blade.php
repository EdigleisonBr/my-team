{{-- Menu lateral do administrador da plataforma --}}
@php
    // [rota, padrão do item ativo, ícone, rótulo]; rotas das próximas etapas ficam com "#" até existirem
    $items = [
        ['platform.clubs.index', 'platform.clubs.*', 'bx-briefcase-alt-2', 'Clientes'],
        ['platform.teams.index', 'platform.teams.*', 'bx-shield-quarter', 'Catálogo de times'],
    ];
    $href = fn (string $route) => Route::has($route) ? route($route) : '#';
@endphp
<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme" aria-label="Menu principal">
    <div class="app-brand demo">
        <a href="{{ route('platform.dashboard') }}" class="app-brand-link">
            <span class="app-brand-logo"><i class="bx bx-football text-primary fs-2"></i></span>
            <span class="app-brand-text team menu-text fw-bolder ms-2">Meu Time</span>
        </a>
        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none" aria-label="Recolher menu">
            <i class="bx bx-chevron-left bx-sm align-middle"></i>
        </a>
    </div>
    <div class="menu-inner-shadow"></div>
    <ul class="menu-inner py-1">
        <li class="menu-header small text-uppercase"><span class="menu-header-text">Plataforma</span></li>
        @foreach ($items as [$route, $pattern, $icon, $label])
            <li class="menu-item {{ request()->routeIs($pattern) ? 'active' : '' }}">
                <a href="{{ $href($route) }}" class="menu-link">
                    <i class="menu-icon tf-icons bx {{ $icon }}"></i>
                    <div>{{ $label }}</div>
                </a>
            </li>
        @endforeach
    </ul>
</aside>

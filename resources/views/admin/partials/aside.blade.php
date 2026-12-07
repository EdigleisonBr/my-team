{{-- Menu lateral do administrador do time: identidade do time no topo --}}
@php
    // [rota, padrão do item ativo, ícone, rótulo]; rotas das próximas etapas ficam com "#" até existirem
    $items = [
        ['admin.dashboard', 'admin.dashboard', 'bx-home-circle', 'Painel'],
        ['admin.matches.index', 'admin.matches.*', 'bx-football', 'Partidas'],
        ['admin.competitions.index', 'admin.competitions.*', 'bx-trophy', 'Campeonatos'],
        ['admin.athletes.index', 'admin.athletes.*', 'bx-group', 'Atletas'],
        ['admin.opponents.index', 'admin.opponents.*', 'bx-shield-quarter', 'Adversários'],
    ];
    $href = fn (string $route) => Route::has($route) ? route($route) : '#';
    $publicUrl = isset($club) && Route::has('club.show') ? route('club.show', $club) : null;
@endphp
<aside id="layout-menu" class="layout-menu menu-vertical menu bg-menu-theme" aria-label="Menu principal">
    <div class="app-brand demo">
        <a href="{{ route('admin.dashboard') }}" class="app-brand-link">
            @isset($team)
                <x-shield :team="$team" :size="44" />
                <span class="app-brand-text team menu-text fw-bolder ms-2">{{ $team->name }}</span>
                <span class="team-colors" aria-hidden="true">
                    @foreach (array_filter([$team->primary_color, $team->secondary_color, $team->tertiary_color]) as $color)
                        <span style="background: {{ $color }}"></span>
                    @endforeach
                </span>
            @else
                <span class="app-brand-logo"><i class="bx bx-football text-primary fs-2"></i></span>
                <span class="app-brand-text team menu-text fw-bolder ms-2">Meu Time</span>
            @endisset
        </a>
        <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto d-block d-xl-none" aria-label="Recolher menu">
            <i class="bx bx-chevron-left bx-sm align-middle"></i>
        </a>
    </div>
    <div class="menu-inner-shadow"></div>
    <ul class="menu-inner py-1">
        @foreach ($items as [$route, $pattern, $icon, $label])
            <li class="menu-item {{ request()->routeIs($pattern) ? 'active' : '' }}">
                <a href="{{ $href($route) }}" class="menu-link">
                    <i class="menu-icon tf-icons bx {{ $icon }}"></i>
                    <div>{{ $label }}</div>
                </a>
            </li>
        @endforeach
        <li class="menu-header small text-uppercase"><span class="menu-header-text">Meu time</span></li>
        <li class="menu-item {{ request()->routeIs('admin.club.*') ? 'active' : '' }}">
            <a href="{{ $href('admin.club.edit') }}" class="menu-link">
                <i class="menu-icon tf-icons bx bx-cog"></i>
                <div>Dados do time</div>
            </a>
        </li>
        <li class="menu-item">
            <a href="{{ $publicUrl ?? '#' }}" @if ($publicUrl) target="_blank" rel="noopener" @endif class="menu-link">
                <i class="menu-icon tf-icons bx bx-link-external"></i>
                <div>Ver página pública</div>
            </a>
        </li>
    </ul>
</aside>

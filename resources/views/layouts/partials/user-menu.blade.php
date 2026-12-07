{{-- Menu do usuário na barra superior: nome, perfil, assinatura, alterar senha e sair --}}
@php($user = auth()->user())
@php($passwordRoute = $user->is_platform_admin ? 'platform.password.edit' : 'admin.password.edit')
<li class="nav-item navbar-dropdown dropdown-user dropdown">
    <a class="nav-link dropdown-toggle hide-arrow" href="javascript:void(0);" data-bs-toggle="dropdown" aria-label="Menu do usuário">
        <div class="avatar avatar-online">
            <span class="avatar-initial rounded-circle bg-label-primary">{{ $user->initials() }}</span>
        </div>
    </a>
    <ul class="dropdown-menu dropdown-menu-end">
        <li>
            <div class="dropdown-item">
                <span class="fw-semibold d-block">{{ $user->name }}</span>
                <small class="text-muted">{{ $profile }}</small>
            </div>
        </li>
        @if (isset($activeUntil) || Route::has($passwordRoute))
            <li><div class="dropdown-divider"></div></li>
            @isset($activeUntil)
                <li>
                    <div class="dropdown-item small text-success">
                        <i class="bx bx-check-shield me-1"></i>Assinatura ativa até {{ $activeUntil->format('d/m/Y') }}
                    </div>
                </li>
            @endisset
            @if (Route::has($passwordRoute))
                <li><a class="dropdown-item" href="{{ route($passwordRoute) }}"><i class="bx bx-key me-2"></i>Alterar senha</a></li>
            @endif
        @endif
        <li><div class="dropdown-divider"></div></li>
        <li>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="dropdown-item"><i class="bx bx-power-off me-2"></i>Sair</button>
            </form>
        </li>
    </ul>
</li>

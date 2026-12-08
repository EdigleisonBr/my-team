{{-- Lista de clientes com a situação da assinatura (seção 6.4) --}}
@extends('layouts.platform')

@section('title', 'Clientes')

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap gap-3 align-items-center">
            <h5 class="mb-0 flex-grow-1">Clientes <span class="badge bg-label-primary ms-1">{{ $clubs->total() }}</span></h5>
            <a href="{{ route('platform.clubs.create') }}" class="btn btn-primary"><i class="bx bx-plus me-1"></i>Novo cliente</a>
        </div>

        <form method="GET" action="{{ route('platform.clubs.index') }}" class="px-4 pb-3 d-flex flex-wrap gap-2 align-items-center" role="search">
            <ul class="nav nav-pills">
                <li class="nav-item">
                    <a class="nav-link {{ $status ? '' : 'active' }}" href="{{ route('platform.clubs.index', array_filter(['q' => $search])) }}">Todos</a>
                </li>
                @foreach (\App\Enums\SubscriptionStatus::cases() as $option)
                    <li class="nav-item">
                        <a class="nav-link {{ $status === $option ? 'active' : '' }}"
                            href="{{ route('platform.clubs.index', array_filter(['status' => $option->value, 'q' => $search])) }}">{{ $option->label() }}</a>
                    </li>
                @endforeach
            </ul>
            @if ($status)
                <input type="hidden" name="status" value="{{ $status->value }}">
            @endif
            <div class="input-group input-group-merge ms-auto" style="max-width: 280px">
                <span class="input-group-text"><i class="bx bx-search"></i></span>
                <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Buscar cliente" aria-label="Buscar por time, slug, responsável ou e-mail" title="Time, slug, responsável ou e-mail">
            </div>
        </form>

        <div class="table-responsive border-top">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th class="d-none d-md-table-cell">Responsável</th>
                        <th class="d-none d-sm-table-cell">Ativo até</th>
                        <th>Situação</th>
                        <th><span class="visually-hidden">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($clubs as $club)
                        @php($subscription = $club->subscriptionStatus())
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <x-shield :team="$club->team" :size="36" :lazy="true" />
                                    <div>
                                        <a href="{{ route('platform.clubs.edit', $club) }}" class="fw-semibold">{{ $club->team->name }}</a>
                                        <div class="small text-muted">/{{ $club->slug }}@if ($club->team->reference) · {{ $club->team->reference }}@endif</div>
                                    </div>
                                </div>
                            </td>
                            <td class="d-none d-md-table-cell">
                                {{ $club->responsible_name ?? '—' }}
                                <div class="small text-muted">{{ $club->users->first()?->phoneDisplay() ?? $club->users->first()?->email }}</div>
                            </td>
                            <td class="d-none d-sm-table-cell">{{ $club->active_until->format('d/m/Y') }}</td>
                            <td>
                                <span class="badge {{ $subscription->badge() }}">
                                    @if ($subscription === \App\Enums\SubscriptionStatus::Expiring)
                                        {{ $club->daysUntilExpiration() === 0 ? 'Vence hoje' : 'Vence em '.$club->daysUntilExpiration().' dia(s)' }}
                                    @else
                                        {{ $subscription->label() }}
                                    @endif
                                </span>
                                <div class="small text-muted d-sm-none mt-1">até {{ $club->active_until->format('d/m/Y') }}</div>
                                @unless ($club->isOnboarded())
                                    <span class="badge bg-label-info">Primeiro acesso pendente</span>
                                @endunless
                            </td>
                            <td class="text-end">
                                <a href="{{ route('platform.clubs.edit', $club) }}" class="btn btn-sm btn-icon btn-text-secondary" aria-label="Editar {{ $club->team->name }}">
                                    <i class="bx bx-edit-alt"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Nenhum cliente encontrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($clubs->hasPages())
            <div class="card-footer">{{ $clubs->links() }}</div>
        @endif
    </div>
@endsection

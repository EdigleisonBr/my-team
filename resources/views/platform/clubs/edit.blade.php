{{-- Editar cliente: assinatura, suspensão, convites e administradores (seção 6.4) --}}
@extends('layouts.platform')

@section('title', $club->team->name)

@section('content')
    @php($subscription = $club->subscriptionStatus())

    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <a href="{{ route('platform.clubs.index') }}" class="btn btn-icon btn-outline-secondary" aria-label="Voltar para clientes"><i class="bx bx-arrow-back"></i></a>
            <x-shield :team="$club->team" :size="48" />
            <div class="flex-grow-1">
                <h4 class="mb-0">{{ $club->team->name }}</h4>
                <small class="text-muted">
                    {{ $club->team->reference ?? 'Sem referência' }} · endereço público
                    <a href="{{ route('club.show', $club) }}" target="_blank" rel="noopener">/{{ $club->slug }}</a>
                </small>
            </div>
            <span class="badge {{ $subscription->badge() }} fs-6">{{ $subscription->label() }}</span>
            @unless ($club->isOnboarded())
                <span class="badge bg-label-info fs-6">Primeiro acesso pendente</span>
            @endunless
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">Assinatura</h5></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('platform.clubs.update', $club) }}" class="mb-4" novalidate>
                        @csrf
                        @method('PUT')
                        <label class="form-label" for="active_until">Ativo até</label>
                        <div class="d-flex gap-2">
                            <input type="date" id="active_until" name="active_until"
                                value="{{ old('active_until', $club->active_until->toDateString()) }}"
                                class="form-control @error('active_until') is-invalid @enderror" required>
                            <button type="submit" class="btn btn-primary">Salvar</button>
                        </div>
                        @error('active_until')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @else
                            <div class="form-text">A cobrança é feita fora do sistema. Atualize a data após o pagamento.</div>
                        @enderror
                    </form>

                    @if ($club->suspended_at)
                        <div class="alert alert-secondary small mb-3">
                            <i class="bx bx-pause-circle me-1"></i>Suspenso em {{ $club->suspended_at->format('d/m/Y \à\s H:i') }}.
                        </div>
                        <form method="POST" action="{{ route('platform.clubs.reactivate', $club) }}">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="btn btn-success w-100"><i class="bx bx-play-circle me-1"></i>Retirar suspensão</button>
                        </form>
                    @else
                        <button type="button" class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#suspend-modal">
                            <i class="bx bx-pause-circle me-1"></i>Suspender acesso
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">Administradores</h5></div>
                <ul class="list-group list-group-flush">
                    @foreach ($club->users as $user)
                        <li class="list-group-item d-flex flex-wrap align-items-center gap-3 py-3">
                            <div class="avatar"><span class="avatar-initial rounded-circle bg-label-primary">{{ $user->initials() }}</span></div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold">{{ $user->name }}</div>
                                <div class="small text-muted text-truncate">{{ $user->email }}</div>
                                @if ($user->hasPendingInvitation())
                                    <span class="badge bg-label-warning mt-1">Convite pendente · enviado em {{ $user->invited_at?->format('d/m/Y H:i') ?? '—' }}</span>
                                @else
                                    <span class="badge bg-label-success mt-1">Ativo · último acesso {{ $user->last_login_at?->format('d/m/Y H:i') ?? 'ainda não entrou' }}</span>
                                @endif
                            </div>
                            @if ($user->hasPendingInvitation())
                                <form method="POST" action="{{ route('platform.clubs.invite', $club) }}">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $user->id }}">
                                    <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bx bx-send me-1"></i>Reenviar convite</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <div class="card-body border-top">
                    <h6 class="mb-3">Adicionar outro administrador</h6>
                    <form method="POST" action="{{ route('platform.clubs.admins.store', $club) }}" class="row g-2" novalidate>
                        @csrf
                        <div class="col-md-4">
                            <label class="form-label" for="admin_name">Nome</label>
                            <input id="admin_name" name="name" value="{{ old('name') }}" maxlength="120"
                                class="form-control @error('name') is-invalid @enderror" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="admin_email">E-mail</label>
                            <input type="email" id="admin_email" name="email" value="{{ old('email') }}"
                                class="form-control @error('email') is-invalid @enderror" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">Convidar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Confirmação de suspensão (ações destrutivas sempre em modal) --}}
    <div class="modal fade" id="suspend-modal" tabindex="-1" aria-labelledby="suspend-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center p-4">
                    <i class="bx bx-pause-circle text-danger" style="font-size: 2.5rem" aria-hidden="true"></i>
                    <h5 class="mt-2" id="suspend-title">Suspender {{ $club->team->name }}?</h5>
                    <p class="text-muted mb-0">O admin e a página pública ficam bloqueados. Nenhum dado é apagado.</p>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <form method="POST" action="{{ route('platform.clubs.suspend', $club) }}">
                        @csrf
                        @method('PUT')
                        <button type="submit" class="btn btn-danger">Suspender</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

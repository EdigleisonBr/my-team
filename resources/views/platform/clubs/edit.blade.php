{{-- Editar cliente: assinatura, suspensão e administradores, com convite e nova senha pelo WhatsApp (seção 6.4) --}}
@extends('layouts.platform')

@section('title', $club->team->name)

@push('scripts')
    @vite('resources/js/platform/clubs.js')
@endpush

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
                <div class="card-header">
                    <h5 class="mb-0">Administradores</h5>
                    <small class="text-muted">Entram com o celular. O convite e o link de nova senha vão pelo seu WhatsApp.</small>
                </div>
                <ul class="list-group list-group-flush">
                    @foreach ($club->users as $user)
                        @php($link = $links[$user->id])
                        @php($pending = $user->hasPendingInvitation())
                        @php($justCreated = session('send_link_to') === $user->id)
                        <li class="list-group-item py-3 @if ($justCreated) admin-highlight @endif">
                            <div class="d-flex flex-wrap align-items-center gap-3">
                                <div class="avatar"><span class="avatar-initial rounded-circle bg-label-primary">{{ $user->initials() }}</span></div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-semibold">{{ $user->name }}</div>
                                    <div class="small text-muted text-break">
                                        {{ $user->phoneDisplay() ?? 'Sem celular' }}@if ($user->email) · {{ $user->email }}@endif
                                    </div>
                                    @if ($pending)
                                        <span class="badge bg-label-warning mt-1">Convite ainda não usado</span>
                                    @else
                                        <span class="badge bg-label-success mt-1">Ativo · último acesso {{ $user->last_login_at?->format('d/m/Y H:i') ?? 'ainda não entrou' }}</span>
                                    @endif
                                </div>
                                @if ($club->users->count() > 1)
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-remove-admin
                                        data-url="{{ route('platform.clubs.admins.destroy', [$club, $user]) }}" data-name="{{ $user->name }}">
                                        <i class="bx bx-user-x me-1"></i>Remover acesso
                                    </button>
                                @endif
                            </div>

                            <div class="mt-3">
                                @if ($link)
                                    <div class="d-flex flex-wrap gap-2">
                                        @if ($user->phone)
                                            @php($text = $pending ? \App\Support\WhatsApp::invitationText($user->name, $club->team->name, $link) : \App\Support\WhatsApp::newPasswordText($user->name, $link))
                                            <a href="{{ \App\Support\WhatsApp::link($user->phone, $text) }}" target="_blank" rel="noopener"
                                                class="btn btn-whatsapp flex-grow-1 flex-sm-grow-0">
                                                <i class="bx bxl-whatsapp me-1"></i>{{ $pending ? 'Enviar convite pelo WhatsApp' : 'Enviar link de nova senha pelo WhatsApp' }}
                                            </a>
                                        @endif
                                        <button type="button" class="btn btn-outline-secondary" data-copy="{{ $link }}">
                                            <i class="bx bx-copy me-1"></i><span data-copy-label>Copiar link</span>
                                        </button>
                                    </div>
                                    <div class="form-text">
                                        {{ $pending ? 'Link do convite' : 'Link de nova senha' }} válido até {{ $user->invited_at->copy()->addDays(\App\Services\InvitationService::VALID_DAYS)->format('d/m/Y') }}. Vale uma vez só.
                                    </div>
                                @else
                                    <form method="POST" action="{{ route('platform.clubs.invite', $club) }}">
                                        @csrf
                                        <input type="hidden" name="user_id" value="{{ $user->id }}">
                                        @if ($pending)
                                            <span class="small text-muted me-2">O link do convite venceu.</span>
                                            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bx bx-refresh me-1"></i>Gerar novo convite</button>
                                        @else
                                            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bx bx-key me-1"></i>Criar link de nova senha</button>
                                            <span class="small text-muted ms-1">Para quando ele esquecer a senha.</span>
                                        @endif
                                    </form>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="card-body border-top">
                    <h6 class="mb-3">Adicionar outro administrador</h6>
                    <form method="POST" action="{{ route('platform.clubs.admins.store', $club) }}" class="row g-2" novalidate>
                        @csrf
                        <div class="col-md-6">
                            <label class="form-label" for="admin_name">Nome</label>
                            <input id="admin_name" name="name" value="{{ old('name') }}" maxlength="120"
                                class="form-control @error('name') is-invalid @enderror" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="admin_phone">Celular / WhatsApp</label>
                            <input type="tel" id="admin_phone" name="phone" value="{{ \App\Support\PhoneNumber::forInput(old('phone')) }}" inputmode="tel"
                                autocomplete="off" placeholder="(16) 99999-9999" data-phone
                                class="form-control @error('phone') is-invalid @enderror" required>
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-8">
                            <label class="form-label" for="admin_email">E-mail <span class="text-muted">(opcional)</span></label>
                            <input type="email" id="admin_email" name="email" value="{{ old('email') }}" autocomplete="off"
                                class="form-control @error('email') is-invalid @enderror">
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">Adicionar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Confirmação de remover acesso de um administrador --}}
    <div class="modal fade" id="remove-admin-modal" tabindex="-1" aria-labelledby="remove-admin-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center p-4">
                    <i class="bx bx-user-x text-danger" style="font-size: 2.5rem" aria-hidden="true"></i>
                    <h5 class="mt-2" id="remove-admin-title">Remover o acesso de <span data-remove-name></span>?</h5>
                    <p class="text-muted mb-0">Ele sai do sistema na hora e não consegue mais entrar. Os jogos e gols lançados continuam no time.</p>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <form method="POST" data-remove-form>
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Remover acesso</button>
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

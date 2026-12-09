{{-- Campeonatos (seção 6.3.8): lista com partidas, endereço público e situação --}}
@extends('layouts.admin')

@section('title', 'Campeonatos')
@section('inline-errors', '1') {{-- o modal reabre com o erro ao lado do campo --}}

@push('scripts')
    @vite('resources/js/admin/competitions.js')
@endpush

@php
    // Endereço público sem o "https://", como aparece para o usuário
    $publicBase = preg_replace('#^https?://#', '', url($club->slug)).'/';

    // Depois de um erro de validação o modal reabre no mesmo modo (novo ou renomear)
    $editingId = old('competition_id');
    $formAction = $editingId ? route('admin.competitions.update', $editingId) : route('admin.competitions.store');
@endphp

@section('content')
    <div class="card">
        <div class="card-header d-flex gap-2 gap-md-3 align-items-center">
            <h5 class="mb-0 flex-grow-1 text-nowrap">Campeonatos <span class="badge bg-label-primary ms-1">{{ $competitions->count() }}</span></h5>
            <button type="button" class="btn btn-primary btn-mobile-sm text-nowrap" data-competition-new><i class="bx bx-plus me-1"></i>Novo campeonato</button>
        </div>

        @if ($competitions->isEmpty())
            <div class="card-body text-center py-5 border-top">
                <i class="bx bx-trophy text-muted" style="font-size: 3rem" aria-hidden="true"></i>
                <p class="mt-2 mb-3 text-muted">Nenhum campeonato. Toda partida pertence a um campeonato.</p>
                <button type="button" class="btn btn-primary" data-competition-new><i class="bx bx-plus me-1"></i>Criar campeonato</button>
            </div>
        @else
            <ul class="list-group list-group-flush">
                @foreach ($competitions as $competition)
                    <li class="list-group-item d-flex align-items-center gap-3 py-3">
                        <i class="bx bx-trophy fs-3 {{ $competition->isOngoing() ? 'text-warning' : 'text-muted' }}" aria-hidden="true"></i>
                        <div class="flex-grow-1 min-w-0">
                            <b class="d-block text-break">{{ $competition->name }}</b>
                            <div class="small text-muted text-break">
                                {{ $competition->matches_count }} {{ $competition->matches_count === 1 ? 'partida' : 'partidas' }}
                                · {{ $publicBase.$competition->slug }}
                            </div>
                            {{-- No celular a situação fica embaixo do nome, para o nome não ser cortado --}}
                            <span class="badge {{ $competition->status->badge() }} mt-1 d-sm-none">{{ $competition->status->label() }}</span>
                        </div>
                        <span class="badge {{ $competition->status->badge() }} d-none d-sm-inline-block">{{ $competition->status->label() }}</span>
                        <div class="dropdown">
                            <button type="button" class="btn btn-icon btn-sm btn-text-secondary" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Ações de {{ $competition->name }}">
                                <i class="bx bx-dots-vertical-rounded"></i>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end">
                                <button type="button" class="dropdown-item" data-competition-edit
                                    data-url="{{ route('admin.competitions.update', $competition) }}"
                                    data-id="{{ $competition->id }}" data-name="{{ $competition->name }}" data-ongoing="{{ $competition->isOngoing() ? 1 : 0 }}">
                                    <i class="bx bx-edit-alt me-1"></i>Renomear
                                </button>
                                <form method="POST" action="{{ route('admin.competitions.status', $competition) }}">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" class="dropdown-item">
                                        <i class="bx bx-flag me-1"></i>{{ $competition->isOngoing() ? 'Encerrar' : 'Reabrir' }}
                                    </button>
                                </form>
                                <div class="dropdown-divider"></div>
                                @if ($competition->matches_count > 0)
                                    <span class="dropdown-item disabled text-wrap" style="max-width: 230px">
                                        <i class="bx bx-trash me-1"></i>Excluir
                                        <small class="d-block">Tem partidas: só pode encerrar.</small>
                                    </span>
                                @else
                                    <button type="button" class="dropdown-item text-danger" data-competition-delete
                                        data-url="{{ route('admin.competitions.destroy', $competition) }}" data-name="{{ $competition->name }}">
                                        <i class="bx bx-trash me-1"></i>Excluir
                                    </button>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Modal de criar e renomear --}}
    <div class="modal fade" id="competition-form-modal" tabindex="-1" aria-labelledby="competition-form-title" aria-hidden="true"
        data-store-url="{{ route('admin.competitions.store') }}" @if ($errors->any()) data-open-on-load @endif>
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ $formAction }}" class="modal-content" novalidate data-competition-form>
                @csrf
                <input type="hidden" name="_method" value="PUT" @disabled(! $editingId) data-method>
                <input type="hidden" name="competition_id" value="{{ $editingId }}" data-field="id">

                <div class="modal-header">
                    <h5 class="modal-title" id="competition-form-title">{{ $editingId ? 'Renomear campeonato' : 'Novo campeonato' }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="competition-name">Nome</label>
                        <input id="competition-name" name="name" value="{{ old('name') }}" maxlength="80" required data-field="name"
                            placeholder="Ex.: Campeonato de Sábado {{ now()->year + 1 }}" class="form-control @error('name') is-invalid @enderror">
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">
                            Nome livre. Ele também vira o endereço: <span class="text-break" data-slug-preview data-base="{{ $publicBase }}">{{ $publicBase }}…</span>
                        </div>
                        <div class="form-text text-warning" data-rename-warning hidden>
                            <i class="bx bx-error me-1"></i>Ao trocar o nome, o endereço antigo deixa de funcionar.
                        </div>
                    </div>
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_ongoing" value="0">
                        <input class="form-check-input" type="checkbox" id="competition-ongoing" name="is_ongoing" value="1" data-field="is_ongoing" @checked(old('is_ongoing', true))>
                        <label class="form-check-label" for="competition-ongoing">Em andamento</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i>Salvar</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Confirmação de exclusão (ações destrutivas sempre em modal) --}}
    <div class="modal fade" id="competition-delete-modal" tabindex="-1" aria-labelledby="competition-delete-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center p-4">
                    <i class="bx bx-trash text-danger" style="font-size: 2.5rem" aria-hidden="true"></i>
                    <h5 class="mt-2" id="competition-delete-title">Excluir <span data-delete-name></span>?</h5>
                    <p class="text-muted mb-0">Ele ainda não tem partidas. O endereço público dele deixa de existir.</p>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <form method="POST" action="" data-delete-form>
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Excluir</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

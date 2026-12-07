{{-- Adversários (seção 6.3.9): times enfrentados ou cadastrados pelo time, com a regra de edição RN-T05 --}}
@extends('layouts.admin')

@section('title', 'Adversários')
@section('inline-errors', '1') {{-- o modal de edição reabre com o erro ao lado do campo --}}

@push('scripts')
    @vite('resources/js/admin/opponents.js')
@endpush

@php
    $editingId = old('team_id');
@endphp

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap gap-3 align-items-center">
            <div class="flex-grow-1">
                <h5 class="mb-0">Adversários <span class="badge bg-label-primary ms-1">{{ $teams->count() }}</span></h5>
                <small class="text-muted">Times que o {{ $team->name }} já enfrentou ou cadastrou. O catálogo é compartilhado com todos os clientes.</small>
            </div>
            <button type="button" class="btn btn-outline-primary" data-opponent-new><i class="bx bx-plus me-1"></i>Novo adversário</button>
        </div>

        @if ($teams->isEmpty())
            <div class="card-body text-center py-5 border-top">
                <i class="bx bx-shield-quarter text-muted" style="font-size: 3rem" aria-hidden="true"></i>
                <p class="mt-2 mb-0 text-muted">Nenhum adversário ainda. Eles aparecem aqui ao lançar partidas, ou cadastre antes em "Novo adversário".</p>
            </div>
        @else
            <ul class="list-group list-group-flush">
                @foreach ($teams as $opponent)
                    @php
                        $canEdit = in_array($opponent->id, $editable, true);
                        $count = $games[$opponent->id] ?? 0;
                    @endphp
                    <li class="list-group-item d-flex align-items-center gap-3 py-3 {{ (int) request('created') === $opponent->id ? 'bg-lighter' : '' }}">
                        <x-shield :team="$opponent" :size="40" :lazy="true" />
                        <div class="flex-grow-1 min-w-0">
                            <b class="d-block text-break">{{ $opponent->name }}</b>
                            <div class="small text-muted">
                                {{ $opponent->reference ?? 'Sem referência' }}
                                · {{ $count === 0 ? 'nenhum jogo ainda' : $count.' '.($count === 1 ? 'jogo' : 'jogos').' contra' }}
                            </div>
                            <div class="mt-1">
                                @if ($canEdit)
                                    <span class="badge bg-label-primary">Criado por você</span>
                                @else
                                    <span class="badge bg-label-secondary"><i class="bx bx-lock-alt"></i> Catálogo (só leitura)</span>
                                @endif
                            </div>
                        </div>
                        @if ($canEdit)
                            <button type="button" class="btn btn-icon btn-sm btn-label-primary" aria-label="Editar {{ $opponent->name }}" data-opponent-edit
                                data-url="{{ route('admin.opponents.update', $opponent) }}" data-id="{{ $opponent->id }}"
                                data-name="{{ $opponent->name }}" data-reference="{{ $opponent->reference }}" data-has-shield="{{ $opponent->shield_path ? 1 : 0 }}">
                                <i class="bx bx-edit-alt"></i>
                            </button>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="card-footer small text-muted border-top">
                <i class="bx bx-info-circle me-1"></i>Você edita os adversários que cadastrou enquanto nenhum outro time do Meu Time jogar contra eles. Depois disso eles ficam só para leitura.
            </div>
        @endif
    </div>

    {{-- Edição: nome, referência e escudo --}}
    <div class="modal fade" id="opponent-edit-modal" tabindex="-1" aria-labelledby="opponent-edit-title" aria-hidden="true" @if ($errors->any()) data-open-on-load @endif>
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ $editingId ? route('admin.opponents.update', $editingId) : '' }}" enctype="multipart/form-data"
                class="modal-content" novalidate data-opponent-form>
                @csrf
                @method('PUT')
                <input type="hidden" name="team_id" value="{{ $editingId }}" data-field="id">

                <div class="modal-header">
                    <h5 class="modal-title" id="opponent-edit-title">Editar adversário</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="opponent-name">Nome do time</label>
                        <input id="opponent-name" name="name" value="{{ old('name') }}" maxlength="80" required data-field="name"
                            class="form-control @error('name') is-invalid @enderror">
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="opponent-reference">Referência <span class="text-muted">(opcional)</span></label>
                        <input id="opponent-reference" name="reference" value="{{ old('reference') }}" maxlength="80" data-field="reference"
                            placeholder="Ex.: bairro, cidade ou nome do dono" class="form-control @error('reference') is-invalid @enderror">
                        @error('reference')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @else
                            <div class="form-text">Ajuda a diferenciar times com o mesmo nome. Ex.: Juventude · Bairro Ipiranga.</div>
                        @enderror
                    </div>
                    <div class="mb-1">
                        <label class="form-label" for="opponent-shield">Escudo <span class="text-muted">(opcional)</span></label>
                        <input type="file" id="opponent-shield" name="shield" accept="image/png,image/jpeg,image/webp"
                            class="form-control @error('shield') is-invalid @enderror">
                        @error('shield')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @else
                            <div class="form-text">PNG, JPG ou WebP até 2 MB. Deixe vazio para manter o atual.</div>
                        @enderror
                    </div>
                    <div class="form-check mt-2" data-remove-shield-wrapper @if (! old('remove_shield')) hidden @endif>
                        <input class="form-check-input" type="checkbox" id="opponent-remove-shield" name="remove_shield" value="1" data-field="remove_shield" @checked(old('remove_shield'))>
                        <label class="form-check-label small" for="opponent-remove-shield">Remover escudo e usar o gerado</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i>Salvar</button>
                </div>
            </form>
        </div>
    </div>

    @include('admin.teams.partials.quick-create-modal')
@endsection

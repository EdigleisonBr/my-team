{{-- Partidas (seção 6.3.4): filtro por campeonato e situação, busca por adversário --}}
@extends('layouts.admin')

@section('title', 'Partidas')

@push('scripts')
    @vite('resources/js/admin/matches.js')
@endpush

@php
    $tabs = ['all' => 'Todas', 'played' => 'Realizadas', 'scheduled' => 'Agendadas', 'cancelled' => 'Canceladas'];
@endphp

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap gap-3 align-items-center">
            <h5 class="mb-0 flex-grow-1">Partidas <span class="badge bg-label-primary ms-1" data-match-count>{{ $matches->count() }}</span></h5>
            @if ($competitions->isNotEmpty())
                <form method="GET" action="{{ route('admin.matches.index') }}" data-competition-switch>
                    <input type="hidden" name="status" value="{{ $tab }}">
                    <select name="competition" class="form-select comp-switch" aria-label="Campeonato">
                        @foreach ($competitions as $option)
                            <option value="{{ $option->id }}" @selected($option->id === $competition?->id)>
                                {{ $option->name }}{{ $option->isOngoing() ? '' : ' (encerrado)' }}
                            </option>
                        @endforeach
                    </select>
                    <noscript><button class="btn btn-sm btn-outline-secondary mt-1">Ver</button></noscript>
                </form>
            @endif
            <a href="{{ route('admin.matches.create', array_filter(['competition' => $competition?->id])) }}" class="btn btn-primary">
                <i class="bx bx-plus me-1"></i>Nova partida
            </a>
        </div>

        @if ($competitions->isEmpty())
            <div class="card-body text-center py-5 border-top">
                <i class="bx bx-trophy text-muted" style="font-size: 3rem" aria-hidden="true"></i>
                <p class="mt-2 mb-3 text-muted">Toda partida pertence a um campeonato. Crie o primeiro para começar.</p>
                <a href="{{ route('admin.competitions.index') }}" class="btn btn-primary">Ir para Campeonatos</a>
            </div>
        @else
            <div class="px-4 pb-3 d-flex flex-wrap gap-2 align-items-center">
                <ul class="nav nav-pills">
                    @foreach ($tabs as $key => $label)
                        <li class="nav-item">
                            <a class="nav-link {{ $tab === $key ? 'active' : '' }}" @if ($tab === $key) aria-current="page" @endif
                                href="{{ route('admin.matches.index', ['competition' => $competition->id, 'status' => $key]) }}">{{ $label }}
                                <span class="badge rounded-pill {{ $tab === $key ? 'bg-white text-primary' : 'bg-label-secondary' }} ms-1">{{ $tabCounts[$key] }}</span></a>
                        </li>
                    @endforeach
                </ul>
                <div class="input-group input-group-merge ms-auto" style="max-width: 260px">
                    <span class="input-group-text"><i class="bx bx-search"></i></span>
                    <input type="search" class="form-control" placeholder="Buscar adversário" aria-label="Buscar adversário" data-match-search>
                </div>
            </div>

            <div class="border-top">
                @forelse ($matches as $match)
                    @include('admin.matches.partials.row', ['match' => $match])
                @empty
                    <p class="text-center text-muted p-4 mb-0">Nenhuma partida {{ $tab === 'all' ? 'neste campeonato' : 'nesta aba' }}.</p>
                @endforelse
                @if ($matches->isNotEmpty())
                    <p class="text-center text-muted p-4 mb-0" data-match-empty hidden>Nenhuma partida contra esse adversário.</p>
                @endif
            </div>
        @endif
    </div>

    {{-- Texto pronto para o Instagram (RN-I01): editável antes de copiar --}}
    <div class="modal fade" id="instagram-modal" tabindex="-1" aria-labelledby="instagram-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="instagram-title"><i class="bx bxl-instagram me-1"></i>Texto para o Instagram</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <label class="visually-hidden" for="instagram-text">Texto</label>
                    <textarea id="instagram-text" class="form-control" rows="8" data-instagram-text></textarea>
                    <small class="text-muted">Os @ vêm do cadastro de cada atleta. Edite à vontade antes de copiar.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-instagram-copy><i class="bx bx-copy me-1"></i><span>Copiar texto</span></button>
                </div>
            </div>
        </div>
    </div>

    {{-- Confirmação de exclusão (RN-P06) --}}
    <div class="modal fade" id="match-delete-modal" tabindex="-1" aria-labelledby="match-delete-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center p-4">
                    <i class="bx bx-trash text-danger" style="font-size: 2.5rem" aria-hidden="true"></i>
                    <h5 class="mt-2" id="match-delete-title">Excluir partida?</h5>
                    <p class="text-muted mb-0"><span data-delete-description></span>. Os gols lançados nela também serão excluídos.</p>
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

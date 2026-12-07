{{-- Catálogo de times da plataforma (seção 6.4): busca, editar, excluir (RN-T06) e mesclar (RN-T07) --}}
@extends('layouts.platform')

@section('title', 'Catálogo de times')

@push('scripts')
    @vite('resources/js/platform/teams.js')
@endpush

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap gap-3 align-items-center">
            <div class="flex-grow-1">
                <h5 class="mb-0">Catálogo de times <span class="badge bg-label-primary ms-1">{{ $teams->total() }}</span></h5>
                <small class="text-muted">Times clientes e adversários, compartilhados por todos os clientes.</small>
            </div>
            <form method="GET" action="{{ route('platform.teams.index') }}" role="search" class="input-group input-group-merge" style="max-width: 300px">
                <span class="input-group-text"><i class="bx bx-search"></i></span>
                <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Buscar por nome ou referência" aria-label="Buscar por nome ou referência">
            </form>
            <a href="{{ route('platform.teams.create') }}" class="btn btn-primary"><i class="bx bx-plus me-1"></i>Novo time</a>
        </div>

        <div class="table-responsive border-top">
            <table class="table table-hover mb-0 table-compact-sm">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th class="d-none d-md-table-cell">Origem</th>
                        <th class="text-center">Jogos</th>
                        <th><span class="visually-hidden">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($teams as $team)
                        @php
                            $canDelete = auth()->user()->can('delete', $team);
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <x-shield :team="$team" :size="36" :lazy="true" />
                                    <div class="min-w-0">
                                        <a href="{{ route('platform.teams.edit', $team) }}" class="fw-semibold text-break">{{ $team->name }}</a>
                                        <div class="small text-muted text-break">{{ $team->reference ?? 'Sem referência' }}</div>
                                        <div class="d-md-none mt-1">@include('platform.teams.partials.kind')</div>
                                    </div>
                                </div>
                            </td>
                            <td class="d-none d-md-table-cell">@include('platform.teams.partials.kind')</td>
                            <td class="text-center">{{ $team->matches_as_opponent_count }}</td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button type="button" class="btn btn-icon btn-sm btn-text-secondary" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Ações de {{ $team->name }}">
                                        <i class="bx bx-dots-vertical-rounded"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        <a class="dropdown-item" href="{{ route('platform.teams.edit', $team) }}"><i class="bx bx-edit-alt me-1"></i>Editar</a>
                                        @unless ($team->club)
                                            <a class="dropdown-item" href="{{ route('platform.teams.merge', $team) }}"><i class="bx bx-git-merge me-1"></i>Mesclar com outro</a>
                                        @endunless
                                        @if ($canDelete)
                                            <button type="button" class="dropdown-item text-danger" data-team-delete
                                                data-url="{{ route('platform.teams.destroy', $team) }}" data-description="{{ $team->name }}{{ $team->reference ? ' · '.$team->reference : '' }}">
                                                <i class="bx bx-trash me-1"></i>Excluir
                                            </button>
                                        @else
                                            <span class="dropdown-item text-muted small" title="Times com partidas ou clientes não podem ser excluídos">
                                                <i class="bx bx-lock-alt me-1"></i>Excluir indisponível ({{ $team->club ? 'cliente' : 'tem partidas' }})
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted p-4">Nenhum time encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($teams->hasPages())
            <div class="card-footer border-top">{{ $teams->links() }}</div>
        @endif
    </div>

    {{-- Confirmação de exclusão (RN-T06) --}}
    <div class="modal fade" id="team-delete-modal" tabindex="-1" aria-labelledby="team-delete-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center p-4">
                    <i class="bx bx-trash text-danger" style="font-size: 2.5rem" aria-hidden="true"></i>
                    <h5 class="mt-2" id="team-delete-title">Excluir do catálogo?</h5>
                    <p class="text-muted mb-0" data-delete-description></p>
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

{{-- Mesclar duplicados (RN-T07): escolher o time que fica e confirmar quantas partidas serão movidas --}}
@extends('layouts.platform')

@section('title', 'Mesclar '.$team->name)

@section('content')
    <div class="mb-3">
        <a href="{{ route('platform.teams.index') }}" class="small"><i class="bx bx-chevron-left"></i>Catálogo de times</a>
    </div>

    <div class="card mb-4">
        <div class="card-body d-flex align-items-center gap-3">
            <x-shield :team="$team" :size="48" />
            <div class="min-w-0">
                <small class="text-muted text-uppercase">Time que sai</small>
                <h5 class="mb-0 text-break">{{ $team->name }}</h5>
                <div class="small text-muted">{{ $team->reference ?? 'Sem referência' }} · {{ $summary['matches'] }} {{ $summary['matches'] === 1 ? 'partida' : 'partidas' }}</div>
            </div>
        </div>
    </div>

    @if ($team->club)
        <div class="alert alert-warning">{{ $team->name }} é um time cliente e não pode sair na mesclagem. Abra o time duplicado e escolha este como o que fica.</div>
    @elseif (! $staying)
        <div class="card">
            <div class="card-header d-flex flex-wrap gap-3 align-items-center">
                <h5 class="mb-0 flex-grow-1">Qual time fica no lugar?</h5>
                <form method="GET" action="{{ route('platform.teams.merge', $team) }}" role="search" class="input-group input-group-merge" style="max-width: 300px">
                    <span class="input-group-text"><i class="bx bx-search"></i></span>
                    <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Buscar outro time" aria-label="Buscar o time que fica">
                </form>
            </div>
            <div class="list-group list-group-flush border-top">
                @if ($search === '' && $candidates->isNotEmpty())
                    <div class="list-group-item small text-muted">Times com nome parecido:</div>
                @endif
                @forelse ($candidates as $candidate)
                    <a href="{{ route('platform.teams.merge', [$team, 'into' => $candidate->id]) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                        <x-shield :team="$candidate" :size="36" :lazy="true" />
                        <div class="flex-grow-1 min-w-0">
                            <b class="text-break">{{ $candidate->name }}</b>
                            <div class="small text-muted">{{ $candidate->reference ?? 'Sem referência' }} · {{ $candidate->matches_as_opponent_count }} {{ $candidate->matches_as_opponent_count === 1 ? 'partida' : 'partidas' }}</div>
                        </div>
                        @if ($candidate->club)
                            <span class="badge bg-label-primary">Cliente</span>
                        @endif
                        <i class="bx bx-chevron-right text-muted"></i>
                    </a>
                @empty
                    <div class="list-group-item text-muted">{{ $search === '' ? 'Nenhum time parecido. Busque pelo nome do time que fica.' : 'Nenhum time encontrado.' }}</div>
                @endforelse
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Confirmar mesclagem</h5></div>
            <div class="card-body">
                <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                    <div class="d-flex align-items-center gap-2"><x-shield :team="$team" :size="36" /><b>{{ $team->name }}</b><span class="text-muted small">{{ $team->reference }}</span></div>
                    <i class="bx bx-right-arrow-alt fs-3 text-muted" aria-hidden="true"></i>
                    <div class="d-flex align-items-center gap-2"><x-shield :team="$staying" :size="36" /><b>{{ $staying->name }}</b><span class="text-muted small">{{ $staying->reference }}</span></div>
                </div>

                @if ($problem)
                    <div class="alert alert-danger">{{ $problem }}</div>
                @else
                    <ul class="mb-4">
                        <li><b>{{ $summary['matches'] }} {{ $summary['matches'] === 1 ? 'partida' : 'partidas' }}</b>
                            @if ($summary['clubs'] > 0) de {{ $summary['clubs'] }} {{ $summary['clubs'] === 1 ? 'cliente' : 'clientes' }} @endif
                            {{ $summary['matches'] === 1 ? 'passa' : 'passam' }} a ser contra <b>{{ $staying->name }}</b>.</li>
                        <li><b>{{ $team->name }}</b> é excluído do catálogo.</li>
                        @if (! $staying->shield_path && $team->shield_path)
                            <li>{{ $staying->name }} fica com o escudo de {{ $team->name }}.</li>
                        @endif
                    </ul>
                    <p class="small text-muted">Não dá para desfazer.</p>
                @endif

                <div class="d-flex gap-2">
                    <a href="{{ route('platform.teams.merge', $team) }}" class="btn btn-outline-secondary">Escolher outro</a>
                    @unless ($problem)
                        <form method="POST" action="{{ route('platform.teams.merge.store', $team) }}">
                            @csrf
                            <input type="hidden" name="into" value="{{ $staying->id }}">
                            <button type="submit" class="btn btn-danger"><i class="bx bx-git-merge me-1"></i>Mesclar</button>
                        </form>
                    @endunless
                </div>
            </div>
        </div>
    @endif
@endsection

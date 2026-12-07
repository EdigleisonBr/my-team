{{-- Painel (seção 6.3.3): pendências, próximo jogo, números do campeonato, últimas partidas e artilharia --}}
@extends('layouts.admin')

@section('title', 'Painel')

@push('scripts')
    @vite('resources/js/admin/matches.js')
@endpush

@php
    $statusBadges = ['walkover' => 'bg-label-warning'];
@endphp

@section('content')
    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
        <div class="flex-grow-1">
            <h4 class="mb-0">Olá, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }} 👋</h4>
            <small class="text-muted">Hoje é {{ now()->translatedFormat('l, d \d\e F') }}</small>
        </div>
        @if ($competitions->isNotEmpty())
            <form method="GET" action="{{ route('admin.dashboard') }}" data-competition-switch>
                <select name="competition" class="form-select comp-switch" aria-label="Campeonato">
                    @foreach ($competitions as $option)
                        <option value="{{ $option->id }}" @selected($option->id === $competition?->id)>
                            {{ $option->name }}{{ $option->isOngoing() ? '' : ' (encerrado)' }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
        <a href="{{ route('admin.matches.create', array_filter(['competition' => $competition?->id])) }}" class="btn btn-primary"><i class="bx bx-plus me-1"></i>Nova partida</a>
    </div>

    <div class="row g-3 mb-4">
        {{-- Pendências: gols sem dono e jogos agendados que já passaram --}}
        <div class="col-lg-7">
            <div class="card h-100 {{ $pending->isNotEmpty() ? 'border border-warning' : '' }}">
                <div class="card-header d-flex align-items-center pb-2">
                    @if ($pending->isNotEmpty())
                        <i class="bx bx-error-circle text-warning me-2 fs-4" aria-hidden="true"></i>
                    @else
                        <i class="bx bx-check-circle text-success me-2 fs-4" aria-hidden="true"></i>
                    @endif
                    <h5 class="mb-0">Pendências</h5>
                </div>
                <div class="card-body">
                    @forelse ($pending as $match)
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                            <div class="flex-grow-1 min-w-0">
                                <b class="text-break">{{ $match->title($team) }}</b>
                                <span class="text-muted">· {{ $match->played_on->format('d/m') }}@if ($match->scoreText()) · {{ $match->scoreText() }}@endif</span>
                                @if ($match->countsInStats())
                                    @php $missing = $match->pendingGoals(); @endphp
                                    <div class="small text-warning">Falta{{ $missing > 1 ? 'm' : '' }} atribuir {{ $missing }} {{ $missing > 1 ? 'gols' : 'gol' }} · {{ $match->competition->name }}</div>
                                @else
                                    <div class="small text-warning">Jogo agendado que já passou · {{ $match->competition->name }}</div>
                                @endif
                            </div>
                            @if ($match->countsInStats())
                                <a class="btn btn-sm btn-warning" href="{{ route('admin.matches.goals.edit', $match) }}"><i class="bx bx-football me-1"></i>Lançar gols</a>
                            @else
                                <a class="btn btn-sm btn-outline-warning" href="{{ route('admin.matches.edit', $match) }}"><i class="bx bx-edit-alt me-1"></i>Lançar resultado</a>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted mb-0">Nenhuma pendência. Todos os gols estão atribuídos e não há jogo passado sem resultado.</p>
                    @endforelse
                    @if ($pending->isNotEmpty())
                        <div class="small text-muted"><i class="bx bx-info-circle"></i> Gols sem autor contam no placar, mas não entram na artilharia.</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Próximo jogo do campeonato (RN-E03) --}}
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase">Próximo jogo</small>
                    @if ($next = $stats?->nextMatch)
                        <div class="d-flex align-items-center gap-3 my-3">
                            <x-shield :team="$next->opponent" :size="48" />
                            <div class="min-w-0">
                                <h5 class="mb-0 text-break">{{ $next->title($team) }}</h5>
                                <small class="text-muted">
                                    {{ $next->played_on->translatedFormat('D, d/m') }}@if ($next->kickoff_at) às {{ substr($next->kickoff_at, 0, 5) }}@endif
                                    · {{ $next->venue->label() }}
                                </small>
                            </div>
                        </div>
                        <a href="{{ route('admin.matches.edit', $next) }}" class="btn btn-sm btn-outline-primary w-100">
                            {{ $next->played_on->isToday() ? 'Lançar resultado' : 'Ver partida' }}
                        </a>
                    @else
                        <p class="text-muted my-3">Nenhum jogo agendado neste campeonato.</p>
                        <a href="{{ route('admin.matches.create', array_filter(['competition' => $competition?->id])) }}" class="btn btn-sm btn-outline-primary w-100">Agendar partida</a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($stats)
        {{-- Números do campeonato (seção 5.8) --}}
        @php
            $kpis = [
                ['Jogos', $stats->played, ''],
                ['Vitórias', $stats->wins, 'text-success'],
                ['Empates', $stats->draws, 'text-secondary'],
                ['Derrotas', $stats->losses, 'text-danger'],
                ['Gols feitos / sofridos', $stats->goalsFor.' / '.$stats->goalsAgainst, ''],
                ['Aproveitamento', $stats->successRateText(), 'text-primary'],
            ];
        @endphp
        <div class="row g-3 mb-4">
            @foreach ($kpis as [$label, $value, $class])
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="kpi">
                        <div class="v {{ $class }}">{{ $value }}</div>
                        <div class="l">{{ $label }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Últimas partidas</h5>
                        <a href="{{ route('admin.matches.index', ['competition' => $competition->id]) }}" class="small">Ver todas</a>
                    </div>
                    @forelse ($lastMatches as $match)
                        <div class="match-row">
                            <div class="strip {{ $match->stripClass() }}" aria-hidden="true"></div>
                            <div class="info">
                                <div class="small text-muted">{{ $match->played_on->translatedFormat('D, d/m') }}</div>
                                <b class="text-break">{{ $match->title($team) }}</b>
                                @isset($statusBadges[$match->status->value])
                                    <span class="badge {{ $statusBadges[$match->status->value] }}">{{ $match->status->label() }}</span>
                                @endisset
                            </div>
                            <div class="acts"><span class="score-inline">{{ $match->scoreText() }}</span></div>
                        </div>
                    @empty
                        <div class="card-body text-muted">Nenhuma partida realizada neste campeonato ainda.</div>
                    @endforelse
                </div>
            </div>

            {{-- Artilharia (top 6), com empate dividindo a posição (RN-E01) --}}
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">Artilharia</h5></div>
                    <ul class="list-group list-group-flush">
                        @forelse ($ranking as $scorer)
                            <li class="list-group-item d-flex align-items-center">
                                <span class="text-muted me-3" style="width: 28px">{{ $scorer->position }}º</span>
                                <span class="flex-grow-1 fw-semibold text-break">{{ $scorer->nickname }}</span>
                                <span class="badge bg-label-primary">{{ $scorer->goals }}</span>
                            </li>
                        @empty
                            <li class="list-group-item text-muted">Nenhum gol de atleta lançado neste campeonato.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-warning">
            Nenhum campeonato cadastrado. <a href="{{ route('admin.competitions.index') }}">Crie um campeonato</a> para começar a lançar partidas.
        </div>
    @endif

    {{-- Aniversariantes do mês (RN-E04): só ativos, não depende do campeonato --}}
    <div class="card">
        <div class="card-header"><h5 class="mb-0">Aniversariantes de {{ now()->translatedFormat('F') }}</h5></div>
        <div class="card-body">
            @if ($birthdays->isEmpty())
                <p class="text-muted mb-0">Ninguém faz aniversário este mês, ou as datas de nascimento ainda não foram preenchidas em Atletas.</p>
            @else
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($birthdays as $athlete)
                        @php $today = $athlete->hasBirthdayOn(today()); @endphp
                        <span class="badge {{ $today ? 'bg-primary' : 'bg-label-primary' }} fs-6 fw-semibold">
                            {{ $athlete->birth_date->format('d/m') }} · {{ $athlete->nickname }}@if ($today) 🎂 hoje @endif
                        </span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection

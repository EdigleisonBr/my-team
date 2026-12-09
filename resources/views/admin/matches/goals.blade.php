{{-- Gols da partida (seção 6.3.6): distribui o placar entre os atletas --}}
@extends('layouts.admin')

@section('title', 'Gols da partida')
@section('inline-errors', '1') {{-- erros do salvamento aparecem no aviso acima das listas --}}

@push('scripts')
    @vite('resources/js/admin/match-goals.js')
@endpush

@php
    $home = $match->venue === \App\Enums\Venue::Home;
    $oldConceded = old('conceded', []);
    // Depois de um erro, quem foi incluído em "Outro atleta foi para o gol" continua na lista
    $keepers = $keepers->concat($otherAthletes->filter(fn ($athlete) => (int) ($oldConceded[$athlete->id] ?? 0) > 0));
    $otherAthletes = $otherAthletes->reject(fn ($athlete) => $keepers->contains('id', $athlete->id));
@endphp

@section('content')
    <div class="row justify-content-center">
        <div class="col-xl-8">
            <div class="card mb-3">
                <div class="card-body d-flex align-items-center gap-3 flex-wrap goals-head">
                    <a href="{{ route('admin.matches.index', ['competition' => $match->competition_id]) }}" class="btn btn-icon btn-outline-secondary" aria-label="Voltar para partidas">
                        <i class="bx bx-arrow-back"></i>
                    </a>
                    <div class="flex-grow-1 min-w-0 goals-head-info">
                        <small class="text-muted">{{ $match->played_on->translatedFormat('D, d/m/Y') }} · {{ $match->competition->name }}</small>
                        <div class="d-flex align-items-center flex-wrap gap-2 mt-1">
                            <x-shield :team="$home ? $team : $match->opponent" :size="30" />
                            <b>{{ $home ? $team->name : $match->opponent->name }}</b>
                            <span class="fs-4 fw-bold mx-1">{{ $match->scoreText() }}</span>
                            <b>{{ $home ? $match->opponent->name : $team->name }}</b>
                            <x-shield :team="$home ? $match->opponent : $team" :size="30" />
                            @if ($match->status === \App\Enums\MatchStatus::Walkover)
                                <span class="badge bg-label-warning">W.O.</span>
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('admin.matches.edit', $match) }}" class="btn btn-sm btn-outline-primary goals-head-edit"><i class="bx bx-edit-alt me-1"></i>Editar placar</a>
                </div>
            </div>

            @error('goals')
                <div class="alert alert-danger"><i class="bx bx-error-circle me-1"></i>{{ $message }}</div>
            @enderror

            <form method="POST" action="{{ route('admin.matches.goals.update', $match) }}" data-goals-form>
                @csrf
                @method('PUT')

                {{-- Gols marcados: atletas, gol contra e convidado (RN-G01) --}}
                <div class="card mb-3 goal-section" id="quem-marcou" data-goal-group="for" data-max="{{ $match->goals_for }}">
                    <div class="card-header pb-2">
                        <div class="d-flex align-items-center">
                            <h5 class="mb-0 flex-grow-1"><i class="bx bx-football text-success me-1"></i>Quem marcou?</h5>
                            <span class="progress-label" data-progress-label></span>
                        </div>
                        <div class="progress mt-2" style="height: 8px" role="progressbar" aria-label="Gols marcados atribuídos">
                            <div class="progress-bar bg-success" data-progress-bar></div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($match->goals_for === 0)
                            <p class="text-muted mb-0">O time não marcou gols nesta partida.</p>
                        @else
                            <div class="input-group input-group-merge mb-2">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input type="search" class="form-control" placeholder="Filtrar atleta" aria-label="Filtrar atleta" data-player-filter>
                            </div>
                            <div data-player-list>
                                @foreach ($scorers as $athlete)
                                    @include('admin.matches.partials.goal-row', [
                                        'name' => "scored[{$athlete->id}]",
                                        'label' => $athlete->nickname,
                                        'initials' => $athlete->initials(),
                                        'value' => (int) old("scored.{$athlete->id}", $scored[$athlete->id] ?? 0),
                                        'note' => $athlete->is_active ? null : 'inativo',
                                    ])
                                @endforeach
                                @include('admin.matches.partials.goal-row', [
                                    'name' => 'own_goals', 'label' => 'Gol contra (do adversário)', 'icon' => 'bx-revision',
                                    'value' => (int) old('own_goals', $ownGoals), 'special' => true,
                                ])
                                @include('admin.matches.partials.goal-row', [
                                    'name' => 'guest_goals', 'label' => 'Convidado / não cadastrado', 'icon' => 'bx-user-plus',
                                    'value' => (int) old('guest_goals', $guestGoals), 'special' => true,
                                ])
                            </div>
                            @if ($scorers->isEmpty())
                                <p class="small text-muted mt-2 mb-0">Nenhum atleta ativo. <a href="{{ route('admin.athletes.index', ['new' => 1]) }}">Cadastre os atletas</a> para atribuir os gols a eles.</p>
                            @endif
                        @endif
                    </div>
                </div>

                {{-- Gols sofridos: goleiros primeiro (RN-G02) --}}
                <div class="card mb-3 goal-section" id="quem-sofreu" data-goal-group="against" data-max="{{ $match->goals_against }}">
                    <div class="card-header pb-2">
                        <div class="d-flex align-items-center">
                            <h5 class="mb-0 flex-grow-1"><i class="bx bx-shield-x text-danger me-1"></i>Quem sofreu os gols?</h5>
                            <span class="progress-label" data-progress-label></span>
                        </div>
                        <div class="progress mt-2" style="height: 8px" role="progressbar" aria-label="Gols sofridos atribuídos">
                            <div class="progress-bar bg-danger" data-progress-bar></div>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($match->goals_against === 0)
                            <p class="text-muted mb-0">O time não sofreu gols nesta partida.</p>
                        @else
                            {{-- RN-G05: com um único goleiro na lista, sugere atribuir todos a ele --}}
                            <div class="alert alert-primary py-2 d-flex align-items-center flex-wrap gap-2 small mb-2" data-keeper-suggestion hidden>
                                <i class="bx bx-bulb"></i>
                                <span class="flex-grow-1">Só um goleiro jogou?</span>
                                <button type="button" class="btn btn-sm btn-primary" data-keeper-suggestion-button></button>
                            </div>
                            <div data-player-list>
                                @foreach ($keepers as $athlete)
                                    @include('admin.matches.partials.goal-row', [
                                        'name' => "conceded[{$athlete->id}]",
                                        'label' => $athlete->nickname,
                                        'initials' => $athlete->initials(),
                                        'value' => (int) old("conceded.{$athlete->id}", $conceded[$athlete->id] ?? 0),
                                        'note' => $athlete->is_goalkeeper ? null : 'na linha',
                                    ])
                                @endforeach
                            </div>
                            @if ($keepers->isEmpty())
                                <p class="small text-muted mb-2" data-no-keepers>Nenhum atleta marcado como goleiro. Use o botão abaixo para escolher quem foi para o gol.</p>
                            @endif

                            @if ($otherAthletes->isNotEmpty())
                                <div class="d-flex flex-wrap align-items-center gap-2 mt-2" data-extra-keeper>
                                    <button type="button" class="btn btn-sm btn-text-primary" data-extra-keeper-toggle><i class="bx bx-plus"></i> Outro atleta foi para o gol</button>
                                    <div class="input-group input-group-sm" style="max-width: 320px" data-extra-keeper-picker hidden>
                                        <select class="form-select" aria-label="Atleta que foi para o gol" data-extra-keeper-select>
                                            @foreach ($otherAthletes as $athlete)
                                                <option value="{{ $athlete->id }}" data-initials="{{ $athlete->initials() }}">{{ $athlete->nickname }}</option>
                                            @endforeach
                                        </select>
                                        <button type="button" class="btn btn-primary" data-extra-keeper-add>Incluir</button>
                                    </div>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="save-bar rounded d-flex align-items-center gap-3 mb-3 goals-save">
                    {{-- Atalho entre os dois blocos; só faz sentido quando os dois têm gols para atribuir --}}
                    @if ($match->goals_for > 0 && $match->goals_against > 0)
                        <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-jump></button>
                    @endif
                    <div class="flex-grow-1 small" data-save-message role="status" aria-live="polite"></div>
                    <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i>Salvar</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modelo de linha para "Outro atleta foi para o gol" --}}
    <template data-keeper-template>
        @include('admin.matches.partials.goal-row', ['name' => 'conceded[__ID__]', 'label' => '__NAME__', 'initials' => '__INI__', 'value' => 0, 'note' => 'na linha'])
    </template>
@endsection

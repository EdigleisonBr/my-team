{{-- Nova e editar partida (seção 6.3.5) --}}
@extends('layouts.admin')

@section('title', $match->exists ? 'Editar partida' : 'Nova partida')

@push('scripts')
    @vite('resources/js/admin/match-form.js')
@endpush

@use('App\Enums\MatchStatus')
@use('App\Enums\Venue')

@php
    $venue = old('venue', $match->venue?->value);
    $status = old('status', $match->status?->value);
    $statusButtons = [
        MatchStatus::Scheduled->value => 'btn-outline-info',
        MatchStatus::Played->value => 'btn-outline-success',
        MatchStatus::Walkover->value => 'btn-outline-warning',
        MatchStatus::Cancelled->value => 'btn-outline-secondary',
    ];
    $kickoff = old('kickoff_at', $match->kickoff_at ? substr($match->kickoff_at, 0, 5) : null);
    $backUrl = route('admin.matches.index', array_filter(['competition' => $match->competition_id]));
@endphp

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            <div class="card">
                <div class="card-header d-flex align-items-center">
                    <h5 class="mb-0 flex-grow-1">{{ $match->exists ? 'Editar partida' : 'Nova partida' }}</h5>
                    <a href="{{ $backUrl }}" class="btn btn-sm btn-outline-secondary"><i class="bx bx-arrow-back me-1"></i>Voltar</a>
                </div>
                <div class="card-body">
                    @if ($competitions->isEmpty())
                        <div class="alert alert-warning mb-0">
                            @if ($hasCompetitions)
                                Todos os campeonatos estão encerrados. Para incluir partidas, <a href="{{ route('admin.competitions.index') }}">reabra um campeonato ou crie outro</a>.
                            @else
                                Toda partida pertence a um campeonato. <a href="{{ route('admin.competitions.index') }}">Crie um campeonato</a> antes de lançar partidas.
                            @endif
                        </div>
                    @else
                        <form method="POST" action="{{ $match->exists ? route('admin.matches.update', $match) : route('admin.matches.store') }}" novalidate data-match-form>
                            @csrf
                            @if ($match->exists)
                                @method('PUT')
                            @endif

                            <div class="mb-3">
                                <label class="form-label" for="competition_id">Campeonato</label>
                                <select id="competition_id" name="competition_id" class="form-select @error('competition_id') is-invalid @enderror">
                                    @foreach ($competitions as $competition)
                                        <option value="{{ $competition->id }}" @selected((int) old('competition_id', $match->competition_id) === $competition->id)>
                                            {{ $competition->name }}{{ $competition->isOngoing() ? '' : ' (encerrado)' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('competition_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @else
                                    <div class="form-text">
                                        @unless ($match->exists) Já vem com o último campeonato usado. @endunless
                                        <a href="{{ route('admin.competitions.index') }}">Criar campeonato</a>
                                    </div>
                                @enderror
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-6">
                                    <label class="form-label" for="played_on">Data</label>
                                    <input type="date" id="played_on" name="played_on" value="{{ old('played_on', $match->played_on?->format('Y-m-d')) }}" required
                                        class="form-control @error('played_on') is-invalid @enderror">
                                    @error('played_on')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-6">
                                    <label class="form-label" for="kickoff_at">Hora <span class="text-muted">(opcional)</span></label>
                                    <input type="time" id="kickoff_at" name="kickoff_at" value="{{ $kickoff }}"
                                        class="form-control @error('kickoff_at') is-invalid @enderror">
                                    @error('kickoff_at')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <fieldset class="mb-3">
                                <legend class="form-label">Mando</legend>
                                <div class="btn-group w-100" role="group">
                                    @foreach (Venue::cases() as $option)
                                        <input type="radio" class="btn-check" name="venue" id="venue-{{ $option->value }}" value="{{ $option->value }}" @checked($venue === $option->value)>
                                        <label class="btn btn-outline-primary" for="venue-{{ $option->value }}">
                                            @if ($option === Venue::Home)<i class="bx bx-home me-1"></i>@endif{{ $option->label() }}
                                        </label>
                                    @endforeach
                                </div>
                                @error('venue')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </fieldset>

                            {{-- Adversário: busca no catálogo ou cadastro rápido (RN-T04) --}}
                            <div class="mb-3">
                                <label class="form-label" for="opponent-search">Adversário</label>
                                <input type="hidden" name="opponent_team_id" value="{{ $opponent?->id }}" data-opponent-id>
                                <div class="picked" data-opponent-picked @unless ($opponent) hidden @endunless>
                                    @if ($opponent)
                                        <x-shield :team="$opponent" :size="28" />
                                        <div>
                                            <div class="fw-semibold">{{ $opponent->name }}</div>
                                            <small class="text-muted">{{ $opponent->reference ?? 'Sem referência' }}</small>
                                        </div>
                                    @endif
                                    <button type="button" class="btn btn-sm btn-text-secondary ms-auto" data-opponent-change>Trocar</button>
                                </div>
                                <div class="typeahead" data-opponent-search-box @if ($opponent) hidden @endif data-search-url="{{ route('admin.teams.search') }}">
                                    <div class="input-group input-group-merge">
                                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                                        <input id="opponent-search" class="form-control @error('opponent_team_id') is-invalid @enderror" placeholder="Digite o nome do adversário"
                                            autocomplete="off" role="combobox" aria-expanded="false" aria-controls="opponent-results" data-opponent-search>
                                    </div>
                                    <div class="results" id="opponent-results" role="listbox" hidden data-opponent-results></div>
                                </div>
                                @error('opponent_team_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <fieldset class="mb-3">
                                <legend class="form-label">Situação</legend>
                                <div class="btn-group w-100 flex-wrap status-group" role="group">
                                    @foreach (MatchStatus::cases() as $option)
                                        <input type="radio" class="btn-check" name="status" id="status-{{ $option->value }}" value="{{ $option->value }}"
                                            data-counts="{{ $option->countsInStats() ? 1 : 0 }}" data-label="{{ $option->label() }}" @checked($status === $option->value)>
                                        <label class="btn {{ $statusButtons[$option->value] }}" for="status-{{ $option->value }}">{{ $option->label() }}</label>
                                    @endforeach
                                </div>
                                @error('status')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </fieldset>

                            {{-- RN-P05: deixar de ser Realizada/W.O. remove os gols lançados --}}
                            @if ($assigned > 0)
                                <div class="alert alert-warning" data-remove-goals-warning hidden>
                                    <div class="mb-2"><i class="bx bx-error me-1"></i>Esta partida tem <b>{{ $assigned }} gol(s) lançado(s)</b>. Ao salvar como <b data-new-status></b>, eles serão removidos.</div>
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" id="confirm_remove_goals" name="confirm_remove_goals" value="1" @checked(old('confirm_remove_goals'))>
                                        <label class="form-check-label" for="confirm_remove_goals">Entendi, remover os gols e salvar</label>
                                    </div>
                                </div>
                            @endif

                            <div class="mb-4" data-score-box>
                                <span class="form-label d-block">Placar</span>
                                <div class="d-flex align-items-start gap-3 justify-content-center p-3 bg-lighter rounded">
                                    <div class="text-center">
                                        <label class="small d-block mb-1 fw-semibold" for="goals_for">{{ $team->name }}</label>
                                        <input type="number" id="goals_for" name="goals_for" min="0" max="99" inputmode="numeric"
                                            value="{{ old('goals_for', $match->goals_for ?? 0) }}"
                                            class="form-control text-center fs-4 fw-bold mx-auto @error('goals_for') is-invalid @enderror" style="width: 80px">
                                    </div>
                                    <span class="fs-3 text-muted mt-4">×</span>
                                    <div class="text-center">
                                        <label class="small d-block mb-1 fw-semibold" for="goals_against" data-opponent-label>{{ $opponent?->name ?? 'Adversário' }}</label>
                                        <input type="number" id="goals_against" name="goals_against" min="0" max="99" inputmode="numeric"
                                            value="{{ old('goals_against', $match->goals_against ?? 0) }}"
                                            class="form-control text-center fs-4 fw-bold mx-auto @error('goals_against') is-invalid @enderror" style="width: 80px">
                                    </div>
                                </div>
                                @if ($errors->hasAny(['goals_for', 'goals_against']))
                                    <div class="invalid-feedback d-block text-center">{{ $errors->first('goals_for') ?: $errors->first('goals_against') }}</div>
                                @else
                                    <div class="form-text text-center">Depois de salvar, você distribui os gols entre os atletas na tela de gols.</div>
                                @endif
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i>Salvar partida</button>
                                <a href="{{ $backUrl }}" class="btn btn-outline-secondary">Cancelar</a>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @include('admin.teams.partials.quick-create-modal')
@endsection

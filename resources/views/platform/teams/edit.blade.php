{{-- Edição de qualquer time do catálogo pela plataforma (RN-T05): nome, referência, escudo e cores --}}
@extends('layouts.platform')

@section('title', 'Editar '.$team->name)
@section('inline-errors', '1')

@push('scripts')
    @vite('resources/js/admin/club-form.js')
    @vite('resources/js/platform/teams.js')
@endpush

@section('content')
    <div class="mb-3">
        <a href="{{ route('platform.teams.index') }}" class="small"><i class="bx bx-chevron-left"></i>Catálogo de times</a>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <form method="POST" action="{{ route('platform.teams.update', $team) }}" enctype="multipart/form-data" novalidate data-club-form class="card">
                @csrf
                @method('PUT')
                <input type="hidden" name="colors_changed" value="{{ old('colors_changed', 0) }}" data-colors-changed>
                <div class="card-header d-flex flex-wrap gap-2 align-items-center">
                    <h5 class="mb-0 flex-grow-1">Editar time</h5>
                    @include('platform.teams.partials.kind')
                </div>
                <div class="card-body">
                    @if (! $team->primary_color)
                        <div class="alert alert-info small"><i class="bx bx-info-circle me-1"></i>Este time ainda não tem cores. Elas só são gravadas se você mexer nelas.</div>
                    @endif
                    @include('admin.club.partials.team-fields')
                </div>
                <div class="card-footer d-flex gap-2 justify-content-end">
                    <a href="{{ route('platform.teams.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i>Salvar</button>
                </div>
            </form>
        </div>

        <div class="col-xl-4">
            <div class="card">
                <div class="card-body">
                    <p class="mb-2"><b>{{ $team->matches_as_opponent_count }}</b> {{ $team->matches_as_opponent_count === 1 ? 'partida' : 'partidas' }} como adversário.</p>
                    @if ($team->club)
                        <p class="small text-muted mb-0">Time cliente: o próprio cliente também edita estes dados em "Dados do time".</p>
                    @else
                        <p class="small text-muted">Duplicado de outro time? Mescle para juntar as partidas em um só.</p>
                        <a href="{{ route('platform.teams.merge', $team) }}" class="btn btn-sm btn-outline-primary"><i class="bx bx-git-merge me-1"></i>Mesclar com outro</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

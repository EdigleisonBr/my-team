{{-- Cadastro de time no catálogo pela plataforma: mesmos campos da edição, com parecidos para evitar duplicados --}}
@extends('layouts.platform')

@section('title', 'Novo time')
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
            <form method="POST" action="{{ route('platform.teams.store') }}" enctype="multipart/form-data" novalidate data-club-form
                data-team-check="{{ route('platform.teams.check') }}" class="card">
                @csrf
                <input type="hidden" name="colors_changed" value="{{ old('colors_changed', 0) }}" data-colors-changed>
                <div class="card-header">
                    <h5 class="mb-0">Novo time</h5>
                    <small class="text-muted">Entra no catálogo compartilhado e já aparece na busca de adversários de todos os clientes.</small>
                </div>
                <div class="card-body">
                    <div class="alert alert-warning small" data-similar hidden>
                        <div class="fw-semibold mb-2"><i class="bx bx-error me-1"></i>Já existem times parecidos. Não é um destes?</div>
                        <div data-similar-list></div>
                    </div>
                    @include('admin.club.partials.team-fields')
                    <p class="small text-muted mt-3 mb-0">Sem cores escolhidas, o time usa o escudo gerado padrão.</p>
                </div>
                <div class="card-footer d-flex gap-2 justify-content-end">
                    <a href="{{ route('platform.teams.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary" data-team-submit><i class="bx bx-plus me-1"></i>Cadastrar</button>
                </div>
            </form>
        </div>
    </div>
@endsection

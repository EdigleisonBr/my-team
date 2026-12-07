{{-- Dados do time: os mesmos campos dos passos 1 a 3 do primeiro acesso (seção 6.3.10) --}}
@extends('layouts.admin')

@section('title', 'Dados do time')

@push('scripts')
    @vite('resources/js/admin/club-form.js')
@endpush

@section('content')
    <form method="POST" action="{{ route('admin.club.update') }}" enctype="multipart/form-data" novalidate data-club-form>
        @csrf
        @method('PUT')

        <div class="row g-4">
            <div class="col-xl-7">
                <div class="card h-100">
                    <div class="card-header"><h5 class="mb-0">Seu time</h5></div>
                    <div class="card-body">
                        @include('admin.club.partials.team-fields')
                    </div>
                </div>
            </div>

            <div class="col-xl-5">
                <div class="card mb-4">
                    <div class="card-header"><h5 class="mb-0">Responsável</h5></div>
                    <div class="card-body">
                        @include('admin.club.partials.responsible-fields')
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h5 class="mb-0">Endereço da página</h5></div>
                    <div class="card-body">
                        @include('admin.club.partials.slug-field')
                        <div class="alert alert-warning small mt-3 mb-0">
                            <i class="bx bx-error me-1"></i>Se trocar o endereço, o link antigo deixa de funcionar. Mande o novo no grupo do time.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary"><i class="bx bx-save me-1"></i>Salvar</button>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection

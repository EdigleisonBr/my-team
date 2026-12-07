{{-- Painel provisório da etapa E0: só valida o layout e o tema (o painel real entra na E8) --}}
@extends('layouts.admin')

@section('title', 'Painel')

@section('content')
    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
        <div class="flex-grow-1">
            <h4 class="mb-0">Olá, {{ auth()->user()->name }} 👋</h4>
            <small class="text-muted">Hoje é {{ now()->translatedFormat('l, d \d\e F \d\e Y') }}</small>
        </div>
        <button type="button" class="btn btn-primary" disabled><i class="bx bx-plus me-1"></i>Nova partida</button>
    </div>

    @include('partials.theme-preview')
@endsection

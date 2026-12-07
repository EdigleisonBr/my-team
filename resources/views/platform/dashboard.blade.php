{{-- Início provisório da plataforma na etapa E0 (Clientes e Catálogo entram na E1 e na E10) --}}
@extends('layouts.platform')

@section('title', 'Plataforma')

@section('content')
    <div class="mb-4">
        <h4 class="mb-0">Olá, {{ auth()->user()->name }} 👋</h4>
        <small class="text-muted">Hoje é {{ now()->translatedFormat('l, d \d\e F \d\e Y') }}</small>
    </div>

    @include('partials.theme-preview')
@endsection

{{-- Página do time provisória: o conteúdo completo (jogos, artilharia, aniversariantes) entra na etapa E9 --}}
@extends('layouts.public')

@section('title', $team->name.' · Meu Time')

@section('content')
    <header class="team-hero">
        <div class="wrap">
            <div class="brand">
                <x-shield :team="$team" :size="64" />
                <div>
                    <h1>{{ $team->name }}</h1>
                    @if ($team->reference)
                        <div class="city">{{ $team->reference }}</div>
                    @endif
                </div>
            </div>
        </div>
    </header>

    <main class="page">
        <section class="card-x text-center text-muted">Em breve: jogos, artilharia e aniversariantes do time.</section>
        <div class="footer-x">Página oficial do {{ $team->name }} · feito com <a href="{{ route('home') }}">Meu Time</a></div>
    </main>
@endsection

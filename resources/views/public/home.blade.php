{{-- Página inicial da plataforma (seção 6.2.2): busca entre os times clientes ativos, "Quero assinar" e "Já sou cliente" --}}
@extends('layouts.public')

@section('title', 'Meu Time · O placar do seu time amador')

@push('meta')
    <meta name="description" content="Jogos, gols, artilharia e aniversariantes do seu time amador em um link para compartilhar no grupo.">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Meu Time">
    <meta property="og:title" content="Meu Time · O placar do seu time amador">
    <meta property="og:description" content="Jogos, gols, artilharia e aniversariantes do seu time amador em um link para compartilhar no grupo.">
    <meta property="og:url" content="{{ route('home') }}">
@endpush

@push('scripts')
    @vite('resources/js/public/home.js')
@endpush

@section('content')
    <header class="team-hero home-hero">
        <div class="logo"><i class="bx bx-football bx-md" aria-hidden="true"></i> Meu Time</div>
        <h1>O placar do seu time,<br>sempre à mão.</h1>
        <p>Jogos, gols, artilharia e aniversariantes do seu time amador em um link para compartilhar no grupo.</p>
        @if ($clubs->isNotEmpty())
            <div class="search">
                <i class="bx bx-search" aria-hidden="true"></i>
                <input type="search" placeholder="Encontre seu time pelo nome ou bairro" aria-label="Buscar time" data-team-search autocomplete="off">
            </div>
        @endif
    </header>

    <main class="page">
        @if ($clubs->isNotEmpty())
            <section class="card-x">
                <h2 class="section-title"><i class="bx bx-shield-quarter" aria-hidden="true"></i> Times na plataforma</h2>
                <div class="grid-teams">
                    @foreach ($clubs as $club)
                        <a class="team-card" href="{{ route('club.show', $club) }}" data-team-card
                            data-search="{{ $club->team->name }} {{ $club->team->reference }}">
                            <x-shield :team="$club->team" :size="44" lazy />
                            <div class="min-w-0">
                                <b class="text-break">{{ $club->team->name }}</b>
                                @if ($club->team->reference)
                                    <small>{{ $club->team->reference }}</small>
                                @endif
                            </div>
                            <i class="bx bx-chevron-right ms-auto text-muted" aria-hidden="true"></i>
                        </a>
                    @endforeach
                </div>
                <p class="text-muted text-center my-3" data-team-empty hidden>Nenhum time encontrado.</p>
            </section>
        @endif

        <section class="cta">
            <h2 class="h5 mb-1">Quer o seu time aqui?</h2>
            <p class="text-muted mb-3">Fale com a gente e receba o acesso de administrador.</p>
            @if ($salesWhatsapp)
                <a class="btn btn-success" href="https://wa.me/{{ $salesWhatsapp }}?text={{ rawurlencode('Olá! Quero assinar o Meu Time para o meu time.') }}"
                    target="_blank" rel="noopener"><i class="bx bxl-whatsapp" aria-hidden="true"></i> Quero assinar</a>
            @endif
            <a class="btn btn-outline-primary ms-1" href="{{ route('login') }}">Já sou cliente</a>
        </section>
        <div class="footer-x">Meu Time · gestão de times de futebol amador</div>
    </main>
@endsection

{{-- Página inicial da plataforma (a busca e a lista de times clientes entram na etapa E9) --}}
@extends('layouts.public')

@section('title', 'Meu Time · O placar do seu time amador')

@section('content')
    <header class="team-hero home-hero">
        <div class="logo"><i class="bx bx-football bx-md"></i> Meu Time</div>
        <h1>O placar do seu time,<br>sempre à mão.</h1>
        <p>Jogos, gols, artilharia e aniversariantes do seu time amador em um link para compartilhar no grupo.</p>
    </header>

    <main class="page">
        <section class="cta">
            <h2 class="h5 mb-1">Quer o seu time aqui?</h2>
            <p class="text-muted mb-3">Fale com a gente e receba o acesso de administrador.</p>
            @if ($salesWhatsapp)
                <a class="btn btn-success" href="https://wa.me/{{ $salesWhatsapp }}?text={{ rawurlencode('Olá! Quero assinar o Meu Time para o meu time.') }}"
                    target="_blank" rel="noopener"><i class="bx bxl-whatsapp"></i> Quero assinar</a>
            @endif
            <a class="btn btn-outline-primary ms-1" href="{{ route('login') }}">Já sou cliente</a>
        </section>
        <div class="footer-x">Meu Time · gestão de times de futebol amador</div>
    </main>
@endsection

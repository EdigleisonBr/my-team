<!DOCTYPE html>
{{-- Passo 4 do primeiro acesso: links prontos para compartilhar --}}
@php
    $publicUrl = route('club.show', $club);
    $display = fn (string $url) => preg_replace('#^https?://#', '', $url);
    $whatsapp = 'https://wa.me/?text='.rawurlencode("Acompanhe os jogos do {$team->name}: {$publicUrl}");
    $athletesUrl = Route::has('admin.athletes.index') ? route('admin.athletes.index') : route('admin.dashboard');
@endphp
<html lang="pt-BR" class="light-style" dir="ltr" data-theme="theme-default" data-assets-path="{{ asset('assets/sneat') }}/">

<head>
    @section('title', 'Tudo pronto')
    @include('layouts.partials.sneat-head')
    @vite(['resources/css/admin.css'])
</head>

<body>
    <main class="container-xxl py-4" style="max-width: 640px">
        <div class="text-center mb-4">
            <h1 class="h4 mb-1"><i class="bx bx-football text-primary"></i> Bem-vindo ao Meu Time</h1>
            <p class="text-muted mb-0">Vamos deixar a página do seu time pronta em 4 passos.</p>
        </div>

        <ol class="wizard-steps list-unstyled" aria-label="Passos">
            @foreach (['Time', 'Responsável', 'Endereço', 'Pronto'] as $index => $label)
                <li class="s {{ $index < 3 ? 'done' : 'on' }}"><div class="b"></div>{{ $index + 1 }}. {{ $label }}</li>
            @endforeach
        </ol>

        <div class="card">
            <div class="card-body p-4 text-center">
                <i class="bx bx-party text-success" style="font-size: 3rem" aria-hidden="true"></i>
                <h2 class="h5 mt-2">Tudo pronto!</h2>
                <p class="text-muted">Criamos o campeonato <b>Amistosos {{ now()->year }}</b> para você já lançar jogos. Agora é cadastrar os atletas.</p>

                <div class="text-start border rounded p-3 mb-3">
                    <div class="small text-muted">Página pública (para jogadores e torcida)</div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="fw-bold flex-grow-1 text-break">{{ $display($publicUrl) }}</a>
                        <a class="btn btn-sm btn-success" href="{{ $whatsapp }}" target="_blank" rel="noopener"><i class="bx bxl-whatsapp"></i> Compartilhar</a>
                    </div>
                    <hr>
                    <div class="small text-muted">Área do administrador</div>
                    <a href="{{ route('admin.dashboard') }}" class="fw-bold text-break">{{ $display(route('admin.dashboard')) }}</a>
                </div>

                <a href="{{ $athletesUrl }}" class="btn btn-primary">Cadastrar atletas</a>
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Ir para o painel</a>
            </div>
        </div>
    </main>
</body>

</html>

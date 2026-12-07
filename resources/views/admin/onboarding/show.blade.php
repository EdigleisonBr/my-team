<!DOCTYPE html>
{{-- Passo a passo do primeiro acesso (seção 6.3.2): tela própria, sem o menu do admin --}}
@php
    // Com erro de validação, o passo a passo reabre no primeiro passo que tem erro
    $initialStep = match (true) {
        $errors->hasAny(['name', 'reference', 'shield', 'primary_color', 'secondary_color', 'tertiary_color']) => 1,
        $errors->hasAny(['responsible_name', 'responsible_phone']) => 2,
        $errors->has('slug') => 3,
        default => 1,
    };
@endphp
<html lang="pt-BR" class="light-style" dir="ltr" data-theme="theme-default" data-assets-path="{{ asset('assets/sneat') }}/">

<head>
    @section('title', 'Primeiro acesso')
    @include('layouts.partials.sneat-head')
    @vite(['resources/css/admin.css', 'resources/js/admin/club-form.js'])
</head>

<body>
    <main class="container-xxl py-4" style="max-width: 640px">
        <div class="text-center mb-4">
            <h1 class="h4 mb-1"><i class="bx bx-football text-primary"></i> Bem-vindo ao Meu Time</h1>
            <p class="text-muted mb-0">Vamos deixar a página do seu time pronta em 4 passos.</p>
        </div>

        <ol class="wizard-steps list-unstyled" data-wizard-steps aria-label="Passos">
            @foreach (['Time', 'Responsável', 'Endereço', 'Pronto'] as $index => $label)
                <li class="s" data-wizard-step-label="{{ $index + 1 }}"><div class="b"></div>{{ $index + 1 }}. {{ $label }}</li>
            @endforeach
        </ol>

        @if ($errors->any())
            <div class="alert alert-danger small" role="alert">Confira os campos destacados.</div>
        @endif

        <div class="card">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.onboarding.store') }}" enctype="multipart/form-data" novalidate
                    data-club-form data-wizard data-initial-step="{{ $initialStep }}">
                    @csrf

                    <section data-wizard-step="1" aria-labelledby="step-1-title">
                        <h2 class="h5" id="step-1-title">Seu time</h2>
                        @include('admin.club.partials.team-fields')
                    </section>

                    <section data-wizard-step="2" aria-labelledby="step-2-title" hidden>
                        <h2 class="h5" id="step-2-title">Responsável</h2>
                        @include('admin.club.partials.responsible-fields')
                    </section>

                    <section data-wizard-step="3" aria-labelledby="step-3-title" hidden>
                        <h2 class="h5" id="step-3-title">Endereço da página</h2>
                        <p class="text-muted">É o link que você vai mandar no grupo do time.</p>
                        @include('admin.club.partials.slug-field')
                    </section>

                    <div class="d-flex justify-content-between mt-4">
                        <button type="button" class="btn btn-outline-secondary" data-wizard-back>Voltar</button>
                        <button type="button" class="btn btn-primary" data-wizard-next>Continuar</button>
                        <button type="submit" class="btn btn-primary" data-wizard-submit hidden>Concluir</button>
                    </div>
                </form>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}" class="text-center mt-3">
            @csrf
            <button type="submit" class="btn btn-link btn-sm text-muted">Sair</button>
        </form>
    </main>
</body>

</html>

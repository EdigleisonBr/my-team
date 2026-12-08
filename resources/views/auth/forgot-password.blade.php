{{-- Esqueci a senha: pedir um link novo pelo WhatsApp (principal) ou receber por e-mail, para quem tem e-mail --}}
@extends('layouts.auth')

@section('title', 'Recuperar senha')

@php($salesWhatsapp = config('meutime.sales_whatsapp'))

@section('content')
    <h4 class="mb-1">Esqueceu a senha?</h4>

    @if ($salesWhatsapp)
        <div class="alert alert-info small mt-3">
            Sem problema! Chame a gente no WhatsApp que mandamos um <strong>link novo</strong> para você criar outra senha.
        </div>
        <a href="{{ \App\Support\WhatsApp::link($salesWhatsapp, 'Olá! Esqueci minha senha do Meu Time. Meu time é o: ') }}" target="_blank" rel="noopener"
            class="btn btn-whatsapp btn-lg d-grid w-100">
            <span><i class="bx bxl-whatsapp me-1"></i>Pedir link novo no WhatsApp</span>
        </a>

        <hr class="my-4">
        <p class="small text-muted mb-3">Tem e-mail cadastrado? Receba o link por e-mail:</p>
    @else
        <p class="mb-4 text-muted">Informe o seu e-mail e enviaremos um link para você criar uma nova senha.</p>
    @endif

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">E-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email"
                class="form-control @error('email') is-invalid @enderror" placeholder="seu@email.com" required>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <button type="submit" class="btn btn-outline-primary d-grid w-100">Enviar link por e-mail</button>
    </form>

    <p class="text-center mt-3 mb-0">
        <a href="{{ route('login') }}" class="d-inline-flex align-items-center small">
            <i class="bx bx-chevron-left"></i> Voltar para entrar
        </a>
    </p>
@endsection

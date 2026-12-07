@extends('layouts.auth')

@section('title', 'Recuperar senha')

@section('content')
    <h4 class="mb-1">Esqueceu a senha?</h4>
    <p class="mb-4 text-muted">Informe o seu e-mail e enviaremos um link para você criar uma nova senha.</p>

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">E-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username"
                class="form-control @error('email') is-invalid @enderror" placeholder="seu@email.com" required autofocus>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <button type="submit" class="btn btn-primary d-grid w-100">Enviar link</button>
    </form>

    <p class="text-center mt-3 mb-0">
        <a href="{{ route('login') }}" class="d-inline-flex align-items-center small">
            <i class="bx bx-chevron-left"></i> Voltar para o login
        </a>
    </p>
@endsection

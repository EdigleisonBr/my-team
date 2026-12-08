@extends('layouts.auth')

@section('title', 'Entrar')

@section('content')
    <h4 class="mb-1">Área do administrador</h4>
    <p class="mb-4 text-muted">Entre com o seu celular e a sua senha.</p>

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label class="form-label" for="login">Celular ou e-mail</label>
            <input type="text" id="login" name="login" value="{{ old('login') }}" autocomplete="username" autocapitalize="none" spellcheck="false"
                class="form-control @error('login') is-invalid @enderror" placeholder="(16) 99999-9999" required autofocus>
            @error('login')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="mb-3">
            <div class="d-flex justify-content-between">
                <label class="form-label" for="password">Senha</label>
                <a href="{{ route('password.request') }}"><small>Esqueci a senha</small></a>
            </div>
            @include('auth.partials.password-input', ['id' => 'password', 'name' => 'password', 'autocomplete' => 'current-password'])
            @error('password')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="mb-3 form-check">
            <input class="form-check-input" type="checkbox" id="remember" name="remember" @checked(old('remember'))>
            <label class="form-check-label" for="remember">Manter conectado</label>
        </div>
        <button type="submit" class="btn btn-primary d-grid w-100">Entrar</button>
    </form>

    <p class="text-center mt-3 mb-0 small text-muted">
        Ainda não é cliente? <a href="{{ route('home') }}">Conheça o Meu Time</a>
    </p>
@endsection

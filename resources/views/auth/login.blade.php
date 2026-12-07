@extends('layouts.auth')

@section('title', 'Entrar')

@section('content')
    <h4 class="mb-1">Área do administrador</h4>
    <p class="mb-4 text-muted">Entre para lançar jogos e gols do seu time.</p>

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">E-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="username"
                class="form-control @error('email') is-invalid @enderror" placeholder="seu@email.com" required autofocus>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="mb-3">
            <div class="d-flex justify-content-between">
                <label class="form-label" for="password">Senha</label>
                <a href="{{ route('password.request') }}"><small>Esqueci a senha</small></a>
            </div>
            <input type="password" id="password" name="password" autocomplete="current-password"
                class="form-control @error('password') is-invalid @enderror" placeholder="••••••••" required>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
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

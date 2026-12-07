@extends('layouts.auth')

@section('title', 'Criar senha')

@section('content')
    <h4 class="mb-1">Olá, {{ $user->name }}!</h4>
    <p class="mb-4 text-muted">
        Crie a sua senha para administrar o <strong>{{ $user->club?->team?->name ?? 'seu time' }}</strong>.
    </p>

    <form method="POST" action="{{ request()->fullUrl() }}" novalidate>
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">E-mail</label>
            <input type="email" id="email" class="form-control" value="{{ $user->email }}" autocomplete="username" readonly>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Senha</label>
            <input type="password" id="password" name="password" autocomplete="new-password"
                class="form-control @error('password') is-invalid @enderror" required autofocus>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @else
                <div class="form-text">Use pelo menos 8 caracteres.</div>
            @enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="password_confirmation">Confirme a senha</label>
            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary d-grid w-100">Criar senha e entrar</button>
    </form>
@endsection

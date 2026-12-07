@extends('layouts.auth')

@section('title', 'Nova senha')

@section('content')
    <h4 class="mb-1">Crie uma nova senha</h4>
    <p class="mb-4 text-muted">Use pelo menos 8 caracteres.</p>

    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div class="mb-3">
            <label class="form-label" for="email">E-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email', $request->email) }}" autocomplete="username"
                class="form-control @error('email') is-invalid @enderror" required>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Nova senha</label>
            <input type="password" id="password" name="password" autocomplete="new-password"
                class="form-control @error('password') is-invalid @enderror" required autofocus>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="password_confirmation">Confirme a nova senha</label>
            <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary d-grid w-100">Salvar nova senha</button>
    </form>
@endsection

{{-- Link de acesso (WhatsApp ou e-mail): criar a senha no convite ou criar uma senha nova --}}
@extends('layouts.auth')

@section('title', $firstAccess ? 'Criar senha' : 'Nova senha')

@section('content')
    <h4 class="mb-1">Olá, {{ strtok($user->name, ' ') }}! 👋</h4>
    <p class="mb-4 text-muted">
        @if ($firstAccess)
            Crie a sua senha para cuidar do <strong>{{ $user->club?->team?->name ?? 'seu time' }}</strong>.
        @else
            Crie uma senha nova para entrar no Meu Time.
        @endif
    </p>

    <form method="POST" action="{{ request()->fullUrl() }}" novalidate>
        @csrf
        <div class="mb-3">
            @if ($user->phone)
                <label class="form-label" for="username">Seu celular</label>
                <input type="text" id="username" class="form-control" value="{{ $user->phoneDisplay() }}" autocomplete="username" readonly>
                <div class="form-text">É com ele que você vai entrar.</div>
            @else
                <label class="form-label" for="username">Seu e-mail</label>
                <input type="email" id="username" class="form-control" value="{{ $user->email }}" autocomplete="username" readonly>
            @endif
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">{{ $firstAccess ? 'Crie uma senha' : 'Senha nova' }}</label>
            @include('auth.partials.password-input', ['id' => 'password', 'name' => 'password', 'autocomplete' => 'new-password', 'autofocus' => true])
            @error('password')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @else
                <div class="form-text">No mínimo 8 letras ou números.</div>
            @enderror
        </div>
        <div class="mb-4">
            <label class="form-label" for="password_confirmation">Repita a senha</label>
            @include('auth.partials.password-input', ['id' => 'password_confirmation', 'name' => 'password_confirmation', 'autocomplete' => 'new-password'])
        </div>
        <button type="submit" class="btn btn-primary d-grid w-100">{{ $firstAccess ? 'Criar senha e entrar' : 'Salvar senha e entrar' }}</button>
    </form>
@endsection

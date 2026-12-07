{{-- Exibida quando a assinatura do time está suspensa ou vencida (RN-C05) --}}
@extends('layouts.public')

@section('title', 'Página indisponível · Meu Time')
@section('body-class', 'd-flex align-items-center justify-content-center min-vh-100')

@section('content')
    <main class="card-x text-center" style="max-width: 420px; margin: 16px">
        <i class="bx bx-lock-alt" style="font-size: 3rem; color: #9ca3af" aria-hidden="true"></i>
        <h1 class="h4 mt-2 mb-1">Página indisponível no momento</h1>
        <p class="text-muted mb-4">A página deste time não está disponível. Se você é o responsável, entre em contato com o suporte.</p>
        <a href="{{ route('home') }}" class="btn btn-primary">Ir para a página inicial</a>
    </main>
@endsection

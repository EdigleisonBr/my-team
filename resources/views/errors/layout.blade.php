{{-- Páginas de erro em português, no visual das páginas da plataforma (seção 10) --}}
@extends('layouts.public')

@section('title', trim($__env->yieldContent('error-title')).' · Meu Time')
@section('body-class', 'd-flex align-items-center justify-content-center min-vh-100')

@section('content')
    <main class="card-x text-center" style="max-width: 440px; margin: 16px">
        <i class="bx @yield('error-icon', 'bx-error-circle')" style="font-size: 3rem; color: #9ca3af" aria-hidden="true"></i>
        <h1 class="h4 mt-2 mb-1">@yield('error-title')</h1>
        <p class="text-muted mb-4">@yield('error-message')</p>
        <div class="d-flex gap-2 justify-content-center flex-wrap">
            @hasSection('error-action')
                @yield('error-action')
            @endif
            <a href="{{ url('/') }}" class="btn btn-primary">Ir para a página inicial</a>
        </div>
    </main>
@endsection

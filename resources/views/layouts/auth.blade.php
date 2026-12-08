<!DOCTYPE html>
{{-- Base das telas de login, recuperação de senha e definição de senha do convite --}}
<html lang="pt-BR" class="light-style customizer-hide" dir="ltr" data-theme="theme-default"
    data-assets-path="{{ asset('assets/sneat') }}/">

<head>
    @include('layouts.partials.sneat-head')
    <link rel="stylesheet" href="{{ asset('assets/sneat/vendor/css/pages/page-auth.css') }}">
    @vite(['resources/css/admin.css', 'resources/js/auth.js'])
</head>

<body>
    <div class="container-xxl">
        <div class="authentication-wrapper authentication-basic container-p-y">
            <div class="authentication-inner">
                <div class="card">
                    <div class="card-body">
                        <div class="app-brand justify-content-center mb-3">
                            <a href="{{ route('home') }}" class="app-brand-link">
                                <span class="app-brand-text fw-bolder text-primary" style="text-transform: none; font-size: 1.6rem">
                                    <i class="bx bx-football"></i> Meu Time
                                </span>
                            </a>
                        </div>

                        @if (session('status'))
                            <div class="alert alert-success small" role="status">{{ session('status') }}</div>
                        @endif

                        @yield('content')
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>

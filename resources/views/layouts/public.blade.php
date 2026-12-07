<!DOCTYPE html>
{{-- Layout das páginas públicas: CSS próprio e leve, com as cores do time como tema --}}
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Meu Time')</title>
    @stack('meta')
    <link rel="stylesheet" href="{{ asset('assets/sneat/vendor/fonts/public-sans.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/sneat/vendor/fonts/boxicons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/sneat/vendor/css/core.css') }}">
    @vite('resources/css/public.css')
    {{-- A página do time empilha aqui as variáveis --team-* com as cores dele (etapa E9) --}}
    @stack('styles')
</head>

<body @hasSection('body-class') class="@yield('body-class')" @endif>
    @yield('content')
    @stack('scripts')
</body>

</html>

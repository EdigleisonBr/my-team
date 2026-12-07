{{-- Cabeçalho comum das telas Sneat (admin, plataforma e autenticação) --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title') · Meu Time</title>
<link rel="stylesheet" href="{{ asset('assets/sneat/vendor/fonts/public-sans.css') }}">
<link rel="stylesheet" href="{{ asset('assets/sneat/vendor/fonts/boxicons.css') }}">
<link rel="stylesheet" href="{{ asset('assets/sneat/vendor/css/core.css') }}" class="template-customizer-core-css">
<link rel="stylesheet" href="{{ asset('assets/sneat/vendor/css/theme-default.css') }}" class="template-customizer-theme-css">

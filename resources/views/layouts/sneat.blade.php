<!DOCTYPE html>
{{-- Esqueleto Sneat com menu lateral, usado pelos layouts admin e platform --}}
<html lang="pt-BR" class="light-style layout-menu-fixed" dir="ltr" data-theme="theme-default"
    data-assets-path="{{ asset('assets/sneat') }}/" data-template="vertical-menu-template-free">

<head>
    @include('layouts.partials.sneat-head')
    <link rel="stylesheet" href="{{ asset('assets/sneat/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}">
    @vite(['resources/css/admin.css', 'resources/js/admin/app.js'])
    @stack('styles')
    <script src="{{ asset('assets/sneat/vendor/js/helpers.js') }}"></script>
    <script src="{{ asset('assets/sneat/js/config.js') }}"></script>
</head>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @yield('aside')

            <div class="layout-page">
                @yield('navbar')

                <div class="content-wrapper">
                    <main class="container-xxl flex-grow-1 container-p-y">
                        @yield('content')
                    </main>
                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
    </div>

    @include('layouts.partials.toasts')
    @include('layouts.partials.sneat-scripts')
    @stack('scripts')
</body>

</html>

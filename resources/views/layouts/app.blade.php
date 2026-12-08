@php
    $isCinematicHome = request()->routeIs('home');
    $isStandaloneAuth = request()->routeIs('login', 'register', 'password.*');
    $shouldOpenAuthModal = ! $isStandaloneAuth && auth()->guest() && (session('auth_tab') || $errors->any());
    $initialAuthTab = session('auth_tab') ?: ($errors->has('name') || $errors->has('role') ? 'register' : 'login');
    $shouldOpenDrawer = auth()->check() && (session('open_drawer') || $errors->has('name') || $errors->has('phone'));
    $initialDrawerTab = session('open_drawer') === 'notifications' ? 'notifications' : (($errors->has('name') || $errors->has('phone')) ? 'profile' : 'notifications');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'ArenaBook — Reservasi Lapangan Olahraga & Jadwal Sparring')</title>
    <meta
        name="description"
        content="Platform pemesanan lapangan futsal, badminton, dan mini soccer secara real-time lengkap dengan fitur Open Sparring dan dasbor pengelola venue."
    />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    />
    @vite(['resources/css/app.css', 'resources/js/app.tsx'])
</head>
<body
    class="{{ $isCinematicHome ? 'min-h-screen flex flex-col bg-black text-white antialiased selection:bg-white selection:text-black home-cinematic' : 'min-h-screen flex flex-col bg-slate-50 text-slate-900 antialiased selection:bg-emerald-600 selection:text-white' }}"
    x-data="{
        authModalOpen: @js($shouldOpenAuthModal),
        authTab: @js($initialAuthTab),
        accountDrawerOpen: @js($shouldOpenDrawer),
        drawerTab: @js($initialDrawerTab),
        mobileMenuOpen: false
    }"
>
    @include('components.navbar')

    <main class="flex-1">
        @yield('content')
    </main>

    @include('components.footer')

    @if (! $isStandaloneAuth)
        @include('components.auth-modal')
    @endif

    @include('components.account-drawer')
    @include('components.toast')

    @stack('scripts')
</body>
</html>

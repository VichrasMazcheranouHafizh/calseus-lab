@php
    $storeName = setting('store_name', 'Calseus Lab');
    $logoUrl = brand_logo_url();
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Calseus Lab — perawatan, restorasi, dan perbaikan sepatu dengan proses yang terdokumentasi.">
    <title>@yield('title', $storeName) — {{ $storeName }}</title>
    @if ($logoUrl)
        <link rel="icon" href="{{ $logoUrl }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-paper text-ink-950">
    <div class="fixed inset-x-0 top-0 z-50 h-[3px] bg-transparent" aria-hidden="true">
        <div id="scroll-progress" class="h-full origin-left scale-x-0 bg-olive-500"></div>
    </div>
    <header x-data="{ scrolled: false }" x-on:scroll.window="scrolled = window.scrollY > 16" class="sticky top-0 z-40 border-b border-line bg-paper/90 backdrop-blur-md transition-shadow duration-300" :class="scrolled ? 'shadow-[0_10px_30px_-22px_rgba(23,21,18,0.55)]' : ''">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 lg:px-8">
            <a href="{{ route('home') }}" class="group flex items-center gap-3">
                @if ($logoUrl)
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden">
                        <img src="{{ $logoUrl }}" alt="{{ $storeName }} logo" class="h-full w-full origin-[50%_35%] scale-[1.9] object-contain transition-transform duration-300 group-hover:scale-[1.95]" width="44" height="44">
                    </span>
                @else
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg border border-ink-900 font-display text-2xl transition-colors duration-300 group-hover:bg-ink-950 group-hover:text-paper">C</span>
                @endif
                <span>
                    <span class="block font-display text-xl leading-none">{{ $storeName }}</span>
                    <span class="mt-1 block text-[9px] font-semibold tracking-[.2em] text-ink-500 uppercase">Shoe care atelier</span>
                </span>
            </a>
            <nav class="hidden items-center gap-8 text-xs font-semibold text-ink-600 md:flex">
                <a class="relative py-1 transition-colors {{ request()->routeIs('services.*') ? 'text-olive-800 after:absolute after:inset-x-0 after:-bottom-0.5 after:h-px after:bg-olive-700' : 'hover:text-ink-950' }}" href="{{ route('services.index') }}">Layanan</a>
                <a class="relative py-1 transition-colors {{ request()->routeIs('public.how-it-works') ? 'text-olive-800 after:absolute after:inset-x-0 after:-bottom-0.5 after:h-px after:bg-olive-700' : 'hover:text-ink-950' }}" href="{{ route('public.how-it-works') }}">Proses</a>
                <a class="relative py-1 transition-colors {{ request()->routeIs('public.about') ? 'text-olive-800 after:absolute after:inset-x-0 after:-bottom-0.5 after:h-px after:bg-olive-700' : 'hover:text-ink-950' }}" href="{{ route('public.about') }}">Tentang</a>
            </nav>
            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ auth()->user()->homeRoute() }}" class="btn-secondary text-xs">Akun saya</a>
                @else
                    <a href="{{ route('login') }}" class="hidden text-xs font-semibold text-ink-700 sm:inline">Masuk</a>
                    <a href="{{ route('register') }}" class="btn-primary px-3.5 py-2 text-xs">Buat janji</a>
                @endauth
            </div>
        </div>
        <nav class="flex gap-6 overflow-x-auto border-t border-line px-5 py-2.5 text-xs font-semibold text-ink-600 md:hidden">
            <a href="{{ route('services.index') }}" class="{{ request()->routeIs('services.*') ? 'text-olive-800' : '' }}">Layanan</a>
            <a href="{{ route('public.how-it-works') }}" class="{{ request()->routeIs('public.how-it-works') ? 'text-olive-800' : '' }}">Proses</a>
            <a href="{{ route('public.about') }}" class="{{ request()->routeIs('public.about') ? 'text-olive-800' : '' }}">Tentang</a>
            @guest<a href="{{ route('login') }}">Masuk</a>@endguest
        </nav>
    </header>
    <main>@yield('content')</main>
    <button type="button" x-data="{ show: false }" x-on:scroll.window.passive="show = window.scrollY > 640" x-show="show" x-cloak x-transition.opacity.duration.300ms
            x-on:click="window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"
            class="fixed right-5 bottom-5 z-40 flex h-10 w-10 items-center justify-center rounded-full border border-line bg-paper text-ink-700 shadow-card transition-colors hover:border-ink-950 hover:bg-ink-950 hover:text-paper"
            aria-label="Kembali ke atas">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true"><path d="m5 12 7-7 7 7"/><path d="M12 19V5"/></svg>
    </button>
    <footer class="mt-16 border-t border-line bg-canvas">
        <div class="mx-auto grid max-w-7xl gap-8 px-5 py-10 sm:grid-cols-2 lg:grid-cols-[1.2fr_.6fr_.6fr] lg:px-8">
            <div>
                <div class="flex items-center gap-3">
                    @if ($logoUrl)
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden">
                            <img src="{{ $logoUrl }}" alt="{{ $storeName }} logo" class="h-full w-full origin-[50%_35%] scale-[1.9] object-contain" width="44" height="44" loading="lazy">
                        </span>
                    @else
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg border border-ink-900 font-display text-2xl">C</span>
                    @endif
                    <p class="font-display text-2xl">{{ $storeName }}</p>
                </div>
                <p class="mt-3 max-w-sm text-xs leading-relaxed text-ink-500">Perawatan dan restorasi sepatu dengan pemeriksaan yang teliti, persetujuan sebelum tindakan, dan dokumentasi yang jelas.</p>
            </div>
            <div class="text-xs">
                <p class="font-semibold tracking-widest text-ink-400 uppercase">Jelajahi</p>
                <div class="mt-3 flex flex-col gap-2 text-ink-600">
                    <a href="{{ route('services.index') }}" class="hover:text-ink-950">Katalog layanan</a>
                    <a href="{{ route('public.how-it-works') }}" class="hover:text-ink-950">Cara kerja</a>
                    <a href="{{ route('public.about') }}" class="hover:text-ink-950">Tentang kami</a>
                </div>
            </div>
            <div class="text-xs">
                <p class="font-semibold tracking-widest text-ink-400 uppercase">Mulai</p>
                <div class="mt-3 flex flex-col gap-2 text-ink-600">
                    <a href="{{ route('register') }}" class="hover:text-ink-950">Daftar pelanggan</a>
                    <a href="{{ route('login') }}" class="hover:text-ink-950">Masuk portal</a>
                </div>
            </div>
        </div>
        <div class="border-t border-line">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-5 py-4 text-[11px] text-ink-500 lg:px-8">
                <p>© {{ now()->year }} {{ $storeName }}. Informasi harga mengikuti katalog aktif.</p>
                <p>Area layanan: {{ setting('service_area', 'Surabaya') }}</p>
            </div>
        </div>
    </footer>
</body>
</html>

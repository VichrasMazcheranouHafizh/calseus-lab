@php
    $storeName = setting('store_name', 'Calseus Lab');
    $logoUrl = brand_logo_url();
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Portal Pelanggan') — {{ $storeName }}</title>
    @if ($logoUrl)
        <link rel="icon" href="{{ $logoUrl }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink-900">
    <header class="border-b border-line bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-5 py-4">
            <a href="{{ route('portal.dashboard') }}" class="flex items-center gap-3">
                @if ($logoUrl)
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden">
                        <img src="{{ $logoUrl }}" alt="{{ $storeName }} logo" class="h-full w-full origin-[50%_35%] scale-[1.9] object-contain" width="44" height="44">
                    </span>
                @else
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-ink-950 font-display text-2xl text-paper">C</span>
                @endif
                <span><span class="block font-display text-xl leading-tight">{{ $storeName }}</span><span class="text-[10px] font-semibold uppercase tracking-[.18em] text-ink-500">Portal pelanggan</span></span>
            </a>
            <div class="flex items-center gap-4">
                <a href="{{ route('portal.notifications.index') }}" class="text-xs font-semibold text-ink-600">Aktivitas @php($unreadNotifications = auth()->user()->customer?->notifications()->whereNull('read_at')->count() ?? 0) @if ($unreadNotifications)<span class="ml-1 text-olive-800">({{ $unreadNotifications }})</span>@endif</a>
                <a href="{{ route('portal.profile.edit') }}" class="hidden text-sm text-ink-600 hover:text-ink-950 sm:block">{{ auth()->user()->name }}</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-ghost text-xs">Keluar</button></form>
            </div>
        </div>
        <nav class="mx-auto hidden max-w-6xl gap-6 border-t border-line px-5 py-3 text-xs font-semibold text-ink-600 sm:flex" aria-label="Navigasi portal">
            @foreach ([['portal.dashboard', 'Ringkasan'], ['portal.orders.index', 'Pesanan'], ['portal.bookings.index', 'Booking'], ['portal.shoes.index', 'Koleksi sepatu'], ['portal.reviews.index', 'Ulasan'], ['portal.profile.edit', 'Profil']] as [$routeName, $label])
                <a href="{{ route($routeName) }}" class="{{ request()->routeIs($routeName) ? 'text-olive-800 underline underline-offset-4' : 'hover:text-ink-950' }}">{{ $label }}</a>
            @endforeach
        </nav>
    </header>
    <main class="mx-auto max-w-6xl px-5 py-8">
        @if (session('success'))<div class="alert-success mb-5">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="alert-error mb-5">{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="alert-error mb-5"><ul class="space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
    <nav class="fixed inset-x-0 bottom-0 z-20 grid grid-cols-4 border-t border-line bg-white px-2 py-2 text-center text-[10px] font-semibold text-ink-600 sm:hidden" aria-label="Navigasi cepat">
        <a href="{{ route('portal.dashboard') }}" class="py-2 {{ request()->routeIs('portal.dashboard') ? 'text-olive-800' : '' }}">Ringkasan</a>
        <a href="{{ route('portal.orders.index') }}" class="py-2 {{ request()->routeIs('portal.orders.*') ? 'text-olive-800' : '' }}">Pesanan</a>
        <a href="{{ route('portal.bookings.index') }}" class="py-2 {{ request()->routeIs('portal.bookings.*') ? 'text-olive-800' : '' }}">Booking</a>
        <a href="{{ route('portal.shoes.index') }}" class="py-2 {{ request()->routeIs('portal.shoes.*') ? 'text-olive-800' : '' }}">Koleksi</a>
    </nav>
    <div class="h-12 sm:hidden"></div>
</body>
</html>

@php
    $storeName = setting('store_name', 'Calseus Lab');
    $logoUrl = brand_logo_url();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ trim($__env->yieldContent('title', 'Masuk')) }} - {{ $storeName }}</title>
    @if ($logoUrl)
        <link rel="icon" href="{{ $logoUrl }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas">
<div class="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
    <section class="relative hidden flex-col justify-between overflow-hidden bg-ink-950 p-10 text-paper lg:flex xl:p-14">
        <img src="{{ asset('images/hero-sneaker.jpg') }}" alt="" class="animate-kenburns absolute inset-0 h-full w-full object-cover opacity-30" width="1600" height="2000">
        <div class="absolute inset-0 bg-gradient-to-b from-ink-950/90 via-ink-950/80 to-ink-950/95"></div>
        <div class="pointer-events-none absolute -top-24 -right-24 h-[420px] w-[420px] rounded-full border border-white/10"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-20 h-[380px] w-[380px] rounded-full bg-olive-700/20"></div>
        <div class="relative flex items-center gap-3">
            @if ($logoUrl)
                <span class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-paper p-1.5 shadow-card">
                    <img src="{{ $logoUrl }}" alt="{{ $storeName }} logo" class="h-full w-full origin-[50%_35%] scale-[1.9] object-contain" width="44" height="44">
                </span>
            @else
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-paper font-display text-3xl leading-none text-ink-950">C</span>
            @endif
            <div>
                <p class="font-display text-2xl leading-none">{{ $storeName }}</p>
                <p class="mt-1 text-[10px] font-semibold tracking-[0.22em] text-ink-400 uppercase">Shoe Care Management System</p>
            </div>
        </div>
        <div class="relative max-w-lg">
            <p class="eyebrow !text-beige">Sistem manajemen operasional</p>
            <h1 class="mt-4 font-display text-5xl leading-[1.05] text-paper xl:text-6xl">Perawatan sepatu yang rapi, tercatat, dan dapat dipertanggungjawabkan.</h1>
            <p class="mt-6 max-w-md text-sm leading-relaxed text-ink-300">
                Satu tempat untuk pesanan, Care Passport, pengerjaan, persediaan bahan, hingga laporan keuangan Calseus Lab.
            </p>
        </div>
        <div class="relative grid max-w-lg grid-cols-3 gap-3 text-xs">
            <div class="rounded-xl border border-white/10 bg-white/[0.03] p-3.5">
                <x-icon name="book-open-check" class="mb-2 h-4 w-4 text-beige" />
                <p class="font-semibold text-paper">Care Passport</p>
                <p class="mt-1 leading-relaxed text-ink-400">Inspeksi, foto sebelum–sesudah, dan aftercare.</p>
            </div>
            <div class="rounded-xl border border-white/10 bg-white/[0.03] p-3.5">
                <x-icon name="boxes" class="mb-2 h-4 w-4 text-beige" />
                <p class="font-semibold text-paper">Stok bahan</p>
                <p class="mt-1 leading-relaxed text-ink-400">Harga rata-rata tertimbang dan HPP aktual.</p>
            </div>
            <div class="rounded-xl border border-white/10 bg-white/[0.03] p-3.5">
                <x-icon name="file-bar-chart-2" class="mb-2 h-4 w-4 text-beige" />
                <p class="font-semibold text-paper">Laporan</p>
                <p class="mt-1 leading-relaxed text-ink-400">Laba rugi, arus kas, dan neraca.</p>
            </div>
        </div>
    </section>

    <section class="flex items-center justify-center px-5 py-10 sm:px-10">
        <div class="w-full max-w-md">
            @yield('content')
        </div>
    </section>
</div>
</body>
</html>

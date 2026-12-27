@extends('layouts.public')
@section('title', 'Layanan')
@section('content')
    @php
        $categoryCounts = $services->countBy('category');
    @endphp

    <section class="relative overflow-hidden border-b border-line bg-canvas">
        <div class="pointer-events-none absolute -top-24 -left-24 h-72 w-72 rounded-full bg-olive-200/40 blur-3xl"></div>
        <div class="pointer-events-none absolute -right-16 bottom-0 h-64 w-64 rounded-full bg-beige/60 blur-3xl"></div>
        <div class="relative mx-auto grid max-w-7xl items-center gap-10 px-5 py-12 lg:grid-cols-[1.05fr_.95fr] lg:px-8 lg:py-16">
            <div class="animate-fade-up">
                <p class="eyebrow">Katalog layanan</p>
                <h1 class="mt-2 max-w-2xl font-display text-4xl leading-tight sm:text-5xl">Perawatan sesuai kondisi sepatu.</h1>
                <p class="mt-5 max-w-2xl text-sm leading-6 text-ink-600">Harga berikut adalah estimasi dari katalog aktif. Harga final ditentukan setelah pemeriksaan sepatu dan hanya dikerjakan setelah Anda menyetujuinya.</p>
                <div class="mt-7 flex flex-wrap gap-2 text-[10px] font-semibold tracking-widest uppercase">
                    @foreach (\App\Models\Service::CATEGORIES as $key => $label)
                        <span class="rounded-full border border-line-strong bg-paper px-3 py-1.5 text-ink-600">{{ $label }}</span>
                    @endforeach
                </div>
                <div class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-xs text-ink-500">
                    <span class="inline-flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-olive-500"></span>Harga mengikuti katalog aktif</span>
                    <span class="inline-flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-olive-500"></span>Persetujuan sebelum pengerjaan</span>
                </div>
            </div>
            <figure x-data="tiltFrame(3)" x-on:pointermove="move($event)" x-on:pointerleave="reset()" class="animate-fade-up-delayed group overflow-hidden rounded-[2rem] border border-line bg-paper shadow-card transition-transform duration-300 ease-out" :style="style">
                <div class="overflow-hidden">
                    <img src="{{ asset('images/process-care.jpg') }}" alt="Pembersihan detail sepatu kulit dengan sikat" class="aspect-[16/10] w-full object-cover transition duration-700 group-hover:scale-[1.04]" width="1600" height="1067" fetchpriority="high">
                </div>
                <figcaption class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 text-[10px] tracking-wide text-ink-500">
                    <span>Ilustrasi suasana perawatan</span>
                    <span class="font-semibold tracking-widest text-olive-800 uppercase">Calseus Atelier</span>
                </figcaption>
            </figure>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16" x-data="serviceFilter({{ json_encode($categoryCounts) }})">
        <div class="flex flex-col gap-5 border-b border-line pb-6 lg:flex-row lg:items-center lg:justify-between" data-reveal>
            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter kategori layanan">
                <button type="button" x-on:click="filter = 'all'" x-bind:aria-pressed="filter === 'all' ? 'true' : 'false'"
                        class="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-xs font-semibold transition-all duration-200"
                        x-bind:class="filter === 'all' ? 'border-ink-950 bg-ink-950 text-paper shadow-sm' : 'border-line-strong bg-paper text-ink-600 hover:border-olive-400 hover:text-ink-950'">
                    Semua layanan
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] tabular-nums" x-bind:class="filter === 'all' ? 'bg-white/15 text-paper' : 'bg-canvas text-ink-500'">{{ $services->count() }}</span>
                </button>
                @foreach (\App\Models\Service::CATEGORIES as $key => $label)
                    <button type="button" x-on:click="filter = '{{ $key }}'" x-bind:aria-pressed="filter === '{{ $key }}' ? 'true' : 'false'"
                            class="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-xs font-semibold transition-all duration-200"
                            x-bind:class="filter === '{{ $key }}' ? 'border-ink-950 bg-ink-950 text-paper shadow-sm' : 'border-line-strong bg-paper text-ink-600 hover:border-olive-400 hover:text-ink-950'">
                        {{ $label }}
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] tabular-nums" x-bind:class="filter === '{{ $key }}' ? 'bg-white/15 text-paper' : 'bg-canvas text-ink-500'">{{ $categoryCounts[$key] ?? 0 }}</span>
                    </button>
                @endforeach
            </div>
            <p class="text-xs text-ink-500">Menampilkan <span class="font-semibold text-ink-900 tabular-nums" x-text="visibleCount">{{ $services->count() }}</span> layanan</p>
        </div>

        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($services as $service)
                <a href="{{ route('services.show', $service->slug) }}" x-show="matches('{{ $service->category }}')"
                   class="group flex flex-col overflow-hidden rounded-2xl border border-line bg-paper shadow-card transition duration-300 hover:-translate-y-1.5 hover:border-olive-200 hover:shadow-pop">
                    <div class="relative aspect-[16/10] overflow-hidden bg-sand">
                        <img src="{{ $service->imageUrl() }}" alt="Ilustrasi layanan {{ $service->name }}" class="h-full w-full object-cover {{ $service->imagePositionClass() }} transition duration-700 group-hover:scale-105" width="1600" height="1000" loading="lazy">
                        <span class="absolute top-4 left-4 rounded-full bg-paper/95 px-3 py-1 text-[10px] font-semibold tracking-widest text-ink-600 uppercase backdrop-blur">{{ $service->categoryLabel() }}</span>
                    </div>
                    <div class="flex flex-1 flex-col p-6">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h2 class="font-display text-2xl leading-tight transition-colors group-hover:text-olive-800">{{ $service->name }}</h2>
                            <p class="text-sm font-semibold">{{ $service->priceLabel() }}</p>
                        </div>
                        <p class="mt-3 text-sm leading-6 text-ink-600">{{ $service->description ?: 'Penanganan disesuaikan dengan kondisi dan material sepatu setelah pemeriksaan.' }}</p>
                        <div class="mt-auto flex items-center justify-between gap-3 border-t border-line pt-5">
                            <p class="text-xs text-ink-500">Estimasi: {{ $service->estimatedLabel() }}</p>
                            <span class="inline-flex items-center gap-1.5 text-[10px] font-semibold tracking-widest text-olive-800 uppercase">Lihat detail <span class="transition-transform duration-300 group-hover:translate-x-1" aria-hidden="true">→</span></span>
                        </div>
                    </div>
                </a>
            @empty
                <div class="rounded-2xl border border-dashed border-line-strong bg-canvas px-6 py-12 text-center sm:col-span-2 lg:col-span-3">
                    <p class="font-display text-2xl">Layanan belum tersedia.</p>
                    <p class="mx-auto mt-2 max-w-md text-xs leading-5 text-ink-500">Katalog layanan sedang diperbarui. Silakan hubungi Calseus Lab untuk informasi.</p>
                </div>
            @endforelse
        </div>

        @if ($services->isNotEmpty())
            <div x-show="visibleCount === 0" x-cloak class="mt-8 rounded-2xl border border-dashed border-line-strong bg-canvas px-6 py-12 text-center">
                <p class="font-display text-2xl">Belum ada layanan di kategori ini.</p>
                <p class="mx-auto mt-2 max-w-md text-xs leading-5 text-ink-500">Coba pilih kategori lain, atau tampilkan seluruh layanan yang tersedia.</p>
                <button type="button" x-on:click="filter = 'all'" class="btn-secondary btn-sm mt-5">Lihat semua layanan</button>
            </div>
        @endif

        <div class="mt-10 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-line bg-canvas px-6 py-5" data-reveal>
            <p class="max-w-3xl text-xs leading-5 text-ink-500">Estimasi harga bukan tagihan final. Tim akan memeriksa kondisi sepatu, menyampaikan rekomendasi dan harga, lalu meminta persetujuan Anda sebelum treatment. Foto pada katalog adalah ilustrasi suasana perawatan, bukan dokumentasi hasil pelanggan.</p>
            <a href="{{ route('register') }}" class="btn-primary text-xs">Booking pemeriksaan</a>
        </div>
    </section>
@endsection

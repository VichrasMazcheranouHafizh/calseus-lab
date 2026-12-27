@extends('layouts.public')
@section('title', 'Tentang Calseus Lab')
@section('content')
    <section class="relative overflow-hidden border-b border-line bg-canvas">
        <div class="pointer-events-none absolute -top-20 -left-16 h-64 w-64 rounded-full bg-beige/70 blur-3xl"></div>
        <div class="relative mx-auto grid max-w-7xl items-center gap-10 px-5 py-12 lg:grid-cols-[1.02fr_.98fr] lg:px-8 lg:py-16">
            <div class="animate-fade-up">
                <p class="eyebrow">Tentang Calseus Lab</p>
                <h1 class="mt-2 max-w-2xl font-display text-4xl leading-tight sm:text-5xl">Merawat dengan teliti. Menjelaskan setiap proses.</h1>
                <div class="mt-7 max-w-2xl space-y-4 text-sm leading-7 text-ink-600">
                    <p>Calseus Lab menangani perawatan, restorasi, dan perbaikan sepatu dengan fokus pada kondisi aktual setiap pasang.</p>
                    <p>Proses kami dimulai dari pemeriksaan, dilanjutkan dengan rekomendasi dan persetujuan pelanggan. Dokumentasi perawatan membantu pelanggan memahami tindakan yang dilakukan serta cara merawat sepatu setelahnya.</p>
                    <p>Untuk informasi area layanan dan jadwal penyerahan, silakan mulai booking atau hubungi kanal resmi Calseus Lab.</p>
                </div>
                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="{{ route('register') }}" class="btn-primary">Buat permintaan booking</a>
                    <a href="{{ route('services.index') }}" class="group inline-flex items-center gap-2 text-xs font-semibold text-olive-800 underline underline-offset-4">Lihat layanan <span class="transition-transform duration-300 group-hover:translate-x-1" aria-hidden="true">→</span></a>
                </div>
            </div>
            <figure x-data="tiltFrame(3)" x-on:pointermove="move($event)" x-on:pointerleave="reset()" class="group relative overflow-hidden rounded-[2rem] border border-line bg-paper shadow-card transition-transform duration-300 ease-out" :style="style">
                <div class="overflow-hidden">
                    <img src="{{ asset('images/atelier-craft.jpg') }}" alt="Pengrajin menjahit sepatu kulit di bengkel" class="aspect-[4/3] w-full object-cover transition duration-700 group-hover:scale-[1.04]" width="1600" height="1200" fetchpriority="high">
                </div>
                <figcaption class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 text-[10px] leading-4 text-ink-500">
                    <span>Ilustrasi suasana pengerjaan manual di bengkel sepatu.</span>
                    <span class="shrink-0 font-semibold tracking-widest text-olive-800 uppercase">Atelier</span>
                </figcaption>
            </figure>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-14 lg:px-8 lg:py-20">
        <div class="max-w-2xl" data-reveal>
            <p class="eyebrow">Prinsip kerja</p>
            <h2 class="mt-2 font-display text-3xl leading-tight sm:text-4xl">Tiga hal yang memandu setiap pekerjaan.</h2>
        </div>
        <div class="mt-8 grid gap-5 sm:grid-cols-3">
            @foreach ([['Kondisi aktual', 'Setiap rekomendasi berangkat dari hasil pemeriksaan fisik dan material sepatu, bukan asumsi.'], ['Persetujuan jelas', 'Pelanggan meninjau layanan dan biaya sebelum pekerjaan dimulai, termasuk layanan tambahan.'], ['Dokumentasi', 'Foto, inspeksi, riwayat pengerjaan, dan panduan aftercare tersimpan di Care Passport pelanggan.']] as [$title, $description])
                <div data-reveal style="--reveal-delay: {{ $loop->index * 90 }}ms" class="group rounded-2xl border border-line bg-paper p-6 shadow-card transition duration-300 hover:-translate-y-1.5 hover:border-olive-200 hover:shadow-pop">
                    <div class="h-1 w-10 rounded-full bg-olive-600 transition-all duration-500 group-hover:w-16"></div>
                    <p class="mt-5 text-[10px] font-semibold tracking-widest text-olive-800 uppercase">0{{ $loop->iteration }}</p>
                    <h2 class="mt-2 font-display text-2xl">{{ $title }}</h2>
                    <p class="mt-2 text-sm leading-6 text-ink-600">{{ $description }}</p>
                </div>
            @endforeach
        </div>

        <div class="relative isolate mt-14 overflow-hidden rounded-[2rem] bg-ink-950 text-paper" data-reveal>
            <img src="{{ asset('images/process-care.jpg') }}" alt="" class="animate-kenburns absolute inset-0 h-full w-full object-cover opacity-35" width="1600" height="1067" loading="lazy">
            <div class="absolute inset-0 bg-gradient-to-r from-ink-950 via-ink-950/85 to-ink-950/30"></div>
            <div class="relative grid gap-8 px-6 py-10 sm:px-10 sm:py-12 lg:grid-cols-[1.1fr_.9fr] lg:items-center">
                <div class="max-w-2xl">
                    <p class="text-[10px] font-semibold tracking-[.24em] text-beige uppercase">Mulai dari sini</p>
                    <h2 class="mt-3 font-display text-3xl leading-tight sm:text-4xl">Ceritakan kondisi sepatu Anda.</h2>
                    <p class="mt-3 text-sm leading-6 text-ink-300">Tim akan membantu meninjau kebutuhan perawatan dan langkah berikutnya. Harga mengikuti katalog aktif dan dikonfirmasi setelah pemeriksaan.</p>
                    <a href="{{ route('register') }}" class="btn-primary mt-6">Buat akun pelanggan</a>
                </div>
                <ul class="grid gap-3 text-xs">
                    @foreach (['Pemeriksaan kondisi sebelum tindakan', 'Persetujuan biaya sebelum pengerjaan', 'Dokumentasi dan panduan aftercare', 'Area layanan '.setting('service_area', 'Surabaya')] as $point)
                        <li class="flex items-center gap-3 rounded-xl border border-white/10 bg-white/[0.04] px-4 py-3 backdrop-blur-sm">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-olive-500/30 text-[10px] text-beige" aria-hidden="true">✓</span>
                            <span class="leading-5 text-ink-100">{{ $point }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>
@endsection

@extends('layouts.public')
@section('title', 'Perawatan Sepatu')
@section('content')
    <section class="relative overflow-hidden bg-ink-950 text-paper">
        <div class="pointer-events-none absolute top-0 right-0 h-[32rem] w-[32rem] rounded-full bg-olive-700/20 blur-3xl"></div>
        <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-5 py-14 sm:py-16 lg:grid-cols-[1.05fr_.95fr] lg:px-8 lg:py-24">
            <div class="animate-fade-up">
                <p class="text-[10px] font-semibold tracking-[.24em] text-beige uppercase">Care · Restore · Repair</p>
                <h1 class="mt-5 max-w-3xl font-display text-5xl leading-[1.04] sm:text-6xl lg:text-7xl">Give your shoes a better second life.</h1>
                <p class="mt-6 max-w-xl text-sm leading-7 text-ink-300">Layanan perawatan, restorasi, dan perbaikan sepatu dengan pemeriksaan kondisi, persetujuan biaya, dan dokumentasi yang menyertai setiap proses.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="btn-primary">Buat janji konsultasi</a>
                    <a href="{{ route('services.index') }}" class="inline-flex items-center justify-center rounded-lg border border-white/25 px-4 py-2.5 text-xs font-semibold text-paper transition-colors hover:bg-white/10">Jelajahi layanan</a>
                </div>
                <dl class="mt-10 grid gap-4 border-t border-white/15 pt-6 text-xs sm:grid-cols-3">
                    <div>
                        <dt class="font-semibold text-paper">Diperiksa dahulu</dt>
                        <dd class="mt-1 leading-5 text-ink-400">Rekomendasi mengikuti kondisi aktual sepatu.</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-paper">Biaya disetujui</dt>
                        <dd class="mt-1 leading-5 text-ink-400">Pekerjaan dimulai setelah Anda setuju.</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-paper">Terlacak</dt>
                        <dd class="mt-1 leading-5 text-ink-400">Progres dan dokumentasi ada di akun Anda.</dd>
                    </div>
                </dl>
            </div>
            <div x-data="heroShowcase" x-on:pointermove="move($event)" x-on:pointerleave="reset()" class="animate-fade-up-delayed relative mx-auto w-full max-w-lg lg:max-w-none">
                <div class="relative overflow-hidden rounded-[2rem] border border-white/10 bg-ink-900 shadow-2xl transition-transform duration-300 ease-out will-change-transform" :style="frameStyle">
                    <img src="{{ asset('images/hero-sneaker.jpg') }}" alt="Sepatu kulit berkualitas tinggi di atas latar gelap" class="aspect-[4/5] w-full object-cover transition duration-700 hover:scale-[1.02]" width="1600" height="2000" fetchpriority="high">
                    <div class="pointer-events-none absolute inset-0 mix-blend-soft-light" :style="spotlightStyle"></div>
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink-950/40 via-transparent to-transparent"></div>
                </div>
                <div class="animate-float absolute top-5 left-5 rounded-full border border-white/15 bg-ink-950/75 px-3.5 py-2 text-[10px] font-semibold tracking-widest text-beige uppercase backdrop-blur-md">Shoe care atelier</div>
                <div class="animate-float-delayed absolute inset-x-4 bottom-4 rounded-2xl border border-white/10 bg-ink-950/80 px-4 py-3 backdrop-blur-md sm:inset-x-auto sm:right-4 sm:max-w-xs">
                    <p class="text-[9px] font-semibold tracking-[.2em] text-beige uppercase">Perawatan yang personal</p>
                    <p class="mt-1.5 font-display text-lg leading-snug">Setiap pasang punya material dan riwayat yang berbeda.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="overflow-hidden border-b border-line bg-canvas py-3.5" aria-label="Prinsip layanan Calseus Lab">
        <div class="marquee flex w-max">
            @for ($repeat = 0; $repeat < 2; $repeat++)
                <div class="flex shrink-0 items-center gap-8 pr-8 text-[10px] font-semibold tracking-[.22em] text-ink-500 uppercase" @if ($repeat === 1) aria-hidden="true" @endif>
                    @foreach (['Pemeriksaan kondisi', 'Persetujuan biaya', 'Care Passport', 'Material-aware', 'Dokumentasi transparan', 'Area '.setting('service_area', 'Surabaya')] as $item)
                        <span class="flex items-center gap-8 whitespace-nowrap">{{ $item }}<span class="h-1 w-1 rounded-full bg-olive-500"></span></span>
                    @endforeach
                </div>
            @endfor
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-16 lg:px-8 lg:py-24" data-reveal>
        <div class="grid items-center gap-10 lg:grid-cols-[.95fr_1.05fr] lg:gap-16">
            <figure class="group relative overflow-hidden rounded-[2rem] border border-line bg-sand">
                <img src="{{ asset('images/atelier-craft.jpg') }}" alt="Pengrajin mengerjakan jahitan sepatu di bengkel" class="aspect-[4/3] w-full object-cover transition duration-700 group-hover:scale-[1.04]" width="1600" height="1200" loading="lazy">
                <figcaption class="absolute bottom-4 left-4 rounded-full bg-paper/95 px-3.5 py-1.5 text-[10px] font-semibold tracking-widest text-ink-600 uppercase backdrop-blur">Craftsmanship · Detail</figcaption>
            </figure>
            <div>
                <p class="eyebrow">Pendekatan kami</p>
                <h2 class="mt-3 max-w-lg font-display text-3xl leading-tight sm:text-4xl">Perawatan yang dimulai dari memahami kondisi sepatu.</h2>
                <p class="mt-5 max-w-2xl text-sm leading-7 text-ink-600">Dari pembersihan berkala hingga perbaikan dan restorasi, proses dilakukan berdasarkan kondisi aktual. Anda dapat meninjau rekomendasi layanan dan biayanya sebelum pekerjaan disetujui.</p>
                <div class="mt-8 grid gap-5 sm:grid-cols-2">
                    <div class="border-t border-line pt-4">
                        <p class="font-display text-xl">Material-aware</p>
                        <p class="mt-1.5 text-xs leading-5 text-ink-500">Kulit, suede, kanvas, dan mesh ditangani dengan pendekatan yang sesuai.</p>
                    </div>
                    <div class="border-t border-line pt-4">
                        <p class="font-display text-xl">Transparan</p>
                        <p class="mt-1.5 text-xs leading-5 text-ink-500">Rekomendasi dan harga dapat Anda tinjau sebelum treatment dimulai.</p>
                    </div>
                </div>
                <a href="{{ route('public.how-it-works') }}" class="group mt-8 inline-flex items-center gap-2 text-xs font-semibold text-olive-800 underline underline-offset-4">Lihat cara kerja <span class="transition-transform duration-300 group-hover:translate-x-1" aria-hidden="true">→</span></a>
            </div>
        </div>
    </section>

    <section class="border-y border-line bg-canvas">
        <div class="mx-auto max-w-7xl px-5 py-16 lg:px-8 lg:py-20">
            <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
                <div>
                    <p class="eyebrow">Katalog</p>
                    <h2 class="mt-2 font-display text-3xl sm:text-4xl">Layanan perawatan</h2>
                    <p class="mt-3 max-w-xl text-sm leading-6 text-ink-600">Pilih layanan yang sesuai dengan keluhan sepatu Anda. Harga final dikonfirmasi setelah pemeriksaan.</p>
                </div>
                <a href="{{ route('services.index') }}" class="group inline-flex items-center gap-2 text-xs font-semibold text-olive-800 underline underline-offset-4">Semua layanan <span class="transition-transform duration-300 group-hover:translate-x-1" aria-hidden="true">→</span></a>
            </div>
            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($services as $service)
                    <a href="{{ route('services.show', $service->slug) }}" data-reveal style="--reveal-delay: {{ $loop->index * 70 }}ms" class="group flex flex-col overflow-hidden rounded-2xl border border-line bg-paper shadow-card transition duration-300 hover:-translate-y-1.5 hover:shadow-pop">
                        <div class="relative aspect-[16/10] overflow-hidden bg-sand">
                            <img src="{{ $service->imageUrl() }}" alt="Ilustrasi layanan {{ $service->name }}" class="h-full w-full object-cover {{ $service->imagePositionClass() }} transition duration-700 group-hover:scale-105" width="1600" height="1000" loading="lazy">
                            <span class="absolute top-4 left-4 rounded-full bg-paper/95 px-3 py-1 text-[10px] font-semibold tracking-widest text-ink-600 uppercase backdrop-blur">{{ $service->categoryLabel() }}</span>
                        </div>
                        <div class="flex flex-1 flex-col p-5 sm:p-6">
                            <div class="flex items-baseline justify-between gap-3">
                                <h3 class="font-display text-2xl leading-tight transition-colors group-hover:text-olive-800">{{ $service->name }}</h3>
                                <span class="shrink-0 text-xs font-semibold">{{ $service->priceLabel() }}</span>
                            </div>
                            <p class="mt-3 line-clamp-2 text-xs leading-5 text-ink-500">{{ $service->description ?: $service->categoryLabel().' · Estimasi '.$service->estimatedLabel() }}</p>
                            <p class="mt-auto flex items-center justify-between pt-5 text-[10px] font-semibold tracking-widest text-olive-800 uppercase">Detail layanan <span class="transition-transform duration-300 group-hover:translate-x-1" aria-hidden="true">→</span></p>
                        </div>
                    </a>
                @empty
                    <p class="col-span-full border-t border-line py-5 text-sm text-ink-500">Katalog layanan sedang diperbarui. Silakan hubungi Calseus Lab untuk informasi.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-16 lg:px-8 lg:py-20">
        <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
            <div>
                <p class="eyebrow">Ulasan pelanggan</p>
                <h2 class="mt-2 font-display text-3xl sm:text-4xl">Cerita dari layanan yang telah selesai.</h2>
            </div>
            <p class="max-w-md text-xs leading-5 text-ink-500">Hanya pelanggan dengan pesanan selesai yang dapat menulis ulasan. Ulasan tampil setelah dimoderasi.</p>
        </div>
        <div class="mt-8 grid gap-5 sm:grid-cols-3">
            @forelse ($reviews as $review)
                <article data-reveal style="--reveal-delay: {{ $loop->index * 80 }}ms" class="flex flex-col rounded-2xl border border-line bg-paper p-6 shadow-card transition duration-300 hover:-translate-y-1 hover:shadow-pop">
                    <p class="text-xs tracking-widest text-olive-800">{{ str_repeat('★', $review->rating) }}<span class="text-ink-300">{{ str_repeat('☆', 5 - $review->rating) }}</span></p>
                    <h3 class="mt-4 font-display text-2xl leading-tight">{{ $review->title }}</h3>
                    <p class="mt-3 line-clamp-4 text-xs leading-5 text-ink-600">{{ $review->body }}</p>
                    <p class="mt-auto pt-5 text-[10px] font-semibold tracking-widest text-ink-500 uppercase">{{ $review->customer->name }}</p>
                    @if ($review->response)
                        <p class="mt-4 rounded-xl border-l-2 border-olive-700 bg-olive-50 px-3 py-2 text-[10px] leading-4 text-ink-600">Tanggapan Calseus Lab: {{ $review->response }}</p>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-line-strong bg-canvas px-6 py-10 text-center sm:col-span-3" data-reveal>
                    <p class="font-display text-2xl">Ulasan pertama sedang menunggu.</p>
                    <p class="mx-auto mt-2 max-w-md text-xs leading-5 text-ink-500">Ulasan pelanggan terverifikasi akan tampil di bagian ini setelah moderasi.</p>
                </div>
            @endforelse
        </div>
    </section>

    <section class="border-y border-line bg-canvas">
        <div class="mx-auto max-w-7xl px-5 py-16 lg:px-8">
            <div data-reveal>
                <p class="eyebrow">Alur pelayanan</p>
                <h2 class="mt-2 font-display text-3xl sm:text-4xl">Jelas sejak awal.</h2>
            </div>
            <div class="mt-10 grid gap-5 sm:grid-cols-3">
                @foreach ([['01', 'Ceritakan kebutuhan', 'Pilih layanan yang Anda inginkan atau minta pemeriksaan terlebih dahulu.'], ['02', 'Tinjau rekomendasi', 'Setelah sepatu diperiksa, layanan dan estimasi biaya disampaikan untuk persetujuan.'], ['03', 'Ikuti progres', 'Pantau pengerjaan, dokumentasi, pembayaran, dan Care Passport melalui akun Anda.']] as [$number, $title, $description])
                    <div data-reveal style="--reveal-delay: {{ $loop->index * 80 }}ms" class="group rounded-2xl border border-line bg-paper p-6 shadow-card transition duration-300 hover:-translate-y-1 hover:border-olive-200 hover:shadow-pop">
                        <p class="text-xs font-semibold tracking-widest text-olive-800">{{ $number }}</p>
                        <h3 class="mt-3 font-display text-2xl">{{ $title }}</h3>
                        <p class="mt-2 text-xs leading-5 text-ink-500">{{ $description }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="relative isolate overflow-hidden bg-ink-950 text-paper">
        <img src="{{ asset('images/process-care.jpg') }}" alt="" class="animate-kenburns absolute inset-0 h-full w-full object-cover opacity-45" width="1600" height="1067" loading="lazy">
        <div class="absolute inset-0 bg-gradient-to-r from-ink-950 via-ink-950/85 to-ink-950/35"></div>
        <div class="relative mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-6 px-5 py-16 lg:px-8 lg:py-20">
            <div class="max-w-xl">
                <p class="text-[10px] font-semibold tracking-[.24em] text-beige uppercase">Mulai dengan pemeriksaan</p>
                <h2 class="mt-3 font-display text-3xl leading-tight sm:text-4xl">Belum yakin layanan yang dibutuhkan?</h2>
                <p class="mt-3 text-sm leading-6 text-ink-300">Buat akun dan sampaikan kondisi sepatu Anda. Tim kami akan membantu meninjau langkah perawatan yang sesuai.</p>
            </div>
            <a href="{{ route('register') }}" class="btn-primary">Mulai booking</a>
        </div>
    </section>
@endsection

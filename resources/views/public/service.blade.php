@extends('layouts.public')
@section('title', $service->name)
@section('content')
    <section class="relative mx-auto max-w-6xl px-5 py-10 lg:px-8 lg:py-16">
        <a href="{{ route('services.index') }}" class="group inline-flex items-center gap-2 text-xs font-semibold text-olive-800">
            <span class="transition-transform duration-300 group-hover:-translate-x-1" aria-hidden="true">←</span> Semua layanan
        </a>
        <div class="mt-7 grid items-center gap-10 lg:grid-cols-[1.02fr_.98fr] lg:gap-14">
            <div>
                <p class="eyebrow">{{ $service->categoryLabel() }}</p>
                <h1 class="mt-2 font-display text-4xl leading-tight sm:text-5xl">{{ $service->name }}</h1>
                <p class="mt-5 max-w-2xl text-sm leading-7 text-ink-600">{{ $service->description ?: 'Layanan ini dilakukan berdasarkan pemeriksaan material dan kondisi aktual sepatu.' }}</p>
                <div class="mt-8 flex flex-wrap items-end gap-x-10 gap-y-4 border-y border-line py-5">
                    <div>
                        <p class="text-[10px] font-semibold tracking-widest text-ink-400 uppercase">Estimasi harga</p>
                        <p class="mt-1 font-display text-3xl">{{ $service->priceLabel() }}</p>
                    </div>
                    <div>
                        <p class="text-[10px] font-semibold tracking-widest text-ink-400 uppercase">Perkiraan waktu</p>
                        <p class="mt-2 text-sm font-semibold">{{ $service->estimatedLabel() }}</p>
                    </div>
                </div>
                <p class="mt-5 text-xs leading-6 text-ink-500">Harga akhir mengikuti hasil pemeriksaan sepatu dan persetujuan Anda. Memilih layanan ini belum membuat pesanan final atau membebankan biaya.</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="btn-primary">Booking pemeriksaan</a>
                    <a href="{{ route('services.index') }}" class="btn-secondary">Lihat layanan lain</a>
                </div>
                <div class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-[11px] text-ink-500">
                    <span class="inline-flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-olive-500"></span>Diperiksa sebelum treatment</span>
                    <span class="inline-flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-olive-500"></span>Persetujuan biaya lebih dulu</span>
                </div>
            </div>
            <figure x-data="tiltFrame(3)" x-on:pointermove="move($event)" x-on:pointerleave="reset()" class="group overflow-hidden rounded-[2rem] border border-line bg-paper shadow-card transition-transform duration-300 ease-out" :style="style">
                <div class="overflow-hidden">
                    <img src="{{ $service->imageUrl() }}" alt="Ilustrasi suasana layanan {{ $service->name }}" class="aspect-[4/3] w-full object-cover {{ $service->imagePositionClass() }} transition duration-700 group-hover:scale-[1.04]" width="1600" height="1200" fetchpriority="high">
                </div>
                <figcaption class="border-t border-line px-5 py-3 text-[10px] leading-4 text-ink-500">Ilustrasi suasana perawatan {{ strtolower($service->categoryLabel()) }}. Bukan dokumentasi hasil pelanggan.</figcaption>
            </figure>
        </div>

        <div class="mt-14 border-t border-line pt-8" data-reveal>
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">Alur layanan</p>
                    <h2 class="mt-2 font-display text-3xl leading-tight">Tiga langkah yang transparan.</h2>
                </div>
                <p class="max-w-sm text-xs leading-5 text-ink-500">Klik setiap langkah untuk melihat apa yang terjadi sebelum dan sesudah pengerjaan.</p>
            </div>

            @php
                $steps = [
                    ['number' => '01', 'title' => 'Pemeriksaan kondisi', 'description' => 'Material, tingkat kotoran, dan kerusakan ditinjau sebelum tindakan ditentukan.', 'detail' => 'Tim mencatat kondisi awal melalui foto dan inspeksi. Material seperti kulit, suede, kanvas, atau mesh membutuhkan pendekatan berbeda, sehingga rekomendasi tidak disamaratakan.'],
                    ['number' => '02', 'title' => 'Persetujuan Anda', 'description' => 'Rekomendasi dan biaya disampaikan terlebih dahulu sebelum pengerjaan dimulai.', 'detail' => 'Anda menerima rincian layanan, estimasi biaya, dan perkiraan waktu. Treatment baru dimulai setelah Anda menyetujui. Jika ditemukan kebutuhan tambahan di tengah proses, persetujuan baru diminta.'],
                    ['number' => '03', 'title' => 'Dokumentasi & aftercare', 'description' => 'Progres tercatat dan panduan perawatan menyertai hasil di Care Passport.', 'detail' => 'Setiap tahap pengerjaan dan hasil akhir didokumentasikan. Setelah sepatu selesai, Anda mendapat panduan perawatan agar hasilnya bertahan lebih lama.'],
                ];
            @endphp

            <div x-data="{ open: 0 }" class="mt-8 grid gap-4 lg:grid-cols-3">
                @foreach ($steps as $index => $step)
                    <div class="overflow-hidden rounded-2xl border transition-colors duration-300" x-bind:class="open === {{ $index }} ? 'border-olive-300 bg-paper shadow-card' : 'border-line bg-canvas'">
                        <button type="button" x-on:click="open = open === {{ $index }} ? null : {{ $index }}"
                                x-bind:aria-expanded="open === {{ $index }} ? 'true' : 'false'" aria-controls="service-step-{{ $index }}"
                                class="flex w-full items-center gap-4 px-5 py-5 text-left">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border text-xs font-semibold transition-colors duration-300"
                                  x-bind:class="open === {{ $index }} ? 'border-olive-600 bg-olive-600 text-white' : 'border-line-strong bg-paper text-olive-800'">{{ $step['number'] }}</span>
                            <span class="flex-1 font-display text-2xl leading-tight">{{ $step['title'] }}</span>
                            <span class="text-lg leading-none text-ink-400 transition-transform duration-300" x-bind:class="open === {{ $index }} ? 'rotate-45' : ''" aria-hidden="true">+</span>
                        </button>
                        <div id="service-step-{{ $index }}" x-show="open === {{ $index }}" @if ($index !== 0) x-cloak @endif x-transition.opacity.duration.250ms class="px-5 pb-6 pl-19">
                            <p class="text-xs leading-5 text-ink-600">{{ $step['description'] }}</p>
                            <p class="mt-3 border-t border-line pt-3 text-xs leading-5 text-ink-500">{{ $step['detail'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="mt-12 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-ink-950 px-6 py-6 text-paper" data-reveal>
            <div>
                <p class="font-display text-2xl">Siap memulai perawatan?</p>
                <p class="mt-1 text-xs text-ink-300">Buat akun untuk memilih jadwal penyerahan dan memantau progres sepatu Anda.</p>
            </div>
            <a href="{{ route('register') }}" class="btn-primary">Mulai booking</a>
        </div>
    </section>
@endsection

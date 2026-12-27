@extends('layouts.public')
@section('title', 'Cara Kerja')
@section('content')
    @php
        $steps = [
            [
                'number' => '01',
                'title' => 'Kirim kebutuhan',
                'description' => 'Pilih layanan atau minta pemeriksaan. Informasikan jenis sepatu dan keluhan yang terlihat.',
                'detail' => 'Buat akun pelanggan, lalu pilih layanan yang sesuai atau minta pemeriksaan terlebih dahulu. Anda dapat menambahkan beberapa pasang sepatu beserta foto kondisi awalnya.',
                'image' => 'images/hero-sneaker.jpg',
                'alt' => 'Sepatu kulit di atas latar gelap sebagai ilustrasi awal perawatan',
            ],
            [
                'number' => '02',
                'title' => 'Serahkan sepatu',
                'description' => 'Tim mengatur penyerahan sesuai metode dan jadwal yang disepakati.',
                'detail' => 'Pilih jadwal penyerahan yang tersedia. Permintaan booking dikonfirmasi manual oleh tim agar kapasitas dan jadwal benar-benar siap.',
                'image' => 'images/service-cleaning.jpg',
                'alt' => 'Sepatu sneaker putih sebagai ilustrasi penyerahan sepatu',
            ],
            [
                'number' => '03',
                'title' => 'Pemeriksaan dan estimasi',
                'description' => 'Kondisi sepatu ditinjau. Rekomendasi layanan, estimasi biaya, dan waktu disampaikan kepada Anda.',
                'detail' => 'Material, tingkat kotoran, dan kerusakan diperiksa. Anda menerima rekomendasi yang disesuaikan dengan kondisi aktual, bukan paket yang disamaratakan.',
                'image' => 'images/atelier-craft.jpg',
                'alt' => 'Pengrajin memeriksa dan mengerjakan jahitan sepatu kulit di bengkel',
            ],
            [
                'number' => '04',
                'title' => 'Persetujuan',
                'description' => 'Treatment hanya dimulai setelah Anda menyetujui pekerjaan dan biaya. Layanan tambahan membutuhkan persetujuan baru.',
                'detail' => 'Tinjau rincian layanan dan biaya di akun Anda, lalu setujui atau ajukan pertanyaan. Jika saat pengerjaan ditemukan kebutuhan tambahan, persetujuan baru akan diminta lebih dulu.',
                'image' => 'images/service-restoration.jpg',
                'alt' => 'Proses memoles sepatu kulit sebagai ilustrasi tahap persetujuan layanan',
            ],
            [
                'number' => '05',
                'title' => 'Treatment dan quality check',
                'description' => 'Tim mencatat pengerjaan dan melakukan pemeriksaan akhir sesuai layanan.',
                'detail' => 'Progres pengerjaan terdokumentasi, termasuk foto dan catatan inspeksi. Sebelum diserahkan kembali, sepatu melewati pemeriksaan akhir.',
                'image' => 'images/process-care.jpg',
                'alt' => 'Pembersihan detail sepatu dengan sikat di meja kerja',
            ],
            [
                'number' => '06',
                'title' => 'Ambil dan lanjutkan perawatan',
                'description' => 'Lihat dokumentasi dan panduan perawatan, lalu ambil sepatu sesuai instruksi.',
                'detail' => 'Dokumentasi hasil dan panduan aftercare tersimpan di Care Passport pelanggan. Anda dapat mengikuti instruksi pengambilan dari tim.',
                'image' => 'images/service-repair.jpg',
                'alt' => 'Sepatu kulit yang telah dirawat dalam close-up sebagai ilustrasi hasil akhir',
            ],
        ];
    @endphp

    <section class="relative overflow-hidden border-b border-line bg-canvas">
        <div class="pointer-events-none absolute -top-24 right-0 h-72 w-72 rounded-full bg-olive-200/40 blur-3xl"></div>
        <div class="relative mx-auto grid max-w-7xl items-center gap-10 px-5 py-12 lg:grid-cols-[1fr_.95fr] lg:px-8 lg:py-16">
            <div class="animate-fade-up">
                <p class="eyebrow">Cara kerja</p>
                <h1 class="mt-2 max-w-2xl font-display text-4xl leading-tight sm:text-5xl">Dari pemeriksaan hingga perawatan.</h1>
                <p class="mt-5 max-w-2xl text-sm leading-6 text-ink-600">Setiap keputusan layanan dan harga dikonfirmasi sebelum pekerjaan dilanjutkan.</p>
                <div class="mt-8 rounded-2xl border border-line bg-paper p-5 shadow-card" data-reveal>
                    <p class="font-display text-2xl">Tidak ada kejutan biaya.</p>
                    <p class="mt-2 text-xs leading-5 text-ink-500">Jika saat pengerjaan ditemukan kebutuhan tambahan, persetujuan baru akan diminta sebelum layanan tambahan dikerjakan.</p>
                </div>
                <div class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-xs text-ink-500">
                    <span class="inline-flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-olive-500"></span>Enam langkah yang terdokumentasi</span>
                    <span class="inline-flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-olive-500"></span>Persetujuan di setiap tahap penting</span>
                </div>
            </div>
            <figure class="group overflow-hidden rounded-[2rem] border border-line bg-paper shadow-card">
                <div class="overflow-hidden">
                    <img src="{{ asset('images/process-care.jpg') }}" alt="Pembersihan detail sepatu dengan sikat di meja kerja" class="aspect-[16/10] w-full object-cover transition duration-700 group-hover:scale-[1.04]" width="1600" height="1067" fetchpriority="high">
                </div>
                <figcaption class="border-t border-line px-5 py-3 text-[10px] leading-4 text-ink-500">Ilustrasi suasana perawatan di bengkel Calseus Lab.</figcaption>
            </figure>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16" x-data="processExplorer({{ json_encode($steps, JSON_UNESCAPED_UNICODE) }})">
        <div class="grid gap-8 lg:grid-cols-[.92fr_1.08fr] lg:gap-12">
            <div>
                <p class="eyebrow">Enam langkah</p>
                <h2 class="mt-2 font-display text-3xl leading-tight sm:text-4xl">Ikuti perjalanan sepatu Anda.</h2>
                <p class="mt-3 max-w-lg text-sm leading-6 text-ink-600">Pilih langkah untuk melihat apa yang terjadi pada setiap tahap, dari permintaan awal hingga aftercare.</p>

                <ol class="mt-8 space-y-2">
                    @foreach ($steps as $index => $step)
                        <li>
                            <button type="button" x-on:click="active = {{ $index }}" x-bind:aria-current="active === {{ $index }} ? 'step' : 'false'"
                                    class="group flex w-full items-center gap-4 rounded-2xl border px-4 py-3.5 text-left transition-all duration-300"
                                    x-bind:class="active === {{ $index }} ? 'border-olive-300 bg-paper shadow-card' : 'border-transparent bg-paper/50 hover:border-line hover:bg-paper'">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border text-[11px] font-semibold transition-colors duration-300"
                                      x-bind:class="active === {{ $index }} ? 'border-olive-600 bg-olive-600 text-white' : 'border-line-strong bg-canvas text-olive-800'">{{ $step['number'] }}</span>
                                <span class="flex-1 text-sm font-semibold transition-colors" x-bind:class="active === {{ $index }} ? 'text-ink-950' : 'text-ink-600 group-hover:text-ink-950'">{{ $step['title'] }}</span>
                                <span class="text-xs transition-all duration-300" x-bind:class="active === {{ $index }} ? 'translate-x-0 text-olive-700 opacity-100' : '-translate-x-1 text-ink-300 opacity-0 group-hover:translate-x-0 group-hover:opacity-100'" aria-hidden="true">→</span>
                            </button>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-7">
                    <div class="flex items-center justify-between text-[10px] font-semibold tracking-widest text-ink-400 uppercase">
                        <span>Progres langkah</span>
                        <span class="tabular-nums" x-text="`${active + 1} / ${steps.length}`">1 / {{ count($steps) }}</span>
                    </div>
                    <div class="mt-2 h-1 overflow-hidden rounded-full bg-sand">
                        <div class="h-full rounded-full bg-olive-600 transition-all duration-500 ease-out" x-bind:style="`width: ${progress}%`" style="width: {{ 100 / count($steps) }}%"></div>
                    </div>
                </div>
            </div>

            <div class="lg:sticky lg:top-28 lg:self-start">
                <div class="overflow-hidden rounded-[2rem] border border-line bg-paper shadow-card">
                    @foreach ($steps as $index => $step)
                        <div x-show="active === {{ $index }}" @if ($index !== 0) x-cloak @endif x-transition.opacity.duration.300ms>
                            <div class="relative aspect-[16/10] overflow-hidden bg-ink-900">
                                <img src="{{ asset($step['image']) }}" alt="{{ $step['alt'] }}" class="h-full w-full object-cover" width="1600" height="1000" loading="lazy">
                                <div class="absolute inset-0 bg-gradient-to-t from-ink-950/70 via-transparent to-transparent"></div>
                                <span class="absolute top-4 left-4 rounded-full bg-paper/95 px-3 py-1 text-[10px] font-semibold tracking-widest text-ink-600 uppercase backdrop-blur">Langkah {{ $step['number'] }}</span>
                            </div>
                            <div class="p-6 sm:p-8">
                                <p class="eyebrow">Langkah {{ $step['number'] }} dari {{ count($steps) }}</p>
                                <h3 class="mt-2 font-display text-3xl leading-tight">{{ $step['title'] }}</h3>
                                <p class="mt-3 text-sm leading-6 text-ink-600">{{ $step['description'] }}</p>
                                <p class="mt-4 border-t border-line pt-4 text-xs leading-5 text-ink-500">{{ $step['detail'] }}</p>
                            </div>
                        </div>
                    @endforeach

                    <div class="flex items-center justify-between gap-3 border-t border-line bg-canvas px-5 py-4 sm:px-6">
                        <button type="button" x-on:click="prev()" class="btn-secondary btn-sm" aria-label="Langkah sebelumnya">
                            <span aria-hidden="true">←</span> Sebelumnya
                        </button>
                        <div class="flex items-center gap-1.5" aria-hidden="true">
                            @foreach ($steps as $index => $step)
                                <button type="button" x-on:click="active = {{ $index }}" tabindex="-1" class="h-1.5 rounded-full transition-all duration-300"
                                        x-bind:class="active === {{ $index }} ? 'w-5 bg-olive-600' : 'w-1.5 bg-line-strong hover:bg-olive-400'"></button>
                            @endforeach
                        </div>
                        <button type="button" x-on:click="next()" class="btn-primary btn-sm" aria-label="Langkah berikutnya">
                            Berikutnya <span aria-hidden="true">→</span>
                        </button>
                    </div>
                </div>
                <p class="mt-3 px-1 text-[10px] leading-4 text-ink-400">Foto pada langkah-langkah ini adalah ilustrasi suasana perawatan, bukan dokumentasi pelanggan tertentu.</p>
            </div>
        </div>
    </section>

    <section class="border-y border-line bg-canvas">
        <div class="mx-auto grid max-w-7xl gap-8 px-5 py-14 lg:grid-cols-[.8fr_1.2fr] lg:px-8 lg:py-16">
            <div data-reveal>
                <p class="eyebrow">Pertanyaan umum</p>
                <h2 class="mt-2 font-display text-3xl leading-tight sm:text-4xl">Hal yang sering ditanyakan.</h2>
                <p class="mt-3 max-w-sm text-sm leading-6 text-ink-600">Penjelasan singkat mengenai estimasi, persetujuan, dan pemantauan pengerjaan.</p>
            </div>
            <div class="divide-y divide-line rounded-2xl border border-line bg-paper" data-reveal>
                @foreach ([
                    ['Apakah harga di katalog sudah final?', 'Belum. Harga di katalog adalah estimasi. Harga akhir ditentukan setelah sepatu diperiksa dan Anda menyetujui rekomendasi yang disampaikan.'],
                    ['Bagaimana jika ditemukan kerusakan tambahan?', 'Tim akan menyampaikan temuan dan rekomendasi tambahan terlebih dahulu. Pekerjaan tambahan tidak dimulai tanpa persetujuan baru dari Anda.'],
                    ['Apakah saya bisa memantau pengerjaan?', 'Bisa. Progres, dokumentasi, status pembayaran, dan panduan perawatan tersedia di akun pelanggan Anda melalui Care Passport.'],
                ] as [$question, $answer])
                    <details class="group px-5 py-5 sm:px-6">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-semibold text-ink-900 [&::-webkit-details-marker]:hidden">
                            {{ $question }}
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-line-strong text-ink-500 transition-all duration-300 group-open:rotate-45 group-open:border-olive-600 group-open:bg-olive-600 group-open:text-white" aria-hidden="true">+</span>
                        </summary>
                        <p class="mt-3 max-w-2xl text-xs leading-6 text-ink-600">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-5 py-12 lg:px-8 lg:py-16">
        <div class="relative isolate overflow-hidden rounded-[2rem] bg-ink-950 px-6 py-10 text-paper sm:px-10 sm:py-12" data-reveal>
            <img src="{{ asset('images/atelier-craft.jpg') }}" alt="" class="animate-kenburns absolute inset-0 h-full w-full object-cover opacity-30" width="1600" height="1200" loading="lazy">
            <div class="absolute inset-0 bg-gradient-to-r from-ink-950 via-ink-950/85 to-ink-950/35"></div>
            <div class="relative flex flex-wrap items-center justify-between gap-6">
                <div class="max-w-xl">
                    <p class="text-[10px] font-semibold tracking-[.24em] text-beige uppercase">Mulai dari sini</p>
                    <h2 class="mt-3 font-display text-3xl leading-tight sm:text-4xl">Siap memulai perawatan?</h2>
                    <p class="mt-3 text-sm leading-6 text-ink-300">Buat akun dan pilih jadwal penyerahan sepatu. Tim akan mengonfirmasi permintaan Anda.</p>
                </div>
                <a href="{{ route('register') }}" class="btn-primary">Buat janji konsultasi</a>
            </div>
        </div>
    </section>
@endsection

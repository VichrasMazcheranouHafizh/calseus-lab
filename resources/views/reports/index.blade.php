@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
    @php
        $reports = [
            ['route' => 'reports.analytics', 'icon' => 'chart-line', 'title' => 'Operasional & Analitik', 'desc' => 'Pesanan masuk, pasang sepatu, omzet, capaian target, layanan populer, pelanggan berulang, dan pemanfaatan jam kerja.'],
            ['route' => 'reports.profit-loss', 'icon' => 'scale', 'title' => 'Laba Rugi', 'desc' => 'Surplus akuntansi dan surplus ekonomi: pendapatan pesanan selesai, HPP bahan, beban operasional, penyusutan, dan estimasi tenaga kerja pemilik.'],
            ['route' => 'reports.cash-flow', 'icon' => 'arrow-left-right', 'title' => 'Arus Kas', 'desc' => 'Saldo kas awal, penerimaan pelanggan per metode, pengembalian dana, pengeluaran kas, dan saldo kas akhir.'],
            ['route' => 'reports.balance-sheet', 'icon' => 'landmark', 'title' => 'Neraca', 'desc' => 'Posisi aset, kewajiban, dan ekuitas per tanggal. Tersedia setelah saldo awal tervalidasi dan seimbang.'],
            ['route' => 'reports.cogs', 'icon' => 'calculator', 'title' => 'HPP per Layanan', 'desc' => 'Harga pokok bahan aktual tiap layanan pada pesanan selesai beserta margin kotornya.'],
            ['route' => 'reports.revenue', 'icon' => 'trending-up', 'title' => 'Pendapatan per Layanan', 'desc' => 'Kontribusi pendapatan tiap layanan berdasarkan harga yang disetujui pelanggan.'],
            ['route' => 'reports.expenses', 'icon' => 'receipt', 'title' => 'Pengeluaran', 'desc' => 'Rekap pengeluaran kas dan nonkas per kategori beserta rincian transaksi.'],
            ['route' => 'reports.monthly', 'icon' => 'calendar-range', 'title' => 'Laporan Bulanan', 'desc' => 'Rekap bulanan laba rugi, surplus ekonomi, dan arus kas untuk beberapa bulan sekaligus.'],
        ];
    @endphp

    <x-page-header
        eyebrow="Keuangan"
        title="Laporan"
        subtitle="Laporan disusun dari transaksi yang tercatat di sistem. Baseline proposal (17 pasang/minggu) dan target (20 pasang/minggu) hanya menjadi acuan perencanaan, bukan data transaksi. Setiap laporan dapat diekspor ke CSV atau PDF."
    />

    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($reports as $report)
            <a href="{{ route($report['route']) }}" class="card group flex items-start gap-4 p-5 transition hover:border-line-strong hover:shadow-pop">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-canvas text-ink-700 transition group-hover:bg-ink-900 group-hover:text-paper">
                    <x-icon :name="$report['icon']" class="h-5 w-5" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="flex items-center justify-between gap-2">
                        <span class="text-sm font-semibold text-ink-900">{{ $report['title'] }}</span>
                        <x-icon name="arrow-up-right" class="h-4 w-4 shrink-0 text-ink-300 transition group-hover:text-ink-900" />
                    </span>
                    <span class="mt-1 block text-xs leading-relaxed text-ink-500">{{ $report['desc'] }}</span>
                </span>
            </a>
        @endforeach
    </div>

    <div class="mt-6 rounded-2xl border border-line bg-paper px-5 py-4 text-xs leading-relaxed text-ink-500">
        <p class="font-semibold text-ink-800">Catatan kebijakan akuntansi</p>
        <p class="mt-1">Pendapatan diakui saat pesanan selesai (harga disetujui). Pembelian bahan dan aset merupakan arus keluar kas, tetapi bahan baru menjadi HPP saat dipakai pada pesanan selesai. Estimasi tenaga kerja pemilik dihitung dari jam kerja tercatat dan bersifat nonkas. <a href="{{ route('settings.index') }}" class="link font-semibold">Atur saldo awal dan tarif di Pengaturan</a>.</p>
    </div>
@endsection

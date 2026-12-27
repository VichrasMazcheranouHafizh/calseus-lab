@extends('layouts.app')

@section('title', 'Dasbor')

@php
    $user = auth()->user();
    $canFinance = $user->hasAnyRole(['owner', 'finance']);
    $wt = $data['weekly_target'];
    $a = $data['analytics'];
    $pl = $data['pl'];
    $queueCards = [
        ['label' => 'Intake & inspeksi', 'value' => $data['queue']['intake'], 'icon' => 'clipboard-pen-line', 'status' => 'queue', 'hint' => 'Baru / inspeksi'],
        ['label' => 'Menunggu persetujuan', 'value' => $data['queue']['waiting_approval'], 'icon' => 'hourglass', 'status' => 'waiting_approval', 'hint' => 'Perlu konfirmasi pelanggan'],
        ['label' => 'Disetujui, siap dikerjakan', 'value' => $data['queue']['approved'], 'icon' => 'badge-check', 'status' => 'approved', 'hint' => 'Belum mulai dikerjakan'],
        ['label' => 'Sedang dikerjakan', 'value' => $data['queue']['in_progress'], 'icon' => 'hammer', 'status' => 'in_progress', 'hint' => 'Di meja operator'],
        ['label' => 'Quality Control', 'value' => $data['queue']['quality_control'], 'icon' => 'shield-check', 'status' => 'quality_control', 'hint' => 'Menunggu pemeriksaan akhir'],
        ['label' => 'Siap diambil', 'value' => $data['queue']['ready_for_pickup'], 'icon' => 'package-check', 'status' => 'ready_for_pickup', 'hint' => 'Menunggu pelanggan'],
    ];
@endphp

@section('content')
    <x-page-header
        eyebrow="Ringkasan operasional"
        title="Dasbor Calseus Lab"
        subtitle="Pantau antrean pesanan, target mingguan, dan kondisi keuangan dari data yang benar-benar tercatat."
    >
        <x-slot:actions>
            @if ($user->hasAnyRole(['owner', 'operator']))
                <a href="{{ route('orders.create') }}" class="btn-primary">
                    <x-icon name="plus" class="h-4 w-4" />Pesanan baru
                </a>
            @endif
            <a href="{{ route('reports.index') }}" class="btn-secondary">
                <x-icon name="file-bar-chart-2" class="h-4 w-4" />Laporan
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 flex flex-col gap-3 rounded-2xl border border-line bg-paper p-4 shadow-card lg:flex-row lg:items-center lg:justify-between">
        <div>
            <p class="text-sm font-semibold text-ink-900">Periode laporan: {{ format_date($period['start']) }} – {{ format_date($period['end']) }}</p>
            <p class="mt-0.5 text-xs text-ink-500">{{ $period['label'] }} · Omzet diakui saat pesanan selesai, bukan saat pembayaran diterima.</p>
        </div>
        @include('partials.period-filter', ['period' => $period])
    </div>

    {{-- Target mingguan --}}
    <div class="mb-5 grid gap-5 xl:grid-cols-[1.25fr_1fr]">
        <div class="card overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Target mingguan berjalan</h2>
                    <p class="mt-0.5 text-xs text-ink-500">Minggu {{ format_date($wt['start']) }} – {{ format_date($wt['end']) }}</p>
                </div>
                <x-badge :tone="$wt['pct'] >= 100 ? 'olive' : ($wt['pct'] >= 60 ? 'warning' : 'neutral')">{{ rtrim(rtrim(number_format($wt['pct'], 1, ',', '.'), '0'), ',') }}% dari target</x-badge>
            </div>
            <div class="card-body">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <p class="stat-label">Pasang masuk minggu ini</p>
                        <p class="stat-value">{{ number_format($wt['pairs'], 0, ',', '.') }} <span class="text-sm font-medium text-ink-400">/ {{ number_format($wt['target_shoes'], 0, ',', '.') }} pasang</span></p>
                    </div>
                    <div>
                        <p class="stat-label">Omzet selesai minggu ini</p>
                        <p class="stat-value">{{ rupiah($wt['revenue']) }}</p>
                        <p class="mt-1 text-xs text-ink-500">Target {{ rupiah($wt['target_revenue']) }}</p>
                    </div>
                    <div>
                        <p class="stat-label">Referensi proposal</p>
                        <p class="mt-2 text-sm font-semibold text-ink-700">{{ rtrim(rtrim(number_format($wt['baseline_shoes'], 0, ',', '.'), '0'), ',') }} pasang · {{ rupiah($wt['baseline_revenue']) }}</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-ink-400">Baseline proposal — bukan transaksi aktual.</p>
                    </div>
                </div>
                <div class="mt-5">
                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-sand" role="progressbar" aria-valuenow="{{ $wt['pct'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Capaian target pasang mingguan">
                        <div class="h-full rounded-full {{ $wt['pct'] >= 100 ? 'bg-olive-500' : 'bg-ink-800' }}" style="width: {{ max(2, $wt['pct']) }}%"></div>
                    </div>
                    <div class="mt-1.5 flex justify-between text-[11px] text-ink-400">
                        <span>0</span>
                        <span>Target {{ number_format($wt['target_shoes'], 0, ',', '.') }} pasang/minggu</span>
                    </div>
                </div>
                <p class="mt-4 text-xs leading-relaxed text-ink-500">
                    Target dan baseline dapat diubah owner di menu Pengaturan. Angka baseline (17 pasang ≈ Rp515.000) dan target proposal (20 pasang ≈ Rp606.000) hanya acuan perencanaan.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 xl:grid-cols-2">
            <x-stat label="Pesanan masuk hari ini" :value="number_format($data['orders_today'], 0, ',', '.')" icon="inbox" hint="Tidak termasuk pesanan batal" />
            <x-stat label="Pasang sepatu dalam proses" :value="number_format($data['pairs_in_process'], 0, ',', '.')" icon="footprints" hint="Status disetujui s.d. siap diambil" />
            <x-stat label="Pasang selesai (periode)" :value="number_format($data['completed_pairs'], 0, ',', '.')" icon="package-check" tone="olive" hint="Berdasarkan tanggal selesai" />
            <x-stat label="Pelanggan aktif" :value="number_format($data['customers_total'], 0, ',', '.')" icon="users" hint="Belum diarsipkan" />
        </div>
    </div>

    @if ($canFinance && $data['pending_cash_liability'] > 0.009)
        <x-alert tone="warning" class="mb-5">
            <span class="font-semibold">Kewajiban pengembalian dana {{ rupiah($data['pending_cash_liability']) }}.</span>
            Ada pembayaran pada pesanan yang dibatalkan dan belum dikembalikan kepada pelanggan. Catat pengembalian dana dari halaman detail pesanan.
        </x-alert>
    @endif

    {{-- KPI keuangan periode --}}
    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Omzet (pesanan selesai)" :value="rupiah($pl['revenue'])" icon="banknote" :hint="$pl['completed_orders'].' pesanan selesai pada periode ini'" tone="default" />
        <x-stat label="Laba kotor" :value="rupiah($pl['gross_profit'])" icon="trending-up" :tone="$pl['gross_profit'] >= 0 ? 'olive' : 'danger'" :hint="'Margin ' . ($pl['gross_margin_pct'] !== null ? number_format($pl['gross_margin_pct'], 1, ',', '.').'%' : '—') . ' · HPP ' . rupiah($pl['cogs'])" />
        <x-stat label="Surplus akuntansi" :value="rupiah($pl['accounting_surplus'])" icon="scale" :tone="$pl['accounting_surplus'] >= 0 ? 'default' : 'danger'" :hint="'Setelah beban ' . rupiah($pl['total_operating_expenses'])" />
        <x-stat label="Surplus ekonomi" :value="rupiah($pl['economic_surplus'])" icon="user-round-cog" :tone="$pl['economic_surplus'] >= 0 ? 'olive' : 'danger'" :hint="'Setelah estimasi tenaga kerja pemilik ' . rupiah($pl['owner_labor_cost'])" />
    </div>

    {{-- Antrean --}}
    <div class="card mb-5">
        <div class="card-header">
            <div>
                <h2 class="card-title">Antrean pesanan saat ini</h2>
                <p class="mt-0.5 text-xs text-ink-500">Angka langsung dari status pesanan, bukan periode laporan.</p>
            </div>
            <a href="{{ route('work.index') }}" class="btn-secondary btn-sm">
                <x-icon name="hammer" class="h-3.5 w-3.5" />Papan pengerjaan
            </a>
        </div>
        <div class="grid grid-cols-2 gap-px bg-line sm:grid-cols-3 xl:grid-cols-6">
            @foreach ($queueCards as $card)
                <a href="{{ route('orders.index', ['status' => $card['status']]) }}" class="group bg-paper p-4 transition hover:bg-canvas">
                    <div class="flex items-center justify-between">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-canvas text-ink-500 transition group-hover:bg-sand group-hover:text-ink-900">
                            <x-icon :name="$card['icon']" class="h-4 w-4" />
                        </span>
                        <x-icon name="arrow-up-right" class="h-4 w-4 text-ink-300 transition group-hover:text-ink-700" />
                    </div>
                    <p class="mt-3 text-2xl font-semibold tracking-tight text-ink-900 tabular-nums">{{ $card['value'] }}</p>
                    <p class="mt-0.5 text-[13px] font-medium text-ink-700">{{ $card['label'] }}</p>
                    <p class="mt-0.5 text-[11px] text-ink-400">{{ $card['hint'] }}</p>
                </a>
            @endforeach
        </div>
    </div>

    {{-- Grafik --}}
    <div class="mb-5 grid gap-5 xl:grid-cols-2">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Pasang sepatu masuk per minggu</h2>
                    <p class="mt-0.5 text-xs text-ink-500">8 minggu terakhir (Senin–Minggu), tidak termasuk pesanan batal.</p>
                </div>
                <x-badge tone="beige">Pasang</x-badge>
            </div>
            <div class="card-body pt-6">
                <x-bar-chart :bars="$data['weekly_chart']" format="int" :height="130" />
                <p class="mt-4 text-[11px] text-ink-400">Arahkan kursor ke batang untuk melihat rentang minggu dan jumlah pesanan selesai.</p>
            </div>
        </div>
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Omzet pesanan selesai per bulan</h2>
                    <p class="mt-0.5 text-xs text-ink-500">6 bulan terakhir berdasarkan tanggal selesai pesanan.</p>
                </div>
                <x-badge tone="beige">Rupiah</x-badge>
            </div>
            <div class="card-body pt-6">
                <x-bar-chart :bars="$data['monthly_chart']" format="money" :height="130" accent="olive" />
                <p class="mt-4 text-[11px] text-ink-400">Omzet diakui saat pesanan berstatus Selesai, bukan saat uang diterima.</p>
            </div>
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-[1.35fr_1fr]">
        {{-- Pesanan terbaru --}}
        <div class="card overflow-hidden">
            <div class="card-header">
                <h2 class="card-title">Pesanan terbaru</h2>
                <a href="{{ route('orders.index') }}" class="link-muted inline-flex items-center gap-1 text-xs font-semibold">
                    Semua pesanan <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                </a>
            </div>
            @if ($data['recent_orders']->isEmpty())
                <x-empty-state icon="clipboard-list" title="Belum ada pesanan" description="Pesanan yang dibuat melalui intake akan tampil di sini." />
            @else
                <div class="table-wrap">
                    <table class="table table-compact">
                        <thead>
                            <tr>
                                <th>No. Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Status</th>
                                <th>Pembayaran</th>
                                <th class="text-right">Total</th>
                                <th>Masuk</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['recent_orders'] as $order)
                                @php $pay = $order->paymentSummary(); @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('orders.show', $order) }}" class="link font-mono text-xs">{{ $order->order_number }}</a>
                                    </td>
                                    <td>
                                        <p class="font-medium text-ink-900">{{ $order->customer?->name ?? 'Pelanggan dihapus' }}</p>
                                        <p class="text-[11px] text-ink-400">{{ $order->customer?->customer_code }}</p>
                                    </td>
                                    <td><x-badge :tone="$order->status_tone">{{ $order->status_label }}</x-badge></td>
                                    <td><x-badge :tone="$pay['tone']">{{ $pay['label'] }}</x-badge></td>
                                    <td class="text-right font-medium text-ink-900 tabular-nums">{{ $order->approved_total !== null ? rupiah($order->approved_total) : '—' }}</td>
                                    <td class="whitespace-nowrap text-xs text-ink-500">{{ format_date($order->created_at) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="space-y-5">
            {{-- Kinerja layanan --}}
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Layanan terlaris (periode)</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Dari pesanan selesai pada periode terpilih.</p>
                    </div>
                </div>
                <div class="card-body">
                    @if ($data['service_rows']->isEmpty())
                        <p class="text-sm text-ink-500">Belum ada layanan selesai pada periode ini.</p>
                    @else
                        @php $maxRevenue = max(1, (float) $data['service_rows']->max('revenue')); @endphp
                        <ul class="space-y-3.5">
                            @foreach ($data['service_rows']->take(6) as $row)
                                <li>
                                    <div class="flex items-baseline justify-between gap-3 text-sm">
                                        <span class="truncate font-medium text-ink-800">{{ $row['service_name'] }}</span>
                                        <span class="shrink-0 text-right tabular-nums">
                                            <span class="font-semibold text-ink-900">{{ rupiah($row['revenue']) }}</span>
                                            <span class="ml-1 text-xs text-ink-400">· {{ $row['qty'] }}×</span>
                                        </span>
                                    </div>
                                    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-sand">
                                        <div class="h-full rounded-full bg-ink-800" style="width: {{ max(4, round($row['revenue'] / $maxRevenue * 100)) }}%"></div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            {{-- Stok menipis --}}
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Stok menipis</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Bahan aktif dengan stok di bawah atau sama dengan minimum.</p>
                    </div>
                    <a href="{{ route('materials.index', ['low' => 1]) }}" class="link-muted text-xs font-semibold">Lihat semua</a>
                </div>
                <div class="card-body">
                    @if ($data['low_stock']->isEmpty())
                        <div class="flex items-center gap-2.5 text-sm text-ink-500">
                            <x-icon name="circle-check" class="h-4 w-4 text-olive-600" />Semua bahan aktif berada di atas stok minimum.
                        </div>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($data['low_stock'] as $material)
                                @php $out = (float) $material->stock <= 0; @endphp
                                <li class="flex items-center justify-between gap-3 py-2 first:pt-0 last:pb-0">
                                    <div class="min-w-0">
                                        <a href="{{ route('materials.show', $material) }}" class="block truncate text-sm font-medium text-ink-900 hover:underline">{{ $material->name }}</a>
                                        <p class="text-[11px] text-ink-400">Minimum {{ number_short((float) $material->min_stock, 3) }} {{ $material->unit }}</p>
                                    </div>
                                    <span class="shrink-0 {{ $out ? 'text-danger-600' : 'text-warn-600' }} text-sm font-semibold tabular-nums">
                                        {{ number_short((float) $material->stock, 3) }} {{ $material->unit }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <p class="mt-6 text-[11px] leading-relaxed text-ink-400">
        Catatan akuntansi: omzet = total disetujui pada pesanan selesai; HPP = pemakaian bahan aktual (rata-rata tertimbang) pada pesanan selesai; beban mencakup beban operasional tunai/nonkas, penghapusan bahan pesanan batal, dan penyusutan aset. Estimasi tenaga kerja pemilik bersifat nonkas dan hanya muncul di surplus ekonomi.
    </p>
@endsection

@extends('layouts.app')

@section('title', 'Laporan Operasional & Analitik')

@section('content')
    @php
        $exportQuery = request()->only(['period', 'start_date', 'end_date']);
        $csvUrl = route('reports.export', array_merge(['report' => 'analytics', 'format' => 'csv'], $exportQuery));
        $pdfUrl = route('reports.export', array_merge(['report' => 'analytics', 'format' => 'pdf'], $exportQuery));
    @endphp

    <x-page-header
        eyebrow="Laporan Keuangan"
        title="Operasional & Analitik"
        :subtitle="'Periode ' . format_date($period['start']) . ' - ' . format_date($period['end']) . ' (' . $period['label'] . '). Metrik operasional dan keuangan dari pesanan yang tercatat pada periode.'"
        :back="route('reports.index')"
        backLabel="Semua laporan"
    >
        <x-slot:actions>
            <a href="{{ $csvUrl }}" class="btn-secondary btn-sm h-[34px]"><x-icon name="file-down" class="h-3.5 w-3.5" />CSV</a>
            <a href="{{ $pdfUrl }}" class="btn-primary btn-sm h-[34px]"><x-icon name="file-text" class="h-3.5 w-3.5" />PDF</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-5 p-4">
        @include('partials.period-filter', ['period' => $period, 'action' => route('reports.analytics')])
    </div>

    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Pesanan masuk" :value="number_short($data['orders_count']) . ' pesanan'" icon="clipboard-list" :hint="number_short($data['shoes_count']) . ' pasang sepatu masuk (tanpa pesanan batal)'" />
        <x-stat label="Omzet pesanan selesai" :value="rupiah($data['revenue'])" icon="trending-up" :hint="$data['completed_orders'] . ' pesanan selesai pada periode'" />
        <x-stat label="Surplus akuntansi" :value="rupiah($data['accounting_surplus'])" icon="scale" :tone="$data['accounting_surplus'] < 0 ? 'danger' : 'default'" :hint="'Laba kotor ' . rupiah($data['gross_profit']) . ' · margin ' . ($data['gross_margin_pct'] !== null ? number_format($data['gross_margin_pct'], 1, ',', '.') . '%' : '-')" />
        <x-stat label="Surplus ekonomi" :value="rupiah($data['economic_surplus'])" icon="user-cog" :tone="$data['economic_surplus'] < 0 ? 'warning' : 'olive'" :hint="'Setelah estimasi tenaga kerja pemilik ' . rupiah($data['owner_labor_cost'])" />
    </div>

    <div class="mb-5 grid gap-5 xl:grid-cols-[1.2fr_1fr]">
        {{-- Capaian target --}}
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Capaian target pasang sepatu</h2>
                    <p class="mt-0.5 text-xs text-ink-500">Target mingguan {{ $data['target_weekly'] }} pasang dari Pengaturan. Target periode = target mingguan × {{ $data['days'] }} hari ÷ 7.</p>
                </div>
                <x-badge :tone="($data['target_attainment_pct'] ?? 0) >= 100 ? 'olive' : (($data['target_attainment_pct'] ?? 0) >= 60 ? 'warning' : 'neutral')">
                    {{ $data['target_attainment_pct'] !== null ? number_format($data['target_attainment_pct'], 1, ',', '.') . '% target' : 'Target belum diatur' }}
                </x-badge>
            </div>
            <div class="card-body space-y-4">
                @php $attainment = min(100, max(0, (float) ($data['target_attainment_pct'] ?? 0))); @endphp
                <div>
                    <div class="flex items-center justify-between text-xs text-ink-600">
                        <span>Pasang masuk: <span class="font-semibold text-ink-900">{{ number_short($data['shoes_count']) }}</span></span>
                        <span>Target periode: <span class="font-semibold text-ink-900">{{ number_short($data['period_target'], 1) }}</span></span>
                    </div>
                    <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-sand">
                        <div class="h-full rounded-full {{ $attainment >= 100 ? 'bg-olive-600' : 'bg-ink-800' }}" style="width: {{ $attainment }}%"></div>
                    </div>
                </div>
                <dl class="grid grid-cols-2 gap-3 text-xs sm:grid-cols-3">
                    <div class="rounded-xl bg-canvas px-3.5 py-3">
                        <dt class="text-ink-500">Target mingguan</dt>
                        <dd class="mt-1 text-base font-semibold text-ink-900 tabular-nums">{{ $data['target_weekly'] }} pasang</dd>
                    </div>
                    <div class="rounded-xl bg-canvas px-3.5 py-3">
                        <dt class="text-ink-500">Target periode</dt>
                        <dd class="mt-1 text-base font-semibold text-ink-900 tabular-nums">{{ number_short($data['period_target'], 1) }} pasang</dd>
                    </div>
                    <div class="rounded-xl bg-canvas px-3.5 py-3">
                        <dt class="text-ink-500">Pasang masuk</dt>
                        <dd class="mt-1 text-base font-semibold text-ink-900 tabular-nums">{{ number_short($data['shoes_count']) }} pasang</dd>
                    </div>
                </dl>
                <p class="text-[11px] leading-relaxed text-ink-400">Angka target berasal dari proposal bisnis dan hanya pembanding. Realisasi dihitung dari pesanan non-batal yang dibuat pada periode.</p>
            </div>
        </div>

        {{-- Pelanggan & waktu --}}
        <div class="card">
            <div class="card-header"><h2 class="card-title">Pelanggan &amp; waktu kerja</h2></div>
            <div class="card-body space-y-3">
                <dl class="grid grid-cols-2 gap-3 text-xs">
                    <div class="rounded-xl border border-line px-3.5 py-3">
                        <dt class="text-ink-500">Pelanggan aktif</dt>
                        <dd class="mt-1 text-lg font-semibold text-ink-900 tabular-nums">{{ number_short($data['active_customers']) }}</dd>
                    </div>
                    <div class="rounded-xl border border-line px-3.5 py-3">
                        <dt class="text-ink-500">Pelanggan baru</dt>
                        <dd class="mt-1 text-lg font-semibold text-ink-900 tabular-nums">{{ number_short($data['new_customers']) }}</dd>
                    </div>
                    <div class="rounded-xl border border-line px-3.5 py-3">
                        <dt class="text-ink-500">Pelanggan berulang</dt>
                        <dd class="mt-1 text-lg font-semibold text-ink-900 tabular-nums">{{ number_short($data['repeat_customers']) }}</dd>
                    </div>
                    <div class="rounded-xl border border-line px-3.5 py-3">
                        <dt class="text-ink-500">Tingkat berulang</dt>
                        <dd class="mt-1 text-lg font-semibold text-ink-900 tabular-nums">{{ $data['repeat_rate'] !== null ? number_format($data['repeat_rate'], 1, ',', '.') . '%' : '-' }}</dd>
                    </div>
                    <div class="rounded-xl border border-line px-3.5 py-3">
                        <dt class="text-ink-500">Jam kerja tercatat</dt>
                        <dd class="mt-1 text-lg font-semibold text-ink-900 tabular-nums">{{ number_format($data['active_hours'], 2, ',', '.') }} jam</dd>
                    </div>
                    <div class="rounded-xl border border-line px-3.5 py-3">
                        <dt class="text-ink-500">Menit / layanan selesai</dt>
                        <dd class="mt-1 text-lg font-semibold text-ink-900 tabular-nums">{{ $data['minutes_per_service'] !== null ? number_format($data['minutes_per_service'], 1, ',', '.') : '-' }}</dd>
                    </div>
                </dl>
                <p class="text-[11px] leading-relaxed text-ink-400">{{ $data['completed_services'] }} layanan selesai pada periode dengan total {{ format_duration((int) round($data['active_seconds'])) }} waktu kerja tercatat.</p>
            </div>
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-[1.5fr_1fr]">
        {{-- Kinerja layanan --}}
        <div class="card overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Kinerja layanan</h2>
                    <p class="mt-0.5 text-xs text-ink-500">Dari pesanan selesai pada periode. Margin kotor = pendapatan layanan dikurangi HPP bahan aktual layanan tersebut.</p>
                </div>
            </div>
            @if ($data['service_performance']->isEmpty())
                <x-empty-state icon="chart-line" title="Belum ada layanan selesai" description="Kinerja layanan dihitung dari pesanan berstatus selesai pada periode ini." />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Layanan</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Omzet</th>
                                <th class="text-right">HPP bahan</th>
                                <th class="text-right">Margin</th>
                                <th class="text-right">Margin %</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['service_performance'] as $row)
                                <tr>
                                    <td class="font-medium text-ink-900">{{ $row['service_name'] }}</td>
                                    <td class="text-right tabular-nums">{{ number_short($row['qty']) }}</td>
                                    <td class="text-right tabular-nums">{{ rupiah($row['revenue']) }}</td>
                                    <td class="text-right tabular-nums text-ink-600">{{ rupiah($row['material_cost']) }}</td>
                                    <td class="text-right font-medium tabular-nums {{ $row['margin'] < 0 ? 'text-danger-700' : 'text-ink-900' }}">{{ rupiah($row['margin']) }}</td>
                                    <td class="text-right tabular-nums">{{ $row['margin_pct'] !== null ? number_format($row['margin_pct'], 1, ',', '.') . '%' : '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Layanan populer --}}
        <div class="card overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Layanan terpopuler</h2>
                    <p class="mt-0.5 text-xs text-ink-500">Berdasarkan jumlah rekomendasi/permintaan pada pesanan masuk.</p>
                </div>
            </div>
            @if ($data['popular_services']->isEmpty())
                <x-empty-state icon="sparkles" title="Belum ada permintaan layanan" description="Belum ada layanan yang direkomendasikan pada pesanan periode ini." />
            @else
                @php $maxQty = max(1, (int) $data['popular_services']->max('qty')); @endphp
                <ul class="divide-y divide-line">
                    @foreach ($data['popular_services'] as $row)
                        <li class="px-5 py-3">
                            <div class="flex items-center justify-between gap-3 text-xs">
                                <span class="font-medium text-ink-900">{{ $row['service_name'] }}</span>
                                <span class="shrink-0 tabular-nums text-ink-600">{{ number_short($row['qty']) }}× · {{ rupiah($row['estimated_value']) }}</span>
                            </div>
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-sand">
                                <div class="h-full rounded-full bg-olive-600" style="width: {{ max(4, round($row['qty'] / $maxQty * 100)) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="card mt-5 overflow-hidden">
        <div class="card-header">
            <div>
                <h2 class="card-title">Pemakaian bahan</h2>
                <p class="mt-0.5 text-xs text-ink-500">Seluruh bahan yang tercatat dipakai pada pengerjaan di periode ini, termasuk pesanan yang belum selesai.</p>
            </div>
            <span class="text-xs text-ink-500">{{ $data['material_usage']->count() }} bahan</span>
        </div>
        @if ($data['material_usage']->isEmpty())
            <x-empty-state icon="boxes" title="Belum ada pemakaian bahan" description="Pemakaian bahan dicatat operator dari halaman pengerjaan layanan." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Bahan</th>
                            <th>Satuan</th>
                            <th class="text-right">Jumlah</th>
                            <th class="text-right">Biaya</th>
                            <th class="text-right">Transaksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['material_usage'] as $row)
                            <tr>
                                <td class="font-medium text-ink-900">{{ $row['material_name'] }}</td>
                                <td class="text-ink-600">{{ $row['unit'] }}</td>
                                <td class="text-right tabular-nums">{{ number_short($row['quantity'], 3) }}</td>
                                <td class="text-right font-medium tabular-nums">{{ rupiah($row['cost']) }}</td>
                                <td class="text-right tabular-nums">{{ number_short($row['transactions']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection

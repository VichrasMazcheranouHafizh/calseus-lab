@extends('layouts.app')

@section('title', 'Laporan Pendapatan per Layanan')

@section('content')
    @php
        $exportQuery = request()->only(['period', 'start_date', 'end_date']);
        $csvUrl = route('reports.export', array_merge(['report' => 'revenue', 'format' => 'csv'], $exportQuery));
        $pdfUrl = route('reports.export', array_merge(['report' => 'revenue', 'format' => 'pdf'], $exportQuery));
        $maxShare = max(1, (float) $data['rows']->max('share_pct'));
    @endphp

    <x-page-header
        eyebrow="Laporan Keuangan"
        title="Pendapatan per Layanan"
        :subtitle="'Periode ' . format_date($period['start']) . ' - ' . format_date($period['end']) . ' (' . $period['label'] . '). Kontribusi pendapatan tiap layanan berdasarkan harga yang disetujui pelanggan pada pesanan selesai.'"
        :back="route('reports.index')"
        backLabel="Semua laporan"
    >
        <x-slot:actions>
            <a href="{{ $csvUrl }}" class="btn-secondary btn-sm h-[34px]"><x-icon name="file-down" class="h-3.5 w-3.5" />CSV</a>
            <a href="{{ $pdfUrl }}" class="btn-primary btn-sm h-[34px]"><x-icon name="file-text" class="h-3.5 w-3.5" />PDF</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-5 p-4">
        @include('partials.period-filter', ['period' => $period, 'action' => route('reports.revenue')])
    </div>

    <div class="mb-5 grid gap-4 sm:grid-cols-3">
        <x-stat label="Total pendapatan" :value="rupiah($data['total_revenue'])" icon="trending-up" hint="Pesanan selesai pada periode" />
        <x-stat label="Total layanan (qty)" :value="number_short($data['total_qty'])" icon="list-checks" hint="Layanan disetujui yang tercatat" />
        <x-stat label="Jenis layanan" :value="number_short($data['rows']->count()) . ' layanan'" icon="layers" hint="Layanan dengan pendapatan pada periode" />
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <div>
                <h2 class="card-title">Pendapatan per layanan</h2>
                <p class="mt-0.5 text-xs text-ink-500">Diurutkan dari pendapatan terbesar. Kontribusi dihitung terhadap total pendapatan periode.</p>
            </div>
            <span class="text-xs text-ink-500">{{ $data['rows']->count() }} layanan</span>
        </div>
        @if ($data['rows']->isEmpty())
            <x-empty-state icon="trending-up" title="Belum ada pendapatan" description="Belum ada pesanan selesai dengan layanan disetujui pada periode ini." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Layanan</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Rata-rata harga</th>
                            <th class="text-right">Pendapatan</th>
                            <th class="text-right">Kontribusi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['rows'] as $row)
                            <tr>
                                <td class="font-mono text-xs text-ink-600">{{ $row['service_code'] }}</td>
                                <td class="font-medium text-ink-900">{{ $row['service_name'] }}</td>
                                <td class="text-right tabular-nums">{{ number_short($row['qty']) }}</td>
                                <td class="text-right tabular-nums text-ink-600">{{ rupiah($row['avg_price']) }}</td>
                                <td class="text-right font-medium tabular-nums text-ink-900">{{ rupiah($row['revenue']) }}</td>
                                <td class="text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <div class="hidden h-1.5 w-20 overflow-hidden rounded-full bg-sand sm:block">
                                            <div class="h-full rounded-full bg-ink-800" style="width: {{ max(3, round($row['share_pct'] / $maxShare * 100)) }}%"></div>
                                        </div>
                                        <span class="w-12 text-right text-xs tabular-nums text-ink-600">{{ number_format($row['share_pct'], 1, ',', '.') }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-canvas">
                            <td colspan="2" class="font-semibold text-ink-900">Total</td>
                            <td class="text-right font-semibold tabular-nums">{{ number_short($data['total_qty']) }}</td>
                            <td></td>
                            <td class="text-right font-bold tabular-nums text-ink-950">{{ rupiah($data['total_revenue']) }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ $data['total_revenue'] > 0 ? '100,0%' : '-' }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>

    <p class="mt-4 text-[11px] leading-relaxed text-ink-400">Pendapatan diakui saat pesanan selesai dengan harga yang disetujui pelanggan (bukan harga katalog saat ini). Layanan berstatus ditolak atau dibatalkan tidak dihitung.</p>
@endsection

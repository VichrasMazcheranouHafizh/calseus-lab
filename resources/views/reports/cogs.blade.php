@extends('layouts.app')

@section('title', 'Laporan HPP per Layanan')

@section('content')
    @php
        $exportQuery = request()->only(['period', 'start_date', 'end_date']);
        $csvUrl = route('reports.export', array_merge(['report' => 'cogs', 'format' => 'csv'], $exportQuery));
        $pdfUrl = route('reports.export', array_merge(['report' => 'cogs', 'format' => 'pdf'], $exportQuery));
        $rows = collect($data['rows']);
    @endphp

    <x-page-header
        eyebrow="Laporan Keuangan"
        title="HPP per Layanan"
        :subtitle="'Periode ' . format_date($period['start']) . ' - ' . format_date($period['end']) . ' (' . $period['label'] . '). Harga pokok bahan aktual tiap layanan pada pesanan selesai beserta margin kotornya.'"
        :back="route('reports.index')"
        backLabel="Semua laporan"
    >
        <x-slot:actions>
            <a href="{{ $csvUrl }}" class="btn-secondary btn-sm h-[34px]"><x-icon name="file-down" class="h-3.5 w-3.5" />CSV</a>
            <a href="{{ $pdfUrl }}" class="btn-primary btn-sm h-[34px]"><x-icon name="file-text" class="h-3.5 w-3.5" />PDF</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-5 p-4">
        @include('partials.period-filter', ['period' => $period, 'action' => route('reports.cogs')])
    </div>

    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Layanan selesai (qty)" :value="number_short($data['total_qty'])" icon="list-checks" hint="Layanan disetujui pada pesanan selesai" />
        <x-stat label="Total pendapatan" :value="rupiah($data['total_revenue'])" icon="trending-up" hint="Harga disetujui pelanggan" />
        <x-stat label="Total HPP bahan" :value="rupiah($data['total_cost'])" icon="boxes" hint="Pemakaian bahan aktual dengan rata-rata tertimbang" />
        <x-stat label="Margin kotor" :value="rupiah($data['total_margin'])" icon="scale" :tone="$data['total_margin'] < 0 ? 'danger' : 'olive'" :hint="'Margin ' . ($data['total_revenue'] > 0 ? number_format($data['total_margin'] / $data['total_revenue'] * 100, 1, ',', '.') . '%' : '-')" />
    </div>

    @if ($data['unallocated_material_cost'] > 0)
        <div class="mb-5">
            <x-alert tone="info">
                Terdapat pemakaian bahan sebesar <span class="font-semibold">{{ rupiah($data['unallocated_material_cost']) }}</span> pada pesanan selesai yang tidak teralokasi ke layanan berstatus disetujui (mis. layanan yang dibatalkan/ditolak setelah bahan terpakai). Nilai ini tidak termasuk HPP layanan pada tabel di bawah.
            </x-alert>
        </div>
    @endif

    <div class="card mb-5 overflow-hidden">
        <div class="card-header">
            <div>
                <h2 class="card-title">Ringkasan per layanan</h2>
                <p class="mt-0.5 text-xs text-ink-500">Margin kotor = pendapatan layanan − HPP bahan aktual layanan tersebut.</p>
            </div>
        </div>
        @if ($data['summary']->isEmpty())
            <x-empty-state icon="calculator" title="Belum ada layanan selesai" description="HPP per layanan dihitung dari pesanan berstatus Selesai pada periode ini." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Layanan</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Pendapatan</th>
                            <th class="text-right">HPP Bahan</th>
                            <th class="text-right">Margin</th>
                            <th class="text-right">Margin %</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['summary'] as $row)
                            <tr>
                                <td class="font-medium text-ink-900">{{ $row['service_name'] }}</td>
                                <td class="text-right tabular-nums">{{ number_short($row['qty']) }}</td>
                                <td class="text-right tabular-nums">{{ rupiah($row['revenue']) }}</td>
                                <td class="text-right tabular-nums text-ink-600">{{ rupiah($row['cost']) }}</td>
                                <td class="text-right font-medium tabular-nums {{ $row['margin'] < 0 ? 'text-danger-700' : 'text-ink-900' }}">{{ rupiah($row['margin']) }}</td>
                                <td class="text-right tabular-nums">{{ $row['margin_pct'] !== null ? number_format($row['margin_pct'], 1, ',', '.') . '%' : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-canvas">
                            <td class="font-semibold text-ink-900">Total</td>
                            <td class="text-right font-semibold tabular-nums">{{ number_short($data['total_qty']) }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ rupiah($data['total_revenue']) }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ rupiah($data['total_cost']) }}</td>
                            <td class="text-right font-bold tabular-nums">{{ rupiah($data['total_margin']) }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ $data['total_revenue'] > 0 ? number_format($data['total_margin'] / $data['total_revenue'] * 100, 1, ',', '.') . '%' : '-' }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <div>
                <h2 class="card-title">Rincian per layanan pesanan</h2>
                <p class="mt-0.5 text-xs text-ink-500">Setiap baris adalah satu layanan disetujui pada pesanan selesai.</p>
            </div>
            <span class="text-xs text-ink-500">{{ $rows->count() }} baris</span>
        </div>
        @if ($rows->isEmpty())
            <x-empty-state icon="calculator" title="Belum ada rincian" description="Rincian HPP muncul setelah ada pesanan selesai dengan layanan disetujui pada periode ini." />
        @else
            <div class="table-wrap">
                <table class="table table-compact">
                    <thead>
                        <tr>
                            <th>Pesanan</th>
                            <th>Selesai</th>
                            <th>Pelanggan</th>
                            <th>Sepatu</th>
                            <th>Layanan</th>
                            <th class="text-right">Harga</th>
                            <th class="text-right">HPP Bahan</th>
                            <th class="text-right">Margin</th>
                            <th class="text-right">Margin %</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td class="font-mono text-xs text-ink-700">{{ $row['order_number'] }}</td>
                                <td class="whitespace-nowrap text-xs text-ink-500">{{ format_date($row['completed_at']) }}</td>
                                <td class="font-mono text-xs text-ink-600">{{ $row['customer_code'] }}</td>
                                <td class="text-xs text-ink-600">{{ $row['shoe'] }}</td>
                                <td class="font-medium text-ink-900">{{ $row['service_name'] }}</td>
                                <td class="text-right tabular-nums">{{ rupiah($row['price']) }}</td>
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
@endsection

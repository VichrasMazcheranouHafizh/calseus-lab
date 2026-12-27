@extends('layouts.app')

@section('title', 'Laporan Laba Rugi')

@section('content')
    @php
        $exportQuery = request()->only(['period', 'start_date', 'end_date']);
        $csvUrl = route('reports.export', array_merge(['report' => 'profit-loss', 'format' => 'csv'], $exportQuery));
        $pdfUrl = route('reports.export', array_merge(['report' => 'profit-loss', 'format' => 'pdf'], $exportQuery));
    @endphp

    <x-page-header
        eyebrow="Laporan Keuangan"
        title="Laporan Laba Rugi"
        :subtitle="'Periode ' . format_date($period['start']) . ' - ' . format_date($period['end']) . ' (' . $period['label'] . '). Surplus akuntansi dan surplus ekonomi dari pesanan selesai pada periode.'"
        :back="route('reports.index')"
        backLabel="Semua laporan"
    >
        <x-slot:actions>
            <a href="{{ $csvUrl }}" class="btn-secondary btn-sm h-[34px]"><x-icon name="file-down" class="h-3.5 w-3.5" />CSV</a>
            <a href="{{ $pdfUrl }}" class="btn-primary btn-sm h-[34px]"><x-icon name="file-text" class="h-3.5 w-3.5" />PDF</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-5 p-4">
        @include('partials.period-filter', ['period' => $period, 'action' => route('reports.profit-loss')])
    </div>

    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Pendapatan pesanan selesai" :value="rupiah($data['revenue'])" icon="trending-up" :hint="$data['completed_orders'] . ' pesanan selesai pada periode'" />
        <x-stat label="Laba kotor" :value="rupiah($data['gross_profit'])" icon="scale" :hint="'HPP bahan ' . rupiah($data['cogs']) . ' · margin ' . ($data['gross_margin_pct'] !== null ? number_format($data['gross_margin_pct'], 1, ',', '.') . '%' : '-')" />
        <x-stat label="Surplus akuntansi" :value="rupiah($data['accounting_surplus'])" icon="landmark" :tone="$data['accounting_surplus'] < 0 ? 'danger' : 'default'" :hint="'Setelah beban operasional ' . rupiah($data['total_operating_expenses'])" />
        <x-stat label="Surplus ekonomi" :value="rupiah($data['economic_surplus'])" icon="user-cog" :tone="$data['economic_surplus'] < 0 ? 'warning' : 'olive'" :hint="'Setelah estimasi tenaga kerja pemilik ' . rupiah($data['owner_labor_cost'])" />
    </div>

    <div class="grid gap-5 xl:grid-cols-[1.1fr_1fr]">
        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Ringkasan laba rugi</h2>
                    <p class="mt-0.5 text-xs text-ink-500">Disusun dari transaksi pesanan selesai, pemakaian bahan, dan beban pada periode.</p>
                </div>
                <x-badge :tone="$data['accounting_surplus'] < 0 ? 'danger' : 'olive'">{{ $data['accounting_surplus'] < 0 ? 'Defisit' : 'Surplus' }}</x-badge>
            </div>
            <div class="table-wrap">
                <table class="table table-compact">
                    <tbody>
                        <tr>
                            <td class="font-medium text-ink-900">Pendapatan (pesanan selesai)</td>
                            <td class="text-right font-semibold tabular-nums text-ink-900">{{ rupiah($data['revenue']) }}</td>
                        </tr>
                        <tr>
                            <td class="pl-6 text-ink-600">Harga pokok penjualan (bahan)</td>
                            <td class="text-right tabular-nums text-ink-600">−{{ rupiah($data['cogs']) }}</td>
                        </tr>
                        <tr class="bg-canvas">
                            <td class="font-semibold text-ink-900">Laba kotor</td>
                            <td class="text-right font-semibold tabular-nums text-ink-900">{{ rupiah($data['gross_profit']) }}</td>
                        </tr>
                        <tr>
                            <td class="pl-6 text-ink-600">Beban operasional (non-persediaan)</td>
                            <td class="text-right tabular-nums text-ink-600">−{{ rupiah($data['operating_expenses']) }}</td>
                        </tr>
                        <tr>
                            <td class="pl-6 text-ink-600">Penyusutan aset tetap</td>
                            <td class="text-right tabular-nums text-ink-600">−{{ rupiah($data['depreciation']) }}</td>
                        </tr>
                        <tr>
                            <td class="pl-6 text-ink-600">Penghapusan bahan pesanan batal</td>
                            <td class="text-right tabular-nums text-ink-600">−{{ rupiah($data['writeoff_cancelled']) }}</td>
                        </tr>
                        <tr class="bg-canvas">
                            <td class="font-semibold text-ink-900">Total beban operasional</td>
                            <td class="text-right font-semibold tabular-nums text-ink-900">−{{ rupiah($data['total_operating_expenses']) }}</td>
                        </tr>
                        <tr class="bg-canvas">
                            <td class="font-bold text-ink-950">Surplus akuntansi</td>
                            <td class="text-right text-sm font-bold tabular-nums {{ $data['accounting_surplus'] < 0 ? 'text-danger-700' : 'text-ink-950' }}">{{ rupiah($data['accounting_surplus']) }}</td>
                        </tr>
                        <tr class="border-t-2 border-line-strong">
                            <td class="text-ink-600">Estimasi tenaga kerja pemilik (nonkas, {{ format_duration((int) round($data['owner_labor_seconds'])) }})</td>
                            <td class="text-right tabular-nums text-ink-600">−{{ rupiah($data['owner_labor_cost']) }}</td>
                        </tr>
                        <tr>
                            <td class="font-semibold text-ink-900">Surplus ekonomi</td>
                            <td class="text-right font-bold tabular-nums {{ $data['economic_surplus'] < 0 ? 'text-danger-700' : 'text-olive-700' }}">{{ rupiah($data['economic_surplus']) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-5 py-3.5 text-[11px] leading-relaxed text-ink-500">
                <p><span class="font-semibold text-ink-700">Surplus akuntansi</span> = laba kotor − seluruh beban operasional, penghapusan bahan pesanan batal, dan penyusutan. Ini adalah ukuran operasional utama.</p>
                <p class="mt-1"><span class="font-semibold text-ink-700">Surplus ekonomi</span> = surplus akuntansi − estimasi nilai waktu pemilik. Tenaga kerja pemilik bersifat nonkas dan tidak mengurangi saldo kas. Tarif saat ini {{ rupiah($data['hourly_rate']) }}/jam untuk {{ number_format($data['owner_labor_hours'], 2, ',', '.') }} jam tercatat.</p>
            </div>
        </div>

        <div class="space-y-5">
            <div class="card overflow-hidden">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Beban operasional per kategori</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Hanya kategori bertipe beban operasional. Pembelian bahan dan aset tidak dibebankan di sini.</p>
                    </div>
                </div>
                @if ($data['expense_groups']->isEmpty())
                    <x-empty-state icon="receipt" title="Belum ada beban operasional" description="Beban operasional pada periode ini belum tercatat." />
                @else
                    <div class="table-wrap">
                        <table class="table table-compact">
                            <thead><tr><th>Kategori</th><th class="text-right">Transaksi</th><th class="text-right">Jumlah</th></tr></thead>
                            <tbody>
                                @foreach ($data['expense_groups'] as $row)
                                    <tr>
                                        <td class="font-medium text-ink-900">{{ $row['name'] }}</td>
                                        <td class="text-right tabular-nums text-ink-600">{{ number_short($row['count']) }}</td>
                                        <td class="text-right font-medium tabular-nums text-ink-900">{{ rupiah($row['amount']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="bg-canvas">
                                    <td colspan="2" class="font-semibold text-ink-900">Total beban operasional (non-persediaan)</td>
                                    <td class="text-right font-bold tabular-nums text-ink-950">{{ rupiah($data['operating_expenses']) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card overflow-hidden">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Pendapatan per layanan</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Berdasarkan harga yang disetujui pelanggan pada pesanan selesai.</p>
                    </div>
                    <span class="text-xs text-ink-500">{{ $data['revenue_by_service']->sum('qty') }} layanan</span>
                </div>
                @if ($data['revenue_by_service']->isEmpty())
                    <x-empty-state icon="chart-line" title="Belum ada pendapatan" description="Belum ada pesanan selesai pada periode ini." />
                @else
                    <div class="table-wrap">
                        <table class="table table-compact">
                            <thead><tr><th>Layanan</th><th class="text-right">Qty</th><th class="text-right">Pendapatan</th></tr></thead>
                            <tbody>
                                @foreach ($data['revenue_by_service'] as $row)
                                    <tr>
                                        <td class="font-medium text-ink-900">{{ $row['service_name'] }}</td>
                                        <td class="text-right tabular-nums text-ink-600">{{ number_short($row['qty']) }}</td>
                                        <td class="text-right font-medium tabular-nums text-ink-900">{{ rupiah($row['revenue']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

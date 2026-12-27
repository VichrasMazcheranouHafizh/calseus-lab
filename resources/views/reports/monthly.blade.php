@extends('layouts.app')

@section('title', 'Laporan Bulanan')

@section('content')
    @php
        $exportQuery = request()->only(['period', 'start_date', 'end_date']);
        $csvUrl = route('reports.export', array_merge(['report' => 'monthly', 'format' => 'csv'], $exportQuery));
        $pdfUrl = route('reports.export', array_merge(['report' => 'monthly', 'format' => 'pdf'], $exportQuery));
        $rows = collect($data['rows']);
        $cashAvailable = $rows->contains(fn ($row) => ($row['cash_in'] ?? null) !== null);
        $totals = $data['totals'];
    @endphp

    <x-page-header
        eyebrow="Laporan Keuangan"
        title="Laporan Bulanan"
        :subtitle="'Periode ' . format_date($period['start']) . ' - ' . format_date($period['end']) . ' (' . $period['label'] . '). Rekap bulanan laba rugi, surplus ekonomi, dan arus kas.'"
        :back="route('reports.index')"
        backLabel="Semua laporan"
    >
        <x-slot:actions>
            <a href="{{ $csvUrl }}" class="btn-secondary btn-sm h-[34px]"><x-icon name="file-down" class="h-3.5 w-3.5" />CSV</a>
            <a href="{{ $pdfUrl }}" class="btn-primary btn-sm h-[34px]"><x-icon name="file-text" class="h-3.5 w-3.5" />PDF</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-5 p-4">
        @include('partials.period-filter', ['period' => $period, 'action' => route('reports.monthly')])
    </div>

    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Total pendapatan" :value="rupiah($totals['revenue'])" icon="trending-up" :hint="$totals['orders'] . ' pesanan selesai pada rentang ini'" />
        <x-stat label="Total surplus akuntansi" :value="rupiah($totals['accounting_surplus'])" icon="scale" :tone="$totals['accounting_surplus'] < 0 ? 'danger' : 'default'" :hint="'HPP ' . rupiah($totals['cogs']) . ' · laba kotor ' . rupiah($totals['gross_profit'])" />
        <x-stat label="Total surplus ekonomi" :value="rupiah($totals['economic_surplus'])" icon="user-cog" :tone="$totals['economic_surplus'] < 0 ? 'warning' : 'olive'" :hint="'Setelah estimasi tenaga kerja pemilik ' . rupiah($totals['owner_labor_cost'])" />
        <x-stat label="Arus kas bersih" :value="$cashAvailable ? rupiah($totals['net_cash']) : '-'" icon="wallet" :tone="$cashAvailable && $totals['net_cash'] < 0 ? 'danger' : 'default'" :hint="$cashAvailable ? 'Kas masuk ' . rupiah($totals['cash_in']) . ' · kas keluar ' . rupiah($totals['cash_out']) : 'Butuh saldo kas awal di Pengaturan'" />
    </div>

    @if (! $cashAvailable)
        <div class="mb-5">
            <x-alert tone="warning">
                Saldo kas awal belum diatur di <a href="{{ route('settings.index') }}" class="font-semibold underline underline-offset-2">Pengaturan</a>, sehingga kolom arus kas belum tersedia. Laporan laba rugi dan surplus ekonomi tetap dihitung. Total arus kas di ringkasan hanya menjumlahkan bulan yang tersedia.
            </x-alert>
        </div>
    @endif

    <div class="card overflow-hidden">
        <div class="card-header">
            <div>
                <h2 class="card-title">Rekap per bulan</h2>
                <p class="mt-0.5 text-xs text-ink-500">Satu baris per bulan kalender pada rentang periode. Geser ke samping untuk melihat seluruh kolom.</p>
            </div>
            <span class="text-xs text-ink-500">{{ $rows->count() }} bulan</span>
        </div>
        @if ($rows->isEmpty())
            <x-empty-state icon="calendar-range" title="Rentang periode belum mencakup satu bulan penuh" description="Pilih rentang tanggal yang memuat minimal satu bulan kalender." />
        @else
            <div class="table-wrap">
                <table class="table table-compact min-w-[1180px]">
                    <thead>
                        <tr>
                            <th class="sticky left-0 z-10 bg-canvas">Bulan</th>
                            <th class="text-right">Pesanan</th>
                            <th class="text-right">Pasang</th>
                            <th class="text-right">Pendapatan</th>
                            <th class="text-right">HPP</th>
                            <th class="text-right">Laba Kotor</th>
                            <th class="text-right">Beban Operasional</th>
                            <th class="text-right">Surplus Akuntansi</th>
                            <th class="text-right">Tenaga Kerja Pemilik</th>
                            <th class="text-right">Surplus Ekonomi</th>
                            <th class="text-right">Kas Masuk</th>
                            <th class="text-right">Kas Keluar</th>
                            <th class="text-right">Arus Kas Bersih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td class="sticky left-0 z-10 bg-paper font-medium whitespace-nowrap text-ink-900">{{ $row['label'] }}</td>
                                <td class="text-right tabular-nums">{{ number_short($row['orders']) }}</td>
                                <td class="text-right tabular-nums">{{ number_short($row['shoes']) }}</td>
                                <td class="text-right font-medium tabular-nums text-ink-900">{{ rupiah($row['revenue']) }}</td>
                                <td class="text-right tabular-nums text-ink-600">{{ rupiah($row['cogs']) }}</td>
                                <td class="text-right tabular-nums">{{ rupiah($row['gross_profit']) }}</td>
                                <td class="text-right tabular-nums text-ink-600">{{ rupiah($row['operating_expenses']) }}</td>
                                <td class="text-right font-semibold tabular-nums {{ $row['accounting_surplus'] < 0 ? 'text-danger-700' : 'text-ink-950' }}">{{ rupiah($row['accounting_surplus']) }}</td>
                                <td class="text-right tabular-nums text-ink-500">{{ rupiah($row['owner_labor_cost']) }}</td>
                                <td class="text-right font-semibold tabular-nums {{ $row['economic_surplus'] < 0 ? 'text-danger-700' : 'text-olive-700' }}">{{ rupiah($row['economic_surplus']) }}</td>
                                <td class="text-right tabular-nums text-ink-600">{{ $row['cash_in'] !== null ? rupiah($row['cash_in']) : '—' }}</td>
                                <td class="text-right tabular-nums text-ink-600">{{ $row['cash_out'] !== null ? rupiah($row['cash_out']) : '—' }}</td>
                                <td class="text-right font-medium tabular-nums {{ $row['net_cash'] !== null && $row['net_cash'] < 0 ? 'text-danger-700' : 'text-ink-900' }}">{{ $row['net_cash'] !== null ? rupiah($row['net_cash']) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-canvas">
                            <td class="sticky left-0 z-10 bg-canvas font-semibold text-ink-900">Total</td>
                            <td class="text-right font-semibold tabular-nums">{{ number_short($totals['orders']) }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ number_short($totals['shoes']) }}</td>
                            <td class="text-right font-bold tabular-nums text-ink-950">{{ rupiah($totals['revenue']) }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ rupiah($totals['cogs']) }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ rupiah($totals['gross_profit']) }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ rupiah($totals['operating_expenses']) }}</td>
                            <td class="text-right font-bold tabular-nums {{ $totals['accounting_surplus'] < 0 ? 'text-danger-700' : 'text-ink-950' }}">{{ rupiah($totals['accounting_surplus']) }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ rupiah($totals['owner_labor_cost']) }}</td>
                            <td class="text-right font-bold tabular-nums {{ $totals['economic_surplus'] < 0 ? 'text-danger-700' : 'text-olive-700' }}">{{ rupiah($totals['economic_surplus']) }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ $cashAvailable ? rupiah($totals['cash_in']) : '—' }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ $cashAvailable ? rupiah($totals['cash_out']) : '—' }}</td>
                            <td class="text-right font-bold tabular-nums">{{ $cashAvailable ? rupiah($totals['net_cash']) : '—' }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>

    <p class="mt-4 text-[11px] leading-relaxed text-ink-400">Bulan dihitung dari pesanan yang selesai (completed_at) pada bulan tersebut. Arus kas membutuhkan saldo kas awal di Pengaturan; total kolom kas hanya mencakup bulan yang tersedia. Neraca dan estimasi tenaga kerja pemilik mengikuti kebijakan akuntansi di halaman Laporan.</p>
@endsection

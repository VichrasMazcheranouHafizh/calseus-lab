@extends('layouts.app')

@section('title', 'Laporan Arus Kas')

@section('content')
    @php
        $exportQuery = request()->only(['period', 'start_date', 'end_date']);
        $csvUrl = route('reports.export', array_merge(['report' => 'cash-flow', 'format' => 'csv'], $exportQuery));
        $pdfUrl = route('reports.export', array_merge(['report' => 'cash-flow', 'format' => 'pdf'], $exportQuery));
    @endphp

    <x-page-header
        eyebrow="Laporan Keuangan"
        title="Laporan Arus Kas"
        :subtitle="'Periode ' . format_date($period['start']) . ' - ' . format_date($period['end']) . ' (' . $period['label'] . '). Kas masuk dari pembayaran pelanggan dan kas keluar untuk beban, persediaan, serta aset.'"
        :back="route('reports.index')"
        backLabel="Semua laporan"
    >
        @if ($data['available'])
            <x-slot:actions>
                <a href="{{ $csvUrl }}" class="btn-secondary btn-sm h-[34px]"><x-icon name="file-down" class="h-3.5 w-3.5" />CSV</a>
                <a href="{{ $pdfUrl }}" class="btn-primary btn-sm h-[34px]"><x-icon name="file-text" class="h-3.5 w-3.5" />PDF</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="card mb-5 p-4">
        @include('partials.period-filter', ['period' => $period, 'action' => route('reports.cash-flow')])
    </div>

    @if (! $data['available'])
        <div class="card">
            <x-empty-state icon="wallet" title="Laporan arus kas belum tersedia" :description="($data['reason'] ?? 'Saldo kas awal belum diatur.') . ' Lengkapi saldo awal kas di Pengaturan agar arus kas dapat dihitung.'">
                <x-slot:action>
                    <a href="{{ route('settings.index') }}" class="btn-primary btn-sm"><x-icon name="settings" class="h-3.5 w-3.5" />Buka pengaturan</a>
                </x-slot:action>
            </x-empty-state>
        </div>
    @else
        <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat label="Saldo kas awal periode" :value="rupiah($data['cash_beginning'])" icon="landmark" :hint="'Saldo awal tercatat ' . rupiah($data['opening_cash']) . ' per ' . format_date($data['opening_date'])" />
            <x-stat label="Penerimaan pelanggan" :value="rupiah($data['inflows'])" icon="arrow-down-left" tone="olive" :hint="'Refund ' . rupiah($data['refunds'])" />
            <x-stat label="Pengeluaran kas" :value="rupiah($data['outflows_total'])" icon="arrow-up-right" :hint="'Termasuk bahan, aset, dan refund'" />
            <x-stat label="Saldo kas akhir periode" :value="rupiah($data['cash_ending'])" icon="wallet" :tone="$data['cash_ending'] < 0 ? 'danger' : 'default'" :hint="'Arus kas bersih ' . rupiah($data['net'])" />
        </div>

        @if ($data['cash_ending'] < 0)
            <div class="mb-5">
                <x-alert tone="warning">Saldo kas akhir periode negatif ({{ rupiah($data['cash_ending']) }}). Periksa kembali saldo awal, pengeluaran, atau tanggal transaksi di Pengaturan dan buku pengeluaran.</x-alert>
            </div>
        @endif

        <div class="mb-5 grid gap-5 xl:grid-cols-[1fr_1.5fr]">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Ringkasan arus kas</h2></div>
                <div class="table-wrap">
                    <table class="table table-compact">
                        <tbody>
                            <tr>
                                <td class="text-ink-600">Saldo kas awal periode</td>
                                <td class="text-right font-medium tabular-nums">{{ rupiah($data['cash_beginning']) }}</td>
                            </tr>
                            <tr>
                                <td class="text-ink-600">Penerimaan dari pelanggan</td>
                                <td class="text-right font-medium tabular-nums text-olive-700">+{{ rupiah($data['inflows']) }}</td>
                            </tr>
                            <tr>
                                <td class="text-ink-600">Pengembalian dana pelanggan</td>
                                <td class="text-right font-medium tabular-nums text-danger-700">−{{ rupiah($data['refunds']) }}</td>
                            </tr>
                            <tr>
                                <td class="text-ink-600">Pengeluaran kas (beban, persediaan, aset)</td>
                                <td class="text-right font-medium tabular-nums text-danger-700">−{{ rupiah($data['expense_outflow']) }}</td>
                            </tr>
                            <tr class="bg-canvas">
                                <td class="font-semibold text-ink-900">Arus kas bersih periode</td>
                                <td class="text-right font-bold tabular-nums {{ $data['net'] < 0 ? 'text-danger-700' : 'text-ink-950' }}">{{ $data['net'] < 0 ? '−' : '' }}{{ rupiah(abs($data['net'])) }}</td>
                            </tr>
                            <tr class="bg-canvas">
                                <td class="font-semibold text-ink-900">Saldo kas akhir periode</td>
                                <td class="text-right font-bold tabular-nums {{ $data['cash_ending'] < 0 ? 'text-danger-700' : 'text-ink-950' }}">{{ rupiah($data['cash_ending']) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Penerimaan per metode</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Pembayaran pelanggan pada periode, sebelum dikurangi pengembalian dana.</p>
                    </div>
                </div>
                @if (collect($data['inflow_by_method'])->isEmpty())
                    <x-empty-state icon="wallet" title="Belum ada penerimaan" description="Pembayaran pelanggan pada periode ini belum tercatat." />
                @else
                    <div class="table-wrap">
                        <table class="table table-compact">
                            <thead><tr><th>Metode</th><th class="text-right">Jumlah</th></tr></thead>
                            <tbody>
                                @foreach ($data['inflow_by_method'] as $row)
                                    <tr>
                                        <td class="text-ink-800">{{ $row['label'] }}</td>
                                        <td class="text-right font-medium tabular-nums">{{ rupiah($row['amount']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="card mb-5 overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Pengeluaran kas per kategori</h2>
                    <p class="mt-0.5 text-xs text-ink-500">Pembelian bahan dan aset adalah arus keluar kas, tetapi tidak langsung menjadi beban pada laporan laba rugi.</p>
                </div>
            </div>
            @if (collect($data['outflow_groups'])->isEmpty())
                <x-empty-state icon="receipt" title="Belum ada pengeluaran kas" description="Pengeluaran kas pada periode ini belum tercatat." />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Kategori</th><th>Jenis</th><th class="text-right">Transaksi</th><th class="text-right">Jumlah</th></tr></thead>
                        <tbody>
                            @foreach ($data['outflow_groups'] as $row)
                                <tr>
                                    <td class="font-medium text-ink-900">{{ $row['label'] }}</td>
                                    <td class="text-xs text-ink-500">{{ $row['type'] }}</td>
                                    <td class="text-right tabular-nums">{{ number_short($row['count']) }}</td>
                                    <td class="text-right font-medium tabular-nums">{{ rupiah($row['amount']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card overflow-hidden">
            <div class="card-header">
                <h2 class="card-title">Rincian penerimaan &amp; pengembalian dana</h2>
                <span class="text-xs text-ink-500">{{ $data['payments']->count() }} transaksi</span>
            </div>
            @if ($data['payments']->isEmpty())
                <x-empty-state icon="arrow-left-right" title="Belum ada transaksi pembayaran" description="Pembayaran pelanggan dan refund pada periode ini belum tercatat." />
            @else
                <div class="table-wrap">
                    <table class="table table-compact">
                        <thead>
                            <tr>
                                <th>No. pembayaran</th>
                                <th>Tanggal</th>
                                <th>Pesanan / pelanggan</th>
                                <th>Jenis</th>
                                <th>Metode</th>
                                <th class="text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['payments'] as $payment)
                                <tr>
                                    <td class="font-mono text-xs text-ink-600">{{ $payment->payment_number }}</td>
                                    <td class="whitespace-nowrap text-xs text-ink-500">{{ format_datetime($payment->paid_at) }}</td>
                                    <td>
                                        <span class="font-mono text-xs text-ink-700">{{ $payment->order?->order_number ?? '—' }}</span>
                                        <span class="block text-[11px] text-ink-400">{{ $payment->order?->customer?->name ?? '' }}</span>
                                    </td>
                                    <td><x-badge :tone="$payment->isRefund() ? 'danger' : 'olive'">{{ $payment->typeLabel() }}</x-badge></td>
                                    <td class="text-xs text-ink-600">{{ $payment->methodLabel() }}</td>
                                    <td class="text-right font-medium tabular-nums {{ $payment->isRefund() ? 'text-danger-700' : 'text-ink-900' }}">{{ $payment->isRefund() ? '−' : '+' }}{{ rupiah($payment->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
@endsection

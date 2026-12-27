@extends('layouts.app')

@section('title', 'Neraca')

@section('content')
    @php
        $asOfQuery = ['as_of' => $asOf->format('Y-m-d')];
        $csvUrl = route('reports.export', array_merge(['report' => 'balance-sheet', 'format' => 'csv'], $asOfQuery));
        $pdfUrl = route('reports.export', array_merge(['report' => 'balance-sheet', 'format' => 'pdf'], $asOfQuery));
        $available = (bool) ($data['available'] ?? false);
    @endphp

    <x-page-header
        eyebrow="Laporan Keuangan"
        title="Neraca"
        :subtitle="'Posisi aset, kewajiban, dan ekuitas per ' . format_date($asOf) . '. Tersedia setelah saldo awal diinput, tervalidasi, dan seimbang.'"
        :back="route('reports.index')"
        backLabel="Semua laporan"
    >
        @if ($available)
            <x-slot:actions>
                <a href="{{ $csvUrl }}" class="btn-secondary btn-sm h-[34px]"><x-icon name="file-down" class="h-3.5 w-3.5" />CSV</a>
                <a href="{{ $pdfUrl }}" class="btn-primary btn-sm h-[34px]"><x-icon name="file-text" class="h-3.5 w-3.5" />PDF</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('reports.balance-sheet') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="as_of" class="mb-1 block text-[11px] font-semibold tracking-wide text-ink-500 uppercase">Per tanggal</label>
                <input id="as_of" name="as_of" type="date" value="{{ $asOf->format('Y-m-d') }}" class="input w-48 py-1.5 text-[13px]">
            </div>
            <button type="submit" class="btn-secondary btn-sm h-[34px]"><x-icon name="filter" class="h-3.5 w-3.5" />Terapkan</button>
            <span class="ml-1 self-center text-xs text-ink-400">Per {{ format_date($asOf) }}</span>
        </form>
    </div>

    @if (! $available)
        <div class="card">
            <x-empty-state icon="landmark" title="Neraca belum dapat disusun" description="Lengkapi dan validasi saldo awal terlebih dahulu agar neraca dapat ditampilkan.">
                <x-slot:action>
                    <a href="{{ route('settings.index') }}" class="btn-primary btn-sm"><x-icon name="settings" class="h-3.5 w-3.5" />Buka Pengaturan &amp; Saldo Awal</a>
                </x-slot:action>
            </x-empty-state>
            @if (! empty($data['reasons']))
                <div class="border-t border-line px-5 py-4">
                    <p class="text-[11px] font-semibold tracking-wide text-ink-500 uppercase">Alasan belum tersedia</p>
                    <ul class="mt-2 space-y-1.5 text-xs leading-relaxed text-ink-600">
                        @foreach ($data['reasons'] as $reason)
                            <li class="flex items-start gap-2"><x-icon name="circle-alert" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-warn-600" /><span>{{ $reason }}</span></li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-[11px] leading-relaxed text-ink-400">Neraca hanya ditampilkan bila saldo awal tervalidasi dan memenuhi persamaan dasar: Aset = Kewajiban + Ekuitas. Sistem tidak menampilkan angka neraca yang belum tervalidasi agar tidak menyesatkan.</p>
                </div>
            @endif
        </div>
    @else
        @php
            $assets = $data['assets'];
            $liabilities = $data['liabilities'];
            $equity = $data['equity'];
        @endphp

        @if (! $data['balanced'])
            <div class="mb-5">
                <x-alert tone="error">
                    Neraca belum seimbang. Selisih <span class="font-semibold">{{ rupiah($data['difference']) }}</span> antara total aset {{ rupiah($data['total_assets']) }} dan total kewajiban + ekuitas {{ rupiah($data['total_liabilities_and_equity']) }}. Periksa saldo awal dan transaksi.
                </x-alert>
            </div>
        @endif

        <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat label="Total aset" :value="rupiah($data['total_assets'])" icon="landmark" hint="Kas, persediaan, barang dalam proses, piutang, aset tetap" />
            <x-stat label="Total kewajiban" :value="rupiah($data['total_liabilities'])" icon="hand-coins" hint="Kewajiban awal + titipan pelanggan" />
            <x-stat label="Total ekuitas" :value="rupiah($data['total_equity'])" icon="scale" :tone="$data['total_equity'] < 0 ? 'danger' : 'default'" hint="Ekuitas awal + surplus akuntansi kumulatif" />
            <x-stat label="Selisih" :value="rupiah($data['difference'])" icon="git-compare" :tone="$data['balanced'] ? 'olive' : 'danger'" :hint="$data['balanced'] ? 'Seimbang (aset = kewajiban + ekuitas)' : 'Belum seimbang'" />
        </div>

        <div class="mb-5 grid gap-5 lg:grid-cols-2">
            <div class="card overflow-hidden">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Aset</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Per {{ format_date($data['as_of']) }} · saldo awal {{ format_date($data['opening_date']) }}.</p>
                    </div>
                    <span class="text-xs text-ink-500">Rp</span>
                </div>
                <div class="table-wrap">
                    <table class="table table-compact">
                        <tbody>
                            <tr>
                                <td class="text-ink-700">Kas</td>
                                <td class="text-right font-medium tabular-nums text-ink-900">{{ rupiah($assets['cash']) }}</td>
                            </tr>
                            <tr>
                                <td class="text-ink-700">Persediaan bahan</td>
                                <td class="text-right font-medium tabular-nums text-ink-900">{{ rupiah($assets['inventory']) }}</td>
                            </tr>
                            <tr>
                                <td class="text-ink-700">Barang dalam proses (bahan terpakai)</td>
                                <td class="text-right font-medium tabular-nums text-ink-900">{{ rupiah($assets['work_in_progress']) }}</td>
                            </tr>
                            <tr>
                                <td class="text-ink-700">Piutang usaha (pesanan selesai belum lunas)</td>
                                <td class="text-right font-medium tabular-nums text-ink-900">{{ rupiah($assets['receivable']) }}</td>
                            </tr>
                            <tr>
                                <td class="text-ink-700">Aset tetap (nilai buku)</td>
                                <td class="text-right font-medium tabular-nums text-ink-900">{{ rupiah($assets['equipment_net']) }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="bg-canvas">
                                <td class="font-semibold text-ink-900">Total Aset</td>
                                <td class="text-right font-bold tabular-nums text-ink-950">{{ rupiah($data['total_assets']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="card overflow-hidden">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Kewajiban &amp; Ekuitas</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Klaim atas aset: kewajiban kepada pihak lain dan ekuitas pemilik.</p>
                    </div>
                    <span class="text-xs text-ink-500">Rp</span>
                </div>
                <div class="table-wrap">
                    <table class="table table-compact">
                        <tbody>
                            <tr>
                                <td class="font-medium text-ink-800">Kewajiban awal</td>
                                <td class="text-right font-medium tabular-nums text-ink-900">{{ rupiah($liabilities['opening_liabilities']) }}</td>
                            </tr>
                            <tr>
                                <td class="pl-6 text-ink-600">Titipan pelanggan / kelebihan bayar</td>
                                <td class="text-right tabular-nums text-ink-700">{{ rupiah($liabilities['customer_deposits']) }}</td>
                            </tr>
                            <tr class="bg-canvas/60">
                                <td class="font-semibold text-ink-900">Total Kewajiban</td>
                                <td class="text-right font-semibold tabular-nums text-ink-900">{{ rupiah($data['total_liabilities']) }}</td>
                            </tr>
                            <tr>
                                <td class="font-medium text-ink-800">Ekuitas awal</td>
                                <td class="text-right font-medium tabular-nums text-ink-900">{{ rupiah($equity['opening_equity']) }}</td>
                            </tr>
                            <tr>
                                <td class="pl-6 text-ink-600">Surplus akuntansi kumulatif</td>
                                <td class="text-right tabular-nums {{ $equity['retained_surplus'] < 0 ? 'text-danger-700' : 'text-ink-700' }}">{{ rupiah($equity['retained_surplus']) }}</td>
                            </tr>
                            <tr class="bg-canvas/60">
                                <td class="font-semibold text-ink-900">Total Ekuitas</td>
                                <td class="text-right font-semibold tabular-nums text-ink-900">{{ rupiah($data['total_equity']) }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="bg-canvas">
                                <td class="font-semibold text-ink-900">Total Kewajiban + Ekuitas</td>
                                <td class="text-right font-bold tabular-nums text-ink-950">{{ rupiah($data['total_liabilities_and_equity']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Surplus akuntansi kumulatif</h2>
                    <p class="mt-0.5 text-xs text-ink-500">Dari tanggal saldo awal {{ format_date($data['opening_date']) }} sampai {{ format_date($data['as_of']) }}.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table table-compact">
                    <tbody>
                        <tr><td class="text-ink-600">Pendapatan kumulatif (pesanan selesai)</td><td class="text-right tabular-nums text-ink-900">{{ rupiah($data['cumulative_revenue']) }}</td></tr>
                        <tr><td class="pl-6 text-ink-600">Harga pokok penjualan (bahan)</td><td class="text-right tabular-nums text-ink-600">−{{ rupiah($data['cumulative_cogs']) }}</td></tr>
                        <tr><td class="pl-6 text-ink-600">Total beban operasional (termasuk penyusutan &amp; penghapusan)</td><td class="text-right tabular-nums text-ink-600">−{{ rupiah($data['cumulative_expenses']) }}</td></tr>
                        <tr class="bg-canvas">
                            <td class="font-semibold text-ink-900">Surplus akuntansi kumulatif</td>
                            <td class="text-right font-bold tabular-nums {{ $equity['retained_surplus'] < 0 ? 'text-danger-700' : 'text-ink-950' }}">{{ rupiah($equity['retained_surplus']) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <p class="mt-4 text-[11px] leading-relaxed text-ink-400">Nilai persediaan memakai biaya rata-rata tertimbang; aset tetap memakai nilai buku setelah penyusutan garis lurus; barang dalam proses adalah bahan yang sudah dipakai tetapi pesanan belum selesai/batal pada tanggal laporan. Selisih yang tidak nol menandakan data saldo awal atau transaksi perlu diperiksa.</p>
    @endif
@endsection

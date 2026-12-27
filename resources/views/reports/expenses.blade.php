@extends('layouts.app')

@section('title', 'Laporan Pengeluaran')

@section('content')
    @php
        $exportQuery = request()->only(['period', 'start_date', 'end_date']);
        $csvUrl = route('reports.export', array_merge(['report' => 'expenses', 'format' => 'csv'], $exportQuery));
        $pdfUrl = route('reports.export', array_merge(['report' => 'expenses', 'format' => 'pdf'], $exportQuery));
        $maxAmount = max(1, (float) $data['groups']->max('amount'));
    @endphp

    <x-page-header
        eyebrow="Laporan Keuangan"
        title="Laporan Pengeluaran"
        :subtitle="'Periode ' . format_date($period['start']) . ' - ' . format_date($period['end']) . ' (' . $period['label'] . '). Rekap pengeluaran kas dan nonkas per kategori beserta rincian transaksi.'"
        :back="route('reports.index')"
        backLabel="Semua laporan"
    >
        <x-slot:actions>
            <a href="{{ $csvUrl }}" class="btn-secondary btn-sm h-[34px]"><x-icon name="file-down" class="h-3.5 w-3.5" />CSV</a>
            <a href="{{ $pdfUrl }}" class="btn-primary btn-sm h-[34px]"><x-icon name="file-text" class="h-3.5 w-3.5" />PDF</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-5 p-4">
        @include('partials.period-filter', ['period' => $period, 'action' => route('reports.expenses')])
    </div>

    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Total pengeluaran tercatat" :value="rupiah($data['total'])" icon="receipt" hint="Kas dan nonkas pada periode" />
        <x-stat label="Pengeluaran kas" :value="rupiah($data['total_cash'])" icon="wallet" hint="Termasuk pembelian bahan dan aset" />
        <x-stat label="Pengeluaran nonkas" :value="rupiah($data['total_non_cash'])" icon="landmark" hint="Penyesuaian persediaan tanpa arus kas" />
        <x-stat label="Jumlah transaksi" :value="number_short($data['expenses']->count()) . ' catatan'" icon="list" hint="Rincian di bawah" />
    </div>

    <div class="mb-5 grid gap-5 xl:grid-cols-[1fr_1.4fr]">
        <div class="card overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Rekap per kategori</h2>
                    <p class="mt-0.5 text-xs text-ink-500">Termasuk kategori persediaan dan aset karena keduanya pengeluaran tercatat.</p>
                </div>
            </div>
            @if ($data['groups']->isEmpty())
                <x-empty-state icon="receipt" title="Belum ada pengeluaran" description="Belum ada pengeluaran tercatat pada periode ini." />
            @else
                <ul class="divide-y divide-line">
                    @foreach ($data['groups'] as $row)
                        <li class="px-5 py-3.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-ink-900">{{ $row['name'] }}</p>
                                    <p class="mt-0.5 text-[11px] text-ink-500">{{ $row['type_label'] }} · {{ number_short($row['count']) }} transaksi</p>
                                </div>
                                <p class="shrink-0 text-sm font-semibold tabular-nums text-ink-900">{{ rupiah($row['amount']) }}</p>
                            </div>
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-sand">
                                <div class="h-full rounded-full {{ in_array($row['slug'], ['pembelian_bahan', 'pembelian_aset'], true) ? 'bg-ink-800' : 'bg-olive-600' }}" style="width: {{ max(3, round($row['amount'] / $maxAmount * 100)) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="flex items-center justify-between gap-3 border-t border-line bg-canvas px-5 py-3.5 text-xs">
                    <span class="font-semibold text-ink-900">Total</span>
                    <span class="font-bold tabular-nums text-ink-950">{{ rupiah($data['total']) }}</span>
                </div>
            @endif
        </div>

        <div class="card overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Rincian pengeluaran</h2>
                    <p class="mt-0.5 text-xs text-ink-500">Diurutkan dari tanggal transaksi terbaru.</p>
                </div>
                <span class="text-xs text-ink-500">{{ $data['expenses']->count() }} catatan</span>
            </div>
            @if ($data['expenses']->isEmpty())
                <x-empty-state icon="receipt" title="Belum ada rincian" description="Tidak ada transaksi pengeluaran pada periode ini." />
            @else
                <div class="table-wrap max-h-[560px] overflow-y-auto">
                    <table class="table table-compact">
                        <thead>
                            <tr>
                                <th>Nomor / tanggal</th>
                                <th>Kategori &amp; keterangan</th>
                                <th>Sifat</th>
                                <th class="text-right">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data['expenses'] as $expense)
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <span class="block font-mono text-[11px] text-ink-600">{{ $expense->expense_number }}</span>
                                        <span class="text-[11px] text-ink-400">{{ format_date($expense->expense_date) }}</span>
                                    </td>
                                    <td>
                                        <span class="block font-medium text-ink-900">{{ $expense->category?->name ?? 'Tanpa kategori' }}</span>
                                        <span class="mt-0.5 block max-w-md text-[11px] leading-relaxed text-ink-500">{{ $expense->description }}</span>
                                        <div class="mt-1 flex flex-wrap gap-1.5 text-[10px] text-ink-400">
                                            @if ($expense->supplier)<span>Supplier: {{ $expense->supplier->name }}</span>@endif
                                            @if ($expense->material)<span>Bahan: {{ $expense->material->name }}</span>@endif
                                            @if ($expense->is_system)<span class="rounded bg-sand px-1.5 py-0.5 font-semibold text-ink-500">Otomatis sistem</span>@endif
                                        </div>
                                    </td>
                                    <td>
                                        <x-badge :tone="$expense->is_cash ? 'olive' : 'beige'">{{ $expense->is_cash ? 'Kas' : 'Nonkas' }}</x-badge>
                                        @if ($expense->is_cash)
                                            <span class="mt-1 block text-[10px] text-ink-400">{{ $expense->methodLabel() }}</span>
                                        @endif
                                    </td>
                                    <td class="text-right font-medium whitespace-nowrap tabular-nums text-ink-900">{{ rupiah($expense->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <p class="text-[11px] leading-relaxed text-ink-400">Pengeluaran nonkas berasal dari penyesuaian persediaan (barang keluar/hilang) dan tidak mengurangi kas. Kategori beban operasional yang bukan persediaan atau aset masuk ke laporan laba rugi; pembelian bahan dan aset masuk ke neraca sebagai persediaan/aset tetap.</p>
@endsection

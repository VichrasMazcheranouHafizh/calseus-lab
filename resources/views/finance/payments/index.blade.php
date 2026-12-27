@extends('layouts.app')

@section('title', 'Pembayaran')

@section('content')
    <x-page-header
        eyebrow="Keuangan"
        title="Pembayaran & pengembalian dana"
        subtitle="Catatan uang masuk dari pelanggan dan pengembalian dana pesanan batal. Pembayaran dicatat dari halaman detail pesanan agar tervalidasi terhadap sisa tagihan."
    />

    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Uang masuk bulan ini" :value="rupiah($summary['month_in'])" icon="arrow-down-left" tone="olive" />
        <x-stat label="Refund bulan ini" :value="rupiah($summary['month_refund'])" icon="undo-2" :tone="$summary['month_refund'] > 0 ? 'warning' : 'default'" />
        <x-stat label="Total uang masuk" :value="rupiah($summary['total_in'])" icon="wallet" hint="Seluruh pembayaran tercatat" />
        <x-stat label="Total refund" :value="rupiah($summary['total_refund'])" icon="rotate-ccw" :tone="$summary['total_refund'] > 0 ? 'warning' : 'default'" />
    </div>

    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('payments.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1.4fr_1fr_auto]">
            <div>
                <label for="q" class="label">Cari</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="No. pembayaran, referensi, no. pesanan" class="input">
            </div>
            <div>
                <label for="type" class="label">Jenis transaksi</label>
                <select id="type" name="type" class="select">
                    <option value="">Semua jenis</option>
                    <option value="payment" @selected($filters['type'] === 'payment')>Pembayaran</option>
                    <option value="refund" @selected($filters['type'] === 'refund')>Pengembalian dana</option>
                </select>
            </div>
            <div>
                <label for="method" class="label">Metode</label>
                <select id="method" name="method" class="select">
                    <option value="">Semua metode</option>
                    @foreach (\App\Models\Payment::METHODS as $key => $label)
                        <option value="{{ $key }}" @selected($filters['method'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-secondary h-[38px]"><x-icon name="filter" class="h-3.5 w-3.5" />Terapkan</button>
                @if ($filters['q'] !== '' || $filters['type'] !== '' || $filters['method'] !== '')
                    <a href="{{ route('payments.index') }}" class="btn-ghost btn-sm h-[38px]">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <h2 class="card-title">Buku pembayaran</h2>
            <span class="text-xs text-ink-500">{{ $payments->total() }} transaksi</span>
        </div>
        @if ($payments->isEmpty())
            <x-empty-state icon="wallet" title="Belum ada transaksi" description="Pembayaran pelanggan dan refund akan tampil di sini." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No. pembayaran</th>
                            <th>Tanggal</th>
                            <th>Pesanan / pelanggan</th>
                            <th>Jenis</th>
                            <th>Metode</th>
                            <th class="text-right">Nominal</th>
                            <th>Referensi</th>
                            <th>Dicatat oleh</th>
                            <th class="text-right">Bukti</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td class="font-mono text-xs text-ink-600">{{ $payment->payment_number }}</td>
                                <td class="whitespace-nowrap text-xs text-ink-500">{{ format_datetime($payment->paid_at) }}</td>
                                <td>
                                    @if ($payment->order)
                                        <a href="{{ route('orders.show', $payment->order_id) }}" class="link font-mono text-xs">{{ $payment->order->order_number }}</a>
                                    @else — @endif
                                    <p class="mt-0.5 text-[11px] text-ink-400">{{ $payment->order?->customer?->name ?? 'Pelanggan dihapus' }}</p>
                                </td>
                                <td><x-badge :tone="$payment->isRefund() ? 'danger' : 'olive'">{{ $payment->typeLabel() }}</x-badge></td>
                                <td class="text-xs text-ink-700">{{ $payment->methodLabel() }}</td>
                                <td class="text-right font-semibold tabular-nums {{ $payment->isRefund() ? 'text-danger-700' : 'text-ink-900' }}">{{ $payment->isRefund() ? '−' : '' }}{{ rupiah($payment->amount) }}</td>
                                <td class="max-w-[180px] text-xs text-ink-500">
                                    {{ $payment->reference_number ?: '—' }}
                                    @if ($payment->notes)<span class="block truncate text-[11px] text-ink-400" title="{{ $payment->notes }}">{{ $payment->notes }}</span>@endif
                                </td>
                                <td class="text-xs text-ink-500">{{ $payment->recorder?->name ?? '—' }}</td>
                                <td class="text-right">
                                    @if ($payment->proof_path)
                                        <a href="{{ route('payments.proof', $payment) }}" target="_blank" rel="noopener" class="link-muted inline-flex items-center gap-1 text-xs font-semibold"><x-icon name="paperclip" class="h-3 w-3" />Lihat</a>
                                    @else
                                        <span class="text-xs text-ink-300">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $payments])
        @endif
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Pesanan')

@section('content')
    @php
        $user = auth()->user();
        $canCreate = $user->hasAnyRole(['owner', 'operator']);
        $statusTabs = ['' => 'Semua', 'active' => 'Berjalan', 'queue' => 'Intake & persetujuan'];
        foreach (\App\Models\Order::STATUS_LABELS as $key => $label) {
            $statusTabs[$key] = $label;
        }
        $statusTabs['cancelled'] = 'Dibatalkan';
    @endphp
    <x-page-header
        eyebrow="Operasional"
        title="Pesanan"
        subtitle="Semua pesanan Calseus Lab dari intake hingga selesai. Gunakan filter status untuk fokus pada antrean tertentu."
    >
        <x-slot:actions>
            @if ($canCreate)
                <a href="{{ route('orders.create') }}" class="btn-primary">
                    <x-icon name="plus" class="h-4 w-4" />Pesanan baru
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 flex gap-1.5 overflow-x-auto pb-1 scrollbar-none" role="tablist" aria-label="Filter status pesanan">
        @foreach ($statusTabs as $key => $label)
            @php
                $count = match ($key) {
                    '' => $totalAll,
                    'active' => (int) collect(\App\Models\Order::ACTIVE_STATUSES)->sum(fn ($s) => (int) ($counts[$s] ?? 0)),
                    'queue' => (int) collect([\App\Models\Order::STATUS_NEW, \App\Models\Order::STATUS_INSPECTION, \App\Models\Order::STATUS_WAITING_APPROVAL])->sum(fn ($s) => (int) ($counts[$s] ?? 0)),
                    default => (int) ($counts[$key] ?? 0),
                };
            @endphp
            <a href="{{ route('orders.index', array_filter(['status' => $key, 'q' => $filters['q'], 'from' => $filters['from'], 'to' => $filters['to'], 'unpaid' => $filters['unpaid'] ? '1' : null])) }}"
               class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition {{ $filters['status'] === $key ? 'border-ink-900 bg-ink-900 text-paper' : 'border-line bg-paper text-ink-600 hover:border-line-strong hover:text-ink-900' }}">
                {{ $label }}
                <span class="rounded-full px-1.5 py-0.5 text-[10px] tabular-nums {{ $filters['status'] === $key ? 'bg-white/15 text-paper' : 'bg-canvas text-ink-500' }}">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('orders.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1.6fr_1fr_1fr_auto_auto]">
            <input type="hidden" name="status" value="{{ $filters['status'] }}">
            <div>
                <label for="q" class="label">Cari pesanan</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="No. pesanan, pelanggan, WhatsApp, merek, jenis sepatu" class="input">
            </div>
            <div>
                <label for="from" class="label">Masuk dari</label>
                <input id="from" name="from" type="date" value="{{ $filters['from'] }}" class="input">
            </div>
            <div>
                <label for="to" class="label">Sampai</label>
                <input id="to" name="to" type="date" value="{{ $filters['to'] }}" class="input">
            </div>
            <div class="flex items-end pb-2.5">
                <label class="flex items-center gap-2 text-sm text-ink-700">
                    <input type="checkbox" name="unpaid" value="1" class="checkbox" @checked($filters['unpaid'])>
                    Belum lunas
                </label>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-secondary h-[38px]"><x-icon name="filter" class="h-3.5 w-3.5" />Terapkan</button>
                @if ($filters['q'] !== '' || $filters['from'] !== '' || $filters['to'] !== '' || $filters['unpaid'])
                    <a href="{{ route('orders.index', array_filter(['status' => $filters['status']])) }}" class="btn-ghost btn-sm h-[38px]">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <h2 class="card-title">Daftar pesanan</h2>
            <span class="text-xs text-ink-500">{{ $orders->total() }} pesanan ditemukan</span>
        </div>
        @if ($orders->isEmpty())
            <x-empty-state icon="clipboard-list" title="Tidak ada pesanan yang cocok" description="Ubah filter atau buat pesanan baru untuk pelanggan.">
                <x-slot:action>
                    @if ($canCreate)
                        <a href="{{ route('orders.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="h-3.5 w-3.5" />Pesanan baru</a>
                    @endif
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Pelanggan</th>
                            <th class="text-center">Sepatu</th>
                            <th class="text-center">Layanan</th>
                            <th>Status</th>
                            <th>Pembayaran</th>
                            <th class="text-right">Total disetujui</th>
                            <th>Masuk</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            @php $pay = $order->paymentSummary(); @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('orders.show', $order) }}" class="link font-mono text-xs">{{ $order->order_number }}</a>
                                    @if ($order->estimated_completion_date)
                                        <p class="mt-0.5 whitespace-nowrap text-[11px] text-ink-400">Estimasi {{ format_date($order->estimated_completion_date) }}</p>
                                    @endif
                                </td>
                                <td>
                                    <p class="font-medium text-ink-900">{{ $order->customer?->name ?? 'Pelanggan dihapus' }}</p>
                                    <p class="text-[11px] text-ink-400">{{ $order->customer?->customer_code }} · {{ $order->customer?->whatsapp }}</p>
                                </td>
                                <td class="text-center tabular-nums">{{ $order->shoes_count }}</td>
                                <td class="text-center tabular-nums">{{ $order->order_services_count }}</td>
                                <td><x-badge :tone="$order->status_tone">{{ $order->status_label }}</x-badge></td>
                                <td><x-badge :tone="$pay['tone']">{{ $pay['label'] }}</x-badge></td>
                                <td class="text-right font-medium text-ink-900 tabular-nums">{{ $order->approved_total !== null ? rupiah($order->approved_total) : '—' }}</td>
                                <td class="whitespace-nowrap text-xs text-ink-500">{{ format_date($order->created_at) }}</td>
                                <td class="text-right">
                                    <a href="{{ route('orders.show', $order) }}" class="btn-icon" title="Buka pesanan" aria-label="Buka pesanan {{ $order->order_number }}"><x-icon name="arrow-up-right" class="h-4 w-4" /></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $orders])
        @endif
    </div>
@endsection

@extends('layouts.app')
@php use Illuminate\Support\Str; @endphp

@section('title', $customer->name)

@section('content')
    @php $canManage = auth()->user()->hasAnyRole(['owner', 'operator']); @endphp
    <x-page-header
        eyebrow="Pelanggan · {{ $customer->customer_code }}"
        :title="$customer->name"
        :subtitle="$customer->category_label . ($customer->area ? ' · ' . $customer->area : '') . ($customer->is_archived ? ' · Diarsipkan' : '')"
        :back="route('customers.index')"
        backLabel="Semua pelanggan"
    >
        <x-slot:actions>
            @if ($canManage)
                <a href="{{ route('orders.create', ['customer_id' => $customer->id]) }}" class="btn-primary">
                    <x-icon name="plus" class="h-4 w-4" />Pesanan baru
                </a>
                <a href="{{ route('customers.edit', $customer) }}" class="btn-secondary">
                    <x-icon name="pencil" class="h-4 w-4" />Ubah data
                </a>
                <form method="POST" action="{{ route('customers.toggle-archive', $customer) }}" x-confirm="'{{ $customer->is_archived ? 'Aktifkan kembali pelanggan ini?' : 'Arsipkan pelanggan ini? Pelanggan tidak akan muncul di pilihan pesanan baru.' }}'">
                    @csrf
                    <button type="submit" class="btn-ghost btn-sm h-[38px]">
                        <x-icon :name="$customer->is_archived ? 'archive-restore' : 'archive'" class="h-4 w-4" />{{ $customer->is_archived ? 'Aktifkan kembali' : 'Arsipkan' }}
                    </button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-5 xl:grid-cols-[1fr_1.6fr]">
        <div class="space-y-5">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Data pelanggan</h2>
                    <x-badge :tone="$customer->is_archived ? 'neutral' : 'olive'">{{ $customer->is_archived ? 'Diarsipkan' : 'Aktif' }}</x-badge>
                </div>
                <div class="card-body space-y-4">
                    <div class="flex items-center gap-3 rounded-xl border border-line bg-canvas/70 p-3.5">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-ink-900 text-sm font-bold text-paper">{{ Str::upper(Str::substr($customer->name, 0, 2)) }}</span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ink-900">{{ $customer->name }}</p>
                            <p class="text-xs text-ink-500">Bergabung {{ format_date($customer->registered_at) }}</p>
                        </div>
                    </div>
                    <dl class="space-y-3 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-500">WhatsApp</dt>
                            <dd class="text-right font-medium text-ink-900">{{ $customer->whatsapp }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-500">Kategori</dt>
                            <dd class="text-right"><x-badge tone="beige">{{ $customer->category_label }}</x-badge></dd>
                        </div>
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-500">Area</dt>
                            <dd class="text-right font-medium text-ink-900">{{ $customer->area ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-500">Alamat</dt>
                            <dd class="mt-1 rounded-lg bg-canvas px-3 py-2 text-ink-800">{{ $customer->address ?: 'Belum diisi' }}</dd>
                        </div>
                        <div>
                            <dt class="text-ink-500">Catatan</dt>
                            <dd class="mt-1 rounded-lg bg-canvas px-3 py-2 text-ink-800">{{ $customer->notes ?: 'Tidak ada catatan' }}</dd>
                        </div>
                    </dl>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="card-subtle p-3">
                            <p class="text-[11px] text-ink-500">Pesanan (non-batal)</p>
                            <p class="mt-1 text-xl font-semibold text-ink-900 tabular-nums">{{ $customer->orders_count }}</p>
                        </div>
                        @if ($totalPaid !== null)
                            <div class="card-subtle p-3">
                                <p class="text-[11px] text-ink-500">Total nilai pesanan selesai</p>
                                <p class="mt-1 text-lg font-semibold text-ink-900 tabular-nums">{{ rupiah($totalPaid) }}</p>
                            </div>
                        @endif
                    </div>
                    <p class="text-[11px] leading-relaxed text-ink-400">
                        Data pribadi pelanggan bersifat rahasia. Jangan membagikan nomor WhatsApp atau alamat di luar keperluan operasional.
                    </p>
                </div>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="card-header">
                <h2 class="card-title">Riwayat pesanan</h2>
                <span class="text-xs text-ink-500">{{ $orders->total() }} pesanan</span>
            </div>
            @if ($orders->isEmpty())
                <x-empty-state icon="clipboard-list" title="Belum ada pesanan" description="Pesanan pelanggan ini akan tampil di sini setelah dibuat melalui intake.">
                    <x-slot:action>
                        @if ($canManage)
                            <a href="{{ route('orders.create', ['customer_id' => $customer->id]) }}" class="btn-primary btn-sm"><x-icon name="plus" class="h-3.5 w-3.5" />Buat pesanan</a>
                        @endif
                    </x-slot:action>
                </x-empty-state>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No. Pesanan</th>
                                <th>Tanggal masuk</th>
                                <th class="text-center">Sepatu</th>
                                <th>Status</th>
                                <th>Pembayaran</th>
                                <th class="text-right">Total disetujui</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                @php $pay = $order->paymentSummary(); @endphp
                                <tr>
                                    <td><a href="{{ route('orders.show', $order) }}" class="link font-mono text-xs">{{ $order->order_number }}</a></td>
                                    <td class="whitespace-nowrap text-ink-600">{{ format_date($order->created_at) }}</td>
                                    <td class="text-center tabular-nums">{{ $order->shoes_count }}</td>
                                    <td><x-badge :tone="$order->status_tone">{{ $order->status_label }}</x-badge></td>
                                    <td><x-badge :tone="$pay['tone']">{{ $pay['label'] }}</x-badge></td>
                                    <td class="text-right font-medium text-ink-900 tabular-nums">{{ $order->approved_total !== null ? rupiah($order->approved_total) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @include('partials.pagination', ['paginator' => $orders])
            @endif
        </div>
    </div>
@endsection

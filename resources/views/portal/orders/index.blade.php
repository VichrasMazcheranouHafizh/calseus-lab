@extends('layouts.portal')
@section('title', 'Pesanan Saya')
@section('content')
    <div><p class="eyebrow">Riwayat perawatan</p><h1 class="mt-1 font-display text-3xl">Pesanan saya</h1><p class="mt-2 text-sm text-ink-500">Status pesanan diperbarui mengikuti proses operasional Calseus Lab.</p></div>
    <nav class="mt-6 flex gap-2 overflow-x-auto border-b border-line pb-3 text-xs">
        @foreach (['all' => 'Semua', 'waiting' => 'Menunggu', 'in_progress' => 'Dikerjakan', 'ready' => 'Siap diambil', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $key => $label)
            <a href="{{ route('portal.orders.index', ['status' => $key]) }}" class="shrink-0 px-3 py-2 font-semibold {{ $filter === $key ? 'bg-ink-950 text-paper' : 'bg-white text-ink-600' }}">{{ $label }}</a>
        @endforeach
    </nav>
    <div class="divide-y divide-line">
        @forelse ($orders as $order)
            <a href="{{ route('portal.orders.show', $order) }}" class="grid gap-3 py-5 sm:grid-cols-[1fr_auto] sm:items-center">
                <div><p class="font-semibold">{{ $order->order_number }}</p><p class="mt-1 text-xs text-ink-500">{{ $order->created_at->translatedFormat('j F Y') }} · {{ $order->shoes_count }} pasang · {{ $order->orderServices->whereIn('status', ['approved', 'in_progress', 'completed'])->pluck('service_name')->unique()->implode(', ') ?: 'Pemeriksaan / rekomendasi layanan' }}</p></div>
                <span class="text-xs font-semibold">{{ $order->status_label }}</span>
            </a>
        @empty
            <p class="py-10 text-sm text-ink-500">Belum ada pesanan untuk filter ini.</p>
        @endforelse
    </div>
    @if ($orders->hasPages())<div class="mt-5">{{ $orders->links() }}</div>@endif
@endsection

@extends('layouts.portal')
@section('title', $order->order_number)
@section('content')
    <a href="{{ route('portal.dashboard') }}" class="text-xs font-semibold text-olive-800">← Kembali ke pesanan</a>
    <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
        <div><p class="eyebrow">Detail pesanan</p><h1 class="mt-1 font-display text-3xl">{{ $order->order_number }}</h1><p class="mt-2 text-sm text-ink-500">Dibuat {{ $order->created_at->translatedFormat('j F Y') }}</p></div>
        <span class="badge-{{ $order->status_tone }}">{{ $order->status_label }}</span>
    </div>
    @if ($order->estimated_completion_date)<div class="card mt-6 p-5"><p class="text-xs text-ink-500">Estimasi selesai</p><p class="mt-1 font-semibold">{{ $order->estimated_completion_date->translatedFormat('l, j F Y') }}</p></div>@endif
    <section class="card mt-6 overflow-hidden">
        <div class="card-header"><h2 class="card-title">Sepatu &amp; Care Passport</h2></div>
        @foreach ($order->shoes as $shoe)
            <div class="border-t border-line px-5 py-5">
                <h3 class="font-semibold">{{ $shoe->brand ?: 'Sepatu' }} — {{ $shoe->shoe_type }}</h3>
                <p class="mt-1 text-xs text-ink-500">{{ $shoe->color ?: 'Warna tidak dicatat' }}</p>
                @if ($shoe->passport)
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-canvas p-4">
                        <div><p class="text-xs text-ink-500">Care Passport</p><p class="mt-1 font-semibold">{{ $shoe->passport->passport_number }} <span class="badge-{{ $shoe->passport->qc_tone }} ml-1">{{ $shoe->passport->qc_label }}</span></p></div>
                        <div class="flex gap-2"><a class="btn-secondary" href="{{ route('portal.passports.show', $shoe->passport) }}">Lihat dokumentasi</a><a class="btn-ghost" href="{{ route('portal.passports.pdf', $shoe->passport) }}">Unduh PDF</a></div>
                    </div>
                @else
                    <p class="mt-3 text-xs text-ink-500">Care Passport akan tersedia setelah dokumentasi perawatan dimulai.</p>
                @endif
            </div>
        @endforeach
    </section>
    @if ($order->approved_total !== null || $order->status === \App\Models\Order::STATUS_COMPLETED)
        <div class="mt-5 flex justify-end"><a href="{{ route('portal.invoice.pdf', $order) }}" class="btn-primary">Unduh invoice PDF</a></div>
    @endif
@endsection

@extends('layouts.portal')
@section('title', 'Koleksi Sepatu')
@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="eyebrow">Riwayat per sepatu</p><h1 class="mt-1 font-display text-3xl">Koleksi sepatu</h1><p class="mt-2 max-w-xl text-sm text-ink-500">Setiap pasang sepatu yang pernah Anda titipkan, lengkap dengan riwayat layanan dan tautan Care Passport.</p></div>
        <a href="{{ route('portal.bookings.create') }}" class="btn-primary">Booking perawatan</a>
    </div>
    <div class="mt-7 grid gap-4 sm:grid-cols-2">
        @forelse ($shoes as $shoe)
            <article class="flex flex-col border border-line bg-white p-5">
                <div class="flex items-start justify-between gap-3">
                    <div><p class="text-[10px] font-semibold tracking-widest text-ink-400 uppercase">Sepatu #{{ $shoe->shoe_number }}</p><h2 class="mt-1 font-display text-xl">{{ $shoe->brand ?: 'Sepatu' }} · {{ $shoe->shoe_type }}</h2><p class="mt-1 text-xs text-ink-500">{{ collect([$shoe->material, $shoe->color, $shoe->size ? 'Ukuran '.$shoe->size : null])->filter()->implode(' · ') ?: 'Detail belum dicatat' }}</p></div>
                    @if ($shoe->passport)<span class="shrink-0 text-[10px] font-semibold text-olive-800">{{ $shoe->passport->qc_label }}</span>@endif
                </div>
                <dl class="mt-4 space-y-2 border-t border-line pt-3 text-xs">
                    <div class="flex justify-between gap-3"><dt class="text-ink-500">Pesanan</dt><dd class="font-semibold">{{ $shoe->order->order_number }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-ink-500">Status pesanan</dt><dd>{{ $shoe->order->status_label }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-ink-500">Layanan disetujui</dt><dd>{{ $shoe->orderServices->count() }} layanan</dd></div>
                </dl>
                <div class="mt-auto flex flex-wrap gap-4 pt-4 text-xs font-semibold">
                    <a href="{{ route('portal.shoes.show', $shoe) }}" class="text-olive-800 underline underline-offset-4">Riwayat sepatu</a>
                    @if ($shoe->passport)<a href="{{ route('portal.passports.show', $shoe->passport) }}" class="text-olive-800 underline underline-offset-4">Care Report</a>@endif
                    <a href="{{ route('portal.orders.show', $shoe->order) }}" class="text-olive-800 underline underline-offset-4">Pesanan</a>
                </div>
            </article>
        @empty
            <div class="border-y border-line py-8 text-sm text-ink-500 sm:col-span-2">Belum ada sepatu dalam koleksi Anda. Buat booking untuk memulai perawatan pertama.</div>
        @endforelse
    </div>
    @if ($shoes->hasPages())<div class="mt-5">{{ $shoes->links() }}</div>@endif
@endsection

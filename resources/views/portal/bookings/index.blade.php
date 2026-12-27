@extends('layouts.portal')
@section('title', 'Booking Saya')
@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4"><div><p class="eyebrow">Appointment</p><h1 class="mt-1 font-display text-3xl">Booking saya</h1><p class="mt-2 text-sm text-ink-500">Permintaan jadwal dan status konfirmasinya.</p></div><a href="{{ route('portal.bookings.create') }}" class="btn-primary">Buat booking</a></div>
    <div class="mt-7 divide-y divide-line border-y border-line">
        @forelse ($bookings as $booking)
            <a href="{{ route('portal.bookings.show', $booking) }}" class="flex flex-wrap items-center justify-between gap-4 py-5 hover:bg-white">
                <div><p class="font-semibold">{{ $booking->booking_number }}</p><p class="mt-1 text-xs text-ink-500">{{ $booking->slot->starts_at->translatedFormat('l, j F Y · H:i') }} · {{ $booking->shoes->count() }} sepatu</p></div>
                <span class="text-xs font-semibold {{ $booking->status === 'confirmed' ? 'text-olive-800' : 'text-ink-600' }}">{{ $booking->statusLabel() }}</span>
            </a>
        @empty
            <div class="py-10"><p class="font-display text-xl">Belum ada booking.</p><p class="mt-2 text-sm text-ink-500">Buat permintaan appointment untuk sepatu yang ingin dirawat.</p><a href="{{ route('portal.bookings.create') }}" class="btn-primary mt-4">Mulai booking</a></div>
        @endforelse
    </div>
    @if ($bookings->hasPages())<div class="mt-5">{{ $bookings->links() }}</div>@endif
@endsection

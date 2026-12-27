@extends('layouts.app')
@section('title', 'Appointment Pelanggan')
@section('content')
    <x-page-header eyebrow="Layanan pelanggan" title="Appointment" subtitle="Permintaan jadwal pelanggan. Booking dikonfirmasi secara manual sebelum menjadi jadwal final." />
    <div class="mb-5 flex flex-wrap gap-2">
        @foreach (['pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', 'all' => 'Semua'] as $key => $label)
            <a href="{{ route('appointments.index', ['status' => $key]) }}" class="border px-3 py-2 text-xs font-semibold {{ $status === $key ? 'border-ink-950 bg-ink-950 text-paper' : 'border-line bg-white text-ink-600' }}">{{ $label }}</a>
        @endforeach
    </div>
    <div class="overflow-hidden border-y border-line">
        @forelse ($appointments as $appointment)
            <a href="{{ route('appointments.show', $appointment) }}" class="grid gap-2 border-b border-line py-4 hover:bg-white sm:grid-cols-[1fr_1fr_auto] sm:items-center">
                <div><p class="font-semibold">{{ $appointment->booking_number }} · {{ $appointment->customer->name }}</p><p class="mt-1 text-xs text-ink-500">{{ $appointment->shoes->count() }} pasang sepatu · {{ ucfirst(str_replace('_', ' ', $appointment->appointment_type)) }}</p></div>
                <div class="text-xs text-ink-600">{{ $appointment->slot->starts_at->translatedFormat('D, j M Y · H:i') }}</div>
                <span class="text-xs font-semibold">{{ $appointment->statusLabel() }}</span>
            </a>
        @empty
            <div class="py-10 text-sm text-ink-500">Belum ada appointment pada filter ini.</div>
        @endforelse
    </div>
    @if ($appointments->hasPages())<div class="mt-5">{{ $appointments->links() }}</div>@endif
@endsection

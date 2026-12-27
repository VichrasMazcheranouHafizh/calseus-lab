@extends('layouts.portal')
@section('title', 'Pesanan Saya')
@section('content')
    <div class="mb-7">
        <p class="eyebrow">Selamat datang</p>
        <h1 class="mt-1 font-display text-3xl">Halo, {{ $customer->name }}</h1>
        <p class="mt-2 text-sm text-ink-600">Pantau status perawatan sepatu dan dokumentasi Care Passport Anda di sini.</p>
        <div class="mt-4 flex flex-wrap gap-4 text-xs font-semibold"><a href="{{ route('portal.profile.edit') }}" class="text-olive-800 underline underline-offset-4">Kelola profil</a><a href="{{ route('portal.shoes.index') }}" class="text-olive-800 underline underline-offset-4">Koleksi sepatu</a><a href="{{ route('services.index') }}" class="text-olive-800 underline underline-offset-4">Lihat katalog layanan</a><a href="{{ route('portal.reviews.index') }}" class="text-olive-800 underline underline-offset-4">Ulasan saya</a></div>
    </div>
    <div class="mb-8 flex flex-wrap gap-3"><a href="{{ route('portal.bookings.create') }}" class="btn-primary">Buat booking</a><a href="{{ route('portal.orders.index') }}" class="btn-secondary">Semua pesanan</a><a href="{{ route('portal.bookings.index') }}" class="btn-ghost">Booking saya</a></div>
    @if ($upcomingAppointments->isNotEmpty())
        <section class="mb-8"><div class="mb-3 flex items-baseline justify-between"><h2 class="font-display text-xl">Appointment berikutnya</h2><a href="{{ route('portal.bookings.index') }}" class="text-xs font-semibold text-olive-800">Semua booking</a></div>
            <div class="divide-y divide-line border-y border-line">@foreach ($upcomingAppointments as $appointment)<a href="{{ route('portal.bookings.show', $appointment) }}" class="flex flex-wrap justify-between gap-3 py-4"><div><p class="font-semibold">{{ $appointment->booking_number }}</p><p class="mt-1 text-xs text-ink-500">{{ $appointment->slot->starts_at->translatedFormat('D, j F · H:i') }}</p></div><span class="text-xs font-semibold">{{ $appointment->statusLabel() }}</span></a>@endforeach</div>
        </section>
    @endif
    <div class="mb-8 grid gap-3 sm:grid-cols-3">
        @foreach ([['Total pesanan', $summary['total']], ['Sedang diproses', $summary['active']], ['Selesai', $summary['completed']]] as [$label, $value])
            <div class="card p-5"><p class="text-xs text-ink-500">{{ $label }}</p><p class="mt-2 font-display text-3xl">{{ $value }}</p></div>
        @endforeach
    </div>
    <section class="card overflow-hidden">
        <div class="card-header"><div><h2 class="card-title">Riwayat pesanan</h2><p class="mt-1 text-xs text-ink-500">Pilih pesanan untuk melihat layanan, perkembangan, dan Care Passport.</p></div></div>
        @forelse ($orders as $order)
            <a href="{{ route('portal.orders.show', $order) }}" class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-4 transition hover:bg-canvas/60">
                <div><p class="font-semibold">{{ $order->order_number }}</p><p class="mt-1 text-xs text-ink-500">{{ $order->created_at->translatedFormat('j F Y') }} · {{ $order->shoes_count }} pasang sepatu</p></div>
                <div class="flex items-center gap-3"><span class="badge-{{ $order->status_tone }}">{{ $order->status_label }}</span><x-icon name="chevron-right" class="h-4 w-4 text-ink-400" /></div>
            </a>
        @empty
            <p class="border-t border-line px-5 py-8 text-center text-sm text-ink-500">Belum ada pesanan yang tercatat.</p>
        @endforelse
        @if ($orders->hasPages())<div class="border-t border-line px-5 py-4">{{ $orders->links() }}</div>@endif
    </section>
    <section class="mt-8"><div class="mb-3 flex items-baseline justify-between"><h2 class="font-display text-xl">Pesanan terbaru</h2><a href="{{ route('portal.orders.index') }}" class="text-xs font-semibold text-olive-800">Riwayat pesanan</a></div>
        <div class="divide-y divide-line border-y border-line">@forelse ($latestOrders as $order)<a href="{{ route('portal.orders.show', $order) }}" class="flex flex-wrap items-center justify-between gap-3 py-4"><div><p class="font-semibold">{{ $order->order_number }}</p><p class="mt-1 text-xs text-ink-500">{{ $order->created_at->translatedFormat('j F Y') }} · {{ $order->shoes_count }} sepatu</p></div><span class="text-xs font-semibold">{{ $order->status_label }}</span></a>@empty<p class="py-5 text-sm text-ink-500">Pesanan operasional yang terhubung ke akun Anda akan muncul di sini.</p>@endforelse</div>
    </section>
@endsection

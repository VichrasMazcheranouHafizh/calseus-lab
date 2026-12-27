@extends('layouts.app')
@section('title', $appointment->booking_number)
@section('content')
    <x-page-header eyebrow="Appointment pelanggan" :title="$appointment->booking_number" :subtitle="$appointment->customer->name.' · '.$appointment->customer->whatsapp" :back="route('appointments.index')" backLabel="Appointment" />
    <div class="grid gap-6 xl:grid-cols-[1fr_21rem]">
        <div class="space-y-5">
            <section class="card">
                <div class="card-header"><div><h2 class="card-title">Jadwal &amp; penyerahan</h2><p class="mt-1 text-xs text-ink-500">{{ $appointment->slot->starts_at->translatedFormat('l, j F Y · H:i') }}</p></div><x-badge :tone="$appointment->status === 'confirmed' ? 'olive' : ($appointment->status === 'pending' ? 'warning' : 'neutral')">{{ $appointment->statusLabel() }}</x-badge></div>
                <div class="card-body grid gap-3 text-sm sm:grid-cols-2">
                    <p><span class="block text-xs text-ink-400">Metode</span>{{ ucfirst(str_replace('_', ' ', $appointment->appointment_type)) }}</p>
                    @if ($appointment->area)<p><span class="block text-xs text-ink-400">Area</span>{{ $appointment->area }}</p>@endif
                    @if ($appointment->address)<p class="sm:col-span-2"><span class="block text-xs text-ink-400">Alamat</span>{{ $appointment->address }}</p>@endif
                    @if ($appointment->location_notes)<p class="sm:col-span-2"><span class="block text-xs text-ink-400">Patokan</span>{{ $appointment->location_notes }}</p>@endif
                    @if ($appointment->customer_notes)<p class="sm:col-span-2 whitespace-pre-line"><span class="block text-xs text-ink-400">Catatan pelanggan</span>{{ $appointment->customer_notes }}</p>@endif
                    <p><span class="block text-xs text-ink-400">Permintaan inspeksi</span>{{ $appointment->inspection_requested ? 'Ya' : 'Tidak' }}</p>
                </div>
            </section>
            @foreach ($appointment->shoes as $shoe)
                <section class="card">
                    <div class="card-header"><div><h2 class="card-title">Sepatu {{ $shoe->shoe_number }} · {{ $shoe->shoe_type }}</h2><p class="mt-1 text-xs text-ink-500">{{ collect([$shoe->brand, $shoe->model, $shoe->color, $shoe->material])->filter()->implode(' · ') ?: 'Detail tambahan tidak diisi' }}</p></div></div>
                    <div class="card-body">
                        @if ($shoe->condition_notes)<p class="whitespace-pre-line text-sm leading-6 text-ink-600">{{ $shoe->condition_notes }}</p>@endif
                        @if ($shoe->service_unknown)<p class="mt-2 text-xs font-semibold text-olive-800">Pelanggan meminta pemeriksaan sebelum menentukan layanan.</p>@endif
                        @if ($shoe->services->isNotEmpty())<ul class="mt-3 space-y-1 text-xs">@foreach ($shoe->services as $service)<li>{{ $service->service_name }} · estimasi {{ rupiah($service->estimate_min) }}@if ((float) ($service->estimate_max ?? 0) > (float) $service->estimate_min)–{{ rupiah($service->estimate_max) }}@endif</li>@endforeach</ul>@endif
                        @if ($shoe->photos->isNotEmpty())<div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">@foreach ($shoe->photos as $photo)<img src="{{ route('appointments.photos.file', $photo) }}" alt="Foto booking sepatu {{ $shoe->shoe_number }}" class="aspect-square w-full object-cover">@endforeach</div>@endif
                    </div>
                </section>
            @endforeach
        </div>
        <aside class="space-y-4">
            @if ($appointment->status === 'pending')
                <section class="card p-5"><h2 class="card-title">Tinjau booking</h2><p class="mt-2 text-xs leading-5 text-ink-500">Konfirmasi membuat jadwal final terlihat oleh pelanggan.</p>
                    <form method="POST" action="{{ route('appointments.confirm', $appointment) }}" class="mt-4">@csrf<button class="btn-primary w-full">Konfirmasi jadwal</button></form>
                    <form method="POST" action="{{ route('appointments.reject', $appointment) }}" class="mt-2" onsubmit="return confirm('Tolak booking dan lepaskan kapasitas slot?')">@csrf<button class="btn-ghost w-full text-danger-700">Tolak booking</button></form>
                </section>
            @endif
            @if (in_array($appointment->status, ['pending', 'confirmed']) && ! $appointment->order_id)
                <section class="card p-5"><h2 class="card-title">Ubah jadwal</h2><p class="mt-2 text-xs leading-5 text-ink-500">Booking kembali ke status menunggu konfirmasi.</p>
                    <form method="POST" action="{{ route('appointments.reschedule', $appointment) }}" class="mt-4 space-y-3">@csrf @method('PUT')
                        <select name="scheduled_at" required class="select"><option value="">Pilih slot kosong</option>@foreach ($rescheduleSlots as $slot)<option value="{{ $slot->starts_at->format('Y-m-d H:i:s') }}">{{ $slot->starts_at->translatedFormat('D, j M · H:i') }}</option>@endforeach</select>
                        @error('scheduled_at')<p class="error-text">{{ $message }}</p>@enderror<button class="btn-secondary w-full">Ajukan jadwal baru</button>
                    </form>
                </section>
            @endif
            @if ($appointment->status === 'confirmed' && ! $appointment->order_id)
                <section class="card p-5"><h2 class="card-title">Buat pesanan operasional</h2><p class="mt-2 text-xs leading-5 text-ink-500">Menggunakan record pelanggan utama, membuat Order dan Care Passport, serta menyalin foto booking menjadi dokumentasi before. Rekomendasi harga tetap perlu dibuat dan disetujui lewat workflow order.</p>
                    <form method="POST" action="{{ route('appointments.convert', $appointment) }}" class="mt-4" onsubmit="return confirm('Buat order dari booking ini?')">@csrf<button class="btn-primary w-full">Buat order</button></form>
                </section>
            @elseif ($appointment->order)
                <section class="card p-5"><p class="text-xs text-ink-500">Telah diubah menjadi pesanan</p><a href="{{ route('orders.show', $appointment->order) }}" class="mt-2 inline-block font-semibold text-olive-800 underline">{{ $appointment->order->order_number }} →</a></section>
            @endif
        </aside>
    </div>
@endsection

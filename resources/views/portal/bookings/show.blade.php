@extends('layouts.portal')
@section('title', $appointment->booking_number)
@section('content')
    <a href="{{ route('portal.bookings.index') }}" class="text-xs font-semibold text-olive-800">← Booking saya</a>
    <div class="mt-5 flex flex-wrap items-start justify-between gap-4"><div><p class="eyebrow">Permintaan booking</p><h1 class="mt-1 font-display text-3xl">{{ $appointment->booking_number }}</h1></div><span class="text-sm font-semibold">{{ $appointment->statusLabel() }}</span></div>
    <div class="mt-6 grid gap-8 lg:grid-cols-[1fr_19rem]">
        <section>
            <div class="border-y border-line py-5"><p class="text-xs text-ink-500">Jadwal</p><p class="mt-1 font-semibold">{{ $appointment->slot->starts_at->translatedFormat('l, j F Y · H:i') }} WIB</p><p class="mt-2 text-xs text-ink-500">{{ ['dropoff' => 'Drop-off / penyerahan langsung', 'pickup' => 'Pickup / penjemputan', 'meeting_point' => 'Meeting point'][$appointment->appointment_type] ?? 'Penyerahan' }}</p>
                @if ($appointment->status === 'confirmed' && in_array($appointment->appointment_type, ['dropoff', 'meeting_point']) && filled(setting('appointment_location')))<p class="mt-3 border-l-2 border-olive-700 pl-3 text-sm leading-6">{{ setting('appointment_location') }}</p>@endif
                @if ($appointment->appointment_type === 'pickup')<p class="mt-2 text-xs text-ink-600">{{ $appointment->address }}, {{ $appointment->area }}</p>@endif
            </div>
            <div class="divide-y divide-line">
                @foreach ($appointment->shoes as $shoe)
                    <article class="py-5"><h2 class="font-display text-xl">Sepatu {{ $shoe->shoe_number }} · {{ $shoe->shoe_type }}</h2><p class="mt-1 text-xs text-ink-500">{{ collect([$shoe->brand, $shoe->model, $shoe->color, $shoe->material])->filter()->implode(' · ') }}</p>
                        @if ($shoe->condition_notes)<p class="mt-3 whitespace-pre-line text-sm leading-6 text-ink-600">{{ $shoe->condition_notes }}</p>@endif
                        @if ($shoe->service_unknown)<p class="mt-3 text-xs text-ink-600">Meminta pemeriksaan untuk menentukan layanan.</p>@endif
                        @if ($shoe->services->isNotEmpty())<ul class="mt-3 space-y-1 text-xs">@foreach ($shoe->services as $service)<li>{{ $service->service_name }} — estimasi {{ rupiah($service->estimate_min) }}@if ($service->estimate_max && (float) $service->estimate_max > (float) $service->estimate_min)–{{ rupiah($service->estimate_max) }}@endif</li>@endforeach</ul>@endif
                        @if ($shoe->photos->isNotEmpty())<div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">@foreach ($shoe->photos as $photo)<img src="{{ route('portal.booking-photos.file', $photo) }}" alt="Foto kondisi awal sepatu {{ $shoe->shoe_number }}" class="aspect-square w-full object-cover">@endforeach</div>@endif
                    </article>
                @endforeach
            </div>
        </section>
        <aside class="h-fit border border-line bg-white p-5"><p class="text-[10px] font-semibold tracking-widest text-ink-400 uppercase">Langkah selanjutnya</p>
            @if ($appointment->status === 'pending')<p class="mt-3 text-sm leading-6 text-ink-600">Permintaan diterima dan menunggu konfirmasi tim. Jangan menyerahkan sepatu sebelum jadwal dikonfirmasi.</p>@elseif ($appointment->status === 'confirmed')<p class="mt-3 text-sm leading-6 text-ink-600">Jadwal dikonfirmasi. Silakan ikuti instruksi penyerahan yang tertera.</p>@elseif ($appointment->status === 'rejected')<p class="mt-3 text-sm leading-6 text-ink-600">Jadwal ini belum dapat diterima. Hubungi Calseus Lab untuk alternatif waktu.</p>@else<p class="mt-3 text-sm leading-6 text-ink-600">Booking dibatalkan.</p>@endif
            @if (in_array($appointment->status, ['pending', 'confirmed']) && ! $appointment->order_id)<form method="POST" action="{{ route('portal.bookings.cancel', $appointment) }}" class="mt-5" onsubmit="return confirm('Batalkan permintaan booking ini?')">@csrf<button class="text-xs font-semibold text-danger-700 underline underline-offset-4">Batalkan booking</button></form>@endif
            @if ($appointment->order)<a href="{{ route('portal.orders.show', $appointment->order) }}" class="btn-secondary mt-5">Lihat pesanan {{ $appointment->order->order_number }}</a>@endif
        </aside>
    </div>
@endsection

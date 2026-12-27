@extends('layouts.portal')
@section('title', 'Sepatu '.$shoe->shoe_type)
@section('content')
    <a href="{{ route('portal.shoes.index') }}" class="text-xs font-semibold text-olive-800">← Koleksi sepatu</a>
    <div class="mt-5 flex flex-wrap items-start justify-between gap-4">
        <div><p class="eyebrow">Riwayat sepatu</p><h1 class="mt-1 font-display text-3xl">{{ $shoe->brand ?: 'Sepatu' }} · {{ $shoe->shoe_type }}</h1><p class="mt-2 text-xs text-ink-500">{{ collect([$shoe->material, $shoe->color, $shoe->size ? 'Ukuran '.$shoe->size : null])->filter()->implode(' · ') }}</p></div>
        @if ($shoe->passport)<span class="badge-{{ $shoe->passport->qc_tone }}">{{ $shoe->passport->qc_label }}</span>@endif
    </div>
    <div class="mt-6 grid gap-8 lg:grid-cols-[1fr_19rem]">
        <div>
            <section class="border-y border-line py-4">
                <h2 class="font-display text-xl">Ringkasan</h2>
                <dl class="mt-3 grid gap-x-6 text-xs sm:grid-cols-2">
                    <div class="flex justify-between gap-3 border-b border-line py-2"><dt class="text-ink-500">Pesanan</dt><dd class="font-semibold">{{ $shoe->order->order_number }}</dd></div>
                    <div class="flex justify-between gap-3 border-b border-line py-2"><dt class="text-ink-500">Status pesanan</dt><dd>{{ $shoe->order->status_label }}</dd></div>
                    <div class="flex justify-between gap-3 border-b border-line py-2"><dt class="text-ink-500">Masuk</dt><dd>{{ $shoe->created_at->translatedFormat('j F Y') }}</dd></div>
                    <div class="flex justify-between gap-3 border-b border-line py-2"><dt class="text-ink-500">Care Passport</dt><dd>{{ $shoe->passport?->passport_number ?: 'Belum tersedia' }}</dd></div>
                </dl>
            </section>
            @if ($shoe->inspection)
                <section class="mt-7 border-b border-line pb-5">
                    <h2 class="font-display text-xl">Pemeriksaan awal</h2>
                    <p class="mt-2 text-xs text-ink-500">{{ $shoe->inspection->inspected_at?->translatedFormat('j F Y') }} · Kondisi {{ strtolower($shoe->inspection->condition_grade_label) }}</p>
                    @if ($shoe->inspection->damage_description || $shoe->inspection->recommendation_notes)
                        <p class="mt-3 max-w-3xl whitespace-pre-line text-sm leading-6 text-ink-600">{{ $shoe->inspection->recommendation_notes ?: $shoe->inspection->damage_description }}</p>
                    @endif
                </section>
            @endif
            <section class="mt-7">
                <h2 class="font-display text-xl">Riwayat layanan</h2>
                <div class="mt-3 divide-y divide-line border-y border-line">
                    @forelse ($shoe->orderServices as $service)
                        <article class="py-4">
                            <div class="flex flex-wrap justify-between gap-2"><h3 class="text-sm font-semibold">{{ $service->service_name }}</h3><span class="text-xs text-ink-500">{{ $service->status_label }}</span></div>
                            <p class="mt-1 text-xs text-ink-500">{{ rupiah($service->price) }}@if ($service->approval_batch) · Ronde {{ $service->approval_batch }}@endif @if ($service->is_additional) · Layanan tambahan @endif</p>
                            @if ($service->recommendation_reason)<p class="mt-2 text-xs leading-5 text-ink-600">{{ $service->recommendation_reason }}</p>@endif
                            @if ($service->treatmentRecord?->isCompleted())
                                <div class="mt-3 border-l-2 border-olive-700 pl-3 text-xs leading-5 text-ink-600">
                                    <p class="font-semibold">Hasil pengerjaan · {{ $service->treatmentRecord->finished_at?->translatedFormat('j F Y') }}@if ($service->treatmentRecord->operator) · {{ $service->treatmentRecord->operator->name }}@endif</p>
                                    @if ($service->treatmentRecord->notes)<p class="mt-1 whitespace-pre-line">{{ $service->treatmentRecord->notes }}</p>@endif
                                </div>
                            @endif
                        </article>
                    @empty
                        <p class="py-4 text-sm text-ink-500">Belum ada layanan yang disetujui untuk sepatu ini.</p>
                    @endforelse
                </div>
            </section>
            @if ($shoe->passport && $shoe->passport->photos->isNotEmpty())
                <section class="mt-7">
                    <h2 class="font-display text-xl">Dokumentasi Care Passport</h2>
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($shoe->passport->photos as $photo)
                            <figure><img src="{{ route('portal.photos.file', $photo) }}" alt="{{ $photo->type_label }}" class="aspect-[4/3] w-full bg-canvas object-cover"><figcaption class="mt-1 text-[10px] text-ink-500">{{ $photo->type_label }}</figcaption></figure>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
        <aside class="h-fit border border-line bg-white p-5">
            <h2 class="font-display text-xl">Tindakan</h2>
            <div class="mt-4 space-y-2">
                <a href="{{ route('portal.orders.show', $shoe->order) }}" class="btn-secondary w-full">Lihat pesanan</a>
                @if ($shoe->passport)
                    <a href="{{ route('portal.passports.show', $shoe->passport) }}" class="btn-primary w-full">Buka Care Report</a>
                    <a href="{{ route('portal.passports.pdf', $shoe->passport) }}" class="btn-ghost w-full text-center">Unduh PDF</a>
                @endif
            </div>
            @if ($shoe->passport?->aftercare_instructions)
                <div class="mt-5 border-t border-line pt-4"><p class="text-xs font-semibold">Panduan aftercare</p><p class="mt-2 whitespace-pre-line text-xs leading-5 text-ink-600">{{ $shoe->passport->aftercare_instructions }}</p></div>
            @endif
        </aside>
    </div>
@endsection

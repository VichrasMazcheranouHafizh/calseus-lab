@extends('layouts.portal')
@section('title', 'Care Passport '.$passport->passport_number)
@section('content')
    <a href="{{ route('portal.orders.show', $order) }}" class="text-xs font-semibold text-olive-800">← Kembali ke pesanan {{ $order->order_number }}</a>
    <div class="mt-4 flex flex-wrap items-start justify-between gap-4"><div><p class="eyebrow">Dokumentasi perawatan</p><h1 class="mt-1 font-display text-3xl">{{ $passport->passport_number }}</h1><p class="mt-2 text-sm text-ink-500">{{ $order->order_number }}</p></div><span class="badge-{{ $passport->qc_tone }}">{{ $passport->qc_label }}</span></div>
    <section class="mt-6 border-y border-line py-5">
        <p class="eyebrow">Identitas sepatu</p><h2 class="mt-1 font-display text-2xl">{{ $passport->shoe->brand ?: 'Sepatu' }} · {{ $passport->shoe->shoe_type }}</h2>
        <p class="mt-1 text-xs text-ink-500">{{ collect([$passport->shoe->material, $passport->shoe->color, $passport->shoe->size ? 'Ukuran '.$passport->shoe->size : null])->filter()->implode(' · ') }}</p>
        <p class="mt-2 text-xs text-ink-500">Pelanggan {{ $order->customer->name }} · Pesanan {{ $order->order_number }}</p>
    </section>
    @if ($passport->shoe->inspection)
        @php($inspection = $passport->shoe->inspection)
        <section class="mt-6"><p class="eyebrow">Pemeriksaan awal</p><h2 class="mt-1 font-display text-2xl">Kondisi sebelum perawatan</h2>
            <dl class="mt-4 grid gap-x-6 sm:grid-cols-2">
                @foreach (['upper_condition' => 'Upper', 'midsole_condition' => 'Midsole', 'outsole_condition' => 'Outsole', 'stitching_condition' => 'Jahitan', 'glue_condition' => 'Lem', 'other_damage_condition' => 'Kerusakan lain'] as $key => $label)
                    <div class="flex justify-between gap-3 border-t border-line py-2 text-xs"><dt class="text-ink-500">{{ $label }}</dt><dd class="font-semibold">{{ $inspection->{$key} ? ucfirst(str_replace('_', ' ', $inspection->{$key})) : 'Belum diperiksa' }}</dd></div>
                @endforeach
            </dl>
            @if ($inspection->damage_description || $inspection->recommendation_notes)<p class="mt-3 max-w-3xl whitespace-pre-line text-sm leading-6 text-ink-600">{{ $inspection->recommendation_notes ?: $inspection->damage_description }}</p>@endif
        </section>
    @endif
    <section class="mt-8">
        <p class="eyebrow">Dokumentasi</p><h2 class="mt-1 font-display text-2xl">Before &amp; after</h2>
        <div class="mt-4 grid gap-5 md:grid-cols-2">
            @foreach (['before' => 'Sebelum', 'after' => 'Sesudah'] as $type => $label)
                <div><h3 class="border-b border-line pb-2 text-xs font-semibold">{{ $label }}</h3>
                    @forelse ($passport->photos->where('type', $type) as $photo)
                        <figure class="mt-3"><img src="{{ route('portal.photos.file', $photo) }}" alt="{{ $photo->caption ?: $photo->type_label }}" class="max-h-[30rem] w-full bg-canvas object-contain"><figcaption class="mt-2 text-xs text-ink-500">{{ $photo->created_at->translatedFormat('j F Y') }}@if ($photo->caption) — {{ $photo->caption }}@endif</figcaption></figure>
                    @empty
                        <p class="mt-3 text-xs text-ink-400">Dokumentasi {{ strtolower($label) }} belum tersedia.</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    </section>
    <section class="mt-8 border-t border-line pt-5"><p class="eyebrow">Treatment summary</p><h2 class="mt-1 font-display text-2xl">Pekerjaan yang tercatat</h2>
        <div class="mt-4 divide-y divide-line">
            @forelse ($passport->shoe->orderServices->whereIn('status', ['approved', 'in_progress', 'completed']) as $service)
                <article class="py-3"><div class="flex flex-wrap justify-between gap-2"><h3 class="text-sm font-semibold">{{ $service->service_name }}</h3><span class="text-xs text-ink-500">{{ $service->status_label }}</span></div>
                    @if ($service->treatmentRecord?->isCompleted())
                        <p class="mt-1 text-xs text-ink-500">{{ $service->treatmentRecord->finished_at?->translatedFormat('j F Y') }}@if ($service->treatmentRecord->duration_seconds) · {{ floor($service->treatmentRecord->duration_seconds / 3600) }} jam tercatat @endif</p>
                        @if ($service->treatmentRecord->notes)<p class="mt-2 whitespace-pre-line text-sm leading-6 text-ink-600">{{ $service->treatmentRecord->notes }}</p>@endif
                    @endif
                </article>
            @empty
                <p class="py-3 text-sm text-ink-500">Treatment belum dicatat.</p>
            @endforelse
        </div>
    </section>
    @if ($passport->qualityChecks->isNotEmpty())
        @php($qc = $passport->qualityChecks->first())
        <section class="mt-8 border-t border-line pt-5"><p class="eyebrow">Final inspection</p><h2 class="mt-1 font-display text-2xl">{{ $qc->passed ? 'Quality check lulus' : 'Quality check perlu tindak lanjut' }}</h2>
            <dl class="mt-4 grid gap-x-6 sm:grid-cols-2">@foreach (\App\Models\QualityCheck::CHECK_FIELDS as $field => $label)<div class="flex justify-between gap-3 border-t border-line py-2 text-xs"><dt class="text-ink-500">{{ $label }}</dt><dd class="font-semibold">{{ $qc->{$field} ? 'Sesuai' : 'Perlu tindak lanjut' }}</dd></div>@endforeach</dl>
            @if ($qc->notes)<p class="mt-3 whitespace-pre-line text-sm leading-6 text-ink-600">{{ $qc->notes }}</p>@endif
        </section>
    @endif
    @if ($passport->after_notes || $passport->aftercare_instructions)
        <section class="card mt-5 grid gap-5 p-5 sm:grid-cols-2"><div><h2 class="card-title">Catatan hasil</h2><p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink-600">{{ $passport->after_notes ?: 'Belum ada catatan.' }}</p></div><div><h2 class="card-title">Panduan aftercare</h2><p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink-600">{{ $passport->aftercare_instructions ?: 'Belum ada panduan.' }}</p></div></section>
    @endif
    <div class="mt-6"><a href="{{ route('portal.passports.pdf', $passport) }}" class="btn-secondary">Unduh Care Report PDF</a></div>
@endsection

@extends('layouts.print')

@section('title', 'Care Passport ' . $passport->passport_number)

@section('back', route('passports.show', $passport))
@section('back_label', 'Kembali ke Care Passport')

@section('toolbar_actions')
    <a href="{{ route('passports.pdf', $passport) }}" class="btn-secondary btn-sm">
        <x-icon name="download" class="h-3.5 w-3.5" />Unduh PDF
    </a>
@endsection

@php
    $customer = $order->customer;
    $shoe = $passport->shoe;
    $inspection = $shoe->inspection;
    $beforePhotos = $passport->photos->where('type', \App\Models\PassportPhoto::TYPE_BEFORE)->values();
    $afterPhotos = $passport->photos->where('type', \App\Models\PassportPhoto::TYPE_AFTER)->values();
    $services = $shoe->orderServices;
    $included = $services->whereIn('status', \App\Models\OrderService::INCLUDED_STATUSES)->values();
    $latestCheck = $passport->qualityChecks->first();
@endphp

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-6 border-b-2 border-ink-900 pb-5">
        <div>
            <p class="font-display text-4xl leading-none text-ink-950">{{ setting('store_name', 'Calseus Lab') }}</p>
            <p class="mt-1.5 text-[10px] font-semibold tracking-[0.2em] text-ink-500 uppercase">Care Passport · Riwayat Perawatan Sepatu</p>
            <p class="mt-2 max-w-xs text-[11px] leading-relaxed text-ink-500">Dokumen ini merangkum kondisi awal, layanan yang disetujui, pengerjaan, dan hasil akhir perawatan sepatu Anda.</p>
        </div>
        <div class="text-right">
            <p class="text-[10px] font-semibold tracking-[0.2em] text-ink-400 uppercase">Nomor Passport</p>
            <p class="mt-1 font-mono text-lg font-bold text-ink-950">{{ $passport->passport_number }}</p>
            <p class="mt-1 text-[11px] text-ink-500">Pesanan <span class="font-mono font-semibold text-ink-800">{{ $order->order_number }}</span></p>
            <p class="text-[11px] text-ink-500">Diterbitkan {{ format_date($passport->created_at) }}</p>
        </div>
    </div>

    <div class="mt-5 grid gap-4 rounded-xl border border-line bg-canvas/60 p-4 text-xs sm:grid-cols-3">
        <div>
            <p class="text-[9px] font-semibold tracking-[0.16em] text-ink-400 uppercase">Pelanggan</p>
            <p class="mt-1 font-semibold text-ink-950">{{ $customer?->name ?? 'Pelanggan' }}</p>
            <p class="mt-0.5 text-[11px] text-ink-500">{{ $customer?->customer_code }}@if ($customer?->whatsapp) · {{ $customer->whatsapp }}@endif</p>
        </div>
        <div>
            <p class="text-[9px] font-semibold tracking-[0.16em] text-ink-400 uppercase">Sepatu</p>
            <p class="mt-1 font-semibold text-ink-950">{{ $shoe->label() }}</p>
            <p class="mt-0.5 text-[11px] text-ink-500">{{ $shoe->identityLine() ?: 'Identitas detail tidak diisi' }}</p>
        </div>
        <div>
            <p class="text-[9px] font-semibold tracking-[0.16em] text-ink-400 uppercase">Status</p>
            <p class="mt-1 font-semibold text-ink-950">{{ $order->status_label }}</p>
            <p class="mt-0.5 text-[11px] text-ink-500">QC: {{ $passport->qc_label }} · {{ $passport->final_checked_at ? 'Diperiksa akhir ' . format_date($passport->final_checked_at) : 'Belum diperiksa akhir' }}</p>
        </div>
    </div>

    {{-- Inspeksi --}}
    <div class="mt-6">
        <h2 class="font-display text-2xl leading-tight text-ink-950">1. Hasil Inspeksi Awal</h2>
        @if (! $inspection)
            <p class="mt-2 text-xs text-ink-500">Belum ada data inspeksi.</p>
        @else
            <div class="mt-3 grid grid-cols-2 gap-x-6 gap-y-1.5 text-[11px] sm:grid-cols-3">
                @foreach (\App\Models\Inspection::CONDITION_FIELDS as $field => $label)
                    <div class="flex justify-between gap-2 border-b border-line py-1">
                        <span class="text-ink-500">{{ $label }}</span>
                        <span class="font-semibold text-ink-900">{{ \App\Models\Inspection::GRADES[$inspection->{$field}] ?? '-' }}</span>
                    </div>
                @endforeach
            </div>
            <p class="mt-2 text-[11px] text-ink-500">
                Kondisi keseluruhan: <span class="font-semibold text-ink-900">{{ $inspection->condition_grade_label }}</span>.
                Diinspeksi oleh {{ $inspection->inspector?->name ?? '—' }} pada {{ format_datetime($inspection->inspected_at) }}.
            </p>
            @if ($inspection->damage_description)
                <div class="mt-3">
                    <p class="text-[9px] font-semibold tracking-[0.16em] text-ink-400 uppercase">Temuan kerusakan</p>
                    <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-ink-700">{{ $inspection->damage_description }}</p>
                </div>
            @endif
            @if ($inspection->recommendation_notes)
                <div class="mt-2">
                    <p class="text-[9px] font-semibold tracking-[0.16em] text-ink-400 uppercase">Catatan rekomendasi</p>
                    <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-ink-700">{{ $inspection->recommendation_notes }}</p>
                </div>
            @endif
        @endif
    </div>

    {{-- Foto before --}}
    <div class="mt-6">
        <h2 class="font-display text-2xl leading-tight text-ink-950">2. Dokumentasi Foto Before</h2>
        @if ($beforePhotos->isEmpty())
            <p class="mt-2 text-xs text-ink-500">Tidak ada foto before.</p>
        @else
            <div class="mt-3 grid grid-cols-3 gap-2.5">
                @foreach ($beforePhotos as $photo)
                    @php $uri = $photoService->photoUri($photo); @endphp
                    @if ($uri)
                        <figure class="overflow-hidden rounded-lg border border-line">
                            <img src="{{ $uri }}" alt="Foto before {{ $loop->iteration }}" class="h-32 w-full object-cover">
                            <figcaption class="px-2 py-1 text-[9px] text-ink-400">Before {{ $loop->iteration }} · {{ format_date($photo->created_at) }}</figcaption>
                        </figure>
                    @endif
                @endforeach
            </div>
        @endif
    </div>

    {{-- Layanan & pengerjaan --}}
    <div class="mt-6">
        <h2 class="font-display text-2xl leading-tight text-ink-950">3. Layanan & Pengerjaan</h2>
        <div class="mt-3 overflow-hidden rounded-xl border border-line">
            <table class="w-full border-collapse text-left text-[11px]">
                <thead>
                    <tr class="bg-canvas text-[9px] tracking-wide text-ink-500 uppercase">
                        <th class="px-2.5 py-2 font-semibold">Layanan</th>
                        <th class="px-2.5 py-2 text-center font-semibold">Keputusan</th>
                        <th class="px-2.5 py-2 font-semibold">Pengerjaan</th>
                        <th class="px-2.5 py-2 text-right font-semibold">Harga</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($services as $orderService)
                        @php $tr = $orderService->treatmentRecord; @endphp
                        <tr class="border-t border-line align-top">
                            <td class="px-2.5 py-2">
                                <p class="font-semibold text-ink-900">{{ $orderService->service_name }}@if ($orderService->is_additional) <span class="font-normal text-ink-400">(tambahan)</span>@endif</p>
                                @if ($orderService->recommendation_reason)<p class="mt-0.5 text-[10px] text-ink-500">{{ $orderService->recommendation_reason }}</p>@endif
                            </td>
                            <td class="px-2.5 py-2 text-center">{{ $orderService->status_label }}</td>
                            <td class="px-2.5 py-2">
                                @if ($orderService->status === \App\Models\OrderService::STATUS_COMPLETED && $tr)
                                    Selesai {{ format_datetime($tr->finished_at) }} · {{ $tr->operator?->name ?? '—' }} · {{ format_duration($tr->duration_seconds) }}
                                @elseif ($tr && ! $tr->isCompleted())
                                    Sedang/siap dikerjakan · {{ $tr->operator?->name ?? 'Belum ada operator' }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-2.5 py-2 text-right font-semibold whitespace-nowrap text-ink-900 tabular-nums">{{ rupiah($orderService->price) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                @if ($included->isNotEmpty())
                    <tfoot>
                        <tr class="border-t border-ink-900 bg-canvas/60">
                            <td colspan="3" class="px-2.5 py-2 text-right font-semibold text-ink-700">Total layanan disetujui</td>
                            <td class="px-2.5 py-2 text-right font-bold whitespace-nowrap text-ink-950 tabular-nums">{{ rupiah($included->sum('price')) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        <p class="mt-1.5 text-[10px] text-ink-400">Estimasi layanan dari {{ $included->count() }} layanan yang disetujui pelanggan. Pengerjaan aktual dicatat operator melalui timer kerja.</p>
    </div>

    {{-- Hasil akhir --}}
    <div class="mt-6">
        <h2 class="font-display text-2xl leading-tight text-ink-950">4. Hasil Akhir & Perawatan</h2>
        @if ($afterPhotos->isNotEmpty())
            <div class="mt-3 grid grid-cols-3 gap-2.5">
                @foreach ($afterPhotos as $photo)
                    @php $uri = $photoService->photoUri($photo); @endphp
                    @if ($uri)
                        <figure class="overflow-hidden rounded-lg border border-line">
                            <img src="{{ $uri }}" alt="Foto after {{ $loop->iteration }}" class="h-32 w-full object-cover">
                            <figcaption class="px-2 py-1 text-[9px] text-ink-400">After {{ $loop->iteration }} · {{ format_date($photo->created_at) }}</figcaption>
                        </figure>
                    @endif
                @endforeach
            </div>
        @else
            <p class="mt-2 text-xs text-ink-500">Belum ada foto after.</p>
        @endif

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl border border-line p-3.5">
                <p class="text-[9px] font-semibold tracking-[0.16em] text-ink-400 uppercase">Catatan hasil setelah pengerjaan</p>
                <p class="mt-1.5 whitespace-pre-line text-xs leading-relaxed text-ink-800">{{ $passport->after_notes ?: 'Belum diisi.' }}</p>
            </div>
            <div class="rounded-xl border border-line p-3.5">
                <p class="text-[9px] font-semibold tracking-[0.16em] text-ink-400 uppercase">Instruksi perawatan</p>
                <p class="mt-1.5 whitespace-pre-line text-xs leading-relaxed text-ink-800">{{ $passport->aftercare_instructions ?: 'Belum diisi.' }}</p>
            </div>
        </div>
        @if ($passport->final_checked_at || $passport->finalOperator)
            <p class="mt-2 text-[11px] text-ink-500">Pemeriksaan akhir oleh <span class="font-semibold text-ink-800">{{ $passport->finalOperator?->name ?? '—' }}</span> pada {{ format_datetime($passport->final_checked_at) }}.</p>
        @endif
    </div>

    {{-- QC --}}
    <div class="mt-6">
        <h2 class="font-display text-2xl leading-tight text-ink-950">5. Quality Control</h2>
        @if (! $latestCheck)
            <p class="mt-2 text-xs text-ink-500">Belum ada pemeriksaan QC. Hasil QC dicatat setelah pengerjaan selesai.</p>
        @else
            <p class="mt-2 text-xs text-ink-600">Pemeriksaan terakhir {{ format_datetime($latestCheck->checked_at) }} oleh {{ $latestCheck->checker?->name ?? '—' }}: <span class="font-semibold {{ $latestCheck->passed ? 'text-olive-700' : 'text-danger-700' }}">{{ $latestCheck->passed ? 'Lulus QC' : 'Belum lulus QC' }}</span>.</p>
            <div class="mt-2 grid grid-cols-2 gap-x-6 gap-y-1 text-[11px] sm:grid-cols-3">
                @foreach (\App\Models\QualityCheck::CHECK_FIELDS as $field => $label)
                    <div class="flex items-center justify-between gap-2 border-b border-line py-1">
                        <span class="text-ink-500">{{ $label }}</span>
                        <span class="font-semibold {{ $latestCheck->{$field} ? 'text-olive-700' : 'text-danger-700' }}">{{ $latestCheck->{$field} ? 'OK' : 'Belum OK' }}</span>
                    </div>
                @endforeach
            </div>
            @if ($latestCheck->notes)
                <p class="mt-2 rounded-lg bg-canvas px-3 py-2 text-xs leading-relaxed text-ink-600">{{ $latestCheck->notes }}</p>
            @endif
            <p class="mt-1.5 text-[10px] text-ink-400">Total {{ $passport->qualityChecks->count() }} pemeriksaan tercatat pada passport ini.</p>
        @endif
    </div>

    <div class="mt-8 flex flex-wrap items-end justify-between gap-4 border-t border-line pt-4 text-[10px] leading-relaxed text-ink-500">
        <p class="max-w-md">Care Passport ini dibuat secara elektronik oleh {{ setting('store_name', 'Calseus Lab') }}. Foto dan catatan bersifat rahasia milik pelanggan.</p>
        <p class="text-right">Dicetak {{ format_datetime(now()) }}</p>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Care Passport ' . $passport->passport_number)

@section('content')
    @php
        $user = auth()->user();
        $canOperate = $user->hasAnyRole(['owner', 'operator']);
        $status = $order->status;
        $isInitial = in_array($status, [\App\Models\Order::STATUS_NEW, \App\Models\Order::STATUS_INSPECTION], true);
        $isInProgress = $status === \App\Models\Order::STATUS_IN_PROGRESS;
        $shoe = $passport->shoe;
        $inspection = $shoe->inspection;
        $beforePhotos = $passport->photos->where('type', \App\Models\PassportPhoto::TYPE_BEFORE)->values();
        $afterPhotos = $passport->photos->where('type', \App\Models\PassportPhoto::TYPE_AFTER)->values();
        $maxPhotos = \App\Services\PassportService::MAX_PHOTOS_PER_TYPE;
        $services = $shoe->orderServices;
        $latestCheck = $passport->qualityChecks->first();
        $documented = $passport->isAfterDocumented();
    @endphp

    <x-page-header
        eyebrow="Care Passport · {{ $passport->passport_number }}"
        :title="$shoe->label()"
        :subtitle="($order->customer?->name ?? 'Pelanggan') . ' · Pesanan ' . $order->order_number . ' · ' . ($shoe->identityLine() ?: 'Identitas sepatu belum diisi')"
        :back="route('orders.show', $order)"
        backLabel="Kembali ke pesanan"
    >
        <x-slot:actions>
            @if ($isInitial)
                <span class="text-xs text-ink-500">Passport dapat dicetak setelah inspeksi dimulai.</span>
            @else
                <a href="{{ route('passports.print', $passport) }}" target="_blank" rel="noopener" class="btn-secondary btn-sm h-[34px]">
                    <x-icon name="printer" class="h-3.5 w-3.5" />Cetak
                </a>
                <a href="{{ route('passports.pdf', $passport) }}" class="btn-primary btn-sm h-[34px]">
                    <x-icon name="download" class="h-3.5 w-3.5" />Unduh PDF
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 flex flex-wrap items-center gap-2">
        <x-badge :tone="$order->status_tone" class="!px-3 !py-1 !text-xs">Pesanan: {{ $order->status_label }}</x-badge>
        <x-badge :tone="$passport->qc_tone" class="!px-3 !py-1 !text-xs">QC: {{ $passport->qc_label }}</x-badge>
        <x-badge :tone="$documented ? 'olive' : 'neutral'" class="!px-3 !py-1 !text-xs">Dokumentasi after: {{ $documented ? 'Lengkap' : 'Belum lengkap' }}</x-badge>
        <span class="text-xs text-ink-500">{{ $services->whereIn('status', \App\Models\OrderService::INCLUDED_STATUSES)->count() }} layanan disetujui · {{ $beforePhotos->count() }} foto before · {{ $afterPhotos->count() }} foto after</span>
    </div>

    <div class="grid gap-5 xl:grid-cols-[1.55fr_1fr]">
        <div class="space-y-5">
            {{-- Foto before --}}
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Dokumentasi before</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Foto kondisi awal sepatu sebelum pengerjaan. Maksimal {{ $maxPhotos }} foto. Dapat diubah selama tahap inspeksi.</p>
                    </div>
                    <x-badge tone="beige">{{ $beforePhotos->count() }} / {{ $maxPhotos }}</x-badge>
                </div>
                <div class="card-body space-y-4">
                    @if ($beforePhotos->isEmpty())
                        <div class="rounded-xl border border-dashed border-line-strong px-4 py-6 text-center text-sm text-ink-500">
                            Belum ada foto before. Minimal satu foto before diperlukan sebelum pesanan dapat diajukan untuk persetujuan.
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($beforePhotos as $photo)
                                <figure class="group overflow-hidden rounded-xl border border-line bg-canvas">
                                    <a href="{{ route('passports.photos.file', $photo) }}" target="_blank" rel="noopener" class="block aspect-[4/3] overflow-hidden">
                                        <img src="{{ route('passports.photos.file', $photo) }}" alt="Foto before {{ $loop->iteration }} - {{ $shoe->label() }}" loading="lazy" class="h-full w-full object-cover transition group-hover:scale-[1.02]">
                                    </a>
                                    <figcaption class="flex items-center justify-between gap-2 px-2.5 py-2 text-[11px] text-ink-500">
                                        <span class="truncate" title="{{ $photo->original_name }}">{{ $photo->uploader?->name ?? 'Sistem' }} · {{ format_date($photo->created_at) }}</span>
                                        @if ($canOperate && $isInitial)
                                            <form method="POST" action="{{ route('passports.photos.destroy', $photo) }}" x-confirm="'Hapus foto before ini? Berkas akan dihapus permanen.'">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-icon-danger h-6 w-6" title="Hapus foto" aria-label="Hapus foto before {{ $loop->iteration }}"><x-icon name="trash-2" class="h-3 w-3" /></button>
                                            </form>
                                        @endif
                                    </figcaption>
                                </figure>
                            @endforeach
                        </div>
                    @endif

                    @if ($canOperate && $isInitial && $beforePhotos->count() < $maxPhotos)
                        <form method="POST" action="{{ route('passports.photos.store', $passport) }}" enctype="multipart/form-data" class="rounded-xl border border-line bg-canvas/60 p-4">
                            @csrf
                            <input type="hidden" name="type" value="before">
                            <label for="before_photos" class="label">Unggah foto before (sisa kuota {{ $maxPhotos - $beforePhotos->count() }} foto)</label>
                            <input id="before_photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required class="block w-full text-xs text-ink-600 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-paper">
                            <p class="help-text">JPG/PNG/WEBP, maks. 5 MB per foto, maksimal {{ $maxPhotos - $beforePhotos->count() }} berkas. Tersimpan privat dan hanya dapat diakses melalui aplikasi.</p>
                            @if ($errors->has('photos') || $errors->has('photos.*'))
                                <p class="error-text">{{ $errors->first('photos') ?: $errors->first('photos.*') }}</p>
                            @endif
                            <div class="mt-3">
                                <button type="submit" class="btn-secondary btn-sm"><x-icon name="upload" class="h-3.5 w-3.5" />Unggah foto before</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Foto after --}}
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Dokumentasi after</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Foto hasil akhir setelah pengerjaan. Hanya dapat diubah saat pesanan sedang dikerjakan. Maksimal {{ $maxPhotos }} foto.</p>
                    </div>
                    <x-badge tone="beige">{{ $afterPhotos->count() }} / {{ $maxPhotos }}</x-badge>
                </div>
                <div class="card-body space-y-4">
                    @if ($afterPhotos->isEmpty())
                        <div class="rounded-xl border border-dashed border-line-strong px-4 py-6 text-center text-sm text-ink-500">
                            Belum ada foto after. Minimal satu foto after diperlukan untuk melengkapi dokumentasi setelah pengerjaan.
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($afterPhotos as $photo)
                                <figure class="group overflow-hidden rounded-xl border border-line bg-canvas">
                                    <a href="{{ route('passports.photos.file', $photo) }}" target="_blank" rel="noopener" class="block aspect-[4/3] overflow-hidden">
                                        <img src="{{ route('passports.photos.file', $photo) }}" alt="Foto after {{ $loop->iteration }} - {{ $shoe->label() }}" loading="lazy" class="h-full w-full object-cover transition group-hover:scale-[1.02]">
                                    </a>
                                    <figcaption class="flex items-center justify-between gap-2 px-2.5 py-2 text-[11px] text-ink-500">
                                        <span class="truncate" title="{{ $photo->original_name }}">{{ $photo->uploader?->name ?? 'Sistem' }} · {{ format_date($photo->created_at) }}</span>
                                        @if ($canOperate && $isInProgress)
                                            <form method="POST" action="{{ route('passports.photos.destroy', $photo) }}" x-confirm="'Hapus foto after ini? Berkas akan dihapus permanen.'">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-icon-danger h-6 w-6" title="Hapus foto" aria-label="Hapus foto after {{ $loop->iteration }}"><x-icon name="trash-2" class="h-3 w-3" /></button>
                                            </form>
                                        @endif
                                    </figcaption>
                                </figure>
                            @endforeach
                        </div>
                    @endif

                    @if ($canOperate && $isInProgress && $afterPhotos->count() < $maxPhotos)
                        <form method="POST" action="{{ route('passports.photos.store', $passport) }}" enctype="multipart/form-data" class="rounded-xl border border-line bg-canvas/60 p-4">
                            @csrf
                            <input type="hidden" name="type" value="after">
                            <label for="after_photos" class="label">Unggah foto after (sisa kuota {{ $maxPhotos - $afterPhotos->count() }} foto)</label>
                            <input id="after_photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required class="block w-full text-xs text-ink-600 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-paper">
                            <p class="help-text">JPG/PNG/WEBP, maks. 5 MB per foto. Foto after menjadi bukti hasil pekerjaan pada Care Passport.</p>
                            @if ($errors->has('photos') || $errors->has('photos.*'))
                                <p class="error-text">{{ $errors->first('photos') ?: $errors->first('photos.*') }}</p>
                            @endif
                            <div class="mt-3">
                                <button type="submit" class="btn-secondary btn-sm"><x-icon name="upload" class="h-3.5 w-3.5" />Unggah foto after</button>
                            </div>
                        </form>
                    @elseif ($canOperate && ! $isInProgress && ! $isInitial && $afterPhotos->count() === 0)
                        <p class="text-xs leading-relaxed text-ink-500">Foto after hanya dapat ditambahkan saat pesanan berstatus Dikerjakan.</p>
                    @endif
                </div>
            </div>

            {{-- Dokumentasi after --}}
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Dokumentasi setelah pengerjaan</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Catatan hasil akhir dan instruksi perawatan untuk pelanggan. Wajib lengkap sebelum pesanan dapat diajukan ke Quality Control.</p>
                    </div>
                    <x-badge :tone="$documented ? 'olive' : 'neutral'">{{ $documented ? 'Lengkap' : 'Belum lengkap' }}</x-badge>
                </div>
                <div class="card-body space-y-4">
                    @if ($canOperate && $isInProgress)
                        <div class="rounded-xl border border-line bg-canvas/60 px-3.5 py-2.5 text-xs leading-relaxed {{ $afterPhotos->isEmpty() ? 'text-warn-700' : 'text-ink-500' }}">
                            @if ($afterPhotos->isEmpty())
                                Unggah minimal satu foto after terlebih dahulu. Tombol simpan dokumentasi akan ditolak sistem bila belum ada foto after.
                            @else
                                Menyimpan formulir ini akan memperbarui waktu pemeriksaan akhir dan mencatat Anda sebagai operator pemeriksa akhir.
                            @endif
                        </div>
                        <form method="POST" action="{{ route('passports.after.save', $passport) }}" class="space-y-4">
                            @csrf
                            @method('PUT')
                            <div>
                                <label for="after_notes" class="label">Catatan hasil setelah pengerjaan <span class="text-danger-600">*</span></label>
                                <textarea id="after_notes" name="after_notes" rows="3" required maxlength="3000" class="textarea @error('after_notes') input-invalid @enderror" placeholder="Mis. noda kuning pada midsole berkurang signifikan, upper bersih, warna kembali merata.">{{ old('after_notes', $passport->after_notes) }}</textarea>
                                @error('after_notes')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="aftercare_instructions" class="label">Instruksi perawatan (aftercare) <span class="text-danger-600">*</span></label>
                                <textarea id="aftercare_instructions" name="aftercare_instructions" rows="3" required maxlength="3000" class="textarea @error('aftercare_instructions') input-invalid @enderror" placeholder="Mis. bersihkan dengan sikat lembut, jangan rendam, keringkan di tempat teduh.">{{ old('aftercare_instructions', $passport->aftercare_instructions) }}</textarea>
                                @error('aftercare_instructions')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="btn-primary"><x-icon name="save" class="h-4 w-4" />Simpan dokumentasi after</button>
                            </div>
                        </form>
                    @elseif ($passport->after_notes || $passport->aftercare_instructions)
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <p class="label">Catatan hasil</p>
                                <p class="whitespace-pre-line text-sm leading-relaxed text-ink-800">{{ $passport->after_notes ?: '—' }}</p>
                            </div>
                            <div>
                                <p class="label">Instruksi perawatan</p>
                                <p class="whitespace-pre-line text-sm leading-relaxed text-ink-800">{{ $passport->aftercare_instructions ?: '—' }}</p>
                            </div>
                        </div>
                        <div class="rounded-lg bg-canvas px-3.5 py-2.5 text-xs text-ink-500">
                            Diperiksa akhir oleh <span class="font-semibold text-ink-800">{{ $passport->finalOperator?->name ?? '—' }}</span> pada {{ format_datetime($passport->final_checked_at) }}.
                        </div>
                    @else
                        <p class="text-sm text-ink-500">Dokumentasi setelah pengerjaan belum diisi. Operator mengisi catatan hasil dan instruksi perawatan saat pesanan sedang dikerjakan.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="space-y-5">
            {{-- Inspeksi --}}
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Hasil inspeksi</h2>
                    @if ($inspection)
                        <x-badge :tone="$inspection->condition_grade_tone">{{ $inspection->condition_grade_label }}</x-badge>
                    @endif
                </div>
                <div class="card-body space-y-4">
                    @if (! $inspection)
                        <p class="text-sm text-ink-500">Belum ada inspeksi untuk sepatu ini. Operator mengisi inspeksi dari halaman pesanan.</p>
                    @else
                        <dl class="grid grid-cols-2 gap-x-4 gap-y-2.5 text-xs">
                            @foreach (\App\Models\Inspection::CONDITION_FIELDS as $field => $label)
                                @php $grade = $inspection->{$field}; @endphp
                                <div class="flex items-center justify-between gap-2 border-b border-line pb-2">
                                    <dt class="text-ink-500">{{ $label }}</dt>
                                    <dd><x-badge :tone="\App\Models\Inspection::GRADE_TONES[$grade] ?? 'neutral'">{{ \App\Models\Inspection::GRADES[$grade] ?? '-' }}</x-badge></dd>
                                </div>
                            @endforeach
                        </dl>
                        @if ($inspection->damage_description)
                            <div>
                                <p class="label">Temuan kerusakan</p>
                                <p class="whitespace-pre-line text-sm leading-relaxed text-ink-700">{{ $inspection->damage_description }}</p>
                            </div>
                        @endif
                        @if ($inspection->inspector_notes)
                            <div>
                                <p class="label">Catatan inspektor</p>
                                <p class="whitespace-pre-line text-sm leading-relaxed text-ink-700">{{ $inspection->inspector_notes }}</p>
                            </div>
                        @endif
                        @if ($inspection->recommendation_notes)
                            <div>
                                <p class="label">Catatan rekomendasi</p>
                                <p class="whitespace-pre-line text-sm leading-relaxed text-ink-700">{{ $inspection->recommendation_notes }}</p>
                            </div>
                        @endif
                        <p class="text-[11px] text-ink-400">Diinspeksi oleh {{ $inspection->inspector?->name ?? '—' }} · {{ format_datetime($inspection->inspected_at) }}</p>
                    @endif
                </div>
            </div>

            {{-- Layanan --}}
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Layanan sepatu ini</h2>
                    <span class="text-xs text-ink-500">{{ $services->count() }} baris</span>
                </div>
                <div class="card-body">
                    @if ($services->isEmpty())
                        <p class="text-sm text-ink-500">Belum ada layanan yang direkomendasikan untuk sepatu ini.</p>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($services as $orderService)
                                <li class="flex items-start justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-ink-900">
                                            {{ $orderService->service_name }}
                                            @if ($orderService->is_additional)<span class="ml-1 text-[10px] font-semibold text-warn-700">tambahan</span>@endif
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-ink-500">
                                            {{ $serviceLabels[$orderService->service_category] ?? $orderService->service_category }} · {{ $orderService->service_code }}
                                            @if ($orderService->treatmentRecord?->operator) · {{ $orderService->treatmentRecord->operator->name }}@endif
                                        </p>
                                        @if ($orderService->recommendation_reason)
                                            <p class="mt-0.5 text-[11px] text-ink-400">{{ $orderService->recommendation_reason }}</p>
                                        @endif
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <p class="text-sm font-semibold text-ink-900 tabular-nums">{{ rupiah($orderService->price) }}</p>
                                        <x-badge :tone="$orderService->status_tone" class="mt-1">{{ $orderService->status_label }}</x-badge>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            {{-- QC --}}
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Quality Control</h2>
                    <x-badge :tone="$passport->qc_tone">{{ $passport->qc_label }}</x-badge>
                </div>
                <div class="card-body space-y-3">
                    @if ($passport->qualityChecks->isEmpty())
                        <p class="text-sm leading-relaxed text-ink-500">Belum ada pemeriksaan QC. QC dicatat pada tahap Quality Control oleh owner atau operator.</p>
                    @else
                        @foreach ($passport->qualityChecks as $check)
                            <div class="rounded-xl border border-line bg-canvas/50 p-3.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-ink-900">{{ $check->checked_at ? format_datetime($check->checked_at) : '-' }} · {{ $check->checker?->name ?? '—' }}</span>
                                    <x-badge :tone="$check->passed ? 'olive' : 'danger'">{{ $check->passed ? 'Lulus' : 'Belum lulus' }}</x-badge>
                                </div>
                                <ul class="mt-2.5 grid grid-cols-2 gap-x-3 gap-y-1.5 text-[11px]">
                                    @foreach (\App\Models\QualityCheck::CHECK_FIELDS as $field => $label)
                                        @php $ok = (bool) $check->{$field}; @endphp
                                        <li class="flex items-center gap-1.5 {{ $ok ? 'text-ink-600' : 'text-danger-700' }}">
                                            <x-icon :name="$ok ? 'circle-check' : 'circle-x'" class="h-3.5 w-3.5 shrink-0" />{{ $label }}
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($check->notes)
                                    <p class="mt-2.5 border-t border-line pt-2 text-xs leading-relaxed text-ink-600">{{ $check->notes }}</p>
                                @endif
                            </div>
                        @endforeach
                        @if ($latestCheck)
                            <p class="text-[11px] text-ink-400">Pemeriksaan terakhir {{ format_datetime($latestCheck->checked_at) }} oleh {{ $latestCheck->checker?->name ?? '—' }}.</p>
                        @endif
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Informasi passport</h2></div>
                <div class="card-body">
                    <dl class="space-y-2 text-xs">
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">Nomor passport</dt><dd class="font-mono font-semibold text-ink-900">{{ $passport->passport_number }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">Pesanan</dt><dd><a href="{{ route('orders.show', $order) }}" class="link font-mono">{{ $order->order_number }}</a></dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">Dibuat</dt><dd class="text-ink-800">{{ format_datetime($passport->created_at) }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">Diperiksa akhir</dt><dd class="text-ink-800">{{ $passport->final_checked_at ? format_datetime($passport->final_checked_at) : '-' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">Operator akhir</dt><dd class="text-ink-800">{{ $passport->finalOperator?->name ?? '-' }}</dd></div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection

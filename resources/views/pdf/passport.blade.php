@php
    /** @var \App\Models\CarePassport $passport */
    /** @var \App\Models\Order $order */
    /** @var \App\Services\PdfService $photoService */
    $s = is_array($settings ?? null) ? $settings : [];
    $storeName = $s['store_name'] ?? 'Calseus Lab';
    $customer = $order->customer;
    $shoe = $passport->shoe;
    $inspection = $shoe->inspection;
    $beforePhotos = $passport->photos->where('type', \App\Models\PassportPhoto::TYPE_BEFORE)->values();
    $afterPhotos = $passport->photos->where('type', \App\Models\PassportPhoto::TYPE_AFTER)->values();
    $services = $shoe->orderServices;
    $included = $services->whereIn('status', \App\Models\OrderService::INCLUDED_STATUSES)->values();
    $latestCheck = $passport->qualityChecks->first();
    $fmtDate = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->timezone(config('app.timezone'))->format('d/m/Y') : '-';
    $fmtDateTime = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->timezone(config('app.timezone'))->format('d/m/Y H:i') : '-';
    $money = fn ($n) => 'Rp'.number_format((float) $n, 0, ',', '.');
    $duration = function ($seconds) {
        $seconds = max(0, (int) round($seconds ?? 0));
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        return $h > 0 ? $h.'j '.$m.'m' : ($m > 0 ? $m.'m' : $seconds.'d');
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Care Passport {{ $passport->passport_number }}</title>
    <style>
        @page { margin: 32px 36px 40px 36px; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9.5px; color: #1c1b19; line-height: 1.45; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        .muted { color: #77736c; }
        .small { font-size: 8px; }
        .tiny { font-size: 7px; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .strong { font-weight: bold; }
        .right { text-align: right; }
        .center { text-align: center; }
        .top { border-bottom: 2px solid #1c1b19; padding-bottom: 12px; }
        .top td { vertical-align: top; }
        .store-name { font-size: 25px; font-weight: bold; margin: 0; }
        .doc-sub { font-size: 7px; letter-spacing: 2px; text-transform: uppercase; color: #77736c; margin: 3px 0 0; }
        .doc-label { font-size: 7px; letter-spacing: 2px; text-transform: uppercase; color: #8a857d; text-align: right; margin: 0; }
        .doc-number { font-size: 14px; font-weight: bold; text-align: right; margin: 2px 0 0; }
        .meta { margin-top: 14px; background: #f4f1ea; border: 1px solid #e3ded4; border-radius: 6px; }
        .meta td { padding: 8px 10px; vertical-align: top; width: 33.33%; }
        .label { font-size: 7px; letter-spacing: 1.4px; text-transform: uppercase; color: #8a857d; margin: 0 0 3px; }
        h2 { font-size: 14px; margin: 20px 0 0; padding-bottom: 4px; border-bottom: 1px solid #dcd6cc; }
        .cond td { padding: 4px 6px; border-bottom: 1px solid #ebe6dd; font-size: 8.5px; }
        .cond .k { color: #77736c; }
        .cond .v { text-align: right; font-weight: bold; }
        .photos { margin-top: 8px; }
        .photos td { width: 33.33%; padding: 0 4px 8px 4px; vertical-align: top; }
        .photo-card { border: 1px solid #dcd6cc; border-radius: 5px; padding: 4px; }
        .photo-card img { width: 100%; height: 118px; object-fit: cover; display: block; }
        .photo-cap { font-size: 7px; color: #8a857d; padding-top: 3px; }
        .items { margin-top: 8px; border: 1px solid #dcd6cc; }
        .items th { background: #f4f1ea; font-size: 7px; letter-spacing: 1px; text-transform: uppercase; color: #6e6a63; text-align: left; padding: 5px 6px; }
        .items td { padding: 5px 6px; border-top: 1px solid #ebe6dd; vertical-align: top; font-size: 8.5px; }
        .items .num { text-align: right; white-space: nowrap; }
        .items .ctr { text-align: center; }
        .items tfoot td { background: #f4f1ea; font-weight: bold; border-top: 1px solid #1c1b19; }
        .box { border: 1px solid #dcd6cc; border-radius: 5px; padding: 8px 10px; }
        .notes-grid td { width: 50%; vertical-align: top; padding-right: 6px; }
        .notes-grid td + td { padding-right: 0; padding-left: 6px; }
        .footer { margin-top: 20px; border-top: 1px solid #dcd6cc; padding-top: 8px; }
        .footer td { vertical-align: top; }
        .keep { page-break-inside: avoid; }
    </style>
</head>
<body>
    <table class="top">
        <tr>
            <td style="width: 62%;">
                <p class="store-name">{{ $storeName }}</p>
                <p class="doc-sub">Care Passport · Riwayat Perawatan Sepatu</p>
                <p class="small muted" style="margin: 6px 0 0;">{{ $s['store_address'] ?? '' }}@if (! empty($s['store_phone'])) · WA {{ $s['store_phone'] }}@endif @if (! empty($s['store_instagram'])) · {{ $s['store_instagram'] }}@endif</p>
            </td>
            <td style="width: 38%;">
                <p class="doc-label">Nomor Passport</p>
                <p class="doc-number">{{ $passport->passport_number }}</p>
                <p class="small muted" style="text-align: right; margin: 3px 0 0;">Pesanan {{ $order->order_number }}<br>Diterbitkan {{ $fmtDate($passport->created_at) }}</p>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td>
                <p class="label" style="margin-bottom: 2px;">Pelanggan</p>
                <p class="strong" style="margin: 0; font-size: 10px;">{{ $customer?->name ?? 'Pelanggan' }}</p>
                <p class="small muted" style="margin: 2px 0 0;">{{ $customer?->customer_code }}@if ($customer?->whatsapp) · {{ $customer->whatsapp }}@endif</p>
            </td>
            <td>
                <p class="label" style="margin-bottom: 2px;">Sepatu</p>
                <p class="strong" style="margin: 0; font-size: 10px;">{{ $shoe->label() }}</p>
                <p class="small muted" style="margin: 2px 0 0;">{{ $shoe->identityLine() ?: 'Identitas detail tidak diisi' }}</p>
            </td>
            <td>
                <p class="label" style="margin-bottom: 2px;">Status</p>
                <p class="strong" style="margin: 0; font-size: 10px;">{{ $order->status_label }}</p>
                <p class="small muted" style="margin: 2px 0 0;">QC: {{ $passport->qc_label }} · {{ $passport->final_checked_at ? 'Diperiksa akhir ' . $fmtDate($passport->final_checked_at) : 'Belum diperiksa akhir' }}</p>
            </td>
        </tr>
    </table>

    <h2>1. Hasil Inspeksi Awal</h2>
    @if (! $inspection)
        <p class="small muted">Belum ada data inspeksi.</p>
    @else
        <table class="cond" style="margin-top: 6px;">
            @foreach (array_chunk(array_keys(\App\Models\Inspection::CONDITION_FIELDS), 2, true) as $pair)
                <tr>
                    @foreach ($pair as $field)
                        <td class="k" style="width: 30%;">{{ \App\Models\Inspection::CONDITION_FIELDS[$field] }}</td>
                        <td class="v" style="width: 20%;">{{ \App\Models\Inspection::GRADES[$inspection->{$field}] ?? '-' }}</td>
                    @endforeach
                </tr>
            @endforeach
        </table>
        <p class="small muted" style="margin: 6px 0 0;">
            Kondisi keseluruhan: <span class="strong">{{ $inspection->condition_grade_label }}</span>.
            Diinspeksi oleh {{ $inspection->inspector?->name ?? '—' }} pada {{ $fmtDateTime($inspection->inspected_at) }}.
        </p>
        @if ($inspection->damage_description)
            <p class="label" style="margin-top: 8px;">Temuan kerusakan</p>
            <p style="margin: 0; font-size: 9px;">{{ $inspection->damage_description }}</p>
        @endif
        @if ($inspection->recommendation_notes)
            <p class="label" style="margin-top: 8px;">Catatan rekomendasi</p>
            <p style="margin: 0; font-size: 9px;">{{ $inspection->recommendation_notes }}</p>
        @endif
    @endif

    <div class="keep">
        <h2>2. Dokumentasi Foto Before</h2>
        @if ($beforePhotos->isEmpty())
            <p class="small muted">Tidak ada foto before.</p>
        @else
            <table class="photos">
                @php $beforeIndex = 0; @endphp
                @foreach ($beforePhotos->chunk(3) as $chunk)
                    <tr>
                        @foreach ($chunk as $photo)
                            @php $uri = $photoService->photoUri($photo); $beforeIndex++; @endphp
                            <td>
                                @if ($uri)
                                    <div class="photo-card">
                                        <img src="{{ $uri }}" alt="Foto before">
                                        <p class="photo-cap">Before {{ $beforeIndex }} · {{ $fmtDate($photo->created_at) }}</p>
                                    </div>
                                @endif
                            </td>
                        @endforeach
                        @for ($i = $chunk->count(); $i < 3; $i++)
                            <td></td>
                        @endfor
                    </tr>
                @endforeach
            </table>
        @endif
    </div>

    <div class="keep">
        <h2>3. Layanan &amp; Pengerjaan</h2>
        <table class="items">
            <thead>
                <tr>
                    <th style="width: 34%;">Layanan</th>
                    <th style="width: 14%;" class="ctr">Keputusan</th>
                    <th style="width: 34%;">Pengerjaan</th>
                    <th style="width: 18%;" class="right">Harga</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($services as $orderService)
                    @php $tr = $orderService->treatmentRecord; @endphp
                    <tr>
                        <td>
                            <span class="strong">{{ $orderService->service_name }}</span>@if ($orderService->is_additional) <span class="muted">(tambahan)</span>@endif
                            @if ($orderService->recommendation_reason)<br><span class="tiny muted">{{ $orderService->recommendation_reason }}</span>@endif
                        </td>
                        <td class="ctr">{{ $orderService->status_label }}</td>
                        <td>
                            @if ($orderService->status === \App\Models\OrderService::STATUS_COMPLETED && $tr)
                                Selesai {{ $fmtDateTime($tr->finished_at) }}<br>{{ $tr->operator?->name ?? '—' }} · {{ $duration($tr->duration_seconds) }}
                            @elseif ($tr && ! $tr->isCompleted())
                                Sedang/siap dikerjakan · {{ $tr->operator?->name ?? 'Belum ada operator' }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="num strong">{{ $money($orderService->price) }}</td>
                    </tr>
                @endforeach
            </tbody>
            @if ($included->isNotEmpty())
                <tfoot>
                    <tr>
                        <td colspan="3" class="right">Total layanan disetujui</td>
                        <td class="num">{{ $money($included->sum('price')) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    <div class="keep">
        <h2>4. Hasil Akhir &amp; Perawatan</h2>
        @if ($afterPhotos->isEmpty())
            <p class="small muted">Belum ada foto after.</p>
        @else
            <table class="photos">
                @php $afterIndex = 0; @endphp
                @foreach ($afterPhotos->chunk(3) as $chunk)
                    <tr>
                        @foreach ($chunk as $photo)
                            @php $uri = $photoService->photoUri($photo); $afterIndex++; @endphp
                            <td>
                                @if ($uri)
                                    <div class="photo-card">
                                        <img src="{{ $uri }}" alt="Foto after">
                                        <p class="photo-cap">After {{ $afterIndex }} · {{ $fmtDate($photo->created_at) }}</p>
                                    </div>
                                @endif
                            </td>
                        @endforeach
                        @for ($i = $chunk->count(); $i < 3; $i++)
                            <td></td>
                        @endfor
                    </tr>
                @endforeach
            </table>
        @endif
        <table class="notes-grid" style="margin-top: 8px;">
            <tr>
                <td>
                    <div class="box">
                        <p class="label">Catatan hasil setelah pengerjaan</p>
                        <p style="margin: 0; font-size: 9px;">{{ $passport->after_notes ?: 'Belum diisi.' }}</p>
                    </div>
                </td>
                <td>
                    <div class="box">
                        <p class="label">Instruksi perawatan</p>
                        <p style="margin: 0; font-size: 9px;">{{ $passport->aftercare_instructions ?: 'Belum diisi.' }}</p>
                    </div>
                </td>
            </tr>
        </table>
        @if ($passport->final_checked_at || $passport->finalOperator)
            <p class="small muted" style="margin: 6px 0 0;">Pemeriksaan akhir oleh <span class="strong">{{ $passport->finalOperator?->name ?? '—' }}</span> pada {{ $fmtDateTime($passport->final_checked_at) }}.</p>
        @endif
    </div>

    <div class="keep">
        <h2>5. Quality Control</h2>
        @if (! $latestCheck)
            <p class="small muted">Belum ada pemeriksaan QC. Hasil QC dicatat setelah pengerjaan selesai.</p>
        @else
            <p class="small" style="margin: 6px 0 0;">
                Pemeriksaan terakhir {{ $fmtDateTime($latestCheck->checked_at) }} oleh {{ $latestCheck->checker?->name ?? '—' }}:
                <span class="strong">{{ $latestCheck->passed ? 'Lulus QC' : 'Belum lulus QC' }}</span>.
            </p>
            <table class="cond" style="margin-top: 5px;">
                @foreach (array_chunk(array_keys(\App\Models\QualityCheck::CHECK_FIELDS), 2, true) as $pair)
                    <tr>
                        @foreach ($pair as $field)
                            <td class="k" style="width: 30%;">{{ \App\Models\QualityCheck::CHECK_FIELDS[$field] }}</td>
                            <td class="v" style="width: 20%;">{{ $latestCheck->{$field} ? 'OK' : 'Belum OK' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </table>
            @if ($latestCheck->notes)
                <p class="small" style="margin: 6px 0 0; background: #f4f1ea; padding: 5px 7px;">{{ $latestCheck->notes }}</p>
            @endif
        @endif
    </div>

    <table class="footer">
        <tr>
            <td style="width: 70%;">
                <p class="tiny muted" style="margin: 0;">Care Passport ini dibuat secara elektronik oleh {{ $storeName }}. Foto dan catatan bersifat rahasia milik pelanggan.</p>
            </td>
            <td style="width: 30%;" class="right">
                <p class="tiny muted" style="margin: 0;">Dicetak {{ $fmtDateTime(now()) }}</p>
            </td>
        </tr>
    </table>
</body>
</html>

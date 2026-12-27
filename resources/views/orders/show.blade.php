@extends('layouts.app')

@section('title', 'Pesanan ' . $order->order_number)

@php
    $user = auth()->user();
    $canOperate = $user->hasAnyRole(['owner', 'operator']);
    $canFinance = $user->hasAnyRole(['owner', 'finance']);
    $pay = $order->paymentSummary();
    $status = $order->status;
    $isInitialStage = in_array($status, [\App\Models\Order::STATUS_NEW, \App\Models\Order::STATUS_INSPECTION], true);
    $isWaiting = $status === \App\Models\Order::STATUS_WAITING_APPROVAL;
    $isAdditionalRound = $isWaiting && $order->status_before_approval !== null;
    $inProgress = $status === \App\Models\Order::STATUS_IN_PROGRESS;
    $canAddAdditional = $canOperate && in_array($status, [\App\Models\Order::STATUS_APPROVED, \App\Models\Order::STATUS_IN_PROGRESS, \App\Models\Order::STATUS_QUALITY_CONTROL, \App\Models\Order::STATUS_READY_FOR_PICKUP], true);
    $canSubmitApproval = $isInitialStage && $canOperate && $allInspected && $allBeforePhotos && $allHaveRecommendation && $order->shoes->isNotEmpty();
    $netPaid = $order->netPaid();
    $remaining = $order->remainingBalance();
    $nextShoeNumber = ((int) $order->shoes->max('shoe_number')) + 1;
@endphp

@section('content')
    <x-page-header
        eyebrow="Pesanan · dibuat {{ format_datetime($order->created_at) }}"
        :title="'Pesanan ' . $order->order_number"
        :subtitle="($order->customer?->name ?? 'Pelanggan dihapus') . ' · ' . ($order->customer?->customer_code ?? '—') . ' · ' . ($order->customer?->whatsapp ?? '—')"
        :back="route('orders.index')"
        backLabel="Semua pesanan"
    >
        <x-slot:actions>
            <x-badge :tone="$order->status_tone" class="!px-3 !py-1 !text-xs">{{ $order->status_label }}</x-badge>
            <x-badge :tone="$pay['tone']" class="!px-3 !py-1 !text-xs">{{ $pay['label'] }}</x-badge>
            @if ($order->customer)
                <a href="{{ route('customers.show', $order->customer) }}" class="btn-secondary btn-sm h-[34px]">
                    <x-icon name="user-round" class="h-3.5 w-3.5" />Profil pelanggan
                </a>
            @endif
            @if ($order->approved_total !== null && ! $order->isCancelled())
                <a href="{{ route('orders.invoice', $order) }}" class="btn-secondary btn-sm h-[34px]">
                    <x-icon name="receipt-text" class="h-3.5 w-3.5" />Invoice
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Ringkasan pesanan --}}
    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Disetujui pelanggan" :value="$order->approved_total !== null ? rupiah($order->approved_total) : 'Belum ditetapkan'" icon="file-check-2" :hint="$order->approved_at ? 'Disetujui ' . format_datetime($order->approved_at) . ($order->approved_by_name ? ' · ' . $order->approved_by_name : '') : 'Total tampil setelah persetujuan'" />
        <x-stat label="Dibayar (neto)" :value="rupiah($netPaid)" icon="wallet" hint="Termasuk pengembalian dana bila ada" />
        <x-stat label="Sisa tagihan" :value="$order->approved_total !== null ? rupiah($remaining) : '—'" icon="circle-dollar-sign" :tone="$remaining > 0.009 && $order->approved_total !== null && ! $order->isCancelled() ? 'warning' : 'default'" :hint="$order->approved_total === null ? 'Menunggu persetujuan' : ($order->isCancelled() ? 'Pesanan dibatalkan' : 'Wajib lunas sebelum diselesaikan')" />
        <x-stat label="Estimasi selesai" :value="format_date($order->estimated_completion_date)" icon="calendar-clock" :hint="$order->started_at ? 'Mulai dikerjakan ' . format_datetime($order->started_at) : 'Belum mulai dikerjakan'" />
    </div>

    <div class="grid gap-5 xl:grid-cols-[1.55fr_1fr]">
        <div class="space-y-5">
            {{-- Panel alur kerja --}}
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Alur pesanan</h2>
                        <p class="mt-0.5 text-xs text-ink-500">
                            Intake → inspeksi & foto before → persetujuan pelanggan → pengerjaan → QC → siap diambil → selesai.
                        </p>
                    </div>
                </div>
                <div class="card-body space-y-4">
                    @if ($order->isCancelled())
                        <x-alert tone="error">
                            <p class="font-semibold">Pesanan dibatalkan pada {{ format_datetime($order->cancelled_at) }}.</p>
                            <p class="mt-1">Alasan: {{ $order->cancellation_reason ?: '—' }}</p>
                            @if ($netPaid > 0.009 && $canFinance)
                                <p class="mt-1">Masih ada dana pelanggan yang harus dikembalikan sebesar <span class="font-semibold">{{ rupiah($netPaid) }}</span>. Catat lewat formulir pengembalian dana di panel Pembayaran.</p>
                            @endif
                        </x-alert>
                    @endif

                    @if ($isInitialStage)
                        <div>
                            <h3 class="text-sm font-semibold text-ink-900">Kesiapan pengajuan persetujuan</h3>
                            <p class="mt-0.5 text-xs text-ink-500">Semua sepatu harus memiliki inspeksi, minimal satu foto before, dan minimal satu rekomendasi layanan sebelum diajukan ke pelanggan.</p>
                            <ul class="mt-3 space-y-2">
                                @foreach ($order->shoes as $shoe)
                                    @php $ready = $shoeReadiness[$shoe->id] ?? []; @endphp
                                    <li class="flex flex-wrap items-center gap-2 rounded-xl border border-line bg-canvas/60 px-3.5 py-2.5 text-xs">
                                        <span class="font-semibold text-ink-900">{{ $shoe->label() }}</span>
                                        <span class="text-ink-400">·</span>
                                        <span class="{{ ($ready['inspection_missing'] ?? true) ? 'text-danger-600' : 'text-olive-700' }} inline-flex items-center gap-1">
                                            <x-icon :name="($ready['inspection_missing'] ?? true) ? 'circle-x' : 'circle-check'" class="h-3.5 w-3.5" />Inspeksi
                                        </span>
                                        <span class="{{ ($ready['before_photo_missing'] ?? true) ? 'text-danger-600' : 'text-olive-700' }} inline-flex items-center gap-1">
                                            <x-icon :name="($ready['before_photo_missing'] ?? true) ? 'circle-x' : 'circle-check'" class="h-3.5 w-3.5" />Foto before
                                        </span>
                                        <span class="{{ ($ready['recommendation_missing'] ?? true) ? 'text-danger-600' : 'text-olive-700' }} inline-flex items-center gap-1">
                                            <x-icon :name="($ready['recommendation_missing'] ?? true) ? 'circle-x' : 'circle-check'" class="h-3.5 w-3.5" />Rekomendasi
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                            @if ($canOperate)
                                <form method="POST" action="{{ route('orders.submit-approval', $order) }}" class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    @csrf
                                    <p class="text-xs leading-relaxed {{ $canSubmitApproval ? 'text-ink-500' : 'text-warn-700' }}">
                                        {{ $canSubmitApproval ? 'Pesanan siap diajukan. Setelah diajukan, rekomendasi dan sepatu tidak dapat diubah sampai keputusan dicatat.' : 'Lengkapi item bertanda silang di atas untuk mengaktifkan tombol pengajuan.' }}
                                    </p>
                                    <button type="submit" class="btn-primary shrink-0" @disabled(! $canSubmitApproval)>
                                        <x-icon name="send" class="h-4 w-4" />Ajukan persetujuan pelanggan
                                    </button>
                                </form>
                            @else
                                <p class="mt-3 text-xs text-ink-500">Menunggu operator melengkapi inspeksi, foto, dan rekomendasi.</p>
                            @endif
                        </div>
                    @elseif ($isWaiting)
                        <div>
                            <h3 class="text-sm font-semibold text-ink-900">{{ $isAdditionalRound ? 'Persetujuan layanan tambahan' : 'Persetujuan pelanggan' }}</h3>
                            @if ($isAdditionalRound)
                                <p class="mt-0.5 text-xs leading-relaxed text-ink-500">Pesanan kembali ke tahap persetujuan karena ada layanan tambahan. Setelah diputuskan, pesanan melanjutkan tahap sebelumnya ({{ \App\Models\Order::STATUS_LABELS[$order->status_before_approval] ?? $order->status_before_approval }}).</p>
                            @else
                                <p class="mt-0.5 text-xs leading-relaxed text-ink-500">Catat keputusan pelanggan untuk setiap rekomendasi. Harga dikunci pada saat disetujui; minimal satu layanan harus disetujui. Bila semua ditolak, batalkan pesanan dengan alasan yang jelas.</p>
                            @endif

                            @if ($pendingApproval->isEmpty())
                                <x-alert tone="warning" class="mt-3">Tidak ada rekomendasi pada putaran persetujuan ini. Batalkan pesanan atau hubungi owner bila data tidak sesuai.</x-alert>
                            @elseif ($canOperate)
                                <form method="POST" action="{{ route('orders.approve', $order) }}" class="mt-3 space-y-4">
                                    @csrf
                                    <div class="overflow-hidden rounded-xl border border-line">
                                        <div class="table-wrap">
                                            <table class="table table-compact">
                                                <thead>
                                                    <tr>
                                                        <th>Rekomendasi</th>
                                                        <th class="text-right">Harga</th>
                                                        <th class="text-center">Setujui</th>
                                                        <th class="text-center">Tolak</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($pendingApproval as $os)
                                                        @php
                                                            $osShoe = $order->shoes->firstWhere('id', $os->order_shoe_id);
                                                            $decided = old('decisions.' . $os->id);
                                                        @endphp
                                                        <tr>
                                                            <td>
                                                                <p class="font-medium text-ink-900">{{ $os->service_name }} @if ($os->is_additional)<span class="ml-1 rounded bg-beige px-1.5 py-0.5 text-[10px] font-semibold text-ink-700">Tambahan</span>@endif</p>
                                                                <p class="text-[11px] text-ink-500">{{ $osShoe ? $osShoe->label() : 'Sepatu' }} · {{ $os->service_code }}</p>
                                                                @if ($os->recommendation_reason)
                                                                    <p class="mt-1 text-[11px] text-ink-500">Alasan: {{ $os->recommendation_reason }}</p>
                                                                @endif
                                                            </td>
                                                            <td class="text-right font-semibold text-ink-900 tabular-nums">{{ rupiah($os->price) }}</td>
                                                            <td class="text-center">
                                                                <input type="radio" name="decisions[{{ $os->id }}]" value="approved" class="checkbox" required @checked($decided === 'approved') aria-label="Setujui {{ $os->service_name }}">
                                                            </td>
                                                            <td class="text-center">
                                                                <input type="radio" name="decisions[{{ $os->id }}]" value="rejected" class="checkbox" @checked($decided === 'rejected') aria-label="Tolak {{ $os->service_name }}">
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="form-grid">
                                        <div>
                                            <label for="approver_name" class="label">Nama pemberi persetujuan <span class="text-danger-600">*</span></label>
                                            <input id="approver_name" name="approver_name" type="text" value="{{ old('approver_name') }}" required maxlength="120" class="input @error('approver_name') input-invalid @enderror" placeholder="Nama pelanggan yang menyetujui (via WhatsApp / langsung)">
                                            @error('approver_name')<p class="error-text">{{ $message }}</p>@enderror
                                        </div>
                                        <div>
                                            <label for="approval_notes" class="label">Catatan persetujuan</label>
                                            <input id="approval_notes" name="approval_notes" type="text" value="{{ old('approval_notes') }}" maxlength="1000" class="input @error('approval_notes') input-invalid @enderror" placeholder="Opsional, mis. media persetujuan WhatsApp">
                                            @error('approval_notes')<p class="error-text">{{ $message }}</p>@enderror
                                        </div>
                                    </div>
                                    @if ($errors->has('decisions') || $errors->has('decisions.*'))
                                        <p class="error-text">{{ $errors->first('decisions') ?: $errors->first('decisions.*') }}</p>
                                    @endif
                                    <div class="flex justify-end">
                                        <button type="submit" class="btn-primary">
                                            <x-icon name="badge-check" class="h-4 w-4" />Simpan keputusan pelanggan
                                        </button>
                                    </div>
                                </form>
                            @else
                                <div class="mt-3 overflow-hidden rounded-xl border border-line">
                                    <div class="table-wrap">
                                        <table class="table table-compact">
                                            <thead><tr><th>Rekomendasi</th><th>SepatU</th><th class="text-right">Harga</th></tr></thead>
                                            <tbody>
                                                @foreach ($pendingApproval as $os)
                                                    @php $osShoe = $order->shoes->firstWhere('id', $os->order_shoe_id); @endphp
                                                    <tr>
                                                        <td class="font-medium text-ink-900">{{ $os->service_name }}</td>
                                                        <td>{{ $osShoe?->label() }}</td>
                                                        <td class="text-right tabular-nums">{{ rupiah($os->price) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <p class="mt-2 text-xs text-ink-500">Hanya operator atau owner yang dapat mencatat keputusan pelanggan.</p>
                            @endif
                        </div>
                    @elseif ($status === \App\Models\Order::STATUS_APPROVED)
                        <div>
                            <h3 class="text-sm font-semibold text-ink-900">Pesanan disetujui pelanggan</h3>
                            <p class="mt-0.5 text-xs leading-relaxed text-ink-500">
                                Disetujui {{ format_datetime($order->approved_at) }} oleh {{ $order->approved_by_name ?: '—' }}. Total disetujui {{ rupiah($order->approved_total) }}.
                                Mulai pengerjaan untuk membuat checklist SOP dan timer kerja pada setiap layanan.
                            </p>
                            @if ($canOperate)
                                <form method="POST" action="{{ route('orders.start-work', $order) }}" class="mt-4">
                                    @csrf
                                    <button type="submit" class="btn-primary">
                                        <x-icon name="play" class="h-4 w-4" />Mulai pengerjaan
                                    </button>
                                </form>
                            @endif
                        </div>
                    @elseif ($inProgress)
                        <div>
                            <h3 class="text-sm font-semibold text-ink-900">Sedang dikerjakan</h3>
                            <p class="mt-0.5 text-xs leading-relaxed text-ink-500">
                                Selesaikan setiap layanan dari papan pengerjaan, lengkapi dokumentasi after (catatan hasil, instruksi aftercare, dan foto after) untuk setiap sepatu yang dikerjakan, lalu ajukan ke Quality Control.
                            </p>
                            <ul class="mt-3 grid gap-2 text-xs sm:grid-cols-2">
                                <li class="flex items-center gap-2 rounded-lg border border-line bg-canvas/60 px-3 py-2">
                                    <x-icon :name="$incompleteServices->isEmpty() ? 'circle-check' : 'circle-x'" class="h-4 w-4 {{ $incompleteServices->isEmpty() ? 'text-olive-600' : 'text-danger-600' }}" />
                                    <span>{{ $incompleteServices->isEmpty() ? 'Semua layanan selesai dikerjakan' : $incompleteServices->count() . ' layanan belum selesai: ' . $incompleteServices->pluck('service_name')->unique()->implode(', ') }}</span>
                                </li>
                                <li class="flex items-center gap-2 rounded-lg border border-line bg-canvas/60 px-3 py-2">
                                    <x-icon :name="$missingAfterDocs->isEmpty() ? 'circle-check' : 'circle-x'" class="h-4 w-4 {{ $missingAfterDocs->isEmpty() ? 'text-olive-600' : 'text-danger-600' }}" />
                                    <span>{{ $missingAfterDocs->isEmpty() ? 'Dokumentasi after lengkap' : 'Dokumentasi after belum lengkap: ' . $missingAfterDocs->map(fn ($s) => $s->label())->implode(', ') }}</span>
                                </li>
                            </ul>
                            <div class="mt-4 flex flex-wrap gap-2">
                                <a href="{{ route('work.show', $order) }}" class="btn-secondary">
                                    <x-icon name="hammer" class="h-4 w-4" />Buka papan pengerjaan
                                </a>
                                @if ($canOperate)
                                    <form method="POST" action="{{ route('orders.submit-qc', $order) }}">
                                        @csrf
                                        <button type="submit" class="btn-primary" @disabled(! $incompleteServices->isEmpty() || ! $missingAfterDocs->isEmpty())>
                                            <x-icon name="shield-check" class="h-4 w-4" />Ajukan ke Quality Control
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @elseif ($status === \App\Models\Order::STATUS_QUALITY_CONTROL)
                        <div>
                            <h3 class="text-sm font-semibold text-ink-900">Menunggu Quality Control</h3>
                            <p class="mt-0.5 text-xs leading-relaxed text-ink-500">Diajukan {{ format_datetime($order->submitted_to_qc_at) }}. Catat hasil QC untuk setiap Care Passport. Bila seluruhnya lulus, pesanan otomatis menjadi Siap Diambil; bila ada yang gagal, lakukan pengerjaan ulang.</p>
                            <div class="mt-4 flex flex-wrap gap-2">
                                <a href="{{ route('qc.index') }}" class="btn-primary">
                                    <x-icon name="shield-check" class="h-4 w-4" />Buka halaman Quality Control
                                </a>
                                @if ($canOperate)
                                    <form method="POST" action="{{ route('orders.rework', $order) }}">
                                        @csrf
                                        <button type="submit" class="btn-secondary">
                                            <x-icon name="rotate-ccw" class="h-4 w-4" />Kembalikan ke pengerjaan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @elseif ($status === \App\Models\Order::STATUS_READY_FOR_PICKUP)
                        <div>
                            <h3 class="text-sm font-semibold text-ink-900">Siap diambil pelanggan</h3>
                            <p class="mt-0.5 text-xs leading-relaxed text-ink-500">
                                Seluruh QC lulus pada {{ format_datetime($order->ready_at) }}. Pesanan hanya dapat diselesaikan bila sisa pembayaran Rp0.
                                @if ($remaining > 0.009)
                                    <span class="font-semibold text-warn-700">Sisa pembayaran saat ini {{ rupiah($remaining) }}.</span>
                                @else
                                    <span class="font-semibold text-olive-700">Pembayaran lunas.</span>
                                @endif
                            </p>
                            <div class="mt-4 flex flex-wrap gap-2">
                                @if ($order->approved_total !== null)
                                    <a href="{{ route('orders.invoice', $order) }}" class="btn-secondary">
                                        <x-icon name="receipt-text" class="h-4 w-4" />Lihat invoice
                                    </a>
                                @endif
                                @if ($canOperate)
                                    <form method="POST" action="{{ route('orders.complete', $order) }}" x-confirm="'Tandai pesanan ini selesai dan sudah diserahkan kepada pelanggan?'">
                                        @csrf
                                        <button type="submit" class="btn-olive" @disabled($remaining > 0.009)>
                                            <x-icon name="package-check" class="h-4 w-4" />Selesaikan & serahkan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @elseif ($status === \App\Models\Order::STATUS_COMPLETED)
                        <div>
                            <h3 class="text-sm font-semibold text-ink-900">Pesanan selesai</h3>
                            <p class="mt-0.5 text-xs leading-relaxed text-ink-500">
                                Diserahkan {{ format_datetime($order->completed_at) }}@if ($order->completer) oleh {{ $order->completer->name }}@endif. Omzet {{ rupiah($order->approved_total) }} diakui pada tanggal selesai. Care Passport tetap dapat dicetak sebagai riwayat perawatan sepatu.
                            </p>
                            <div class="mt-4 flex flex-wrap gap-2">
                                @if ($order->approved_total !== null)
                                    <a href="{{ route('orders.invoice', $order) }}" class="btn-secondary"><x-icon name="receipt-text" class="h-4 w-4" />Lihat invoice</a>
                                    <a href="{{ route('orders.invoice.pdf', $order) }}" class="btn-secondary"><x-icon name="download" class="h-4 w-4" />Invoice PDF</a>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if ($order->approval_notes)
                        <p class="rounded-lg bg-canvas px-3 py-2 text-xs text-ink-600"><span class="font-semibold text-ink-800">Catatan persetujuan:</span> {{ $order->approval_notes }}</p>
                    @endif
                </div>
            </div>

            {{-- Sepatu & Care Passport --}}
            @foreach ($order->shoes as $shoe)
                @php
                    $passport = $shoe->passport;
                    $beforePhotos = $passport ? $passport->photos->where('type', \App\Models\PassportPhoto::TYPE_BEFORE)->values() : collect();
                    $afterPhotos = $passport ? $passport->photos->where('type', \App\Models\PassportPhoto::TYPE_AFTER)->values() : collect();
                    $shoeServices = $shoe->orderServices;
                    $inspection = $shoe->inspection;
                    $latestQc = $passport ? $passport->qualityChecks->sortByDesc('checked_at')->first() : null;
                    $inspectionEditable = $canOperate && $isInitialStage;
                    $beforeEditable = $canOperate && $isInitialStage && $passport;
                    $afterEditable = $canOperate && $inProgress && $passport;
                    $ready = $shoeReadiness[$shoe->id] ?? [];
                @endphp
                <div id="sepatu-{{ $shoe->id }}" class="card scroll-mt-6 overflow-hidden">
                    <div class="card-header">
                        <div class="min-w-0">
                            <h2 class="card-title">{{ $shoe->label() }}</h2>
                            <p class="mt-0.5 text-xs text-ink-500">{{ $shoe->identityLine() ?: 'Detail fisik belum dicatat' }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($passport)
                                <x-badge :tone="$passport->qc_tone">{{ $passport->qc_label }}</x-badge>
                                <a href="{{ route('passports.show', $passport) }}" class="btn-secondary btn-sm">
                                    <x-icon name="book-open-check" class="h-3.5 w-3.5" />Care Passport
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="card-body space-y-5">
                        {{-- Hasil inspeksi --}}
                        <div>
                            <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-sm font-semibold text-ink-900">Inspeksi kondisi</h3>
                                @if ($inspection)
                                    <span class="text-[11px] text-ink-400">Diperiksa {{ format_datetime($inspection->inspected_at) }}@if ($inspection->inspector) oleh {{ $inspection->inspector->name }}@endif</span>
                                @endif
                            </div>
                            @if ($inspection && ! $inspectionEditable)
                                <div class="rounded-xl border border-line bg-canvas/50 p-3.5">
                                    <div class="mb-2 flex items-center gap-2">
                                        <span class="text-xs text-ink-500">Tingkat kondisi:</span>
                                        <x-badge :tone="$inspection->condition_grade_tone">{{ $inspection->condition_grade_label }}</x-badge>
                                    </div>
                                    <div class="grid gap-2 text-xs sm:grid-cols-3">
                                        @foreach (\App\Models\Inspection::CONDITION_FIELDS as $field => $label)
                                            @php $val = $inspection->{$field}; @endphp
                                            <div class="flex items-center justify-between gap-2 rounded-lg border border-line bg-paper px-2.5 py-1.5">
                                                <span class="text-ink-500">{{ $label }}</span>
                                                <x-badge :tone="\App\Models\Inspection::GRADE_TONES[$val] ?? 'neutral'">{{ \App\Models\Inspection::GRADES[$val] ?? ucfirst((string) $val) }}</x-badge>
                                            </div>
                                        @endforeach
                                    </div>
                                    @if ($inspection->damage_description)
                                        <p class="mt-2.5 text-xs text-ink-700"><span class="font-semibold">Kerusakan:</span> {{ $inspection->damage_description }}</p>
                                    @endif
                                    @if ($inspection->inspector_notes)
                                        <p class="mt-1 text-xs text-ink-700"><span class="font-semibold">Catatan inspektor:</span> {{ $inspection->inspector_notes }}</p>
                                    @endif
                                    @if ($inspection->recommendation_notes)
                                        <p class="mt-1 text-xs text-ink-700"><span class="font-semibold">Rencana rekomendasi:</span> {{ $inspection->recommendation_notes }}</p>
                                    @endif
                                </div>
                            @elseif ($inspectionEditable)
                                <form method="POST" action="{{ route('inspections.save', $shoe) }}" class="rounded-xl border border-line bg-canvas/50 p-3.5">
                                    @csrf
                                    @method('PUT')
                                    <p class="mb-3 text-xs leading-relaxed text-ink-500">Nilai kondisi setiap bagian sepatu. Hasil inspeksi menjadi dasar rekomendasi layanan dan tercatat di Care Passport.</p>
                                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                        @foreach (\App\Models\Inspection::CONDITION_FIELDS as $field => $label)
                                            @php $current = old($field, $inspection?->{$field} ?? 'baik'); @endphp
                                            <div>
                                                <label for="{{ $field }}_{{ $shoe->id }}" class="label">{{ $label }}</label>
                                                <select id="{{ $field }}_{{ $shoe->id }}" name="{{ $field }}" class="select @error($field) input-invalid @enderror" required>
                                                    @foreach (\App\Models\Inspection::GRADES as $g => $gl)
                                                        <option value="{{ $g }}" @selected($current === $g)>{{ $gl }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        @endforeach
                                        <div>
                                            <label for="condition_grade_{{ $shoe->id }}" class="label">Tingkat kondisi keseluruhan <span class="text-danger-600">*</span></label>
                                            <select id="condition_grade_{{ $shoe->id }}" name="condition_grade" class="select" required>
                                                @foreach (\App\Models\Inspection::GRADES as $g => $gl)
                                                    <option value="{{ $g }}" @selected(old('condition_grade', $inspection?->condition_grade ?? 'ringan') === $g)>{{ $gl }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-grid mt-3">
                                        <div class="sm:col-span-2">
                                            <label for="damage_description_{{ $shoe->id }}" class="label">Deskripsi kerusakan</label>
                                            <textarea id="damage_description_{{ $shoe->id }}" name="damage_description" rows="2" maxlength="2000" class="textarea" placeholder="Bagian yang kotor, sol terlepas, warna menguning, jahitan terbuka, dll.">{{ old('damage_description', $inspection?->damage_description) }}</textarea>
                                        </div>
                                        <div>
                                            <label for="inspector_notes_{{ $shoe->id }}" class="label">Catatan inspektor</label>
                                            <textarea id="inspector_notes_{{ $shoe->id }}" name="inspector_notes" rows="2" maxlength="2000" class="textarea" placeholder="Temuan tambahan">{{ old('inspector_notes', $inspection?->inspector_notes) }}</textarea>
                                        </div>
                                        <div>
                                            <label for="recommendation_notes_{{ $shoe->id }}" class="label">Rencana rekomendasi</label>
                                            <textarea id="recommendation_notes_{{ $shoe->id }}" name="recommendation_notes" rows="2" maxlength="2000" class="textarea" placeholder="Layanan yang diusulkan untuk sepatu ini">{{ old('recommendation_notes', $inspection?->recommendation_notes) }}</textarea>
                                        </div>
                                    </div>
                                    <div class="mt-3 flex justify-end">
                                        <button type="submit" class="btn-primary btn-sm">
                                            <x-icon name="save" class="h-3.5 w-3.5" />{{ $inspection ? 'Perbarui inspeksi' : 'Simpan inspeksi' }}
                                        </button>
                                    </div>
                                </form>
                            @else
                                <p class="rounded-xl border border-dashed border-line-strong bg-canvas/40 px-3.5 py-3 text-xs text-ink-500">Belum ada inspeksi untuk sepatu ini.</p>
                            @endif
                        </div>

                        {{-- Foto before --}}
                        <div>
                            <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-sm font-semibold text-ink-900">Foto before <span class="text-xs font-normal text-ink-400">({{ $beforePhotos->count() }}/{{ \App\Services\PassportService::MAX_PHOTOS_PER_TYPE }})</span></h3>
                                @if (! $beforeEditable && $beforePhotos->isEmpty())
                                    <span class="text-[11px] text-ink-400">Dapat diunggah pada tahap intake/inspeksi oleh operator.</span>
                                @endif
                            </div>
                            @if ($beforePhotos->isNotEmpty())
                                <div class="grid grid-cols-3 gap-2 sm:grid-cols-6">
                                    @foreach ($beforePhotos as $photo)
                                        <div class="group relative overflow-hidden rounded-lg border border-line bg-sand">
                                            <a href="{{ route('passports.photos.file', $photo) }}" target="_blank" rel="noopener" class="block aspect-square">
                                                <img src="{{ route('passports.photos.file', $photo) }}" alt="Foto before {{ $shoe->label() }}" loading="lazy" class="h-full w-full object-cover">
                                            </a>
                                            @if ($beforeEditable)
                                                <form method="POST" action="{{ route('passports.photos.destroy', $photo) }}" class="absolute top-1 right-1" x-confirm="'Hapus foto before ini?'">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="flex h-6 w-6 items-center justify-center rounded-md bg-ink-950/75 text-paper transition hover:bg-danger-600" title="Hapus foto" aria-label="Hapus foto before">
                                                        <x-icon name="trash-2" class="h-3 w-3" />
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                            @if ($beforeEditable && $beforePhotos->count() < \App\Services\PassportService::MAX_PHOTOS_PER_TYPE)
                                <form method="POST" action="{{ route('passports.photos.store', $passport) }}" enctype="multipart/form-data" class="mt-2.5 flex flex-col gap-2 rounded-xl border border-dashed border-line-strong bg-canvas/40 p-3 sm:flex-row sm:items-center">
                                    @csrf
                                    <input type="hidden" name="type" value="before">
                                    <input type="file" name="photos[]" multiple required accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-ink-600 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-paper">
                                    <button type="submit" class="btn-secondary btn-sm shrink-0"><x-icon name="upload" class="h-3.5 w-3.5" />Unggah foto before</button>
                                </form>
                                <p class="mt-1.5 text-[11px] text-ink-400">JPG/PNG/WEBP, maks. 5 MB per foto, maks. 6 foto sekali unggah. Sisa kuota {{ \App\Services\PassportService::MAX_PHOTOS_PER_TYPE - $beforePhotos->count() }} foto.</p>
                            @endif
                        </div>

                        {{-- Rekomendasi layanan --}}
                        <div>
                            <h3 class="mb-2.5 text-sm font-semibold text-ink-900">Layanan untuk sepatu ini</h3>
                            @if ($shoeServices->isEmpty())
                                <p class="rounded-xl border border-dashed border-line-strong bg-canvas/40 px-3.5 py-3 text-xs text-ink-500">Belum ada rekomendasi layanan untuk sepatu ini.</p>
                            @else
                                <ul class="space-y-2">
                                    @foreach ($shoeServices as $os)
                                        <li class="rounded-xl border border-line bg-canvas/50 px-3.5 py-2.5">
                                            <div class="flex flex-wrap items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <p class="text-sm font-medium text-ink-900">
                                                        {{ $os->service_name }}
                                                        @if ($os->is_additional)<span class="ml-1 rounded bg-beige px-1.5 py-0.5 text-[10px] font-semibold text-ink-700">Tambahan</span>@endif
                                                        <span class="ml-1 font-mono text-[10px] font-normal text-ink-400">{{ $os->service_code }}</span>
                                                    </p>
                                                    @if ($os->recommendation_reason)
                                                        <p class="mt-0.5 text-[11px] text-ink-500">{{ $os->recommendation_reason }}</p>
                                                    @endif
                                                </div>
                                                <div class="flex shrink-0 items-center gap-2">
                                                    <span class="text-sm font-semibold text-ink-900 tabular-nums">{{ rupiah($os->price) }}</span>
                                                    <x-badge :tone="$os->status_tone">{{ $os->status_label }}</x-badge>
                                                    @if ($os->treatmentRecord)
                                                        <a href="{{ route('treatments.show', $os->treatmentRecord) }}" class="btn-ghost btn-sm" title="Buka pengerjaan layanan">
                                                            <x-icon name="hammer" class="h-3.5 w-3.5" />Pengerjaan
                                                        </a>
                                                    @endif
                                                    @if ($canOperate && $isInitialStage && $os->status === \App\Models\OrderService::STATUS_RECOMMENDED)
                                                        <form method="POST" action="{{ route('orders.recommendations.destroy', [$order, $os]) }}" x-confirm="'Hapus rekomendasi {{ $os->service_name }}?'">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn-icon-danger h-7 w-7" title="Hapus rekomendasi" aria-label="Hapus rekomendasi {{ $os->service_name }}">
                                                                <x-icon name="x" class="h-3.5 w-3.5" />
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            @if ($canOperate && $isInitialStage)
                                <form method="POST" action="{{ route('orders.recommendations.store', [$order, $shoe]) }}" class="mt-3 rounded-xl border border-line bg-paper p-3.5">
                                    @csrf
                                    <p class="mb-2.5 text-xs font-semibold text-ink-800">Tambah rekomendasi layanan</p>
                                    <div class="grid gap-3 sm:grid-cols-[1.4fr_0.8fr_1.6fr_auto] sm:items-end">
                                        <div>
                                            <label for="svc_{{ $shoe->id }}" class="label">Layanan</label>
                                            <select id="svc_{{ $shoe->id }}" name="service_id" required class="select" x-data="{ price: '' }" x-on:change="price = $event.target.selectedOptions[0]?.dataset.price || ''">
                                                <option value="">— Pilih layanan —</option>
                                                @foreach ($activeServices as $service)
                                                    <option value="{{ $service->id }}" data-price="{{ $service->price_min }}">{{ $service->name }} ({{ $service->price_label() }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="price_{{ $shoe->id }}" class="label">Harga (Rp)</label>
                                            <input id="price_{{ $shoe->id }}" name="price" type="number" min="0" step="500" required class="input" placeholder="cth. 30000">
                                        </div>
                                        <div>
                                            <label for="reason_{{ $shoe->id }}" class="label">Alasan rekomendasi</label>
                                            <input id="reason_{{ $shoe->id }}" name="recommendation_reason" type="text" maxlength="500" class="input" placeholder="Temuan yang mendasari">
                                        </div>
                                        <button type="submit" class="btn-primary h-[38px]"><x-icon name="plus" class="h-4 w-4" />Tambah</button>
                                    </div>
                                    <p class="mt-1.5 text-[11px] text-ink-400">Harga harus dalam rentang harga layanan. Layanan nonaktif tidak ditampilkan.</p>
                                </form>
                            @endif

                            @if ($canAddAdditional)
                                <details class="mt-3 rounded-xl border border-line bg-paper">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-3.5 py-3 text-xs font-semibold text-ink-800">
                                        <span class="inline-flex items-center gap-2"><x-icon name="plus-circle" class="h-4 w-4 text-ink-500" />Ajukan layanan tambahan</span>
                                        <x-icon name="chevron-down" class="h-4 w-4 text-ink-400" />
                                    </summary>
                                    <form method="POST" action="{{ route('orders.additional-services.store', [$order, $shoe]) }}" class="border-t border-line p-3.5">
                                        @csrf
                                        <p class="mb-3 text-[11px] leading-relaxed text-ink-500">Layanan tambahan akan menghentikan sementara alur dan meminta persetujuan pelanggan terlebih dahulu. Harga dikunci setelah disetujui.</p>
                                        <div class="grid gap-3 sm:grid-cols-[1.4fr_0.8fr_1.6fr_auto] sm:items-end">
                                            <div>
                                                <label for="add_svc_{{ $shoe->id }}" class="label">Layanan</label>
                                                <select id="add_svc_{{ $shoe->id }}" name="service_id" required class="select">
                                                    <option value="">— Pilih layanan —</option>
                                                    @foreach ($activeServices as $service)
                                                        <option value="{{ $service->id }}">{{ $service->name }} ({{ $service->price_label() }})</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label for="add_price_{{ $shoe->id }}" class="label">Harga (Rp)</label>
                                                <input id="add_price_{{ $shoe->id }}" name="price" type="number" min="0" step="500" required class="input" placeholder="cth. 40000">
                                            </div>
                                            <div>
                                                <label for="add_reason_{{ $shoe->id }}" class="label">Alasan <span class="text-danger-600">*</span></label>
                                                <input id="add_reason_{{ $shoe->id }}" name="recommendation_reason" type="text" required maxlength="500" class="input" placeholder="Temuan tambahan saat pengerjaan">
                                            </div>
                                            <button type="submit" class="btn-secondary h-[38px]"><x-icon name="send" class="h-4 w-4" />Ajukan</button>
                                        </div>
                                    </form>
                                </details>
                            @endif
                        </div>

                        {{-- Dokumentasi after --}}
                        @if ($passport && ! $isInitialStage && ! $order->isCancelled())
                            <div>
                                <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                                    <h3 class="text-sm font-semibold text-ink-900">Foto after <span class="text-xs font-normal text-ink-400">({{ $afterPhotos->count() }}/{{ \App\Services\PassportService::MAX_PHOTOS_PER_TYPE }})</span></h3>
                                    @if ($latestQc)
                                        <span class="text-[11px] text-ink-400">QC terakhir: {{ $latestQc->passed ? 'Lulus' : 'Belum lulus' }} · {{ format_datetime($latestQc->checked_at) }}</span>
                                    @endif
                                </div>
                                @if ($afterPhotos->isNotEmpty())
                                    <div class="grid grid-cols-3 gap-2 sm:grid-cols-6">
                                        @foreach ($afterPhotos as $photo)
                                            <div class="group relative overflow-hidden rounded-lg border border-line bg-sand">
                                                <a href="{{ route('passports.photos.file', $photo) }}" target="_blank" rel="noopener" class="block aspect-square">
                                                    <img src="{{ route('passports.photos.file', $photo) }}" alt="Foto after {{ $shoe->label() }}" loading="lazy" class="h-full w-full object-cover">
                                                </a>
                                                @if ($afterEditable)
                                                    <form method="POST" action="{{ route('passports.photos.destroy', $photo) }}" class="absolute top-1 right-1" x-confirm="'Hapus foto after ini?'">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="flex h-6 w-6 items-center justify-center rounded-md bg-ink-950/75 text-paper transition hover:bg-danger-600" title="Hapus foto" aria-label="Hapus foto after">
                                                            <x-icon name="trash-2" class="h-3 w-3" />
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="rounded-xl border border-dashed border-line-strong bg-canvas/40 px-3.5 py-3 text-xs text-ink-500">Belum ada foto after.</p>
                                @endif

                                @if ($afterEditable)
                                    @if ($afterPhotos->count() < \App\Services\PassportService::MAX_PHOTOS_PER_TYPE)
                                        <form method="POST" action="{{ route('passports.photos.store', $passport) }}" enctype="multipart/form-data" class="mt-2.5 flex flex-col gap-2 rounded-xl border border-dashed border-line-strong bg-canvas/40 p-3 sm:flex-row sm:items-center">
                                            @csrf
                                            <input type="hidden" name="type" value="after">
                                            <input type="file" name="photos[]" multiple required accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-ink-600 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-paper">
                                            <button type="submit" class="btn-secondary btn-sm shrink-0"><x-icon name="upload" class="h-3.5 w-3.5" />Unggah foto after</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('passports.after.save', $passport) }}" class="mt-2.5 rounded-xl border border-line bg-paper p-3.5">
                                        @csrf
                                        @method('PUT')
                                        <p class="mb-2.5 text-xs font-semibold text-ink-800">Dokumentasi after & aftercare</p>
                                        <div class="form-grid">
                                            <div>
                                                <label for="after_notes_{{ $shoe->id }}" class="label">Catatan hasil setelah pengerjaan <span class="text-danger-600">*</span></label>
                                                <textarea id="after_notes_{{ $shoe->id }}" name="after_notes" rows="2" required maxlength="3000" class="textarea">{{ old('after_notes', $passport->after_notes) }}</textarea>
                                            </div>
                                            <div>
                                                <label for="aftercare_{{ $shoe->id }}" class="label">Instruksi perawatan untuk pelanggan <span class="text-danger-600">*</span></label>
                                                <textarea id="aftercare_{{ $shoe->id }}" name="aftercare_instructions" rows="2" required maxlength="3000" class="textarea">{{ old('aftercare_instructions', $passport->aftercare_instructions) }}</textarea>
                                            </div>
                                        </div>
                                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                            <p class="text-[11px] text-ink-400">Menyimpan dokumentasi after menandai pemeriksaan akhir oleh operator ini pada {{ format_datetime(now()) }}. Minimal satu foto after wajib ada sebelum diajukan ke QC.</p>
                                            <button type="submit" class="btn-primary btn-sm"><x-icon name="save" class="h-3.5 w-3.5" />Simpan dokumentasi after</button>
                                        </div>
                                    </form>
                                @elseif ($passport->isAfterDocumented())
                                    <div class="mt-2.5 rounded-xl border border-olive-200 bg-olive-50 p-3.5 text-xs text-olive-800">
                                        <p class="font-semibold">Dokumentasi after lengkap · {{ format_datetime($passport->final_checked_at) }}</p>
                                        <p class="mt-1.5"><span class="font-semibold">Hasil:</span> {{ $passport->after_notes }}</p>
                                        <p class="mt-1"><span class="font-semibold">Aftercare:</span> {{ $passport->aftercare_instructions }}</p>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach

            {{-- Tambah sepatu --}}
            @if ($canOperate && $isInitialStage)
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Tambah sepatu ke pesanan</h2>
                            <p class="mt-0.5 text-xs text-ink-500">Hanya dapat dilakukan sebelum pengajuan persetujuan.</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('orders.shoes.store', $order) }}" class="card-body">
                        @csrf
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                            <div>
                                <label for="new_shoe_type" class="label">Jenis sepatu <span class="text-danger-600">*</span></label>
                                <input id="new_shoe_type" name="shoe_type" type="text" value="{{ old('shoe_type') }}" required maxlength="80" class="input" placeholder="Sneakers, boots…">
                            </div>
                            <div>
                                <label for="new_brand" class="label">Merek</label>
                                <input id="new_brand" name="brand" type="text" value="{{ old('brand') }}" maxlength="80" class="input">
                            </div>
                            <div>
                                <label for="new_material" class="label">Bahan</label>
                                <input id="new_material" name="material" type="text" value="{{ old('material') }}" maxlength="80" class="input">
                            </div>
                            <div>
                                <label for="new_color" class="label">Warna</label>
                                <input id="new_color" name="color" type="text" value="{{ old('color') }}" maxlength="50" class="input">
                            </div>
                            <div>
                                <label for="new_size" class="label">Ukuran</label>
                                <input id="new_size" name="size" type="text" value="{{ old('size') }}" maxlength="20" class="input">
                            </div>
                        </div>
                        <div class="mt-3 flex justify-end">
                            <button type="submit" class="btn-secondary"><x-icon name="plus" class="h-4 w-4" />Tambah sepatu #{{ $nextShoeNumber }}</button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Linimasa --}}
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Linimasa pesanan</h2>
                    <span class="text-xs text-ink-500">{{ $timeline->count() }} catatan terakhir</span>
                </div>
                <div class="card-body">
                    @if ($timeline->isEmpty())
                        <p class="text-sm text-ink-500">Belum ada catatan aktivitas.</p>
                    @else
                        <ol class="relative space-y-4 border-l border-line pl-5">
                            @foreach ($timeline as $log)
                                <li class="relative">
                                    <span class="absolute top-1 -left-[26px] flex h-3 w-3 items-center justify-center rounded-full border-2 border-paper bg-ink-300"></span>
                                    <p class="text-[13px] leading-relaxed text-ink-800">{{ $log->description }}</p>
                                    <p class="mt-0.5 text-[11px] text-ink-400">{{ format_datetime($log->created_at) }} · {{ $log->user?->name ?? 'Sistem' }} · <span class="font-mono">{{ $log->action }}</span></p>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </div>
        </div>

        {{-- Kolom samping --}}
        <div class="space-y-5">
            {{-- Pembayaran --}}
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Pembayaran</h2>
                    <x-badge :tone="$pay['tone']">{{ $pay['label'] }}</x-badge>
                </div>
                <div class="card-body space-y-4">
                    <dl class="space-y-1.5 text-sm">
                        <div class="flex justify-between"><dt class="text-ink-500">Total disetujui</dt><dd class="font-semibold text-ink-900 tabular-nums">{{ $order->approved_total !== null ? rupiah($order->approved_total) : '—' }}</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-500">Dibayar neto</dt><dd class="font-semibold text-ink-900 tabular-nums">{{ rupiah($netPaid) }}</dd></div>
                        <div class="flex justify-between border-t border-line pt-1.5"><dt class="font-medium text-ink-700">Sisa tagihan</dt><dd class="font-bold text-ink-900 tabular-nums">{{ $order->approved_total !== null ? rupiah($remaining) : '—' }}</dd></div>
                    </dl>

                    @if ($order->payments->isEmpty())
                        <p class="rounded-lg bg-canvas px-3 py-2 text-xs text-ink-500">Belum ada pembayaran tercatat.</p>
                    @else
                        <ul class="space-y-2">
                            @foreach ($order->payments->sortByDesc('paid_at') as $payment)
                                <li class="rounded-xl border border-line bg-canvas/50 p-3 text-xs">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="font-semibold {{ $payment->isRefund() ? 'text-danger-700' : 'text-ink-900' }}">{{ $payment->typeLabel() }} · {{ $payment->methodLabel() }}</p>
                                            <p class="mt-0.5 font-mono text-[10px] text-ink-400">{{ $payment->payment_number }} · {{ format_datetime($payment->paid_at) }}</p>
                                            @if ($payment->reference_number)<p class="mt-0.5 text-ink-500">Ref: {{ $payment->reference_number }}</p>@endif
                                            @if ($payment->notes)<p class="mt-0.5 text-ink-500">{{ $payment->notes }}</p>@endif
                                            <p class="mt-0.5 text-[10px] text-ink-400">Dicatat {{ $payment->recorder?->name ?? '—' }}</p>
                                        </div>
                                        <div class="shrink-0 text-right">
                                            <p class="font-semibold tabular-nums {{ $payment->isRefund() ? 'text-danger-700' : 'text-ink-900' }}">{{ $payment->isRefund() ? '−' : '' }}{{ rupiah($payment->amount) }}</p>
                                            @if ($payment->proof_path && $canFinance)
                                                <a href="{{ route('payments.proof', $payment) }}" target="_blank" rel="noopener" class="link-muted mt-1 inline-flex items-center gap-1 text-[11px] font-semibold"><x-icon name="paperclip" class="h-3 w-3" />Bukti</a>
                                            @endif
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($canFinance && $order->canRecordPayment() && $order->approved_total !== null)
                        <details class="rounded-xl border border-line bg-paper" @if ($remaining > 0.009 && $order->payments->isEmpty()) open @endif>
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-3.5 py-3 text-xs font-semibold text-ink-800">
                                <span class="inline-flex items-center gap-2"><x-icon name="plus-circle" class="h-4 w-4 text-ink-500" />Catat pembayaran</span>
                                <x-icon name="chevron-down" class="h-4 w-4 text-ink-400" />
                            </summary>
                            <form method="POST" action="{{ route('orders.payments.store', $order) }}" enctype="multipart/form-data" class="space-y-3 border-t border-line p-3.5">
                                @csrf
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label for="pay_amount" class="label">Nominal (Rp) <span class="text-danger-600">*</span></label>
                                        <input id="pay_amount" name="amount" type="number" min="1" max="{{ (int) floor($remaining) }}" step="1" value="{{ old('amount', (int) round($remaining)) }}" required class="input">
                                        <p class="help-text">Maksimal sisa tagihan {{ rupiah($remaining) }}.</p>
                                    </div>
                                    <div>
                                        <label for="pay_method" class="label">Metode <span class="text-danger-600">*</span></label>
                                        <select id="pay_method" name="method" required class="select">
                                            @foreach (\App\Models\Payment::METHODS as $key => $label)
                                                <option value="{{ $key }}" @selected(old('method') === $key)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="pay_paid_at" class="label">Waktu pembayaran <span class="text-danger-600">*</span></label>
                                        <input id="pay_paid_at" name="paid_at" type="datetime-local" value="{{ old('paid_at', now()->format('Y-m-d\TH:i')) }}" required class="input">
                                    </div>
                                    <div>
                                        <label for="pay_ref" class="label">No. referensi</label>
                                        <input id="pay_ref" name="reference_number" type="text" value="{{ old('reference_number') }}" maxlength="80" class="input" placeholder="No. transfer / struk">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="pay_proof" class="label">Bukti pembayaran (opsional)</label>
                                        <input id="pay_proof" name="proof" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" class="block w-full text-xs text-ink-600 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-paper">
                                        <p class="help-text">JPG/PNG/WEBP/PDF, maks. 4 MB. Disimpan privat dan hanya dapat diakses owner/finance.</p>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="pay_notes" class="label">Catatan</label>
                                        <input id="pay_notes" name="notes" type="text" value="{{ old('notes') }}" maxlength="1000" class="input">
                                    </div>
                                </div>
                                <button type="submit" class="btn-primary w-full"><x-icon name="wallet" class="h-4 w-4" />Simpan pembayaran</button>
                            </form>
                        </details>
                    @elseif ($canFinance && $order->approved_total === null && ! $order->isCancelled())
                        <p class="text-xs leading-relaxed text-ink-500">Pembayaran dapat dicatat setelah pelanggan menyetujui layanan (total tagihan diketahui).</p>
                    @endif

                    @if ($canFinance && $order->isCancelled() && $netPaid > 0.009)
                        <form method="POST" action="{{ route('orders.refunds.store', $order) }}" enctype="multipart/form-data" class="space-y-3 rounded-xl border border-warn-200 bg-warn-50 p-3.5" x-confirm="'Catat pengembalian dana untuk pesanan yang dibatalkan ini?'">
                            @csrf
                            <p class="text-xs font-semibold text-warn-700">Catat pengembalian dana</p>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="refund_amount" class="label">Nominal (Rp) <span class="text-danger-600">*</span></label>
                                    <input id="refund_amount" name="amount" type="number" min="1" max="{{ (int) floor($netPaid) }}" value="{{ (int) round($netPaid) }}" required class="input">
                                    <p class="help-text">Maksimal dana diterima {{ rupiah($netPaid) }}.</p>
                                </div>
                                <div>
                                    <label for="refund_method" class="label">Metode <span class="text-danger-600">*</span></label>
                                    <select id="refund_method" name="method" required class="select">
                                        @foreach (\App\Models\Payment::METHODS as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="refund_paid_at" class="label">Waktu pengembalian <span class="text-danger-600">*</span></label>
                                    <input id="refund_paid_at" name="paid_at" type="datetime-local" value="{{ now()->format('Y-m-d\TH:i') }}" required class="input">
                                </div>
                                <div>
                                    <label for="refund_ref" class="label">No. referensi</label>
                                    <input id="refund_ref" name="reference_number" type="text" maxlength="80" class="input">
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="refund_proof" class="label">Bukti pengembalian</label>
                                    <input id="refund_proof" name="proof" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" class="block w-full text-xs text-ink-600 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-paper">
                                </div>
                            </div>
                            <button type="submit" class="btn-danger w-full"><x-icon name="undo-2" class="h-4 w-4" />Simpan pengembalian dana</button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Jadwal & catatan --}}
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Jadwal & catatan</h2>
                </div>
                <div class="card-body space-y-3">
                    @if ($order->customer_notes)
                        <div class="rounded-lg bg-canvas px-3 py-2 text-xs"><p class="font-semibold text-ink-700">Catatan pelanggan</p><p class="mt-1 text-ink-600">{{ $order->customer_notes }}</p></div>
                    @endif
                    @if ($order->internal_notes)
                        <div class="rounded-lg bg-canvas px-3 py-2 text-xs"><p class="font-semibold text-ink-700">Catatan internal</p><p class="mt-1 text-ink-600">{{ $order->internal_notes }}</p></div>
                    @endif
                    @if ($canOperate && ! in_array($status, [\App\Models\Order::STATUS_COMPLETED, \App\Models\Order::STATUS_CANCELLED], true))
                        <form method="POST" action="{{ route('orders.schedule.update', $order) }}" class="space-y-3">
                            @csrf
                            @method('PUT')
                            <div>
                                <label for="estimated_completion_date" class="label">Estimasi selesai</label>
                                <input id="estimated_completion_date" name="estimated_completion_date" type="date" value="{{ old('estimated_completion_date', $order->estimated_completion_date?->format('Y-m-d')) }}" class="input">
                            </div>
                            <div>
                                <label for="customer_notes" class="label">Catatan pelanggan</label>
                                <textarea id="customer_notes" name="customer_notes" rows="2" maxlength="1000" class="textarea">{{ old('customer_notes', $order->customer_notes) }}</textarea>
                            </div>
                            <div>
                                <label for="internal_notes" class="label">Catatan internal</label>
                                <textarea id="internal_notes" name="internal_notes" rows="2" maxlength="1000" class="textarea">{{ old('internal_notes', $order->internal_notes) }}</textarea>
                            </div>
                            <button type="submit" class="btn-secondary w-full"><x-icon name="calendar-check" class="h-4 w-4" />Perbarui jadwal & catatan</button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Batalkan pesanan --}}
            @if ($canOperate && $order->canBeCancelled())
                <div class="card border-danger-200">
                    <div class="card-header !border-danger-100">
                        <h2 class="card-title text-danger-700">Batalkan pesanan</h2>
                        <x-icon name="triangle-alert" class="h-4 w-4 text-danger-500" />
                    </div>
                    <form method="POST" action="{{ route('orders.cancel', $order) }}" class="card-body space-y-3" x-confirm="'Batalkan pesanan {{ $order->order_number }}? Tindakan ini tidak dapat diurungkan.'">
                        @csrf
                        <p class="text-xs leading-relaxed text-ink-500">Pembatalan menutup timer berjalan dan membatalkan layanan yang belum dikerjakan. Pembayaran yang sudah diterima tetap tercatat sebagai kewajiban hingga dikembalikan oleh finance.</p>
                        <div>
                            <label for="cancellation_reason" class="label">Alasan pembatalan <span class="text-danger-600">*</span></label>
                            <textarea id="cancellation_reason" name="cancellation_reason" rows="2" required maxlength="1000" class="textarea" placeholder="Mis. pelanggan menolak seluruh layanan / tidak dapat dihubungi">{{ old('cancellation_reason') }}</textarea>
                        </div>
                        <button type="submit" class="btn-danger-soft w-full"><x-icon name="x-circle" class="h-4 w-4" />Batalkan pesanan</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection

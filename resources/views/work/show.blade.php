@extends('layouts.app')

@section('title', 'Pengerjaan ' . $order->order_number)

@section('content')
    @php
        $user = auth()->user();
        $status = $order->status;
        $isApproved = $status === \App\Models\Order::STATUS_APPROVED;
        $isInProgress = $status === \App\Models\Order::STATUS_IN_PROGRESS;
        $isQc = $status === \App\Models\Order::STATUS_QUALITY_CONTROL;
        $isReady = $status === \App\Models\Order::STATUS_READY_FOR_PICKUP;
        $allDone = $totalServices > 0 && $doneServices === $totalServices;
        $pct = $totalServices > 0 ? (int) round($doneServices / $totalServices * 100) : 0;
        $qcReady = $isInProgress && $allDone && $missingAfterDocs->isEmpty();
    @endphp

    <x-page-header
        eyebrow="Pengerjaan · {{ $order->order_number }}"
        :title="'Pengerjaan ' . ($order->customer?->name ?? 'Pelanggan')"
        :subtitle="$order->customer?->customer_code . ' · ' . $totalServices . ' layanan disetujui · ' . $doneServices . ' selesai · Estimasi selesai ' . format_date($order->estimated_completion_date, 'belum ditentukan')"
        :back="route('work.index')"
        backLabel="Papan pengerjaan"
    >
        <x-slot:actions>
            <x-badge :tone="$order->status_tone" class="!px-3 !py-1 !text-xs">{{ $order->status_label }}</x-badge>
            <a href="{{ route('orders.show', $order) }}" class="btn-secondary btn-sm h-[34px]"><x-icon name="clipboard-list" class="h-3.5 w-3.5" />Detail pesanan</a>
            @if ($order->customer)
                <a href="{{ route('customers.show', $order->customer) }}" class="btn-secondary btn-sm h-[34px]"><x-icon name="user-round" class="h-3.5 w-3.5" />Pelanggan</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Layanan disetujui" :value="$totalServices . ' layanan'" icon="list-checks" :hint="$order->shoes->count() . ' sepatu dalam pesanan ini'" />
        <x-stat label="Layanan selesai" :value="$doneServices . ' / ' . $totalServices" icon="circle-check-big" :tone="$allDone && $totalServices > 0 ? 'olive' : 'default'" :hint="$pct . '% selesai'" />
        <x-stat label="Dokumentasi after" :value="$missingAfterDocs->isEmpty() ? 'Lengkap' : $missingAfterDocs->count() . ' sepatu belum'" icon="camera" :tone="$missingAfterDocs->isEmpty() && $totalServices > 0 ? 'olive' : 'warning'" hint="Catatan hasil, aftercare, dan foto after" />
        <x-stat label="Timer berjalan" :value="$runningLogs->count() . ' timer'" icon="timer" :tone="$runningLogs->isNotEmpty() ? 'olive' : 'default'" :hint="$runningLogs->isEmpty() ? 'Tidak ada timer aktif di pesanan ini' : $runningLogs->map(fn ($l) => $l->operator?->name)->filter()->join(', ')" />
    </div>

    <div class="mb-5 card p-4">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="font-semibold text-ink-800">Progres pengerjaan layanan</span>
            <span class="text-ink-500 tabular-nums">{{ $doneServices }} dari {{ $totalServices }} layanan selesai</span>
        </div>
        <div class="mt-2 h-2 overflow-hidden rounded-full bg-sand">
            <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-olive-600' : 'bg-ink-800' }}" style="width: {{ $pct }}%"></div>
        </div>
    </div>

    {{-- Panel tindakan sesuai tahap --}}
    @if ($isApproved)
        <div class="card mb-5">
            <div class="card-body flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="max-w-2xl">
                    <h2 class="text-sm font-semibold text-ink-900">Pesanan sudah disetujui pelanggan</h2>
                    <p class="mt-1 text-xs leading-relaxed text-ink-500">Mulai pengerjaan untuk membuat sesi per layanan pada setiap sepatu dan menyalin checklist SOP. Setelah dimulai, pesanan masuk tahap Dikerjakan dan pelanggan dapat membayar.</p>
                    <p class="mt-1 text-[11px] text-ink-400">Disetujui {{ format_datetime($order->approved_at) }}@if ($order->approved_by_name) oleh {{ $order->approved_by_name }}@endif.</p>
                </div>
                <form method="POST" action="{{ route('orders.start-work', $order) }}" class="shrink-0">
                    @csrf
                    <button type="submit" class="btn-primary"><x-icon name="play" class="h-4 w-4" />Mulai pengerjaan</button>
                </form>
            </div>
        </div>
    @elseif ($isInProgress)
        <div class="card mb-5">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Kesiapan pengajuan Quality Control</h2>
                    <p class="mt-0.5 text-xs text-ink-500">Semua layanan disetujui harus selesai dan setiap sepatu memiliki dokumentasi after yang lengkap sebelum diajukan ke QC.</p>
                </div>
                <x-badge :tone="$qcReady ? 'olive' : 'warning'">{{ $qcReady ? 'Siap diajukan' : 'Belum lengkap' }}</x-badge>
            </div>
            <div class="card-body space-y-3">
                <ul class="grid gap-2 text-xs sm:grid-cols-2">
                    <li class="flex items-start gap-2 rounded-xl border border-line bg-canvas/60 px-3.5 py-2.5 {{ $allDone ? 'text-olive-800' : 'text-ink-600' }}">
                        <x-icon :name="$allDone ? 'circle-check' : 'circle-dashed'" class="mt-0.5 h-4 w-4 shrink-0 {{ $allDone ? 'text-olive-700' : 'text-ink-400' }}" />
                        <span><span class="font-semibold">Layanan selesai.</span> {{ $doneServices }} dari {{ $totalServices }} layanan disetujui telah ditandai selesai oleh operator.</span>
                    </li>
                    <li class="flex items-start gap-2 rounded-xl border border-line bg-canvas/60 px-3.5 py-2.5 {{ $missingAfterDocs->isEmpty() ? 'text-olive-800' : 'text-ink-600' }}">
                        <x-icon :name="$missingAfterDocs->isEmpty() ? 'circle-check' : 'circle-dashed'" class="mt-0.5 h-4 w-4 shrink-0 {{ $missingAfterDocs->isEmpty() ? 'text-olive-700' : 'text-ink-400' }}" />
                        <span>
                            <span class="font-semibold">Dokumentasi after.</span>
                            @if ($missingAfterDocs->isEmpty())
                                Semua sepatu memiliki foto after, catatan hasil, dan instruksi perawatan.
                            @else
                                Belum lengkap untuk:
                                @foreach ($missingAfterDocs as $shoe)
                                    @if ($shoe->passport)
                                        <a href="{{ route('passports.show', $shoe->passport) }}" class="link font-semibold">{{ $shoe->label() }}</a>@if (! $loop->last), @endif
                                    @else
                                        {{ $shoe->label() }}@if (! $loop->last), @endif
                                    @endif
                                @endforeach
                            @endif
                        </span>
                    </li>
                </ul>
                <div class="flex flex-col gap-2 border-t border-line pt-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-[11px] leading-relaxed text-ink-500">
                        @if ($qcReady)
                            Pengajuan akan memindahkan pesanan ke tahap Quality Control. Timer kerja yang masih berjalan harus dihentikan terlebih dahulu.
                        @else
                            Lengkapi butir yang belum tercentang. Tombol tetap dapat diklik, namun sistem akan menolak pengajuan yang belum lengkap.
                        @endif
                    </p>
                    <form method="POST" action="{{ route('orders.submit-qc', $order) }}" class="shrink-0" x-confirm="'Ajukan pesanan ini ke Quality Control? Pastikan seluruh timer kerja sudah dihentikan.'">
                        @csrf
                        <button type="submit" class="btn-primary {{ $qcReady ? '' : 'opacity-60' }}"><x-icon name="shield-check" class="h-4 w-4" />Ajukan ke Quality Control</button>
                    </form>
                </div>
            </div>
        </div>
    @elseif ($isQc)
        <div class="card mb-5">
            <div class="card-body flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="max-w-2xl">
                    <h2 class="text-sm font-semibold text-ink-900">Pesanan sedang dalam Quality Control</h2>
                    <p class="mt-1 text-xs leading-relaxed text-ink-500">Catat hasil pemeriksaan setiap sepatu di halaman Quality Control. Bila ada yang belum lulus, kembalikan pesanan untuk pengerjaan ulang agar operator dapat membuka layanan dan memperbaiki hasil.</p>
                    <p class="mt-1 text-[11px] text-ink-400">Diajukan ke QC {{ format_datetime($order->submitted_to_qc_at) }}.</p>
                </div>
                <div class="flex shrink-0 flex-wrap gap-2">
                    <a href="{{ route('qc.index') }}" class="btn-primary"><x-icon name="shield-check" class="h-4 w-4" />Buka Quality Control</a>
                    <form method="POST" action="{{ route('orders.rework', $order) }}" x-confirm="'Kembalikan pesanan ke tahap Dikerjakan untuk perbaikan? Tindakan ini akan mengubah status pesanan menjadi Dikerjakan.'">
                        @csrf
                        <button type="submit" class="btn-secondary"><x-icon name="rotate-ccw" class="h-4 w-4" />Kembalikan untuk perbaikan</button>
                    </form>
                </div>
            </div>
        </div>
    @elseif ($isReady)
        <div class="mb-5 rounded-2xl border border-olive-200 bg-olive-50 px-4 py-3.5 sm:px-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-semibold text-olive-900">Seluruh QC lulus - pesanan siap diambil</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-olive-800">Siap sejak {{ format_datetime($order->ready_at) }}. Selesaikan pesanan dari halaman detail pesanan setelah pelanggan mengambil sepatu dan tagihan lunas.</p>
                </div>
                <a href="{{ route('orders.show', $order) }}" class="btn-primary btn-sm shrink-0"><x-icon name="external-link" class="h-3.5 w-3.5" />Buka detail pesanan</a>
            </div>
        </div>
    @elseif ($status === \App\Models\Order::STATUS_COMPLETED)
        <div class="mb-5 rounded-2xl border border-line bg-paper px-4 py-3.5 sm:px-5">
            <p class="text-sm font-semibold text-ink-900">Pesanan selesai {{ format_datetime($order->completed_at) }}</p>
            <p class="mt-0.5 text-xs text-ink-500">Data pengerjaan di bawah bersifat arsip. Buka kembali layanan hanya dapat dilakukan selama pesanan masih Dikerjakan.</p>
        </div>
    @else
        <div class="mb-5 rounded-2xl border border-warn-200 bg-warn-50 px-4 py-3.5 text-xs leading-relaxed text-warn-800 sm:px-5">
            Pesanan berstatus <span class="font-semibold">{{ $order->status_label }}</span>. Pengerjaan hanya dapat dilakukan setelah pesanan disetujui pelanggan. <a href="{{ route('orders.show', $order) }}" class="font-semibold underline underline-offset-2">Lihat detail pesanan</a> untuk melanjutkan alur sebelumnya.
        </div>
    @endif

    {{-- Timer berjalan --}}
    @if ($runningLogs->isNotEmpty())
        <div class="card mb-5">
            <div class="card-header">
                <h2 class="card-title">Timer kerja berjalan</h2>
                <span class="text-xs text-ink-500">{{ $runningLogs->count() }} timer aktif</span>
            </div>
            <ul class="divide-y divide-line">
                @foreach ($runningLogs as $log)
                    @php $canStop = $user->isOwner() || $log->operator_id === $user->id; @endphp
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5" x-data="timer({{ $log->durationForDisplay() }}, true)">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink-900">{{ $log->orderService?->service_name ?? 'Layanan' }} <span class="font-normal text-ink-500">· {{ $log->shoe ? 'Sepatu #' . $log->shoe->shoe_number : '' }}</span></p>
                            <p class="mt-0.5 text-xs text-ink-500">Operator {{ $log->operator?->name ?? '—' }} · mulai {{ format_datetime($log->started_at) }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded-lg bg-ink-950 px-3 py-1.5 font-mono text-sm font-semibold text-paper tabular-nums" x-text="format()">{{ gmdate('H:i:s', $log->durationForDisplay()) }}</span>
                            @if ($canStop)
                                <form method="POST" action="{{ route('work-logs.stop', $log) }}">
                                    @csrf
                                    <button type="submit" class="btn-secondary btn-sm"><x-icon name="square" class="h-3.5 w-3.5" />Hentikan</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Daftar sepatu & layanan --}}
    <div class="space-y-5">
        @forelse ($order->shoes as $shoe)
            @php
                $passport = $shoe->passport;
                $inspection = $shoe->inspection;
                $shoeServices = $shoe->orderServices->whereIn('status', \App\Models\OrderService::INCLUDED_STATUSES)->values();
                $otherServices = $shoe->orderServices->whereNotIn('status', \App\Models\OrderService::INCLUDED_STATUSES)->values();
                $afterOk = $passport && $passport->isAfterDocumented();
            @endphp
            <div class="card overflow-hidden">
                <div class="card-header">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="card-title">{{ $shoe->label() }}</h2>
                            @if ($inspection)
                                <x-badge :tone="$inspection->condition_grade_tone">Kondisi {{ $inspection->condition_grade_label }}</x-badge>
                            @else
                                <x-badge tone="neutral">Belum diinspeksi</x-badge>
                            @endif
                            @if ($passport)
                                <x-badge :tone="$passport->qc_tone">{{ $passport->qc_label }}</x-badge>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-ink-500">{{ $shoe->identityLine() ?: 'Identitas detail sepatu belum diisi' }}</p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        @if ($passport)
                            <a href="{{ route('passports.show', $passport) }}" class="btn-secondary btn-sm"><x-icon name="book-open-check" class="h-3.5 w-3.5" />Care Passport</a>
                        @endif
                    </div>
                </div>

                @if ($shoeServices->isEmpty())
                    <div class="card-body text-sm text-ink-500">Tidak ada layanan disetujui untuk sepatu ini.</div>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($shoeServices as $orderService)
                            @php
                                $tr = $orderService->treatmentRecord;
                                $logs = $tr ? $tr->workLogs : collect();
                                $totalSeconds = $logs->sum(fn ($l) => $l->durationForDisplay());
                                $running = $logs->firstWhere('ended_at', null);
                                $requiredSteps = $tr ? $tr->completions->where('is_required', true) : collect();
                                $checkedRequired = $requiredSteps->where('is_checked', true)->count();
                                $materialsCost = $tr ? $tr->materialUsages->sum('total_cost') : 0;
                            @endphp
                            <li class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-semibold text-ink-900">{{ $orderService->service_name }}</p>
                                        <span class="rounded-md bg-sand px-1.5 py-0.5 font-mono text-[10px] font-semibold text-ink-600">{{ $orderService->service_code }}</span>
                                        <x-badge :tone="$orderService->status_tone">{{ $orderService->status_label }}</x-badge>
                                        @if ($orderService->is_additional)
                                            <x-badge tone="beige">Tambahan</x-badge>
                                        @endif
                                        @if ($running)
                                            <x-badge tone="olive">Timer berjalan</x-badge>
                                        @endif
                                    </div>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ink-500">
                                        <span class="inline-flex items-center gap-1"><x-icon name="user-round" class="h-3 w-3" />{{ $tr?->operator?->name ?? 'Belum ada operator' }}</span>
                                        <span class="inline-flex items-center gap-1"><x-icon name="clock" class="h-3 w-3" />Durasi tercatat {{ format_duration($totalSeconds) }}</span>
                                        @if ($tr)
                                            <span class="inline-flex items-center gap-1"><x-icon name="list-checks" class="h-3 w-3" />SOP wajib {{ $checkedRequired }}/{{ $requiredSteps->count() }}</span>
                                            <span class="inline-flex items-center gap-1"><x-icon name="boxes" class="h-3 w-3" />Bahan {{ rupiah($materialsCost) }}</span>
                                        @endif
                                    </div>
                                    @if ($tr && $tr->isCompleted())
                                        <p class="mt-1.5 text-[11px] text-olive-700">Selesai {{ format_datetime($tr->finished_at) }} · durasi akhir {{ format_duration($tr->duration_seconds) }}@if ($tr->notes) · {{ \Illuminate\Support\Str::limit($tr->notes, 100) }}@endif</p>
                                    @elseif ($tr && $running)
                                        <p class="mt-1.5 text-[11px] text-olive-700">Timer berjalan sejak {{ format_datetime($running->started_at) }} oleh {{ $running->operator?->name ?? 'operator' }}.</p>
                                    @endif
                                </div>
                                <div class="flex shrink-0 flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-ink-900 tabular-nums">{{ rupiah($orderService->price) }}</span>
                                    @if ($tr)
                                        <a href="{{ route('treatments.show', $tr) }}" class="btn-secondary btn-sm {{ $running ? '!border-olive-300 !bg-olive-50 !text-olive-900' : '' }}">
                                            <x-icon name="hammer" class="h-3.5 w-3.5" />Buka pengerjaan
                                        </a>
                                    @else
                                        <span class="rounded-lg bg-canvas px-2.5 py-1.5 text-[11px] text-ink-400">Sesi dibuat saat mulai</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($otherServices->isNotEmpty())
                    <div class="border-t border-line bg-canvas/50 px-5 py-3 text-[11px] text-ink-500">
                        Layanan lain pada sepatu ini:
                        @foreach ($otherServices as $other)
                            <span class="ml-1 inline-flex items-center gap-1">{{ $other->service_name }} <x-badge :tone="$other->status_tone">{{ $other->status_label }}</x-badge></span>
                        @endforeach
                    </div>
                @endif

                @if ($passport)
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3 text-xs" x-data="timer(0, false)">
                        <span class="text-ink-500">
                            Care Passport <a href="{{ route('passports.show', $passport) }}" class="link font-mono">{{ $passport->passport_number }}</a>
                            · Dokumentasi after:
                            <span class="font-semibold {{ $afterOk ? 'text-olive-700' : 'text-warn-700' }}">{{ $afterOk ? 'lengkap' : 'belum lengkap' }}</span>
                        </span>
                        @if ($isInProgress && ! $afterOk)
                            <a href="{{ route('passports.show', $passport) }}#after" class="link-muted font-semibold">Lengkapi dokumentasi after</a>
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <div class="card">
                <x-empty-state icon="footprints" title="Belum ada sepatu" description="Pesanan ini tidak memiliki data sepatu." />
            </div>
        @endforelse
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 text-xs text-ink-500">
        <a href="{{ route('work.index') }}" class="link-muted inline-flex items-center gap-1.5 font-semibold"><x-icon name="arrow-left" class="h-3.5 w-3.5" />Kembali ke papan pengerjaan</a>
        <span>Timer dan pencatatan bahan dilakukan dari halaman pengerjaan tiap layanan.</span>
    </div>
@endsection

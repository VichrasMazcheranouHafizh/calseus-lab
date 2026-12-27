@extends('layouts.app')

@section('title', 'Pengerjaan ' . $service->service_name)

@section('content')
    @php
        $user = auth()->user();
        $shoe = $treatment->shoe;
        $customer = $order->customer;
        $isOrderInProgress = $order->status === \App\Models\Order::STATUS_IN_PROGRESS;
        $isCompleted = $treatment->isCompleted();
        $logs = $treatment->workLogs;
        $totalSeconds = $logs->sum(fn ($l) => $l->durationForDisplay());
        $requiredSteps = $treatment->completions->where('is_required', true);
        $checkedRequired = $requiredSteps->where('is_checked', true)->count();
        $checkedAll = $treatment->completions->where('is_checked', true)->count();
        $materialsCost = $treatment->materialUsages->sum('total_cost');
        $hasCompletedLog = $treatment->hasCompletedLog();
        $canStopRunning = $runningLog && ($user->isOwner() || $runningLog->operator_id === $user->id);
        $otherTimer = $myRunningLog && (! $runningLog || $myRunningLog->id !== $runningLog->id) ? $myRunningLog : null;
        $canComplete = $canEdit && ! $runningLog && $requiredSteps->every(fn ($c) => $c->is_checked) && $hasCompletedLog;
        $otherServices = $order->orderServices->filter(fn ($s) => $s->id !== $service->id && in_array($s->status, \App\Models\OrderService::INCLUDED_STATUSES, true));
    @endphp

    <x-page-header
        eyebrow="Pengerjaan layanan · {{ $service->service_name }}"
        :title="$service->service_name . ' · ' . $shoe->label()"
        :subtitle="($customer?->name ?? 'Pelanggan') . ' · Pesanan ' . $order->order_number . ' · ' . ($shoe->identityLine() ?: 'Identitas sepatu belum diisi')"
        :back="route('work.show', $order)"
        backLabel="Kembali ke pengerjaan pesanan"
    >
        <x-slot:actions>
            <x-badge :tone="$service->status_tone" class="!px-3 !py-1 !text-xs">{{ $service->status_label }}</x-badge>
            <x-badge :tone="$isCompleted ? 'olive' : ($isOrderInProgress ? 'info' : 'neutral')" class="!px-3 !py-1 !text-xs">{{ $isCompleted ? 'Layanan selesai' : 'Dalam pengerjaan' }}</x-badge>
            @if ($shoe->passport)
                <a href="{{ route('passports.show', $shoe->passport) }}" class="btn-secondary btn-sm h-[34px]"><x-icon name="book-open-check" class="h-3.5 w-3.5" />Care Passport</a>
            @endif
            <a href="{{ route('orders.show', $order) }}" class="btn-secondary btn-sm h-[34px]"><x-icon name="clipboard-list" class="h-3.5 w-3.5" />Detail pesanan</a>
        </x-slot:actions>
    </x-page-header>

    @if (! $isOrderInProgress)
        <div class="mb-5 rounded-2xl border border-warn-200 bg-warn-50 px-4 py-3.5 text-xs leading-relaxed text-warn-800 sm:px-5">
            Pesanan saat ini berstatus <span class="font-semibold">{{ $order->status_label }}</span>. Pengerjaan, timer, checklist, dan pencatatan bahan hanya dapat dilakukan saat pesanan berstatus <span class="font-semibold">Dikerjakan</span>.
            @if ($order->status === \App\Models\Order::STATUS_QUALITY_CONTROL)
                Bila hasil QC belum lulus, minta owner atau operator mengembalikan pesanan untuk perbaikan dari halaman pengerjaan.
            @endif
        </div>
    @elseif ($isCompleted)
        <div class="mb-5 rounded-2xl border border-olive-200 bg-olive-50 px-4 py-3.5 text-xs leading-relaxed text-olive-900 sm:px-5">
            Layanan ini telah ditandai selesai pada {{ format_datetime($treatment->finished_at) }} dengan durasi akhir {{ format_duration($treatment->duration_seconds) }}. Buka kembali layanan bila perlu perbaikan atau tambahan pengerjaan; riwayat waktu dan bahan tetap tersimpan.
        </div>
    @endif

    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Waktu kerja tercatat" :value="format_duration($totalSeconds)" icon="clock" :hint="$logs->count() . ' log waktu · ' . ($runningLog ? 'timer berjalan' : 'tidak ada timer berjalan')" :tone="$runningLog ? 'olive' : 'default'" />
        <x-stat label="SOP wajib" :value="$checkedRequired . ' / ' . $requiredSteps->count()" icon="list-checks" :tone="$requiredSteps->count() > 0 && $checkedRequired === $requiredSteps->count() ? 'olive' : 'default'" :hint="$checkedAll . ' dari ' . $treatment->completions->count() . ' langkah tercentang'" />
        <x-stat label="Pemakaian bahan" :value="rupiah($materialsCost)" icon="boxes" hint="Menjadi HPP bahan layanan ini" />
        <x-stat label="Nilai layanan" :value="rupiah($service->price)" icon="receipt-text" :hint="'Status layanan: ' . $service->status_label" />
    </div>

    @if ($otherTimer)
        <div class="mb-5 rounded-2xl border border-warn-200 bg-warn-50 px-4 py-3 text-xs leading-relaxed text-warn-800 sm:px-5">
            Anda masih memiliki timer berjalan pada layanan lain:
            <span class="font-semibold">{{ $otherTimer->treatment?->orderService?->service_name ?? 'Layanan' }}</span>
            (pesanan {{ $otherTimer->order?->order_number ?? '-' }}). Hentikan timer tersebut terlebih dahulu sebelum memulai timer baru atau mencatat log manual.
            @if ($otherTimer->treatment_record_id)
                <a href="{{ route('treatments.show', $otherTimer->treatment_record_id) }}" class="font-semibold underline underline-offset-2">Buka pengerjaan tersebut</a>.
            @endif
        </div>
    @endif

    <div class="grid gap-5 xl:grid-cols-[1.55fr_1fr]">
        <div class="space-y-5">
            {{-- Checklist SOP --}}
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Checklist SOP</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Checklist disalin dari template SOP layanan saat pengerjaan dimulai. Langkah wajib harus dicentang sebelum layanan dapat diselesaikan.</p>
                    </div>
                    <x-badge tone="beige">{{ $checkedAll }} / {{ $treatment->completions->count() }}</x-badge>
                </div>
                @if ($treatment->completions->isEmpty())
                    <div class="card-body">
                        <div class="rounded-xl border border-dashed border-line-strong px-4 py-6 text-center text-sm text-ink-500">
                            Belum ada langkah SOP untuk layanan ini. Operator tetap dapat mencatat waktu kerja, lalu menandai layanan selesai setelah ada log waktu.
                        </div>
                    </div>
                @else
                    <form method="POST" action="{{ route('treatments.checklist', $treatment) }}">
                        @csrf
                        @method('PUT')
                        <ul class="divide-y divide-line">
                            @foreach ($treatment->completions as $completion)
                                @php $disabled = ! $canEdit; @endphp
                                <li class="flex items-start gap-3 px-5 py-3.5 {{ $completion->is_checked ? 'bg-olive-50/40' : '' }}">
                                    <input id="completion_{{ $completion->id }}" type="checkbox" name="checked[]" value="{{ $completion->id }}" class="checkbox mt-0.5" @checked($completion->is_checked) @disabled($disabled)>
                                    <div class="min-w-0 flex-1">
                                        <label for="completion_{{ $completion->id }}" class="flex flex-wrap items-center gap-2 text-sm font-medium {{ $disabled ? 'text-ink-600' : 'cursor-pointer text-ink-900' }}">
                                            <span>{{ $completion->step_title }}</span>
                                            @if ($completion->is_required)
                                                <span class="rounded-md bg-warn-50 px-1.5 py-0.5 text-[10px] font-semibold text-warn-700">Wajib</span>
                                            @else
                                                <span class="rounded-md bg-sand px-1.5 py-0.5 text-[10px] font-semibold text-ink-500">Opsional</span>
                                            @endif
                                        </label>
                                        @if ($completion->step?->description)
                                            <p class="mt-1 text-xs leading-relaxed text-ink-500">{{ $completion->step->description }}</p>
                                        @endif
                                        @if ($completion->is_checked && $completion->checked_at)
                                            <p class="mt-1 text-[11px] text-olive-700">Dicentang {{ $completion->checker?->name ?? 'operator' }} · {{ format_datetime($completion->checked_at) }}</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        @if ($canEdit)
                            <div class="flex flex-col gap-2 border-t border-line px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-[11px] text-ink-500">Centang langkah yang sudah dikerjakan, lalu simpan checklist.</p>
                                <button type="submit" class="btn-secondary btn-sm"><x-icon name="save" class="h-3.5 w-3.5" />Simpan checklist</button>
                            </div>
                        @endif
                    </form>
                @endif
            </div>

            {{-- Log waktu kerja --}}
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Log waktu kerja</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Waktu pengerjaan dicatat melalui timer atau log manual. Total durasi menjadi dasar estimasi nilai tenaga kerja pemilik pada laporan.</p>
                    </div>
                    <span class="text-xs text-ink-500">{{ $logs->count() }} log · {{ format_duration($totalSeconds) }}</span>
                </div>
                @if ($logs->isEmpty())
                    <div class="card-body">
                        <div class="rounded-xl border border-dashed border-line-strong px-4 py-6 text-center text-sm text-ink-500">
                            Belum ada log waktu. Jalankan timer saat mulai mengerjakan layanan ini.
                        </div>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="table table-compact">
                            <thead>
                                <tr>
                                    <th>Mulai</th>
                                    <th>Selesai</th>
                                    <th class="text-right">Durasi</th>
                                    <th>Operator</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($logs as $log)
                                    @php $isRunning = $log->ended_at === null; @endphp
                                    <tr class="{{ $isRunning ? 'bg-olive-50/50' : '' }}">
                                        <td class="whitespace-nowrap text-xs text-ink-700">{{ format_datetime($log->started_at) }}</td>
                                        <td class="whitespace-nowrap text-xs text-ink-700">
                                            @if ($isRunning)
                                                <x-badge tone="olive">Sedang berjalan</x-badge>
                                            @else
                                                {{ format_datetime($log->ended_at) }}
                                            @endif
                                        </td>
                                        <td class="text-right font-medium tabular-nums {{ $isRunning ? 'text-olive-800' : 'text-ink-900' }}">{{ format_duration($log->durationForDisplay()) }}</td>
                                        <td class="text-xs text-ink-600">{{ $log->operator?->name ?? '—' }}</td>
                                        <td class="max-w-[220px] text-xs text-ink-500">
                                            @if ($log->notes)
                                                <span class="block">{{ $log->notes }}</span>
                                            @else
                                                <span class="text-ink-300">{{ $isRunning ? 'Timer aktif' : 'Timer' }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Riwayat bahan --}}
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Bahan yang digunakan</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Setiap pemakaian mengurangi stok dengan biaya rata-rata tertimbang saat bahan dipakai dan menjadi HPP bahan layanan ini.</p>
                    </div>
                    <span class="text-xs text-ink-500">{{ $treatment->materialUsages->count() }} pemakaian · {{ rupiah($materialsCost) }}</span>
                </div>
                @if ($treatment->materialUsages->isEmpty())
                    <div class="card-body">
                        <div class="rounded-xl border border-dashed border-line-strong px-4 py-6 text-center text-sm text-ink-500">
                            Belum ada bahan yang dicatat untuk pengerjaan ini.
                        </div>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="table table-compact">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Bahan</th>
                                    <th class="text-right">Jumlah</th>
                                    <th class="text-right">Biaya satuan</th>
                                    <th class="text-right">Total</th>
                                    <th>Dicatat oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($treatment->materialUsages->sortByDesc('used_at') as $usage)
                                    <tr>
                                        <td class="whitespace-nowrap text-xs text-ink-500">{{ format_datetime($usage->used_at) }}</td>
                                        <td>
                                            @if ($usage->material)
                                                <p class="font-medium text-ink-900">{{ $usage->material->name }}</p>
                                                <p class="font-mono text-[10px] text-ink-400">{{ $usage->material->code }}</p>
                                            @else
                                                <span class="text-ink-400">Bahan dihapus</span>
                                            @endif
                                            @if ($usage->notes)<p class="mt-0.5 text-[11px] text-ink-500">{{ $usage->notes }}</p>@endif
                                        </td>
                                        <td class="text-right whitespace-nowrap tabular-nums">{{ number_short((float) $usage->quantity, 3) }} {{ $usage->material?->unit }}</td>
                                        <td class="text-right tabular-nums">{{ rupiah($usage->unit_cost) }}</td>
                                        <td class="text-right font-medium tabular-nums">{{ rupiah($usage->total_cost) }}</td>
                                        <td class="text-xs text-ink-500">{{ $usage->recorder?->name ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-5">
            {{-- Timer --}}
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Timer kerja</h2>
                    @if ($runningLog)
                        <x-badge tone="olive">Berjalan</x-badge>
                    @else
                        <x-badge tone="neutral">Berhenti</x-badge>
                    @endif
                </div>
                <div class="card-body space-y-4" x-data="timer({{ $runningLog?->durationForDisplay() ?? 0 }}, {{ $runningLog ? 'true' : 'false' }})">
                    <div class="rounded-2xl bg-ink-950 px-4 py-5 text-center">
                        <p class="text-[10px] font-semibold tracking-[0.2em] text-ink-400 uppercase">Durasi timer</p>
                        <p class="mt-1.5 font-mono text-4xl font-bold tracking-tight text-paper tabular-nums" x-text="format()">{{ gmdate('H:i:s', $runningLog?->durationForDisplay() ?? 0) }}</p>
                        @if ($runningLog)
                            <p class="mt-2 text-[11px] text-ink-300">Dimulai {{ format_datetime($runningLog->started_at) }} oleh {{ $runningLog->operator?->name ?? '—' }}</p>
                        @else
                            <p class="mt-2 text-[11px] text-ink-300">Timer belum berjalan untuk layanan ini.</p>
                        @endif
                    </div>

                    @if ($runningLog)
                        @if ($canStopRunning)
                            <form method="POST" action="{{ route('work-logs.stop', $runningLog) }}">
                                @csrf
                                <button type="submit" class="btn-primary w-full"><x-icon name="square" class="h-4 w-4" />Hentikan timer &amp; simpan durasi</button>
                            </form>
                        @else
                            <p class="rounded-lg bg-canvas px-3 py-2 text-xs leading-relaxed text-ink-500">Timer sedang dijalankan oleh {{ $runningLog->operator?->name ?? 'operator lain' }}. Hanya operator tersebut atau owner yang dapat menghentikannya.</p>
                        @endif
                    @elseif ($isCompleted)
                        <p class="text-xs leading-relaxed text-ink-500">Layanan sudah selesai. Buka kembali layanan terlebih dahulu untuk menambah waktu kerja.</p>
                    @elseif ($otherTimer)
                        <p class="rounded-lg bg-warn-50 px-3 py-2 text-xs leading-relaxed text-warn-800">Hentikan timer Anda yang masih berjalan pada layanan lain sebelum memulai timer di sini.</p>
                    @elseif ($isOrderInProgress)
                        <form method="POST" action="{{ route('work-logs.start', $treatment) }}">
                            @csrf
                            <button type="submit" class="btn-primary w-full"><x-icon name="play" class="h-4 w-4" />Mulai timer sekarang</button>
                        </form>
                        <p class="text-[11px] leading-relaxed text-ink-500">Satu operator hanya dapat menjalankan satu timer pada satu waktu. Timer akan dicatat atas nama Anda.</p>
                    @endif
                </div>
            </div>

            {{-- Log manual --}}
            @if ($canEdit)
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Tambah log manual</h2>
                            <p class="mt-0.5 text-xs text-ink-500">Untuk pengerjaan yang tidak memakai timer. Minimal 1 menit, maksimal 12 jam per log, dan tidak boleh bertabrakan dengan log Anda yang lain.</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('work-logs.manual', $treatment) }}" class="card-body space-y-3">
                        @csrf
                        @if ($runningLog)
                            <p class="rounded-lg bg-warn-50 px-3 py-2 text-xs leading-relaxed text-warn-800">Hentikan timer berjalan terlebih dahulu untuk menambah log manual.</p>
                        @endif
                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2">
                            <div>
                                <label for="manual_started_at" class="label">Waktu mulai <span class="text-danger-600">*</span></label>
                                <input id="manual_started_at" name="started_at" type="datetime-local" value="{{ old('started_at', now()->subHour()->format('Y-m-d\TH:i')) }}" required class="input">
                            </div>
                            <div>
                                <label for="manual_ended_at" class="label">Waktu selesai <span class="text-danger-600">*</span></label>
                                <input id="manual_ended_at" name="ended_at" type="datetime-local" value="{{ old('ended_at', now()->format('Y-m-d\TH:i')) }}" required class="input">
                            </div>
                        </div>
                        <div>
                            <label for="manual_notes" class="label">Catatan pekerjaan</label>
                            <input id="manual_notes" name="notes" type="text" value="{{ old('notes') }}" maxlength="255" class="input" placeholder="Mis. pembersihan ulang midsole secara manual">
                        </div>
                        <p class="help-text">Waktu mengikuti zona Asia/Jakarta. Waktu selesai tidak boleh di masa depan.</p>
                        <button type="submit" class="btn-secondary w-full" @disabled($runningLog)><x-icon name="plus" class="h-4 w-4" />Simpan log waktu manual</button>
                    </form>
                </div>
            @endif

            {{-- Catat bahan --}}
            @if ($canEdit)
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Catat pemakaian bahan</h2>
                            <p class="mt-0.5 text-xs text-ink-500">Stok berkurang seketika. Bahan dengan stok tidak cukup akan ditolak sistem.</p>
                        </div>
                        <x-icon name="boxes" class="h-4 w-4 text-ink-400" />
                    </div>
                    <form method="POST" action="{{ route('treatments.materials.store', $treatment) }}" class="card-body space-y-3">
                        @csrf
                        <div>
                            <label for="material_id" class="label">Bahan <span class="text-danger-600">*</span></label>
                            <select id="material_id" name="material_id" required class="select @error('material_id') input-invalid @enderror">
                                <option value="">— Pilih bahan —</option>
                                @foreach ($materials as $material)
                                    <option value="{{ $material->id }}" data-stock="{{ $material->stock }}" data-unit="{{ $material->unit }}" @selected((string) old('material_id') === (string) $material->id)>{{ $material->name }} — stok {{ number_short((float) $material->stock, 3) }} {{ $material->unit }}</option>
                                @endforeach
                            </select>
                            @if ($materials->isEmpty())
                                <p class="help-text">Belum ada bahan aktif. Owner atau staf keuangan dapat menambahkan bahan di menu Bahan &amp; Stok.</p>
                            @endif
                            @error('material_id')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2">
                            <div>
                                <label for="material_quantity" class="label">Jumlah <span class="text-danger-600">*</span></label>
                                <input id="material_quantity" name="quantity" type="number" min="0.001" step="0.001" value="{{ old('quantity') }}" required class="input @error('quantity') input-invalid @enderror" placeholder="Mis. 30">
                                @error('quantity')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="material_notes" class="label">Catatan</label>
                                <input id="material_notes" name="notes" type="text" value="{{ old('notes') }}" maxlength="255" class="input" placeholder="Opsional">
                            </div>
                        </div>
                        <p class="help-text">Biaya pemakaian dihitung otomatis dari biaya rata-rata tertimbang bahan saat dicatat.</p>
                        <button type="submit" class="btn-secondary w-full" @disabled($materials->isEmpty())><x-icon name="plus" class="h-4 w-4" />Catat pemakaian bahan</button>
                    </form>
                </div>
            @endif

            {{-- Selesaikan layanan --}}
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Status layanan</h2>
                    <x-badge :tone="$isCompleted ? 'olive' : 'info'">{{ $isCompleted ? 'Selesai' : 'Dikerjakan' }}</x-badge>
                </div>
                <div class="card-body space-y-3">
                    <ul class="space-y-2 text-xs">
                        <li class="flex items-center gap-2 {{ $requiredSteps->every(fn ($c) => $c->is_checked) ? 'text-olive-700' : 'text-ink-500' }}">
                            <x-icon :name="$requiredSteps->every(fn ($c) => $c->is_checked) ? 'circle-check' : 'circle-dashed'" class="h-4 w-4 shrink-0" />
                            Semua langkah SOP wajib tercentang ({{ $checkedRequired }}/{{ $requiredSteps->count() }})
                        </li>
                        <li class="flex items-center gap-2 {{ $hasCompletedLog ? 'text-olive-700' : 'text-ink-500' }}">
                            <x-icon :name="$hasCompletedLog ? 'circle-check' : 'circle-dashed'" class="h-4 w-4 shrink-0" />
                            Ada log waktu kerja yang selesai ({{ $logs->whereNotNull('ended_at')->count() }} log)
                        </li>
                        <li class="flex items-center gap-2 {{ ! $runningLog ? 'text-olive-700' : 'text-ink-500' }}">
                            <x-icon :name="! $runningLog ? 'circle-check' : 'circle-dashed'" class="h-4 w-4 shrink-0" />
                            Tidak ada timer berjalan pada layanan ini
                        </li>
                    </ul>
                    @if ($isCompleted)
                        @if ($isOrderInProgress)
                            <form method="POST" action="{{ route('treatments.reopen', $treatment) }}" x-confirm="'Buka kembali layanan ini untuk pengerjaan ulang? Status layanan kembali menjadi Dikerjakan.'">
                                @csrf
                                <button type="submit" class="btn-secondary w-full"><x-icon name="rotate-ccw" class="h-4 w-4" />Buka kembali layanan</button>
                            </form>
                        @else
                            <p class="text-[11px] leading-relaxed text-ink-500">Layanan hanya dapat dibuka kembali saat pesanan berstatus Dikerjakan.</p>
                        @endif
                    @elseif ($canEdit)
                        <form method="POST" action="{{ route('treatments.complete', $treatment) }}" x-confirm="'Tandai layanan {{ $service->service_name }} selesai dikerjakan? Pastikan hasil sudah sesuai standar.'">
                            @csrf
                            <button type="submit" class="btn-primary w-full {{ $canComplete ? '' : 'opacity-60' }}"><x-icon name="check-check" class="h-4 w-4" />Tandai layanan selesai</button>
                        </form>
                        <p class="text-[11px] leading-relaxed text-ink-500">@if ($canComplete) Semua syarat terpenuhi. Setelah selesai, layanan tetap dapat dibuka kembali selama pesanan masih Dikerjakan. @else Lengkapi syarat di atas terlebih dahulu; sistem akan menolak bila belum terpenuhi. @endif</p>
                    @endif
                </div>
            </div>

            @if ($otherServices->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Layanan lain di pesanan</h2></div>
                    <ul class="divide-y divide-line">
                        @foreach ($otherServices as $other)
                            @php $otherTr = $other->treatmentRecord; @endphp
                            <li class="flex items-center justify-between gap-2 px-5 py-2.5 text-xs">
                                <span class="min-w-0">
                                    <span class="font-medium text-ink-900">{{ $other->service_name }}</span>
                                    <span class="block text-[11px] text-ink-400">{{ $other->shoe ? 'Sepatu #' . $other->shoe->shoe_number : '' }} · {{ $other->status_label }}</span>
                                </span>
                                @if ($otherTr)
                                    <a href="{{ route('treatments.show', $otherTr) }}" class="link-muted shrink-0 font-semibold">Buka</a>
                                @else
                                    <span class="shrink-0 text-ink-300">Belum ada sesi</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
@endsection

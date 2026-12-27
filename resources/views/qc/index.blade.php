@extends('layouts.app')

@section('title', 'Quality Control')

@section('content')
    @php
        $checkFields = \App\Models\QualityCheck::CHECK_FIELDS;
        $includedStatuses = \App\Models\OrderService::INCLUDED_STATUSES;
    @endphp

    <x-page-header
        eyebrow="Pengerjaan"
        title="Quality Control"
        subtitle="Periksa hasil pengerjaan tiap sepatu sebelum diserahkan ke pelanggan. Semua butir harus lulus agar sepatu dinyatakan lulus QC. Bila seluruh sepatu relevan lulus, pesanan otomatis siap diambil."
    >
        <x-slot:actions>
            <a href="{{ route('work.index', ['tab' => 'quality_control']) }}" class="btn-secondary"><x-icon name="hammer" class="h-4 w-4" />Papan pengerjaan</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 grid gap-4 sm:grid-cols-3">
        <x-stat label="Pesanan menunggu QC" :value="$orders->total() . ' pesanan'" icon="shield-check" :tone="$orders->total() > 0 ? 'warning' : 'olive'" hint="Diperiksa dari pengajuan terlama" />
        <x-stat label="Sepatu perlu diperiksa" :value="number_format($orders->getCollection()->sum(fn ($o) => $o->shoes->count()), 0, ',', '.') . ' sepatu'" icon="footprints" hint="Termasuk yang sudah lulus QC" />
        <x-stat label="Baru siap diambil" :value="$recentReady->count() . ' pesanan'" icon="package-check" tone="olive" hint="6 pesanan terbaru yang lulus QC" />
    </div>

    <div class="grid gap-5 xl:grid-cols-[1.65fr_1fr]">
        <div class="space-y-5">
            @if ($orders->isEmpty())
                <div class="card">
                    <x-empty-state icon="shield-check" title="Tidak ada pesanan menunggu QC" description="Pesanan muncul di sini setelah operator mengajukan pengerjaan selesai ke Quality Control.">
                        <x-slot:action><a href="{{ route('work.index') }}" class="btn-secondary btn-sm"><x-icon name="hammer" class="h-3.5 w-3.5" />Buka papan pengerjaan</a></x-slot:action>
                    </x-empty-state>
                </div>
            @else
                @foreach ($orders as $order)
                    @php
                        $relevantShoes = $order->shoes->filter(fn ($shoe) => $shoe->orderServices->whereIn('status', $includedStatuses)->isNotEmpty());
                    @endphp
                    <div class="card overflow-hidden">
                        <div class="card-header items-start">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('orders.show', $order) }}" class="link font-mono text-sm font-semibold">{{ $order->order_number }}</a>
                                    <x-badge :tone="$order->status_tone">{{ $order->status_label }}</x-badge>
                                </div>
                                <p class="mt-1 text-sm text-ink-800">{{ $order->customer?->name ?? 'Pelanggan dihapus' }} <span class="text-xs text-ink-400">· {{ $order->customer?->customer_code }} · {{ $order->customer?->whatsapp }}</span></p>
                                <p class="mt-1 text-[11px] text-ink-500">Diajukan ke QC {{ format_datetime($order->submitted_to_qc_at) }} · {{ $relevantShoes->count() }} sepatu diperiksa</p>
                            </div>
                            <a href="{{ route('work.show', $order) }}" class="btn-secondary btn-sm shrink-0"><x-icon name="hammer" class="h-3.5 w-3.5" />Pengerjaan</a>
                        </div>

                        @if ($relevantShoes->isEmpty())
                            <div class="card-body text-sm text-ink-500">Tidak ada sepatu dengan layanan disetujui pada pesanan ini.</div>
                        @else
                            <ul class="divide-y divide-line">
                                @foreach ($relevantShoes as $shoe)
                                    @php
                                        $passport = $shoe->passport;
                                        $latestCheck = $passport?->qualityChecks?->first();
                                        $shoeServices = $shoe->orderServices->whereIn('status', $includedStatuses);
                                    @endphp
                                    <li class="px-5 py-4" id="shoe-{{ $shoe->id }}">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <h3 class="text-sm font-semibold text-ink-900">{{ $shoe->label() }}</h3>
                                                    @if ($passport)
                                                        <x-badge :tone="$passport->qc_tone">{{ $passport->qc_label }}</x-badge>
                                                        <a href="{{ route('passports.show', $passport) }}" class="link-muted text-[11px] font-semibold">{{ $passport->passport_number }}</a>
                                                    @else
                                                        <x-badge tone="neutral">Belum ada passport</x-badge>
                                                    @endif
                                                </div>
                                                <p class="mt-0.5 text-xs text-ink-500">{{ $shoe->identityLine() ?: 'Identitas detail belum diisi' }}</p>
                                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                                    @foreach ($shoeServices as $svc)
                                                        @php $tr = $svc->treatmentRecord; @endphp
                                                        <span class="inline-flex items-center gap-1 rounded-lg border border-line bg-canvas/60 px-2 py-0.5 text-[11px] text-ink-600">
                                                            {{ $svc->service_name }}
                                                            @if ($tr?->isCompleted())
                                                                <x-icon name="circle-check" class="h-3 w-3 text-olive-700" />
                                                            @else
                                                                <span class="text-warn-700">belum selesai</span>
                                                            @endif
                                                        </span>
                                                    @endforeach
                                                </div>
                                            </div>
                                            @if ($passport)
                                                <a href="{{ route('passports.show', $passport) }}" class="btn-ghost btn-sm shrink-0"><x-icon name="book-open-check" class="h-3.5 w-3.5" />Lihat passport</a>
                                            @endif
                                        </div>

                                        @if (! $passport)
                                            <p class="mt-3 rounded-lg bg-warn-50 px-3 py-2 text-xs leading-relaxed text-warn-800">Care Passport tidak ditemukan untuk sepatu ini. Hubungi owner untuk memeriksa data.</p>
                                        @else
                                            @if ($latestCheck)
                                                <details class="mt-3 rounded-xl border border-line bg-canvas/50 px-3.5 py-2.5">
                                                    <summary class="cursor-pointer text-xs font-semibold text-ink-700">
                                                        Pemeriksaan terakhir: {{ $latestCheck->passed ? 'Lulus' : 'Belum lulus' }} · {{ format_datetime($latestCheck->checked_at) }} · {{ $latestCheck->checker?->name ?? '—' }}
                                                    </summary>
                                                    <div class="mt-2.5 flex flex-wrap gap-x-4 gap-y-1.5 text-[11px]">
                                                        @foreach ($checkFields as $field => $label)
                                                            <span class="inline-flex items-center gap-1 {{ $latestCheck->{$field} ? 'text-olive-700' : 'text-danger-700' }}">
                                                                <x-icon :name="$latestCheck->{$field} ? 'circle-check' : 'circle-x'" class="h-3.5 w-3.5" />{{ $label }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                    @if ($latestCheck->notes)<p class="mt-2 border-t border-line pt-2 text-xs leading-relaxed text-ink-600">{{ $latestCheck->notes }}</p>@endif
                                                </details>
                                            @endif

                                            <form method="POST" action="{{ route('qc.record', $passport) }}" class="mt-3 rounded-xl border border-line p-3.5"
                                                  x-data="{ count: 0 }">
                                                @csrf
                                                <p class="text-xs font-semibold text-ink-900">Catat hasil pemeriksaan QC</p>
                                                <p class="mt-0.5 text-[11px] leading-relaxed text-ink-500">Centang butir yang lulus. Bila ada satu saja yang belum dicentang, hasil QC dinyatakan belum lulus dan catatan wajib diisi. Pesanan tetap di tahap QC dan dapat dikembalikan untuk pengerjaan ulang.</p>
                                                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                                    @foreach ($checkFields as $field => $label)
                                                        <label class="flex items-start gap-2 rounded-lg border border-line bg-canvas/40 px-3 py-2 text-xs text-ink-700 transition hover:border-line-strong">
                                                            <input type="hidden" name="{{ $field }}" value="0">
                                                            <input type="checkbox" name="{{ $field }}" value="1" class="checkbox mt-0.5" x-on:change="count = $el.form.querySelectorAll('input[type=checkbox]:checked').length" @checked(old($field) == '1')>
                                                            <span>{{ $label }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                                <div class="mt-3">
                                                    <label for="qc_notes_{{ $passport->id }}" class="label">Catatan QC <span class="text-ink-400">(wajib bila ada butir belum lulus)</span></label>
                                                    <textarea id="qc_notes_{{ $passport->id }}" name="notes" rows="2" maxlength="2000" class="textarea" placeholder="Mis. bagian tepi sol masih perlu finishing ulang">{{ old('notes') }}</textarea>
                                                </div>
                                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                                    <p class="text-[11px] text-ink-500">Butir lulus: <span class="font-semibold text-ink-800 tabular-nums" x-text="count">{{ count(array_filter($checkFields, fn ($l, $f) => old($f) == '1', ARRAY_FILTER_USE_BOTH)) }}</span> / {{ count($checkFields) }}</p>
                                                    <button type="submit" class="btn-primary btn-sm"><x-icon name="shield-check" class="h-3.5 w-3.5" />Simpan hasil QC</button>
                                                </div>
                                            </form>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
                <div class="card">
                    @include('partials.pagination', ['paginator' => $orders])
                </div>
            @endif
        </div>

        <div class="space-y-5">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Panduan pemeriksaan</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Standar QC Calseus Lab</p>
                    </div>
                    <x-icon name="clipboard-check" class="h-4 w-4 text-ink-400" />
                </div>
                <div class="card-body">
                    <ul class="space-y-2.5 text-xs leading-relaxed text-ink-600">
                        @foreach ($checkFields as $label)
                            <li class="flex items-start gap-2">
                                <x-icon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-olive-700" />
                                <span>{{ $label }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-4 rounded-xl bg-canvas px-3.5 py-3 text-[11px] leading-relaxed text-ink-500">
                        Hasil QC dapat dicatat lebih dari sekali. Cukup satu butir yang belum lulus membuat passport berstatus <span class="font-semibold text-ink-700">Belum lulus QC</span>. Setelah semua butir lulus, status passport menjadi <span class="font-semibold text-olive-700">Lulus QC</span>. Bila seluruh sepatu relevan sudah lulus, pesanan otomatis menjadi <span class="font-semibold text-ink-700">Siap Diambil</span>.
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Baru siap diambil</h2>
                    <span class="text-xs text-ink-500">{{ $recentReady->count() }} pesanan</span>
                </div>
                @if ($recentReady->isEmpty())
                    <x-empty-state icon="package-check" title="Belum ada yang siap diambil" description="Pesanan yang seluruh QC-nya lulus akan muncul di sini." />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($recentReady as $ready)
                            <li class="px-5 py-3">
                                <div class="flex items-center justify-between gap-2">
                                    <a href="{{ route('orders.show', $ready) }}" class="link font-mono text-xs font-semibold">{{ $ready->order_number }}</a>
                                    <span class="text-[11px] text-ink-400">{{ format_datetime($ready->ready_at) }}</span>
                                </div>
                                <p class="mt-1 text-xs text-ink-700">{{ $ready->customer?->name ?? 'Pelanggan dihapus' }}</p>
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    @foreach ($ready->shoes as $shoe)
                                        @if ($shoe->passport)
                                            <a href="{{ route('passports.show', $shoe->passport) }}" class="rounded-md bg-olive-50 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-olive-800">{{ $shoe->passport->passport_number }}</a>
                                        @endif
                                    @endforeach
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
@endsection

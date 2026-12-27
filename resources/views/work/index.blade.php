@extends('layouts.app')

@section('title', 'Papan Pengerjaan')

@section('content')
    @php
        $tabs = [
            'approved' => ['label' => 'Disetujui', 'hint' => 'Siap mulai dikerjakan'],
            'in_progress' => ['label' => 'Dikerjakan', 'hint' => 'Sedang dalam pengerjaan'],
            'quality_control' => ['label' => 'Quality Control', 'hint' => 'Menunggu pemeriksaan QC'],
            'recent' => ['label' => 'Selesai 14 hari', 'hint' => 'Pesanan selesai terbaru'],
        ];
    @endphp

    <x-page-header
        eyebrow="Pengerjaan"
        title="Papan pengerjaan"
        subtitle="Antrean pesanan yang sudah disetujui pelanggan hingga selesai. Mulai pengerjaan, jalankan timer layanan, catat pemakaian bahan, lalu ajukan ke Quality Control."
    >
        <x-slot:actions>
            <a href="{{ route('sop.index') }}" class="btn-secondary"><x-icon name="list-checks" class="h-4 w-4" />Template SOP</a>
            <a href="{{ route('qc.index') }}" class="btn-secondary"><x-icon name="shield-check" class="h-4 w-4" />Quality Control</a>
        </x-slot:actions>
    </x-page-header>

    @if ($myRunningLog)
        <div class="mb-5 rounded-2xl border border-olive-200 bg-olive-50 px-4 py-3.5 sm:px-5" x-data="timer({{ $myRunningLog->durationForDisplay() }}, true)">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-olive-700 text-paper">
                        <x-icon name="timer" class="h-4 w-4" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-olive-900">Timer Anda sedang berjalan</p>
                        <p class="mt-0.5 truncate text-xs text-olive-800">
                            {{ $myRunningLog->treatment?->orderService?->service_name ?? 'Layanan' }} · Pesanan
                            <a href="{{ $myRunningLog->order ? route('orders.show', $myRunningLog->order) : '#' }}" class="font-mono font-semibold underline decoration-olive-300 underline-offset-2">{{ $myRunningLog->order?->order_number ?? '-' }}</a>
                            · mulai {{ format_datetime($myRunningLog->started_at) }}
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-lg bg-white/70 px-3 py-1.5 font-mono text-lg font-bold text-olive-900 tabular-nums" x-text="format()">{{ gmdate('H:i:s', $myRunningLog->durationForDisplay()) }}</span>
                    @if ($myRunningLog->treatment_record_id)
                        <a href="{{ route('treatments.show', $myRunningLog->treatment_record_id) }}" class="btn-secondary btn-sm">Buka pengerjaan</a>
                    @endif
                    <form method="POST" action="{{ route('work-logs.stop', $myRunningLog) }}">
                        @csrf
                        <button type="submit" class="btn-primary btn-sm"><x-icon name="square" class="h-3.5 w-3.5" />Hentikan timer</button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Tahap pengerjaan">
            @foreach ($tabs as $key => $meta)
                <a href="{{ route('work.index', array_filter(['tab' => $key, 'q' => $search !== '' ? $search : null])) }}"
                   role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                   class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $tab === $key ? 'border-ink-900 bg-ink-900 text-paper' : 'border-line bg-paper text-ink-600 hover:border-line-strong hover:text-ink-900' }}">
                    {{ $meta['label'] }}
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] tabular-nums {{ $tab === $key ? 'bg-white/15 text-paper' : 'bg-sand text-ink-600' }}">{{ $counts[$key] ?? 0 }}</span>
                </a>
            @endforeach
        </div>
        <form method="GET" action="{{ route('work.index') }}" class="flex items-end gap-2">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="min-w-0 flex-1 sm:w-64">
                <label for="work-search" class="sr-only">Cari pesanan atau pelanggan</label>
                <input id="work-search" name="q" type="search" value="{{ $search }}" placeholder="Cari no. pesanan atau pelanggan" class="input h-[38px] py-1.5 text-[13px]">
            </div>
            <button type="submit" class="btn-secondary h-[38px]"><x-icon name="search" class="h-3.5 w-3.5" />Cari</button>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <div>
                <h2 class="card-title">{{ $tabs[$tab]['label'] }}</h2>
                <p class="mt-0.5 text-xs text-ink-500">{{ $tabs[$tab]['hint'] }} · urutan pengerjaan terlama di atas</p>
            </div>
            <span class="text-xs text-ink-500">{{ $orders->total() }} pesanan</span>
        </div>

        @if ($orders->isEmpty())
            <x-empty-state icon="hammer" :title="$search !== '' ? 'Tidak ada pesanan yang cocok' : 'Tidak ada pesanan pada tahap ini'" :description="$search !== '' ? 'Coba kata kunci lain atau hapus filter pencarian.' : 'Pesanan akan muncul di sini setelah pelanggan menyetujui rekomendasi layanan.'">
                @if ($search !== '')
                    <x-slot:action><a href="{{ route('work.index', ['tab' => $tab]) }}" class="btn-secondary btn-sm">Hapus pencarian</a></x-slot:action>
                @endif
            </x-empty-state>
        @else
            <ul class="divide-y divide-line">
                @foreach ($orders as $order)
                    @php
                        $includedServices = $order->shoes->flatMap->orderServices->whereIn('status', \App\Models\OrderService::INCLUDED_STATUSES);
                        $totalIncluded = $includedServices->count();
                        $totalDone = $includedServices->filter(fn ($s) => $s->treatmentRecord?->isCompleted())->count();
                        $pct = $totalIncluded > 0 ? (int) round($totalDone / $totalIncluded * 100) : 0;
                    @endphp
                    <li class="px-5 py-4">
                        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('orders.show', $order) }}" class="link font-mono text-sm font-semibold">{{ $order->order_number }}</a>
                                    <x-badge :tone="$order->status_tone">{{ $order->status_label }}</x-badge>
                                    @if ($order->estimated_completion_date)
                                        <span class="inline-flex items-center gap-1 text-[11px] text-ink-500"><x-icon name="calendar-clock" class="h-3 w-3" />Estimasi {{ format_date($order->estimated_completion_date) }}</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm text-ink-800">{{ $order->customer?->name ?? 'Pelanggan dihapus' }} <span class="text-xs text-ink-400">· {{ $order->customer?->customer_code }} · {{ $order->customer?->whatsapp }}</span></p>
                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    @foreach ($order->shoes as $shoe)
                                        @php
                                            $shoeIncluded = $shoe->orderServices->whereIn('status', \App\Models\OrderService::INCLUDED_STATUSES);
                                            $shoeDone = $shoeIncluded->filter(fn ($s) => $s->treatmentRecord?->isCompleted())->count();
                                            $passport = $shoe->passport;
                                        @endphp
                                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-canvas/60 px-2 py-1 text-[11px] text-ink-600">
                                            <x-icon name="footprints" class="h-3 w-3 text-ink-400" />
                                            {{ $shoe->label() }}
                                            @if ($shoeIncluded->isNotEmpty())
                                                <span class="font-semibold text-ink-800 tabular-nums">{{ $shoeDone }}/{{ $shoeIncluded->count() }}</span>
                                            @endif
                                            @if ($passport && $passport->qc_status !== \App\Models\CarePassport::QC_PENDING)
                                                <span class="h-1.5 w-1.5 rounded-full {{ $passport->qc_status === \App\Models\CarePassport::QC_PASSED ? 'bg-olive-600' : 'bg-danger-500' }}"></span>
                                            @endif
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                            <div class="flex shrink-0 flex-col items-stretch gap-2 sm:flex-row sm:items-center lg:w-[330px]">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between text-[11px] text-ink-500">
                                        <span>Layanan selesai</span>
                                        <span class="font-semibold text-ink-800 tabular-nums">{{ $totalDone }}/{{ $totalIncluded }} · {{ $pct }}%</span>
                                    </div>
                                    <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-sand">
                                        <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-olive-600' : 'bg-ink-800' }}" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <p class="mt-1 text-[11px] text-ink-400">
                                        @if ($tab === 'recent')
                                            Selesai {{ format_datetime($order->completed_at) }}
                                        @elseif ($order->started_at)
                                            Mulai {{ format_datetime($order->started_at) }}
                                        @elseif ($order->approved_at)
                                            Disetujui {{ format_datetime($order->approved_at) }}
                                        @else
                                            {{ $order->shoes_count }} sepatu
                                        @endif
                                    </p>
                                </div>
                                <a href="{{ route('work.show', $order) }}" class="btn-primary btn-sm shrink-0">
                                    <x-icon name="hammer" class="h-3.5 w-3.5" />{{ $tab === 'recent' ? 'Lihat pengerjaan' : ($tab === 'approved' ? 'Mulai / lihat' : 'Buka pengerjaan') }}
                                </a>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
            @include('partials.pagination', ['paginator' => $orders])
        @endif
    </div>
@endsection

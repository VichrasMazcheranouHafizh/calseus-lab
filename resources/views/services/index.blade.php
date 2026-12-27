@extends('layouts.app')

@section('title', 'Katalog Layanan')

@section('content')
    <x-page-header
        eyebrow="Layanan"
        title="Katalog layanan"
        subtitle="Daftar layanan Calseus Lab beserta rentang harga, estimasi pengerjaan, dan ringkasan SOP. Harga yang sudah disetujui pelanggan terkunci pada pesanan dan tidak berubah saat katalog diperbarui."
    >
        <x-slot:actions>
            @if ($canManage)
                <a href="{{ route('services.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Tambah layanan</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('services.index') }}" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
            <div>
                <label for="category" class="label">Kategori</label>
                <select id="category" name="category" class="select">
                    <option value="">Semua kategori</option>
                    @foreach (\App\Models\Service::CATEGORIES as $key => $label)
                        <option value="{{ $key }}" @selected($filters['category'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="select">
                    <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option>
                    <option value="all" @selected($filters['status'] === 'all')>Semua</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-secondary h-[38px]"><x-icon name="filter" class="h-3.5 w-3.5" />Terapkan</button>
                @if ($filters['category'] !== '' || $filters['status'] !== 'active')
                    <a href="{{ route('services.index') }}" class="btn-ghost btn-sm h-[38px]">Reset</a>
                @endif
            </div>
        </form>
    </div>

    @if ($services->isEmpty())
        <div class="card">
            <x-empty-state icon="sparkles" title="Belum ada layanan" description="Belum ada layanan yang cocok dengan filter yang dipilih." />
        </div>
    @else
        <div class="grid gap-5 lg:grid-cols-2">
            @foreach ($services as $service)
                @php $template = $service->sopTemplate; $stepCount = $template?->steps->count() ?? 0; @endphp
                <div class="card flex flex-col">
                    <div class="card-header items-start">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="card-title">{{ $service->name }}</h2>
                                <span class="rounded-md bg-sand px-1.5 py-0.5 font-mono text-[10px] font-semibold text-ink-600">{{ $service->code }}</span>
                            </div>
                            <p class="mt-1 text-xs text-ink-500">{{ $service->categoryLabel() }} · Estimasi {{ $service->estimatedLabel() }}</p>
                        </div>
                        <x-badge :tone="$service->is_active ? 'olive' : 'neutral'">{{ $service->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                    </div>
                    <div class="card-body flex-1 space-y-4">
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-semibold tracking-wide text-ink-400 uppercase">Rentang harga</p>
                                <p class="mt-0.5 font-display text-3xl leading-none text-ink-950">{{ $service->priceLabel() }}</p>
                            </div>
                            <div class="text-right text-xs text-ink-500">
                                <p>{{ $service->price_histories_count ?? 0 }} perubahan harga tercatat</p>
                                <p class="mt-0.5">Urutan tampil #{{ $service->sort_order }}</p>
                            </div>
                        </div>
                        @if ($service->description)
                            <p class="text-sm leading-relaxed text-ink-600">{{ $service->description }}</p>
                        @endif
                        <div class="rounded-xl border border-line bg-canvas/60 px-3.5 py-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-ink-800">Template SOP</span>
                                <span class="text-ink-500">{{ $template ? ($stepCount . ' langkah') : 'Belum ada template' }}</span>
                            </div>
                            @if ($template && $stepCount > 0)
                                <ol class="mt-2 space-y-1 text-ink-600">
                                    @foreach ($template->steps->take(4) as $step)
                                        <li class="flex items-start gap-2"><span class="text-ink-400">{{ $loop->iteration }}.</span><span>{{ $step->title }}@if ($step->is_required)<span class="ml-1 text-[10px] font-semibold text-warn-700">wajib</span>@endif</span></li>
                                    @endforeach
                                    @if ($stepCount > 4)<li class="pl-5 text-ink-400">+{{ $stepCount - 4 }} langkah lain</li>@endif
                                </ol>
                            @else
                                <p class="mt-1 text-ink-500">Belum ada langkah SOP. Operator tetap dapat mencatat waktu kerja tanpa checklist.</p>
                            @endif
                        </div>
                    </div>
                    @if ($canManage)
                        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line px-5 py-3.5">
                            @if ($template)
                                <a href="{{ route('sop.edit', $template) }}" class="btn-ghost btn-sm"><x-icon name="list-checks" class="h-3.5 w-3.5" />Atur SOP</a>
                            @endif
                            <form method="POST" action="{{ route('services.toggle', $service) }}">
                                @csrf
                                <button type="submit" class="btn-ghost btn-sm"><x-icon :name="$service->is_active ? 'eye-off' : 'eye'" class="h-3.5 w-3.5" />{{ $service->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                            <a href="{{ route('services.edit', $service) }}" class="btn-secondary btn-sm"><x-icon name="pencil" class="h-3.5 w-3.5" />Ubah</a>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
@endsection

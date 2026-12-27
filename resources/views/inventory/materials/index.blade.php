@extends('layouts.app')

@section('title', 'Bahan & Stok')

@section('content')
    @php $canManage = auth()->user()->hasAnyRole(['owner', 'finance']); @endphp
    <x-page-header
        eyebrow="Persediaan"
        title="Bahan & Stok"
        subtitle="Persediaan bahan habis pakai dengan metode biaya rata-rata tertimbang. Harga pokok pemakaian mengikuti rata-rata saat bahan dipakai."
    >
        <x-slot:actions>
            @if ($canManage)
                <a href="{{ route('inventory.movements') }}" class="btn-secondary"><x-icon name="arrow-left-right" class="h-4 w-4" />Mutasi stok</a>
                <a href="{{ route('suppliers.index') }}" class="btn-secondary"><x-icon name="truck" class="h-4 w-4" />Pemasok</a>
                <a href="{{ route('materials.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Tambah bahan</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Jenis bahan aktif" :value="number_format($summary['total_items'], 0, ',', '.')" icon="boxes" />
        <x-stat label="Nilai persediaan" :value="rupiah($summary['total_value'])" icon="landmark" hint="Stok × rata-rata biaya tertimbang" />
        <x-stat label="Stok menipis" :value="number_format($summary['low_stock'], 0, ',', '.')" icon="triangle-alert" :tone="$summary['low_stock'] > 0 ? 'warning' : 'default'" hint="Stok ≤ minimum" />
        <x-stat label="Stok habis" :value="number_format($summary['stockout'], 0, ',', '.')" icon="package-x" :tone="$summary['stockout'] > 0 ? 'danger' : 'default'" />
    </div>

    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('materials.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_auto_auto]">
            <div>
                <label for="q" class="label">Cari</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Nama atau kode bahan" class="input">
            </div>
            <div>
                <label for="category" class="label">Kategori</label>
                <select id="category" name="category" class="select">
                    <option value="">Semua kategori</option>
                    @foreach (\App\Models\Material::CATEGORIES as $key => $label)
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
            <div class="flex items-end pb-2.5">
                <label class="flex items-center gap-2 text-sm text-ink-700">
                    <input type="checkbox" name="low" value="1" class="checkbox" @checked($filters['low'])> Hanya stok menipis
                </label>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-secondary h-[38px]"><x-icon name="filter" class="h-3.5 w-3.5" />Terapkan</button>
                @if ($filters['q'] !== '' || $filters['category'] !== '' || $filters['status'] !== 'active' || $filters['low'])
                    <a href="{{ route('materials.index') }}" class="btn-ghost btn-sm h-[38px]">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <h2 class="card-title">Daftar bahan</h2>
            <span class="text-xs text-ink-500">{{ $materials->total() }} bahan</span>
        </div>
        @if ($materials->isEmpty())
            <x-empty-state icon="boxes" title="Belum ada bahan" description="Ubah filter atau tambahkan bahan baru ke persediaan.">
                <x-slot:action>
                    @if ($canManage)
                        <a href="{{ route('materials.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="h-3.5 w-3.5" />Tambah bahan</a>
                    @endif
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama bahan</th>
                            <th>Kategori</th>
                            <th class="text-right">Stok</th>
                            <th class="text-right">Min.</th>
                            <th class="text-right">Rata-rata biaya</th>
                            <th class="text-right">Nilai stok</th>
                            <th>Pemasok</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($materials as $material)
                            @php $low = $material->isLowStock(); $out = (float) $material->stock <= 0; @endphp
                            <tr>
                                <td class="font-mono text-xs text-ink-500">{{ $material->code }}</td>
                                <td>
                                    <a href="{{ route('materials.show', $material) }}" class="link">{{ $material->name }}</a>
                                    @if ($low)
                                        <x-badge :tone="$out ? 'danger' : 'warning'" class="ml-1.5">{{ $out ? 'Habis' : 'Menipis' }}</x-badge>
                                    @endif
                                </td>
                                <td class="text-xs text-ink-600">{{ $material->categoryLabel() }}</td>
                                <td class="text-right font-medium tabular-nums {{ $low ? 'text-warn-700' : 'text-ink-900' }}">{{ number_short((float) $material->stock, 3) }} {{ $material->unit }}</td>
                                <td class="text-right text-xs text-ink-500 tabular-nums">{{ number_short((float) $material->min_stock, 3) }}</td>
                                <td class="text-right tabular-nums">{{ rupiah($material->average_cost) }}</td>
                                <td class="text-right font-medium tabular-nums">{{ rupiah($material->stockValue()) }}</td>
                                <td class="text-xs text-ink-600">{{ $material->supplier?->name ?? '—' }}</td>
                                <td><x-badge :tone="$material->is_active ? 'olive' : 'neutral'">{{ $material->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $materials])
        @endif
    </div>
@endsection

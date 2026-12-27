@extends('layouts.app')

@section('title', 'Aset')

@section('content')
    <x-page-header
        eyebrow="Keuangan"
        title="Aset tetap"
        subtitle="Peralatan workshop dan aset penunjang. Penyusutan garis lurus dihitung proporsional per hari sejak tanggal perolehan dan menjadi beban nonkas di laporan laba rugi."
    >
        <x-slot:actions>
            <a href="{{ route('assets.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Tambah aset</a>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Harga perolehan" :value="rupiah($summary['cost'])" icon="landmark" />
        <x-stat label="Akumulasi penyusutan" :value="rupiah($summary['accumulated'])" icon="trending-down" />
        <x-stat label="Nilai buku" :value="rupiah($summary['book_value'])" icon="package-open" tone="olive" />
        <x-stat label="Penyusutan per bulan" :value="rupiah($summary['monthly_depreciation'])" icon="calendar-clock" hint="Aset aktif, garis lurus" />
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Filter status aset">
        @foreach (['active' => 'Aktif', 'inactive' => 'Nonaktif', 'all' => 'Semua'] as $key => $label)
            <a href="{{ route('assets.index', ['status' => $key]) }}" class="rounded-full border px-3 py-1.5 text-xs font-semibold transition {{ $status === $key ? 'border-ink-900 bg-ink-900 text-paper' : 'border-line bg-paper text-ink-600 hover:border-line-strong hover:text-ink-900' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <h2 class="card-title">Daftar aset</h2>
            <span class="text-xs text-ink-500">{{ $assets->total() }} aset</span>
        </div>
        @if ($assets->isEmpty())
            <x-empty-state icon="package-open" title="Belum ada aset" description="Aset seperti mesin, alat kerja, atau perabot dapat dicatat untuk dihitung penyusutannya.">
                <x-slot:action><a href="{{ route('assets.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="h-3.5 w-3.5" />Tambah aset</a></x-slot:action>
            </x-empty-state>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama aset</th>
                            <th>Kategori</th>
                            <th>Perolehan</th>
                            <th class="text-right">Harga perolehan</th>
                            <th class="text-right">Akum. penyusutan</th>
                            <th class="text-right">Nilai buku</th>
                            <th class="text-center">Umur (bln)</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($assets as $asset)
                            <tr>
                                <td>
                                    <p class="font-medium text-ink-900">{{ $asset->name }}</p>
                                    @if ($asset->notes)<p class="mt-0.5 max-w-[240px] truncate text-[11px] text-ink-400" title="{{ $asset->notes }}">{{ $asset->notes }}</p>@endif
                                </td>
                                <td class="text-xs text-ink-600">{{ $asset->categoryLabel() }}</td>
                                <td class="whitespace-nowrap text-xs text-ink-500">{{ format_date($asset->purchase_date) }}</td>
                                <td class="text-right tabular-nums">{{ rupiah($asset->purchase_cost) }}</td>
                                <td class="text-right tabular-nums text-ink-600">{{ rupiah($asset->accumulatedDepreciation()) }}</td>
                                <td class="text-right font-semibold tabular-nums text-ink-900">{{ rupiah($asset->bookValue()) }}</td>
                                <td class="text-center text-xs tabular-nums">{{ $asset->useful_life_months }}</td>
                                <td><x-badge :tone="$asset->is_active ? 'olive' : 'neutral'">{{ $asset->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                                <td class="text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('assets.edit', $asset) }}" class="btn-icon" title="Ubah aset" aria-label="Ubah {{ $asset->name }}"><x-icon name="pencil" class="h-4 w-4" /></a>
                                        <form method="POST" action="{{ route('assets.toggle', $asset) }}" x-confirm="'{{ $asset->is_active ? 'Nonaktifkan aset ini? Penyusutan bulanan tidak lagi dihitung untuk aset nonaktif.' : 'Aktifkan kembali aset ini?' }}'">
                                            @csrf
                                            <button type="submit" class="btn-icon" title="{{ $asset->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" aria-label="{{ $asset->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $asset->name }}"><x-icon :name="$asset->is_active ? 'eye-off' : 'eye'" class="h-4 w-4" /></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $assets])
        @endif
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Pemasok')

@section('content')
    <x-page-header
        eyebrow="Persediaan"
        title="Pemasok"
        subtitle="Daftar pemasok bahan dan perlengkapan. Data pemasok melekat pada pembelian dan pengeluaran untuk memudahkan penelusuran."
        :back="route('materials.index')"
        backLabel="Bahan & stok"
    >
        <x-slot:actions>
            <a href="{{ route('suppliers.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Tambah pemasok</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('suppliers.index') }}" class="grid gap-3 sm:grid-cols-[1.8fr_1fr_auto]">
            <div>
                <label for="q" class="label">Cari</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Nama pemasok atau narahubung" class="input">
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
                @if ($filters['q'] !== '' || $filters['status'] !== 'active')
                    <a href="{{ route('suppliers.index') }}" class="btn-ghost btn-sm h-[38px]">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <h2 class="card-title">Daftar pemasok</h2>
            <span class="text-xs text-ink-500">{{ $suppliers->total() }} pemasok</span>
        </div>
        @if ($suppliers->isEmpty())
            <x-empty-state icon="truck" title="Belum ada pemasok" description="Tambahkan pemasok untuk mencatat asal pembelian bahan.">
                <x-slot:action><a href="{{ route('suppliers.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="h-3.5 w-3.5" />Tambah pemasok</a></x-slot:action>
            </x-empty-state>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama pemasok</th>
                            <th>Narahubung</th>
                            <th>Telepon</th>
                            <th class="text-center">Bahan terkait</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($suppliers as $supplier)
                            <tr>
                                <td>
                                    <p class="font-medium text-ink-900">{{ $supplier->name }}</p>
                                    @if ($supplier->address)<p class="mt-0.5 text-[11px] text-ink-400">{{ \Illuminate\Support\Str::limit($supplier->address, 60) }}</p>@endif
                                </td>
                                <td class="text-ink-700">{{ $supplier->contact_person ?: '—' }}</td>
                                <td class="whitespace-nowrap text-ink-700">{{ $supplier->phone ?: '—' }}</td>
                                <td class="text-center tabular-nums">{{ $supplier->materials_count }}</td>
                                <td><x-badge :tone="$supplier->is_active ? 'olive' : 'neutral'">{{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                                <td class="text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('suppliers.edit', $supplier) }}" class="btn-icon" title="Ubah" aria-label="Ubah {{ $supplier->name }}"><x-icon name="pencil" class="h-4 w-4" /></a>
                                        <form method="POST" action="{{ route('suppliers.toggle', $supplier) }}" x-confirm="'{{ $supplier->is_active ? 'Nonaktifkan pemasok ini?' : 'Aktifkan kembali pemasok ini?' }}'">
                                            @csrf
                                            <button type="submit" class="btn-icon" title="{{ $supplier->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" aria-label="{{ $supplier->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $supplier->name }}">
                                                <x-icon :name="$supplier->is_active ? 'eye-off' : 'eye'" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $suppliers])
        @endif
    </div>
@endsection

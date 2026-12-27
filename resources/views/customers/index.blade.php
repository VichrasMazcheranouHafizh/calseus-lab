@extends('layouts.app')

@section('title', 'Pelanggan')

@section('content')
    <x-page-header
        eyebrow="Operasional"
        title="Pelanggan"
        subtitle="Basis data pelanggan Calseus Lab. Data pribadi hanya dapat diakses oleh owner, operator, dan staf keuangan."
    >
        <x-slot:actions>
            @if (auth()->user()->hasAnyRole(['owner', 'operator']))
                <a href="{{ route('customers.create') }}" class="btn-primary">
                    <x-icon name="user-plus" class="h-4 w-4" />Tambah pelanggan
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('customers.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_auto]">
            <div>
                <label for="q" class="label">Cari</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Nama, WhatsApp, atau kode pelanggan" class="input">
            </div>
            <div>
                <label for="category" class="label">Kategori</label>
                <select id="category" name="category" class="select">
                    <option value="">Semua kategori</option>
                    @foreach (\App\Models\Customer::CATEGORIES as $key => $label)
                        <option value="{{ $key }}" @selected($filters['category'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="select">
                    <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                    <option value="archived" @selected($filters['status'] === 'archived')>Diarsipkan</option>
                    <option value="all" @selected($filters['status'] === 'all')>Semua</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-secondary h-[38px]"><x-icon name="filter" class="h-3.5 w-3.5" />Terapkan</button>
                @if ($filters['q'] !== '' || $filters['category'] !== '' || $filters['status'] !== 'active')
                    <a href="{{ route('customers.index') }}" class="btn-ghost btn-sm h-[38px]">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <h2 class="card-title">Daftar pelanggan</h2>
            <span class="text-xs text-ink-500">{{ $customers->total() }} pelanggan</span>
        </div>
        @if ($customers->isEmpty())
            <x-empty-state icon="users" title="Tidak ada pelanggan" description="Ubah filter pencarian atau tambahkan pelanggan baru untuk memulai pesanan.">
                <x-slot:action>
                    @if (auth()->user()->hasAnyRole(['owner', 'operator']))
                        <a href="{{ route('customers.create') }}" class="btn-primary btn-sm"><x-icon name="user-plus" class="h-3.5 w-3.5" />Tambah pelanggan</a>
                    @endif
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>WhatsApp</th>
                            <th>Area</th>
                            <th>Kategori</th>
                            <th class="text-center">Pesanan</th>
                            <th>Terdaftar</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $customer)
                            <tr>
                                <td class="font-mono text-xs text-ink-500">{{ $customer->customer_code }}</td>
                                <td>
                                    <a href="{{ route('customers.show', $customer) }}" class="link">{{ $customer->name }}</a>
                                </td>
                                <td class="whitespace-nowrap">{{ $customer->whatsapp }}</td>
                                <td>{{ $customer->area ?: '—' }}</td>
                                <td><x-badge tone="beige">{{ $customer->category_label }}</x-badge></td>
                                <td class="text-center tabular-nums">{{ $customer->orders_count }}</td>
                                <td class="whitespace-nowrap text-xs text-ink-500">{{ format_date($customer->registered_at) }}</td>
                                <td>
                                    <x-badge :tone="$customer->is_archived ? 'neutral' : 'olive'">{{ $customer->is_archived ? 'Diarsipkan' : 'Aktif' }}</x-badge>
                                </td>
                                <td class="text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('customers.show', $customer) }}" class="btn-icon" title="Lihat detail" aria-label="Lihat {{ $customer->name }}"><x-icon name="eye" class="h-4 w-4" /></a>
                                        @if (auth()->user()->hasAnyRole(['owner', 'operator']))
                                            <a href="{{ route('customers.edit', $customer) }}" class="btn-icon" title="Ubah data" aria-label="Ubah {{ $customer->name }}"><x-icon name="pencil" class="h-4 w-4" /></a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $customers])
        @endif
    </div>
@endsection

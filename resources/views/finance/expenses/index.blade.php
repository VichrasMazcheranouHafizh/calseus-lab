@extends('layouts.app')

@section('title', 'Pengeluaran')

@section('content')
    <x-page-header
        eyebrow="Keuangan"
        title="Pengeluaran"
        subtitle="Beban operasional tunai dan nonkas, termasuk pengeluaran otomatis dari pembelian bahan dan aset. Pengeluaran sistem tidak dapat dihapus dari sini."
    >
        <x-slot:actions>
            <a href="{{ route('expenses.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Catat pengeluaran</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('expenses.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr_1fr_auto]">
            <div>
                <label for="q" class="label">Cari</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="No. pengeluaran, deskripsi, referensi" class="input">
            </div>
            <div>
                <label for="category" class="label">Kategori</label>
                <select id="category" name="category" class="select">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($filters['category'] === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="from" class="label">Dari tanggal</label>
                <input id="from" name="from" type="date" value="{{ $filters['from'] }}" class="input">
            </div>
            <div>
                <label for="to" class="label">Sampai tanggal</label>
                <input id="to" name="to" type="date" value="{{ $filters['to'] }}" class="input">
            </div>
            <div>
                <label for="cash" class="label">Sifat kas</label>
                <select id="cash" name="cash" class="select">
                    <option value="">Semua</option>
                    <option value="1" @selected($filters['cash'] === '1')>Tunai / kas</option>
                    <option value="0" @selected($filters['cash'] === '0')>Nonkas</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-secondary h-[38px]"><x-icon name="filter" class="h-3.5 w-3.5" />Terapkan</button>
                @if (array_filter($filters, fn ($v) => $v !== ''))
                    <a href="{{ route('expenses.index') }}" class="btn-ghost btn-sm h-[38px]">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2 text-sm text-ink-600">
        <span>Total sesuai filter:</span>
        <span class="font-semibold text-ink-900 tabular-nums">{{ rupiah($filteredTotal) }}</span>
        <span class="text-xs text-ink-400">· {{ $expenses->total() }} catatan</span>
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <h2 class="card-title">Daftar pengeluaran</h2>
            <span class="text-xs text-ink-500">{{ $expenses->total() }} catatan</span>
        </div>
        @if ($expenses->isEmpty())
            <x-empty-state icon="receipt" title="Belum ada pengeluaran" description="Pengeluaran operasional, pembelian bahan, dan pembelian aset akan tampil di sini.">
                <x-slot:action><a href="{{ route('expenses.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="h-3.5 w-3.5" />Catat pengeluaran</a></x-slot:action>
            </x-empty-state>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No. / tanggal</th>
                            <th>Kategori</th>
                            <th>Deskripsi</th>
                            <th>Sifat</th>
                            <th>Metode</th>
                            <th class="text-right">Nominal</th>
                            <th>Bukti</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($expenses as $expense)
                            <tr>
                                <td>
                                    <p class="font-mono text-xs text-ink-600">{{ $expense->expense_number }}</p>
                                    <p class="mt-0.5 text-[11px] text-ink-400">{{ format_date($expense->expense_date) }}</p>
                                </td>
                                <td>
                                    <p class="text-xs font-medium text-ink-800">{{ $expense->category?->name ?? 'Tanpa kategori' }}</p>
                                    @if ($expense->category)<p class="text-[11px] text-ink-400">{{ $expense->category->typeLabel() }}</p>@endif
                                </td>
                                <td class="max-w-[280px]">
                                    <p class="text-ink-900">{{ $expense->description }}</p>
                                    <p class="mt-0.5 text-[11px] text-ink-400">
                                        @if ($expense->is_system)<span class="font-semibold text-ink-500">Otomatis</span>@endif
                                        @if ($expense->supplier) · {{ $expense->supplier->name }}@endif
                                        @if ($expense->reference_number) · Ref {{ $expense->reference_number }}@endif
                                        @if ($expense->recorder) · {{ $expense->recorder->name }}@endif
                                    </p>
                                </td>
                                <td><x-badge :tone="$expense->is_cash ? 'info' : 'beige'">{{ $expense->is_cash ? 'Kas' : 'Nonkas' }}</x-badge></td>
                                <td class="text-xs text-ink-600">{{ $expense->methodLabel() }}</td>
                                <td class="text-right font-semibold text-ink-900 tabular-nums">{{ rupiah($expense->amount) }}</td>
                                <td>
                                    @if ($expense->receipt_path)
                                        <a href="{{ route('expenses.receipt', $expense) }}" target="_blank" rel="noopener" class="link-muted inline-flex items-center gap-1 text-xs font-semibold"><x-icon name="paperclip" class="h-3 w-3" />Lihat</a>
                                    @else
                                        <span class="text-xs text-ink-300">—</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @unless ($expense->is_system)
                                        <form method="POST" action="{{ route('expenses.destroy', $expense) }}" x-confirm="'Hapus pengeluaran {{ $expense->expense_number }} sebesar {{ rupiah($expense->amount) }}? Tindakan ini tidak dapat diurungkan.'">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-icon-danger h-8 w-8" title="Hapus pengeluaran" aria-label="Hapus pengeluaran {{ $expense->expense_number }}"><x-icon name="trash-2" class="h-4 w-4" /></button>
                                        </form>
                                    @else
                                        <span class="text-[11px] text-ink-300">Terkunci</span>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $expenses])
        @endif
    </div>
@endsection

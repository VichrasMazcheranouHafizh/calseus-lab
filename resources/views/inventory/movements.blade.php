@extends('layouts.app')

@section('title', 'Mutasi Stok')

@section('content')
    <x-page-header
        eyebrow="Persediaan"
        title="Mutasi stok"
        subtitle="Seluruh pergerakan bahan: saldo awal, pembelian, pemakaian pada pengerjaan, dan penyesuaian. Setiap mutasi menyimpan stok setelah transaksi."
        :back="route('materials.index')"
        backLabel="Bahan & stok"
    />

    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('inventory.movements') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1.3fr_1fr_1fr_auto]">
            <div>
                <label for="type" class="label">Jenis mutasi</label>
                <select id="type" name="type" class="select">
                    <option value="">Semua jenis</option>
                    @foreach (\App\Models\InventoryMovement::TYPE_LABELS as $key => $label)
                        <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="material_id" class="label">Bahan</label>
                <select id="material_id" name="material_id" class="select">
                    <option value="">Semua bahan</option>
                    @foreach ($materials as $material)
                        <option value="{{ $material->id }}" @selected($filters['material_id'] === (string) $material->id)>{{ $material->name }}</option>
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
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-secondary h-[38px]"><x-icon name="filter" class="h-3.5 w-3.5" />Terapkan</button>
                @if (array_filter($filters, fn ($v) => $v !== ''))
                    <a href="{{ route('inventory.movements') }}" class="btn-ghost btn-sm h-[38px]">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <h2 class="card-title">Buku mutasi persediaan</h2>
            <span class="text-xs text-ink-500">{{ $movements->total() }} mutasi</span>
        </div>
        @if ($movements->isEmpty())
            <x-empty-state icon="arrow-left-right" title="Tidak ada mutasi" description="Belum ada pergerakan stok yang cocok dengan filter." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Bahan</th>
                            <th>Jenis</th>
                            <th class="text-right">Jumlah</th>
                            <th class="text-right">Biaya satuan</th>
                            <th class="text-right">Nilai</th>
                            <th class="text-right">Stok setelah</th>
                            <th>Referensi / catatan</th>
                            <th>Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($movements as $movement)
                            @php $out = in_array($movement->type, [\App\Models\InventoryMovement::TYPE_USAGE, \App\Models\InventoryMovement::TYPE_ADJUSTMENT_OUT], true); @endphp
                            <tr>
                                <td class="whitespace-nowrap text-xs text-ink-500">{{ format_datetime($movement->occurred_at) }}</td>
                                <td>
                                    @if ($movement->material)
                                        <a href="{{ route('materials.show', $movement->material_id) }}" class="link">{{ $movement->material->name }}</a>
                                        <p class="font-mono text-[11px] text-ink-400">{{ $movement->material->code }}</p>
                                    @else — @endif
                                </td>
                                <td><x-badge :tone="$movement->type_tone">{{ $movement->type_label }}</x-badge></td>
                                <td class="text-right font-medium tabular-nums {{ $out ? 'text-danger-700' : 'text-ink-900' }}">{{ $out ? '−' : '+' }}{{ number_short((float) $movement->quantity, 3) }} {{ $movement->material?->unit }}</td>
                                <td class="text-right tabular-nums">{{ rupiah($movement->unit_cost) }}</td>
                                <td class="text-right font-medium tabular-nums">{{ rupiah($movement->total_cost) }}</td>
                                <td class="text-right tabular-nums">{{ number_short((float) $movement->stock_after, 3) }}</td>
                                <td class="max-w-[220px] text-xs text-ink-600">
                                    @if ($movement->reference_number)<span class="font-mono">{{ $movement->reference_number }}</span>@endif
                                    @if ($movement->notes)<span class="block truncate" title="{{ $movement->notes }}">{{ $movement->notes }}</span>@endif
                                    @if (! $movement->reference_number && ! $movement->notes) — @endif
                                </td>
                                <td class="text-xs text-ink-500">{{ $movement->creator?->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $movements])
        @endif
    </div>
@endsection

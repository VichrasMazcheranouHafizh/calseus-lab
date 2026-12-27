@extends('layouts.app')

@section('title', $material->name)

@section('content')
    <x-page-header
        eyebrow="Bahan · {{ $material->code }}"
        :title="$material->name"
        :subtitle="$material->categoryLabel() . ' · Satuan ' . $material->unit . ' · ' . ($material->is_active ? 'Aktif' : 'Nonaktif')"
        :back="route('materials.index')"
        backLabel="Bahan & stok"
    >
        <x-slot:actions>
            @if ($canMutate)
                <a href="{{ route('materials.edit', $material) }}" class="btn-secondary"><x-icon name="pencil" class="h-4 w-4" />Ubah data</a>
                <form method="POST" action="{{ route('materials.toggle', $material) }}" x-confirm="'{{ $material->is_active ? 'Nonaktifkan bahan ini? Bahan nonaktif tidak dapat dipakai pada pengerjaan.' : 'Aktifkan kembali bahan ini?' }}'">
                    @csrf
                    <button type="submit" class="btn-secondary"><x-icon :name="$material->is_active ? 'eye-off' : 'eye'" class="h-4 w-4" />{{ $material->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Stok saat ini" :value="number_short((float) $material->stock, 3) . ' ' . $material->unit" icon="boxes" :tone="(float) $material->stock <= 0 ? 'danger' : ($material->isLowStock() ? 'warning' : 'default')" :hint="'Minimum ' . number_short((float) $material->min_stock, 3) . ' ' . $material->unit" />
        <x-stat label="Biaya rata-rata tertimbang" :value="rupiah($material->average_cost)" icon="calculator" :hint="'Harga beli terakhir ' . rupiah($material->last_purchase_price)" />
        <x-stat label="Nilai persediaan" :value="rupiah($material->stockValue())" icon="landmark" hint="Stok × rata-rata biaya" />
        <x-stat label="Pemasok utama" :value="$material->supplier?->name ?? '—'" icon="truck" :hint="'Mutasi tercatat: ' . $movements->total()" />
    </div>

    <div class="grid gap-5 xl:grid-cols-[1.6fr_1fr]">
        <div class="space-y-5">
            <div class="card overflow-hidden">
                <div class="card-header">
                    <h2 class="card-title">Riwayat mutasi stok</h2>
                    <a href="{{ route('inventory.movements', ['material_id' => $material->id]) }}" class="link-muted text-xs font-semibold">Lihat semua mutasi</a>
                </div>
                @if ($movements->isEmpty())
                    <x-empty-state icon="arrow-left-right" title="Belum ada mutasi" description="Pembelian, pemakaian, dan penyesuaian stok akan tercatat di sini." />
                @else
                    <div class="table-wrap">
                        <table class="table table-compact">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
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
                                    <tr>
                                        <td class="whitespace-nowrap text-xs text-ink-500">{{ format_datetime($movement->occurred_at) }}</td>
                                        <td><x-badge :tone="$movement->type_tone">{{ $movement->type_label }}</x-badge></td>
                                        <td class="text-right font-medium tabular-nums {{ in_array($movement->type, [\App\Models\InventoryMovement::TYPE_USAGE, \App\Models\InventoryMovement::TYPE_ADJUSTMENT_OUT], true) ? 'text-danger-700' : 'text-ink-900' }}">
                                            {{ in_array($movement->type, [\App\Models\InventoryMovement::TYPE_USAGE, \App\Models\InventoryMovement::TYPE_ADJUSTMENT_OUT], true) ? '−' : '+' }}{{ number_short((float) $movement->quantity, 3) }}
                                        </td>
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

            <div class="card overflow-hidden">
                <div class="card-header">
                    <h2 class="card-title">Pemakaian pada pengerjaan</h2>
                    <span class="text-xs text-ink-500">{{ $usages->total() }} pemakaian</span>
                </div>
                @if ($usages->isEmpty())
                    <x-empty-state icon="hammer" title="Belum pernah dipakai" description="Pemakaian bahan saat pengerjaan layanan akan tampil di sini beserta pesanan terkait." />
                @else
                    <div class="table-wrap">
                        <table class="table table-compact">
                            <thead>
                                <tr>
                                    <th>Tanggal pakai</th>
                                    <th>Pesanan</th>
                                    <th>Layanan</th>
                                    <th class="text-right">Jumlah</th>
                                    <th class="text-right">Biaya</th>
                                    <th>Dicatat oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($usages as $usage)
                                    <tr>
                                        <td class="whitespace-nowrap text-xs text-ink-500">{{ format_datetime($usage->used_at) }}</td>
                                        <td>
                                            @if ($usage->treatment?->shoe?->order)
                                                <a href="{{ route('orders.show', $usage->treatment->shoe->order) }}" class="link font-mono text-xs">{{ $usage->treatment->shoe->order->order_number }}</a>
                                            @else — @endif
                                        </td>
                                        <td class="text-xs text-ink-700">{{ $usage->treatment?->orderService?->service_name ?? '—' }}</td>
                                        <td class="text-right tabular-nums">{{ number_short((float) $usage->quantity, 3) }} {{ $material->unit }}</td>
                                        <td class="text-right font-medium tabular-nums">{{ rupiah($usage->total_cost) }}</td>
                                        <td class="text-xs text-ink-500">{{ $usage->recorder?->name ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $usages])
                @endif
            </div>
        </div>

        <div class="space-y-5">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Informasi bahan</h2></div>
                <div class="card-body space-y-3 text-sm">
                    <dl class="space-y-2.5">
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">Kode</dt><dd class="font-mono text-xs text-ink-900">{{ $material->code }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">Kategori</dt><dd class="text-ink-900">{{ $material->categoryLabel() }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">Satuan</dt><dd class="text-ink-900">{{ $material->unit }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-ink-500">Pemasok</dt><dd class="text-ink-900">{{ $material->supplier?->name ?? '—' }}</dd></div>
                    </dl>
                    @if ($material->notes)
                        <div class="rounded-lg bg-canvas px-3 py-2 text-xs leading-relaxed text-ink-600">{{ $material->notes }}</div>
                    @endif
                </div>
            </div>

            @if ($canMutate)
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Catat pembelian</h2>
                        <x-icon name="shopping-cart" class="h-4 w-4 text-ink-400" />
                    </div>
                    <form method="POST" action="{{ route('materials.purchase', $material) }}" class="card-body space-y-3">
                        @csrf
                        <p class="text-xs leading-relaxed text-ink-500">Pembelian menambah stok, memperbarui biaya rata-rata tertimbang, dan otomatis mencatat pengeluaran kas kategori Pembelian Bahan.</p>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="purchase_quantity" class="label">Jumlah <span class="text-danger-600">*</span></label>
                                <input id="purchase_quantity" name="quantity" type="number" min="0.001" step="0.001" value="{{ old('quantity') }}" required class="input">
                            </div>
                            <div>
                                <label for="purchase_unit_cost" class="label">Harga satuan (Rp) <span class="text-danger-600">*</span></label>
                                <input id="purchase_unit_cost" name="unit_cost" type="number" min="0" step="1" value="{{ old('unit_cost') }}" required class="input">
                            </div>
                            <div>
                                <label for="purchase_date" class="label">Tanggal <span class="text-danger-600">*</span></label>
                                <input id="purchase_date" name="purchase_date" type="date" value="{{ old('purchase_date', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required class="input">
                            </div>
                            <div>
                                <label for="purchase_method" class="label">Metode bayar <span class="text-danger-600">*</span></label>
                                <select id="purchase_method" name="payment_method" required class="select">
                                    @foreach (\App\Models\Expense::PAYMENT_METHODS as $key => $label)
                                        <option value="{{ $key }}" @selected(old('payment_method', 'cash') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-2">
                                <label for="purchase_supplier" class="label">Pemasok</label>
                                <select id="purchase_supplier" name="supplier_id" class="select">
                                    <option value="">— Tidak ada —</option>
                                    @foreach ($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $material->supplier_id) === (string) $supplier->id)>{{ $supplier->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-2">
                                <label for="purchase_ref" class="label">No. referensi / nota</label>
                                <input id="purchase_ref" name="reference_number" type="text" value="{{ old('reference_number') }}" maxlength="80" class="input">
                            </div>
                            <div class="col-span-2">
                                <label for="purchase_notes" class="label">Catatan</label>
                                <input id="purchase_notes" name="notes" type="text" value="{{ old('notes') }}" maxlength="500" class="input">
                            </div>
                        </div>
                        <button type="submit" class="btn-primary w-full"><x-icon name="plus" class="h-4 w-4" />Simpan pembelian</button>
                    </form>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Penyesuaian stok</h2>
                        <x-icon name="sliders-horizontal" class="h-4 w-4 text-ink-400" />
                    </div>
                    <form method="POST" action="{{ route('materials.adjust', $material) }}" class="card-body space-y-3" x-confirm="'Simpan penyesuaian stok ini? Penyesuaian keluar dicatat sebagai beban nonkas; penyesuaian masuk mengurangi beban nonkas.'">
                        @csrf
                        <p class="text-xs leading-relaxed text-ink-500">Gunakan untuk selisih hitung fisik, bahan rusak, atau koreksi. Penyesuaian tidak mengubah kas.</p>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="adjust_direction" class="label">Arah <span class="text-danger-600">*</span></label>
                                <select id="adjust_direction" name="direction" required class="select">
                                    <option value="out" @selected(old('direction', 'out') === 'out')>Keluar (kurangi)</option>
                                    <option value="in" @selected(old('direction') === 'in')>Masuk (tambah)</option>
                                </select>
                            </div>
                            <div>
                                <label for="adjust_quantity" class="label">Jumlah <span class="text-danger-600">*</span></label>
                                <input id="adjust_quantity" name="quantity" type="number" min="0.001" step="0.001" value="{{ old('quantity') }}" required class="input">
                            </div>
                            <div class="col-span-2">
                                <label for="adjust_date" class="label">Tanggal <span class="text-danger-600">*</span></label>
                                <input id="adjust_date" name="adjustment_date" type="date" value="{{ old('adjustment_date', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required class="input">
                            </div>
                            <div class="col-span-2">
                                <label for="adjust_reason" class="label">Alasan <span class="text-danger-600">*</span></label>
                                <textarea id="adjust_reason" name="reason" rows="2" required maxlength="255" class="textarea" placeholder="Mis. selisih stok opname, kemasan bocor">{{ old('reason') }}</textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn-secondary w-full"><x-icon name="sliders-horizontal" class="h-4 w-4" />Simpan penyesuaian</button>
                    </form>
                </div>
            @else
                <div class="card p-4 text-xs leading-relaxed text-ink-500">
                    Pembelian dan penyesuaian stok hanya dapat dicatat oleh owner atau staf keuangan.
                </div>
            @endif
        </div>
    </div>
@endsection

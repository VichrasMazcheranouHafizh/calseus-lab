@extends('layouts.app')

@section('title', $material->exists ? 'Ubah Bahan' : 'Tambah Bahan')

@section('content')
    @php $editing = $material->exists; @endphp
    <x-page-header
        eyebrow="Persediaan"
        :title="$editing ? 'Ubah data bahan' : 'Tambah bahan baru'"
        :subtitle="$editing ? 'Stok dan biaya rata-rata tidak diubah dari formulir ini. Gunakan pembelian atau penyesuaian stok di halaman detail bahan.' : 'Bahan baru dapat langsung memiliki saldo awal. Saldo awal dinilai sebesar harga per satuan yang Anda isi dan tercatat sebagai persediaan awal, bukan beban periode.'"
        :back="$editing ? route('materials.show', $material) : route('materials.index')"
        :backLabel="$editing ? 'Kembali ke detail bahan' : 'Bahan & stok'"
    />

    <form method="POST" action="{{ $editing ? route('materials.update', $material) : route('materials.store') }}" class="max-w-3xl">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Identitas bahan</h2>
                @if ($editing)<span class="font-mono text-xs text-ink-400">{{ $material->code }}</span>@endif
            </div>
            <div class="card-body space-y-5">
                <div class="form-grid">
                    <div>
                        <label for="name" class="label">Nama bahan <span class="text-danger-600">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name', $material->name) }}" required maxlength="120" class="input @error('name') input-invalid @enderror" placeholder="Contoh: Cairan pembersih sepatu">
                        @error('name')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="category" class="label">Kategori <span class="text-danger-600">*</span></label>
                        <select id="category" name="category" required class="select @error('category') input-invalid @enderror">
                            @foreach (\App\Models\Material::CATEGORIES as $key => $label)
                                <option value="{{ $key }}" @selected(old('category', $material->category) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('category')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="unit" class="label">Satuan <span class="text-danger-600">*</span></label>
                        <input id="unit" name="unit" type="text" value="{{ old('unit', $material->unit) }}" required maxlength="30" class="input @error('unit') input-invalid @enderror" placeholder="ml, gram, pcs, lembar">
                        @error('unit')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="min_stock" class="label">Stok minimum</label>
                        <input id="min_stock" name="min_stock" type="number" min="0" step="0.001" value="{{ old('min_stock', $material->min_stock ?? 0) }}" class="input @error('min_stock') input-invalid @enderror">
                        <p class="help-text">Sistem memberi tanda bila stok ≤ nilai ini.</p>
                        @error('min_stock')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="supplier_id" class="label">Pemasok utama</label>
                        <select id="supplier_id" name="supplier_id" class="select @error('supplier_id') input-invalid @enderror">
                            <option value="">— Tidak ada —</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $material->supplier_id) === (string) $supplier->id)>{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                        @error('supplier_id')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="notes" class="label">Catatan</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="1000" class="textarea @error('notes') input-invalid @enderror" placeholder="Cara penyimpanan, merek acuan, atau informasi lain">{{ old('notes', $material->notes) }}</textarea>
                        @error('notes')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                </div>

                @unless ($editing)
                    <div class="rounded-xl border border-line bg-canvas/60 p-4">
                        <h3 class="text-sm font-semibold text-ink-900">Saldo awal (opsional)</h3>
                        <p class="mt-0.5 text-xs leading-relaxed text-ink-500">Isi bila bahan sudah tersedia sebelum sistem dipakai. Saldo awal dicatat sebagai mutasi <em>saldo awal</em>. Kosongkan untuk bahan baru tanpa stok.</p>
                        <div class="form-grid mt-3">
                            <div>
                                <label for="initial_stock" class="label">Jumlah awal</label>
                                <input id="initial_stock" name="initial_stock" type="number" min="0" step="0.001" value="{{ old('initial_stock') }}" class="input @error('initial_stock') input-invalid @enderror">
                                @error('initial_stock')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="initial_unit_cost" class="label">Harga per satuan (Rp)</label>
                                <input id="initial_unit_cost" name="initial_unit_cost" type="number" min="0" step="1" value="{{ old('initial_unit_cost') }}" class="input @error('initial_unit_cost') input-invalid @enderror">
                                @error('initial_unit_cost')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="opening_date" class="label">Tanggal saldo awal</label>
                                <input id="opening_date" name="opening_date" type="date" value="{{ old('opening_date', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" class="input @error('opening_date') input-invalid @enderror">
                                @error('opening_date')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                @endunless
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-line px-5 py-4 sm:flex-row sm:justify-end">
                <a href="{{ $editing ? route('materials.show', $material) : route('materials.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary"><x-icon name="save" class="h-4 w-4" />{{ $editing ? 'Simpan perubahan' : 'Tambah bahan' }}</button>
            </div>
        </div>
    </form>
@endsection

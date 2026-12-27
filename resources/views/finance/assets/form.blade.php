@extends('layouts.app')

@section('title', $asset->exists ? 'Ubah Aset' : 'Tambah Aset')

@section('content')
    @php $editing = $asset->exists; @endphp
    <x-page-header
        eyebrow="Keuangan"
        :title="$editing ? 'Ubah data aset' : 'Tambah aset tetap'"
        :subtitle="$editing ? 'Perubahan harga perolehan, nilai residu, dan umur manfaat memengaruhi penyusutan periode berjalan dan berikutnya.' : 'Aset dicatat sebesar harga perolehan. Bila dibeli dari kas, sistem otomatis mencatat pengeluaran kas kategori Pembelian Aset (bukan beban laba rugi).'"
        :back="route('assets.index')"
        backLabel="Daftar aset"
    />

    <form method="POST" action="{{ $editing ? route('assets.update', $asset) : route('assets.store') }}" class="max-w-3xl">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card">
            <div class="card-header"><h2 class="card-title">Informasi aset</h2></div>
            <div class="card-body space-y-5">
                <div class="form-grid">
                    <div>
                        <label for="name" class="label">Nama aset <span class="text-danger-600">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name', $asset->name) }}" required maxlength="120" class="input @error('name') input-invalid @enderror" placeholder="Mis. Mesin pengering sepatu">
                        @error('name')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="category" class="label">Kategori <span class="text-danger-600">*</span></label>
                        <select id="category" name="category" required class="select @error('category') input-invalid @enderror">
                            @foreach (\App\Models\Asset::CATEGORIES as $key => $label)
                                <option value="{{ $key }}" @selected(old('category', $asset->category) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('category')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="purchase_date" class="label">Tanggal perolehan <span class="text-danger-600">*</span></label>
                        <input id="purchase_date" name="purchase_date" type="date" value="{{ old('purchase_date', $asset->purchase_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required class="input @error('purchase_date') input-invalid @enderror">
                        @error('purchase_date')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="purchase_cost" class="label">Harga perolehan (Rp) <span class="text-danger-600">*</span></label>
                        <input id="purchase_cost" name="purchase_cost" type="number" min="1" step="1" value="{{ old('purchase_cost', $asset->purchase_cost !== null ? (int) $asset->purchase_cost : '') }}" required class="input @error('purchase_cost') input-invalid @enderror">
                        @error('purchase_cost')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="residual_value" class="label">Nilai residu (Rp)</label>
                        <input id="residual_value" name="residual_value" type="number" min="0" step="1" value="{{ old('residual_value', $asset->residual_value !== null ? (int) $asset->residual_value : 0) }}" class="input @error('residual_value') input-invalid @enderror">
                        <p class="help-text">Perkiraan nilai sisa di akhir umur manfaat. Harus lebih kecil dari harga perolehan. Default 0.</p>
                        @error('residual_value')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="useful_life_months" class="label">Umur manfaat (bulan) <span class="text-danger-600">*</span></label>
                        <input id="useful_life_months" name="useful_life_months" type="number" min="1" max="600" step="1" value="{{ old('useful_life_months', $asset->useful_life_months ?? 36) }}" required class="input @error('useful_life_months') input-invalid @enderror">
                        <p class="help-text">Contoh: 36 bulan = 3 tahun. Penyusutan bulanan = (harga perolehan − residu) ÷ umur.</p>
                        @error('useful_life_months')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="notes" class="label">Catatan</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="1000" class="textarea @error('notes') input-invalid @enderror" placeholder="Nomor seri, lokasi, kondisi, atau informasi lain">{{ old('notes', $asset->notes) }}</textarea>
                        @error('notes')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                </div>

                @unless ($editing)
                    <div class="rounded-xl border border-line bg-canvas/60 p-4" x-data="{ funded: {{ old('funded_from_cash') ? 'true' : 'false' }} }">
                        <h3 class="text-sm font-semibold text-ink-900">Sumber pendanaan</h3>
                        <label class="mt-2.5 flex items-start gap-2.5 text-sm text-ink-700">
                            <input type="hidden" name="funded_from_cash" value="0">
                            <input type="checkbox" name="funded_from_cash" value="1" class="checkbox mt-0.5" x-model="funded" @checked(old('funded_from_cash'))>
                            <span>
                                Aset dibeli dari kas usaha
                                <span class="mt-0.5 block text-xs leading-relaxed text-ink-500">Centang untuk mencatat pengeluaran kas keluar pada tanggal perolehan. Biarkan kosong bila aset berasal dari sumbangan, hibah, atau pembelian pribadi yang belum dibiayai kas usaha.</span>
                            </span>
                        </label>
                        <div class="form-grid mt-4" x-show="funded" x-cloak>
                            <div>
                                <label for="payment_method" class="label">Metode pembayaran <span class="text-danger-600">*</span></label>
                                <select id="payment_method" name="payment_method" class="select @error('payment_method') input-invalid @enderror" x-bind:required="funded">
                                    @foreach (\App\Models\Expense::PAYMENT_METHODS as $key => $label)
                                        <option value="{{ $key }}" @selected(old('payment_method', 'cash') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('payment_method')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="reference_number" class="label">No. referensi / nota</label>
                                <input id="reference_number" name="reference_number" type="text" value="{{ old('reference_number') }}" maxlength="80" class="input @error('reference_number') input-invalid @enderror">
                                @error('reference_number')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                @endunless
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-line px-5 py-4 sm:flex-row sm:justify-end">
                <a href="{{ route('assets.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary"><x-icon name="save" class="h-4 w-4" />{{ $editing ? 'Simpan perubahan' : 'Tambah aset' }}</button>
            </div>
        </div>
    </form>
@endsection

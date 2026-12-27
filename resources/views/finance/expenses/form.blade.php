@extends('layouts.app')

@section('title', 'Catat Pengeluaran')

@section('content')
    <x-page-header
        eyebrow="Keuangan"
        title="Catat pengeluaran manual"
        subtitle="Untuk beban operasional seperti listrik, sewa, promosi, atau perlengkapan. Pembelian bahan dan aset dicatat dari menu Persediaan atau Aset agar stok dan penyusutan ikut tercatat."
        :back="route('expenses.index')"
        backLabel="Daftar pengeluaran"
    />

    <form method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data" class="max-w-3xl">
        @csrf
        <div class="card">
            <div class="card-header"><h2 class="card-title">Rincian pengeluaran</h2></div>
            <div class="card-body">
                <div class="form-grid">
                    <div>
                        <label for="expense_category_id" class="label">Kategori <span class="text-danger-600">*</span></label>
                        <select id="expense_category_id" name="expense_category_id" required class="select @error('expense_category_id') input-invalid @enderror">
                            <option value="">— Pilih kategori —</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('expense_category_id') === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('expense_category_id')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="expense_date" class="label">Tanggal pengeluaran <span class="text-danger-600">*</span></label>
                        <input id="expense_date" name="expense_date" type="date" value="{{ old('expense_date', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required class="input @error('expense_date') input-invalid @enderror">
                        @error('expense_date')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="amount" class="label">Nominal (Rp) <span class="text-danger-600">*</span></label>
                        <input id="amount" name="amount" type="number" min="1" step="1" value="{{ old('amount') }}" required class="input @error('amount') input-invalid @enderror" placeholder="Contoh: 150000">
                        @error('amount')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="payment_method" class="label">Metode pembayaran <span class="text-danger-600">*</span></label>
                        <select id="payment_method" name="payment_method" required class="select @error('payment_method') input-invalid @enderror">
                            @foreach (\App\Models\Expense::PAYMENT_METHODS as $key => $label)
                                <option value="{{ $key }}" @selected(old('payment_method', 'cash') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('payment_method')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="description" class="label">Deskripsi <span class="text-danger-600">*</span></label>
                        <input id="description" name="description" type="text" value="{{ old('description') }}" required maxlength="255" class="input @error('description') input-invalid @enderror" placeholder="Mis. Token listrik workshop">
                        @error('description')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="reference_number" class="label">No. referensi / nota</label>
                        <input id="reference_number" name="reference_number" type="text" value="{{ old('reference_number') }}" maxlength="80" class="input @error('reference_number') input-invalid @enderror">
                        @error('reference_number')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="receipt" class="label">Bukti pengeluaran</label>
                        <input id="receipt" name="receipt" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" class="block w-full text-xs text-ink-600 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-paper">
                        <p class="help-text">JPG/PNG/WEBP/PDF, maks. 4 MB. Disimpan privat.</p>
                        @error('receipt')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="notes" class="label">Catatan</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="1000" class="textarea @error('notes') input-invalid @enderror">{{ old('notes') }}</textarea>
                        @error('notes')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="mt-4 rounded-xl border border-line bg-canvas/60 px-3.5 py-3 text-xs leading-relaxed text-ink-500">
                    Pengeluaran manual dicatat sebagai beban tunai (cash outflow) pada tanggal pengeluaran dan masuk ke laporan laba rugi periode terkait. Penghapusan pengeluaran hanya menghapus catatan beban; jejak audit tetap tersimpan.
                </div>
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-line px-5 py-4 sm:flex-row sm:justify-end">
                <a href="{{ route('expenses.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary"><x-icon name="save" class="h-4 w-4" />Simpan pengeluaran</button>
            </div>
        </div>
    </form>
@endsection

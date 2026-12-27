@extends('layouts.app')

@section('title', $supplier->exists ? 'Ubah Pemasok' : 'Tambah Pemasok')

@section('content')
    @php $editing = $supplier->exists; @endphp
    <x-page-header
        eyebrow="Persediaan"
        :title="$editing ? 'Ubah data pemasok' : 'Tambah pemasok baru'"
        subtitle="Data pemasok dipakai pada pembelian bahan dan pengeluaran. Kosongkan kolom yang belum diketahui."
        :back="route('suppliers.index')"
        backLabel="Semua pemasok"
    />

    <form method="POST" action="{{ $editing ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="max-w-3xl">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card">
            <div class="card-header"><h2 class="card-title">Informasi pemasok</h2></div>
            <div class="card-body">
                <div class="form-grid">
                    <div>
                        <label for="name" class="label">Nama pemasok <span class="text-danger-600">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name', $supplier->name) }}" required maxlength="120" class="input @error('name') input-invalid @enderror" placeholder="Nama toko atau penyedia">
                        @error('name')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="contact_person" class="label">Narahubung</label>
                        <input id="contact_person" name="contact_person" type="text" value="{{ old('contact_person', $supplier->contact_person) }}" maxlength="100" class="input @error('contact_person') input-invalid @enderror">
                        @error('contact_person')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="phone" class="label">Telepon</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone', $supplier->phone) }}" maxlength="30" class="input @error('phone') input-invalid @enderror" placeholder="08xxxxxxxxxx">
                        @error('phone')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="address" class="label">Alamat</label>
                        <textarea id="address" name="address" rows="2" maxlength="500" class="textarea @error('address') input-invalid @enderror">{{ old('address', $supplier->address) }}</textarea>
                        @error('address')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="notes" class="label">Catatan</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="1000" class="textarea @error('notes') input-invalid @enderror" placeholder="Syarat pembayaran, jam operasional, atau catatan lain">{{ old('notes', $supplier->notes) }}</textarea>
                        @error('notes')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="flex items-center gap-2 text-sm text-ink-700">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" class="checkbox" @checked(old('is_active', $supplier->is_active ?? true))> Pemasok aktif
                        </label>
                        <p class="help-text">Pemasok nonaktif tidak muncul di pilihan pembelian baru.</p>
                    </div>
                </div>
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-line px-5 py-4 sm:flex-row sm:justify-end">
                <a href="{{ route('suppliers.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary"><x-icon name="save" class="h-4 w-4" />{{ $editing ? 'Simpan perubahan' : 'Tambah pemasok' }}</button>
            </div>
        </div>
    </form>
@endsection

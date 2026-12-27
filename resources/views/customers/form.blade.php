@extends('layouts.app')

@section('title', $customer->exists ? 'Ubah Pelanggan' : 'Tambah Pelanggan')

@section('content')
    @php $editing = $customer->exists; @endphp
    <x-page-header
        eyebrow="Pelanggan"
        :title="$editing ? 'Ubah data pelanggan' : 'Tambah pelanggan baru'"
        :subtitle="$editing ? 'Perubahan data pelanggan tercatat di log aktivitas.' : 'Lengkapi identitas pelanggan sebelum membuat pesanan. Kode pelanggan dibuat otomatis.'"
        :back="$editing ? route('customers.show', $customer) : route('customers.index')"
        :backLabel="$editing ? 'Kembali ke detail pelanggan' : 'Semua pelanggan'"
    />

    <form method="POST" action="{{ $editing ? route('customers.update', $customer) : route('customers.store') }}" class="max-w-3xl">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Identitas pelanggan</h2>
                @if ($editing)
                    <span class="font-mono text-xs text-ink-400">{{ $customer->customer_code }}</span>
                @endif
            </div>
            <div class="card-body space-y-5">
                <div class="form-grid">
                    <div>
                        <label for="name" class="label">Nama lengkap <span class="text-danger-600">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name', $customer->name) }}" required maxlength="120" class="input @error('name') input-invalid @enderror" placeholder="Contoh: Raka Pratama">
                        @error('name')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="whatsapp" class="label">Nomor WhatsApp <span class="text-danger-600">*</span></label>
                        <input id="whatsapp" name="whatsapp" type="tel" value="{{ old('whatsapp', $customer->whatsapp) }}" required class="input @error('whatsapp') input-invalid @enderror" placeholder="08xxxxxxxxxx">
                        <p class="help-text">Diawali 08, 628, atau +628. Spasi dan tanda hubung dihapus otomatis.</p>
                        @error('whatsapp')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="category" class="label">Kategori pelanggan <span class="text-danger-600">*</span></label>
                        <select id="category" name="category" required class="select @error('category') input-invalid @enderror">
                            @foreach (\App\Models\Customer::CATEGORIES as $key => $label)
                                <option value="{{ $key }}" @selected(old('category', $customer->category) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('category')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="area" class="label">Area / kecamatan</label>
                        <input id="area" name="area" type="text" value="{{ old('area', $customer->area) }}" maxlength="120" class="input @error('area') input-invalid @enderror" placeholder="Contoh: Sukolilo, Surabaya Utara">
                        @error('area')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="registered_at" class="label">Tanggal terdaftar</label>
                        <input id="registered_at" name="registered_at" type="date" value="{{ old('registered_at', $customer->registered_at?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" class="input @error('registered_at') input-invalid @enderror">
                        @error('registered_at')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="address" class="label">Alamat lengkap</label>
                        <textarea id="address" name="address" rows="2" maxlength="500" class="textarea @error('address') input-invalid @enderror" placeholder="Nama jalan, nomor rumah, patokan">{{ old('address', $customer->address) }}</textarea>
                        @error('address')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="notes" class="label">Catatan internal</label>
                        <textarea id="notes" name="notes" rows="3" maxlength="1000" class="textarea @error('notes') input-invalid @enderror" placeholder="Preferensi pelanggan, riwayat keluhan, atau informasi lain yang relevan">{{ old('notes', $customer->notes) }}</textarea>
                        <p class="help-text">Hanya terlihat oleh staf internal. Jangan menulis kata sandi atau data sensitif yang tidak perlu.</p>
                        @error('notes')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-line px-5 py-4 sm:flex-row sm:justify-end">
                <a href="{{ $editing ? route('customers.show', $customer) : route('customers.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary">
                    <x-icon :name="$editing ? 'save' : 'user-plus'" class="h-4 w-4" />{{ $editing ? 'Simpan perubahan' : 'Tambah pelanggan' }}
                </button>
            </div>
        </div>
    </form>
@endsection

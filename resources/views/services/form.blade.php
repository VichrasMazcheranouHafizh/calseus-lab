@extends('layouts.app')

@section('title', $service->exists ? 'Ubah Layanan' : 'Tambah Layanan')

@section('content')
    @php
        $editing = $service->exists;
        $histories = $histories ?? collect();
        $usedCount = $usedCount ?? 0;
    @endphp
    <x-page-header
        eyebrow="Katalog layanan"
        :title="$editing ? 'Ubah layanan' : 'Tambah layanan baru'"
        :subtitle="$editing ? 'Perubahan harga wajib disertai alasan dan tercatat dalam riwayat. Harga pada pesanan yang sudah disetujui tidak ikut berubah.' : 'Layanan baru langsung mendapat template SOP kosong yang dapat diatur kemudian.'"
        :back="$editing ? route('services.index') : route('services.index')"
        backLabel="Katalog layanan"
    />

    <div class="grid gap-5 xl:grid-cols-[1.5fr_1fr]">
        <div class="space-y-5">
            <form method="POST" action="{{ $editing ? route('services.update', $service) : route('services.store') }}">
                @csrf
                @if ($editing) @method('PUT') @endif
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Informasi layanan</h2>
                        @if ($editing)<a href="{{ route('services.index') }}" class="link-muted text-xs font-semibold">Lihat katalog</a>@endif
                    </div>
                    <div class="card-body">
                        <div class="form-grid">
                            <div>
                                <label for="code" class="label">Kode layanan <span class="text-danger-600">*</span></label>
                                <input id="code" name="code" type="text" value="{{ old('code', $service->code) }}" required maxlength="20" class="input font-mono uppercase @error('code') input-invalid @enderror" placeholder="Contoh: DC">
                                <p class="help-text">Huruf kapital, angka, tanda hubung, atau garis bawah. Harus unik.</p>
                                @error('code')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="name" class="label">Nama layanan <span class="text-danger-600">*</span></label>
                                <input id="name" name="name" type="text" value="{{ old('name', $service->name) }}" required maxlength="100" class="input @error('name') input-invalid @enderror" placeholder="Contoh: Deep Clean">
                                @error('name')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="category" class="label">Kategori <span class="text-danger-600">*</span></label>
                                <select id="category" name="category" required class="select @error('category') input-invalid @enderror">
                                    @foreach (\App\Models\Service::CATEGORIES as $key => $label)
                                        <option value="{{ $key }}" @selected(old('category', $service->category) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="estimated_hours" class="label">Estimasi pengerjaan (jam)</label>
                                <input id="estimated_hours" name="estimated_hours" type="number" min="1" max="2000" step="1" value="{{ old('estimated_hours', $service->estimated_hours) }}" class="input @error('estimated_hours') input-invalid @enderror" placeholder="Contoh: 4">
                                @error('estimated_hours')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="description" class="label">Deskripsi</label>
                                <textarea id="description" name="description" rows="3" maxlength="1000" class="textarea @error('description') input-invalid @enderror" placeholder="Penjelasan singkat cakupan layanan">{{ old('description', $service->description) }}</textarea>
                                @error('description')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-5">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Harga</h2>
                            <p class="mt-0.5 text-xs text-ink-500">Isi harga maksimum hanya bila layanan memiliki rentang harga (mis. Recolour, ReGlue).</p>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="form-grid">
                            <div>
                                <label for="price_min" class="label">Harga minimum (Rp) <span class="text-danger-600">*</span></label>
                                <input id="price_min" name="price_min" type="number" min="0" step="500" value="{{ old('price_min', $service->price_min !== null ? (int) $service->price_min : '') }}" required class="input @error('price_min') input-invalid @enderror">
                                @error('price_min')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="price_max" class="label">Harga maksimum (Rp)</label>
                                <input id="price_max" name="price_max" type="number" min="0" step="500" value="{{ old('price_max', $service->price_max !== null ? (int) $service->price_max : '') }}" class="input @error('price_max') input-invalid @enderror">
                                <p class="help-text">Kosongkan bila harga tunggal.</p>
                                @error('price_max')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                            @if ($editing)
                                <div class="sm:col-span-2">
                                    <label for="price_reason" class="label">Alasan perubahan harga</label>
                                    <input id="price_reason" name="price_reason" type="text" value="{{ old('price_reason') }}" maxlength="255" class="input @error('price_reason') input-invalid @enderror" placeholder="Wajib diisi bila harga berubah">
                                    <p class="help-text">Harga saat ini {{ $service->priceLabel() }}. Perubahan harga tercatat di riwayat dan log aktivitas.</p>
                                    @error('price_reason')<p class="error-text">{{ $message }}</p>@enderror
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="card mt-5">
                    <div class="card-header"><h2 class="card-title">Pengaturan tampilan</h2></div>
                    <div class="card-body">
                        <div class="form-grid">
                            <div>
                                <label for="sort_order" class="label">Urutan tampil</label>
                                <input id="sort_order" name="sort_order" type="number" min="0" max="9999" step="1" value="{{ old('sort_order', $service->sort_order ?? 0) }}" class="input @error('sort_order') input-invalid @enderror">
                                <p class="help-text">Angka kecil tampil lebih dahulu di katalog dan pilihan pesanan.</p>
                                @error('sort_order')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                            <div class="flex items-center sm:pt-6">
                                <label class="flex items-center gap-2 text-sm text-ink-700">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" class="checkbox" @checked(old('is_active', $service->is_active ?? true))> Layanan aktif
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col-reverse gap-2 border-t border-line px-5 py-4 sm:flex-row sm:justify-between">
                        <a href="{{ route('services.index') }}" class="btn-secondary">Batal</a>
                        <div class="flex flex-wrap gap-2">
                            @if ($editing && $service->sopTemplate)
                                <a href="{{ route('sop.edit', $service->sopTemplate) }}" class="btn-secondary"><x-icon name="list-checks" class="h-4 w-4" />Atur template SOP</a>
                            @endif
                            <button type="submit" class="btn-primary"><x-icon name="save" class="h-4 w-4" />{{ $editing ? 'Simpan perubahan' : 'Tambah layanan' }}</button>
                        </div>
                    </div>
                </div>
            </form>

            @if ($editing)
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Ubah harga cepat</h2>
                            <p class="mt-0.5 text-xs text-ink-500">Khusus perubahan harga. Alasan wajib diisi dan tercatat di riwayat.</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('services.price.update', $service) }}" class="card-body">
                        @csrf
                        @method('PUT')
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label for="quick_price_min" class="label">Harga minimum (Rp) <span class="text-danger-600">*</span></label>
                                <input id="quick_price_min" name="price_min" type="number" min="0" step="500" value="{{ old('price_min', (int) $service->price_min) }}" required class="input">
                            </div>
                            <div>
                                <label for="quick_price_max" class="label">Harga maksimum (Rp)</label>
                                <input id="quick_price_max" name="price_max" type="number" min="0" step="500" value="{{ old('price_max', $service->price_max !== null ? (int) $service->price_max : '') }}" class="input">
                            </div>
                            <div>
                                <label for="quick_reason" class="label">Alasan <span class="text-danger-600">*</span></label>
                                <input id="quick_reason" name="reason" type="text" value="{{ old('reason') }}" required maxlength="255" class="input" placeholder="Mis. kenaikan harga bahan">
                            </div>
                        </div>
                        <div class="mt-3 flex justify-end">
                            <button type="submit" class="btn-secondary"><x-icon name="badge-dollar-sign" class="h-4 w-4" />Simpan harga baru</button>
                        </div>
                    </form>
                </div>
            @endif
        </div>

        <div class="space-y-5">
            @if ($editing)
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Ringkasan penggunaan</h2>
                        <x-badge tone="beige">{{ $usedCount }} layanan pada pesanan</x-badge>
                    </div>
                    <div class="card-body space-y-3 text-sm text-ink-600">
                        <p>Layanan ini telah dirujuk pada <span class="font-semibold text-ink-900">{{ $usedCount }}</span> baris layanan pesanan (termasuk riwayat).</p>
                        <p class="text-xs leading-relaxed text-ink-500">Layanan yang masih dipakai pesanan berjalan tidak dapat dihapus, hanya dinonaktifkan. Menonaktifkan layanan membuatnya tidak muncul di pilihan rekomendasi baru tanpa mengubah pesanan lama.</p>
                        <form method="POST" action="{{ route('services.destroy', $service) }}" x-confirm="'Arsipkan layanan {{ $service->name }}? Layanan tidak akan muncul di pilihan baru. Tindakan ini hanya dapat dibatalkan lewat database.'">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger-soft btn-sm w-full"><x-icon name="trash-2" class="h-3.5 w-3.5" />Arsipkan layanan</button>
                        </form>
                    </div>
                </div>

                <div class="card overflow-hidden">
                    <div class="card-header">
                        <h2 class="card-title">Riwayat perubahan harga</h2>
                        <span class="text-xs text-ink-500">{{ $histories->count() }} catatan terakhir</span>
                    </div>
                    @if ($histories->isEmpty())
                        <div class="card-body text-sm text-ink-500">Belum ada perubahan harga yang tercatat.</div>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($histories as $history)
                                <li class="px-5 py-3.5 text-xs">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-semibold text-ink-900">{{ $history->changedBy?->name ?? 'Sistem' }}</span>
                                        <span class="text-ink-400">{{ format_datetime($history->created_at) }}</span>
                                    </div>
                                    <p class="mt-1 text-ink-600">
                                        <span class="text-ink-400 line-through">{{ rupiah($history->old_price_min) }}@if ($history->old_price_max !== null) – {{ rupiah($history->old_price_max) }}@endif</span>
                                        <x-icon name="arrow-right" class="mx-1 inline h-3 w-3" />
                                        <span class="font-semibold text-ink-900">{{ rupiah($history->new_price_min) }}@if ($history->new_price_max !== null) – {{ rupiah($history->new_price_max) }}@endif</span>
                                    </p>
                                    <p class="mt-1 text-ink-500">{{ $history->reason }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @else
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Panduan singkat</h2></div>
                    <div class="card-body space-y-3 text-xs leading-relaxed text-ink-500">
                        <p><span class="font-semibold text-ink-800">Kode layanan</span> dipakai pada setiap baris layanan pesanan sebagai arsip, sehingga perubahan nama tidak memengaruhi riwayat.</p>
                        <p><span class="font-semibold text-ink-800">Rentang harga</span> membatasi harga yang boleh diisi operator saat memberi rekomendasi. Harga final tetap ditetapkan per pesanan.</p>
                        <p><span class="font-semibold text-ink-800">Template SOP</span> dibuat otomatis. Langkah wajib harus dicentang sebelum layanan dapat ditandai selesai.</p>
                        <p>Semua perubahan katalog tercatat di log aktivitas owner.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

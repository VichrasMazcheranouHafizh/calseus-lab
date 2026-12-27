@extends('layouts.app')

@section('title', $content->exists ? 'Sunting Konten' : 'Tambah Konten')

@section('content')
    @php
        $statuses = \App\Models\MarketingContent::STATUSES;
        $channels = \App\Models\MarketingContent::CHANNELS;
        $types = \App\Models\MarketingContent::TYPES;
        $editing = $content->exists;
        $currentStatus = old('status', $content->status ?? 'draft');
    @endphp

    <x-page-header
        eyebrow="Pemasaran"
        :title="$editing ? 'Sunting konten' : 'Tambah konten'"
        :subtitle="$editing ? 'Perbarui rencana konten, status, jadwal, atau berkas pendukung.' : 'Buat rencana konten atau materi promosi baru. Status Terbit akan mencatat waktu terbit pertama kali.'"
        :back="route('marketing.contents.index')"
        backLabel="Konten & promo"
    />

    <form method="POST" action="{{ $editing ? route('marketing.contents.update', $content) : route('marketing.contents.store') }}" enctype="multipart/form-data" class="grid gap-5 xl:grid-cols-[1.5fr_1fr]" x-data="{ status: @js($currentStatus) }">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="space-y-5">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Isi konten</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Judul, kanal, jenis, dan materi konten.</p>
                    </div>
                </div>
                <div class="card-body space-y-4">
                    <div>
                        <label for="title" class="label">Judul <span class="text-danger-600">*</span></label>
                        <input id="title" name="title" type="text" value="{{ old('title', $content->title) }}" required maxlength="150" class="input @error('title') input-invalid @enderror" placeholder="Mis. Promo Deep Clean awal bulan">
                        @error('title')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="channel" class="label">Kanal <span class="text-danger-600">*</span></label>
                            <select id="channel" name="channel" required class="select @error('channel') input-invalid @enderror">
                                @foreach ($channels as $key => $label)
                                    <option value="{{ $key }}" @selected(old('channel', $content->channel) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('channel')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="type" class="label">Jenis konten <span class="text-danger-600">*</span></label>
                            <select id="type" name="type" required class="select @error('type') input-invalid @enderror">
                                @foreach ($types as $key => $label)
                                    <option value="{{ $key }}" @selected(old('type', $content->type) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('type')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div>
                        <label for="content" class="label">Naskah / catatan konten</label>
                        <textarea id="content" name="content" rows="9" maxlength="5000" class="textarea @error('content') input-invalid @enderror" placeholder="Tulis caption, poin kampanye, atau catatan produksi konten di sini.">{{ old('content', $content->content) }}</textarea>
                        @error('content')<p class="error-text">{{ $message }}</p>@enderror
                        <p class="help-text">Opsional, maksimal 5.000 karakter.</p>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Berkas pendukung</h2>
                        <p class="mt-0.5 text-xs text-ink-500">Opsional. Materi promosi, foto produk, atau PDF katalog. Maksimal 4 MB.</p>
                    </div>
                </div>
                <div class="card-body space-y-3">
                    @if ($editing && $content->file_path)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-canvas/60 px-3.5 py-3">
                            <a href="{{ route('marketing.contents.file', $content) }}" target="_blank" rel="noopener" class="link inline-flex min-w-0 items-center gap-2 text-xs font-semibold">
                                <x-icon name="paperclip" class="h-4 w-4 shrink-0" /><span class="truncate">{{ $content->file_name ?: 'Berkas saat ini' }}</span>
                            </a>
                            <label class="inline-flex items-center gap-2 text-xs text-ink-600">
                                <input type="checkbox" name="remove_file" value="1" class="checkbox" @checked(old('remove_file'))>Hapus berkas saat ini
                            </label>
                        </div>
                    @endif
                    <div>
                        <label for="file" class="label">{{ $editing && $content->file_path ? 'Ganti berkas (opsional)' : 'Pilih berkas (opsional)' }}</label>
                        <input id="file" name="file" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="block w-full text-xs text-ink-600 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-paper">
                        @error('file')<p class="error-text">{{ $message }}</p>@enderror
                        <p class="help-text">Format JPG, PNG, WEBP, atau PDF. Berkas disimpan privat dan tidak dapat diakses tanpa login.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-5">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Status &amp; jadwal</h2></div>
                <div class="card-body space-y-4">
                    <div>
                        <label for="status" class="label">Status <span class="text-danger-600">*</span></label>
                        <select id="status" name="status" x-model="status" required class="select @error('status') input-invalid @enderror">
                            @foreach ($statuses as $key => $label)
                                <option value="{{ $key }}" @selected($currentStatus === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div x-show="status === 'scheduled'" x-cloak>
                        <label for="scheduled_for" class="label">Tanggal tayang <span class="text-danger-600">*</span></label>
                        <input id="scheduled_for" name="scheduled_for" type="date" value="{{ old('scheduled_for', optional($content->scheduled_for)->format('Y-m-d')) }}" class="input @error('scheduled_for') input-invalid @enderror">
                        @error('scheduled_for')<p class="error-text">{{ $message }}</p>@enderror
                        <p class="help-text">Wajib diisi bila status Terjadwal.</p>
                    </div>
                    <div class="rounded-xl bg-canvas px-3.5 py-3 text-[11px] leading-relaxed text-ink-500">
                        <p><span class="font-semibold text-ink-700">Draf</span> — masih disusun.</p>
                        <p class="mt-1"><span class="font-semibold text-ink-700">Terjadwal</span> — rencana tayang pada tanggal yang dipilih.</p>
                        <p class="mt-1"><span class="font-semibold text-ink-700">Terbit</span> — sudah tayang; waktu terbit dicatat otomatis saat pertama kali diubah ke Terbit.</p>
                        <p class="mt-1"><span class="font-semibold text-ink-700">Diarsipkan</span> — tidak aktif lagi dan tidak memiliki waktu terbit.</p>
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-line px-5 py-4 sm:flex-row sm:justify-end">
                    <a href="{{ route('marketing.contents.index') }}" class="btn-ghost">Batal</a>
                    <button type="submit" class="btn-primary"><x-icon name="save" class="h-4 w-4" />{{ $editing ? 'Simpan perubahan' : 'Simpan konten' }}</button>
                </div>
            </div>
        </div>
    </form>
@endsection

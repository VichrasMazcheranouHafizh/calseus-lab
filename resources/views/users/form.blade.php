@extends('layouts.app')

@section('title', $user->exists ? 'Sunting Pengguna' : 'Tambah Pengguna')

@section('content')
    @php
        $editing = $user->exists;
        $isSelf = $editing && $user->id === auth()->id();
    @endphp

    <x-page-header
        eyebrow="Administrasi"
        :title="$editing ? 'Sunting pengguna' : 'Tambah pengguna'"
        :subtitle="$isSelf ? 'Anda menyunting akun sendiri. Peran dan status aktif tidak dapat diubah dari formulir ini.' : 'Atur identitas, peran, dan akses akun. Kata sandi disimpan dalam bentuk hash dan tidak dapat dilihat kembali.'"
        :back="route('users.index')"
        backLabel="Pengguna & peran"
    />

    <form method="POST" action="{{ $editing ? route('users.update', $user) : route('users.store') }}" class="grid gap-5 xl:grid-cols-[1.4fr_1fr]">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Identitas &amp; akses</h2>
                    <p class="mt-0.5 text-xs text-ink-500">Email digunakan untuk login. Gunakan alamat yang aktif.</p>
                </div>
            </div>
            <div class="card-body grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="label">Nama lengkap <span class="text-danger-600">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required maxlength="120" class="input @error('name') input-invalid @enderror" placeholder="Nama staf">
                    @error('name')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="email" class="label">Email login <span class="text-danger-600">*</span></label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="150" autocomplete="off" class="input @error('email') input-invalid @enderror" placeholder="nama@calseuslab.test">
                    @error('email')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="phone" class="label">Nomor telepon / WhatsApp</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" maxlength="30" class="input @error('phone') input-invalid @enderror" placeholder="08xxxxxxxxxx">
                    @error('phone')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="role_id" class="label">Peran <span class="text-danger-600">*</span></label>
                    <select id="role_id" name="role_id" required @disabled($isSelf) class="select @error('role_id') input-invalid @enderror">
                        <option value="">— Pilih peran —</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" @selected((string) old('role_id', $user->role_id) === (string) $role->id)>{{ $role->name }} ({{ $role->slug }})</option>
                        @endforeach
                    </select>
                    @if ($isSelf)
                        <input type="hidden" name="role_id" value="{{ $user->role_id }}">
                        <p class="help-text">Peran akun sendiri tidak dapat diubah.</p>
                    @endif
                    @error('role_id')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="customer_id" class="label">Data pelanggan</label>
                    <select id="customer_id" name="customer_id" class="select @error('customer_id') input-invalid @enderror">
                        <option value="">- Bukan akun pelanggan -</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) old('customer_id', $user->customer_id) === (string) $customer->id)>{{ $customer->customer_code }} — {{ $customer->name }}</option>
                        @endforeach
                    </select>
                    <p class="help-text">Wajib dipilih jika peran akun adalah Pelanggan. Satu data pelanggan hanya dapat terhubung ke satu akun.</p>
                    @error('customer_id')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <span class="label">Status akun</span>
                    <label class="mt-1 flex cursor-pointer items-start gap-2.5 rounded-xl border border-line bg-canvas/50 px-3.5 py-2.5 {{ $isSelf ? 'cursor-not-allowed opacity-70' : '' }}">
                        <input type="hidden" name="is_active" value="0">
                        <input id="is_active" name="is_active" type="checkbox" value="1" class="checkbox mt-0.5" @checked(old('is_active', $user->is_active ?? true)) @disabled($isSelf)>
                        <span class="text-xs leading-relaxed text-ink-600">Akun aktif dapat login sesuai perannya. Nonaktifkan saat staf berhenti atau cuti panjang.</span>
                    </label>
                    @if ($isSelf)
                        <input type="hidden" name="is_active" value="1">
                        <p class="help-text">Anda tidak dapat menonaktifkan akun sendiri.</p>
                    @endif
                    @error('is_active')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <p class="label">Ringkasan hak akses peran</p>
                    <div class="grid gap-2 rounded-xl border border-line bg-canvas/40 p-3.5 text-[11px] leading-relaxed text-ink-500 sm:grid-cols-2">
                        <p><span class="font-semibold text-ink-800">Owner</span> — seluruh modul, pengguna, pengaturan, laporan, dan log aktivitas.</p>
                        <p><span class="font-semibold text-ink-800">Operator</span> — pesanan, pelanggan, inspeksi, Care Passport, pengerjaan, QC, SOP, dan baca stok/layanan.</p>
                        <p><span class="font-semibold text-ink-800">Finance</span> — pembayaran, pengeluaran, aset, persediaan, pemasok, laporan keuangan; baca pesanan &amp; pelanggan.</p>
                        <p><span class="font-semibold text-ink-800">Marketing</span> — insight pemasaran dan konten/promo; tidak mengakses data pelanggan maupun keuangan.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-5">
            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Kata sandi</h2>
                        <p class="mt-0.5 text-xs text-ink-500">{{ $editing ? 'Biarkan kosong bila tidak ingin mengubah kata sandi.' : 'Wajib diisi untuk pengguna baru.' }}</p>
                    </div>
                </div>
                <div class="card-body space-y-4">
                    <div>
                        <label for="password" class="label">Kata sandi {{ $editing ? '' : '*' }}</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" @required(! $editing) minlength="10" class="input @error('password') input-invalid @enderror">
                        @error('password')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="label">Ulangi kata sandi {{ $editing ? '' : '*' }}</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" @required(! $editing) minlength="10" class="input">
                    </div>
                    <ul class="space-y-1.5 rounded-xl bg-canvas px-3.5 py-3 text-[11px] leading-relaxed text-ink-500">
                        <li class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-olive-700" />Minimal 10 karakter.</li>
                        <li class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-olive-700" />Mengandung huruf dan angka.</li>
                        <li class="flex items-start gap-2"><x-icon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-olive-700" />Tidak dapat dilihat kembali setelah disimpan.</li>
                    </ul>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-line px-5 py-4 sm:flex-row sm:justify-end">
                    <a href="{{ route('users.index') }}" class="btn-ghost">Batal</a>
                    <button type="submit" class="btn-primary"><x-icon name="save" class="h-4 w-4" />{{ $editing ? 'Simpan perubahan' : 'Buat pengguna' }}</button>
                </div>
            </div>
        </div>
    </form>
@endsection

@extends('layouts.app')

@section('title', 'Profil & Kata Sandi')

@section('content')
    <x-page-header eyebrow="Akun" title="Profil & Kata Sandi" subtitle="Informasi akun Anda dan pengaturan ulang kata sandi. Peran dan status akun hanya dapat diubah oleh owner." />

    <div class="grid gap-5 lg:grid-cols-[1fr_1.1fr]">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Informasi akun</h2>
                <x-badge tone="dark">{{ $user->roleLabel() }}</x-badge>
            </div>
            <div class="card-body space-y-4">
                <div class="flex items-center gap-4">
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-ink-900 text-lg font-bold text-paper">{{ $user->initials() }}</span>
                    <div class="min-w-0">
                        <p class="truncate text-base font-semibold text-ink-900">{{ $user->name }}</p>
                        <p class="truncate text-sm text-ink-500">{{ $user->email }}</p>
                    </div>
                </div>
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div class="card-subtle p-3">
                        <dt class="text-xs text-ink-500">Telepon</dt>
                        <dd class="mt-0.5 font-medium text-ink-900">{{ $user->phone ?: '—' }}</dd>
                    </div>
                    <div class="card-subtle p-3">
                        <dt class="text-xs text-ink-500">Status</dt>
                        <dd class="mt-0.5"><x-badge :tone="$user->is_active ? 'olive' : 'danger'">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge></dd>
                    </div>
                    <div class="card-subtle p-3">
                        <dt class="text-xs text-ink-500">Login terakhir</dt>
                        <dd class="mt-0.5 font-medium text-ink-900">{{ format_datetime($user->last_login_at) }}</dd>
                    </div>
                    <div class="card-subtle p-3">
                        <dt class="text-xs text-ink-500">Terdaftar sejak</dt>
                        <dd class="mt-0.5 font-medium text-ink-900">{{ format_date($user->created_at) }}</dd>
                    </div>
                </dl>
                <p class="text-xs leading-relaxed text-ink-500">
                    Perlu mengubah nama, email, atau peran? Hubungi owner agar diubah melalui menu Pengguna & Peran. Setiap perubahan tercatat di log aktivitas.
                </p>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Ubah kata sandi</h2>
                <x-icon name="key-round" class="h-4 w-4 text-ink-400" />
            </div>
            <form method="POST" action="{{ route('profile.password') }}" class="card-body space-y-4" autocomplete="off">
                @csrf
                @method('PUT')
                <div>
                    <label for="current_password" class="label">Kata sandi saat ini</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input @error('current_password') input-invalid @enderror">
                    @error('current_password')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="label">Kata sandi baru</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password" class="input @error('password') input-invalid @enderror">
                    <p class="help-text">Minimal 10 karakter, mengandung huruf dan angka.</p>
                    @error('password')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="label">Ulangi kata sandi baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
                </div>
                <div class="flex justify-end pt-1">
                    <button type="submit" class="btn-primary">
                        <x-icon name="shield-check" class="h-4 w-4" />Simpan kata sandi
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

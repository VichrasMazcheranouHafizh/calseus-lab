@extends('layouts.app')

@section('title', 'Pengguna & Peran')

@section('content')
    @php
        $hasFilters = collect($filters)->filter(fn ($v) => $v !== '')->isNotEmpty();
        $me = auth()->id();
    @endphp

    <x-page-header
        eyebrow="Administrasi"
        title="Pengguna & peran"
        subtitle="Kelola akun staf dan hak akses berdasarkan peran. Peran menentukan menu dan tindakan yang diizinkan di seluruh sistem."
    >
        <x-slot:actions>
            <a href="{{ route('activity.index') }}" class="btn-secondary"><x-icon name="scroll-text" class="h-4 w-4" />Log aktivitas</a>
            <a href="{{ route('users.create') }}" class="btn-primary"><x-icon name="user-plus" class="h-4 w-4" />Tambah pengguna</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('users.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_auto]">
            <div>
                <label for="q" class="label">Cari nama atau email</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Mis. nama staf atau @calseuslab" class="input">
            </div>
            <div>
                <label for="role" class="label">Peran</label>
                <select id="role" name="role" class="select">
                    <option value="">Semua peran</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected($filters['role'] === (string) $role->id)>{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="label">Status akun</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-secondary h-[38px]"><x-icon name="filter" class="h-3.5 w-3.5" />Terapkan</button>
                @if ($hasFilters)
                    <a href="{{ route('users.index') }}" class="btn-ghost btn-sm h-[38px]">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($roles as $role)
            <div class="card p-5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-semibold text-ink-900">{{ $role->name }}</p>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-canvas text-ink-500"><x-icon name="{{ ['owner' => 'crown', 'operator' => 'hammer', 'finance' => 'wallet', 'marketing' => 'megaphone'][$role->slug] ?? 'user-round' }}" class="h-4 w-4" /></span>
                </div>
                <p class="mt-1.5 text-xs leading-relaxed text-ink-500">{{ $role->description ?: 'Peran sistem.' }}</p>
                <p class="mt-3 text-[11px] text-ink-400"><span class="font-mono">{{ $role->slug }}</span> · {{ $users->where('role_id', $role->id)->count() }} pada halaman ini</p>
            </div>
        @endforeach
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <div>
                <h2 class="card-title">Daftar pengguna</h2>
                <p class="mt-0.5 text-xs text-ink-500">Sistem harus selalu memiliki minimal satu owner aktif. Anda tidak dapat menonaktifkan atau mengubah peran akun sendiri.</p>
            </div>
            <span class="text-xs text-ink-500">{{ $users->total() }} pengguna</span>
        </div>
        @if ($users->isEmpty())
            <x-empty-state icon="users" title="Tidak ada pengguna" :description="$hasFilters ? 'Tidak ada pengguna yang cocok dengan filter. Ubah atau hapus filter.' : 'Tambahkan akun staf untuk mulai bekerja.'">
                <x-slot:action>
                    @if ($hasFilters)
                        <a href="{{ route('users.index') }}" class="btn-secondary btn-sm">Hapus filter</a>
                    @else
                        <a href="{{ route('users.create') }}" class="btn-primary btn-sm"><x-icon name="user-plus" class="h-3.5 w-3.5" />Tambah pengguna</a>
                    @endif
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Peran</th>
                            <th>Telepon</th>
                            <th>Status</th>
                            <th>Login terakhir</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-beige text-xs font-bold text-ink-900">{{ $user->initials() }}</span>
                                        <div class="min-w-0">
                                            <p class="font-medium text-ink-900">{{ $user->name }}@if ($user->id === $me) <span class="ml-1 rounded bg-sand px-1.5 py-0.5 text-[10px] font-semibold text-ink-500">Anda</span>@endif</p>
                                            <p class="text-[11px] text-ink-400">Bergabung {{ format_date($user->created_at) }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-xs text-ink-700">{{ $user->email }}</td>
                                <td><x-badge :tone="['owner' => 'dark', 'operator' => 'info', 'finance' => 'olive', 'marketing' => 'beige'][$user->role?->slug ?? ''] ?? 'neutral'">{{ $user->role?->name ?? '—' }}</x-badge></td>
                                <td class="text-xs text-ink-600">{{ $user->phone ?: '—' }}</td>
                                <td><x-badge :tone="$user->is_active ? 'olive' : 'neutral'">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                                <td class="whitespace-nowrap text-xs text-ink-500">{{ $user->last_login_at ? format_datetime($user->last_login_at) : 'Belum pernah' }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('users.edit', $user) }}" class="btn-icon" title="Sunting pengguna" aria-label="Sunting {{ $user->name }}"><x-icon name="pencil" class="h-4 w-4" /></a>
                                        @if ($user->id !== $me)
                                            <form method="POST" action="{{ route('users.toggle', $user) }}" x-confirm="'{{ $user->is_active ? 'Nonaktifkan akses pengguna ini? Pengguna tidak dapat login sampai diaktifkan kembali.' : 'Aktifkan kembali akses pengguna ini?' }}'">
                                                @csrf
                                                <button type="submit" class="btn-icon {{ $user->is_active ? 'hover:!border-danger-300 hover:!bg-danger-50 hover:!text-danger-700' : '' }}" title="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" aria-label="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $user->name }}">
                                                    <x-icon :name="$user->is_active ? 'user-x' : 'user-check'" class="h-4 w-4" />
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $users])
        @endif
    </div>
@endsection

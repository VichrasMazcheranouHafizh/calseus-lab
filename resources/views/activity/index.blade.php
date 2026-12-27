@extends('layouts.app')

@section('title', 'Log Aktivitas')

@section('content')
    @php
        $hasFilters = collect($filters)->filter(fn ($v) => $v !== '')->isNotEmpty();
        $actionTones = [
            'login' => 'info', 'logout' => 'neutral',
            'order' => 'dark', 'payment' => 'olive', 'refund' => 'danger',
            'expense' => 'beige', 'settings' => 'warning', 'user' => 'info',
            'marketing_content' => 'beige', 'material' => 'olive', 'asset' => 'beige',
        ];
        $toneFor = function (string $action) use ($actionTones) {
            $prefix = explode('.', $action)[0];
            return $actionTones[$prefix] ?? 'neutral';
        };
    @endphp

    <x-page-header
        eyebrow="Administrasi"
        title="Log aktivitas"
        subtitle="Jejak audit tindakan penting di sistem: login/logout, perubahan pesanan, pembayaran, pengeluaran, persediaan, pengaturan, pengguna, dan konten. Hanya owner yang dapat melihat halaman ini."
        :back="route('dashboard')"
        backLabel="Dasbor"
    >
        <x-slot:actions>
            <a href="{{ route('users.index') }}" class="btn-secondary"><x-icon name="user-cog" class="h-4 w-4" />Pengguna &amp; peran</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('activity.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <label for="q" class="label">Cari</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Deskripsi, aksi, atau subjek" class="input">
            </div>
            <div>
                <label for="user" class="label">Pengguna</label>
                <select id="user" name="user" class="select">
                    <option value="">Semua pengguna</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected($filters['user'] === (string) $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="action" class="label">Kategori aksi</label>
                <select id="action" name="action" class="select">
                    <option value="">Semua aksi</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected($filters['action'] === $action)>{{ $action }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="from" class="label">Dari tanggal</label>
                <input id="from" name="from" type="date" value="{{ $filters['from'] }}" class="input">
            </div>
            <div>
                <label for="to" class="label">Sampai tanggal</label>
                <input id="to" name="to" type="date" value="{{ $filters['to'] }}" class="input">
            </div>
            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-6">
                <button type="submit" class="btn-secondary h-[38px]"><x-icon name="filter" class="h-3.5 w-3.5" />Terapkan filter</button>
                @if ($hasFilters)
                    <a href="{{ route('activity.index') }}" class="btn-ghost btn-sm h-[38px]">Reset filter</a>
                @endif
                <span class="ml-auto self-center text-xs text-ink-400">Zona waktu Asia/Jakarta · {{ $logs->total() }} catatan</span>
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <div>
                <h2 class="card-title">Riwayat aktivitas</h2>
                <p class="mt-0.5 text-xs text-ink-500">Urut dari kejadian terbaru. Catatan log tidak dapat diubah atau dihapus dari aplikasi.</p>
            </div>
            <span class="text-xs text-ink-500">Halaman {{ $logs->currentPage() }} dari {{ $logs->lastPage() }}</span>
        </div>
        @if ($logs->isEmpty())
            <x-empty-state icon="scroll-text" title="Tidak ada catatan aktivitas" :description="$hasFilters ? 'Tidak ada log yang cocok dengan filter. Coba longgarkan filter tanggal atau pengguna.' : 'Aktivitas pengguna akan tercatat otomatis di sini.'">
                <x-slot:action>
                    @if ($hasFilters)
                        <a href="{{ route('activity.index') }}" class="btn-secondary btn-sm">Hapus filter</a>
                    @endif
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="table-wrap">
                <table class="table table-compact">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aksi</th>
                            <th>Deskripsi</th>
                            <th>Subjek</th>
                            <th>IP</th>
                            <th>Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="whitespace-nowrap text-xs text-ink-500">{{ format_datetime($log->created_at) }}</td>
                                <td class="whitespace-nowrap text-xs">
                                    @if ($log->user)
                                        <span class="font-medium text-ink-800">{{ $log->user->name }}</span>
                                        <span class="block text-[10px] text-ink-400">{{ $log->user->email }}</span>
                                    @else
                                        <span class="text-ink-400">Sistem</span>
                                    @endif
                                </td>
                                <td><x-badge :tone="$toneFor($log->action)"><span class="font-mono">{{ $log->action }}</span></x-badge></td>
                                <td class="max-w-md text-xs leading-relaxed text-ink-700">{{ $log->description }}</td>
                                <td class="whitespace-nowrap text-[11px] text-ink-500">
                                    @if ($log->subject_type)
                                        <span class="font-mono">{{ class_basename($log->subject_type) }}</span>
                                        @if ($log->subject_id)<span class="text-ink-400"> #{{ $log->subject_id }}</span>@endif
                                    @else
                                        <span class="text-ink-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap font-mono text-[11px] text-ink-400">{{ $log->ip_address ?: '—' }}</td>
                                <td>
                                    @if (! empty($log->properties))
                                        <details class="max-w-xs text-[11px] text-ink-600">
                                            <summary class="cursor-pointer font-semibold text-ink-500">Lihat</summary>
                                            <dl class="mt-1.5 space-y-1 rounded-lg bg-canvas px-2.5 py-2">
                                                @foreach ($log->properties as $key => $value)
                                                    <div class="flex gap-2">
                                                        <dt class="shrink-0 font-mono text-ink-400">{{ $key }}:</dt>
                                                        <dd class="break-all text-ink-700">{{ is_scalar($value) || $value === null ? (is_bool($value) ? ($value ? 'ya' : 'tidak') : ($value ?? '—')) : json_encode($value) }}</dd>
                                                    </div>
                                                @endforeach
                                            </dl>
                                        </details>
                                    @else
                                        <span class="text-xs text-ink-300">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $logs])
        @endif
    </div>
@endsection

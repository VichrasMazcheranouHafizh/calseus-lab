@extends('layouts.app')

@section('title', 'Konten & Promo')

@section('content')
    @php
        $statuses = \App\Models\MarketingContent::STATUSES;
        $channels = \App\Models\MarketingContent::CHANNELS;
        $hasFilters = collect($filters)->filter(fn ($v) => $v !== '')->isNotEmpty();
    @endphp

    <x-page-header
        eyebrow="Pemasaran"
        title="Konten & promo"
        subtitle="Kelola rencana konten media sosial, kampanye, katalog, testimoni, dan materi promosi. Berkas pendukung disimpan privat dan hanya dapat diakses melalui aplikasi."
    >
        <x-slot:actions>
            <a href="{{ route('marketing.insights') }}" class="btn-secondary"><x-icon name="trending-up" class="h-4 w-4" />Insight pemasaran</a>
            <a href="{{ route('marketing.contents.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Tambah konten</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card mb-5 p-4">
        <form method="GET" action="{{ route('marketing.contents.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_auto]">
            <div>
                <label for="q" class="label">Cari judul</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Mis. promo deep clean" class="input">
            </div>
            <div>
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }} ({{ $counts[$key] ?? 0 }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="channel" class="label">Kanal</label>
                <select id="channel" name="channel" class="select">
                    <option value="">Semua kanal</option>
                    @foreach ($channels as $key => $label)
                        <option value="{{ $key }}" @selected($filters['channel'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-secondary h-[38px]"><x-icon name="filter" class="h-3.5 w-3.5" />Terapkan</button>
                @if ($hasFilters)
                    <a href="{{ route('marketing.contents.index') }}" class="btn-ghost btn-sm h-[38px]">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="mb-5 flex flex-wrap gap-2">
        @foreach ($statuses as $key => $label)
            <a href="{{ route('marketing.contents.index', array_filter(['status' => $key])) }}"
               class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold transition {{ $filters['status'] === $key ? 'border-ink-900 bg-ink-900 text-paper' : 'border-line bg-paper text-ink-600 hover:border-line-strong hover:text-ink-900' }}">
                {{ $label }}
                <span class="rounded-full px-1.5 py-0.5 text-[10px] tabular-nums {{ $filters['status'] === $key ? 'bg-white/15 text-paper' : 'bg-sand text-ink-600' }}">{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <h2 class="card-title">Daftar konten</h2>
            <span class="text-xs text-ink-500">{{ $contents->total() }} konten</span>
        </div>
        @if ($contents->isEmpty())
            <x-empty-state icon="megaphone" :title="$hasFilters ? 'Tidak ada konten yang cocok' : 'Belum ada konten pemasaran'" :description="$hasFilters ? 'Ubah filter atau hapus pencarian untuk melihat konten lain.' : 'Mulai kelola rencana konten dan promo Calseus Lab dari sini.'">
                <x-slot:action>
                    @if ($hasFilters)
                        <a href="{{ route('marketing.contents.index') }}" class="btn-secondary btn-sm">Hapus filter</a>
                    @else
                        <a href="{{ route('marketing.contents.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="h-3.5 w-3.5" />Tambah konten</a>
                    @endif
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Kanal</th>
                            <th>Jenis</th>
                            <th>Status</th>
                            <th>Jadwal / terbit</th>
                            <th>Berkas</th>
                            <th>Diperbarui</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($contents as $content)
                            <tr>
                                <td>
                                    <p class="max-w-xs font-medium text-ink-900">{{ $content->title }}</p>
                                    @if ($content->content)
                                        <p class="mt-0.5 line-clamp-2 max-w-sm text-[11px] leading-relaxed text-ink-500">{{ \Illuminate\Support\Str::limit($content->content, 110) }}</p>
                                    @endif
                                    <p class="mt-0.5 text-[11px] text-ink-400">{{ $content->creator?->name ?? '—' }}</p>
                                </td>
                                <td class="text-xs text-ink-700">{{ $content->channelLabel() }}</td>
                                <td class="text-xs text-ink-700">{{ $content->typeLabel() }}</td>
                                <td><x-badge :tone="$content->statusTone()">{{ $content->statusLabel() }}</x-badge></td>
                                <td class="whitespace-nowrap text-xs text-ink-600">
                                    @if ($content->scheduled_for)
                                        <span class="block">Jadwal {{ format_date($content->scheduled_for) }}</span>
                                    @endif
                                    @if ($content->published_at)
                                        <span class="block text-olive-700">Terbit {{ format_datetime($content->published_at) }}</span>
                                    @endif
                                    @if (! $content->scheduled_for && ! $content->published_at)
                                        <span class="text-ink-400">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($content->file_path)
                                        <a href="{{ route('marketing.contents.file', $content) }}" target="_blank" rel="noopener" class="link inline-flex max-w-[150px] items-center gap-1 text-xs">
                                            <x-icon name="paperclip" class="h-3.5 w-3.5 shrink-0" /><span class="truncate">{{ $content->file_name ?: 'Berkas' }}</span>
                                        </a>
                                    @else
                                        <span class="text-xs text-ink-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-xs text-ink-500">{{ format_datetime($content->updated_at) }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a href="{{ route('marketing.contents.edit', $content) }}" class="btn-icon" title="Sunting konten" aria-label="Sunting konten {{ $content->title }}"><x-icon name="pencil" class="h-4 w-4" /></a>
                                        <form method="POST" action="{{ route('marketing.contents.destroy', $content) }}" x-confirm="'Hapus konten ini? Berkas pendukung juga akan dihapus permanen.'">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-icon-danger" title="Hapus konten" aria-label="Hapus konten {{ $content->title }}"><x-icon name="trash-2" class="h-4 w-4" /></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $contents])
        @endif
    </div>
@endsection

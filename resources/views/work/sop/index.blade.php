@extends('layouts.app')

@section('title', 'Template SOP')

@section('content')
    <x-page-header
        eyebrow="Pengerjaan"
        title="Template SOP"
        subtitle="Standar prosedur operasional per layanan. Saat pengerjaan dimulai, langkah SOP disalin ke checklist layanan sehingga perubahan template hanya berlaku untuk pengerjaan berikutnya."
        :back="route('work.index')"
        backLabel="Papan pengerjaan"
    />

    @if ($templates->isEmpty())
        <div class="card">
            <x-empty-state icon="list-checks" title="Belum ada template SOP" description="Tambahkan layanan terlebih dahulu; template SOP akan dibuat otomatis untuk setiap layanan." />
        </div>
    @else
        <div class="card overflow-hidden">
            <div class="card-header">
                <h2 class="card-title">Daftar template</h2>
                <span class="text-xs text-ink-500">{{ $templates->count() }} template</span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Layanan</th>
                            <th>Template</th>
                            <th class="text-center">Langkah</th>
                            <th class="text-center">Wajib</th>
                            <th>Status</th>
                            <th>Diperbarui</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($templates as $template)
                            @php $requiredCount = $template->steps->where('is_required', true)->count(); @endphp
                            <tr>
                                <td>
                                    <p class="font-medium text-ink-900">{{ $template->service?->name ?? 'Layanan dihapus' }}</p>
                                    <p class="font-mono text-[11px] text-ink-400">{{ $template->service?->code }} · {{ $template->service?->categoryLabel() }}</p>
                                </td>
                                <td>
                                    <p class="font-medium text-ink-800">{{ $template->name }}</p>
                                    @if ($template->description)<p class="mt-0.5 max-w-md text-xs text-ink-500">{{ \Illuminate\Support\Str::limit($template->description, 110) }}</p>@endif
                                </td>
                                <td class="text-center tabular-nums">{{ $template->steps->count() }}</td>
                                <td class="text-center tabular-nums">{{ $requiredCount }}</td>
                                <td><x-badge :tone="$template->is_active ? 'olive' : 'neutral'">{{ $template->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                                <td class="whitespace-nowrap text-xs text-ink-500">
                                    {{ format_datetime($template->updated_at) }}
                                    @if ($template->updater)<span class="block text-[11px] text-ink-400">{{ $template->updater->name }}</span>@endif
                                </td>
                                <td class="text-right">
                                    @if ($canManage)
                                        <a href="{{ route('sop.edit', $template) }}" class="btn-secondary btn-sm"><x-icon name="pencil" class="h-3.5 w-3.5" />Ubah</a>
                                    @else
                                        <span class="text-xs text-ink-400">Hanya owner</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection

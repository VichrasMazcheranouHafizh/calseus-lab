@props(['period', 'action' => null, 'presets' => null])
@php
    $presets = $presets ?: \App\Support\Period::PRESETS;
    $preserve = collect(request()->except(['period', 'start_date', 'end_date', 'page']))->filter(fn ($v) => is_string($v) || is_numeric($v));
@endphp
<form method="GET" action="{{ $action ?: url()->current() }}" x-data="{ preset: '{{ $period['preset'] }}' }" {{ $attributes->class(['flex flex-wrap items-end gap-2']) }}>
    @foreach ($preserve as $key => $value)
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endforeach
    <div>
        <label class="mb-1 block text-[11px] font-semibold tracking-wide text-ink-500 uppercase">Periode</label>
        <select name="period" x-model="preset" class="select w-48 py-1.5 text-[13px]">
            @foreach ($presets as $key => $label)
                <option value="{{ $key }}" @selected($period['preset'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div x-show="preset === 'custom'" x-cloak class="flex items-end gap-2">
        <div>
            <label class="mb-1 block text-[11px] font-semibold tracking-wide text-ink-500 uppercase">Dari</label>
            <input type="date" name="start_date" value="{{ $period['start_date'] }}" class="input w-40 py-1.5 text-[13px]">
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold tracking-wide text-ink-500 uppercase">Sampai</label>
            <input type="date" name="end_date" value="{{ $period['end_date'] }}" class="input w-40 py-1.5 text-[13px]">
        </div>
    </div>
    <button type="submit" class="btn-secondary btn-sm h-[34px]">
        <x-icon name="filter" class="h-3.5 w-3.5" />Terapkan
    </button>
    <span class="ml-1 self-center text-xs text-ink-400">{{ format_date($period['start']) }} – {{ format_date($period['end']) }}</span>
</form>

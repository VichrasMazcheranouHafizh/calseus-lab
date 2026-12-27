@props(['label', 'value', 'hint' => null, 'icon' => null, 'tone' => 'default', 'href' => null])
@php
    $valueTone = [
        'default' => 'text-ink-900',
        'olive' => 'text-olive-700',
        'danger' => 'text-danger-600',
        'warning' => 'text-warn-600',
        'info' => 'text-info-700',
    ][$tone] ?? 'text-ink-900';
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif class="stat-card {{ $href ? 'block transition hover:border-line-strong hover:shadow-pop' : '' }}">
    <div class="flex items-start justify-between gap-3">
        <p class="stat-label">{{ $label }}</p>
        @if ($icon)
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-canvas text-ink-500">
                <x-icon :name="$icon" class="h-4 w-4" />
            </span>
        @endif
    </div>
    <p class="stat-value {{ $valueTone }}">{{ $value }}</p>
    @if ($hint)
        <p class="mt-2 text-xs leading-relaxed text-ink-500">{{ $hint }}</p>
    @endif
</{{ $tag }}>

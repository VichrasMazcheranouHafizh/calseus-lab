@props(['tone' => 'neutral', 'dismissible' => false])
@php
    $classes = [
        'success' => 'flash-success',
        'warning' => 'flash-warning',
        'error' => 'flash-error',
        'info' => 'flash-info',
    ][$tone] ?? 'flash-info';
    $icons = ['success' => 'circle-check', 'warning' => 'triangle-alert', 'error' => 'circle-x', 'info' => 'info'];
@endphp
<div {{ $attributes->class([$classes, 'relative']) }} role="{{ $tone === 'error' ? 'alert' : 'status' }}">
    <x-icon :name="$icons[$tone] ?? 'info'" class="mt-0.5 h-4 w-4 shrink-0" />
    <div class="min-w-0 flex-1">{{ $slot }}</div>
    @if ($dismissible)
        <button type="button" class="shrink-0 rounded p-0.5 opacity-60 transition hover:opacity-100" data-dismiss aria-label="Tutup pesan">
            <x-icon name="x" class="h-4 w-4" />
        </button>
    @endif
</div>

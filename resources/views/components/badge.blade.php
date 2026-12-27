@props(['tone' => 'neutral', 'icon' => null])
@php
    $classes = [
        'neutral' => 'badge-neutral',
        'olive' => 'badge-olive',
        'warning' => 'badge-warning',
        'danger' => 'badge-danger',
        'info' => 'badge-info',
        'beige' => 'badge-beige',
        'dark' => 'badge-dark',
    ][$tone] ?? 'badge-neutral';
@endphp
<span {{ $attributes->class([$classes]) }}>
    @if ($icon)<x-icon :name="$icon" class="h-3 w-3" />@endif{{ $slot }}
</span>

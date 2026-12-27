@props(['name', 'class' => 'h-4 w-4'])
@php
    static $iconCache = [];
    $key = basename((string) $name);
    if (! array_key_exists($key, $iconCache)) {
        $path = resource_path('icons/'.$key.'.svg');
        $iconCache[$key] = is_file($path) ? file_get_contents($path) : null;
    }
    $svg = $iconCache[$key];
    if ($svg !== null) {
        $svg = preg_replace('/<!--.*?-->/s', '', $svg);
        $svg = preg_replace('/\sclass="[^"]*"/', '', $svg, 1);
        $svg = preg_replace('/\swidth="24"/', '', $svg, 1);
        $svg = preg_replace('/\sheight="24"/', '', $svg, 1);
        $svg = preg_replace('/<svg/', '<svg class="'.e($class).'" aria-hidden="true" focusable="false"', $svg, 1);
        $svg = preg_replace('/\s{2,}/', ' ', $svg);
    }
@endphp
@if ($svg !== null)
    {!! $svg !!}
@else
    <svg class="{{ $class }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/></svg>
@endif

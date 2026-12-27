@props(['bars' => [], 'format' => 'int', 'height' => 110, 'accent' => 'dark'])
@php
    $max = max(1, collect($bars)->max('value') ?? 1);
    $formatValue = function ($v) use ($format) {
        return $format === 'money' ? rupiah_compact($v) : number_short($v);
    };
@endphp
@if (count($bars) === 0)
    <p class="py-8 text-center text-sm text-ink-400">Belum ada data grafik.</p>
@else
    <div class="flex items-stretch gap-2 sm:gap-3">
        @foreach ($bars as $bar)
            @php
                $value = (float) ($bar['value'] ?? 0);
                $pct = $value > 0 ? max(($value / $max) * 100, 5) : 2;
                $barClass = $value > 0
                    ? ($accent === 'olive' ? 'bg-olive-500' : 'bg-ink-800')
                    : 'bg-line';
            @endphp
            <div class="group flex min-w-0 flex-1 flex-col items-center gap-1.5"
                 title="{{ $bar['full_label'] ?? $bar['label'] }}: {{ $format === 'money' ? rupiah($value) : number_short($value).' pasang' }}">
                <span class="text-[10px] font-semibold text-ink-500 tabular-nums">{{ $formatValue($value) }}</span>
                <div class="flex w-full items-end justify-center" style="height: {{ $height }}px">
                    <div class="w-full max-w-9 rounded-t-[5px] {{ $barClass }} transition-colors group-hover:opacity-80" style="height: {{ $pct }}%"></div>
                </div>
                <span class="max-w-full truncate text-[10px] font-medium text-ink-400">{{ $bar['label'] }}</span>
                @if (isset($bar['secondary']))
                    <span class="text-[10px] text-ink-300">{{ $bar['secondary'] }}</span>
                @endif
            </div>
        @endforeach
    </div>
@endif

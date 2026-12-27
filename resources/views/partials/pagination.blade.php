@if ($paginator->hasPages())
    <div class="flex flex-col items-center justify-between gap-3 border-t border-line px-5 py-4 sm:flex-row">
        <p class="text-xs text-ink-500">
            Menampilkan <span class="font-semibold text-ink-700">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-ink-700">{{ $paginator->lastItem() }}</span>
            dari <span class="font-semibold text-ink-700">{{ $paginator->total() }}</span> data
        </p>
        <nav class="flex items-center gap-1" aria-label="Navigasi halaman">
            @if ($paginator->onFirstPage())
                <span class="btn-icon pointer-events-none opacity-40"><x-icon name="chevron-left" class="h-4 w-4" /></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn-icon" aria-label="Sebelumnya"><x-icon name="chevron-left" class="h-4 w-4" /></a>
            @endif

            @php
                $current = $paginator->currentPage();
                $last = $paginator->lastPage();
                $start = max(1, $current - 2);
                $end = min($last, $current + 2);
                if ($start > 1) { $end = min($last, $end + ($start - 1)); $start = 1; }
                if ($end < $last) { $start = max(1, $start - ($last - $end)); $end = $last; }
            @endphp
            @for ($page = $start; $page <= $end; $page++)
                @if ($page === $current)
                    <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg bg-ink-900 px-2 text-xs font-semibold text-paper">{{ $page }}</span>
                @else
                    <a href="{{ $paginator->url($page) }}" class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-xs font-medium text-ink-600 transition hover:bg-sand">{{ $page }}</a>
                @endif
            @endfor

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn-icon" aria-label="Berikutnya"><x-icon name="chevron-right" class="h-4 w-4" /></a>
            @else
                <span class="btn-icon pointer-events-none opacity-40"><x-icon name="chevron-right" class="h-4 w-4" /></span>
            @endif
        </nav>
    </div>
@endif

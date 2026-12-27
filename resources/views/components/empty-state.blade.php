@props(['icon' => 'inbox', 'title', 'description' => null])
<div class="flex flex-col items-center justify-center px-6 py-12 text-center">
    <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-full border border-line bg-canvas text-ink-400">
        <x-icon :name="$icon" class="h-5 w-5" />
    </div>
    <p class="text-sm font-semibold text-ink-900">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-ink-500">{{ $description }}</p>
    @endif
    @if (isset($action) && ! $action->isEmpty())
        <div class="mt-4">{{ $action }}</div>
    @endif
</div>

@extends('layouts.portal')
@section('title', 'Notifikasi')
@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3"><div><p class="eyebrow">Pembaruan layanan</p><h1 class="mt-1 font-display text-3xl">Notifikasi</h1></div><form method="POST" action="{{ route('portal.notifications.read-all') }}">@csrf<button class="text-xs font-semibold text-olive-800 underline underline-offset-4">Tandai semua dibaca</button></form></div>
    <div class="mt-6 divide-y divide-line border-y border-line">
        @forelse ($notifications as $notification)
            <a href="{{ route('portal.notifications.read', $notification) }}" class="block py-4 {{ $notification->read_at ? 'opacity-65' : '' }}"><div class="flex items-start justify-between gap-4"><div><p class="text-sm {{ $notification->read_at ? '' : 'font-semibold' }}">{{ $notification->title }}</p><p class="mt-1 text-xs leading-5 text-ink-600">{{ $notification->body }}</p><p class="mt-2 text-[10px] text-ink-400">{{ $notification->created_at->translatedFormat('j F Y · H:i') }}</p></div>@unless ($notification->read_at)<span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-olive-700"></span>@endunless</div></a>
        @empty
            <p class="py-8 text-sm text-ink-500">Belum ada pembaruan.</p>
        @endforelse
    </div>
    @if ($notifications->hasPages())<div class="mt-5">{{ $notifications->links() }}</div>@endif
@endsection

@extends('layouts.portal')
@section('title', 'Ulasan Saya')
@section('content')
    <p class="eyebrow">Pengalaman Anda</p><h1 class="mt-1 font-display text-3xl">Ulasan saya</h1><p class="mt-2 text-sm text-ink-500">Ulasan terkait pesanan selesai ditinjau sebelum dapat ditampilkan ke publik.</p>
    @if ($completedOrders->isNotEmpty())
        <section class="mt-7"><h2 class="font-display text-xl">Pesanan yang dapat diulas</h2><div class="mt-3 divide-y divide-line border-y border-line">@foreach ($completedOrders as $order)<div class="grid gap-3 py-4 sm:grid-cols-[1fr_1fr] sm:items-start"><div><p class="font-semibold">{{ $order->order_number }}</p><p class="mt-1 text-xs text-ink-500">Selesai {{ $order->completed_at?->translatedFormat('j F Y') }}</p></div><form method="POST" action="{{ route('portal.reviews.store', $order) }}" class="space-y-2">@csrf
                    <label class="label">Rating</label><select name="rating" required class="select"><option value="">Pilih rating</option>@foreach (range(5, 1) as $rating)<option value="{{ $rating }}">{{ $rating }} dari 5 bintang</option>@endforeach</select>
                    <input name="title" required maxlength="120" class="input" placeholder="Judul ulasan"><textarea name="body" required minlength="10" maxlength="2000" rows="3" class="input" placeholder="Ceritakan pengalaman Anda"></textarea><button class="btn-secondary">Kirim ulasan</button>
                </form></div>@endforeach</div></section>
    @endif
    <section class="mt-8"><h2 class="font-display text-xl">Ulasan sebelumnya</h2><div class="mt-3 divide-y divide-line border-y border-line">@forelse ($reviews as $review)<article class="py-4"><div class="flex justify-between gap-3"><div><p class="font-semibold">{{ $review->title }} · {{ $review->rating }}/5</p><p class="mt-1 text-xs text-ink-500">{{ $review->order->order_number }} · {{ $review->created_at->translatedFormat('j F Y') }}</p></div><span class="text-xs">{{ $review->is_visible ? 'Ditampilkan' : ($review->moderated_at ? 'Tidak ditampilkan' : 'Menunggu moderasi') }}</span></div><p class="mt-3 whitespace-pre-line text-sm leading-6 text-ink-600">{{ $review->body }}</p>@if ($review->response)<p class="mt-3 border-l-2 border-olive-700 pl-3 text-xs leading-5"><span class="font-semibold">Tanggapan Calseus Lab</span><br>{{ $review->response }}</p>@endif</article>@empty<p class="py-5 text-sm text-ink-500">Belum ada ulasan.</p>@endforelse</div></section>
    @if ($reviews->hasPages())<div class="mt-5">{{ $reviews->links() }}</div>@endif
@endsection

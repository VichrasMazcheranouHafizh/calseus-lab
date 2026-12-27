@extends('layouts.app')
@section('title', 'Ulasan Pelanggan')
@section('content')
    <x-page-header eyebrow="Layanan pelanggan" title="Moderasi ulasan" subtitle="Ulasan ditampilkan pada website publik hanya setelah owner memoderasinya." />
    <div class="mb-5 flex gap-2">@foreach (['pending' => 'Menunggu', 'visible' => 'Ditampilkan', 'hidden' => 'Disembunyikan', 'all' => 'Semua'] as $key => $label)<a href="{{ route('reviews.admin.index', ['status' => $key]) }}" class="border px-3 py-2 text-xs font-semibold {{ $filter === $key ? 'border-ink-950 bg-ink-950 text-paper' : 'border-line bg-white text-ink-600' }}">{{ $label }}</a>@endforeach</div>
    <div class="space-y-4">@forelse ($reviews as $review)<article class="card"><div class="card-body"><div class="flex flex-wrap justify-between gap-3"><div><p class="font-semibold">{{ $review->title }} · {{ $review->rating }}/5</p><p class="mt-1 text-xs text-ink-500">{{ $review->customer->name }} · {{ $review->order->order_number }}</p></div><span class="text-xs">{{ $review->is_visible ? 'Publik' : ($review->moderated_at ? 'Disembunyikan' : 'Menunggu') }}</span></div><p class="mt-3 whitespace-pre-line text-sm leading-6 text-ink-700">{{ $review->body }}</p>
            <form method="POST" action="{{ route('reviews.admin.moderate', $review) }}" class="mt-4 grid gap-3 sm:grid-cols-[12rem_1fr_auto]">@csrf @method('PUT')
                <select name="is_visible" class="select"><option value="1" @selected($review->is_visible)>Tampilkan publik</option><option value="0" @selected(! $review->is_visible)>Sembunyikan</option></select>
                <input name="response" value="{{ old('response', $review->response) }}" maxlength="1000" class="input" placeholder="Tanggapan resmi (opsional)">
                <button class="btn-secondary">Simpan moderasi</button>
            </form>
        </div></article>@empty<div class="py-8 text-sm text-ink-500">Tidak ada ulasan pada filter ini.</div>@endforelse</div>
    @if ($reviews->hasPages())<div class="mt-5">{{ $reviews->links() }}</div>@endif
@endsection

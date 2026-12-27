@extends('layouts.portal')
@section('title', $order->order_number)
@section('content')
    <a href="{{ route('portal.orders.index') }}" class="text-xs font-semibold text-olive-800">← Pesanan saya</a>
    <div class="mt-5 flex flex-wrap items-start justify-between gap-4"><div><p class="eyebrow">Pesanan</p><h1 class="mt-1 font-display text-3xl">{{ $order->order_number }}</h1><p class="mt-2 text-sm text-ink-500">Dibuat {{ $order->created_at->translatedFormat('j F Y') }}@if ($order->estimated_completion_date) · Estimasi selesai {{ $order->estimated_completion_date->translatedFormat('j F Y') }}@endif</p></div><span class="font-semibold">{{ $order->status_label }}</span></div>
    @if ($order->status === \App\Models\Order::STATUS_WAITING_APPROVAL && $pendingServices->isNotEmpty())
        <section class="mt-7 border-l-2 border-olive-700 bg-white p-5 sm:p-6">
            <p class="eyebrow">Tindakan diperlukan</p><h2 class="mt-1 font-display text-2xl">Tinjau rekomendasi layanan.</h2><p class="mt-2 text-sm leading-6 text-ink-600">Pilih keputusan untuk setiap rekomendasi. Treatment dan harga hanya dilanjutkan sesuai layanan yang Anda setujui.</p>
            <form method="POST" action="{{ route('portal.orders.approval', $order) }}" class="mt-5">@csrf
                <div class="divide-y divide-line border-y border-line">@foreach ($pendingServices as $service)
                    <fieldset class="py-4"><legend class="font-semibold">{{ $service->service_name }} <span class="font-normal text-ink-500">· {{ $service->shoe->brand }} {{ $service->shoe->shoe_type }}</span></legend><p class="mt-1 text-sm font-semibold">{{ rupiah($service->price) }}</p>@if ($service->recommendation_reason)<p class="mt-2 text-xs leading-5 text-ink-600">{{ $service->recommendation_reason }}</p>@endif
                        <div class="mt-3 flex gap-5 text-xs"><label class="flex items-center gap-2"><input class="checkbox" type="radio" name="decisions[{{ $service->id }}]" value="approved" required> Setujui</label><label class="flex items-center gap-2"><input class="checkbox" type="radio" name="decisions[{{ $service->id }}]" value="rejected" required> Tolak</label></div>
                    </fieldset>
                @endforeach</div>
                <label for="approval_notes" class="label mt-4">Catatan / pertanyaan (opsional)</label><textarea id="approval_notes" name="approval_notes" rows="2" maxlength="1000" class="input"></textarea>
                <button class="btn-primary mt-4" onclick="return confirm('Kirim keputusan untuk seluruh rekomendasi?')">Kirim keputusan</button>
            </form>
            <details class="mt-6 border-t border-line pt-4">
                <summary class="cursor-pointer text-xs font-semibold text-olive-800">Belum yakin? Minta klarifikasi terlebih dahulu</summary>
                <form method="POST" action="{{ route('portal.orders.clarification', $order) }}" class="mt-3 space-y-3">@csrf
                    <label for="clarification_message" class="label">Pertanyaan untuk tim Calseus Lab</label>
                    <textarea id="clarification_message" name="message" rows="3" minlength="5" maxlength="1000" required class="textarea" placeholder="Contoh: apakah harga sudah termasuk penggantian sol?"></textarea>
                    <button class="btn-secondary">Kirim pertanyaan</button>
                </form>
            </details>
        </section>
    @endif
    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_19rem]">
        <div>
            <section><h2 class="font-display text-xl">Perkembangan pesanan</h2><ol class="mt-4 border-l border-line pl-5">@foreach ($timeline as $step)
                <li class="relative pb-5 last:pb-0"><span class="absolute -left-[1.55rem] top-1 h-2.5 w-2.5 rounded-full border {{ $step['current'] ? 'border-ink-950 bg-ink-950' : ($step['done'] ? 'border-olive-700 bg-olive-700' : 'border-ink-300 bg-paper') }}"></span><p class="text-sm {{ $step['current'] ? 'font-semibold' : 'text-ink-600' }}">{{ $step['label'] }}</p>@if ($step['at'])<p class="mt-1 text-xs text-ink-400">{{ $step['at']->translatedFormat('j F Y · H:i') }}</p>@endif</li>
            @endforeach</ol></section>
            <section class="mt-9"><h2 class="font-display text-xl">Sepatu dan dokumentasi</h2>
                @foreach ($order->shoes as $shoe)
                    <article class="mt-4 border-t border-line pt-4"><h3 class="font-semibold">{{ $shoe->brand ?: 'Sepatu' }} · {{ $shoe->shoe_type }}</h3><p class="mt-1 text-xs text-ink-500">{{ collect([$shoe->material, $shoe->color, $shoe->size ? 'Ukuran '.$shoe->size : null])->filter()->implode(' · ') }}</p>
                        @if ($shoe->inspection)<div class="mt-3 text-xs leading-5 text-ink-600"><p class="font-semibold">Ringkasan pemeriksaan</p><p>{{ $shoe->inspection->recommendation_notes ?: $shoe->inspection->damage_description ?: 'Pemeriksaan tercatat.' }}</p></div>@endif
                        @if ($shoe->orderServices->isNotEmpty())<div class="mt-3"><p class="text-xs font-semibold">Layanan</p><ul class="mt-1 space-y-1 text-xs text-ink-600">@foreach ($shoe->orderServices as $service)<li class="flex flex-wrap justify-between gap-2"><span>{{ $service->service_name }} · {{ $service->status_label }}</span><span>{{ rupiah($service->price) }}</span></li>@if ($service->treatmentRecord?->isCompleted() && $service->treatmentRecord->notes)<li class="ml-3 text-ink-500">{{ $service->treatmentRecord->notes }}</li>@endif @endforeach</ul></div>@endif
                        @if ($shoe->passport)<div class="mt-4 border-t border-line pt-3"><div class="flex flex-wrap items-center justify-between gap-3"><div><p class="text-xs font-semibold">Calseus Care Passport</p><p class="mt-1 text-xs text-ink-500">{{ $shoe->passport->passport_number }} · {{ $shoe->passport->qc_label }}</p></div><div class="flex gap-3 text-xs font-semibold"><a class="text-olive-800 underline" href="{{ route('portal.passports.show', $shoe->passport) }}">Lihat laporan</a><a class="text-olive-800 underline" href="{{ route('portal.passports.pdf', $shoe->passport) }}">Unduh PDF</a></div></div>
                            @if ($shoe->passport->photos->isNotEmpty())<div class="mt-3 grid grid-cols-2 gap-3">@foreach ($shoe->passport->photos as $photo)<figure><img src="{{ route('portal.photos.file', $photo) }}" alt="{{ $photo->type_label }}" class="aspect-[4/3] w-full object-cover"><figcaption class="mt-1 text-[10px] text-ink-500">{{ $photo->type_label }}</figcaption></figure>@endforeach</div>@endif
                        </div>@endif
                    </article>
                @endforeach
            </section>
        </div>
        <aside class="h-fit border border-line bg-white p-5"><h2 class="font-display text-xl">Tagihan &amp; pembayaran</h2>
            @php
                $paid = round((float) $order->payments->sum('signed_amount'), 2);
                $amount = $order->approved_total !== null ? (float) $order->approved_total : (float) $order->subtotal;
                $balance = max(0, $amount - $paid);
            @endphp
            <dl class="mt-4 space-y-3 text-xs"><div class="flex justify-between gap-3"><dt class="text-ink-500">Total disetujui</dt><dd class="font-semibold">{{ $order->approved_total !== null ? rupiah($amount) : 'Menunggu persetujuan' }}</dd></div><div class="flex justify-between gap-3"><dt class="text-ink-500">Pembayaran tercatat</dt><dd class="font-semibold">{{ rupiah($paid) }}</dd></div><div class="flex justify-between gap-3 border-t border-line pt-3"><dt class="text-ink-700">Sisa</dt><dd class="font-semibold">{{ rupiah($balance) }}</dd></div></dl>
            <p class="mt-4 text-[11px] leading-5 text-ink-500">Status pembayaran berubah setelah dicatat dan diverifikasi oleh tim Calseus Lab.</p>
            @if ($order->approved_total !== null || $order->status === \App\Models\Order::STATUS_COMPLETED)<a href="{{ route('portal.invoice.pdf', $order) }}" class="btn-secondary mt-4 w-full">Unduh invoice</a><a href="{{ route('portal.orders.payment', $order) }}" class="btn-ghost mt-2 w-full text-center">Payment center</a>@endif
            @if ($order->status === \App\Models\Order::STATUS_COMPLETED && ! $order->customerReview)<a href="{{ route('portal.reviews.index') }}" class="btn-ghost mt-3 w-full text-center">Tulis ulasan</a>@endif
        </aside>
    </div>
@endsection

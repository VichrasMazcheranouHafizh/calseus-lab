@extends('layouts.portal')
@section('title', 'Pembayaran '.$order->order_number)
@section('content')
    <a href="{{ route('portal.orders.show', $order) }}" class="text-xs font-semibold text-olive-800">← Kembali ke pesanan</a>
    <div class="mt-5"><p class="eyebrow">Payment center · {{ $order->order_number }}</p><h1 class="mt-1 font-display text-3xl">Pembayaran</h1></div>
    @php($summary = $order->paymentSummary())
    <section class="mt-6 grid gap-6 md:grid-cols-[1fr_1fr]">
        <div class="border-y border-line py-5"><h2 class="font-display text-xl">Ringkasan tagihan</h2><dl class="mt-4 space-y-3 text-sm">
            <div class="flex justify-between gap-3"><dt class="text-ink-500">Total yang disetujui</dt><dd class="font-semibold">{{ $order->approved_total !== null ? rupiah($order->approved_total) : 'Belum disetujui' }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-ink-500">Dibayar dan tercatat</dt><dd>{{ rupiah($summary['paid']) }}</dd></div>
            <div class="flex justify-between gap-3 border-t border-line pt-3"><dt class="font-semibold">Sisa</dt><dd class="font-semibold">{{ rupiah($summary['remaining']) }}</dd></div>
            <div class="flex justify-between gap-3"><dt class="text-ink-500">Status</dt><dd>{{ $summary['label'] }}</dd></div>
        </dl></div>
        <div class="border border-line bg-white p-5"><h2 class="font-display text-xl">Instruksi pembayaran</h2><p class="mt-3 whitespace-pre-line text-sm leading-6 text-ink-600">{{ $instructions }}</p><p class="mt-4 text-xs leading-5 text-ink-500">Upload bukti tidak otomatis mencatat pembayaran. Status dan saldo baru berubah setelah diverifikasi tim finance.</p></div>
    </section>
    @if ($order->approved_total !== null && $order->remainingBalance() > 0)
        <section class="mt-8 max-w-2xl"><h2 class="font-display text-xl">Kirim bukti pembayaran</h2><form method="POST" action="{{ route('portal.orders.payment-submissions.store', $order) }}" enctype="multipart/form-data" class="mt-4 border-t border-line pt-4">@csrf
            @if ($errors->any())<div class="alert-error mb-4">{{ $errors->first() }}</div>@endif
            <div class="grid gap-4 sm:grid-cols-2"><div><label for="amount" class="label">Nominal pembayaran</label><input id="amount" name="amount" type="number" min="1" max="{{ $order->remainingBalance() }}" step="0.01" required class="input"></div><div><label for="method" class="label">Metode</label><select id="method" name="method" required class="select">@foreach (\App\Models\Payment::METHODS as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div><div><label for="reference_number" class="label">Nomor referensi (opsional)</label><input id="reference_number" name="reference_number" maxlength="100" class="input"></div><div><label for="proof" class="label">Bukti pembayaran</label><input id="proof" name="proof" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" required class="input py-2 text-xs"><p class="help-text">JPG, PNG, WebP, atau PDF · Maks. 4 MB</p></div></div>
            <button class="btn-primary mt-4">Kirim untuk diverifikasi</button>
        </form></section>
    @endif
    <section class="mt-8"><h2 class="font-display text-xl">Riwayat pembayaran</h2><div class="mt-3 divide-y divide-line border-y border-line">
        @forelse ($order->payments as $payment)<div class="flex flex-wrap justify-between gap-3 py-3 text-sm"><div><p class="font-semibold">{{ rupiah($payment->amount) }} · {{ $payment->methodLabel() }}</p><p class="mt-1 text-xs text-ink-500">{{ $payment->paid_at->translatedFormat('j F Y · H:i') }} · {{ $payment->typeLabel() }}</p></div><span class="text-xs font-semibold">Tercatat</span></div>@empty<p class="py-4 text-sm text-ink-500">Belum ada pembayaran yang diverifikasi.</p>@endforelse
    </div></section>
    <section class="mt-8"><h2 class="font-display text-xl">Bukti yang diajukan</h2><div class="mt-3 divide-y divide-line border-y border-line">@forelse ($order->paymentSubmissions as $submission)<article class="py-4"><div class="flex flex-wrap justify-between gap-3"><div><p class="font-semibold">{{ rupiah($submission->amount) }} · {{ \App\Models\Payment::METHODS[$submission->method] ?? $submission->method }}</p><p class="mt-1 text-xs text-ink-500">{{ $submission->created_at->translatedFormat('j F Y · H:i') }}</p></div><span class="text-xs">{{ ['pending' => 'Menunggu verifikasi', 'verified' => 'Terverifikasi', 'rejected' => 'Perlu diperbaiki'][$submission->status] ?? $submission->status }}</span></div>@if ($submission->review_notes)<p class="mt-2 text-xs leading-5 text-ink-600">{{ $submission->review_notes }}</p>@endif</article>@empty<p class="py-4 text-sm text-ink-500">Belum ada bukti diajukan.</p>@endforelse</div></section>
@endsection

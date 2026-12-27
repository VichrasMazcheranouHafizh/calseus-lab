@extends('layouts.app')
@section('title', 'Verifikasi Pembayaran')
@section('content')
    <x-page-header eyebrow="Keuangan" title="Bukti pembayaran pelanggan" subtitle="Hanya pembayaran terverifikasi yang masuk ke ledger dan memperbarui saldo order." />
    <div class="space-y-4">@forelse ($submissions as $submission)<article class="card"><div class="card-body">
        <div class="flex flex-wrap items-start justify-between gap-4"><div><p class="font-semibold">{{ $submission->order->order_number }} · {{ $submission->customer->name }}</p><p class="mt-1 text-xs text-ink-500">{{ rupiah($submission->amount) }} · {{ \App\Models\Payment::METHODS[$submission->method] ?? $submission->method }} · {{ $submission->created_at->translatedFormat('j F Y H:i') }}</p>@if ($submission->reference_number)<p class="mt-1 text-xs text-ink-500">Referensi: {{ $submission->reference_number }}</p>@endif</div><span class="text-xs font-semibold">{{ ucfirst($submission->status) }}</span></div>
        <a href="{{ route('payment-submissions.proof', $submission) }}" target="_blank" rel="noopener" class="mt-3 inline-block text-xs font-semibold text-olive-800 underline">Lihat bukti privat</a>
        @if ($submission->status === 'pending')
            <div class="mt-4 grid gap-4 border-t border-line pt-4 md:grid-cols-2">
                <form method="POST" action="{{ route('payment-submissions.verify', $submission) }}" class="space-y-2">@csrf<label class="label">Catatan verifikasi (opsional)</label><input name="review_notes" maxlength="1000" class="input"><button class="btn-primary mt-2">Verifikasi &amp; catat pembayaran</button></form>
                <form method="POST" action="{{ route('payment-submissions.reject', $submission) }}" class="space-y-2">@csrf<label class="label">Alasan penolakan</label><input name="review_notes" required maxlength="1000" class="input"><button class="btn-ghost mt-2 text-danger-700">Tolak bukti</button></form>
            </div>
        @elseif ($submission->review_notes)<p class="mt-3 text-xs text-ink-600">Catatan: {{ $submission->review_notes }}</p>@endif
    </div></article>@empty<p class="py-8 text-sm text-ink-500">Belum ada bukti pembayaran pelanggan.</p>@endforelse</div>
    @if ($submissions->hasPages())<div class="mt-5">{{ $submissions->links() }}</div>@endif
@endsection

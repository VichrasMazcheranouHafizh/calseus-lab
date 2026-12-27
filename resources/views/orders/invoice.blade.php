@extends('layouts.print')

@section('title', 'Invoice ' . $order->order_number)

@section('back', route('orders.show', $order))
@section('back_label', 'Kembali ke pesanan')

@section('toolbar_actions')
    <a href="{{ route('orders.invoice.pdf', $order) }}" class="btn-secondary btn-sm">
        <x-icon name="download" class="h-3.5 w-3.5" />Unduh PDF
    </a>
@endsection

@php
    $customer = $order->customer;
    $services = $order->orderServices;
    $payments = $order->payments;
    $pay = $order->paymentSummary();
    $netPaid = $order->netPaid();
@endphp

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-6 border-b-2 border-ink-900 pb-6">
        <div>
            <p class="font-display text-4xl leading-none text-ink-950">{{ setting('store_name', 'Calseus Lab') }}</p>
            <p class="mt-1.5 text-[11px] font-semibold tracking-[0.18em] text-ink-500 uppercase">{{ setting('store_tagline', 'Shoe Care Management System') }}</p>
            <div class="mt-3 space-y-0.5 text-xs leading-relaxed text-ink-600">
                @if (setting('store_address'))<p>{{ setting('store_address') }}</p>@endif
                @if (setting('store_phone'))<p>WA: {{ setting('store_phone') }}</p>@endif
                @if (setting('store_instagram'))<p>Instagram: {{ setting('store_instagram') }}</p>@endif
            </div>
        </div>
        <div class="text-right">
            <p class="text-[11px] font-semibold tracking-[0.2em] text-ink-400 uppercase">Invoice</p>
            <p class="mt-1 font-mono text-lg font-semibold text-ink-950">{{ $order->order_number }}</p>
            <p class="mt-2 text-xs text-ink-500">Tanggal pesanan: {{ format_date($order->created_at) }}</p>
            <p class="text-xs text-ink-500">Disetujui: {{ format_date($order->approved_at) }}</p>
            @if ($order->completed_at)
                <p class="text-xs text-ink-500">Selesai: {{ format_date($order->completed_at) }}</p>
            @endif
            <p class="mt-1 inline-block rounded-md border border-line px-2 py-0.5 text-[11px] font-semibold text-ink-700">{{ $order->status_label }}</p>
        </div>
    </div>

    <div class="mt-6 grid gap-5 sm:grid-cols-2">
        <div>
            <p class="text-[10px] font-semibold tracking-[0.16em] text-ink-400 uppercase">Ditagihkan kepada</p>
            <p class="mt-1.5 text-sm font-semibold text-ink-950">{{ $customer?->name ?? 'Pelanggan' }}</p>
            <div class="mt-1 space-y-0.5 text-xs text-ink-600">
                @if ($customer?->customer_code)<p>Kode pelanggan: <span class="font-mono">{{ $customer->customer_code }}</span></p>@endif
                @if ($customer?->whatsapp)<p>WhatsApp: {{ $customer->whatsapp }}</p>@endif
            </div>
        </div>
        <div class="sm:text-right">
            <p class="text-[10px] font-semibold tracking-[0.16em] text-ink-400 uppercase">Ringkasan tagihan</p>
            <p class="mt-1.5 text-xs text-ink-600">Total disetujui: <span class="font-semibold text-ink-950">{{ rupiah($order->approved_total) }}</span></p>
            <p class="mt-0.5 text-xs text-ink-600">Dibayar (neto): <span class="font-semibold text-ink-950">{{ rupiah($netPaid) }}</span></p>
            <p class="mt-0.5 text-xs text-ink-600">Sisa tagihan: <span class="font-semibold {{ $pay['remaining'] > 0.009 ? 'text-danger-700' : 'text-olive-700' }}">{{ rupiah($pay['remaining']) }}</span></p>
            <p class="mt-1 text-[11px] font-semibold text-ink-500">Status pembayaran: {{ $pay['label'] }}</p>
        </div>
    </div>

    <div class="mt-6 overflow-hidden rounded-xl border border-line">
        <table class="w-full border-collapse text-left text-xs">
            <thead>
                <tr class="bg-canvas text-[10px] tracking-wide text-ink-500 uppercase">
                    <th class="px-3 py-2.5 font-semibold">Sepatu</th>
                    <th class="px-3 py-2.5 font-semibold">Layanan</th>
                    <th class="px-3 py-2.5 text-center font-semibold">Status</th>
                    <th class="px-3 py-2.5 text-right font-semibold">Harga</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($services as $service)
                    @php $shoe = $order->shoes->firstWhere('id', $service->order_shoe_id); @endphp
                    <tr class="border-t border-line align-top">
                        <td class="px-3 py-2.5">
                            <p class="font-medium text-ink-900">{{ $shoe?->label() ?? 'Sepatu' }}</p>
                            @if ($shoe?->identityLine())<p class="mt-0.5 text-[11px] text-ink-500">{{ $shoe->identityLine() }}</p>@endif
                        </td>
                        <td class="px-3 py-2.5">
                            <p class="font-medium text-ink-900">{{ $service->service_name }}@if ($service->is_additional)<span class="ml-1 text-[10px] font-semibold text-warn-700">tambahan</span>@endif</p>
                            <p class="mt-0.5 font-mono text-[10px] text-ink-400">{{ $service->service_code }}</p>
                        </td>
                        <td class="px-3 py-2.5 text-center text-[11px] text-ink-600">{{ $service->status_label }}</td>
                        <td class="px-3 py-2.5 text-right font-medium whitespace-nowrap text-ink-900 tabular-nums">{{ rupiah($service->price) }}</td>
                    </tr>
                @endforeach
                @if ($services->isEmpty())
                    <tr class="border-t border-line"><td colspan="4" class="px-3 py-4 text-center text-ink-400">Belum ada layanan.</td></tr>
                @endif
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-ink-900 bg-canvas/60">
                    <td colspan="3" class="px-3 py-3 text-right text-xs font-semibold text-ink-700">Total disetujui pelanggan</td>
                    <td class="px-3 py-3 text-right text-sm font-bold whitespace-nowrap text-ink-950 tabular-nums">{{ rupiah($order->approved_total) }}</td>
                </tr>
                <tr class="border-t border-line">
                    <td colspan="3" class="px-3 py-2 text-right text-[11px] text-ink-500">Telah dibayar (setelah pengembalian dana)</td>
                    <td class="px-3 py-2 text-right text-xs font-medium text-ink-700 tabular-nums">{{ rupiah($netPaid) }}</td>
                </tr>
                <tr class="border-t border-line">
                    <td colspan="3" class="px-3 py-2 text-right text-[11px] font-semibold text-ink-700">Sisa tagihan</td>
                    <td class="px-3 py-2 text-right text-xs font-bold text-ink-950 tabular-nums">{{ rupiah(max(0, (float) $order->approved_total - $netPaid)) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    @if ($payments->isNotEmpty())
        <div class="mt-6">
            <p class="text-[10px] font-semibold tracking-[0.16em] text-ink-400 uppercase">Riwayat pembayaran</p>
            <table class="mt-2 w-full border-collapse text-left text-xs">
                <thead>
                    <tr class="text-[10px] tracking-wide text-ink-400 uppercase">
                        <th class="py-1.5 pr-3 font-semibold">No. pembayaran</th>
                        <th class="py-1.5 pr-3 font-semibold">Tanggal</th>
                        <th class="py-1.5 pr-3 font-semibold">Jenis</th>
                        <th class="py-1.5 pr-3 font-semibold">Metode</th>
                        <th class="py-1.5 text-right font-semibold">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payments->sortBy('paid_at') as $payment)
                        <tr class="border-t border-line">
                            <td class="py-1.5 pr-3 font-mono text-[11px] text-ink-600">{{ $payment->payment_number }}</td>
                            <td class="py-1.5 pr-3 text-ink-600">{{ format_date($payment->paid_at) }}</td>
                            <td class="py-1.5 pr-3 text-ink-700">{{ $payment->typeLabel() }}</td>
                            <td class="py-1.5 pr-3 text-ink-600">{{ $payment->methodLabel() }}</td>
                            <td class="py-1.5 text-right tabular-nums {{ $payment->isRefund() ? 'text-danger-700' : 'text-ink-900' }}">{{ $payment->isRefund() ? '−' : '' }}{{ rupiah($payment->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="mt-8 flex flex-wrap items-end justify-between gap-6 border-t border-line pt-5">
        <div class="max-w-md text-xs leading-relaxed text-ink-500">
            <p>{{ setting('invoice_footer', 'Terima kasih telah merawat sepatu Anda bersama Calseus Lab.') }}</p>
            <p class="mt-1.5 text-[11px] text-ink-400">Harga yang tercantum adalah harga yang disetujui pelanggan dan terkunci pada pesanan ini.</p>
        </div>
        <div class="text-center text-xs text-ink-600">
            <p>Hormat kami,</p>
            <div class="h-14"></div>
            <p class="border-t border-ink-400 px-6 pt-1.5 font-semibold text-ink-900">{{ setting('store_name', 'Calseus Lab') }}</p>
        </div>
    </div>
@endsection

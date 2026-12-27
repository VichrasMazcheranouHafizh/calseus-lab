@php
    /** @var \App\Models\Order $order */
    $s = is_array($settings ?? null) ? $settings : [];
    $storeName = $s['store_name'] ?? 'Calseus Lab';
    $tagline = $s['store_tagline'] ?? 'Shoe Care Management System';
    $customer = $order->customer;
    $payments = $order->payments;
    $netPaid = $order->netPaid();
    $remaining = max(0, (float) $order->approved_total - $netPaid);
    $fmtDate = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->timezone(config('app.timezone'))->format('d/m/Y') : '-';
    $money = fn ($n) => 'Rp'.number_format((float) $n, 0, ',', '.');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        @page { margin: 34px 40px 44px 40px; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1c1b19; line-height: 1.45; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        .muted { color: #77736c; }
        .small { font-size: 8.5px; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .top { border-bottom: 2px solid #1c1b19; padding-bottom: 14px; }
        .top td { vertical-align: top; }
        .store-name { font-size: 26px; font-weight: bold; letter-spacing: 0.5px; margin: 0; }
        .tagline { font-size: 8px; letter-spacing: 2px; text-transform: uppercase; color: #77736c; margin-top: 3px; }
        .doc-title { font-size: 9px; letter-spacing: 3px; text-transform: uppercase; color: #77736c; text-align: right; }
        .doc-number { font-size: 14px; font-weight: bold; text-align: right; margin-top: 2px; }
        .right { text-align: right; }
        .center { text-align: center; }
        .section { margin-top: 20px; }
        .label { font-size: 7.5px; letter-spacing: 1.5px; text-transform: uppercase; color: #8a857d; margin-bottom: 4px; }
        .pill { display: inline-block; border: 1px solid #cfc9bf; border-radius: 3px; padding: 1px 6px; font-size: 8px; color: #4a4741; }
        .items th { background: #f4f1ea; color: #6e6a63; font-size: 7.5px; letter-spacing: 1px; text-transform: uppercase; text-align: left; padding: 6px 8px; }
        .items td { padding: 7px 8px; border-bottom: 1px solid #e3ded4; vertical-align: top; }
        .items .num { text-align: right; white-space: nowrap; }
        .items .ctr { text-align: center; }
        .strong { font-weight: bold; }
        .total-row td { padding: 8px; border-top: 1px solid #1c1b19; }
        .grand td { background: #f4f1ea; font-weight: bold; font-size: 11px; }
        .payments td { padding: 5px 6px; border-bottom: 1px solid #ebe6dd; }
        .payments th { font-size: 7.5px; letter-spacing: 1px; text-transform: uppercase; color: #8a857d; text-align: left; padding: 4px 6px; }
        .footer { margin-top: 26px; border-top: 1px solid #dcd6cc; padding-top: 12px; }
        .footer td { vertical-align: bottom; }
        .sign-line { border-top: 1px solid #8a857d; padding-top: 4px; width: 170px; text-align: center; margin-top: 52px; }
        .neg { color: #9a3b2e; }
    </style>
</head>
<body>
    <table class="top">
        <tr>
            <td style="width: 58%;">
                <p class="store-name">{{ $storeName }}</p>
                <p class="tagline">{{ $tagline }}</p>
                <p class="small muted" style="margin: 8px 0 0;">
                    @if (! empty($s['store_address'])){{ $s['store_address'] }}<br>@endif
                    @if (! empty($s['store_phone']))WA: {{ $s['store_phone'] }}<br>@endif
                    @if (! empty($s['store_instagram']))Instagram: {{ $s['store_instagram'] }}@endif
                </p>
            </td>
            <td style="width: 42%;" class="right">
                <p class="doc-title">Invoice</p>
                <p class="doc-number">{{ $order->order_number }}</p>
                <p class="small muted" style="margin: 6px 0 0;">
                    Tanggal pesanan: {{ $fmtDate($order->created_at) }}<br>
                    Disetujui: {{ $fmtDate($order->approved_at) }}<br>
                    @if ($order->completed_at)Selesai: {{ $fmtDate($order->completed_at) }}<br>@endif
                </p>
                <p style="margin-top: 6px;"><span class="pill">{{ $order->status_label }}</span></p>
            </td>
        </tr>
    </table>

    <table class="section">
        <tr>
            <td style="width: 60%; vertical-align: top;">
                <p class="label">Ditagihkan kepada</p>
                <p class="strong" style="font-size: 11px; margin: 0 0 2px;">{{ $customer?->name ?? 'Pelanggan' }}</p>
                <p class="small muted" style="margin: 0;">
                    @if ($customer?->customer_code)Kode pelanggan: {{ $customer->customer_code }}@endif
                    @if ($customer?->whatsapp) &nbsp;·&nbsp; WhatsApp: {{ $customer->whatsapp }}@endif
                </p>
            </td>
            <td style="width: 40%; vertical-align: top;" class="right">
                <p class="label">Ringkasan tagihan</p>
                <p class="small" style="margin: 0;">Total disetujui: <span class="strong">{{ $money($order->approved_total) }}</span></p>
                <p class="small" style="margin: 2px 0;">Dibayar (neto): <span class="strong">{{ $money($netPaid) }}</span></p>
                <p class="small" style="margin: 0;">Sisa tagihan: <span class="strong">{{ $money($remaining) }}</span></p>
                <p class="small muted" style="margin: 3px 0 0;">Status: {{ $order->paymentSummary()['label'] }}</p>
            </td>
        </tr>
    </table>

    <table class="items section">
        <thead>
            <tr>
                <th style="width: 30%;">Sepatu</th>
                <th style="width: 38%;">Layanan</th>
                <th style="width: 14%;" class="ctr">Status</th>
                <th style="width: 18%;" class="right">Harga</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->orderServices as $service)
                @php $shoe = $order->shoes->firstWhere('id', $service->order_shoe_id); @endphp
                <tr>
                    <td>
                        <span class="strong">{{ $shoe?->label() ?? 'Sepatu' }}</span>
                        @if ($shoe?->identityLine())<br><span class="small muted">{{ $shoe->identityLine() }}</span>@endif
                    </td>
                    <td>
                        <span class="strong">{{ $service->service_name }}</span>@if ($service->is_additional) <span class="small muted">(tambahan)</span>@endif
                        <br><span class="small muted mono">{{ $service->service_code }}</span>
                    </td>
                    <td class="ctr small">{{ $service->status_label }}</td>
                    <td class="num">{{ $money($service->price) }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="3" class="right strong">Total disetujui pelanggan</td>
                <td class="num strong">{{ $money($order->approved_total) }}</td>
            </tr>
            <tr>
                <td colspan="3" class="right small muted" style="padding: 6px 8px;">Telah dibayar (setelah pengembalian dana)</td>
                <td class="num small" style="padding: 6px 8px;">{{ $money($netPaid) }}</td>
            </tr>
            <tr class="grand">
                <td colspan="3" class="right">Sisa tagihan</td>
                <td class="num">{{ $money($remaining) }}</td>
            </tr>
        </tbody>
    </table>

    @if ($payments->isNotEmpty())
        <p class="label" style="margin-top: 20px;">Riwayat pembayaran</p>
        <table class="payments">
            <thead>
                <tr>
                    <th style="width: 24%;">No. pembayaran</th>
                    <th style="width: 16%;">Tanggal</th>
                    <th style="width: 20%;">Jenis</th>
                    <th style="width: 22%;">Metode</th>
                    <th style="width: 18%;" class="right">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payments->sortBy('paid_at') as $payment)
                    <tr>
                        <td class="mono small">{{ $payment->payment_number }}</td>
                        <td>{{ $fmtDate($payment->paid_at) }}</td>
                        <td>{{ $payment->typeLabel() }}</td>
                        <td>{{ $payment->methodLabel() }}</td>
                        <td class="right {{ $payment->isRefund() ? 'neg' : '' }}">{{ $payment->isRefund() ? '−' : '' }}{{ $money($payment->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="footer">
        <tr>
            <td style="width: 62%;">
                <p class="small muted" style="margin: 0;">{{ $s['invoice_footer'] ?? 'Terima kasih telah merawat sepatu Anda bersama Calseus Lab.' }}</p>
                <p class="small muted" style="margin: 4px 0 0;">Harga yang tercantum adalah harga yang disetujui pelanggan dan terkunci pada pesanan ini. Dokumen ini dibuat oleh sistem {{ $storeName }}.</p>
            </td>
            <td style="width: 38%;" class="center">
                <p class="small" style="margin: 0;">Hormat kami,</p>
                <p class="sign-line strong small">{{ $storeName }}</p>
            </td>
        </tr>
    </table>
</body>
</html>

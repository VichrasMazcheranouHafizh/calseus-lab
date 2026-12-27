@php
    /** @var array{title:string,subtitle:string,summary:array,tables:array,notes:array} $payload */
    $s = is_array($settings ?? null) ? $settings : [];
    $storeName = $s['store_name'] ?? 'Calseus Lab';
    $exporter = app(\App\Services\ReportExportService::class);
    $fmtDate = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->timezone(config('app.timezone'))->format('d/m/Y') : '-';
    $fmtDateTime = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->timezone(config('app.timezone'))->format('d/m/Y H:i') : '-';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $payload['title'] }}</title>
    <style>
        @page { margin: 30px 32px 42px 32px; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #1c1b19; line-height: 1.45; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        .muted { color: #77736c; }
        .small { font-size: 8px; }
        .tiny { font-size: 6.8px; }
        .strong { font-weight: bold; }
        .right { text-align: right; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .top { border-bottom: 2px solid #1c1b19; padding-bottom: 11px; }
        .top td { vertical-align: bottom; }
        .store { font-size: 22px; font-weight: bold; margin: 0; }
        .tag { font-size: 6.5px; letter-spacing: 1.8px; text-transform: uppercase; color: #77736c; margin: 2px 0 0; }
        .doc-type { font-size: 7px; letter-spacing: 1.8px; text-transform: uppercase; color: #8a857d; text-align: right; margin: 0; }
        .doc-title { font-size: 16px; font-weight: bold; text-align: right; margin: 2px 0 0; }
        .doc-sub { font-size: 8px; color: #77736c; text-align: right; margin: 3px 0 0; }
        h2 { font-size: 11.5px; margin: 16px 0 6px; padding-bottom: 3px; border-bottom: 1px solid #dcd6cc; }
        .summary td { padding: 4px 7px; border-bottom: 1px solid #ebe6dd; font-size: 8.5px; }
        .summary .label { color: #5f5b55; width: 28%; }
        .summary .val { text-align: right; font-weight: bold; white-space: nowrap; width: 22%; }
        .summary-box { border: 1px solid #dcd6cc; border-radius: 5px; margin-top: 12px; background: #f4f1ea; }
        .summary-box td { padding: 4px 8px; border-bottom: 1px solid #e3ded4; font-size: 8.5px; }
        .summary-box .label { color: #5f5b55; }
        .summary-box .val { text-align: right; font-weight: bold; white-space: nowrap; width: 24%; }
        .summary-box tr:last-child td { border-bottom: 0; }
        .tbl { margin-top: 2px; border: 1px solid #dcd6cc; }
        .tbl th { background: #f4f1ea; color: #5f5b55; font-size: 6.8px; letter-spacing: 0.6px; text-transform: uppercase; text-align: left; padding: 4px 5px; border-bottom: 1px solid #dcd6cc; }
        .tbl td { padding: 4px 5px; border-bottom: 1px solid #ebe6dd; vertical-align: top; font-size: 7.6px; }
        .tbl tr:last-child td { border-bottom: 0; }
        .tbl th.right, .tbl td.right { text-align: right; white-space: nowrap; }
        .tbl td.right { font-variant-numeric: tabular-nums; }
        .tbl kbd { font-family: inherit; }
        .empty { padding: 8px 6px; font-size: 8px; color: #8a857d; font-style: italic; }
        .notes { margin-top: 16px; border-top: 1px solid #dcd6cc; padding-top: 8px; }
        .notes p { margin: 0 0 3px; font-size: 7.5px; color: #6e6a63; }
        .footer { margin-top: 12px; font-size: 6.8px; color: #948f86; }
        .footer td { vertical-align: top; }
        .page-title { font-size: 8px; }
    </style>
</head>
<body>
    <table class="top">
        <tr>
            <td style="width: 58%;">
                <p class="store">{{ $storeName }}</p>
                <p class="tag">{{ $s['store_tagline'] ?? 'Shoe Care Management System' }}</p>
                <p class="small muted" style="margin: 5px 0 0;">
                    @if (! empty($s['store_address'])){{ $s['store_address'] }}@endif
                    @if (! empty($s['store_phone'])) · WA {{ $s['store_phone'] }}@endif
                    @if (! empty($s['store_instagram'])) · {{ $s['store_instagram'] }}@endif
                </p>
            </td>
            <td style="width: 42%;">
                <p class="doc-type">Laporan</p>
                <p class="doc-title">{{ $payload['title'] }}</p>
                <p class="doc-sub">{{ $payload['subtitle'] }}</p>
            </td>
        </tr>
    </table>

    @if (! empty($payload['summary']))
        <h2>Ringkasan</h2>
        <table class="summary-box">
            @foreach (collect($payload['summary'])->chunk(2) as $pair)
                <tr>
                    @foreach ($pair as $item)
                        <td class="label">{{ $item['label'] }}</td>
                        <td class="val">{{ $exporter->formatCell($item['value'] ?? null, $item['type'] ?? 'text') }}</td>
                    @endforeach
                    @if ($pair->count() < 2)
                        <td class="label"></td><td class="val"></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @endif

    @foreach ($payload['tables'] ?? [] as $table)
        @php $colCount = count($table['columns']); $isWide = $colCount > 8; @endphp
        <div style="page-break-inside: auto;">
            <h2>{{ $table['title'] }}</h2>
            @if (empty($table['rows']))
                <p class="empty">Tidak ada data pada periode ini.</p>
            @else
                <table class="tbl">
                    <thead>
                        <tr>
                            @foreach ($table['columns'] as $col)
                                @php $isNum = in_array($col['type'] ?? 'text', ['money', 'int', 'num2', 'num3', 'pct'], true); @endphp
                                <th class="{{ $isNum ? 'right' : '' }}">{{ $col['label'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($table['rows'] as $row)
                            <tr>
                                @foreach ($table['columns'] as $i => $col)
                                    @php
                                        $type = $col['type'] ?? 'text';
                                        $isNum = in_array($type, ['money', 'int', 'num2', 'num3', 'pct'], true);
                                        $cellText = $exporter->formatCell($row[$i] ?? null, $type);
                                    @endphp
                                    <td class="{{ $isNum ? 'right' : '' }} {{ $isWide ? 'tiny' : '' }}">{{ $cellText }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endforeach

    @if (! empty($payload['notes']))
        <div class="notes">
            <p class="strong" style="font-size: 7.5px; letter-spacing: 0.8px; text-transform: uppercase; color: #5f5b55;">Catatan</p>
            @foreach ($payload['notes'] as $note)
                <p>• {{ $note }}</p>
            @endforeach
        </div>
    @endif

    <table class="footer">
        <tr>
            <td style="width: 70%;">Dokumen dihasilkan otomatis oleh {{ $storeName }} dari transaksi yang tercatat. Baseline dan target proposal hanya acuan perencanaan, bukan transaksi aktual.</td>
            <td style="width: 30%; text-align: right;">Dicetak {{ $fmtDateTime(now()) }}</td>
        </tr>
    </table>
</body>
</html>

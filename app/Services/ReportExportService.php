<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\ExpenseCategory;
use Carbon\Carbon;

class ReportExportService
{
    public function __construct(
        private readonly AnalyticsService $analytics,
        private readonly FinancialReportService $financial,
    ) {}

    public const REPORTS = [
        'analytics' => 'Laporan Operasional & Analitik',
        'cash-flow' => 'Laporan Arus Kas',
        'profit-loss' => 'Laporan Laba Rugi',
        'cogs' => 'Laporan HPP per Layanan',
        'revenue' => 'Laporan Pendapatan per Layanan',
        'expenses' => 'Laporan Pengeluaran',
        'monthly' => 'Laporan Bulanan',
        'balance-sheet' => 'Neraca',
    ];

    /**
     * @return array{title: string, subtitle: string, summary: array<int, array<string, mixed>>, tables: array<int, array<string, mixed>>, notes: array<int, string>}
     */
    public function build(string $report, Carbon $start, Carbon $end, ?Carbon $asOf = null): array
    {
        return match ($report) {
            'analytics' => $this->analyticsReport($start, $end),
            'cash-flow' => $this->cashFlowReport($start, $end),
            'profit-loss' => $this->profitLossReport($start, $end),
            'cogs' => $this->cogsReport($start, $end),
            'revenue' => $this->revenueReport($start, $end),
            'expenses' => $this->expenseReport($start, $end),
            'monthly' => $this->monthlyReport($start, $end),
            'balance-sheet' => $this->balanceSheetReport($asOf ?: $end),
            default => throw new BusinessRuleException('Jenis laporan tidak dikenal.'),
        };
    }

    private function periodLabel(Carbon $start, Carbon $end): string
    {
        return 'Periode '.format_date($start).' – '.format_date($end);
    }

    private function analyticsReport(Carbon $start, Carbon $end): array
    {
        $a = $this->analytics->forPeriod($start, $end);

        return [
            'title' => 'Laporan Operasional & Analitik',
            'subtitle' => $this->periodLabel($start, $end),
            'summary' => [
                ['label' => 'Pesanan masuk (non-batal)', 'value' => $a['orders_count'], 'type' => 'int'],
                ['label' => 'Pasang sepatu masuk', 'value' => $a['shoes_count'], 'type' => 'int'],
                ['label' => 'Pesanan selesai', 'value' => $a['completed_orders'], 'type' => 'int'],
                ['label' => 'Omzet (pesanan selesai)', 'value' => $a['revenue'], 'type' => 'money'],
                ['label' => 'HPP bahan', 'value' => $a['cogs'], 'type' => 'money'],
                ['label' => 'Laba kotor', 'value' => $a['gross_profit'], 'type' => 'money'],
                ['label' => 'Beban operasional & penyusutan', 'value' => $a['operating_expenses'], 'type' => 'money'],
                ['label' => 'Surplus akuntansi', 'value' => $a['accounting_surplus'], 'type' => 'money'],
                ['label' => 'Estimasi tenaga kerja pemilik (nonkas)', 'value' => $a['owner_labor_cost'], 'type' => 'money'],
                ['label' => 'Surplus ekonomi', 'value' => $a['economic_surplus'], 'type' => 'money'],
                ['label' => 'Pelanggan aktif', 'value' => $a['active_customers'], 'type' => 'int'],
                ['label' => 'Pelanggan baru', 'value' => $a['new_customers'], 'type' => 'int'],
                ['label' => 'Pelanggan berulang', 'value' => $a['repeat_customers'], 'type' => 'int'],
                ['label' => 'Tingkat pelanggan berulang', 'value' => $a['repeat_rate'], 'type' => 'pct'],
                ['label' => 'Target pasang periode ini', 'value' => $a['period_target'], 'type' => 'int'],
                ['label' => 'Capaian target pasang', 'value' => $a['target_attainment_pct'], 'type' => 'pct'],
                ['label' => 'Jam kerja tercatat', 'value' => $a['active_hours'], 'type' => 'num2'],
                ['label' => 'Menit per layanan selesai', 'value' => $a['minutes_per_service'], 'type' => 'num2'],
            ],
            'tables' => [
                [
                    'title' => 'Kinerja Layanan (pesanan selesai)',
                    'columns' => [
                        ['label' => 'Layanan', 'type' => 'text'], ['label' => 'Qty', 'type' => 'int'],
                        ['label' => 'Omzet', 'type' => 'money'], ['label' => 'HPP Bahan', 'type' => 'money'],
                        ['label' => 'Margin', 'type' => 'money'], ['label' => 'Margin %', 'type' => 'pct'],
                    ],
                    'rows' => $a['service_performance']->map(fn ($r) => [$r['service_name'], $r['qty'], $r['revenue'], $r['material_cost'], $r['margin'], $r['margin_pct']])->all(),
                ],
                [
                    'title' => 'Layanan Terpopuler (pesanan masuk)',
                    'columns' => [
                        ['label' => 'Layanan', 'type' => 'text'], ['label' => 'Qty', 'type' => 'int'], ['label' => 'Nilai estimasi', 'type' => 'money'],
                    ],
                    'rows' => $a['popular_services']->map(fn ($r) => [$r['service_name'], $r['qty'], $r['estimated_value']])->all(),
                ],
                [
                    'title' => 'Pemakaian Bahan',
                    'columns' => [
                        ['label' => 'Bahan', 'type' => 'text'], ['label' => 'Satuan', 'type' => 'text'],
                        ['label' => 'Jumlah', 'type' => 'num3'], ['label' => 'Biaya', 'type' => 'money'], ['label' => 'Transaksi', 'type' => 'int'],
                    ],
                    'rows' => $a['material_usage']->map(fn ($r) => [$r['material_name'], $r['unit'], $r['quantity'], $r['cost'], $r['transactions']])->all(),
                ],
            ],
            'notes' => [
                'Omzet diakui saat pesanan selesai (completed_at). Baseline proposal (17 pasang/minggu) bukan data transaksi.',
                'Surplus akuntansi belum memperhitungkan tenaga kerja pemilik; surplus ekonomi mengurangkan estimasi tenaga kerja pemilik (nonkas).',
            ],
        ];
    }

    private function cashFlowReport(Carbon $start, Carbon $end): array
    {
        $cf = $this->financial->cashFlow($start, $end);
        if (! $cf['available']) {
            throw new BusinessRuleException($cf['reason'].' Lengkapi Pengaturan → Saldo Awal sebelum mengekspor laporan arus kas.');
        }

        return [
            'title' => 'Laporan Arus Kas',
            'subtitle' => $this->periodLabel($start, $end),
            'summary' => [
                ['label' => 'Saldo kas awal periode', 'value' => $cf['cash_beginning'], 'type' => 'money'],
                ['label' => 'Penerimaan pelanggan', 'value' => $cf['inflows'], 'type' => 'money'],
                ['label' => 'Pengembalian dana', 'value' => $cf['refunds'], 'type' => 'money'],
                ['label' => 'Pengeluaran kas (beban, persediaan, aset)', 'value' => $cf['expense_outflow'], 'type' => 'money'],
                ['label' => 'Arus kas bersih', 'value' => $cf['net'], 'type' => 'money'],
                ['label' => 'Saldo kas akhir periode', 'value' => $cf['cash_ending'], 'type' => 'money'],
            ],
            'tables' => [
                [
                    'title' => 'Penerimaan per Metode',
                    'columns' => [['label' => 'Metode', 'type' => 'text'], ['label' => 'Jumlah', 'type' => 'money']],
                    'rows' => collect($cf['inflow_by_method'])->map(fn ($r) => [$r['label'], $r['amount']])->all(),
                ],
                [
                    'title' => 'Pengeluaran Kas per Kategori',
                    'columns' => [
                        ['label' => 'Kategori', 'type' => 'text'], ['label' => 'Jenis', 'type' => 'text'],
                        ['label' => 'Transaksi', 'type' => 'int'], ['label' => 'Jumlah', 'type' => 'money'],
                    ],
                    'rows' => collect($cf['outflow_groups'])->map(fn ($r) => [$r['label'], ExpenseCategory::TYPE_LABELS[$r['type']] ?? $r['type'], $r['count'], $r['amount']])->all(),
                ],
                [
                    'title' => 'Rincian Penerimaan & Pengembalian Dana',
                    'columns' => [
                        ['label' => 'Nomor', 'type' => 'text'], ['label' => 'Tanggal', 'type' => 'text'], ['label' => 'Jenis', 'type' => 'text'],
                        ['label' => 'Metode', 'type' => 'text'], ['label' => 'Nominal (bertanda)', 'type' => 'money'],
                    ],
                    'rows' => $cf['payments']->map(fn ($p) => [
                        $p->payment_number, format_datetime($p->paid_at), $p->typeLabel(), $p->methodLabel(), $p->signed_amount,
                    ])->all(),
                ],
            ],
            'notes' => [
                'Pembelian persediaan dan aset merupakan arus keluar kas, tetapi bukan beban operasional pada laporan laba rugi.',
                'Tenaga kerja pemilik tidak dimasukkan sebagai arus kas keluar.',
            ],
        ];
    }

    private function profitLossReport(Carbon $start, Carbon $end): array
    {
        $pl = $this->financial->profitLoss($start, $end);

        return [
            'title' => 'Laporan Laba Rugi (Surplus Akuntansi)',
            'subtitle' => $this->periodLabel($start, $end),
            'summary' => [
                ['label' => 'Pendapatan (pesanan selesai)', 'value' => $pl['revenue'], 'type' => 'money'],
                ['label' => 'Harga pokok penjualan (bahan)', 'value' => $pl['cogs'], 'type' => 'money'],
                ['label' => 'Laba kotor', 'value' => $pl['gross_profit'], 'type' => 'money'],
                ['label' => 'Beban operasional (non-persediaan)', 'value' => $pl['operating_expenses'], 'type' => 'money'],
                ['label' => 'Penyusutan aset', 'value' => $pl['depreciation'], 'type' => 'money'],
                ['label' => 'Penghapusan bahan pesanan batal', 'value' => $pl['writeoff_cancelled'], 'type' => 'money'],
                ['label' => 'Total beban operasional', 'value' => $pl['total_operating_expenses'], 'type' => 'money'],
                ['label' => 'Surplus akuntansi', 'value' => $pl['accounting_surplus'], 'type' => 'money'],
                ['label' => 'Estimasi tenaga kerja pemilik (nonkas, '.format_duration((int) round($pl['owner_labor_seconds'])).')', 'value' => $pl['owner_labor_cost'], 'type' => 'money'],
                ['label' => 'Surplus ekonomi', 'value' => $pl['economic_surplus'], 'type' => 'money'],
            ],
            'tables' => [
                [
                    'title' => 'Rincian Beban Operasional per Kategori',
                    'columns' => [
                        ['label' => 'Kategori', 'type' => 'text'], ['label' => 'Transaksi', 'type' => 'int'], ['label' => 'Jumlah', 'type' => 'money'],
                    ],
                    'rows' => $pl['expense_groups']->map(fn ($r) => [$r['name'], $r['count'], $r['amount']])->all(),
                ],
                [
                    'title' => 'Pendapatan per Layanan',
                    'columns' => [
                        ['label' => 'Layanan', 'type' => 'text'], ['label' => 'Qty', 'type' => 'int'], ['label' => 'Pendapatan', 'type' => 'money'],
                    ],
                    'rows' => $pl['revenue_by_service']->map(fn ($r) => [$r['service_name'], $r['qty'], $r['revenue']])->all(),
                ],
            ],
            'notes' => [
                'Pembelian persediaan tidak langsung dibebankan; bahan diakui sebagai HPP saat pesanan selesai.',
                'Surplus ekonomi = surplus akuntansi dikurangi estimasi nilai waktu pemilik. Tenaga kerja pemilik bukan pengeluaran kas.',
                'Tarif tenaga kerja pemilik saat ini '.rupiah($pl['hourly_rate']).'/jam.',
            ],
        ];
    }

    private function cogsReport(Carbon $start, Carbon $end): array
    {
        $cogs = $this->financial->cogsReport($start, $end);

        return [
            'title' => 'Laporan HPP per Layanan',
            'subtitle' => $this->periodLabel($start, $end),
            'summary' => [
                ['label' => 'Total layanan selesai (qty)', 'value' => $cogs['total_qty'], 'type' => 'int'],
                ['label' => 'Total pendapatan', 'value' => $cogs['total_revenue'], 'type' => 'money'],
                ['label' => 'Total HPP bahan', 'value' => $cogs['total_cost'], 'type' => 'money'],
                ['label' => 'Total margin kotor', 'value' => $cogs['total_margin'], 'type' => 'money'],
            ],
            'tables' => [
                [
                    'title' => 'Ringkasan per Layanan',
                    'columns' => [
                        ['label' => 'Layanan', 'type' => 'text'], ['label' => 'Qty', 'type' => 'int'], ['label' => 'Pendapatan', 'type' => 'money'],
                        ['label' => 'HPP Bahan', 'type' => 'money'], ['label' => 'Margin', 'type' => 'money'], ['label' => 'Margin %', 'type' => 'pct'],
                    ],
                    'rows' => $cogs['summary']->map(fn ($r) => [$r['service_name'], $r['qty'], $r['revenue'], $r['cost'], $r['margin'], $r['margin_pct']])->all(),
                ],
                [
                    'title' => 'Rincian per Layanan Pesanan',
                    'columns' => [
                        ['label' => 'Pesanan', 'type' => 'text'], ['label' => 'Tanggal Selesai', 'type' => 'text'], ['label' => 'Pelanggan', 'type' => 'text'],
                        ['label' => 'Sepatu', 'type' => 'text'], ['label' => 'Layanan', 'type' => 'text'], ['label' => 'Harga', 'type' => 'money'],
                        ['label' => 'HPP Bahan', 'type' => 'money'], ['label' => 'Margin', 'type' => 'money'],
                    ],
                    'rows' => collect($cogs['rows'])->map(fn ($r) => [
                        $r['order_number'], format_date($r['completed_at']), $r['customer_code'], $r['shoe'], $r['service_name'], $r['price'], $r['material_cost'], $r['margin'],
                    ])->all(),
                ],
            ],
            'notes' => ['HPP bahan dihitung dari pemakaian bahan aktual pada tiap layanan dengan metode rata-rata tertimbang saat pemakaian.'],
        ];
    }

    private function revenueReport(Carbon $start, Carbon $end): array
    {
        $rev = $this->financial->revenueByService($start, $end);

        return [
            'title' => 'Laporan Pendapatan per Layanan',
            'subtitle' => $this->periodLabel($start, $end),
            'summary' => [
                ['label' => 'Total pendapatan', 'value' => $rev['total_revenue'], 'type' => 'money'],
                ['label' => 'Total layanan (qty)', 'value' => $rev['total_qty'], 'type' => 'int'],
            ],
            'tables' => [[
                'title' => 'Pendapatan per Layanan',
                'columns' => [
                    ['label' => 'Kode', 'type' => 'text'], ['label' => 'Layanan', 'type' => 'text'], ['label' => 'Qty', 'type' => 'int'],
                    ['label' => 'Rata-rata Harga', 'type' => 'money'], ['label' => 'Pendapatan', 'type' => 'money'], ['label' => 'Kontribusi %', 'type' => 'pct'],
                ],
                'rows' => $rev['rows']->map(fn ($r) => [$r['service_code'], $r['service_name'], $r['qty'], $r['avg_price'], $r['revenue'], $r['share_pct']])->all(),
            ]],
            'notes' => ['Pendapatan diakui saat pesanan selesai berdasarkan harga yang disetujui pelanggan (bukan harga katalog saat ini).'],
        ];
    }

    private function expenseReport(Carbon $start, Carbon $end): array
    {
        $rep = $this->financial->expenseReport($start, $end);

        return [
            'title' => 'Laporan Pengeluaran',
            'subtitle' => $this->periodLabel($start, $end),
            'summary' => [
                ['label' => 'Total tercatat', 'value' => $rep['total'], 'type' => 'money'],
                ['label' => 'Total kas keluar', 'value' => $rep['total_cash'], 'type' => 'money'],
                ['label' => 'Total nonkas', 'value' => $rep['total_non_cash'], 'type' => 'money'],
            ],
            'tables' => [
                [
                    'title' => 'Rekap per Kategori',
                    'columns' => [
                        ['label' => 'Kategori', 'type' => 'text'], ['label' => 'Jenis', 'type' => 'text'], ['label' => 'Transaksi', 'type' => 'int'], ['label' => 'Jumlah', 'type' => 'money'],
                    ],
                    'rows' => $rep['groups']->map(fn ($r) => [$r['name'], $r['type_label'], $r['count'], $r['amount']])->all(),
                ],
                [
                    'title' => 'Rincian Pengeluaran',
                    'columns' => [
                        ['label' => 'Nomor', 'type' => 'text'], ['label' => 'Tanggal', 'type' => 'text'], ['label' => 'Kategori', 'type' => 'text'],
                        ['label' => 'Keterangan', 'type' => 'text'], ['label' => 'Kas?', 'type' => 'text'], ['label' => 'Jumlah', 'type' => 'money'],
                    ],
                    'rows' => $rep['expenses']->map(fn ($e) => [
                        $e->expense_number, format_date($e->expense_date), $e->category?->name, $e->description, $e->is_cash ? 'Kas' : 'Nonkas', (float) $e->amount,
                    ])->all(),
                ],
            ],
            'notes' => ['Pengeluaran nonkas berasal dari penyesuaian persediaan (barang keluar/hilang) dan tidak mengurangi kas.'],
        ];
    }

    private function monthlyReport(Carbon $start, Carbon $end): array
    {
        $rep = $this->financial->monthlyReport($start, $end, 36);

        return [
            'title' => 'Laporan Bulanan (Laba Rugi & Arus Kas)',
            'subtitle' => $this->periodLabel($start, $end),
            'summary' => [
                ['label' => 'Total pendapatan', 'value' => $rep['totals']['revenue'], 'type' => 'money'],
                ['label' => 'Total HPP', 'value' => $rep['totals']['cogs'], 'type' => 'money'],
                ['label' => 'Total surplus akuntansi', 'value' => $rep['totals']['accounting_surplus'], 'type' => 'money'],
                ['label' => 'Total surplus ekonomi', 'value' => $rep['totals']['economic_surplus'], 'type' => 'money'],
                ['label' => 'Total arus kas bersih', 'value' => $rep['totals']['net_cash'], 'type' => 'money'],
            ],
            'tables' => [[
                'title' => 'Rekap per Bulan',
                'columns' => [
                    ['label' => 'Bulan', 'type' => 'text'], ['label' => 'Pesanan', 'type' => 'int'], ['label' => 'Pasang', 'type' => 'int'],
                    ['label' => 'Pendapatan', 'type' => 'money'], ['label' => 'HPP', 'type' => 'money'], ['label' => 'Laba Kotor', 'type' => 'money'],
                    ['label' => 'Beban Operasional', 'type' => 'money'], ['label' => 'Surplus Akuntansi', 'type' => 'money'],
                    ['label' => 'Tenaga Kerja Pemilik', 'type' => 'money'], ['label' => 'Surplus Ekonomi', 'type' => 'money'],
                    ['label' => 'Kas Masuk', 'type' => 'money'], ['label' => 'Kas Keluar', 'type' => 'money'], ['label' => 'Arus Kas Bersih', 'type' => 'money'],
                ],
                'rows' => collect($rep['rows'])->map(fn ($r) => [
                    $r['label'], $r['orders'], $r['shoes'], $r['revenue'], $r['cogs'], $r['gross_profit'], $r['operating_expenses'],
                    $r['accounting_surplus'], $r['owner_labor_cost'], $r['economic_surplus'], $r['cash_in'], $r['cash_out'], $r['net_cash'],
                ])->all(),
            ]],
            'notes' => ['Arus kas membutuhkan saldo kas awal di Pengaturan. Laba rugi tidak membutuhkannya.'],
        ];
    }

    private function balanceSheetReport(Carbon $asOf): array
    {
        $bs = $this->financial->balanceSheet($asOf);
        if (! $bs['available']) {
            throw new BusinessRuleException('Neraca belum dapat disusun: '.implode(' ', $bs['reasons']));
        }

        return [
            'title' => 'Neraca',
            'subtitle' => 'Per '.format_date($bs['as_of']).' (saldo awal '.format_date($bs['opening_date']).')',
            'summary' => [
                ['label' => 'Total Aset', 'value' => $bs['total_assets'], 'type' => 'money'],
                ['label' => 'Total Kewajiban', 'value' => $bs['total_liabilities'], 'type' => 'money'],
                ['label' => 'Total Ekuitas', 'value' => $bs['total_equity'], 'type' => 'money'],
                ['label' => 'Total Kewajiban + Ekuitas', 'value' => $bs['total_liabilities_and_equity'], 'type' => 'money'],
                ['label' => 'Selisih', 'value' => $bs['difference'], 'type' => 'money'],
            ],
            'tables' => [
                [
                    'title' => 'Aset',
                    'columns' => [['label' => 'Komponen', 'type' => 'text'], ['label' => 'Nilai', 'type' => 'money']],
                    'rows' => [
                        ['Kas', $bs['assets']['cash']],
                        ['Persediaan bahan', $bs['assets']['inventory']],
                        ['Barang dalam proses (bahan terpakai)', $bs['assets']['work_in_progress']],
                        ['Piutang usaha (pesanan selesai belum lunas)', $bs['assets']['receivable']],
                        ['Aset tetap (nilai buku)', $bs['assets']['equipment_net']],
                    ],
                ],
                [
                    'title' => 'Kewajiban & Ekuitas',
                    'columns' => [['label' => 'Komponen', 'type' => 'text'], ['label' => 'Nilai', 'type' => 'money']],
                    'rows' => [
                        ['Kewajiban awal', $bs['liabilities']['opening_liabilities']],
                        ['Titipan pelanggan / kelebihan bayar', $bs['liabilities']['customer_deposits']],
                        ['Ekuitas awal', $bs['equity']['opening_equity']],
                        ['Surplus akuntansi kumulatif', $bs['equity']['retained_surplus']],
                    ],
                ],
            ],
            'notes' => [
                $bs['balanced'] ? 'Neraca seimbang (aset = kewajiban + ekuitas).' : 'Neraca belum seimbang; selisih '.rupiah($bs['difference']).'. Periksa saldo awal dan transaksi.',
            ],
        ];
    }

    public function formatCell(mixed $value, string $type, bool $forCsv = false): string
    {
        if ($value === null || $value === '') {
            return $forCsv ? '' : '—';
        }

        return match ($type) {
            'money' => $forCsv ? number_format((float) $value, 2, '.', '') : rupiah((float) $value),
            'int' => $forCsv ? (string) (int) $value : number_format((int) $value, 0, ',', '.'),
            'num2' => $forCsv ? number_format((float) $value, 2, '.', '') : number_format((float) $value, 2, ',', '.'),
            'num3' => $forCsv ? (string) round((float) $value, 3) : number_short((float) $value, 3),
            'pct' => $forCsv ? (string) round((float) $value, 2) : number_format((float) $value, 1, ',', '.').'%',
            default => (string) $value,
        };
    }
}

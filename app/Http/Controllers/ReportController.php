<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Services\AnalyticsService;
use App\Services\FinancialReportService;
use App\Services\PdfService;
use App\Services\ReportExportService;
use App\Support\Period;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analytics,
        private readonly FinancialReportService $financial,
        private readonly ReportExportService $exports,
        private readonly PdfService $pdf,
    ) {}

    public function index(): View
    {
        return view('reports.index');
    }

    public function analytics(Request $request): View
    {
        $period = $this->resolvePeriod($request);
        $data = $this->analytics->forPeriod($period['start'], $period['end']);

        return view('reports.analytics', ['period' => $period, 'data' => $data]);
    }

    public function cashFlow(Request $request): View
    {
        $period = $this->resolvePeriod($request);
        $data = $this->financial->cashFlow($period['start'], $period['end']);

        return view('reports.cash-flow', ['period' => $period, 'data' => $data]);
    }

    public function profitLoss(Request $request): View
    {
        $period = $this->resolvePeriod($request);
        $data = $this->financial->profitLoss($period['start'], $period['end']);

        return view('reports.profit-loss', ['period' => $period, 'data' => $data]);
    }

    public function cogs(Request $request): View
    {
        $period = $this->resolvePeriod($request);
        $data = $this->financial->cogsReport($period['start'], $period['end']);

        return view('reports.cogs', ['period' => $period, 'data' => $data]);
    }

    public function revenue(Request $request): View
    {
        $period = $this->resolvePeriod($request);
        $data = $this->financial->revenueByService($period['start'], $period['end']);

        return view('reports.revenue', ['period' => $period, 'data' => $data]);
    }

    public function expenses(Request $request): View
    {
        $period = $this->resolvePeriod($request);
        $data = $this->financial->expenseReport($period['start'], $period['end']);

        return view('reports.expenses', ['period' => $period, 'data' => $data]);
    }

    public function monthly(Request $request): View
    {
        $period = $this->resolvePeriod($request, 'this_year');
        $data = $this->financial->monthlyReport($period['start'], $period['end']);

        return view('reports.monthly', ['period' => $period, 'data' => $data]);
    }

    public function balanceSheet(Request $request): View
    {
        $asOf = Period::parseDate((string) $request->query('as_of')) ?? Carbon::now(config('app.timezone'));
        $data = $this->financial->balanceSheet($asOf);

        return view('reports.balance-sheet', ['asOf' => $asOf, 'data' => $data]);
    }

    public function export(Request $request, string $report, string $format): StreamedResponse|Response
    {
        if (! array_key_exists($report, ReportExportService::REPORTS)) {
            throw new BusinessRuleException('Jenis laporan tidak dikenal.');
        }
        if (! in_array($format, ['csv', 'pdf'], true)) {
            throw new BusinessRuleException('Format ekspor tidak didukung.');
        }

        if ($report === 'balance-sheet') {
            $asOf = Period::parseDate((string) $request->query('as_of')) ?? Carbon::now(config('app.timezone'));
            $payload = $this->exports->build($report, $asOf->copy()->startOfMonth(), $asOf->copy()->endOfMonth(), $asOf);
        } else {
            $period = $this->resolvePeriod($request, $report === 'monthly' ? 'this_year' : 'this_month');
            $payload = $this->exports->build($report, $period['start'], $period['end']);
        }

        $filename = 'Calseus-'.$report.'-'.now()->format('Ymd-His');

        if ($format === 'pdf') {
            return $this->pdf->report($payload)->download($filename.'.pdf');
        }

        return response()->streamDownload(function () use ($payload) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [$payload['title']]);
            fputcsv($handle, [$payload['subtitle']]);
            fputcsv($handle, []);
            fputcsv($handle, ['Ringkasan', 'Nilai']);
            foreach ($payload['summary'] as $row) {
                fputcsv($handle, [$row['label'], $this->exports->formatCell($row['value'], $row['type'], true)]);
            }
            foreach ($payload['tables'] as $table) {
                fputcsv($handle, []);
                fputcsv($handle, [$table['title']]);
                fputcsv($handle, array_map(fn ($c) => $c['label'], $table['columns']));
                foreach ($table['rows'] as $row) {
                    $line = [];
                    foreach ($table['columns'] as $i => $column) {
                        $line[] = $this->exports->formatCell($row[$i] ?? null, $column['type'], true);
                    }
                    fputcsv($handle, $line);
                }
            }
            if ($payload['notes'] !== []) {
                fputcsv($handle, []);
                fputcsv($handle, ['Catatan']);
                foreach ($payload['notes'] as $note) {
                    fputcsv($handle, [$note]);
                }
            }
            fclose($handle);
        }, $filename.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function resolvePeriod(Request $request, string $default = 'this_month'): array
    {
        $period = Period::resolve($request, $default);
        abort_if($period['start']->diffInDays($period['end']) > 1100, 422, 'Rentang periode terlalu panjang (maksimal 3 tahun).');

        return $period;
    }
}

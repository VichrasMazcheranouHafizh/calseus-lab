<?php

namespace App\Http\Controllers;

use App\Http\Requests\OpeningBalanceRequest;
use App\Http\Requests\SettingsUpdateRequest;
use App\Models\Asset;
use App\Models\SystemSetting;
use App\Services\ActivityLogger;
use App\Services\FinancialReportService;
use App\Services\InventoryService;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly FinancialReportService $financial,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(): View
    {
        $values = SystemSetting::query()->orderBy('sort_order')->get()->groupBy('group');
        $openingDate = $this->financial->openingDate();
        $preview = null;
        if ($openingDate) {
            $inventoryValue = (float) app(InventoryService::class)->stockValueAsOf($openingDate);
            $equipment = round((float) Asset::query()->get()->sum(fn ($a) => $a->bookValue($openingDate)), 2);
            $cash = (float) (SystemSetting::get('opening_cash_balance') ?? 0);
            $liabilities = (float) (SystemSetting::get('opening_liabilities') ?? 0);
            $equity = (float) (SystemSetting::get('opening_equity') ?? 0);
            $preview = [
                'cash' => $cash,
                'inventory' => $inventoryValue,
                'equipment' => $equipment,
                'total_assets' => round($cash + $inventoryValue + $equipment, 2),
                'liabilities' => $liabilities,
                'equity' => $equity,
                'total_claims' => round($liabilities + $equity, 2),
                'difference' => round($cash + $inventoryValue + $equipment - $liabilities - $equity, 2),
            ];
        }

        return view('settings.index', [
            'groups' => $values,
            'validated' => SystemSetting::get('opening_balance_validated', '0') === '1',
            'openingDate' => $openingDate,
            'preview' => $preview,
        ]);
    }

    public function update(SettingsUpdateRequest $request): RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($data) {
            foreach ([
                'store_name', 'store_tagline', 'store_phone', 'store_address', 'store_instagram', 'invoice_footer',
                'service_area', 'appointment_location', 'payment_instructions', 'appointment_days', 'appointment_hours', 'appointment_capacity',
                'owner_hourly_rate', 'baseline_weekly_shoes', 'target_weekly_shoes', 'baseline_weekly_revenue', 'target_weekly_revenue',
            ] as $key) {
                SystemSetting::set($key, $data[$key] ?? '');
            }
            $this->logger->log('settings.updated', 'Pengaturan umum, target, dan tarif tenaga kerja diperbarui.', null, ['keys' => array_keys($data)]);
        });

        return redirect()->route('settings.index')->with('success', 'Pengaturan berhasil disimpan.');
    }

    public function updateOpeningBalance(OpeningBalanceRequest $request): RedirectResponse
    {
        $result = $this->settings->saveOpeningBalance($request->validated(), $request->user());

        if ($result['valid']) {
            return redirect()->route('settings.index')->with('success', 'Saldo awal tersimpan dan tervalidasi. Neraca dapat ditampilkan.');
        }

        return redirect()->route('settings.index')->with(
            'warning',
            'Saldo awal tersimpan namun belum seimbang. Selisih '.rupiah($result['difference']).' (aset '.rupiah($result['total_assets']).' vs kewajiban + ekuitas '.rupiah($result['total_claims']).'). Neraca belum ditampilkan sampai saldo awal seimbang.'
        );
    }
}

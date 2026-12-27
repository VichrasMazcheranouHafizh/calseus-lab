<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SettingService
{
    public function __construct(
        private readonly FinancialReportService $financial,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{valid: bool, difference: float, total_assets: float, total_claims: float, inventory: float, equipment: float}
     */
    public function saveOpeningBalance(array $data, User $user): array
    {
        $cash = round((float) $data['opening_cash_balance'], 2);
        $liabilities = round((float) $data['opening_liabilities'], 2);
        $equity = round((float) $data['opening_equity'], 2);
        $date = Carbon::createFromFormat('Y-m-d', $data['opening_balance_date'])->startOfDay();

        $validation = $this->financial->openingValidation($cash, $liabilities, $equity, $date);

        DB::transaction(function () use ($cash, $liabilities, $equity, $date, $validation) {
            SystemSetting::set('opening_cash_balance', (string) $cash);
            SystemSetting::set('opening_liabilities', (string) $liabilities);
            SystemSetting::set('opening_equity', (string) $equity);
            SystemSetting::set('opening_balance_date', $date->format('Y-m-d'));
            SystemSetting::set('opening_balance_validated', $validation['valid'] ? '1' : '0');

            $this->logger->log(
                'settings.opening_balance_saved',
                $validation['valid']
                    ? 'Saldo awal disimpan dan tervalidasi (aset = kewajiban + ekuitas).'
                    : 'Saldo awal disimpan namun belum seimbang; selisih '.rupiah($validation['difference']).'.',
                null,
                $validation
            );
        });

        return $validation;
    }

    public function markDemoMode(bool $enabled): void
    {
        SystemSetting::set('demo_mode', $enabled ? '1' : '0');
    }
}

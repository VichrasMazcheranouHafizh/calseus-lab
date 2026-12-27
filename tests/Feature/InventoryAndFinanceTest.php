<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Expense;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\FinancialReportService;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InventoryAndFinanceTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->owner = User::query()->create([
            'name' => 'Owner Finance Test',
            'email' => 'owner-finance@test.local',
            'password' => Hash::make('ValidPass123!'),
            'role_id' => Role::query()->where('slug', Role::OWNER)->value('id'),
            'is_active' => true,
        ]);
    }

    public function test_purchase_uses_weighted_average_cost_and_records_cash_expense(): void
    {
        $inventory = app(InventoryService::class);
        $material = $inventory->createMaterial([
            'name' => 'Cleaner Test',
            'category' => 'cleaning',
            'unit' => 'ml',
            'initial_stock' => 10,
            'initial_unit_cost' => 100,
        ], $this->owner);

        $inventory->purchase($material, [
            'quantity' => 10,
            'unit_cost' => 200,
            'purchase_date' => now()->toDateString(),
            'payment_method' => 'cash',
        ], $this->owner);

        $material->refresh();
        $this->assertSame(20.0, (float) $material->stock);
        $this->assertSame(150.0, (float) $material->average_cost);
        $this->assertSame(2000.0, (float) Expense::query()->where('material_id', $material->id)->sum('amount'));
    }

    public function test_inventory_adjustment_out_is_non_cash_and_adjustment_in_is_a_negative_correction(): void
    {
        $inventory = app(InventoryService::class);
        $material = $inventory->createMaterial([
            'name' => 'Paint Test',
            'category' => 'finishing',
            'unit' => 'ml',
            'initial_stock' => 10,
            'initial_unit_cost' => 50,
        ], $this->owner);

        $inventory->adjust($material, 'out', 2, 'Rusak saat pemeriksaan.', now()->toDateString(), $this->owner);
        $outExpense = Expense::query()->latest('id')->firstOrFail();
        $this->assertFalse($outExpense->is_cash);
        $this->assertSame(100.0, (float) $outExpense->amount);
        $this->assertSame(8.0, (float) $material->fresh()->stock);

        $inventory->adjust($material, 'in', 1, 'Koreksi hasil hitung ulang.', now()->toDateString(), $this->owner);
        $inExpense = Expense::query()->latest('id')->firstOrFail();
        $this->assertFalse($inExpense->is_cash);
        $this->assertSame(-50.0, (float) $inExpense->amount);
        $this->assertSame(9.0, (float) $material->fresh()->stock);
    }

    public function test_opening_balance_validation_blocks_unbalanced_sheet_then_accepts_balanced_values(): void
    {
        $financial = app(FinancialReportService::class);
        $date = Carbon::today();
        $invalid = $financial->openingValidation(1000, 0, 0, $date);
        $this->assertFalse($invalid['valid']);
        $this->assertGreaterThan(0, $invalid['difference']);

        $valid = $financial->openingValidation(1000, 0, $invalid['total_assets'], $date);
        $this->assertTrue($valid['valid']);
        SystemSetting::set('opening_cash_balance', '1000');
        SystemSetting::set('opening_liabilities', '0');
        SystemSetting::set('opening_equity', (string) $valid['total_assets']);
        SystemSetting::set('opening_balance_date', $date->format('Y-m-d'));
        SystemSetting::set('opening_balance_validated', '1');

        $sheet = $financial->balanceSheet($date);
        $this->assertTrue($sheet['available']);
        $this->assertEqualsWithDelta(0.0, $sheet['difference'], 0.01);
        $this->assertSame(1000.0, $sheet['assets']['cash']);
    }

    public function test_balance_sheet_displays_explicit_unavailable_state_without_validated_opening(): void
    {
        SystemSetting::set('opening_balance_validated', '0');
        $sheet = app(FinancialReportService::class)->balanceSheet(Carbon::today());

        $this->assertFalse($sheet['available']);
        $this->assertNotEmpty($sheet['reasons']);
    }

    public function test_asset_depreciation_is_straight_line_and_capped_at_depreciable_base(): void
    {
        $asset = Asset::query()->create([
            'name' => 'Mesin Test',
            'category' => 'peralatan',
            'purchase_date' => '2025-01-01',
            'purchase_cost' => 120000,
            'residual_value' => 0,
            'useful_life_months' => 12,
            'is_active' => true,
            'created_by' => $this->owner->id,
        ]);

        $this->assertEqualsWithDelta(10000.0, $asset->monthlyDepreciation(), 0.01);
        $this->assertSame(0.0, $asset->bookValue(Carbon::parse('2024-12-31')));
        $this->assertSame(0.0, $asset->bookValue(Carbon::parse('2026-02-01')));
        $this->assertSame(120000.0, $asset->accumulatedDepreciation(Carbon::parse('2026-02-01')));
    }

    public function test_profit_loss_and_cash_flow_do_not_count_planning_targets_as_transactions(): void
    {
        SystemSetting::set('target_weekly_shoes', '20');
        SystemSetting::set('target_weekly_revenue', '606000');
        SystemSetting::set('opening_cash_balance', '500000');
        SystemSetting::set('opening_balance_date', now()->subYear()->toDateString());
        $financial = app(FinancialReportService::class);

        $pl = $financial->profitLoss(now()->startOfMonth(), now()->endOfMonth());
        $cash = $financial->cashFlow(now()->startOfMonth(), now()->endOfMonth());

        $this->assertSame(0.0, $pl['revenue']);
        $this->assertSame(0.0, $pl['cogs']);
        $this->assertTrue($cash['available']);
        $this->assertSame(500000.0, $cash['cash_beginning']);
    }
}

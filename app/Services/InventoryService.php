<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\InventoryMovement;
use App\Models\Material;
use App\Models\MaterialUsage;
use App\Models\Order;
use App\Models\TreatmentRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function __construct(
        private readonly NumberGenerator $numbers,
        private readonly ExpenseService $expenses,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createMaterial(array $data, User $user): Material
    {
        return DB::transaction(function () use ($data, $user) {
            $initialStock = round((float) ($data['initial_stock'] ?? 0), 3);
            $unitCost = round((float) ($data['initial_unit_cost'] ?? 0), 2);
            if ($initialStock < 0) {
                throw new BusinessRuleException('Stok awal tidak boleh negatif.');
            }
            if ($initialStock > 0 && $unitCost < 0) {
                throw new BusinessRuleException('Harga satuan stok awal tidak valid.');
            }

            $material = Material::query()->create([
                'code' => $this->numbers->materialCode(),
                'name' => trim((string) $data['name']),
                'category' => $data['category'],
                'unit' => trim((string) $data['unit']),
                'stock' => 0,
                'min_stock' => round((float) ($data['min_stock'] ?? 0), 3),
                'average_cost' => $initialStock > 0 ? $unitCost : 0,
                'supplier_id' => $data['supplier_id'] ?? null,
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                'is_active' => true,
            ]);

            if ($initialStock > 0) {
                $occurredAt = filled($data['opening_date'] ?? null)
                    ? Carbon::parse($data['opening_date'])->setTime(12, 0)
                    : now();
                $totalCost = round($initialStock * $unitCost, 2);

                $material->update([
                    'stock' => $initialStock,
                    'average_cost' => $unitCost,
                    'last_purchase_price' => $unitCost,
                ]);

                InventoryMovement::query()->create([
                    'material_id' => $material->id,
                    'type' => InventoryMovement::TYPE_OPENING,
                    'quantity' => $initialStock,
                    'unit_cost' => $unitCost,
                    'total_cost' => $totalCost,
                    'stock_after' => $initialStock,
                    'notes' => 'Saldo awal persediaan',
                    'created_by' => $user->id,
                    'occurred_at' => $occurredAt,
                ]);
            }

            $this->logger->log(
                'material.created',
                'Bahan '.$material->name.' ('.$material->code.') ditambahkan ke persediaan.',
                $material,
                ['initial_stock' => $initialStock, 'unit_cost' => $unitCost]
            );

            return $material->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateMaterial(Material $material, array $data, User $user): Material
    {
        return DB::transaction(function () use ($material, $data) {
            $material = Material::query()->lockForUpdate()->findOrFail($material->id);
            $material->update([
                'name' => trim((string) $data['name']),
                'category' => $data['category'],
                'unit' => trim((string) $data['unit']),
                'min_stock' => round((float) ($data['min_stock'] ?? 0), 3),
                'supplier_id' => $data['supplier_id'] ?? null,
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            ]);

            $this->logger->log(
                'material.updated',
                'Data bahan '.$material->name.' ('.$material->code.') diperbarui.',
                $material
            );

            return $material->fresh();
        });
    }

    public function setActive(Material $material, bool $active, User $user): Material
    {
        $material->update(['is_active' => $active]);
        $this->logger->log(
            $active ? 'material.activated' : 'material.archived',
            'Bahan '.$material->name.' '.($active ? 'diaktifkan kembali' : 'diarsipkan').'.',
            $material
        );

        return $material->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function purchase(Material $material, array $data, User $user): InventoryMovement
    {
        return DB::transaction(function () use ($material, $data, $user) {
            $material = Material::query()->lockForUpdate()->findOrFail($material->id);
            if (! $material->is_active) {
                throw new BusinessRuleException('Bahan yang diarsipkan tidak dapat dibeli sampai diaktifkan kembali.');
            }

            $quantity = round((float) ($data['quantity'] ?? 0), 3);
            $unitCost = round((float) ($data['unit_cost'] ?? 0), 2);
            if ($quantity <= 0) {
                throw new BusinessRuleException('Jumlah pembelian harus lebih dari nol.');
            }
            if ($unitCost < 0) {
                throw new BusinessRuleException('Harga satuan tidak valid.');
            }
            if (! in_array($data['payment_method'] ?? '', array_keys(Expense::PAYMENT_METHODS), true)) {
                throw new BusinessRuleException('Metode pembayaran tidak valid.');
            }

            $oldStock = (float) $material->stock;
            $oldAverage = (float) $material->average_cost;
            $newStock = round($oldStock + $quantity, 3);
            $newAverage = $newStock > 0
                ? round((($oldStock * $oldAverage) + ($quantity * $unitCost)) / $newStock, 2)
                : $unitCost;
            $totalCost = round($quantity * $unitCost, 2);
            $date = Carbon::parse($data['purchase_date'])->setTime(12, 0);

            $expense = $this->expenses->recordSystem(
                ExpenseCategory::SLUG_INVENTORY,
                $totalCost,
                $date,
                'Pembelian '.$material->name.' '.number_short($quantity, 3).' '.$material->unit,
                $user,
                [
                    'supplier_id' => $data['supplier_id'] ?? $material->supplier_id,
                    'material_id' => $material->id,
                    'payment_method' => $data['payment_method'],
                    'reference_number' => filled($data['reference_number'] ?? null) ? trim((string) $data['reference_number']) : null,
                    'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                    'is_cash' => true,
                ]
            );

            $material->update([
                'stock' => $newStock,
                'average_cost' => $newAverage,
                'last_purchase_price' => $unitCost,
                'supplier_id' => $data['supplier_id'] ?? $material->supplier_id,
            ]);

            $movement = InventoryMovement::query()->create([
                'material_id' => $material->id,
                'type' => InventoryMovement::TYPE_PURCHASE,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'stock_after' => $newStock,
                'reference_type' => 'Expense',
                'reference_id' => $expense->id,
                'reference_number' => $expense->expense_number,
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                'created_by' => $user->id,
                'occurred_at' => $date,
            ]);

            $this->logger->log(
                'inventory.purchased',
                'Pembelian '.$material->name.' '.number_short($quantity, 3).' '.$material->unit.' senilai '.rupiah($totalCost).'.',
                $material,
                ['movement_id' => $movement->id, 'expense_id' => $expense->id, 'average_cost' => $newAverage]
            );

            return $movement;
        });
    }

    public function useMaterial(
        TreatmentRecord $record,
        Material $material,
        float $quantity,
        ?string $notes,
        User $user
    ): MaterialUsage {
        return DB::transaction(function () use ($record, $material, $quantity, $notes, $user) {
            $record = TreatmentRecord::query()->findOrFail($record->id);
            $order = Order::query()->lockForUpdate()->findOrFail($record->orderService->order_id);
            $record = TreatmentRecord::query()->lockForUpdate()->findOrFail($record->id);
            $material = Material::query()->lockForUpdate()->findOrFail($material->id);

            if ($order->status !== Order::STATUS_IN_PROGRESS) {
                throw new BusinessRuleException('Bahan hanya dapat dicatat saat pesanan sedang dikerjakan.');
            }
            if ($record->isCompleted()) {
                throw new BusinessRuleException('Layanan ini sudah selesai. Buka kembali layanan sebelum menambah pemakaian bahan.');
            }
            if (! $material->is_active) {
                throw new BusinessRuleException('Bahan sedang diarsipkan dan tidak dapat digunakan.');
            }

            $quantity = round($quantity, 3);
            if ($quantity <= 0) {
                throw new BusinessRuleException('Jumlah bahan harus lebih dari nol.');
            }

            $available = (float) $material->stock;
            if ($quantity > $available + 0.0001) {
                throw new BusinessRuleException(
                    'Stok '.$material->name.' tidak cukup. Tersedia '.number_short($available, 3).' '.$material->unit.'.'
                );
            }

            $unitCost = (float) $material->average_cost;
            $totalCost = round($quantity * $unitCost, 2);
            $newStock = round($available - $quantity, 3);
            $now = now();

            $movement = InventoryMovement::query()->create([
                'material_id' => $material->id,
                'type' => InventoryMovement::TYPE_USAGE,
                'quantity' => -$quantity,
                'unit_cost' => $unitCost,
                'total_cost' => -$totalCost,
                'stock_after' => $newStock,
                'reference_type' => 'TreatmentRecord',
                'reference_id' => $record->id,
                'reference_number' => $order->order_number,
                'notes' => filled($notes) ? trim($notes) : null,
                'created_by' => $user->id,
                'occurred_at' => $now,
            ]);

            $material->update(['stock' => $newStock]);

            $usage = MaterialUsage::query()->create([
                'treatment_record_id' => $record->id,
                'order_service_id' => $record->order_service_id,
                'material_id' => $material->id,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'inventory_movement_id' => $movement->id,
                'recorded_by' => $user->id,
                'used_at' => $now,
                'notes' => filled($notes) ? trim($notes) : null,
            ]);

            $this->logger->log(
                'inventory.used',
                'Pemakaian '.$material->name.' '.number_short($quantity, 3).' '.$material->unit.' untuk '.$record->orderService->service_name.' pada '.$order->order_number.'.',
                $record,
                ['material_usage_id' => $usage->id, 'total_cost' => $totalCost]
            );

            return $usage;
        });
    }

    /**
     * @param  'in'|'out'  $direction
     */
    public function adjust(Material $material, string $direction, float $quantity, string $reason, string $date, User $user): InventoryMovement
    {
        return DB::transaction(function () use ($material, $direction, $quantity, $reason, $date, $user) {
            $material = Material::query()->lockForUpdate()->findOrFail($material->id);
            $quantity = round($quantity, 3);
            $reason = trim($reason);

            if (! in_array($direction, ['in', 'out'], true)) {
                throw new BusinessRuleException('Arah penyesuaian tidak valid.');
            }
            if ($quantity <= 0) {
                throw new BusinessRuleException('Jumlah penyesuaian harus lebih dari nol.');
            }
            if ($reason === '') {
                throw new BusinessRuleException('Alasan penyesuaian stok wajib diisi.');
            }

            $stock = (float) $material->stock;
            $unitCost = (float) $material->average_cost;
            $value = round($quantity * $unitCost, 2);
            $occurredAt = Carbon::parse($date)->setTime(12, 0);

            if ($direction === 'out') {
                if ($quantity > $stock + 0.0001) {
                    throw new BusinessRuleException('Stok tidak cukup untuk penyesuaian keluar. Stok tersedia '.number_short($stock, 3).' '.$material->unit.'.');
                }
                $newStock = round($stock - $quantity, 3);
                $signedQuantity = -$quantity;
                $signedValue = -$value;
                $type = InventoryMovement::TYPE_ADJUSTMENT_OUT;
                $expenseAmount = $value;
                $label = 'Penyesuaian keluar';
            } else {
                $newStock = round($stock + $quantity, 3);
                $signedQuantity = $quantity;
                $signedValue = $value;
                $type = InventoryMovement::TYPE_ADJUSTMENT_IN;
                $expenseAmount = -$value;
                $label = 'Penyesuaian masuk';
            }

            $movement = InventoryMovement::query()->create([
                'material_id' => $material->id,
                'type' => $type,
                'quantity' => $signedQuantity,
                'unit_cost' => $unitCost,
                'total_cost' => $signedValue,
                'stock_after' => $newStock,
                'notes' => $reason,
                'created_by' => $user->id,
                'occurred_at' => $occurredAt,
            ]);

            $material->update(['stock' => $newStock]);

            $expense = $this->expenses->recordSystem(
                ExpenseCategory::SLUG_ADJUSTMENT,
                $expenseAmount,
                $occurredAt,
                $label.' '.$material->name.' '.number_short($quantity, 3).' '.$material->unit.': '.$reason,
                $user,
                [
                    'material_id' => $material->id,
                    'is_cash' => false,
                    'notes' => 'Koreksi persediaan nonkas; nilai mengikuti harga rata-rata '.rupiah($unitCost).' per '.$material->unit.'.',
                ]
            );

            $movement->update([
                'reference_type' => 'Expense',
                'reference_id' => $expense->id,
                'reference_number' => $expense->expense_number,
            ]);

            $this->logger->log(
                'inventory.adjusted',
                $label.' '.$material->name.' '.number_short($quantity, 3).' '.$material->unit.' ('.$reason.').',
                $material,
                ['movement_id' => $movement->id, 'direction' => $direction, 'value' => $signedValue]
            );

            return $movement->fresh();
        });
    }

    public function stockValueAsOf(Carbon $asOf): float
    {
        return round((float) InventoryMovement::query()
            ->where('occurred_at', '<=', $asOf->copy()->endOfDay())
            ->sum('total_cost'), 2);
    }

    public function currentStockValue(): float
    {
        return round((float) Material::query()
            ->where('is_active', true)
            ->get()
            ->sum(fn (Material $material) => $material->stockValue()), 2);
    }
}

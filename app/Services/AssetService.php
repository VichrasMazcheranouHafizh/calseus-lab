<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Asset;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AssetService
{
    public function __construct(
        private readonly ExpenseService $expenses,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $user, bool $fundedFromCash = false): Asset
    {
        return DB::transaction(function () use ($data, $user, $fundedFromCash) {
            $cost = round((float) ($data['purchase_cost'] ?? 0), 2);
            $residual = round((float) ($data['residual_value'] ?? 0), 2);
            $life = (int) ($data['useful_life_months'] ?? 0);

            if ($cost <= 0) {
                throw new BusinessRuleException('Harga perolehan aset harus lebih dari nol.');
            }
            if ($residual < 0 || $residual >= $cost) {
                throw new BusinessRuleException('Nilai residu harus lebih kecil dari harga perolehan.');
            }
            if ($life <= 0 || $life > 600) {
                throw new BusinessRuleException('Umur manfaat harus antara 1 sampai 600 bulan.');
            }
            if ($fundedFromCash && ! in_array($data['payment_method'] ?? '', array_keys(Expense::PAYMENT_METHODS), true)) {
                throw new BusinessRuleException('Metode pembayaran aset tidak valid.');
            }

            $asset = Asset::query()->create([
                'name' => trim((string) $data['name']),
                'category' => $data['category'],
                'purchase_date' => $data['purchase_date'],
                'purchase_cost' => $cost,
                'residual_value' => $residual,
                'useful_life_months' => $life,
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                'is_active' => true,
                'created_by' => $user->id,
            ]);

            if ($fundedFromCash) {
                $this->expenses->recordSystem(
                    ExpenseCategory::SLUG_CAPITAL,
                    $cost,
                    $data['purchase_date'],
                    'Pembelian aset: '.$asset->name,
                    $user,
                    [
                        'asset_id' => $asset->id,
                        'payment_method' => $data['payment_method'],
                        'reference_number' => filled($data['reference_number'] ?? null) ? trim((string) $data['reference_number']) : null,
                        'is_cash' => true,
                        'notes' => 'Pembelian aset dari kas; tidak dibebankan sebagai beban operasional.',
                    ]
                );
            }

            $this->logger->log(
                'asset.created',
                'Aset '.$asset->name.' dicatat dengan harga perolehan '.rupiah($cost).'.',
                $asset,
                ['funded_from_cash' => $fundedFromCash]
            );

            return $asset->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Asset $asset, array $data, User $user): Asset
    {
        return DB::transaction(function () use ($asset, $data) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            $cost = round((float) ($data['purchase_cost'] ?? 0), 2);
            $residual = round((float) ($data['residual_value'] ?? 0), 2);
            $life = (int) ($data['useful_life_months'] ?? 0);
            $hasPurchaseExpense = Expense::query()->where('asset_id', $asset->id)->exists();

            if ($hasPurchaseExpense && (abs($cost - (float) $asset->purchase_cost) > 0.01 || $data['purchase_date'] !== $asset->purchase_date->format('Y-m-d'))) {
                throw new BusinessRuleException('Harga perolehan dan tanggal aset yang sudah tercatat di kas tidak dapat diubah. Buat koreksi terpisah.');
            }
            if ($residual < 0 || $residual >= $cost) {
                throw new BusinessRuleException('Nilai residu harus lebih kecil dari harga perolehan.');
            }
            if ($life <= 0 || $life > 600) {
                throw new BusinessRuleException('Umur manfaat harus antara 1 sampai 600 bulan.');
            }

            $asset->update([
                'name' => trim((string) $data['name']),
                'category' => $data['category'],
                'purchase_date' => $data['purchase_date'],
                'purchase_cost' => $cost,
                'residual_value' => $residual,
                'useful_life_months' => $life,
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            ]);

            $this->logger->log('asset.updated', 'Data aset '.$asset->name.' diperbarui.', $asset);

            return $asset->fresh();
        });
    }

    public function setActive(Asset $asset, bool $active, User $user): Asset
    {
        $asset->update(['is_active' => $active]);
        $this->logger->log(
            $active ? 'asset.activated' : 'asset.archived',
            'Aset '.$asset->name.' '.($active ? 'diaktifkan kembali' : 'dinonaktifkan dari daftar aktif').'.',
            $asset
        );

        return $asset->fresh();
    }
}

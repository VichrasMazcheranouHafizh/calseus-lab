<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ExpenseService
{
    public function __construct(
        private readonly NumberGenerator $numbers,
        private readonly SecureFileStore $files,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordManual(array $data, User $user, ?UploadedFile $receipt = null): Expense
    {
        return DB::transaction(function () use ($data, $user, $receipt) {
            $category = ExpenseCategory::query()->where('is_active', true)->find($data['expense_category_id'] ?? null);
            if (! $category) {
                throw new BusinessRuleException('Kategori pengeluaran tidak ditemukan atau nonaktif.');
            }
            if ($category->type !== ExpenseCategory::TYPE_EXPENSE || $category->slug === ExpenseCategory::SLUG_ADJUSTMENT) {
                throw new BusinessRuleException('Kategori ini tidak dapat dipakai untuk pengeluaran manual. Pembelian bahan dicatat melalui menu Persediaan.');
            }

            $amount = round((float) ($data['amount'] ?? 0), 2);
            if ($amount <= 0) {
                throw new BusinessRuleException('Nominal pengeluaran harus lebih dari nol.');
            }
            if (! in_array($data['payment_method'] ?? '', array_keys(Expense::PAYMENT_METHODS), true)) {
                throw new BusinessRuleException('Metode pembayaran tidak valid.');
            }

            $receiptPath = null;
            if ($receipt) {
                $meta = $this->files->storeDocument($receipt, 'finance/receipts', 'receipt', 4_194_304);
                $receiptPath = $meta['path'];
            }

            $expense = Expense::query()->create([
                'expense_number' => $this->numbers->expenseNumber(),
                'expense_category_id' => $category->id,
                'expense_date' => Carbon::parse($data['expense_date'])->format('Y-m-d'),
                'amount' => $amount,
                'description' => trim((string) $data['description']),
                'payment_method' => $data['payment_method'],
                'reference_number' => filled($data['reference_number'] ?? null) ? trim((string) $data['reference_number']) : null,
                'receipt_path' => $receiptPath,
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                'is_cash' => true,
                'is_system' => false,
                'recorded_by' => $user->id,
            ]);

            $this->logger->log(
                'expense.recorded',
                'Pengeluaran '.$expense->expense_number.' ('.$category->name.') sebesar '.rupiah($amount).' dicatat.',
                $expense
            );

            return $expense;
        });
    }

    /**
     * Used by inventory, asset, and adjustment flows. Negative amounts represent corrections/gains.
     *
     * @param  array<string, mixed>  $options
     */
    public function recordSystem(
        string $categorySlug,
        float $amount,
        Carbon|string $date,
        string $description,
        User $user,
        array $options = []
    ): Expense {
        $category = ExpenseCategory::query()->where('slug', $categorySlug)->first();
        if (! $category) {
            throw new BusinessRuleException('Kategori pengeluaran sistem tidak ditemukan.');
        }

        $expense = Expense::query()->create([
            'expense_number' => $this->numbers->expenseNumber(),
            'expense_category_id' => $category->id,
            'expense_date' => Carbon::parse($date)->format('Y-m-d'),
            'amount' => round($amount, 2),
            'description' => $description,
            'supplier_id' => $options['supplier_id'] ?? null,
            'material_id' => $options['material_id'] ?? null,
            'asset_id' => $options['asset_id'] ?? null,
            'payment_method' => $options['payment_method'] ?? 'cash',
            'reference_number' => $options['reference_number'] ?? null,
            'notes' => $options['notes'] ?? null,
            'is_cash' => (bool) ($options['is_cash'] ?? true),
            'is_system' => true,
            'recorded_by' => $user->id,
        ]);

        $this->logger->log(
            'expense.recorded',
            'Transaksi '.$expense->expense_number.' ('.$category->name.') sebesar '.rupiah($amount).' dicatat otomatis.',
            $expense
        );

        return $expense;
    }
}

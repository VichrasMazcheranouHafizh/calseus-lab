<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ExpenseCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Operasional', 'slug' => 'operasional', 'type' => ExpenseCategory::TYPE_EXPENSE, 'sort_order' => 1],
            ['name' => 'Promosi', 'slug' => 'promosi', 'type' => ExpenseCategory::TYPE_EXPENSE, 'sort_order' => 2],
            ['name' => 'Utilitas', 'slug' => 'utilitas', 'type' => ExpenseCategory::TYPE_EXPENSE, 'sort_order' => 3],
            ['name' => 'Perlengkapan', 'slug' => 'perlengkapan', 'type' => ExpenseCategory::TYPE_EXPENSE, 'sort_order' => 4],
            ['name' => 'Lainnya', 'slug' => 'lainnya', 'type' => ExpenseCategory::TYPE_EXPENSE, 'sort_order' => 5],
            ['name' => 'Pembelian Bahan', 'slug' => ExpenseCategory::SLUG_INVENTORY, 'type' => ExpenseCategory::TYPE_INVENTORY, 'sort_order' => 6],
            ['name' => 'Pembelian Aset', 'slug' => ExpenseCategory::SLUG_CAPITAL, 'type' => ExpenseCategory::TYPE_CAPITAL, 'sort_order' => 7],
            ['name' => 'Penyesuaian Persediaan', 'slug' => ExpenseCategory::SLUG_ADJUSTMENT, 'type' => ExpenseCategory::TYPE_EXPENSE, 'sort_order' => 8],
        ];

        foreach ($categories as $category) {
            ExpenseCategory::query()->updateOrCreate(
                ['slug' => $category['slug']],
                array_merge($category, ['is_active' => true])
            );
        }
    }
}

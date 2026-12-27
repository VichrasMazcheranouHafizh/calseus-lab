<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\ExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\ExpenseService;
use App\Services\SecureFileStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function __construct(
        private readonly ExpenseService $expenses,
        private readonly SecureFileStore $files,
    ) {}

    public function index(Request $request): View
    {
        $query = Expense::query()->with(['category', 'supplier', 'recorder']);

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('expense_number', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%')
                    ->orWhere('reference_number', 'like', '%'.$search.'%');
            });
        }
        if ($categoryId = $request->query('category')) {
            $query->where('expense_category_id', (int) $categoryId);
        }
        if ($from = $request->query('from')) {
            $query->whereDate('expense_date', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('expense_date', '<=', $to);
        }
        if ($request->query('cash') === '1') {
            $query->where('is_cash', true);
        } elseif ($request->query('cash') === '0') {
            $query->where('is_cash', false);
        }

        $filteredTotal = (clone $query)->sum('amount');

        return view('finance.expenses.index', [
            'expenses' => $query->orderByDesc('expense_date')->orderByDesc('id')->paginate(15)->withQueryString(),
            'categories' => ExpenseCategory::query()->orderBy('sort_order')->get(),
            'filteredTotal' => (float) $filteredTotal,
            'filters' => [
                'q' => $search ?? '',
                'category' => (string) $request->query('category', ''),
                'from' => (string) $request->query('from', ''),
                'to' => (string) $request->query('to', ''),
                'cash' => (string) $request->query('cash', ''),
            ],
        ]);
    }

    public function create(): View
    {
        return view('finance.expenses.form', [
            'expense' => new Expense(['expense_date' => now(), 'payment_method' => 'cash']),
            'categories' => $this->manualCategories(),
        ]);
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        $expense = $this->expenses->recordManual($request->validated(), $request->user(), $request->file('receipt'));

        return redirect()->route('expenses.index')->with('success', 'Pengeluaran '.$expense->expense_number.' berhasil dicatat.');
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        if ($expense->is_system) {
            throw new BusinessRuleException('Pengeluaran otomatis dari persediaan/aset tidak dapat dihapus. Gunakan koreksi melalui menu terkait.');
        }

        $number = $expense->expense_number;
        $this->files->delete($expense->receipt_path);
        $expense->delete();

        return back()->with('success', 'Pengeluaran '.$number.' dihapus. Catatan audit tetap tersimpan.');
    }

    public function receipt(Expense $expense): StreamedResponse
    {
        abort_unless(filled($expense->receipt_path) && Storage::disk('local')->exists($expense->receipt_path), 404);

        return Storage::disk('local')->response($expense->receipt_path, basename($expense->receipt_path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Manual expense categories only (system categories are excluded).
     */
    private function manualCategories()
    {
        return ExpenseCategory::query()
            ->where('is_active', true)
            ->where('type', ExpenseCategory::TYPE_EXPENSE)
            ->where('slug', '!=', ExpenseCategory::SLUG_ADJUSTMENT)
            ->orderBy('sort_order')
            ->get();
    }
}

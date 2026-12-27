<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdjustmentRequest;
use App\Http\Requests\MaterialRequest;
use App\Http\Requests\PurchaseRequest;
use App\Models\InventoryMovement;
use App\Models\Material;
use App\Models\Supplier;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $query = Material::query()->with('supplier:id,name');

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%');
            });
        }
        if ($category = $request->query('category')) {
            if (array_key_exists($category, Material::CATEGORIES)) {
                $query->where('category', $category);
            }
        }
        $status = (string) $request->query('status', 'active');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }
        if ($request->query('low') === '1') {
            $query->whereColumn('stock', '<=', 'min_stock');
        }

        $allActive = Material::query()->where('is_active', true)->get();
        $lowCount = $allActive->filter(fn (Material $m) => $m->isLowStock())->count();

        return view('inventory.materials.index', [
            'materials' => $query->orderBy('name')->paginate(12)->withQueryString(),
            'summary' => [
                'total_items' => $allActive->count(),
                'total_value' => round((float) $allActive->sum(fn (Material $m) => $m->stockValue()), 2),
                'low_stock' => $lowCount,
                'stockout' => $allActive->filter(fn (Material $m) => (float) $m->stock <= 0)->count(),
            ],
            'filters' => [
                'q' => $search ?? '',
                'category' => (string) $request->query('category', ''),
                'status' => $status,
                'low' => $request->query('low') === '1',
            ],
        ]);
    }

    public function create(): View
    {
        return view('inventory.materials.form', [
            'material' => new Material(['category' => 'cleaning', 'min_stock' => 0]),
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(MaterialRequest $request): RedirectResponse
    {
        $material = $this->inventory->createMaterial($request->validated(), $request->user());

        return redirect()->route('materials.show', $material)->with('success', 'Bahan '.$material->name.' berhasil ditambahkan ke persediaan.');
    }

    public function show(Material $material): View
    {
        $material->load('supplier');
        $movements = $material->movements()->with('creator:id,name')->paginate(15, ['*'], 'movements_page');
        $usages = $material->usages()->with(['treatment.orderService', 'treatment.shoe.order', 'recorder'])->paginate(8, ['*'], 'usages_page');

        return view('inventory.materials.show', [
            'material' => $material,
            'movements' => $movements,
            'usages' => $usages,
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(),
            'canMutate' => request()->user()->hasAnyRole(['owner', 'finance']),
        ]);
    }

    public function edit(Material $material): View
    {
        return view('inventory.materials.form', [
            'material' => $material,
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(MaterialRequest $request, Material $material): RedirectResponse
    {
        $this->inventory->updateMaterial($material, $request->validated(), $request->user());

        return redirect()->route('materials.show', $material)->with('success', 'Data bahan berhasil diperbarui.');
    }

    public function toggle(Request $request, Material $material): RedirectResponse
    {
        $this->inventory->setActive($material, ! $material->is_active, $request->user());

        return back()->with('success', 'Status bahan '.$material->name.' diperbarui.');
    }

    public function purchase(PurchaseRequest $request, Material $material): RedirectResponse
    {
        $movement = $this->inventory->purchase($material, $request->validated(), $request->user());

        return redirect()->route('materials.show', $material)
            ->with('success', 'Pembelian '.$material->name.' dicatat ('.$movement->reference_number.'). Harga rata-rata kini '.rupiah($material->fresh()->average_cost).'.');
    }

    public function adjust(AdjustmentRequest $request, Material $material): RedirectResponse
    {
        $movement = $this->inventory->adjust(
            $material,
            $request->validated()['direction'],
            (float) $request->validated()['quantity'],
            $request->validated()['reason'],
            $request->validated()['adjustment_date'],
            $request->user()
        );

        return redirect()->route('materials.show', $material)
            ->with('success', 'Penyesuaian stok dicatat ('.$movement->type_label.'). Stok terkini '.number_short((float) $material->fresh()->stock, 3).' '.$material->unit.'.');
    }

    public function movements(Request $request): View
    {
        $query = InventoryMovement::query()->with(['material', 'creator:id,name']);
        if ($type = $request->query('type')) {
            if (array_key_exists($type, InventoryMovement::TYPE_LABELS)) {
                $query->where('type', $type);
            }
        }
        if ($materialId = $request->query('material_id')) {
            $query->where('material_id', (int) $materialId);
        }
        if ($from = $request->query('from')) {
            $query->whereDate('occurred_at', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('occurred_at', '<=', $to);
        }

        return view('inventory.movements', [
            'movements' => $query->orderByDesc('occurred_at')->orderByDesc('id')->paginate(20)->withQueryString(),
            'materials' => Material::withTrashed()->orderBy('name')->get(['id', 'name', 'unit']),
            'filters' => [
                'type' => (string) $request->query('type', ''),
                'material_id' => (string) $request->query('material_id', ''),
                'from' => (string) $request->query('from', ''),
                'to' => (string) $request->query('to', ''),
            ],
        ]);
    }
}

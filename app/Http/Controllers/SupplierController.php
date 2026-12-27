<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierRequest;
use App\Models\Supplier;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): View
    {
        $query = Supplier::query()->withCount('materials');
        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')->orWhere('contact_person', 'like', '%'.$search.'%');
            });
        }
        $status = (string) $request->query('status', 'active');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        return view('inventory.suppliers.index', [
            'suppliers' => $query->orderBy('name')->paginate(12)->withQueryString(),
            'filters' => ['q' => $search ?? '', 'status' => $status],
        ]);
    }

    public function create(): View
    {
        return view('inventory.suppliers.form', ['supplier' => new Supplier(['is_active' => true])]);
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $supplier = Supplier::query()->create([
            'name' => trim($data['name']),
            'contact_person' => filled($data['contact_person'] ?? null) ? trim($data['contact_person']) : null,
            'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'address' => filled($data['address'] ?? null) ? trim($data['address']) : null,
            'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
        $this->logger->log('supplier.created', 'Pemasok '.$supplier->name.' ditambahkan.', $supplier);

        return redirect()->route('suppliers.index')->with('success', 'Pemasok '.$supplier->name.' berhasil ditambahkan.');
    }

    public function edit(Supplier $supplier): View
    {
        return view('inventory.suppliers.form', ['supplier' => $supplier]);
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $data = $request->validated();
        $supplier->update([
            'name' => trim($data['name']),
            'contact_person' => filled($data['contact_person'] ?? null) ? trim($data['contact_person']) : null,
            'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'address' => filled($data['address'] ?? null) ? trim($data['address']) : null,
            'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);
        $this->logger->log('supplier.updated', 'Data pemasok '.$supplier->name.' diperbarui.', $supplier);

        return redirect()->route('suppliers.index')->with('success', 'Data pemasok berhasil diperbarui.');
    }

    public function toggle(Supplier $supplier): RedirectResponse
    {
        $supplier->update(['is_active' => ! $supplier->is_active]);
        $this->logger->log(
            $supplier->is_active ? 'supplier.activated' : 'supplier.deactivated',
            'Pemasok '.$supplier->name.' '.($supplier->is_active ? 'diaktifkan' : 'dinonaktifkan').'.',
            $supplier
        );

        return back()->with('success', 'Status pemasok diperbarui.');
    }
}

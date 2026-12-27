<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssetRequest;
use App\Models\Asset;
use App\Services\AssetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function __construct(private readonly AssetService $assets) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', 'active');
        $query = Asset::query()->withCount('purchases');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $all = Asset::query()->get();

        return view('finance.assets.index', [
            'assets' => $query->orderBy('purchase_date', 'desc')->paginate(12)->withQueryString(),
            'status' => $status,
            'summary' => [
                'cost' => round((float) $all->sum('purchase_cost'), 2),
                'accumulated' => round((float) $all->sum(fn (Asset $a) => $a->accumulatedDepreciation()), 2),
                'book_value' => round((float) $all->sum(fn (Asset $a) => $a->bookValue()), 2),
                'monthly_depreciation' => round((float) $all->where('is_active', true)->sum(fn (Asset $a) => $a->monthlyDepreciation()), 2),
            ],
        ]);
    }

    public function create(): View
    {
        return view('finance.assets.form', [
            'asset' => new Asset(['purchase_date' => now(), 'residual_value' => 0, 'useful_life_months' => 36, 'category' => 'peralatan']),
        ]);
    }

    public function store(AssetRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $funded = (bool) ($data['funded_from_cash'] ?? false);
        $asset = $this->assets->create($data, $request->user(), $funded);

        return redirect()->route('assets.index')->with(
            'success',
            'Aset '.$asset->name.' berhasil dicatat'.($funded ? ' sebagai pembelian dari kas.' : ' (belum tercatat sebagai pengeluaran kas).')
        );
    }

    public function edit(Asset $asset): View
    {
        return view('finance.assets.form', ['asset' => $asset]);
    }

    public function update(AssetRequest $request, Asset $asset): RedirectResponse
    {
        $this->assets->update($asset, $request->validated(), $request->user());

        return redirect()->route('assets.index')->with('success', 'Data aset '.$asset->name.' berhasil diperbarui.');
    }

    public function toggle(Asset $asset): RedirectResponse
    {
        $this->assets->setActive($asset, ! $asset->is_active, request()->user());

        return back()->with('success', 'Status aset '.$asset->name.' diperbarui.');
    }
}

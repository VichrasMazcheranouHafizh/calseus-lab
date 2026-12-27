<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\ServicePriceRequest;
use App\Http\Requests\ServiceRequest;
use App\Models\OrderService;
use App\Models\Service;
use App\Models\ServicePriceHistory;
use App\Models\SopTemplate;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): View
    {
        if (! $request->user() || $request->user()->isCustomer()) {
            $services = Service::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();

            return view('public.services', compact('services'));
        }

        $query = Service::query()
            ->with(['sopTemplate.steps'])
            ->withCount(['priceHistories'])
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($category = $request->query('category')) {
            if (array_key_exists($category, Service::CATEGORIES)) {
                $query->where('category', $category);
            }
        }
        $status = $request->query('status', 'active');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        return view('services.index', [
            'services' => $query->get(),
            'filters' => [
                'category' => (string) $request->query('category', ''),
                'status' => (string) $status,
            ],
            'canManage' => $request->user()->isOwner(),
        ]);
    }

    public function create(): View
    {
        return view('services.form', [
            'service' => new Service(['category' => 'cleaning', 'is_active' => true, 'sort_order' => ((int) Service::query()->max('sort_order')) + 1]),
            'histories' => collect(),
        ]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $service = DB::transaction(function () use ($data, $request) {
            $service = Service::query()->create([
                'code' => $data['code'],
                'name' => trim($data['name']),
                'slug' => $this->uniqueSlug($data['name']),
                'category' => $data['category'],
                'description' => filled($data['description'] ?? null) ? trim($data['description']) : null,
                'price_min' => round((float) $data['price_min'], 2),
                'price_max' => filled($data['price_max'] ?? null) ? round((float) $data['price_max'], 2) : null,
                'estimated_hours' => $data['estimated_hours'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? false),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            SopTemplate::query()->firstOrCreate(
                ['service_id' => $service->id],
                [
                    'name' => 'SOP '.$service->name,
                    'description' => 'Template checklist layanan '.$service->name.'. Lengkapi langkah kerja sesuai praktik operasional.',
                    'is_active' => true,
                    'updated_by' => $request->user()->id,
                ]
            );

            $this->logger->log('service.created', 'Layanan '.$service->name.' ('.$service->code.') ditambahkan.', $service);

            return $service;
        });

        return redirect()->route('services.edit', $service)->with('success', 'Layanan berhasil ditambahkan. Atur harga dan template SOP bila perlu.');
    }

    public function edit(Service $service): View
    {
        $service->load(['sopTemplate.steps']);
        $histories = $service->priceHistories()->with('changedBy:id,name')->orderByDesc('created_at')->limit(30)->get();
        $usedCount = OrderService::query()->where('service_id', $service->id)->count();

        return view('services.form', [
            'service' => $service,
            'histories' => $histories,
            'usedCount' => $usedCount,
        ]);
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $data = $request->validated();
        $newMin = round((float) $data['price_min'], 2);
        $newMax = filled($data['price_max'] ?? null) ? round((float) $data['price_max'], 2) : null;
        $oldMin = (float) $service->price_min;
        $oldMax = $service->price_max !== null ? (float) $service->price_max : null;
        $priceChanged = abs($newMin - $oldMin) > 0.001 || ($oldMax === null) !== ($newMax === null) || ($oldMax !== null && $newMax !== null && abs($newMax - $oldMax) > 0.001);

        if ($priceChanged && blank($data['price_reason'] ?? null)) {
            throw new BusinessRuleException('Alasan perubahan harga wajib diisi.');
        }

        DB::transaction(function () use ($service, $data, $newMin, $newMax, $oldMin, $oldMax, $priceChanged, $request) {
            $slug = $service->name !== trim($data['name']) ? $this->uniqueSlug($data['name'], $service->id) : $service->slug;
            $service->update([
                'code' => $data['code'],
                'name' => trim($data['name']),
                'slug' => $slug,
                'category' => $data['category'],
                'description' => filled($data['description'] ?? null) ? trim($data['description']) : null,
                'price_min' => $newMin,
                'price_max' => $newMax,
                'estimated_hours' => $data['estimated_hours'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? false),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            if ($priceChanged) {
                ServicePriceHistory::query()->create([
                    'service_id' => $service->id,
                    'changed_by' => $request->user()->id,
                    'old_price_min' => $oldMin,
                    'old_price_max' => $oldMax,
                    'new_price_min' => $newMin,
                    'new_price_max' => $newMax,
                    'reason' => trim((string) $data['price_reason']),
                    'created_at' => now(),
                ]);
            }

            $this->logger->log(
                'service.updated',
                'Layanan '.$service->name.' ('.$service->code.') diperbarui'.($priceChanged ? ' termasuk perubahan harga.' : '.'),
                $service,
                ['price_changed' => $priceChanged, 'old_min' => $oldMin, 'old_max' => $oldMax, 'new_min' => $newMin, 'new_max' => $newMax]
            );
        });

        return redirect()->route('services.edit', $service)->with('success', 'Layanan berhasil diperbarui.');
    }

    public function updatePrice(ServicePriceRequest $request, Service $service): RedirectResponse
    {
        $data = $request->validated();
        $newMin = round((float) $data['price_min'], 2);
        $newMax = filled($data['price_max'] ?? null) ? round((float) $data['price_max'], 2) : null;
        $oldMin = (float) $service->price_min;
        $oldMax = $service->price_max !== null ? (float) $service->price_max : null;
        $changed = abs($newMin - $oldMin) > 0.001 || ($oldMax === null) !== ($newMax === null) || ($oldMax !== null && $newMax !== null && abs($newMax - $oldMax) > 0.001);

        if (! $changed) {
            throw new BusinessRuleException('Harga baru sama dengan harga saat ini.');
        }

        DB::transaction(function () use ($service, $data, $newMin, $newMax, $oldMin, $oldMax, $request) {
            $service->update(['price_min' => $newMin, 'price_max' => $newMax]);
            ServicePriceHistory::query()->create([
                'service_id' => $service->id,
                'changed_by' => $request->user()->id,
                'old_price_min' => $oldMin,
                'old_price_max' => $oldMax,
                'new_price_min' => $newMin,
                'new_price_max' => $newMax,
                'reason' => trim($data['reason']),
                'created_at' => now(),
            ]);
            $this->logger->log(
                'service.price_updated',
                'Harga layanan '.$service->name.' diubah dari '.rupiah($oldMin).' menjadi '.rupiah($newMin).'.',
                $service,
                ['reason' => trim($data['reason'])]
            );
        });

        return redirect()->route('services.edit', $service)->with('success', 'Harga layanan diperbarui dan tercatat di riwayat. Pesanan lama tidak berubah.');
    }

    public function toggle(Service $service): RedirectResponse
    {
        $service->update(['is_active' => ! $service->is_active]);
        $this->logger->log(
            $service->is_active ? 'service.activated' : 'service.deactivated',
            'Layanan '.$service->name.' '.($service->is_active ? 'diaktifkan' : 'dinonaktifkan').'.',
            $service
        );

        return back()->with('success', 'Status layanan '.$service->name.' diperbarui.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $inUse = OrderService::query()
            ->where('service_id', $service->id)
            ->whereIn('status', [OrderService::STATUS_RECOMMENDED, OrderService::STATUS_APPROVED, OrderService::STATUS_IN_PROGRESS])
            ->exists();
        if ($inUse) {
            throw new BusinessRuleException('Layanan masih digunakan pada pesanan berjalan. Nonaktifkan saja agar tidak muncul di pilihan baru.');
        }

        $name = $service->name;
        $service->update(['is_active' => false]);
        $service->delete();
        $this->logger->log('service.deleted', 'Layanan '.$name.' diarsipkan.', $service);

        return redirect()->route('services.index')->with('success', 'Layanan '.$name.' berhasil diarsipkan.');
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'layanan';
        $slug = $base;
        $i = 2;
        while (Service::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}

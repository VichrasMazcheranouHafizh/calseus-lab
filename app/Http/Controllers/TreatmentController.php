<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChecklistRequest;
use App\Http\Requests\MaterialUsageRequest;
use App\Models\Material;
use App\Models\Order;
use App\Models\TreatmentRecord;
use App\Models\WorkLog;
use App\Services\InventoryService;
use App\Services\TreatmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TreatmentController extends Controller
{
    public function __construct(
        private readonly TreatmentService $treatments,
        private readonly InventoryService $inventory,
    ) {}

    public function show(TreatmentRecord $treatment): View
    {
        $treatment->load([
            'orderService.service',
            'shoe.order.customer',
            'operator',
            'completions.checker',
            'workLogs.operator',
            'materialUsages.material',
            'materialUsages.recorder',
        ]);
        $order = $treatment->shoe->order;
        $order->load(['orderServices.treatmentRecord']);

        $materials = Material::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $canEdit = $order->status === Order::STATUS_IN_PROGRESS && ! $treatment->isCompleted();

        return view('work.treatment', [
            'treatment' => $treatment,
            'order' => $order,
            'service' => $treatment->orderService,
            'materials' => $materials,
            'canEdit' => $canEdit,
            'runningLog' => $treatment->workLogs->firstWhere('ended_at', null),
            'myRunningLog' => WorkLog::query()
                ->with('treatment.orderService')
                ->where('operator_id', request()->user()->id)
                ->whereNull('ended_at')
                ->first(),
        ]);
    }

    public function syncChecklist(ChecklistRequest $request, TreatmentRecord $treatment): RedirectResponse
    {
        $treatment->load('completions');
        $this->treatments->syncChecklist($treatment, $request->validated()['checked'] ?? [], $request->user());

        return back()->with('success', 'Checklist SOP diperbarui.');
    }

    public function complete(Request $request, TreatmentRecord $treatment): RedirectResponse
    {
        $this->treatments->complete($treatment, $request->user());

        return redirect()->route('work.show', $treatment->shoe->order_id)
            ->with('success', 'Layanan '.$treatment->orderService->service_name.' ditandai selesai.');
    }

    public function reopen(Request $request, TreatmentRecord $treatment): RedirectResponse
    {
        $this->treatments->reopen($treatment, $request->user());

        return back()->with('success', 'Layanan dibuka kembali untuk pengerjaan ulang.');
    }

    public function useMaterial(MaterialUsageRequest $request, TreatmentRecord $treatment): RedirectResponse
    {
        $data = $request->validated();
        $material = Material::query()->findOrFail($data['material_id']);
        $this->inventory->useMaterial($treatment, $material, (float) $data['quantity'], $data['notes'] ?? null, $request->user());

        return back()->with('success', 'Pemakaian bahan '.$material->name.' dicatat dan mengurangi stok.');
    }
}

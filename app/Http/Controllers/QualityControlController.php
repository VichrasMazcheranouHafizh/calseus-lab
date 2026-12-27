<?php

namespace App\Http\Controllers;

use App\Http\Requests\QualityCheckRequest;
use App\Models\CarePassport;
use App\Models\Order;
use App\Services\QualityControlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QualityControlController extends Controller
{
    public function __construct(private readonly QualityControlService $qc) {}

    public function index(Request $request): View
    {
        $orders = Order::query()
            ->where('status', Order::STATUS_QUALITY_CONTROL)
            ->with([
                'customer:id,customer_code,name',
                'shoes.passport.qualityChecks.checker',
                'shoes.orderServices',
                'orderServices',
            ])
            ->oldest('submitted_to_qc_at')
            ->paginate(8);

        $recentReady = Order::query()
            ->where('status', Order::STATUS_READY_FOR_PICKUP)
            ->with(['customer:id,customer_code,name', 'shoes.passport'])
            ->latest('ready_at')
            ->limit(6)
            ->get();

        return view('qc.index', [
            'orders' => $orders,
            'recentReady' => $recentReady,
        ]);
    }

    public function record(QualityCheckRequest $request, CarePassport $passport): RedirectResponse
    {
        $check = $this->qc->record($passport, $request->validated(), $request->user());

        return back()->with(
            'success',
            $check->passed
                ? 'Hasil QC untuk '.$passport->passport_number.' lulus.'
                : 'Hasil QC untuk '.$passport->passport_number.' belum lulus. Pesanan tetap di tahap QC dan dapat dikembalikan untuk pengerjaan ulang.'
        );
    }
}

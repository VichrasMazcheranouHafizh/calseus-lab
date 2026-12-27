<?php

namespace App\Http\Controllers;

use App\Http\Requests\InspectionRequest;
use App\Models\OrderShoe;
use App\Services\InspectionService;
use Illuminate\Http\RedirectResponse;

class InspectionController extends Controller
{
    public function __construct(private readonly InspectionService $inspections) {}

    public function save(InspectionRequest $request, OrderShoe $shoe): RedirectResponse
    {
        $this->inspections->save($shoe, $request->validated(), $request->user());

        return redirect()->to(route('orders.show', $shoe->order_id).'#sepatu-'.$shoe->id)
            ->with('success', 'Hasil inspeksi '.$shoe->label().' disimpan.');
    }
}

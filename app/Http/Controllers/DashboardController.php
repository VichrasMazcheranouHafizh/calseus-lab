<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    public function index(Request $request): View
    {
        $period = Period::resolve($request, 'this_month');
        abort_if($period['start']->diffInDays($period['end']) > 400, 422, 'Rentang periode terlalu panjang.');

        return view('dashboard.index', [
            'period' => $period,
            'data' => $this->dashboard->data($period['start'], $period['end']),
        ]);
    }
}

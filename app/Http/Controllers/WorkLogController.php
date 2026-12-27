<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkLogManualRequest;
use App\Models\TreatmentRecord;
use App\Models\WorkLog;
use App\Services\WorkLogService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkLogController extends Controller
{
    public function __construct(private readonly WorkLogService $workLogs) {}

    public function start(Request $request, TreatmentRecord $treatment): RedirectResponse
    {
        $this->workLogs->start($treatment, $request->user());

        return back()->with('success', 'Timer kerja dimulai.');
    }

    public function stop(Request $request, WorkLog $log): RedirectResponse
    {
        $this->workLogs->stop($log, $request->user());

        return back()->with('success', 'Timer kerja dihentikan.');
    }

    public function manual(WorkLogManualRequest $request, TreatmentRecord $treatment): RedirectResponse
    {
        $data = $request->validated();
        $startedAt = Carbon::parse($data['started_at'], config('app.timezone'));
        $endedAt = Carbon::parse($data['ended_at'], config('app.timezone'));

        $this->workLogs->addManual($treatment, $startedAt, $endedAt, $data['notes'] ?? null, $request->user());

        return back()->with('success', 'Log waktu kerja manual ditambahkan.');
    }
}

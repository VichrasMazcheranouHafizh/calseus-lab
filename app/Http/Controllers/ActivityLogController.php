<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = ActivityLog::query()->with('user:id,name,email');

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', '%'.$search.'%')
                    ->orWhere('action', 'like', '%'.$search.'%')
                    ->orWhere('subject_type', 'like', '%'.$search.'%');
            });
        }
        if ($userId = $request->query('user')) {
            $query->where('user_id', (int) $userId);
        }
        if ($action = $request->query('action')) {
            $query->where('action', 'like', $action.'%');
        }
        if ($from = $request->query('from')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $actions = ActivityLog::query()->select('action')->distinct()->orderBy('action')->pluck('action')
            ->map(fn ($a) => str_contains($a, '.') ? explode('.', $a)[0] : $a)->unique()->values();

        return view('activity.index', [
            'logs' => $query->orderByDesc('id')->paginate(25)->withQueryString(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'actions' => $actions,
            'filters' => [
                'q' => $search ?? '',
                'user' => (string) $request->query('user', ''),
                'action' => (string) $request->query('action', ''),
                'from' => (string) $request->query('from', ''),
                'to' => (string) $request->query('to', ''),
            ],
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\SopTemplateRequest;
use App\Models\SopStep;
use App\Models\SopTemplate;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SopController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): View
    {
        $templates = SopTemplate::query()
            ->with(['service', 'steps', 'updater:id,name'])
            ->get()
            ->sortBy(fn (SopTemplate $t) => $t->service?->sort_order ?? 999);

        return view('work.sop.index', [
            'templates' => $templates,
            'canManage' => $request->user()->isOwner(),
        ]);
    }

    public function edit(SopTemplate $sopTemplate): View
    {
        $sopTemplate->load(['service', 'steps']);

        return view('work.sop.edit', ['template' => $sopTemplate]);
    }

    public function update(SopTemplateRequest $request, SopTemplate $sopTemplate): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($sopTemplate, $data, $request) {
            $sopTemplate->update([
                'name' => trim($data['name']),
                'description' => filled($data['description'] ?? null) ? trim($data['description']) : null,
                'is_active' => (bool) ($data['is_active'] ?? false),
                'updated_by' => $request->user()->id,
            ]);

            $existing = $sopTemplate->steps()->get()->keyBy('id');
            $keptIds = [];
            $position = 1;
            foreach (($data['steps'] ?? []) as $row) {
                $title = trim((string) ($row['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $attributes = [
                    'position' => $position++,
                    'title' => $title,
                    'description' => filled($row['description'] ?? null) ? trim((string) $row['description']) : null,
                    'is_required' => (bool) ($row['is_required'] ?? false),
                ];
                $id = isset($row['id']) ? (int) $row['id'] : null;
                if ($id && $existing->has($id)) {
                    $existing->get($id)->update($attributes);
                    $keptIds[] = $id;
                } else {
                    $step = SopStep::query()->create(array_merge($attributes, ['sop_template_id' => $sopTemplate->id]));
                    $keptIds[] = $step->id;
                }
            }

            // Steps removed from the template are deleted. Checklists already snapshotted
            // on treatments stay intact because sop_completions stores step_title and nulls sop_step_id.
            SopStep::query()
                ->where('sop_template_id', $sopTemplate->id)
                ->whereNotIn('id', $keptIds === [] ? [0] : $keptIds)
                ->delete();

            $this->logger->log(
                'sop.updated',
                'Template SOP '.$sopTemplate->name.' diperbarui ('.count($keptIds).' langkah). Perubahan berlaku untuk pengerjaan berikutnya.',
                $sopTemplate,
                ['steps' => count($keptIds)]
            );
        });

        return redirect()->route('sop.edit', $sopTemplate)->with('success', 'Template SOP berhasil diperbarui. Pengerjaan yang sudah berjalan tetap memakai checklist lama.');
    }
}

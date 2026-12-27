<?php

namespace App\Http\Controllers;

use App\Http\Requests\MarketingContentRequest;
use App\Models\MarketingContent;
use App\Services\ActivityLogger;
use App\Services\SecureFileStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MarketingContentController extends Controller
{
    public function __construct(
        private readonly SecureFileStore $files,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $query = MarketingContent::query()->with(['creator:id,name']);

        if ($search = trim((string) $request->query('q'))) {
            $query->where('title', 'like', '%'.$search.'%');
        }
        if (($status = $request->query('status')) && array_key_exists($status, MarketingContent::STATUSES)) {
            $query->where('status', $status);
        }
        if (($channel = $request->query('channel')) && array_key_exists($channel, MarketingContent::CHANNELS)) {
            $query->where('channel', $channel);
        }

        $counts = MarketingContent::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('marketing.contents.index', [
            'contents' => $query->orderByDesc('updated_at')->paginate(10)->withQueryString(),
            'counts' => $counts,
            'filters' => [
                'q' => $search ?? '',
                'status' => (string) $request->query('status', ''),
                'channel' => (string) $request->query('channel', ''),
            ],
        ]);
    }

    public function create(): View
    {
        return view('marketing.contents.form', [
            'content' => new MarketingContent(['channel' => 'instagram', 'type' => 'content', 'status' => 'draft']),
        ]);
    }

    public function store(MarketingContentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $fileMeta = null;
        if ($request->hasFile('file')) {
            $fileMeta = $this->files->storeDocument($request->file('file'), 'marketing', 'promo', 4_194_304);
        }

        $content = MarketingContent::query()->create([
            'title' => trim($data['title']),
            'channel' => $data['channel'],
            'type' => $data['type'],
            'status' => $data['status'],
            'scheduled_for' => $data['scheduled_for'] ?? null,
            'published_at' => $data['status'] === 'published' ? now() : null,
            'content' => filled($data['content'] ?? null) ? trim($data['content']) : null,
            'file_path' => $fileMeta['path'] ?? null,
            'file_name' => $fileMeta['original_name'] ?? null,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);
        $this->logger->log('marketing_content.created', 'Konten pemasaran "'.$content->title.'" dibuat.', $content);

        return redirect()->route('marketing.contents.index')->with('success', 'Konten pemasaran berhasil dibuat.');
    }

    public function edit(MarketingContent $content): View
    {
        return view('marketing.contents.form', ['content' => $content]);
    }

    public function update(MarketingContentRequest $request, MarketingContent $content): RedirectResponse
    {
        $data = $request->validated();
        $filePath = $content->file_path;
        $fileName = $content->file_name;
        $oldPath = null;

        if ($request->boolean('remove_file') && $filePath) {
            $oldPath = $filePath;
            $filePath = null;
            $fileName = null;
        }
        if ($request->hasFile('file')) {
            $oldPath = $content->file_path;
            $meta = $this->files->storeDocument($request->file('file'), 'marketing', 'promo', 4_194_304);
            $filePath = $meta['path'];
            $fileName = $meta['original_name'];
        }

        $publishing = $data['status'] === 'published' && $content->status !== 'published';
        $content->update([
            'title' => trim($data['title']),
            'channel' => $data['channel'],
            'type' => $data['type'],
            'status' => $data['status'],
            'scheduled_for' => $data['scheduled_for'] ?? null,
            'published_at' => $data['status'] === 'published' ? ($content->published_at ?? now()) : null,
            'content' => filled($data['content'] ?? null) ? trim($data['content']) : null,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'updated_by' => $request->user()->id,
        ]);

        if ($oldPath) {
            $this->files->delete($oldPath);
        }

        $this->logger->log('marketing_content.updated', 'Konten pemasaran "'.$content->title.'" diperbarui'.($publishing ? ' dan ditandai terbit.' : '.'), $content);

        return redirect()->route('marketing.contents.index')->with('success', 'Konten pemasaran berhasil diperbarui.');
    }

    public function destroy(MarketingContent $content): RedirectResponse
    {
        $title = $content->title;
        $content->delete();
        $this->logger->log('marketing_content.deleted', 'Konten pemasaran "'.$title.'" dihapus.', $content);

        return back()->with('success', 'Konten pemasaran "'.$title.'" dihapus.');
    }

    public function file(MarketingContent $content): StreamedResponse
    {
        abort_unless(filled($content->file_path) && Storage::disk('local')->exists($content->file_path), 404);

        return Storage::disk('local')->response($content->file_path, $content->file_name ?: basename($content->file_path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

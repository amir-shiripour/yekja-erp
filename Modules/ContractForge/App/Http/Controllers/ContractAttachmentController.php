<?php

namespace Modules\ContractForge\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Traits\FileUploadTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\ContractForge\App\Http\Requests\StoreContractAttachmentRequest;
use Modules\ContractForge\App\Http\Requests\UpdateContractAttachmentRequest;
use Modules\ContractForge\App\Models\ContractAttachment;

class ContractAttachmentController extends Controller
{
    use FileUploadTrait;

    public function index(Request $request)
    {
        $query = ContractAttachment::query();

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('file_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('type', (string) $request->query('type'));
        }

        if ($request->filled('status')) {
            if ($request->query('status') === 'active') {
                $query->where('is_active', true);
            } elseif ($request->query('status') === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $perPage = min(100, max(5, (int) $request->query('per_page', 15)));
        $attachments = $query->orderByDesc('created_at')->paginate($perPage)->withQueryString();

        $totalCount = ContractAttachment::count();
        $imageCount = ContractAttachment::where('type', ContractAttachment::TYPE_IMAGE)->count();
        $fileCount = ContractAttachment::where('type', ContractAttachment::TYPE_FILE)->count();
        $compositeCount = ContractAttachment::where('type', ContractAttachment::TYPE_COMPOSITE)->count();

        return view('contractforge::user.attachments.index', compact(
            'attachments',
            'totalCount',
            'imageCount',
            'fileCount',
            'compositeCount'
        ));
    }

    public function create()
    {
        return view('contractforge::user.attachments.create');
    }

    public function store(StoreContractAttachmentRequest $request)
    {
        $validated = $request->validated();
        $code = trim((string) ($validated['code'] ?? ''));
        if ($code === '') {
            $code = 'att_' . strtolower(Str::random(8));
        }

        $processedItems = $this->processItems($request, $validated['items'] ?? []);
        $summary = $this->summarizeItems($processedItems);

        ContractAttachment::create([
            'name' => $validated['name'],
            'code' => $code,
            'type' => $summary['type'],
            'content' => $summary['content'],
            'items' => $processedItems,
            'file_path' => $summary['file_path'],
            'file_name' => $summary['file_name'],
            'mime_type' => $summary['mime_type'],
            'file_size' => $summary['file_size'],
            'file_hash' => $summary['file_hash'],
            'image_width' => $summary['image_width'],
            'align' => $summary['align'],
            'layout' => $validated['layout'] ?? ContractAttachment::LAYOUT_STACK,
            'display_mode' => $validated['display_mode'] ?? ContractAttachment::DISPLAY_INLINE,
            'show_box' => $request->boolean('show_box', false),
            'is_active' => $request->boolean('is_active', true),
            'created_by' => Auth::id(),
        ]);

        return redirect()
            ->route('user.contracts.attachments.index')
            ->with('success', 'پیوست جدید با موفقیت ایجاد شد.');
    }

    public function edit(ContractAttachment $attachment)
    {
        return view('contractforge::user.attachments.edit', compact('attachment'));
    }

    public function update(UpdateContractAttachmentRequest $request, ContractAttachment $attachment)
    {
        $validated = $request->validated();
        $code = trim((string) ($validated['code'] ?? ''));
        if ($code === '') {
            $code = $attachment->code ?: ('att_' . strtolower(Str::random(8)));
        }

        $oldPaths = $attachment->allStoredFilePaths();
        $processedItems = $this->processItems($request, $validated['items'] ?? []);
        $summary = $this->summarizeItems($processedItems);

        $attachment->update([
            'name' => $validated['name'],
            'code' => $code,
            'type' => $summary['type'],
            'content' => $summary['content'],
            'items' => $processedItems,
            'file_path' => $summary['file_path'],
            'file_name' => $summary['file_name'],
            'mime_type' => $summary['mime_type'],
            'file_size' => $summary['file_size'],
            'file_hash' => $summary['file_hash'],
            'image_width' => $summary['image_width'],
            'align' => $summary['align'],
            'layout' => $validated['layout'] ?? ContractAttachment::LAYOUT_STACK,
            'display_mode' => $validated['display_mode'] ?? ContractAttachment::DISPLAY_INLINE,
            'show_box' => $request->boolean('show_box', false),
            'is_active' => $request->boolean('is_active', false),
        ]);

        // Clean up any removed or replaced files from storage
        $newPaths = $attachment->fresh()->allStoredFilePaths();
        foreach (array_diff($oldPaths, $newPaths) as $orphanPath) {
            if (Storage::disk('public')->exists($orphanPath)) {
                Storage::disk('public')->delete($orphanPath);
            }
        }

        return redirect()
            ->route('user.contracts.attachments.index')
            ->with('success', 'پیوست با موفقیت به‌روزرسانی شد.');
    }

    public function destroy(ContractAttachment $attachment)
    {
        foreach ($attachment->allStoredFilePaths() as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        $attachment->delete();

        return redirect()
            ->route('user.contracts.attachments.index')
            ->with('success', 'پیوست با موفقیت حذف شد.');
    }

    public function download(Request $request, ContractAttachment $attachment)
    {
        $itemIndex = $request->query('item');
        $filePath = $attachment->file_path;
        $fileName = $attachment->file_name;

        if ($itemIndex !== null && is_numeric($itemIndex)) {
            $items = $attachment->normalizedItems();
            $target = $items[(int) $itemIndex] ?? null;
            if (is_array($target) && !empty($target['file_path'])) {
                $filePath = $target['file_path'];
                $fileName = $target['file_name'] ?? basename($filePath);
            }
        }

        if (empty($filePath) || !Storage::disk('public')->exists($filePath)) {
            abort(404, 'فایل پیوست یافت نشد.');
        }

        return Storage::disk('public')->download(
            $filePath,
            $fileName ?: basename($filePath)
        );
    }

    /**
     * Normalize & upload files for every sub-item using FileUploadTrait.
     */
    protected function processItems(Request $request, array $rawItems): array
    {
        $result = [];

        foreach ($rawItems as $key => $raw) {
            $type = $raw['type'] ?? ContractAttachment::TYPE_TEXT;

            if ($type === ContractAttachment::TYPE_TEXT) {
                $result[] = [
                    'type' => ContractAttachment::TYPE_TEXT,
                    'content' => (string) ($raw['content'] ?? ''),
                    'align' => in_array($raw['align'] ?? '', ['right', 'center', 'left', 'justify'], true) ? $raw['align'] : 'center',
                    'font_size' => in_array($raw['font_size'] ?? '', ['sm', 'base', 'lg'], true) ? $raw['font_size'] : 'base',
                    'is_bold' => !empty($raw['is_bold']),
                ];
                continue;
            }

            $filePath = $raw['existing_file_path'] ?? null;
            $fileName = $raw['existing_file_name'] ?? null;
            $mimeType = $raw['existing_mime_type'] ?? null;
            $fileSize = isset($raw['existing_file_size']) ? (int) $raw['existing_file_size'] : null;
            $fileHash = $raw['existing_file_hash'] ?? null;

            if ($request->hasFile("items.{$key}.file")) {
                $uploaded = $request->file("items.{$key}.file");
                $fileName = $uploaded->getClientOriginalName();
                $mimeType = $uploaded->getMimeType();
                $fileSize = $uploaded->getSize();
                $fileHash = hash_file('sha256', $uploaded->getRealPath());
                $filePath = $this->uploadFile($uploaded, 'contractforge/attachments', 'public');
            }

            if ($type === ContractAttachment::TYPE_IMAGE) {
                $result[] = [
                    'type' => ContractAttachment::TYPE_IMAGE,
                    'file_path' => $filePath,
                    'file_name' => $fileName,
                    'mime_type' => $mimeType,
                    'file_size' => $fileSize,
                    'file_hash' => $fileHash,
                    'width' => max(40, min(600, (int) ($raw['width'] ?? 140))),
                    'align' => in_array($raw['align'] ?? '', ['right', 'center', 'left'], true) ? $raw['align'] : 'center',
                    'caption' => trim((string) ($raw['caption'] ?? '')),
                ];
            } elseif ($type === ContractAttachment::TYPE_FILE) {
                $result[] = [
                    'type' => ContractAttachment::TYPE_FILE,
                    'file_path' => $filePath,
                    'file_name' => $fileName,
                    'mime_type' => $mimeType,
                    'file_size' => $fileSize,
                    'file_hash' => $fileHash,
                    'file_display_mode' => in_array($raw['file_display_mode'] ?? '', ['inline_card', 'inline_compact', 'new_page'], true)
                        ? $raw['file_display_mode']
                        : 'inline_card',
                    'caption' => trim((string) ($raw['caption'] ?? '')),
                ];
            }
        }

        return $result;
    }

    /**
     * Derive top-level summary metadata for list previews and backward-compatible queries.
     */
    protected function summarizeItems(array $items): array
    {
        $types = array_values(array_unique(array_column($items, 'type')));
        $summaryType = count($items) > 1 || count($types) > 1
            ? ContractAttachment::TYPE_COMPOSITE
            : ($types[0] ?? ContractAttachment::TYPE_TEXT);

        $firstFileItem = collect($items)->first(fn ($i) => !empty($i['file_path']));
        $firstTextItem = collect($items)->first(fn ($i) => ($i['type'] ?? '') === ContractAttachment::TYPE_TEXT);

        return [
            'type' => $summaryType,
            'content' => $firstTextItem['content'] ?? null,
            'file_path' => $firstFileItem['file_path'] ?? null,
            'file_name' => $firstFileItem['file_name'] ?? null,
            'mime_type' => $firstFileItem['mime_type'] ?? null,
            'file_size' => $firstFileItem['file_size'] ?? null,
            'file_hash' => $firstFileItem['file_hash'] ?? null,
            'image_width' => $firstFileItem['width'] ?? 140,
            'align' => $items[0]['align'] ?? 'center',
        ];
    }
}

<?php

namespace Modules\ContractForge\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Modules\ContractForge\Services\TokenResolver;

class ContractAttachment extends Model
{
    protected $table = 'contract_attachments';

    public const TYPE_IMAGE = 'image';
    public const TYPE_TEXT = 'text';
    public const TYPE_FILE = 'file';
    public const TYPE_COMPOSITE = 'composite';

    public const LAYOUT_STACK = 'stack';
    public const LAYOUT_GRID_2 = 'grid_2';
    public const LAYOUT_GRID_3 = 'grid_3';

    public const DISPLAY_INLINE = 'inline';
    public const DISPLAY_COMPACT = 'compact';
    public const DISPLAY_NEW_PAGE = 'new_page';

    protected $fillable = [
        'tenant_id',
        'name',
        'code',
        'type',
        'content',
        'items',
        'file_path',
        'file_name',
        'mime_type',
        'file_size',
        'file_hash',
        'image_width',
        'align',
        'layout',
        'display_mode',
        'show_box',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'items' => 'array',
        'is_active' => 'boolean',
        'show_box' => 'boolean',
        'image_width' => 'integer',
        'file_size' => 'integer',
    ];

    public static function typeLabels(): array
    {
        return [
            self::TYPE_COMPOSITE => 'گروه ترکیبی (چندآیتمی)',
            self::TYPE_IMAGE => 'تصویر (مهر / لوگو / امضا)',
            self::TYPE_TEXT => 'متن / بند پیوست',
            self::TYPE_FILE => 'فایل ضمیمه (PDF / Word / ...)',
        ];
    }

    public static function layoutLabels(): array
    {
        return [
            self::LAYOUT_STACK => 'زیر هم (عمودی)',
            self::LAYOUT_GRID_2 => 'دو ستونه (کنار هم)',
            self::LAYOUT_GRID_3 => 'سه ستونه (کنار هم)',
        ];
    }

    public static function displayModeLabels(): array
    {
        return [
            self::DISPLAY_INLINE => 'نمایش در همان جایگاه سند',
            self::DISPLAY_COMPACT => 'نمایش فشرده و کوچک در همان جایگاه',
            self::DISPLAY_NEW_PAGE => 'انتقال به صفحه جدید در PDF و چاپ',
        ];
    }

    public function getTokenAttribute(): string
    {
        return '{attachment:' . $this->code . '}';
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->fileUrlFor($this->file_path);
    }

    public function fileUrlFor(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    public function dataUriFor(?string $path, ?string $mime = null): ?string
    {
        if (empty($path) || !Storage::disk('public')->exists($path)) {
            return null;
        }

        $bytes = Storage::disk('public')->get($path);
        $resolvedMime = $mime ?: 'image/png';

        return 'data:' . $resolvedMime . ';base64,' . base64_encode($bytes);
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '—';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }

    public function getFormattedSizeAttribute(): string
    {
        return self::formatBytes((int) ($this->file_size ?? 0));
    }

    /**
     * Normalized items list (supports both new multi-item JSON and legacy single-item rows).
     */
    public function normalizedItems(): array
    {
        if (is_array($this->items) && count($this->items) > 0) {
            return array_values($this->items);
        }

        if ($this->type === self::TYPE_TEXT) {
            return [[
                'type' => self::TYPE_TEXT,
                'content' => (string) ($this->content ?? ''),
                'align' => $this->align ?: 'justify',
                'font_size' => 'base',
                'is_bold' => false,
            ]];
        }

        if ($this->type === self::TYPE_IMAGE) {
            return [[
                'type' => self::TYPE_IMAGE,
                'file_path' => $this->file_path,
                'file_name' => $this->file_name,
                'mime_type' => $this->mime_type,
                'file_size' => $this->file_size,
                'file_hash' => $this->file_hash,
                'width' => $this->image_width ?: 140,
                'align' => $this->align ?: 'center',
                'caption' => '',
            ]];
        }

        if ($this->type === self::TYPE_FILE) {
            return [[
                'type' => self::TYPE_FILE,
                'file_path' => $this->file_path,
                'file_name' => $this->file_name,
                'mime_type' => $this->mime_type,
                'file_size' => $this->file_size,
                'file_hash' => $this->file_hash,
                'file_display_mode' => 'inline_card',
                'caption' => $this->name,
            ]];
        }

        return [];
    }

    /**
     * Collect all stored file paths belonging to this attachment (for safe cleanup).
     */
    public function allStoredFilePaths(): array
    {
        $paths = [];
        if (!empty($this->file_path)) {
            $paths[] = $this->file_path;
        }
        foreach ((array) ($this->items ?? []) as $item) {
            if (!empty($item['file_path']) && is_string($item['file_path'])) {
                $paths[] = $item['file_path'];
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * Render attachment HTML safely for Web, Print, and headless Chrome PDF (Browsershot).
     */
    public function renderHtml(?object $entity = null, array $extraTokens = [], ?string $overrideAlign = null): string
    {
        $items = $this->normalizedItems();
        if (empty($items)) {
            return '';
        }

        $displayMode = $this->display_mode ?: self::DISPLAY_INLINE;
        $layout = $this->layout ?: self::LAYOUT_STACK;
        $isCompact = $displayMode === self::DISPLAY_COMPACT;
        $isNewPage = $displayMode === self::DISPLAY_NEW_PAGE;
        $showBox = (bool) $this->show_box;

        $renderedParts = [];
        foreach ($items as $idx => $item) {
            $part = $this->renderSingleItem($item, $idx, $entity, $extraTokens, $overrideAlign, $isCompact);
            if ($part !== '') {
                $renderedParts[] = $part;
            }
        }

        if (empty($renderedParts)) {
            return '';
        }

        $wrapperStyles = ['direction: rtl;'];
        if ($isNewPage) {
            $wrapperStyles[] = 'page-break-before: always; break-before: page; margin-top: 0; padding-top: 8px;';
        } else {
            $wrapperStyles[] = $isCompact ? 'margin: 8px 0;' : 'margin: 16px 0;';
        }
        $wrapperStyles[] = 'page-break-inside: avoid; break-inside: avoid;';

        if ($showBox || $isNewPage) {
            $wrapperStyles[] = 'border: 1px solid #e2e8f0; border-radius: 12px; padding: ' . ($isCompact ? '10px 12px' : '16px 18px') . '; background: #f8fafc;';
        }

        $headerHtml = '';
        if ($isNewPage) {
            $safeName = e($this->name);
            $headerHtml = "<div style='border-bottom: 1px solid #cbd5e1; padding-bottom: 10px; margin-bottom: 14px; display: flex; align-items: center; justify-content: space-between;'>"
                . "<span style='font-size: 14px; font-weight: 800; color: #0f172a;'>پیوست رسمی سند: {$safeName}</span>"
                . "<span style='font-size: 11px; font-weight: 700; color: #4f46e5; background: #eef2ff; padding: 2px 8px; border-radius: 6px;'>ضمیمه قرارداد</span>"
                . "</div>";
        }

        $gap = $isCompact ? '8px' : '14px';
        if ($layout === self::LAYOUT_GRID_2) {
            $gridStyle = "display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: {$gap}; align-items: start;";
        } elseif ($layout === self::LAYOUT_GRID_3) {
            $gridStyle = "display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: {$gap}; align-items: start;";
        } else {
            $gridStyle = "display: flex; flex-direction: column; gap: {$gap};";
        }

        $innerHtml = '<div style="' . $gridStyle . '">' . implode('', $renderedParts) . '</div>';

        return '<div class="contract-attachment-group" style="' . implode(' ', $wrapperStyles) . '">'
            . $headerHtml
            . $innerHtml
            . '</div>';
    }

    protected function renderSingleItem(
        array $item,
        int $idx,
        ?object $entity,
        array $extraTokens,
        ?string $overrideAlign,
        bool $isCompact
    ): string {
        $type = $item['type'] ?? self::TYPE_TEXT;
        $align = in_array($item['align'] ?? $overrideAlign ?? $this->align, ['right', 'center', 'left', 'justify'], true)
            ? ($item['align'] ?? $overrideAlign ?? $this->align)
            : 'center';

        if ($type === self::TYPE_IMAGE) {
            $path = $item['file_path'] ?? null;
            $mime = $item['mime_type'] ?? 'image/png';
            $src = $this->dataUriFor($path, $mime) ?: $this->fileUrlFor($path);
            if (empty($src)) {
                return '';
            }
            $baseWidth = max(40, min(600, (int) ($item['width'] ?? $this->image_width ?? 140)));
            $width = $isCompact ? min($baseWidth, 95) : $baseWidth;
            $caption = trim((string) ($item['caption'] ?? ''));
            if ($caption !== '' && $entity) {
                $caption = TokenResolver::resolve($caption, $entity, $extraTokens);
            }
            $captionHtml = $caption !== ''
                ? "<div style='margin-top: 6px; font-size: " . ($isCompact ? '11px' : '12px') . "; color: #334155; font-weight: 600;'>" . e($caption) . "</div>"
                : '';

            return "<div class='contract-attachment-image' style='text-align: {$align}; page-break-inside: avoid;'>"
                . "<img src=\"{$src}\" alt=\"" . e($caption ?: $this->name) . "\" style=\"display: inline-block; max-width: 100%; width: {$width}px; height: auto; object-fit: contain;\" />"
                . $captionHtml
                . "</div>";
        }

        if ($type === self::TYPE_TEXT) {
            $raw = (string) ($item['content'] ?? '');
            if (trim($raw) === '') {
                return '';
            }
            $resolved = $entity ? TokenResolver::resolve($raw, $entity, $extraTokens) : $raw;
            $fontSize = match ($item['font_size'] ?? 'base') {
                'sm' => $isCompact ? '11px' : '12px',
                'lg' => $isCompact ? '13px' : '15px',
                default => $isCompact ? '12px' : '13px',
            };
            $fontWeight = !empty($item['is_bold']) ? '700' : '400';

            return "<div class='contract-attachment-text' style='font-size: {$fontSize}; font-weight: {$fontWeight}; line-height: 1.85; color: #1e293b; text-align: {$align}; white-space: pre-wrap;'>{$resolved}</div>";
        }

        if ($type === self::TYPE_FILE) {
            $path = $item['file_path'] ?? null;
            if (empty($path)) {
                return '';
            }
            $fileName = e((string) ($item['file_name'] ?? basename($path)));
            $caption = e((string) ($item['caption'] ?: $this->name));
            $ext = strtoupper(pathinfo($fileName, PATHINFO_EXTENSION) ?: 'FILE');
            $size = e(self::formatBytes((int) ($item['file_size'] ?? 0)));
            $hashShort = !empty($item['file_hash']) ? strtoupper(substr((string) $item['file_hash'], 0, 12)) : null;
            $fileMode = $item['file_display_mode'] ?? ($isCompact ? 'inline_compact' : 'inline_card');
            $downloadUrl = route('user.contracts.attachments.download', ['attachment' => $this->id, 'item' => $idx], false);
            $isImageFile = !empty($item['mime_type']) && str_starts_with((string) $item['mime_type'], 'image/');

            // 1) Compact pill mode (همان‌جا کوچک و فشرده)
            if ($fileMode === 'inline_compact') {
                return "<div class='contract-attachment-file-compact' style='display: inline-flex; align-items: center; gap: 8px; padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff; font-size: 11px; color: #334155;'>"
                    . "<span style='padding: 1px 6px; border-radius: 5px; background: #e0e7ff; color: #3730a3; font-weight: 800; font-size: 10px;'>{$ext}</span>"
                    . "<span style='font-weight: 700;'>{$caption}</span>"
                    . "<span style='color: #64748b;'>({$size})</span>"
                    . "<a href=\"{$downloadUrl}\" target=\"_blank\" class=\"no-print\" style=\"color: #4f46e5; font-weight: 700; text-decoration: underline;\">دانلود</a>"
                    . "</div>";
            }

            $hashHtml = $hashShort
                ? "<span style='font-family: monospace; font-size: 10.5px; color: #64748b; direction: ltr; display: inline-block;'>SHA256: {$hashShort}</span>"
                : '';

            $previewHtml = '';
            if ($isImageFile) {
                $imgSrc = $this->dataUriFor($path, $item['mime_type'] ?? null) ?: $this->fileUrlFor($path);
                if ($imgSrc) {
                    $maxW = $fileMode === 'new_page' ? '100%' : '280px';
                    $maxH = $fileMode === 'new_page' ? '720px' : '180px';
                    $previewHtml = "<div style='margin-top: 12px; text-align: center;'><img src=\"{$imgSrc}\" alt=\"{$caption}\" style=\"max-width: {$maxW}; max-height: {$maxH}; border-radius: 8px; border: 1px solid #e2e8f0; object-fit: contain;\" /></div>";
                }
            }

            // 2) New page Exhibit mode (انتقال به صفحه بعد در PDF و چاپ)
            if ($fileMode === 'new_page') {
                return "<div class='contract-attachment-file-page' style='page-break-before: always; break-before: page; padding: 18px; border: 1px solid #cbd5e1; border-radius: 12px; background: #ffffff;'>"
                    . "<div style='display: flex; align-items: center; justify-content: space-between; gap: 12px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 12px;'>"
                    . "<div>"
                    . "<div style='font-size: 14px; font-weight: 800; color: #0f172a;'>پیوست فایل: {$caption}</div>"
                    . "<div style='font-size: 11.5px; color: #475569; margin-top: 4px;'>"
                    . "<span style='display:inline-block; padding: 2px 8px; border-radius: 6px; background: #e0e7ff; color: #3730a3; font-weight: 700; font-size: 10.5px; margin-left: 6px;'>{$ext}</span>"
                    . "<span dir='ltr'>{$fileName}</span> &middot; <span>{$size}</span>"
                    . ($hashHtml ? " &middot; {$hashHtml}" : '')
                    . "</div>"
                    . "</div>"
                    . "<a href=\"{$downloadUrl}\" target=\"_blank\" class=\"no-print\" style=\"display: inline-flex; align-items: center; padding: 6px 12px; border-radius: 8px; background: #4f46e5; color: #ffffff; text-decoration: none; font-size: 12px; font-weight: 700;\">دانلود فایل</a>"
                    . "</div>"
                    . ($previewHtml ?: "<div style='padding: 18px; text-align: center; font-size: 12px; color: #64748b; background: #f8fafc; border-radius: 8px; border: 1px dashed #cbd5e1;'>این فایل ({$ext}) به‌عنوان پیوست رسمی به قرارداد ضمیمه شده و اصالت آن با اثرانگشت دیجیتال ثبت گردیده است.</div>")
                    . "</div>";
            }

            // 3) Default inline_card mode (کارت رسمی همان‌جا)
            return "<div class='contract-attachment-file' style='padding: 12px 14px; border: 1px dashed #cbd5e1; border-radius: 10px; background: #f8fafc; page-break-inside: avoid;'>"
                . "<div style='display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;'>"
                . "<div>"
                . "<div style='font-size: 12.5px; font-weight: 800; color: #0f172a;'>پیوست سند: {$caption}</div>"
                . "<div style='font-size: 11.5px; color: #475569; margin-top: 3px;'>"
                . "<span style='display:inline-block; padding: 1px 7px; border-radius: 6px; background: #e0e7ff; color: #3730a3; font-weight: 700; font-size: 10.5px; margin-left: 6px;'>{$ext}</span>"
                . "<span dir='ltr'>{$fileName}</span> &middot; <span>{$size}</span>"
                . ($hashHtml ? " &middot; {$hashHtml}" : '')
                . "</div>"
                . "</div>"
                . "<a href=\"{$downloadUrl}\" target=\"_blank\" class=\"no-print\" style=\"display: inline-flex; align-items: center; padding: 5px 11px; border-radius: 8px; background: #4f46e5; color: #ffffff; text-decoration: none; font-size: 11.5px; font-weight: 700;\">دانلود فایل</a>"
                . "</div>"
                . $previewHtml
                . "</div>";
        }

        return '';
    }
}

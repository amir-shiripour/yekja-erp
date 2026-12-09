<?php

namespace Modules\ContractForge\App\Http\Requests;

use App\Tenancy\TenantManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\ContractForge\App\Models\ContractAttachment;

class UpdateContractAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->can('contractforge.manage');
    }

    public function rules(): array
    {
        $tenantId = app()->bound(TenantManager::class) ? app(TenantManager::class)->getTenantId() : null;
        $attachment = $this->route('attachment');
        $attachmentId = $attachment instanceof ContractAttachment ? $attachment->id : $attachment;

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[a-zA-Z0-9_\-]+$/',
                Rule::unique('contract_attachments', 'code')
                    ->ignore($attachmentId)
                    ->where(function ($q) use ($tenantId) {
                        return $tenantId === null ? $q->whereNull('tenant_id') : $q->where('tenant_id', $tenantId);
                    }),
            ],
            'layout' => ['nullable', Rule::in([
                ContractAttachment::LAYOUT_STACK,
                ContractAttachment::LAYOUT_GRID_2,
                ContractAttachment::LAYOUT_GRID_3,
            ])],
            'display_mode' => ['nullable', Rule::in([
                ContractAttachment::DISPLAY_INLINE,
                ContractAttachment::DISPLAY_COMPACT,
                ContractAttachment::DISPLAY_NEW_PAGE,
            ])],
            'show_box' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.type' => ['required', Rule::in([
                ContractAttachment::TYPE_IMAGE,
                ContractAttachment::TYPE_TEXT,
                ContractAttachment::TYPE_FILE,
            ])],
            'items.*.content' => ['nullable', 'string'],
            'items.*.caption' => ['nullable', 'string', 'max:255'],
            'items.*.align' => ['nullable', Rule::in(['right', 'center', 'left', 'justify'])],
            'items.*.width' => ['nullable', 'integer', 'min:40', 'max:600'],
            'items.*.font_size' => ['nullable', Rule::in(['sm', 'base', 'lg'])],
            'items.*.is_bold' => ['nullable', 'boolean'],
            'items.*.file_display_mode' => ['nullable', Rule::in(['inline_card', 'inline_compact', 'new_page'])],
            'items.*.existing_file_path' => ['nullable', 'string', 'max:500'],
            'items.*.existing_file_name' => ['nullable', 'string', 'max:255'],
            'items.*.existing_mime_type' => ['nullable', 'string', 'max:120'],
            'items.*.existing_file_size' => ['nullable', 'integer'],
            'items.*.existing_file_hash' => ['nullable', 'string', 'max:64'],
            'items.*.file' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,webp,txt,zip', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'حداقل یک آیتم (تصویر، متن یا فایل) در پیوست باید وجود داشته باشد.',
            'items.min' => 'حداقل یک آیتم در پیوست باید وجود داشته باشد.',
            'code.regex' => 'کد پیوست فقط می‌تواند شامل حروف انگلیسی، اعداد، خط تیره و زیرخط باشد.',
            'code.unique' => 'این کد پیوست قبلاً ثبت شده است.',
            'items.*.file.mimes' => 'فرمت یکی از فایل‌های بارگذاری‌شده مجاز نیست.',
        ];
    }
}

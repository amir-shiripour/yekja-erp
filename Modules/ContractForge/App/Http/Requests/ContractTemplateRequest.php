<?php

namespace Modules\ContractForge\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\ContractForge\App\Models\ContractTemplate;
use Modules\ContractForge\Services\ContractModuleHelper;
use Modules\ContractForge\Support\SigningMode;

abstract class ContractTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('contractforge.manage');
    }

    protected function allowedEntityTypes(): array
    {
        $allowed = array_keys(ContractModuleHelper::getAvailableEntityTypes($this->user()));

        $current = $this->route('template');
        if ($current instanceof ContractTemplate
            && is_string($current->entity_type)
            && $current->entity_type !== ''
            && ! in_array($current->entity_type, $allowed, true)) {
            $allowed[] = $current->entity_type;
        }

        return $allowed;
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'entity_type' => ['required', 'string', Rule::in($this->allowedEntityTypes() ?: ['none'])],
            'purpose' => ['nullable', Rule::in(['general', 'kyc'])],
            'blocks' => ['nullable', 'array'],
            'css_style' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
            'signing_mode' => ['nullable', Rule::in(SigningMode::values())],
            'signing_config_enabled' => ['nullable', 'boolean'],
        ];

        // Preset/inherit modes do not use the custom signing fields. Validate
        // them only for the custom mode (or legacy payloads without a mode),
        // so stale hidden inputs cannot block saving a preset.
        $isCustom = $this->input('signing_mode') === SigningMode::Custom->value
            || (! $this->filled('signing_mode') && $this->boolean('signing_config_enabled'));

        if ($isCustom) {
            $rules += [
                'signing_checkbox_enabled' => ['nullable', 'boolean'],
                'signing_checkbox_required' => ['nullable', 'boolean'],
                'signing_checkbox_text' => ['nullable', 'exclude_if:signing_checkbox_enabled,0', 'string', 'max:500'],
                'signing_require_scroll' => ['nullable', 'boolean'],
                'signing_hand_enabled' => ['nullable', 'boolean'],
                'signing_hand_required' => ['nullable', 'exclude_if:signing_hand_enabled,0', 'boolean'],
                'signing_hand_embed_in_pdf' => ['nullable', 'exclude_if:signing_hand_enabled,0', 'boolean'],
                'signing_otp_enabled' => ['nullable', 'boolean'],
                'signing_otp_required' => ['nullable', 'exclude_if:signing_otp_enabled,0', 'boolean'],
                'signing_otp_pattern_id' => ['nullable', 'exclude_if:signing_otp_enabled,0', 'string', 'max:120'],
                'signing_otp_message_template' => ['nullable', 'exclude_if:signing_otp_enabled,0', 'string', 'max:500'],
                'signing_otp_length' => ['nullable', 'exclude_if:signing_otp_enabled,0', 'integer', 'min:4', 'max:8'],
                'signing_otp_ttl' => ['nullable', 'exclude_if:signing_otp_enabled,0', 'integer', 'min:1', 'max:15'],
                'signing_otp_cooldown' => ['nullable', 'exclude_if:signing_otp_enabled,0', 'integer', 'min:15', 'max:300'],
                'signing_otp_max_resends' => ['nullable', 'exclude_if:signing_otp_enabled,0', 'integer', 'min:1', 'max:10'],
                'signing_otp_max_attempts' => ['nullable', 'exclude_if:signing_otp_enabled,0', 'integer', 'min:3', 'max:10'],
            ];
        }

        return $rules;
    }
}

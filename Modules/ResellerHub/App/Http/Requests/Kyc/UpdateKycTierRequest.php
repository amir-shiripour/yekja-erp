<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Http\Requests\Kyc;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKycTierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'requires_manual_review' => ['nullable', 'boolean'],
            'required_contract_template_id' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
            'unlocked_capabilities' => ['nullable', 'array'],
            'unlocked_capabilities.*' => ['string', 'max:120'],
            'selected_field_ids' => ['nullable', 'array'],
            'selected_field_ids.*' => ['integer'],
        ];
    }
}

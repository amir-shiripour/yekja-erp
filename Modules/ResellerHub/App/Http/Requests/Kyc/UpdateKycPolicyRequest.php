<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Http\Requests\Kyc;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKycPolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kyc_enforcement_enabled' => ['nullable', 'boolean'],
            'kyc_max_attempts_per_tier' => ['nullable', 'integer', 'min:0', 'max:50'],
            'kyc_capability_matrix' => ['nullable', 'array'],
            'kyc_capability_matrix.*' => ['integer', 'min:0', 'max:3'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Http\Requests\Kyc;

use Illuminate\Foundation\Http\FormRequest;

class KycReasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'rejection_reason' => 'دلیل رد یا ابطال',
        ];
    }
}

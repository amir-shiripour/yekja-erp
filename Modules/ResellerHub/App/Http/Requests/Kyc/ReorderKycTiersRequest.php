<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Http\Requests\Kyc;

use Illuminate\Foundation\Http\FormRequest;

class ReorderKycTiersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ];
    }
}

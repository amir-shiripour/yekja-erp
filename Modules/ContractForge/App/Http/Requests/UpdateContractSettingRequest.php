<?php

namespace Modules\ContractForge\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\ContractForge\Services\ContractSigningService;

class UpdateContractSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'number_format' => ['required', 'string', 'max:255'],
            'number_counter' => ['required', 'integer', 'min:1'],
            'number_counter_length' => ['required', 'integer', 'min:1', 'max:10'],

            // Signing workflow order & toggles
            'signing_steps_order' => ['required', 'array', 'size:3'],
            'signing_steps_order.*' => ['required', 'string', Rule::in(ContractSigningService::ALL_STEPS), 'distinct'],

            'signing_checkbox_enabled' => ['nullable', 'boolean'],
            'signing_checkbox_required' => ['nullable', 'boolean'],
            'signing_checkbox_text' => ['required', 'string', 'max:500'],
            'signing_require_scroll' => ['nullable', 'boolean'],

            'signing_hand_enabled' => ['nullable', 'boolean'],
            'signing_hand_required' => ['nullable', 'boolean'],
            'signing_hand_embed_in_pdf' => ['nullable', 'boolean'],

            'signing_otp_enabled' => ['nullable', 'boolean'],
            'signing_otp_required' => ['nullable', 'boolean'],
            'signing_otp_pattern_id' => ['nullable', 'string', 'max:120'],
            'signing_otp_message_template' => ['required', 'string', 'max:500'],
            'signing_otp_length' => ['required', 'integer', 'min:4', 'max:8'],
            'signing_otp_ttl' => ['required', 'integer', 'min:1', 'max:15'],
            'signing_otp_cooldown' => ['required', 'integer', 'min:15', 'max:300'],
            'signing_otp_max_resends' => ['required', 'integer', 'min:1', 'max:10'],
            'signing_otp_max_attempts' => ['required', 'integer', 'min:3', 'max:10'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $cbEnabled = $this->boolean('signing_checkbox_enabled');
            $cbRequired = $this->boolean('signing_checkbox_required');
            $handEnabled = $this->boolean('signing_hand_enabled');
            $handRequired = $this->boolean('signing_hand_required');
            $otpEnabled = $this->boolean('signing_otp_enabled');
            $otpRequired = $this->boolean('signing_otp_required');

            if ($cbRequired && ! $cbEnabled) {
                $validator->errors()->add('signing_checkbox_required', 'برای اجباری کردن چک‌باکس مطالعه، ابتدا باید آن را فعال کنید.');
            }
            if ($handRequired && ! $handEnabled) {
                $validator->errors()->add('signing_hand_required', 'برای اجباری کردن امضای دستی، ابتدا باید آن را فعال کنید.');
            }
            if ($otpRequired && ! $otpEnabled) {
                $validator->errors()->add('signing_otp_required', 'برای اجباری کردن تأیید پیامکی OTP، ابتدا باید آن را فعال کنید.');
            }

            if (! ($cbEnabled && $cbRequired) && ! ($handEnabled && $handRequired) && ! ($otpEnabled && $otpRequired)) {
                $validator->errors()->add('signing_steps_order', 'حداقل یک روش امضا باید هم فعال و هم اجباری باشد.');
            }
        });
    }
}

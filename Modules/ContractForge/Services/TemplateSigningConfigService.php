<?php

namespace Modules\ContractForge\Services;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\ContractForge\Support\SigningMode;

/**
 * Builds the template-level signing override from the form.
 *
 * Presets (simple/strict) store only the method toggles; OTP parameters and
 * step order are inherited from the tenant defaults. Only the custom mode
 * stores explicit OTP overrides.
 */
class TemplateSigningConfigService
{
    private const OTP_RANGES = [
        'signing_otp_length' => ['key' => 'otp_length', 'min' => 4, 'max' => 8],
        'signing_otp_ttl' => ['key' => 'otp_ttl', 'min' => 1, 'max' => 15],
        'signing_otp_cooldown' => ['key' => 'otp_cooldown', 'min' => 15, 'max' => 300],
        'signing_otp_max_resends' => ['key' => 'otp_max_resends', 'min' => 1, 'max' => 10],
        'signing_otp_max_attempts' => ['key' => 'otp_max_attempts', 'min' => 3, 'max' => 10],
    ];

    public function fromRequest(Request $request): ?array
    {
        $mode = SigningMode::tryFrom(trim((string) $request->input('signing_mode', '')));

        if (! $mode) {
            return $this->legacyFromRequest($request);
        }

        return match ($mode) {
            SigningMode::Inherit => null,
            SigningMode::Simple => $this->simpleConfig(),
            SigningMode::Strict => $this->strictConfig(),
            SigningMode::Custom => $this->customConfig($request),
        };
    }

    private function legacyFromRequest(Request $request): ?array
    {
        if (! $request->boolean('signing_config_enabled')) {
            return null;
        }

        return $this->customConfig($request);
    }

    private function simpleConfig(): array
    {
        return [
            'checkbox_enabled' => true,
            'checkbox_required' => true,
            'hand_enabled' => false,
            'hand_required' => false,
            'otp_enabled' => false,
            'otp_required' => false,
        ];
    }

    private function strictConfig(): array
    {
        return [
            'checkbox_enabled' => true,
            'checkbox_required' => true,
            'hand_enabled' => true,
            'hand_required' => true,
            'hand_embed_in_pdf' => true,
            'otp_enabled' => true,
            'otp_required' => true,
        ];
    }

    private function customConfig(Request $request): array
    {
        $cbEnabled = $request->boolean('signing_checkbox_enabled');
        $handEnabled = $request->boolean('signing_hand_enabled');
        $otpEnabled = $request->boolean('signing_otp_enabled');

        $cbRequired = $cbEnabled && $request->boolean('signing_checkbox_required');
        $handRequired = $handEnabled && $request->boolean('signing_hand_required');
        $otpRequired = $otpEnabled && $request->boolean('signing_otp_required');

        if (! $cbRequired && ! $handRequired && ! $otpRequired) {
            throw ValidationException::withMessages([
                'signing_mode' => 'حداقل یک روش امضا باید فعال و اجباری باشد.',
            ]);
        }

        $cfg = [
            'checkbox_enabled' => $cbEnabled,
            'checkbox_required' => $cbRequired,
            'require_scroll' => $request->boolean('signing_require_scroll'),
            'hand_enabled' => $handEnabled,
            'hand_required' => $handRequired,
            'hand_embed_in_pdf' => $request->boolean('signing_hand_embed_in_pdf'),
            'otp_enabled' => $otpEnabled,
            'otp_required' => $otpRequired,
        ];

        if ($cbEnabled) {
            $checkboxText = trim((string) $request->input('signing_checkbox_text', ''));
            if ($checkboxText !== '') {
                $cfg['checkbox_text'] = $checkboxText;
            }
        }

        if ($otpEnabled) {
            $patternId = trim((string) $request->input('signing_otp_pattern_id', ''));
            if ($patternId !== '') {
                $cfg['otp_pattern_id'] = $patternId;
            }

            $messageTemplate = trim((string) $request->input('signing_otp_message_template', ''));
            if ($messageTemplate !== '') {
                $cfg['otp_message_template'] = $messageTemplate;
            }

            foreach (self::OTP_RANGES as $input => $range) {
                if (! $request->filled($input)) {
                    continue;
                }

                $cfg[$range['key']] = max($range['min'], min($range['max'], (int) $request->input($input)));
            }
        }

        return $cfg;
    }
}

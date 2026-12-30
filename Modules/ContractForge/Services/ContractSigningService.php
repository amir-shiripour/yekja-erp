<?php

namespace Modules\ContractForge\Services;

use App\Models\Module;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\ContractForge\App\Models\Contract;
use Modules\ContractForge\App\Models\ContractSetting;
use Modules\ContractForge\App\Models\ContractSignatureLog;
use Modules\ContractForge\App\Models\ContractSignatureOtp;
use Modules\Sms\Entities\SmsGatewaySetting;
use Modules\Sms\Entities\SmsMessage;
use Modules\Sms\Services\SmsManager;
use Morilog\Jalali\Jalalian;

class ContractSigningService
{
    public const STEP_CHECKBOX = 'checkbox';
    public const STEP_HAND_SIGNATURE = 'hand_signature';
    public const STEP_OTP = 'otp';

    public const ALL_STEPS = [
        self::STEP_CHECKBOX,
        self::STEP_HAND_SIGNATURE,
        self::STEP_OTP,
    ];

    public const MAX_SIGNATURE_BYTES = 524288; // 512 KB
    public const MIN_SIGNATURE_INK_PIXELS = 80;

    /**
     * Resolve the signing configuration.
     *
     * Tenant-level ContractSetting values are the defaults; a contract's
     * template-level `signing_config` (snapshotted into the contract meta at
     * issuance) overrides them per contract, so a KYC template can require a
     * multi-step signature (checkbox + hand signature + OTP) without forcing
     * the same flow on every other contract of the tenant.
     */
    public function getConfig(?Contract $contract = null): array
    {
        $rawOrder = ContractSetting::get('signing_steps_order', self::ALL_STEPS);
        if (! is_array($rawOrder)) {
            $rawOrder = self::ALL_STEPS;
        }
        $order = array_values(array_unique(array_intersect($rawOrder, self::ALL_STEPS)));
        foreach (self::ALL_STEPS as $step) {
            if (! in_array($step, $order, true)) {
                $order[] = $step;
            }
        }

        $cfg = [
            'steps_order' => $order,
            'checkbox_enabled' => $this->toBool(ContractSetting::get('signing_checkbox_enabled', true), true),
            'checkbox_required' => $this->toBool(ContractSetting::get('signing_checkbox_required', true), true),
            'checkbox_text' => (string) ContractSetting::get(
                'signing_checkbox_text',
                'کلیه مفاد، شرایط و پیوست‌های این قرارداد را با دقت مطالعه کرده و می‌پذیرم.'
            ),
            'require_scroll' => $this->toBool(ContractSetting::get('signing_require_scroll', false), false),
            'hand_enabled' => $this->toBool(ContractSetting::get('signing_hand_enabled', true), true),
            'hand_required' => $this->toBool(ContractSetting::get('signing_hand_required', false), false),
            'hand_embed_in_pdf' => $this->toBool(ContractSetting::get('signing_hand_embed_in_pdf', true), true),
            'otp_enabled' => $this->toBool(ContractSetting::get('signing_otp_enabled', false), false),
            'otp_required' => $this->toBool(ContractSetting::get('signing_otp_required', false), false),
            'otp_pattern_id' => trim((string) ContractSetting::get('signing_otp_pattern_id', '')),
            'otp_message_template' => (string) ContractSetting::get(
                'signing_otp_message_template',
                'کد تأیید امضای قرارداد {contract_number}: {code}'
            ),
            'otp_length' => max(4, min(8, (int) ContractSetting::get('signing_otp_length', 5))),
            'otp_ttl' => max(1, min(15, (int) ContractSetting::get('signing_otp_ttl', 3))),
            'otp_cooldown' => max(15, min(300, (int) ContractSetting::get('signing_otp_cooldown', 60))),
            'otp_max_resends' => max(1, min(10, (int) ContractSetting::get('signing_otp_max_resends', 5))),
            'otp_max_attempts' => max(3, min(10, (int) ContractSetting::get('signing_otp_max_attempts', 5))),
        ];

        if ($contract) {
            $overrides = $this->resolveContractSigningOverrides($contract);
            if ($overrides !== []) {
                $cfg = $this->applySigningOverrides($cfg, $overrides);
            }
        }

        $cfg['checkbox_required'] = $cfg['checkbox_enabled'] && $cfg['checkbox_required'];
        $cfg['hand_required'] = $cfg['hand_enabled'] && $cfg['hand_required'];
        $cfg['otp_required'] = $cfg['otp_enabled'] && $cfg['otp_required'];

        // Fail-safe fallback: always ensure at least checkbox is enabled & required if misconfigured
        if (! $cfg['checkbox_required'] && ! $cfg['hand_required'] && ! $cfg['otp_required']) {
            $cfg['checkbox_enabled'] = true;
            $cfg['checkbox_required'] = true;
        }

        return $cfg;
    }

    /**
     * Template-level signing config: prefer the snapshot stored in contract
     * meta, fall back to the current template config for contracts created
     * before the snapshot existed.
     */
    protected function resolveContractSigningOverrides(Contract $contract): array
    {
        $meta = is_array($contract->meta) ? $contract->meta : [];
        if (isset($meta['signing_config']) && is_array($meta['signing_config'])) {
            return $meta['signing_config'];
        }

        try {
            $template = $contract->template;
            if ($template && is_array($template->signing_config)) {
                return $template->signing_config;
            }
        } catch (\Throwable) {
            // Template unavailable: keep tenant defaults.
        }

        return [];
    }

    protected function applySigningOverrides(array $cfg, array $overrides): array
    {
        if (isset($overrides['steps_order']) && is_array($overrides['steps_order'])) {
            $order = array_values(array_unique(array_intersect($overrides['steps_order'], self::ALL_STEPS)));
            foreach (self::ALL_STEPS as $step) {
                if (! in_array($step, $order, true)) {
                    $order[] = $step;
                }
            }
            $cfg['steps_order'] = $order;
        }

        foreach ([
            'checkbox_enabled', 'checkbox_required', 'require_scroll',
            'hand_enabled', 'hand_required', 'hand_embed_in_pdf',
            'otp_enabled', 'otp_required',
        ] as $key) {
            if (array_key_exists($key, $overrides)) {
                $cfg[$key] = $this->toBool($overrides[$key], (bool) $cfg[$key]);
            }
        }

        if (isset($overrides['checkbox_text']) && trim((string) $overrides['checkbox_text']) !== '') {
            $cfg['checkbox_text'] = trim((string) $overrides['checkbox_text']);
        }
        if (array_key_exists('otp_pattern_id', $overrides)) {
            $cfg['otp_pattern_id'] = trim((string) $overrides['otp_pattern_id']);
        }
        if (isset($overrides['otp_message_template']) && trim((string) $overrides['otp_message_template']) !== '') {
            $cfg['otp_message_template'] = trim((string) $overrides['otp_message_template']);
        }

        $ranges = [
            'otp_length' => [4, 8],
            'otp_ttl' => [1, 15],
            'otp_cooldown' => [15, 300],
            'otp_max_resends' => [1, 10],
            'otp_max_attempts' => [3, 10],
        ];
        foreach ($ranges as $key => [$min, $max]) {
            if (array_key_exists($key, $overrides) && is_numeric($overrides[$key])) {
                $cfg[$key] = max($min, min($max, (int) $overrides[$key]));
            }
        }

        return $cfg;
    }

    /**
     * Ordered list of enabled signing steps.
     *
     * @return array<int, array{key: string, label: string, short_label: string, required: bool}>
     */
    public function getActiveSteps(?array $config = null): array
    {
        $cfg = $config ?? $this->getConfig();
        $meta = [
            self::STEP_CHECKBOX => [
                'key' => self::STEP_CHECKBOX,
                'label' => 'مطالعه و پذیرش مفاد',
                'short_label' => 'تأیید مفاد',
                'enabled' => $cfg['checkbox_enabled'],
                'required' => $cfg['checkbox_required'],
            ],
            self::STEP_HAND_SIGNATURE => [
                'key' => self::STEP_HAND_SIGNATURE,
                'label' => 'امضای دستی دیجیتال',
                'short_label' => 'امضای دستی',
                'enabled' => $cfg['hand_enabled'],
                'required' => $cfg['hand_required'],
            ],
            self::STEP_OTP => [
                'key' => self::STEP_OTP,
                'label' => 'تأیید پیامکی (OTP)',
                'short_label' => 'کد پیامکی',
                'enabled' => $cfg['otp_enabled'],
                'required' => $cfg['otp_required'],
            ],
        ];

        $steps = [];
        foreach ($cfg['steps_order'] as $stepKey) {
            if (! empty($meta[$stepKey]['enabled'])) {
                $steps[] = [
                    'key' => $meta[$stepKey]['key'],
                    'label' => $meta[$stepKey]['label'],
                    'short_label' => $meta[$stepKey]['short_label'],
                    'required' => (bool) $meta[$stepKey]['required'],
                ];
            }
        }

        return $steps;
    }

    public function isSmsModuleReady(): bool
    {
        if (! class_exists(SmsManager::class) || ! app()->bound(SmsManager::class)) {
            return false;
        }

        $moduleReady = Module::where('slug', 'sms')
            ->where('installed', true)
            ->where('active', true)
            ->exists();

        if (! $moduleReady) {
            return false;
        }

        // Respect the tenant module boundary when a tenant context is active.
        if (app()->bound(TenantManager::class)) {
            $tenantManager = app(TenantManager::class);
            if ($tenantManager->hasTenant()) {
                $tenant = $tenantManager->getTenant();
                if ($tenant && method_exists($tenant, 'hasModule') && ! $tenant->hasModule('sms')) {
                    return false;
                }
            }
        }

        return true;
    }

    public function computeDocumentHash(Contract $contract): string
    {
        return hash('sha256', (string) ($contract->rendered_body ?? ''));
    }

    public function currentTenantId(): ?int
    {
        if (app()->bound(TenantManager::class)) {
            $tenant = app(TenantManager::class)->getTenant();
            if ($tenant) {
                return (int) $tenant->id;
            }
        }

        return null;
    }

    public function normalizePhone(?string $raw): string
    {
        $digits = str_replace(
            ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            (string) $raw
        );
        $digits = preg_replace('/\D+/', '', $digits) ?? '';

        if (str_starts_with($digits, '0098')) {
            $digits = '0' . substr($digits, 4);
        } elseif (str_starts_with($digits, '98') && strlen($digits) === 12) {
            $digits = '0' . substr($digits, 2);
        } elseif (str_starts_with($digits, '9') && strlen($digits) === 10) {
            $digits = '0' . $digits;
        }

        return $digits;
    }

    public function maskPhone(string $phone): string
    {
        $normalized = $this->normalizePhone($phone);
        if (strlen($normalized) < 7) {
            return $normalized;
        }

        return substr($normalized, 0, 4) . '***' . substr($normalized, -4);
    }

    public function logEvent(
        Contract $contract,
        ?User $user,
        string $eventType,
        ?string $stepKey = null,
        string $status = 'success',
        ?string $documentHash = null,
        ?string $signaturePath = null,
        ?string $signatureHash = null,
        ?int $smsMessageId = null,
        array $payload = []
    ): ContractSignatureLog {
        return ContractSignatureLog::create([
            'tenant_id' => $contract->tenant_id ?? $this->currentTenantId(),
            'contract_id' => $contract->id,
            'user_id' => $user?->id,
            'event_type' => $eventType,
            'step_key' => $stepKey,
            'status' => $status,
            'document_hash' => $documentHash ?? $this->computeDocumentHash($contract),
            'signature_path' => $signaturePath,
            'signature_hash' => $signatureHash,
            'sms_message_id' => $smsMessageId,
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 500, ''),
            'payload' => $payload ?: null,
            'created_at' => now(),
        ]);
    }

    /**
     * Validate, re-encode via GD (stripping metadata/payloads), check ink density, and store on local disk.
     *
     * @return array{ok: bool, message?: string, path?: string, hash?: string}
     */
    public function saveHandSignature(Contract $contract, User $user, string $dataUrl, string $documentHash): array
    {
        if (! str_starts_with($dataUrl, 'data:image/png;base64,')) {
            $this->logEvent($contract, $user, ContractSignatureLog::EVENT_SIGN_REJECTED, self::STEP_HAND_SIGNATURE, 'failed', $documentHash, null, null, null, ['reason' => 'invalid_mime_prefix']);
            return ['ok' => false, 'message' => 'فرمت تصویر امضا معتبر نیست (فقط PNG مجاز است).'];
        }

        $base64 = substr($dataUrl, strlen('data:image/png;base64,'));
        $rawBytes = base64_decode($base64, true);

        if ($rawBytes === false || strlen($rawBytes) < 100) {
            return ['ok' => false, 'message' => 'امضای رسم‌شده معتبر نیست.'];
        }

        if (strlen($rawBytes) > self::MAX_SIGNATURE_BYTES) {
            return ['ok' => false, 'message' => 'حجم تصویر امضا بیش از حد مجاز (۵۱۲ کیلوبایت) است.'];
        }

        if (! function_exists('imagecreatefromstring')) {
            return ['ok' => false, 'message' => 'کتابخانه پردازش تصویر (GD) روی سرور فعال نیست.'];
        }

        $srcImg = @imagecreatefromstring($rawBytes);
        if ($srcImg === false) {
            $this->logEvent($contract, $user, ContractSignatureLog::EVENT_SIGN_REJECTED, self::STEP_HAND_SIGNATURE, 'failed', $documentHash, null, null, null, ['reason' => 'gd_decode_failed']);
            return ['ok' => false, 'message' => 'فایل امضا خراب یا نامعتبر است.'];
        }

        $width = imagesx($srcImg);
        $height = imagesy($srcImg);

        if ($width < 50 || $height < 20 || $width > 2000 || $height > 1200) {
            imagedestroy($srcImg);
            return ['ok' => false, 'message' => 'ابعاد بوم امضا خارج از محدوده مجاز است.'];
        }

        // Count non-transparent ink pixels (sample step = 2 for speed)
        $inkPixels = 0;
        for ($y = 0; $y < $height; $y += 2) {
            for ($x = 0; $x < $width; $x += 2) {
                $rgba = imagecolorat($srcImg, $x, $y);
                $alpha = ($rgba & 0x7F000000) >> 24;
                if ($alpha < 115) {
                    $inkPixels++;
                    if ($inkPixels >= self::MIN_SIGNATURE_INK_PIXELS) {
                        break 2;
                    }
                }
            }
        }

        if ($inkPixels < self::MIN_SIGNATURE_INK_PIXELS) {
            imagedestroy($srcImg);
            return ['ok' => false, 'message' => 'لطفاً امضای کامل خود را داخل کادر رسم کنید (بوم امضا خالی است).'];
        }

        // Re-encode into a fresh transparent PNG canvas (strips any embedded chunks/payloads)
        $cleanImg = imagecreatetruecolor($width, $height);
        imagesavealpha($cleanImg, true);
        imagealphablending($cleanImg, false);
        $transparent = imagecolorallocatealpha($cleanImg, 0, 0, 0, 127);
        imagefilledrectangle($cleanImg, 0, 0, $width, $height, $transparent);
        imagealphablending($cleanImg, true);
        imagecopy($cleanImg, $srcImg, 0, 0, 0, 0, $width, $height);
        imagedestroy($srcImg);

        ob_start();
        imagepng($cleanImg, null, 6);
        $cleanPng = ob_get_clean();
        imagedestroy($cleanImg);

        if (! is_string($cleanPng) || strlen($cleanPng) === 0) {
            return ['ok' => false, 'message' => 'خطا در پردازش تصویر امضا.'];
        }

        $sigHash = hash('sha256', $cleanPng);
        $tenantId = $contract->tenant_id ?? $this->currentTenantId();
        $prefix = $tenantId ? "tenants/{$tenantId}/contractforge/signatures" : 'contractforge/signatures';
        $relativePath = "{$prefix}/contract_{$contract->id}_u{$user->id}_" . now()->format('YmdHis') . '_' . Str::lower(Str::random(8)) . '.png';

        Storage::disk('local')->put($relativePath, $cleanPng);

        $this->logEvent(
            $contract,
            $user,
            ContractSignatureLog::EVENT_HAND_SIGNATURE_SAVED,
            self::STEP_HAND_SIGNATURE,
            'success',
            $documentHash,
            $relativePath,
            $sigHash,
            null,
            ['width' => $width, 'height' => $height, 'bytes' => strlen($cleanPng)]
        );

        return [
            'ok' => true,
            'path' => $relativePath,
            'hash' => $sigHash,
        ];
    }

    /**
     * Generate, hash (HMAC-SHA256), store, and dispatch SMS OTP via Modules/Sms.
     *
     * @return array{ok: bool, message: string, cooldown?: int, masked_phone?: string, otp_id?: int}
     */
    public function sendOtp(Contract $contract, User $user, string $documentHash): array
    {
        $cfg = $this->getConfig($contract);
        $phone = $this->normalizePhone($user->mobile);

        if (strlen($phone) !== 11 || ! str_starts_with($phone, '09')) {
            $this->logEvent($contract, $user, ContractSignatureLog::EVENT_OTP_RESEND_BLOCKED, self::STEP_OTP, 'failed', $documentHash, null, null, null, ['reason' => 'invalid_mobile']);
            return [
                'ok' => false,
                'message' => 'شماره موبایل معتبر (با فرمت 09xxxxxxxxx) در پروفایل شما ثبت نشده است. ابتدا شماره موبایل خود را در تب اطلاعات کاربری تکمیل کنید.',
            ];
        }

        if (! $this->isSmsModuleReady()) {
            $this->logEvent($contract, $user, ContractSignatureLog::EVENT_SIGN_REJECTED, self::STEP_OTP, 'failed', $documentHash, null, null, null, ['reason' => 'sms_module_unavailable']);
            return [
                'ok' => false,
                'message' => 'سرویس پیامک در حال حاضر غیرفعال است. لطفاً با پشتیبانی تماس بگیرید.',
            ];
        }

        // 1. Cooldown check
        $latest = ContractSignatureOtp::query()
            ->where('contract_id', $contract->id)
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();

        if ($latest && $latest->created_at) {
            $elapsed = now()->diffInSeconds($latest->created_at);
            if ($elapsed < $cfg['otp_cooldown']) {
                $remain = $cfg['otp_cooldown'] - $elapsed;
                $this->logEvent($contract, $user, ContractSignatureLog::EVENT_OTP_RESEND_BLOCKED, self::STEP_OTP, 'blocked', $documentHash, null, null, null, ['reason' => 'cooldown', 'remain_seconds' => $remain]);
                return [
                    'ok' => false,
                    'message' => "لطفاً {$remain} ثانیه دیگر برای ارسال مجدد کد صبر کنید.",
                    'cooldown' => $remain,
                ];
            }
        }

        // 2. Hourly resend cap
        $sentLastHour = ContractSignatureOtp::query()
            ->where('contract_id', $contract->id)
            ->where('user_id', $user->id)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($sentLastHour >= $cfg['otp_max_resends']) {
            $this->logEvent($contract, $user, ContractSignatureLog::EVENT_OTP_RESEND_BLOCKED, self::STEP_OTP, 'blocked', $documentHash, null, null, null, ['reason' => 'hourly_limit', 'count' => $sentLastHour]);
            return [
                'ok' => false,
                'message' => 'سقف مجاز درخواست کد تأیید برای این قرارداد در یک ساعت اخیر تکمیل شده است. لطفاً ساعتی دیگر تلاش کنید.',
            ];
        }

        // 3. Invalidate previous open OTPs
        ContractSignatureOtp::query()
            ->where('contract_id', $contract->id)
            ->where('user_id', $user->id)
            ->whereNull('verified_at')
            ->whereNull('invalidated_at')
            ->update(['invalidated_at' => now()]);

        // 4. Generate CSPRNG OTP & HMAC-SHA256 hash
        $len = $cfg['otp_length'];
        $code = (string) random_int(10 ** ($len - 1), (10 ** $len) - 1);
        $codeHash = hash_hmac('sha256', $code, (string) config('app.key'));

        // 5. Dispatch through Modules\Sms\Services\SmsManager
        $smsMessageId = null;
        try {
            /** @var SmsManager $smsManager */
            $smsManager = app(SmsManager::class);

            $patternId = $cfg['otp_pattern_id'];
            if ($patternId === '' && class_exists(SmsGatewaySetting::class)) {
                // sms_gateway_settings is tenant-scoped by TenantScope; read the
                // tenant row first and fall back to the global (tenant_id = null)
                // row instead of letting the scope hide global configuration.
                $tenantId = $contract->tenant_id ?? $this->currentTenantId();
                $gatewaySetting = null;
                if ($tenantId) {
                    $gatewaySetting = SmsGatewaySetting::query()
                        ->withoutGlobalScopes()
                        ->whereNull('user_id')
                        ->where('tenant_id', $tenantId)
                        ->orderByDesc('id')
                        ->first();
                }
                $gatewaySetting = $gatewaySetting ?: SmsGatewaySetting::query()
                    ->withoutGlobalScopes()
                    ->whereNull('user_id')
                    ->whereNull('tenant_id')
                    ->orderByDesc('id')
                    ->first();
                $patternId = trim((string) data_get($gatewaySetting, 'config.client_otp_pattern', ''));
            }

            $options = [
                'type' => SmsMessage::TYPE_OTP,
                'related_type' => Contract::class,
                'related_id' => $contract->id,
                'meta' => [
                    'context' => 'contract_signature',
                    'contract_id' => $contract->id,
                    'contract_number' => $contract->contract_number,
                    'user_id' => $user->id,
                ],
            ];

            if ($patternId !== '') {
                $sms = $smsManager->sendPattern($phone, $patternId, [$code], $options);
            } else {
                $messageText = str_replace(
                    ['{code}', '{contract_number}'],
                    [$code, (string) $contract->contract_number],
                    $cfg['otp_message_template']
                );
                $sms = $smsManager->sendText($phone, $messageText, $options);
            }

            $sms = $sms->fresh() ?? $sms;

            // SMS drivers mark the message as failed instead of throwing when
            // the gateway is misconfigured/unreachable. Never report the code as
            // sent (or persist an OTP record) when the gateway rejected it.
            if (($sms->status ?? null) === SmsMessage::STATUS_FAILED || ! empty($sms->failed_at)) {
                Log::error('[ContractSigningService] SMS OTP gateway rejected message', [
                    'contract_id' => $contract->id,
                    'user_id' => $user->id,
                    'sms_message_id' => $sms->id ?? null,
                    'error' => $sms->error ?? null,
                ]);
                $this->logEvent($contract, $user, ContractSignatureLog::EVENT_SIGN_REJECTED, self::STEP_OTP, 'failed', $documentHash, null, null, $sms->id ?? null, ['reason' => 'sms_dispatch_failed']);
                return [
                    'ok' => false,
                    'message' => 'ارسال پیامک تأیید با خطا مواجه شد. لطفاً لحظاتی بعد مجدداً تلاش کنید.',
                ];
            }

            // Never keep the plaintext OTP code in the persisted SMS row.
            $this->redactOtpFromSmsMessage($sms, $code);

            // Local/testing helper for E2E flows: expose the code through the
            // cache (not the database) only while running in a dev environment.
            if (app()->environment(['local', 'testing'])) {
                Cache::put("contract-signing-otp-preview:{$contract->id}", $code, now()->addMinutes(5));
            }

            $smsMessageId = $sms->id ?? null;
        } catch (\Throwable $e) {
            Log::error('[ContractSigningService] SMS OTP send failed', [
                'contract_id' => $contract->id,
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
            $this->logEvent($contract, $user, ContractSignatureLog::EVENT_SIGN_REJECTED, self::STEP_OTP, 'failed', $documentHash, null, null, null, ['reason' => 'sms_dispatch_exception']);
            return [
                'ok' => false,
                'message' => 'ارسال پیامک تأیید با خطا مواجه شد. لطفاً لحظاتی بعد مجدداً تلاش کنید.',
            ];
        }

        // 6. Persist hashed OTP record
        $otp = ContractSignatureOtp::create([
            'tenant_id' => $contract->tenant_id ?? $this->currentTenantId(),
            'contract_id' => $contract->id,
            'user_id' => $user->id,
            'phone' => $phone,
            'code_hash' => $codeHash,
            'document_hash' => $documentHash,
            'attempts' => 0,
            'max_attempts' => $cfg['otp_max_attempts'],
            'sms_message_id' => $smsMessageId,
            'expires_at' => now()->addMinutes($cfg['otp_ttl']),
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 500, ''),
        ]);

        $masked = $this->maskPhone($phone);

        $this->logEvent(
            $contract,
            $user,
            ContractSignatureLog::EVENT_OTP_SENT,
            self::STEP_OTP,
            'success',
            $documentHash,
            null,
            null,
            $smsMessageId,
            ['phone_masked' => $masked, 'ttl_minutes' => $cfg['otp_ttl']]
        );

        return [
            'ok' => true,
            'message' => "کد تأیید به شماره {$masked} ارسال شد.",
            'cooldown' => $cfg['otp_cooldown'],
            'masked_phone' => $masked,
            'otp_id' => $otp->id,
        ];
    }

    /**
     * Verify submitted OTP code in constant time against HMAC-SHA256 hash and document_hash binding.
     *
     * @return array{ok: bool, message: string, otp_id?: int}
     */
    public function verifyOtp(Contract $contract, User $user, string $rawCode, string $documentHash): array
    {
        $code = preg_replace('/\D+/', '', str_replace(
            ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            $rawCode
        )) ?? '';

        if ($code === '') {
            return ['ok' => false, 'message' => 'لطفاً کد تأیید پیامکی را وارد کنید.'];
        }

        $otp = ContractSignatureOtp::query()
            ->where('contract_id', $contract->id)
            ->where('user_id', $user->id)
            ->whereNull('verified_at')
            ->whereNull('invalidated_at')
            ->latest('id')
            ->first();

        if (! $otp) {
            $this->logEvent($contract, $user, ContractSignatureLog::EVENT_OTP_FAILED, self::STEP_OTP, 'failed', $documentHash, null, null, null, ['reason' => 'no_active_otp']);
            return ['ok' => false, 'message' => 'کد تأیید فعالی یافت نشد. لطفاً مجدداً درخواست ارسال کد دهید.'];
        }

        if ($otp->isExpired()) {
            $otp->update(['invalidated_at' => now()]);
            $this->logEvent($contract, $user, ContractSignatureLog::EVENT_OTP_FAILED, self::STEP_OTP, 'failed', $documentHash, null, null, $otp->sms_message_id, ['reason' => 'expired']);
            return ['ok' => false, 'message' => 'مدت اعتبار کد تأیید به پایان رسیده است. لطفاً کد جدید درخواست کنید.'];
        }

        if (! hash_equals($otp->document_hash, $documentHash)) {
            $otp->update(['invalidated_at' => now()]);
            $this->logEvent($contract, $user, ContractSignatureLog::EVENT_SIGN_REJECTED, self::STEP_OTP, 'failed', $documentHash, null, null, $otp->sms_message_id, ['reason' => 'document_hash_mismatch']);
            return ['ok' => false, 'message' => 'محتوای قرارداد پس از ارسال کد تغییر کرده است. لطفاً پنجره را ببندید و مجدداً اقدام کنید.'];
        }

        if ($otp->attempts >= $otp->max_attempts) {
            $otp->update(['invalidated_at' => now()]);
            return ['ok' => false, 'message' => 'تعداد تلاش‌های نامعتبر به سقف مجاز رسید. لطفاً کد جدید درخواست کنید.'];
        }

        $expectedHash = hash_hmac('sha256', $code, (string) config('app.key'));
        if (! hash_equals($otp->code_hash, $expectedHash)) {
            $newAttempts = $otp->attempts + 1;
            $update = ['attempts' => $newAttempts];
            if ($newAttempts >= $otp->max_attempts) {
                $update['invalidated_at'] = now();
            }
            $otp->update($update);

            $remaining = max(0, $otp->max_attempts - $newAttempts);
            $this->logEvent($contract, $user, ContractSignatureLog::EVENT_OTP_FAILED, self::STEP_OTP, 'failed', $documentHash, null, null, $otp->sms_message_id, ['attempts' => $newAttempts, 'remaining' => $remaining]);

            return [
                'ok' => false,
                'message' => $remaining > 0
                    ? "کد واردشده نادرست است ({$remaining} تلاش باقی‌مانده)."
                    : 'تعداد تلاش‌های نامعتبر به سقف مجاز رسید. کد باطل شد؛ لطفاً کد جدید درخواست کنید.',
            ];
        }

        $otp->update(['verified_at' => now()]);

        $this->logEvent(
            $contract,
            $user,
            ContractSignatureLog::EVENT_OTP_VERIFIED,
            self::STEP_OTP,
            'success',
            $documentHash,
            null,
            null,
            $otp->sms_message_id,
            ['phone_masked' => $this->maskPhone($otp->phone), 'otp_id' => $otp->id]
        );

        return [
            'ok' => true,
            'message' => 'کد پیامکی با موفقیت تأیید شد.',
            'otp_id' => $otp->id,
        ];
    }

    /**
     * Atomically verify all required steps server-side and finalize contract signing.
     *
     * @param  array{
     *     document_hash: string,
     *     checkbox_accepted?: bool,
     *     scrolled_to_bottom?: bool,
     *     signature_path?: ?string,
     *     signature_hash?: ?string
     * }  $state
     * @return array{ok: bool, message: string}
     */
    public function finalizeSignature(Contract $contract, User $user, array $state): array
    {
        $expectedDocHash = (string) ($state['document_hash'] ?? '');

        return DB::transaction(function () use ($contract, $user, $state, $expectedDocHash) {
            // Bypass TenantScope so a sub-account contract issued before the
            // tenant link (tenant_id = null) can still be finalized. Ownership
            // is verified explicitly against the signing user below.
            /** @var Contract|null $locked */
            $locked = Contract::withoutGlobalScopes()
                ->whereKey($contract->id)
                ->lockForUpdate()
                ->first();

            if (! $locked || ! in_array($locked->status, ['active', 'pending_signature'], true)) {
                return ['ok' => false, 'message' => 'این قرارداد در وضعیت قابل امضا نیست یا قبلاً امضا شده است.'];
            }

            if (! ContractModuleHelper::contractQueryForUser($user)->whereKey($locked->id)->exists()) {
                return ['ok' => false, 'message' => 'شما دسترسی امضای این قرارداد را ندارید.'];
            }

            $cfg = $this->getConfig($locked);
            $activeSteps = $this->getActiveSteps($cfg);

            // Anti-tamper check
            $currentDocHash = $this->computeDocumentHash($locked);
            if ($expectedDocHash === '' || ! hash_equals($currentDocHash, $expectedDocHash)) {
                $this->logEvent($locked, $user, ContractSignatureLog::EVENT_SIGN_REJECTED, 'finalize', 'failed', $currentDocHash, null, null, null, ['reason' => 'document_tampered_or_updated']);
                return ['ok' => false, 'message' => 'متن قرارداد در حین فرآیند امضا تغییر کرده است. لطفاً پنجره را ببندید و مجدداً مطالعه کنید.'];
            }

            $completedMethods = [];
            $verifiedOtpRecord = null;
            $signaturePath = ! empty($state['signature_path']) ? (string) $state['signature_path'] : null;
            $signatureHash = ! empty($state['signature_hash']) ? (string) $state['signature_hash'] : null;

            foreach ($activeSteps as $step) {
                $key = $step['key'];
                $required = (bool) $step['required'];

                if ($key === self::STEP_CHECKBOX) {
                    $accepted = ! empty($state['checkbox_accepted']);
                    if ($accepted && $cfg['require_scroll'] && empty($state['scrolled_to_bottom'])) {
                        return ['ok' => false, 'message' => 'لطفاً ابتدا متن قرارداد را تا انتها مطالعه (اسکرول) کنید.'];
                    }
                    if ($required && ! $accepted) {
                        $this->logEvent($locked, $user, ContractSignatureLog::EVENT_SIGN_REJECTED, self::STEP_CHECKBOX, 'failed', $currentDocHash, null, null, null, ['reason' => 'checkbox_required']);
                        return ['ok' => false, 'message' => 'تأیید مطالعه و پذیرش مفاد قرارداد الزامی است.'];
                    }
                    if ($accepted) {
                        $completedMethods[] = self::STEP_CHECKBOX;
                    }
                }

                if ($key === self::STEP_HAND_SIGNATURE) {
                    $sigCheck = $this->validateSignatureFile($locked, $user, $signaturePath, $signatureHash);
                    $hasValidSig = (bool) ($sigCheck['ok'] ?? false);
                    if ($required && ! $hasValidSig) {
                        $this->logEvent($locked, $user, ContractSignatureLog::EVENT_SIGN_REJECTED, self::STEP_HAND_SIGNATURE, 'failed', $currentDocHash, null, null, null, ['reason' => 'hand_signature_required', 'detail' => $sigCheck['reason'] ?? null]);
                        return ['ok' => false, 'message' => 'ثبت امضای دستی داخل کادر الزامی است.'];
                    }
                    if ($hasValidSig) {
                        // Always trust the server-computed hash of the stored file.
                        $signatureHash = (string) $sigCheck['hash'];
                        $completedMethods[] = self::STEP_HAND_SIGNATURE;
                    }
                }

                if ($key === self::STEP_OTP) {
                    $verifiedOtpRecord = ContractSignatureOtp::query()
                        ->where('contract_id', $locked->id)
                        ->where('user_id', $user->id)
                        ->where('document_hash', $currentDocHash)
                        ->whereNotNull('verified_at')
                        ->where('verified_at', '>=', now()->subMinutes(30))
                        ->latest('id')
                        ->first();

                    if ($required && ! $verifiedOtpRecord) {
                        $this->logEvent($locked, $user, ContractSignatureLog::EVENT_SIGN_REJECTED, self::STEP_OTP, 'failed', $currentDocHash, null, null, null, ['reason' => 'otp_required']);
                        return ['ok' => false, 'message' => 'تأیید کد پیامکی (OTP) برای نهایی‌سازی امضا الزامی است.'];
                    }
                    if ($verifiedOtpRecord) {
                        $completedMethods[] = self::STEP_OTP;
                    }
                }
            }

            if (empty($completedMethods)) {
                return ['ok' => false, 'message' => 'حداقل یک روش تأیید باید تکمیل شود.'];
            }

            $meta = is_array($locked->meta) ? $locked->meta : [];
            $meta['signed_by_user_id'] = $user->id;
            $meta['signed_by_name'] = $user->name;
            $meta['signed_ip'] = request()->ip();
            $meta['signed_user_agent'] = Str::limit((string) request()->userAgent(), 500, '');
            $meta['confirmed_via'] = 'user_profile';
            $meta['document_hash'] = $currentDocHash;
            $meta['methods_completed'] = $completedMethods;
            $meta['steps_order_applied'] = array_column($activeSteps, 'key');
            $meta['checkbox_accepted'] = in_array(self::STEP_CHECKBOX, $completedMethods, true);
            if ($meta['checkbox_accepted']) {
                $meta['checkbox_text'] = $cfg['checkbox_text'];
            }
            if ($signaturePath && $signatureHash && in_array(self::STEP_HAND_SIGNATURE, $completedMethods, true)) {
                $meta['signature_path'] = $signaturePath;
                $meta['signature_hash'] = $signatureHash;
            }
            if ($verifiedOtpRecord) {
                $meta['otp_verified'] = true;
                $meta['otp_id'] = $verifiedOtpRecord->id;
                $meta['otp_phone_masked'] = $this->maskPhone($verifiedOtpRecord->phone);
                $meta['otp_sms_message_id'] = $verifiedOtpRecord->sms_message_id;
                $meta['otp_verified_at'] = $verifiedOtpRecord->verified_at?->toIso8601String();
            }

            $locked->update([
                'status' => 'signed',
                'signed_at' => now(),
                'meta' => $meta,
            ]);

            // Let the Workflows module react (e.g. archive task / notification).
            app(\Modules\ContractForge\Services\ContractWorkflowService::class)
                ->fire(\Modules\ContractForge\Services\ContractWorkflowService::EVENT_CONTRACT_SIGNED, 'CONTRACT', (int) $locked->id, ['contract' => $locked]);

            $this->logEvent(
                $locked,
                $user,
                ContractSignatureLog::EVENT_CONTRACT_SIGNED,
                'finalize',
                'success',
                $currentDocHash,
                $meta['signature_path'] ?? null,
                $meta['signature_hash'] ?? null,
                $verifiedOtpRecord?->sms_message_id,
                [
                    'methods_completed' => $completedMethods,
                    'otp_phone_masked' => $meta['otp_phone_masked'] ?? null,
                ]
            );

            return [
                'ok' => true,
                'message' => "قرارداد {$locked->contract_number} با موفقیت تأیید و امضا شد.",
            ];
        });
    }

    /**
     * Base64 data URI for the stored hand signature (Browsershot PDF & print safe).
     */
    public function signatureDataUri(Contract $contract): ?string
    {
        $path = data_get($contract->meta, 'signature_path');
        if (! is_string($path) || $path === '' || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        $bytes = Storage::disk('local')->get($path);
        if (! is_string($bytes) || $bytes === '') {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode($bytes);
    }

    /**
     * Official electronic signature certificate HTML for print / PDF output.
     */
    public function renderCertificateHtml(Contract $contract): string
    {
        if ($contract->status !== 'signed' || ! $contract->signed_at) {
            return '';
        }

        $cfg = $this->getConfig($contract);
        if (! $cfg['hand_embed_in_pdf']) {
            return '';
        }

        $meta = is_array($contract->meta) ? $contract->meta : [];
        $signerName = e((string) ($meta['signed_by_name'] ?? $contract->user?->name ?? 'کاربر امضاکننده'));
        $signedAtFa = Jalalian::fromDateTime($contract->signed_at)->format('Y/m/d H:i');
        $docHashShort = ! empty($meta['document_hash'])
            ? strtoupper(substr((string) $meta['document_hash'], 0, 16))
            : strtoupper(substr($this->computeDocumentHash($contract), 0, 16));
        $ip = e((string) ($meta['signed_ip'] ?? '—'));
        $otpPhone = ! empty($meta['otp_phone_masked']) ? e((string) $meta['otp_phone_masked']) : null;
        $sigDataUri = $this->signatureDataUri($contract);

        $methods = is_array($meta['methods_completed'] ?? null) ? $meta['methods_completed'] : [];
        $methodBadges = [];
        if (in_array(self::STEP_CHECKBOX, $methods, true)) {
            $methodBadges[] = 'تأیید مفاد قرارداد';
        }
        if (in_array(self::STEP_HAND_SIGNATURE, $methods, true)) {
            $methodBadges[] = 'امضای دستی دیجیتال';
        }
        if (in_array(self::STEP_OTP, $methods, true) || ! empty($meta['otp_verified'])) {
            $methodBadges[] = 'تأیید پیامکی OTP' . ($otpPhone ? " ({$otpPhone})" : '');
        }
        $methodsText = ! empty($methodBadges) ? implode(' · ', $methodBadges) : 'تأیید الکترونیکی';

        $sigHtml = $sigDataUri
            ? "<div style='text-align: center; padding: 8px 14px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px;'><img src=\"{$sigDataUri}\" alt=\"امضای الکترونیکی\" style=\"max-height: 84px; max-width: 220px; object-fit: contain; display: inline-block;\" /></div>"
            : '';

        return "<div class='contract-signature-certificate' style='direction: rtl; margin-top: 28px; padding: 16px 20px; border: 1.5px solid #cbd5e1; border-radius: 12px; background: #f8fafc; page-break-inside: avoid; break-inside: avoid;'>"
            . "<div style='display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;'>"
            . "<div style='flex: 1; min-width: 220px;'>"
            . "<div style='font-size: 13px; font-weight: 800; color: #0f172a; margin-bottom: 6px;'>گواهی امضای الکترونیکی قرارداد</div>"
            . "<div style='font-size: 11.5px; color: #334155; line-height: 1.9;'>"
            . "<div><strong>امضاکننده:</strong> {$signerName}</div>"
            . "<div><strong>تاریخ و زمان امضا:</strong> {$signedAtFa}</div>"
            . "<div><strong>روش‌های تأیید:</strong> {$methodsText}</div>"
            . "<div><strong>اثرانگشت سند (SHA-256):</strong> <span dir='ltr' style='font-family: monospace; font-size: 11px;'>{$docHashShort}</span> &nbsp;|&nbsp; <strong>IP:</strong> <span dir='ltr' style='font-family: monospace; font-size: 11px;'>{$ip}</span></div>"
            . "</div>"
            . "</div>"
            . $sigHtml
            . "</div>"
            . "</div>";
    }

    /**
     * Validate the hand-signature file server-side: the path must belong to
     * this tenant/contract/user and the stored file hash must match the hash
     * supplied by the client (when one is supplied).
     *
     * @return array{ok: bool, hash?: string, reason?: string}
     */
    protected function validateSignatureFile(Contract $contract, User $user, ?string $path, ?string $hash): array
    {
        if (! is_string($path) || trim($path) === '') {
            return ['ok' => false, 'reason' => 'missing_path'];
        }
        if (str_contains($path, '..') || str_starts_with($path, '/') || str_contains($path, "\0") || str_contains($path, '\\')) {
            return ['ok' => false, 'reason' => 'invalid_path'];
        }

        $tenantId = $contract->tenant_id ?? $this->currentTenantId();
        $prefix = $tenantId
            ? "tenants/{$tenantId}/contractforge/signatures"
            : 'contractforge/signatures';
        $expectedPrefix = $prefix . "/contract_{$contract->id}_u{$user->id}_";
        if (! str_starts_with($path, $expectedPrefix)) {
            return ['ok' => false, 'reason' => 'path_scope_mismatch'];
        }

        $expectedNamePattern = '/^contract_' . $contract->id . '_u' . $user->id . '_\d{14}_[a-z0-9]{8}\.png$/';
        if (! preg_match($expectedNamePattern, basename($path))) {
            return ['ok' => false, 'reason' => 'invalid_filename'];
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            return ['ok' => false, 'reason' => 'missing_file'];
        }

        $bytes = $disk->get($path);
        if (! is_string($bytes) || $bytes === '' || strlen($bytes) > self::MAX_SIGNATURE_BYTES) {
            return ['ok' => false, 'reason' => 'invalid_size'];
        }

        $computed = hash('sha256', $bytes);
        if (is_string($hash) && $hash !== '' && ! hash_equals($computed, $hash)) {
            return ['ok' => false, 'reason' => 'hash_mismatch'];
        }

        return ['ok' => true, 'hash' => $computed];
    }

    /**
     * Replace the plaintext OTP code in the persisted SMS row with a mask.
     */
    protected function redactOtpFromSmsMessage(?SmsMessage $sms, string $code): void
    {
        if (! $sms instanceof SmsMessage || $code === '') {
            return;
        }

        try {
            $mask = static fn ($value) => is_string($value) ? str_replace($code, '*****', $value) : $value;

            $sms->message = $mask((string) $sms->message);
            if (is_array($sms->params)) {
                $sms->params = array_map(static fn ($p) => is_string($p) ? $mask($p) : $p, $sms->params);
            }
            if (is_array($sms->meta)) {
                $meta = $sms->meta;
                foreach (['otp', 'code'] as $key) {
                    if (array_key_exists($key, $meta)) {
                        $meta[$key] = '*****';
                    }
                }
                $sms->meta = $meta;
            }
            $sms->save();
        } catch (\Throwable) {
            // Redaction must never break the signing flow.
        }
    }

    protected function toBool($value, bool $default = false): bool
    {
        if ($value === null || $value === '') {
            return $default;
        }
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
    }
}

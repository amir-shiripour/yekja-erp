<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Services\Kyc;

use App\Models\CustomUserField;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserCustomValue;
use App\Tenancy\TenantStorage;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Modules\ResellerHub\App\Enums\KycSubmissionStatus;
use Modules\ResellerHub\App\Enums\KycTier;
use Modules\ResellerHub\App\Enums\OnboardingStep;
use Modules\ResellerHub\App\Models\ResellerKycSubmission;
use Modules\ResellerHub\App\Models\ResellerKycTier;
use Modules\ResellerHub\App\Services\Onboarding\OnboardingStateService;
use Modules\ResellerHub\App\Services\ResellerAuditService;
use Throwable;

class KycWorkflowService
{
    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/pdf',
    ];

    private const ALLOWED_VIDEO_MIMES = [
        'video/mp4',
        'video/webm',
        'video/quicktime',
    ];

    private const MAX_FILE_BYTES = 4 * 1024 * 1024; // 4MB for images/PDFs
    private const MAX_VIDEO_BYTES = 25 * 1024 * 1024; // 25MB for selfie/liveness video
    private const MAX_IMAGE_DIMENSION = 2000;
    private const IMAGE_OPTIMIZE_MIN_BYTES = 1024 * 1024; // only optimize large images over 1MB
    private const IMAGE_QUALITY = 85;

    public function __construct(
        protected OnboardingStateService $onboardingStateService,
        protected ResellerAuditService   $auditService,
        protected KycContractRequirementService $contractRequirements,
    )
    {
    }

    /**
     * Submit a KYC stage application with immutable snapshot and private document storage.
     *
     * @param array<string, mixed> $input
     * @param array<string, UploadedFile> $uploadedFiles
     */
    public function submit(
        Tenant      $tenant,
        User        $actor,
        int|KycTier $tier,
        array       $input = [],
        array       $uploadedFiles = []
    ): ResellerKycSubmission
    {
        $tierLevel = $tier instanceof KycTier ? $tier->value : $tier;
        if ($tierLevel <= 0) {
            throw ValidationException::withMessages(['tier' => 'مرحله احراز هویت انتخاب‌شده معتبر نیست.']);
        }

        $tierModel = null;
        $activeTiers = collect();
        if (Schema::hasTable('reseller_kyc_tiers')) {
            $activeTiers = ResellerKycTier::forResellerOrSeed($tenant->reseller_id, true);
            $tierModel = $activeTiers->firstWhere('level', $tierLevel);
            if (!$tierModel) {
                throw ValidationException::withMessages(['tier' => 'این مرحله احراز هویت فعال نیست یا وجود ندارد.']);
            }
        }

        $tierLabel = $tierModel ? $tierModel->name : KycTier::fromInt($tierLevel)->label();
        $currentLevel = (int)($tenant->kyc_level ?? 0);

        // Enforce sequential progression across active tiers
        if ($activeTiers->isNotEmpty()) {
            $previousRequired = $activeTiers->where('level', '<', $tierLevel)->sortByDesc('level')->first();
            if ($previousRequired && $currentLevel < (int)$previousRequired->level) {
                throw ValidationException::withMessages([
                    'tier' => "پیش از ارسال «{$tierLabel}»، ابتدا باید «{$previousRequired->name}» تایید شود.",
                ]);
            }
        } elseif ($tierLevel > $currentLevel + 1) {
            $prevTier = KycTier::fromInt($tierLevel - 1);
            throw ValidationException::withMessages([
                'tier' => "پیش از ارسال مدارک {$tierLabel}، ابتدا باید {$prevTier->label()} شما تایید شود.",
            ]);
        }

        $hasPending = ResellerKycSubmission::query()
            ->where('tenant_id', $tenant->id)
            ->where('tier', $tierLevel)
            ->where('status', KycSubmissionStatus::Pending->value)
            ->exists();

        if ($hasPending) {
            throw ValidationException::withMessages([
                'tier' => "درخواست «{$tierLabel}» شما هم‌اکنون در صف بررسی است.",
            ]);
        }

        // Enforce per-tier max submission attempts limit configured by the reseller
        $remaining = app(KycGateService::class)->remainingAttempts($tenant, $tierLevel);
        if ($remaining !== null && $remaining <= 0) {
            throw ValidationException::withMessages([
                'tier' => "سقف مجاز ارسال درخواست برای «{$tierLabel}» به پایان رسیده است. لطفاً با پشتیبانی تماس بگیرید.",
            ]);
        }

        $fields = CustomUserField::withoutGlobalScopes()
            ->forKycTier($tierLevel)
            ->orderBy('sort_order')
            ->get();
        if ($tierLevel === 1 && $fields->isEmpty() && !CustomUserField::withoutGlobalScopes()->forSubAccounts()->whereNotNull('kyc_tier')->exists()) {
            $fields = CustomUserField::withoutGlobalScopes()->forSubAccounts()->orderBy('sort_order')->get();
        }

        $payload = [];
        $documents = [];

        try {
            foreach ($fields as $field) {
                $name = $field->field_name;
                $type = strtolower((string)($field->field_type ?? 'text'));

                if (in_array($type, ['file', 'image', 'video'], true)) {
                    $file = $uploadedFiles[$name] ?? null;
                    if ($field->is_required && !$file instanceof UploadedFile) {
                        throw ValidationException::withMessages([
                            "kycFiles.{$name}" => "بارگذاری «{$field->label}» الزامی است.",
                        ]);
                    }

                    if ($file instanceof UploadedFile) {
                        $documents[] = $this->storePrivateDocument($tenant, $tierLevel, $name, $file, $type === 'video');
                    }
                    continue;
                }

                $value = $input[$name] ?? null;
                if ($field->is_required && ($value === null || $value === '' || $value === [])) {
                    throw ValidationException::withMessages([
                        "kycForm.{$name}" => "تکمیل فیلد «{$field->label}» الزامی است.",
                    ]);
                }

                if ($value !== null && $value !== '') {
                    $payload[$name] = is_array($value) ? array_values($value) : trim((string)$value);
                }
            }
        } catch (Throwable $e) {
            $this->deleteStoredDocuments($documents);
            throw $e;
        }

        // A stage with a mandatory contract is never auto-approved: a human must
        // verify the signature before the tenant gains the capabilities.
        $autoApprove = $tierModel !== null
            && ! $tierModel->requires_manual_review
            && empty($tierModel->required_contract_template_id);

        try {
            return DB::transaction(function () use ($tenant, $actor, $tierLevel, $tierLabel, $payload, $documents, $autoApprove, $tierModel) {
            $submission = ResellerKycSubmission::create([
                'tenant_id' => $tenant->id,
                'reseller_id' => $tenant->reseller_id,
                'user_id' => $actor->id,
                'tier' => $tierLevel,
                'status' => $autoApprove ? KycSubmissionStatus::Approved->value : KycSubmissionStatus::Pending->value,
                'payload' => $payload,
                'documents' => $documents,
                'reviewed_by' => $autoApprove ? $actor->id : null,
                'reviewed_at' => $autoApprove ? now() : null,
            ]);

            // The stage contract (if configured) is issued atomically with the
            // submission; a failure rolls the whole application back.
            $this->contractRequirements->issueForSubmission($submission, $tenant, $actor, $tierModel);

            foreach ($payload as $fieldName => $val) {
                $encoded = is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE) : (string)$val;
                // The unique key is (user_id, field_name) across all tenants.
                // A tenant-scoped query would miss legacy rows with NULL tenant_id
                // and fail on insert. Resolve by the real unique key, then assign
                // the tenancy column directly (never mass-assignable) in this
                // service only — no change to the model's global fillable surface.
                $customValue = UserCustomValue::withoutGlobalScopes()->firstOrNew([
                    'user_id' => $actor->id,
                    'field_name' => $fieldName,
                ]);
                $customValue->value = $encoded;
                $customValue->tenant_id = $tenant->id;
                $customValue->save();
            }

            if ($autoApprove) {
                $lockedTenant = Tenant::query()->whereKey($tenant->id)->lockForUpdate()->firstOrFail();
                $newLevel = max((int)($lockedTenant->kyc_level ?? 0), $tierLevel);
                $lockedTenant->forceFill([
                    'kyc_level' => $newLevel,
                    'kyc_verified_at' => now(),
                ])->save();

                if ($newLevel >= 1) {
                    $this->onboardingStateService->markCompleted($lockedTenant->id, OnboardingStep::COMPLETE_KYC->value, [
                        'source' => 'kyc_auto_approved',
                        'submission_id' => $submission->id,
                        'tier' => $newLevel,
                    ]);
                }
                $this->safeAudit('kyc_auto_approved', "تایید خودکار «{$tierLabel}» برای مستاجر #{$tenant->id}", $submission);
            } else {
                $this->safeAudit('kyc_submitted', "ارسال مدارک «{$tierLabel}» توسط مستاجر #{$tenant->id}", $submission);
            }

                        return $submission;
            });
        } catch (Throwable $e) {
            $this->deleteStoredDocuments($documents);
            throw $e;
        }
    }


    public function approve(ResellerKycSubmission $submission, User $reviewer): ResellerKycSubmission
    {
        return DB::transaction(function () use ($submission, $reviewer) {
            /** @var ResellerKycSubmission $locked */
            $locked = ResellerKycSubmission::query()->whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== KycSubmissionStatus::Pending->value) {
                throw new DomainException('فقط درخواست‌های در انتظار بررسی قابل تایید هستند.');
            }

            // Fail closed if the stage requires a signed contract.
            $this->contractRequirements->assertReadyForApproval($locked);

            /** @var Tenant $tenant */
            $tenant = Tenant::query()->whereKey($locked->tenant_id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'status' => KycSubmissionStatus::Approved->value,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            $newLevel = max((int)($tenant->kyc_level ?? 0), (int)$locked->tier);
            $tenant->forceFill([
                'kyc_level' => $newLevel,
                'kyc_verified_at' => now(),
            ])->save();

            if ($newLevel >= 1) {
                $this->onboardingStateService->markCompleted($tenant->id, OnboardingStep::COMPLETE_KYC->value, [
                    'source' => 'kyc_approved',
                    'submission_id' => $locked->id,
                    'tier' => $newLevel,
                ]);
            }

            $this->safeAudit('kyc_approved', "تایید سطح {$locked->tier} برای مستاجر #{$tenant->id}", $locked);

            return $locked->fresh();
        });
    }

    public function reject(ResellerKycSubmission $submission, User $reviewer, string $reason): ResellerKycSubmission
    {
        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 5) {
            throw ValidationException::withMessages(['rejection_reason' => 'ذکر دلیل رد (حداقل ۵ کاراکتر) الزامی است.']);
        }

        return DB::transaction(function () use ($submission, $reviewer, $cleanReason) {
            /** @var ResellerKycSubmission $locked */
            $locked = ResellerKycSubmission::query()->whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== KycSubmissionStatus::Pending->value) {
                throw new DomainException('فقط درخواست‌های در انتظار بررسی قابل رد کردن هستند.');
            }

            $locked->update([
                'status' => KycSubmissionStatus::Rejected->value,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => $cleanReason,
            ]);

            $this->cancelLinkedContract($locked, 'kyc_rejected');

            $this->safeAudit('kyc_rejected', "رد سطح {$locked->tier} برای مستاجر #{$locked->tenant_id}: {$cleanReason}", $locked);

            return $locked->fresh();
        });
    }

    public function revoke(ResellerKycSubmission $submission, User $reviewer, string $reason): ResellerKycSubmission
    {
        $cleanReason = trim($reason);
        if (mb_strlen($cleanReason) < 5) {
            throw ValidationException::withMessages(['rejection_reason' => 'ذکر دلیل ابطال (حداقل ۵ کاراکتر) الزامی است.']);
        }

        return DB::transaction(function () use ($submission, $reviewer, $cleanReason) {
            /** @var ResellerKycSubmission $locked */
            $locked = ResellerKycSubmission::query()->whereKey($submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== KycSubmissionStatus::Approved->value) {
                throw new DomainException('فقط درخواست‌های تاییدشده قابل ابطال هستند.');
            }

            /** @var Tenant $tenant */
            $tenant = Tenant::query()->whereKey($locked->tenant_id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'status' => KycSubmissionStatus::Revoked->value,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => $cleanReason,
            ]);

            $this->cancelLinkedContract($locked, 'kyc_revoked');

            $approvedTiers = ResellerKycSubmission::query()
                ->where('tenant_id', $tenant->id)
                ->where('status', KycSubmissionStatus::Approved->value)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->pluck('tier')
                ->map(fn($t) => (int)$t)
                ->unique()
                ->all();

            $orderedLevels = Schema::hasTable('reseller_kyc_tiers')
                ? ResellerKycTier::forResellerOrSeed($tenant->reseller_id, true)->pluck('level')->map(fn($l) => (int)$l)->all()
                : [1, 2, 3];

            $recomputed = 0;
            foreach ($orderedLevels as $lvl) {
                if (in_array($lvl, $approvedTiers, true)) {
                    $recomputed = $lvl;
                } else {
                    break;
                }
            }

            $tenant->forceFill([
                'kyc_level' => $recomputed,
                'kyc_verified_at' => $recomputed > 0 ? $tenant->kyc_verified_at : null,
            ])->save();

            $this->safeAudit('kyc_revoked', "ابطال سطح {$locked->tier} برای مستاجر #{$tenant->id} (سطح جدید: {$recomputed}): {$cleanReason}", $locked);

            return $locked->fresh();
        });
    }

    /**
     * Cancel the contract issued for a rejected/revoked KYC submission so it
     * cannot stay active/signable (or remain signed) after the stage is void.
     */
    protected function cancelLinkedContract(ResellerKycSubmission $submission, string $reason): void
    {
        if ($submission->contract_id === null || ! class_exists(\Modules\ContractForge\App\Models\Contract::class)) {
            return;
        }

        $contract = \Modules\ContractForge\App\Models\Contract::withoutGlobalScopes()
            ->whereKey($submission->contract_id)
            ->first();

        if (! $contract || $contract->status === 'cancelled') {
            return;
        }

        $meta = is_array($contract->meta) ? $contract->meta : [];
        $meta['cancelled_reason'] = $reason;
        $meta['cancelled_by_kyc_submission_id'] = (int) $submission->id;
        $meta['cancelled_at'] = now()->toIso8601String();

        $contract->forceFill([
            'status' => 'cancelled',
            'meta' => $meta,
        ])->save();

        try {
            if (class_exists(\Modules\ContractForge\Services\ContractWorkflowService::class)) {
                app(\Modules\ContractForge\Services\ContractWorkflowService::class)
                    ->fireForContract(\Modules\ContractForge\Services\ContractWorkflowService::EVENT_CONTRACT_CANCELLED, $contract);
            }
        } catch (Throwable $e) {
            Log::warning('[KYC] Failed to dispatch contract cancellation workflow: ' . $e->getMessage());
        }
    }

    /**
     * Store KYC document strictly on the private `local` disk with real MIME verification.
     *
     * @return array{field: string, path: string, original_name: string, mime: string, size: int, sha256: string}
     */
    protected function storePrivateDocument(Tenant $tenant, int $tierLevel, string $fieldName, UploadedFile $file, bool $isVideo = false): array
    {
        $mime = (string)$file->getMimeType();
        $allowedMimes = $isVideo ? self::ALLOWED_VIDEO_MIMES : self::ALLOWED_MIMES;
        if (!in_array($mime, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                "kycFiles.{$fieldName}" => $isVideo
                    ? 'فرمت ویدیو مجاز نیست. فقط MP4، WEBM یا MOV پذیرفته می‌شوند.'
                    : 'فرمت فایل مجاز نیست. فقط تصاویر JPG/PNG/WEBP و PDF پذیرفته می‌شوند.',
            ]);
        }

        $maxBytes = $isVideo ? self::MAX_VIDEO_BYTES : self::MAX_FILE_BYTES;
        $size = (int)$file->getSize();
        if ($size <= 0 || $size > $maxBytes) {
            throw ValidationException::withMessages([
                "kycFiles.{$fieldName}" => $isVideo
                    ? 'حجم ویدیو باید کمتر از ۲۵ مگابایت باشد.'
                    : 'حجم فایل باید کمتر از ۴ مگابایت باشد.',
            ]);
        }

        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            'video/quicktime' => 'mov',
            default => 'bin',
        };

        $relativePath = "kyc/tier-{$tierLevel}/" . Str::uuid()->toString() . ".{$ext}";

        $optimized = str_starts_with($mime, 'image/')
            ? $this->optimizeImageContent($file, $mime)
            : null;

        if ($optimized !== null) {
            $storedSize = strlen($optimized);
            $sha256 = hash('sha256', $optimized);
            $stored = TenantStorage::put($relativePath, $optimized, 'local', $tenant->id);
        } else {
            $sourcePath = $file->getRealPath();
            if ($sourcePath === false || !is_file($sourcePath)) {
                throw new DomainException('خواندن فایل بارگذاری‌شده با خطا مواجه شد.');
            }

            $sha256 = (string)hash_file('sha256', $sourcePath);
            $storedSize = (int)$file->getSize();
            $stream = fopen($sourcePath, 'rb');
            if ($stream === false) {
                throw new DomainException('خواندن فایل بارگذاری‌شده با خطا مواجه شد.');
            }

            try {
                $stored = TenantStorage::put($relativePath, $stream, 'local', $tenant->id);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }

        if ($stored !== true) {
            throw new DomainException('ذخیره فایل مدرک با خطا مواجه شد.');
        }

        return [
            'field' => $fieldName,
            'path' => TenantStorage::path($relativePath, $tenant->id),
            'original_name' => basename($file->getClientOriginalName()),
            'mime' => $mime,
            'size' => $storedSize,
            'sha256' => $sha256,
        ];
    }

    /**
     * Optimize only large or heavy images; small images are stored byte-for-byte unchanged.
     * Returns null when optimization is skipped, unavailable, or fails, so the original file is stored instead.
     */
    protected function optimizeImageContent(UploadedFile $file, string $mime): ?string
    {
        if (!class_exists(ImageManager::class) || !extension_loaded('gd')) {
            return null;
        }

        try {
            $sourcePath = $file->getRealPath();
            if ($sourcePath === false || !is_file($sourcePath)) {
                return null;
            }

            $size = (int)$file->getSize();
            $dimensions = @getimagesize($sourcePath);
            $width = (int)($dimensions[0] ?? 0);
            $height = (int)($dimensions[1] ?? 0);

            if ($size <= self::IMAGE_OPTIMIZE_MIN_BYTES
                && $width <= self::MAX_IMAGE_DIMENSION
                && $height <= self::MAX_IMAGE_DIMENSION) {
                return null;
            }

            $manager = new ImageManager(new Driver());
            $image = $manager->read($sourcePath);

            if ($image->width() > self::MAX_IMAGE_DIMENSION || $image->height() > self::MAX_IMAGE_DIMENSION) {
                $image->scaleDown(width: self::MAX_IMAGE_DIMENSION, height: self::MAX_IMAGE_DIMENSION);
            }

            $encoded = match ($mime) {
                'image/jpeg' => $image->toJpeg(self::IMAGE_QUALITY),
                'image/png' => $image->toPng(),
                'image/webp' => $image->toWebp(self::IMAGE_QUALITY),
                default => null,
            };

            return $encoded?->toString();
        } catch (Throwable $e) {
            Log::warning("[KycWorkflowService] Image optimization failed: {$e->getMessage()}");
            return null;
        }
    }

    /** @param array<int, array<string, mixed>> $documents */
    protected function deleteStoredDocuments(array $documents): void
    {
        foreach ($documents as $document) {
            $path = (string)($document['path'] ?? '');
            if ($path === '') {
                continue;
            }

            try {
                TenantStorage::disk('local')->delete($path);
            } catch (Throwable $e) {
                Log::warning("[KycWorkflowService] Failed to clean up document {$path}: {$e->getMessage()}");
            }
        }
    }

    protected function safeAudit(string $type, string $description, ResellerKycSubmission $submission): void
    {
        try {
            if (method_exists($this->auditService, 'record')) {
                $this->auditService->record($type, $description, $submission, [
                    'submission_id' => $submission->id,
                    'tenant_id' => $submission->tenant_id,
                    'reseller_id' => $submission->reseller_id,
                    'tier' => $submission->tier,
                    'status' => $submission->status,
                ]);
            }
        } catch (Throwable $e) {
            Log::warning("[KycWorkflowService] Audit log failed: {$e->getMessage()}");
        }
    }
}

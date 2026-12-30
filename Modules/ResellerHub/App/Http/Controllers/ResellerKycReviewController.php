<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CustomUserField;
use App\Tenancy\TenantStorage;
use Illuminate\Support\Str;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\ResellerHub\App\Enums\KycCapability;
use Modules\ResellerHub\App\Enums\KycSubmissionStatus;
use Modules\ResellerHub\App\Enums\KycTier;
use Modules\ResellerHub\App\Http\Requests\Kyc\KycReasonRequest;
use Modules\ResellerHub\App\Http\Requests\Kyc\ReorderKycTiersRequest;
use Modules\ResellerHub\App\Http\Requests\Kyc\StoreKycTierRequest;
use Modules\ResellerHub\App\Http\Requests\Kyc\UpdateKycPolicyRequest;
use Modules\ResellerHub\App\Http\Requests\Kyc\UpdateKycTierRequest;
use Modules\ResellerHub\App\Models\ResellerKycSubmission;
use Modules\ResellerHub\App\Models\ResellerKycTier;
use Modules\ResellerHub\App\Models\ResellerSetting;
use Modules\ResellerHub\App\Services\Kyc\KycContractRequirementService;
use Modules\ResellerHub\App\Services\Kyc\KycGateService;
use Modules\ResellerHub\App\Services\Kyc\KycSubmissionDiffService;
use Modules\ResellerHub\App\Services\Kyc\KycWorkflowService;
use Modules\ResellerHub\App\Traits\HasReseller;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResellerKycReviewController extends Controller
{
    use HasReseller;

    public function __construct(
        protected KycWorkflowService $workflow,
        protected KycContractRequirementService $contractRequirements,
    ) {}

    public function index(Request $request): View
    {
        $user = auth()->user();
        $isSuperAdmin = method_exists($user, 'hasRole') && $user->hasRole('super-admin');
        $reseller = $isSuperAdmin ? null : $this->getReseller();

        $baseQuery = ResellerKycSubmission::query();
        if (!$isSuperAdmin && $reseller) {
            $baseQuery->forReseller($reseller->id);
        }

        $counts = [
            'total' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', KycSubmissionStatus::Pending->value)->count(),
            'approved' => (clone $baseQuery)->where('status', KycSubmissionStatus::Approved->value)->count(),
            'rejected' => (clone $baseQuery)->whereIn('status', [KycSubmissionStatus::Rejected->value, KycSubmissionStatus::Revoked->value])->count(),
        ];

        $query = (clone $baseQuery)
            ->with(['tenant', 'user', 'reviewer'])
            ->latest('id');

        $status = (string) $request->query('status', '');
        if ($status !== '' && KycSubmissionStatus::tryFrom($status)) {
            $query->where('status', $status);
        }

        $tierFilter = $request->query('tier');
        if ($tierFilter !== null && $tierFilter !== '' && is_numeric($tierFilter)) {
            $query->where('tier', (int) $tierFilter);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $term = '%' . $search . '%';
            $query->where(function ($q) use ($term) {
                $q->whereHas('tenant', fn($tq) => $tq->where('name', 'like', $term)->orWhere('subdomain', 'like', $term))
                    ->orWhereHas('user', fn($uq) => $uq->where('name', 'like', $term)->orWhere('email', 'like', $term));
            });
        }

        $submissions = $query->paginate(20)->withQueryString();
        $tiers = ResellerKycTier::allAvailableForAdmin($reseller?->id);
        $tierNameMap = $tiers->pluck('name', 'level')->all();

        return view('resellerhub::user.kyc.review-index', [
            'submissions' => $submissions,
            'counts' => $counts,
            'activeStatus' => $status,
            'activeTier' => $tierFilter,
            'search' => $search,
            'tiers' => $tiers,
            'tierNameMap' => $tierNameMap,
            'statuses' => KycSubmissionStatus::cases(),
        ]);
    }

    public function show(Request $request, ResellerKycSubmission $submission): View
    {
        Gate::authorize('review', $submission);

        $submission->load(['tenant', 'user', 'reviewer']);
        $tiers = ResellerKycTier::allAvailableForAdmin($submission->reseller_id);
        $tierModel = $tiers->firstWhere('level', (int) $submission->tier);
        $fieldLabels = CustomUserField::withoutGlobalScopes()
            ->forSubAccounts()
            ->pluck('label', 'field_name')
            ->all();

        // Field-by-field comparison with an earlier application of the same tenant.
        // `compare_with` is validated and scoped by the diff service; an invalid
        // or foreign id silently falls back to the most relevant earlier submission.
        $diff = app(KycSubmissionDiffService::class);
        $history = $diff->history($submission);
        $requestedId = $request->query('compare_with');
        $requestedId = is_scalar($requestedId) && ctype_digit((string) $requestedId)
            ? (int) $requestedId
            : null;
        $previous = $diff->resolvePrevious($submission, $history, $requestedId);
        $comparison = $diff->compare($submission, $previous, $fieldLabels);

        // Contract required by this stage (if any), strictly tenant-scoped.
        $requiredContract = $this->contractRequirements->contractFor($submission);

        return view('resellerhub::user.kyc.review-show', [
            'submission' => $submission,
            'tierModel' => $tierModel,
            'tierName' => $tierModel?->name ?? ('مرحله ' . reseller_fa_num($submission->tier)),
            'fieldLabels' => $fieldLabels,
            'comparison' => $comparison,
            'comparisonHistory' => $history,
            'selectedPreviousId' => $previous?->id,
            'requiredContract' => $requiredContract,
        ]);
    }

    public function approve(ResellerKycSubmission $submission): RedirectResponse
    {
        Gate::authorize('review', $submission);

        try {
            $this->workflow->approve($submission, auth()->user());
            return back()->with('success', "احراز هویت {$submission->tierEnum()->label()} با موفقیت تایید شد.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reject(KycReasonRequest $request, ResellerKycSubmission $submission): RedirectResponse
    {
        Gate::authorize('review', $submission);

        $validated = $request->validated();

        try {
            $this->workflow->reject($submission, auth()->user(), $validated['rejection_reason']);
            return back()->with('success', 'درخواست احراز هویت رد شد.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function revoke(KycReasonRequest $request, ResellerKycSubmission $submission): RedirectResponse
    {
        Gate::authorize('review', $submission);

        $validated = $request->validated();

        try {
            $this->workflow->revoke($submission, auth()->user(), $validated['rejection_reason']);
            return back()->with('success', 'سطح احراز هویت ابطال و دسترسی‌های مرتبط محدود شد.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function document(ResellerKycSubmission $submission, int $index): BinaryFileResponse|StreamedResponse
    {
        Gate::authorize('viewDocument', $submission);

        $docs = is_array($submission->documents) ? $submission->documents : [];
        abort_unless(isset($docs[$index]['path']), 404, 'مدرک یافت نشد.');

        $doc = $docs[$index];
        $path = (string)($doc['path'] ?? '');
        $tenantPrefix = 'tenants/' . (int)$submission->tenant_id . '/';
        abort_unless(
            $path !== '' && str_starts_with($path, $tenantPrefix) && !str_contains($path, '..'),
            404,
            'مسیر مدرک نامعتبر است.'
        );

        $disk = TenantStorage::disk('local');
        abort_unless($disk->exists($path), 404, 'فایل مدرک در حافظه یافت نشد.');

        $headers = [
            'Content-Type' => (string)($doc['mime'] ?? 'application/octet-stream'),
            'Content-Disposition' => $this->inlineDisposition((string)($doc['original_name'] ?? 'document')),
            'X-Content-Type-Options' => 'nosniff',
        ];

        // SEC-05: Stream directly from disk (O(1) RAM + native HTTP Range support for 25MB selfie videos)
        $fullPath = $disk->path($path);
        if (is_file($fullPath)) {
            $response = response()->file($fullPath, $headers);
        } else {
            $response = response()->stream(function () use ($disk, $path) {
                $stream = $disk->readStream($path);
                if ($stream) {
                    fpassthru($stream);
                    fclose($stream);
                }
            }, 200, $headers);
        }

        // BinaryFileResponse defaults to "public"; force private/no-store for sensitive KYC files.
        $response->setPrivate();
        $response->setMaxAge(0);
        $response->headers->addCacheControlDirective('no-store');
        $response->headers->addCacheControlDirective('no-cache');

        return $response;
    }

    protected function inlineDisposition(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F\/\\\\%"]+/', '_', $name) ?? '';
        $name = trim($name) !== '' ? $name : 'document';

        $fallback = preg_replace('/[^\x20-\x7E]/', '_', $name) ?? 'document';
        $fallback = str_replace('%', '_', $fallback);
        $fallback = trim($fallback) !== '' ? $fallback : 'document';

        return HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_INLINE, $name, $fallback);
    }

    public function updatePolicy(UpdateKycPolicyRequest $request): RedirectResponse
    {
        $reseller = $this->getReseller();
        $validated = $request->validated();

        $payload = [];
        if ($request->has('kyc_enforcement_enabled')) {
            $payload['kyc_enforcement_enabled'] = (bool) $validated['kyc_enforcement_enabled'];
        }
        if ($request->has('kyc_max_attempts_per_tier')) {
            $raw = $validated['kyc_max_attempts_per_tier'];
            $payload['kyc_max_attempts_per_tier'] = ($raw === null || (int) $raw <= 0) ? null : (int) $raw;
        }
        if ($request->has('kyc_capability_matrix')) {
            $matrix = KycCapability::defaultMatrix();
            foreach (($validated['kyc_capability_matrix'] ?? []) as $capKey => $tierVal) {
                if (KycCapability::tryFrom((string) $capKey)) {
                    $matrix[$capKey] = KycTier::fromInt((int) $tierVal)->value;
                }
            }
            $payload['kyc_capability_matrix'] = $matrix;
        }

        if (!empty($payload)) {
            ResellerSetting::updateOrCreate(['reseller_id' => $reseller->id], $payload);
            KycGateService::flushCache();
        }

        return back()->with('active_tab', 'kyc')->with('success', 'سیاست سطوح احراز هویت ذخیره شد.');
    }

    /**
     * Only active ContractForge templates for user entities may gate a stage.
     */
    protected function resolveContractTemplateId(array $validated): ?int
    {
        $raw = $validated['required_contract_template_id'] ?? null;
        if ($raw === null || $raw === '') {
            return null;
        }

        $id = $this->contractRequirements->resolveTemplateId($raw);
        if ($id === null) {
            throw ValidationException::withMessages([
                'required_contract_template_id' => 'قالب قرارداد انتخاب‌شده باید معتبر، فعال و از نوع «کاربر سیستم» یا «زیرمجموعه نمایندگی» باشد.',
            ]);
        }

        return $id;
    }

    /**
     * A capability can unlock only one stage; reject it when another stage already uses it.
     * When editing, capabilities the stage already owns remain valid.
     *
     * @param array<int, string> $caps
     * @param array<int, string> $ownedCaps
     */
    protected function assertCapabilitiesAvailable(int $resellerId, array $caps, ?int $currentLevel = null, array $ownedCaps = []): void
    {
        if ($caps === []) {
            return;
        }

        $query = ResellerKycTier::query()->forReseller($resellerId);
        if ($currentLevel !== null) {
            $query->where('level', '!=', $currentLevel);
        }

        $conflicts = [];
        foreach ($query->get(['level', 'unlocked_capabilities']) as $tier) {
            foreach ((array) ($tier->unlocked_capabilities ?? []) as $cap) {
                if (in_array($cap, $caps, true) && !in_array($cap, $ownedCaps, true)) {
                    $conflicts[$cap] = (int) $tier->level;
                }
            }
        }

        if ($conflicts !== []) {
            $messages = [];
            foreach ($conflicts as $cap => $level) {
                $label = KycCapability::tryFrom((string) $cap)?->label() ?? (string) $cap;
                $messages[] = "«{$label}» قبلاً در مرحله " . reseller_fa_num($level) . ' انتخاب شده است.';
            }

            throw ValidationException::withMessages([
                'unlocked_capabilities' => implode(' ', $messages),
            ]);
        }
    }

    public function storeTier(StoreKycTierRequest $request): RedirectResponse
    {
        $reseller = $this->getReseller();
        $validated = $request->validated();
        $contractTemplateId = $this->resolveContractTemplateId($validated);

        $caps = array_values(array_unique(array_filter(array_map('trim', $validated['unlocked_capabilities'] ?? []))));
        $this->assertCapabilitiesAvailable((int) $reseller->id, $caps);
        $selectedFieldIds = $request->has('sync_stage_fields')
            ? ($validated['selected_field_ids'] ?? [])
            : null;

        $this->createTierWithAutoLevel($reseller->id, [
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'requires_manual_review' => (bool) ($validated['requires_manual_review'] ?? false),
            'required_contract_template_id' => $contractTemplateId,
            'unlocked_capabilities' => $caps,
            'is_active' => true,
        ], $selectedFieldIds);

        return back()->with('active_tab', 'kyc')->with('success', 'مرحله احراز هویت با موفقیت ثبت شد.');
    }

    /**
     * Create a stage at the next free level, computed server-side.
     *
     * The level is never trusted from the request: stage numbers are derived
     * from persisted rows inside a transaction, and a duplicate-key race
     * (two concurrent creates) is retried safely thanks to the unique index.
     *
     * @param array<string, mixed> $attributes
     * @param array<int, mixed>|null $selectedFieldIds
     */
    protected function createTierWithAutoLevel(int $resellerId, array $attributes, ?array $selectedFieldIds = null): ResellerKycTier
    {
        $attempts = 0;

        while (true) {
            $attempts++;

            try {
                return DB::transaction(function () use ($resellerId, $attributes, $selectedFieldIds): ResellerKycTier {
                    $level = ResellerKycTier::nextLevelForReseller($resellerId, true);

                    if ($level > 20) {
                        throw ValidationException::withMessages([
                            'level' => 'حداکثر تعداد مراحل احراز هویت ۲۰ مرحله است.',
                        ]);
                    }

                    $tier = ResellerKycTier::create(array_merge($attributes, [
                        'reseller_id' => $resellerId,
                        'level' => $level,
                    ]));

                    if ($selectedFieldIds !== null) {
                        $this->assignStageFields($level, $selectedFieldIds);
                    }

                    return $tier;
                });
            } catch (QueryException $e) {
                if ($attempts >= 3 || !$this->isUniqueConstraintViolation($e)) {
                    throw $e;
                }
            }
        }
    }

    protected function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());

        return in_array($sqlState, ['23000', '23505'], true)
            || str_contains(strtolower($e->getMessage()), 'unique constraint');
    }

    public function updateTier(UpdateKycTierRequest $request, ResellerKycTier $tier): RedirectResponse
    {
        $reseller = $this->getReseller();
        $isSuperAdmin = method_exists(auth()->user(), 'hasRole') && auth()->user()->hasRole('super-admin');
        abort_unless($isSuperAdmin || (int) $tier->reseller_id === (int) $reseller->id, 403, 'دسترسی غیرمجاز.');

        $validated = $request->validated();
        $contractTemplateId = $this->resolveContractTemplateId($validated);
        $caps = array_values(array_unique(array_filter(array_map('trim', $validated['unlocked_capabilities'] ?? []))));
        $this->assertCapabilitiesAvailable((int) $reseller->id, $caps, (int) $tier->level, (array) ($tier->unlocked_capabilities ?? []));
        $isBaseStage = (int) $tier->level === 1;

        DB::transaction(function () use ($tier, $validated, $contractTemplateId, $caps, $isBaseStage, $request): void {
            // Level and colour are no longer editable from the modal: the level
            // only changes through drag-and-drop reordering and legacy colours
            // are preserved instead of being reset on every edit.
            $tier->update([
                'name' => trim($validated['name']),
                'description' => $validated['description'] ?? null,
                'requires_manual_review' => (bool) ($validated['requires_manual_review'] ?? false),
                'required_contract_template_id' => $contractTemplateId,
                'is_active' => $isBaseStage ? true : (bool) ($validated['is_active'] ?? true),
                'unlocked_capabilities' => $caps,
            ]);

            if ($request->has('sync_stage_fields')) {
                $this->assignStageFields((int) $tier->level, $validated['selected_field_ids'] ?? []);
            }
        });

        return back()->with('active_tab', 'kyc')->with('success', "مرحله «{$tier->name}» بروزرسانی شد.");
    }

    /**
     * Assign existing sub_account custom fields to this KYC stage (never creates or deletes fields).
     */
    protected function assignStageFields(int $level, array $selectedIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $selectedIds)));

        // Unassign fields previously in this stage that were unchecked (keep the fields intact!)
        CustomUserField::query()
            ->where('entity_type', CustomUserField::ENTITY_SUB_ACCOUNT)
            ->where('kyc_tier', $level)
            ->when(!empty($ids), fn($q) => $q->whereNotIn('id', $ids))
            ->update(['kyc_tier' => null]);

        // Assign checked fields to this stage
        if (!empty($ids)) {
            CustomUserField::query()
                ->where('entity_type', CustomUserField::ENTITY_SUB_ACCOUNT)
                ->whereIn('id', $ids)
                ->update(['kyc_tier' => $level]);
        }
    }

    public function destroyTier(ResellerKycTier $tier): RedirectResponse
    {
        $reseller = $this->getReseller();
        $isSuperAdmin = method_exists(auth()->user(), 'hasRole') && auth()->user()->hasRole('super-admin');
        abort_unless($isSuperAdmin || (int) $tier->reseller_id === (int) $reseller->id, 403, 'دسترسی غیرمجاز.');

        if ((int) $tier->level === 1) {
            return back()->with('active_tab', 'kyc')->with('error', 'مرحله ۱ احراز هویت پایه است و قابل حذف نیست.');
        }

        $name = $tier->name;
        $tier->delete();

        return back()->with('active_tab', 'kyc')->with('success', "مرحله «{$name}» حذف شد.");
    }

    public function reorderTiers(ReorderKycTiersRequest $request): \Illuminate\Http\JsonResponse
    {
        $reseller = $this->getReseller();
        $validated = $request->validated();

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $tiers = ResellerKycTier::query()
            ->where('reseller_id', $reseller->id)
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        \Illuminate\Support\Facades\DB::transaction(function () use ($ids, $tiers) {
            // SEC-06: Always pin mandatory Stage 1 at level 1 regardless of client payload order
            $stage1 = $tiers->firstWhere('level', 1);
            $orderedIds = [];
            if ($stage1) {
                $orderedIds[] = (int) $stage1->id;
            }
            foreach ($ids as $id) {
                if (isset($tiers[$id]) && (!$stage1 || (int) $id !== (int) $stage1->id)) {
                    $orderedIds[] = (int) $id;
                }
            }

            foreach ($orderedIds as $idx => $id) {
                $tiers[$id]->update(['level' => 100 + $idx]);
            }
            foreach ($orderedIds as $idx => $id) {
                $tiers[$id]->update(['level' => $idx + 1]);
            }
        });

        return response()->json(['success' => true]);
    }
}

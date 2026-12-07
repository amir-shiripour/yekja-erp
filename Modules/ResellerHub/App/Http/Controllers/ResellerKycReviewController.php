<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CustomUserField;
use App\Tenancy\TenantStorage;
use Illuminate\Support\Str;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\ResellerHub\App\Enums\KycCapability;
use Modules\ResellerHub\App\Enums\KycSubmissionStatus;
use Modules\ResellerHub\App\Enums\KycTier;
use Modules\ResellerHub\App\Models\ResellerKycSubmission;
use Modules\ResellerHub\App\Models\ResellerKycTier;
use Modules\ResellerHub\App\Models\ResellerSetting;
use Modules\ResellerHub\App\Services\Kyc\KycWorkflowService;
use Modules\ResellerHub\App\Traits\HasReseller;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResellerKycReviewController extends Controller
{
    use HasReseller;

    public function __construct(
        protected KycWorkflowService $workflow,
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

    public function show(ResellerKycSubmission $submission): View
    {
        Gate::authorize('review', $submission);

        $submission->load(['tenant', 'user', 'reviewer']);
        $tiers = ResellerKycTier::allAvailableForAdmin($submission->reseller_id);
        $tierModel = $tiers->firstWhere('level', (int) $submission->tier);
        $fieldLabels = CustomUserField::withoutGlobalScopes()
            ->forSubAccounts()
            ->pluck('label', 'field_name')
            ->all();

        return view('resellerhub::user.kyc.review-show', [
            'submission' => $submission,
            'tierModel' => $tierModel,
            'tierName' => $tierModel?->name ?? ('مرحله ' . reseller_fa_num($submission->tier)),
            'fieldLabels' => $fieldLabels,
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

    public function reject(Request $request, ResellerKycSubmission $submission): RedirectResponse
    {
        Gate::authorize('review', $submission);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        try {
            $this->workflow->reject($submission, auth()->user(), $validated['rejection_reason']);
            return back()->with('success', 'درخواست احراز هویت رد شد.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function revoke(Request $request, ResellerKycSubmission $submission): RedirectResponse
    {
        Gate::authorize('review', $submission);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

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
        $disk = TenantStorage::disk('local');
        abort_unless($disk->exists($doc['path']), 404, 'فایل مدرک در حافظه یافت نشد.');

        // SEC-05: Stream directly from disk (O(1) RAM + native HTTP Range support for 25MB selfie videos)
        $fullPath = $disk->path($doc['path']);
        if (is_file($fullPath)) {
            return response()->file($fullPath, [
                'Content-Type' => $doc['mime'] ?? 'application/octet-stream',
                'Content-Disposition' => 'inline; filename="' . basename((string) ($doc['original_name'] ?? 'document')) . '"',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]);
        }

        return response()->stream(function () use ($disk, $doc) {
            $stream = $disk->readStream($doc['path']);
            if ($stream) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $doc['mime'] ?? 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . basename((string) ($doc['original_name'] ?? 'document')) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function updatePolicy(Request $request): RedirectResponse
    {
        $reseller = $this->getReseller();
        $validated = $request->validate([
            'kyc_enforcement_enabled' => ['nullable', 'boolean'],
            'kyc_max_attempts_per_tier' => ['nullable', 'integer', 'min:0', 'max:50'],
            'kyc_capability_matrix' => ['nullable', 'array'],
            'kyc_capability_matrix.*' => ['integer', 'min:0', 'max:3'],
        ]);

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
        }

        return back()->with('active_tab', 'kyc')->with('success', 'سیاست سطوح احراز هویت ذخیره شد.');
    }

    public function storeTier(Request $request): RedirectResponse
    {
        $reseller = $this->getReseller();
        $validated = $request->validate([
            'level' => ['required', 'integer', 'min:2', 'max:20'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'color' => ['nullable', 'string', 'in:indigo,emerald,sky,amber,purple,rose'],
            'requires_manual_review' => ['nullable', 'boolean'],
            'unlocked_capabilities' => ['nullable', 'array'],
            'unlocked_capabilities.*' => ['string', 'max:120'],
            'selected_field_ids' => ['nullable', 'array'],
            'selected_field_ids.*' => ['integer'],
        ]);

        $caps = array_values(array_unique(array_filter(array_map('trim', $validated['unlocked_capabilities'] ?? []))));

        $tier = ResellerKycTier::updateOrCreate(
            ['reseller_id' => $reseller->id, 'level' => (int) $validated['level']],
            [
                'name' => trim($validated['name']),
                'description' => $validated['description'] ?? null,
                'color' => $validated['color'] ?? 'indigo',
                'requires_manual_review' => (bool) ($validated['requires_manual_review'] ?? false),
                'unlocked_capabilities' => $caps,
                'is_active' => true,
            ]
        );

        if ($request->has('sync_stage_fields')) {
            $this->assignStageFields((int) $tier->level, $validated['selected_field_ids'] ?? []);
        }

        return back()->with('active_tab', 'kyc')->with('success', 'مرحله احراز هویت با موفقیت ثبت شد.');
    }

    public function updateTier(Request $request, ResellerKycTier $tier): RedirectResponse
    {
        $reseller = $this->getReseller();
        $isSuperAdmin = method_exists(auth()->user(), 'hasRole') && auth()->user()->hasRole('super-admin');
        abort_unless($isSuperAdmin || (int) $tier->reseller_id === (int) $reseller->id, 403, 'دسترسی غیرمجاز.');

        $validated = $request->validate([
            'level' => ['required', 'integer', 'min:1', 'max:20'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'color' => ['nullable', 'string', 'in:indigo,emerald,sky,amber,purple,rose'],
            'requires_manual_review' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'unlocked_capabilities' => ['nullable', 'array'],
            'unlocked_capabilities.*' => ['string', 'max:120'],
            'selected_field_ids' => ['nullable', 'array'],
            'selected_field_ids.*' => ['integer'],
        ]);

        $caps = array_values(array_unique(array_filter(array_map('trim', $validated['unlocked_capabilities'] ?? []))));

        $tier->update([
            'level' => (int) $tier->level === 1 ? 1 : max(2, (int) $validated['level']),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'color' => $validated['color'] ?? 'indigo',
            'requires_manual_review' => (bool) ($validated['requires_manual_review'] ?? false),
            'is_active' => (int) $tier->level === 1 ? true : (bool) ($validated['is_active'] ?? true),
            'unlocked_capabilities' => $caps,
        ]);

        if ($request->has('sync_stage_fields')) {
            $this->assignStageFields((int) $tier->level, $validated['selected_field_ids'] ?? []);
        }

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

    public function reorderTiers(Request $request): \Illuminate\Http\JsonResponse
    {
        $reseller = $this->getReseller();
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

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

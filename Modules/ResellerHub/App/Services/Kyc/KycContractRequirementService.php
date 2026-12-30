<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Services\Kyc;

use App\Models\Tenant;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\ContractForge\App\Models\Contract;
use Modules\ContractForge\App\Models\ContractTemplate;
use Modules\ContractForge\Services\ContractEngine;
use Modules\ContractForge\Services\ContractModuleHelper;
use Modules\ResellerHub\App\Models\ResellerKycSubmission;
use Modules\ResellerHub\App\Models\ResellerSubAccount;
use Modules\ResellerHub\App\Models\ResellerKycTier;

/**
 * Connects a KYC stage to a ContractForge contract that must be signed before
 * the stage can be approved.
 *
 * Security rules enforced here:
 *  - only active `user` or `sub_account` KYC templates can be attached to a tier;
 *  - the contract is issued to the submitting user, never to an arbitrary id;
 *  - the contract must belong to the same tenant as the KYC submission;
 *  - approval fails closed if the contract is missing, foreign or unsigned.
 */
class KycContractRequirementService
{
    public function isAvailable(): bool
    {
        return class_exists(ContractTemplate::class)
            && class_exists(ContractEngine::class)
            && Schema::hasTable('contract_templates');
    }

    /**
     * Templates an admin may attach to a KYC stage.
     *
     * @return Collection<int, ContractTemplate>
     */
    public function selectableTemplates(): Collection
    {
        if (!$this->isAvailable()) {
            return new Collection();
        }

        return ContractModuleHelper::templateQueryForUser(auth()->user(), 'kyc')
            ->where('is_active', true)
            ->whereIn('entity_type', ['user', 'sub_account'])
            ->orderBy('name')
            ->get(['id', 'name', 'entity_type']);
    }

    /**
     * Validate a submitted template id against the same whitelist used by the UI.
     */
    public function resolveTemplateId(mixed $value): ?int
    {
        $id = (int)$value;

        if ($id <= 0 || !$this->isAvailable()) {
            return null;
        }

        return ContractModuleHelper::templateQueryForUser(auth()->user(), 'kyc')
            ->whereKey($id)
            ->where('is_active', true)
            ->whereIn('entity_type', ['user', 'sub_account'])
            ->value('id');
    }

    /**
     * Issue the stage contract for a freshly created submission.
     * Runs inside KycWorkflowService's transaction.
     */
    public function issueForSubmission(
        ResellerKycSubmission $submission,
        Tenant                $tenant,
        User                  $actor,
        ?ResellerKycTier      $tier = null,
    ): void
    {
        if ($submission->contract_id !== null) {
            return;
        }

        $tier ??= ResellerKycTier::query()
            ->forReseller($submission->reseller_id)
            ->where('level', (int)$submission->tier)
            ->first();

        $templateId = $tier?->required_contract_template_id;
        if (!$templateId) {
            return;
        }

        // Fail closed instead of silently skipping a configured requirement.
        if (!$this->isAvailable()) {
            throw ValidationException::withMessages([
                'contract' => 'این مرحله به قرارداد نیاز دارد اما ماژول طراحی قرارداد فعال نیست.',
            ]);
        }

        if ((int)($actor->tenant_id ?? 0) !== (int)$tenant->id) {
            throw new DomainException('کاربر ارسال‌کننده به این سامانه تعلق ندارد.');
        }

        $template = ContractTemplate::withoutGlobalScopes()
            ->whereKey($templateId)
            ->where('purpose', 'kyc')
            ->where('is_active', true)
            ->whereIn('entity_type', ['user', 'sub_account'])
            ->first();

        if ($template && !ContractModuleHelper::templateAccessibleToTenant($template, $tenant)) {
            $template = null;
        }

        if (!$template) {
            throw ValidationException::withMessages([
                'contract' => 'قالب قرارداد انتخاب‌شده برای این مرحله معتبر یا فعال نیست.',
            ]);
        }

        // KYC templates may target the user account (legacy) or the reseller
        // sub-account entity itself. The contract owner stays the acting user.
        $entity = $actor;
        if ((string) $template->entity_type === 'sub_account') {
            $subAccount = null;
            if ($tenant->sub_account_id) {
                $subAccount = ResellerSubAccount::query()
                    ->withoutGlobalScopes()
                    ->whereKey($tenant->sub_account_id)
                    ->first();
            }
            if (! $subAccount) {
                $subAccount = ResellerSubAccount::query()
                    ->withoutGlobalScopes()
                    ->where('tenant_id', $tenant->id)
                    ->first();
            }
            if (! $subAccount) {
                throw ValidationException::withMessages([
                    'contract' => 'زیرمجموعه‌ای برای صدور قرارداد احراز هویت این سامانه یافت نشد.',
                ]);
            }
            $entity = $subAccount;
        }

        $contract = ContractEngine::generate($template, $entity, null, $actor->id, 'active');

        // Defense in depth: never let a contract of another tenant gate this KYC.
        if ((int)$contract->tenant_id !== (int)$tenant->id) {
            throw new DomainException('قرارداد صادرشده به این سامانه تعلق ندارد.');
        }

        $submission->forceFill(['contract_id' => (int)$contract->id])->save();
    }

    /**
     * Fail closed unless the required contract exists, belongs to the same
     * tenant and is signed.
     */
    public function assertReadyForApproval(ResellerKycSubmission $submission): void
    {
        if ($submission->contract_id === null) {
            return;
        }

        if (!$this->isAvailable()) {
            throw new DomainException('ماژول طراحی قرارداد غیرفعال است و امکان بررسی قرارداد این مرحله وجود ندارد.');
        }

        // Reseller review runs outside tenant context; bypass the global scope
        // and enforce the tenant match explicitly below.
        $contract = Contract::withoutGlobalScopes()
            ->whereKey($submission->contract_id)
            ->first();

        if (!$contract) {
            throw new DomainException('قرارداد الزامی این مرحله یافت نشد. لطفاً از کاربر بخواهید درخواست را دوباره ارسال کند.');
        }

        if ((int)$contract->tenant_id !== (int)$submission->tenant_id) {
            throw new DomainException('قرارداد این درخواست به سامانه دیگری تعلق دارد و قابل تایید نیست.');
        }

        if ($contract->status !== 'signed') {
            throw new DomainException('پیش از تایید این مرحله، کاربر باید قرارداد «' . $contract->contract_number . '» را امضا کند.');
        }
    }

    /**
     * Contract attached to a submission, scoped to the same tenant.
     */
    public function contractFor(ResellerKycSubmission $submission): ?Contract
    {
        if ($submission->contract_id === null || !$this->isAvailable()) {
            return null;
        }

        return Contract::withoutGlobalScopes()
            ->whereKey($submission->contract_id)
            ->where('tenant_id', (int)$submission->tenant_id)
            ->first();
    }
}

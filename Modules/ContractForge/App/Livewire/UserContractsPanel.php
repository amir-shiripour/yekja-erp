<?php

namespace Modules\ContractForge\App\Livewire;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Modules\ContractForge\App\Models\Contract;
use Modules\ContractForge\App\Models\ContractSignatureLog;
use Modules\ContractForge\Services\ContractModuleHelper;
use Modules\ContractForge\Services\ContractSigningService;
use Modules\ResellerHub\App\Models\ResellerSubAccount;

class UserContractsPanel extends Component
{
    public ?int $viewingContractId = null;
    public bool $showContractModal = false;

    // Signing state (server-verified on finalize)
    public string $documentHash = '';
    public int $currentStepIndex = 0;
    public bool $agreeTerms = false;
    public bool $checkboxCompleted = false;
    public bool $scrolledToBottom = false;

    public ?string $signaturePath = null;
    public ?string $signatureHash = null;
    public bool $handSignatureCompleted = false;

    public string $otpCode = '';
    public bool $otpSent = false;
    public bool $otpVerified = false;
    public int $otpCooldown = 0;
    public ?string $otpMaskedPhone = null;

    public ?string $successMessage = null;
    public ?string $errorMessage = null;
    public ?string $stepInfoMessage = null;

    protected $listeners = [
        'contract-signed' => '$refresh',
    ];

    /**
     * Deep-link support: KYC buttons navigate to
     * /user/profile?active_tab=contracts&sign_contract={id} so the signing
     * wizard opens directly on the requested contract.
     */
    public function mount(): void
    {
        $contractId = (int) request()->query('sign_contract', 0);

        if ($contractId > 0) {
            $this->openContract($contractId);
        }
    }

    protected function signingService(): ContractSigningService
    {
        return app(ContractSigningService::class);
    }

    /**
     * Template-level signing config for the contract currently being signed.
     */
    protected function activeStepsFor(?int $contractId): array
    {
        $contract = $this->findOwnedContract($contractId);

        return $this->signingService()->getActiveSteps(
            $this->signingService()->getConfig($contract)
        );
    }

    protected function scopedContractsQuery(): ?Builder
    {
        $user = Auth::user();
        if (! $user) {
            return null;
        }

        $linkedSubAccountIds = ContractModuleHelper::subAccountIdsForUser((int) $user->id);

        // Explicit ownership checks instead of TenantScope: a sub-account
        // contract can be issued by the reseller before the workspace user is
        // linked, so its tenant_id may still be null while it belongs to this
        // user's sub-account.
        return Contract::withoutGlobalScopes()
            ->with('template')
            ->where(function (Builder $q) use ($user, $linkedSubAccountIds) {
                $q->where('user_id', $user->id)
                    ->orWhere(function (Builder $sub) use ($user) {
                        $sub->where('contractable_type', get_class($user))
                            ->where('contractable_id', $user->id);
                    });

                if ($linkedSubAccountIds !== []) {
                    $q->orWhere(function (Builder $sub) use ($linkedSubAccountIds) {
                        $sub->where('contractable_type', ResellerSubAccount::class)
                            ->whereIn('contractable_id', $linkedSubAccountIds);
                    });
                }
            })
            ->whereIn('status', ['active', 'pending_signature', 'signed'])
            ->latest('id');
    }

    protected function findOwnedContract(?int $contractId): ?Contract
    {
        if (! $contractId) {
            return null;
        }

        $query = $this->scopedContractsQuery();
        return $query ? (clone $query)->where('id', $contractId)->first() : null;
    }

    protected function resetWizardState(): void
    {
        $this->documentHash = '';
        $this->currentStepIndex = 0;
        $this->agreeTerms = false;
        $this->checkboxCompleted = false;
        $this->scrolledToBottom = false;
        $this->signaturePath = null;
        $this->signatureHash = null;
        $this->handSignatureCompleted = false;
        $this->otpCode = '';
        $this->otpSent = false;
        $this->otpVerified = false;
        $this->otpCooldown = 0;
        $this->otpMaskedPhone = null;
        $this->errorMessage = null;
        $this->stepInfoMessage = null;
    }

    public function openContract(int $contractId): void
    {
        $this->resetWizardState();
        $this->successMessage = null;

        $contract = $this->findOwnedContract($contractId);
        if (! $contract) {
            $this->errorMessage = 'دسترسی به این قرارداد مجاز نیست یا قرارداد یافت نشد.';
            return;
        }

        $service = $this->signingService();
        $user = Auth::user();

        $this->viewingContractId = $contract->id;
        $this->documentHash = $service->computeDocumentHash($contract);
        $this->showContractModal = true;

        if ($user && ! empty($user->mobile)) {
            $this->otpMaskedPhone = $service->maskPhone((string) $user->mobile);
        }

        if (in_array($contract->status, ['active', 'pending_signature'], true)) {
            $service->logEvent(
                $contract,
                $user,
                ContractSignatureLog::EVENT_MODAL_OPENED,
                null,
                'success',
                $this->documentHash
            );
        }
    }

    public function closeContractModal(): void
    {
        $this->showContractModal = false;
        $this->viewingContractId = null;
        $this->resetWizardState();
    }

    public function markScrolledToBottom(): void
    {
        $this->scrolledToBottom = true;
    }

    public function goToStep(int $index): void
    {
        $steps = $this->activeStepsFor($this->viewingContractId);
        if ($index >= 0 && $index < count($steps) && $index <= $this->currentStepIndex) {
            $this->errorMessage = null;
            $this->stepInfoMessage = null;
            $this->currentStepIndex = $index;
        }
    }

    public function completeCheckboxStep(): void
    {
        $this->errorMessage = null;
        $this->stepInfoMessage = null;

        $contract = $this->findOwnedContract($this->viewingContractId);
        $user = Auth::user();
        if (! $contract || ! $user) {
            $this->errorMessage = 'قرارداد معتبر یافت نشد.';
            return;
        }

        $service = $this->signingService();
        $cfg = $service->getConfig($contract);

        if ($cfg['require_scroll'] && ! $this->scrolledToBottom) {
            $this->errorMessage = 'لطفاً ابتدا متن قرارداد را تا انتها مطالعه (اسکرول) کنید.';
            return;
        }

        if (! $this->agreeTerms) {
            $this->errorMessage = 'لطفاً تیک مطالعه و پذیرش مفاد قرارداد را فعال کنید.';
            return;
        }

        $this->checkboxCompleted = true;
        $service->logEvent(
            $contract,
            $user,
            ContractSignatureLog::EVENT_CHECKBOX_ACCEPTED,
            ContractSigningService::STEP_CHECKBOX,
            'success',
            $this->documentHash
        );

        $this->advanceOrFinalize();
    }

    public function submitHandSignature(string $dataUrl): void
    {
        $this->errorMessage = null;
        $this->stepInfoMessage = null;

        $contract = $this->findOwnedContract($this->viewingContractId);
        $user = Auth::user();
        if (! $contract || ! $user) {
            $this->errorMessage = 'قرارداد معتبر یافت نشد.';
            return;
        }

        $service = $this->signingService();
        $result = $service->saveHandSignature($contract, $user, $dataUrl, $this->documentHash);

        if (! ($result['ok'] ?? false)) {
            $this->errorMessage = $result['message'] ?? 'خطا در ثبت امضای دستی.';
            return;
        }

        $this->signaturePath = $result['path'];
        $this->signatureHash = $result['hash'];
        $this->handSignatureCompleted = true;

        $this->advanceOrFinalize();
    }

    public function sendOtpStep(): void
    {
        $this->errorMessage = null;
        $this->stepInfoMessage = null;

        $contract = $this->findOwnedContract($this->viewingContractId);
        $user = Auth::user();
        if (! $contract || ! $user) {
            $this->errorMessage = 'قرارداد معتبر یافت نشد.';
            return;
        }

        $result = $this->signingService()->sendOtp($contract, $user, $this->documentHash);
        if (! ($result['ok'] ?? false)) {
            $this->errorMessage = $result['message'] ?? 'خطا در ارسال کد تأیید پیامکی.';
            if (! empty($result['cooldown'])) {
                $this->otpCooldown = (int) $result['cooldown'];
            }
            return;
        }

        $this->otpSent = true;
        $this->otpCooldown = (int) ($result['cooldown'] ?? 60);
        $this->otpMaskedPhone = $result['masked_phone'] ?? $this->otpMaskedPhone;
        $this->stepInfoMessage = $result['message'];
        $this->dispatch('contract-otp-sent', cooldown: $this->otpCooldown);
    }

    public function verifyOtpStep(): void
    {
        $this->errorMessage = null;
        $this->stepInfoMessage = null;

        $contract = $this->findOwnedContract($this->viewingContractId);
        $user = Auth::user();
        if (! $contract || ! $user) {
            $this->errorMessage = 'قرارداد معتبر یافت نشد.';
            return;
        }

        $result = $this->signingService()->verifyOtp($contract, $user, $this->otpCode, $this->documentHash);
        if (! ($result['ok'] ?? false)) {
            $this->errorMessage = $result['message'] ?? 'کد تأیید نامعتبر است.';
            return;
        }

        $this->otpVerified = true;
        $this->stepInfoMessage = $result['message'];

        $this->advanceOrFinalize();
    }

    public function skipOptionalStep(): void
    {
        $this->errorMessage = null;
        $this->stepInfoMessage = null;

        $steps = $this->activeStepsFor($this->viewingContractId);
        $current = $steps[$this->currentStepIndex] ?? null;

        if (! $current || $current['required']) {
            $this->errorMessage = 'این مرحله اجباری است و قابل رد کردن نیست.';
            return;
        }

        $this->advanceOrFinalize();
    }

    protected function advanceOrFinalize(): void
    {
        $steps = $this->activeStepsFor($this->viewingContractId);
        if ($this->currentStepIndex + 1 < count($steps)) {
            $this->currentStepIndex++;
            return;
        }

        $this->finalizeSigning();
    }

    public function finalizeSigning(): void
    {
        $this->errorMessage = null;

        $contract = $this->findOwnedContract($this->viewingContractId);
        $user = Auth::user();
        if (! $contract || ! $user) {
            $this->errorMessage = 'قرارداد معتبر یافت نشد.';
            return;
        }

        $result = $this->signingService()->finalizeSignature($contract, $user, [
            'document_hash' => $this->documentHash,
            'checkbox_accepted' => $this->checkboxCompleted && $this->agreeTerms,
            'scrolled_to_bottom' => $this->scrolledToBottom,
            'signature_path' => $this->signaturePath,
            'signature_hash' => $this->signatureHash,
        ]);

        if (! ($result['ok'] ?? false)) {
            $this->errorMessage = $result['message'] ?? 'خطا در نهایی‌سازی امضا.';
            return;
        }

        $this->showContractModal = false;
        $this->viewingContractId = null;
        $this->resetWizardState();
        $this->successMessage = $result['message'];

        $this->dispatch('contract-signed');
    }

    public function render()
    {
        $query = $this->scopedContractsQuery();
        $contracts = $query ? (clone $query)->get() : collect();
        $pendingCount = $contracts->whereIn('status', ['active', 'pending_signature'])->count();

        $viewingContract = ($query && $this->viewingContractId)
            ? (clone $query)->where('id', $this->viewingContractId)->first()
            : null;

        $service = $this->signingService();
        $signingConfig = $service->getConfig($viewingContract);
        $activeSteps = $service->getActiveSteps($signingConfig);
        $currentStep = $activeSteps[$this->currentStepIndex] ?? null;

        return view('contractforge::livewire.user-contracts-panel', [
            'contracts' => $contracts,
            'pendingCount' => $pendingCount,
            'viewingContract' => $viewingContract,
            'signingConfig' => $signingConfig,
            'activeSteps' => $activeSteps,
            'currentStep' => $currentStep,
        ]);
    }
}

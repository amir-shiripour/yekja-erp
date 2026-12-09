<?php

namespace Modules\ContractForge\App\Livewire;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Modules\ContractForge\App\Models\Contract;

class UserContractsPanel extends Component
{
    public ?int $viewingContractId = null;
    public bool $showContractModal = false;
    public bool $agreeTerms = false;
    public ?string $successMessage = null;
    public ?string $errorMessage = null;

    protected $listeners = [
        'contract-signed' => '$refresh',
    ];

    protected function scopedContractsQuery(): ?Builder
    {
        $user = Auth::user();
        if (! $user) {
            return null;
        }

        return Contract::query()
            ->with('template')
            ->where(function (Builder $q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere(function (Builder $sub) use ($user) {
                        $sub->where('contractable_type', get_class($user))
                            ->where('contractable_id', $user->id);
                    });
            })
            ->whereIn('status', ['active', 'pending_signature', 'signed'])
            ->latest('id');
    }

    public function openContract(int $contractId): void
    {
        $this->errorMessage = null;
        $this->successMessage = null;
        $this->agreeTerms = false;

        $query = $this->scopedContractsQuery();
        $exists = $query ? (clone $query)->where('id', $contractId)->exists() : false;

        if (! $exists) {
            $this->errorMessage = 'دسترسی به این قرارداد مجاز نیست یا قرارداد یافت نشد.';
            return;
        }

        $this->viewingContractId = $contractId;
        $this->showContractModal = true;
    }

    public function closeContractModal(): void
    {
        $this->showContractModal = false;
        $this->viewingContractId = null;
        $this->agreeTerms = false;
        $this->errorMessage = null;
    }

    public function signContract(): void
    {
        $this->errorMessage = null;
        $this->successMessage = null;

        $query = $this->scopedContractsQuery();
        if (! $query || ! $this->viewingContractId) {
            $this->errorMessage = 'قرارداد معتبر یافت نشد.';
            return;
        }

        if (! $this->agreeTerms) {
            $this->errorMessage = 'لطفاً تیک مطالعه و پذیرش مفاد قرارداد را فعال کنید.';
            return;
        }

        $contract = (clone $query)
            ->where('id', $this->viewingContractId)
            ->whereIn('status', ['active', 'pending_signature'])
            ->first();

        if (! $contract) {
            $this->errorMessage = 'این قرارداد در وضعیت قابل امضا نیست.';
            return;
        }

        $meta = is_array($contract->meta) ? $contract->meta : [];
        $meta['signed_by_user_id'] = Auth::id();
        $meta['signed_ip'] = request()->ip();
        $meta['signed_user_agent'] = request()->userAgent();
        $meta['confirmed_via'] = 'user_profile';

        $contract->update([
            'status' => 'signed',
            'signed_at' => now(),
            'meta' => $meta,
        ]);

        $this->showContractModal = false;
        $this->viewingContractId = null;
        $this->agreeTerms = false;
        $this->successMessage = "قرارداد {$contract->contract_number} با موفقیت تأیید و امضا شد.";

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

        return view('contractforge::livewire.user-contracts-panel', [
            'contracts' => $contracts,
            'pendingCount' => $pendingCount,
            'viewingContract' => $viewingContract,
        ]);
    }
}

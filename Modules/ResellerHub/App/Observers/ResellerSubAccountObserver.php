<?php

namespace Modules\ResellerHub\App\Observers;

use Illuminate\Support\Facades\Log;
use Modules\ResellerHub\App\Models\ResellerSubAccount;
use Throwable;

/**
 * Bridges subaccount lifecycle events to ContractForge rules.
 *
 * Everything here is optional and fail-safe: if ContractForge is absent the
 * observer does nothing, and any failure is logged instead of breaking the
 * subaccount write. This mirrors the pattern used by
 * Modules\Booking\App\Observers\TreatmentPlanObserver.
 */
class ResellerSubAccountObserver
{
    public function created(ResellerSubAccount $subAccount): void
    {
        $this->fireContractRules($subAccount, 'created');
    }

    public function updated(ResellerSubAccount $subAccount): void
    {
        if (!$subAccount->wasChanged('status')) {
            return;
        }

        $this->fireContractRules($subAccount, 'status_changed', (string)$subAccount->getOriginal('status'));
    }

    protected function fireContractRules(ResellerSubAccount $subAccount, string $event, ?string $previousStatus = null): void
    {
        try {
            $engine = '\\Modules\\ContractForge\\Services\\ContractEngine';

            if (!class_exists($engine)) {
                return;
            }

            // The contract belongs to the reseller: use the acting user when
            // there is one, otherwise the reseller's own owner account. Never
            // let the engine pick an arbitrary user from the database.
            $ownerId = auth()->id();

            if (!$ownerId) {
                try {
                    $ownerId = (int)($subAccount->reseller?->user_id ?? 0);
                } catch (Throwable $e) {
                    $ownerId = 0;
                }
            }

            $engine::autoTrigger(
                'sub_account',
                $subAccount,
                $event,
                $previousStatus,
                $ownerId > 0 ? (int)$ownerId : null
            );
        } catch (Throwable $e) {
            Log::error('[ContractForge] Auto-trigger for sub-account failed: ' . $e->getMessage());
        }
    }
}

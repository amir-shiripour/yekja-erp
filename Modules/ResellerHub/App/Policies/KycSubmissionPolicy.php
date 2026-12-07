<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Policies;

use App\Models\User;
use Modules\ResellerHub\App\Models\ResellerKycSubmission;

class KycSubmissionPolicy
{
    public function viewDocument(User $user, ResellerKycSubmission $submission): bool
    {
        if (method_exists($user, 'hasRole') && $user->hasRole('super-admin')) {
            return true;
        }

        // SEC-03: Only the submitter or tenant admin of the same tenant (never regular staff)
        if ((int)($user->tenant_id ?? 0) === (int)$submission->tenant_id) {
            if ((int)$user->id === (int)$submission->user_id) {
                return true;
            }
            if (method_exists($user, 'hasRole') && $user->hasRole('admin')) {
                return true;
            }
        }

        // Parent reseller who owns this tenant
        $resellerId = $user->reseller?->id;
        if ($resellerId && (int)$resellerId === (int)$submission->reseller_id) {
            return true;
        }

        return false;
    }

    public function review(User $user, ResellerKycSubmission $submission): bool
    {
        if (method_exists($user, 'hasRole') && $user->hasRole('super-admin')) {
            return true;
        }

        $resellerId = $user->reseller?->id;
        return $resellerId !== null && (int)$resellerId === (int)$submission->reseller_id;
    }
}

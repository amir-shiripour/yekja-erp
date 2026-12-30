<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CustomUserField;
use App\Tenancy\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\ResellerHub\App\Enums\KycCapability;
use Modules\ResellerHub\App\Models\ResellerKycSubmission;
use Modules\ResellerHub\App\Services\Kyc\KycGateService;
use Modules\ResellerHub\App\Services\Kyc\KycWorkflowService;

class TenantKycController extends Controller
{
    public function __construct(
        protected TenantManager $tenantManager,
        protected KycGateService $kycGate,
        protected KycWorkflowService $workflow,
    ) {}

    public function index(): RedirectResponse
    {
        $tenant = $this->tenantManager->getTenant();
        abort_unless($tenant !== null, 403, 'این بخش فقط در کانتکست سامانه مستاجر در دسترس است.');

        return redirect()->route('profile.show', ['active_tab' => 'kyc']);
    }

    public function submit(Request $request, int $tier): RedirectResponse
    {
        $tenant = $this->tenantManager->getTenant();
        abort_unless($tenant !== null && $tenant->isActive(), 403, 'دسترسی غیرمجاز.');
        abort_if($tier <= 0 || $tier > 20, 422, 'مرحله احراز هویت نامعتبر است.');

        // SEC-03: Only tenant owner, tenant admin, super-admin, or authorized manager may submit KYC
        $user = auth()->user();
        $isOwner = (int) ($tenant->subAccount?->user_id ?? 0) === (int) $user->id;
        $isAuthorized = $isOwner
            || (method_exists($user, 'hasRole') && ($user->hasRole('admin') || $user->hasRole('super-admin')))
            || $user->can('settings.payment.manage');
        abort_unless($isAuthorized, 403, 'فقط مدیر یا مالک سامانه مجاز به ثبت اطلاعات احراز هویت است.');

        $submission = $this->workflow->submit(
            tenant: $tenant,
            actor: auth()->user(),
            tier: $tier,
            input: (array) $request->input('kycForm', []),
            uploadedFiles: (array) $request->file('kycFiles', []),
        );

        $msg = $submission->isApproved()
            ? 'اطلاعات شما با موفقیت ثبت و به‌صورت خودکار تایید شد.'
            : 'مدارک شما با موفقیت ثبت شد و در صف بررسی مدیر قرار گرفت.';

        // sent from the setup tour: go back to it
        if ($request->boolean('from_tour')) {
            return redirect()->to($this->tenantManager->getTenantUrl($tenant, 'user/dashboard'))->with('success', $msg);
        }

        return redirect()->route('profile.show', ['active_tab' => 'kyc'])->with('success', $msg);
    }
}

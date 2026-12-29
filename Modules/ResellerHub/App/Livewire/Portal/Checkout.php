<?php

namespace Modules\ResellerHub\App\Livewire\Portal;

use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Modules\ResellerHub\App\Jobs\ProvisionTenantJob;
use Modules\ResellerHub\App\Models\ResellerPackage;
use Modules\ResellerHub\App\Models\Reseller;
use Modules\ResellerHub\App\Models\ResellerSetting;
use Modules\ResellerHub\App\Services\Portal\CheckoutPricingService;
use Modules\ResellerHub\App\Services\Pricing\PriceRoundingService;
use Modules\ResellerHub\App\Services\Payment\GatewayAmountResolver;
use Modules\ResellerHub\App\Services\Payment\PaymentReturnTokenService;
use Modules\ResellerHub\App\Services\ResellerBillingService;
use Modules\ResellerHub\App\Helpers\ResellerHelper;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PaymentService;
use App\Tenancy\TenantRoleBoundary;
use Modules\ResellerHub\App\Enums\InvoiceType;
use Modules\ResellerHub\App\Enums\InvoiceStatus;
use Modules\ResellerHub\App\Models\ResellerSubAccount;
use Modules\ResellerHub\App\Services\Onboarding\OnboardingStateService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Modules\ResellerHub\App\Http\Requests\PortalCheckoutRequest;
use Modules\ResellerHub\App\Services\Checkout\PendingCheckoutService;
use App\Auth\OtpService;
use App\Auth\PostAuthRedirector;
use App\Auth\RegistrationSettings;
use App\Auth\SignupService;
use App\Support\MobileNumber;
use App\Tenancy\TenantManager;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

#[Layout('layouts.guest')]
class Checkout extends Component
{
    use WithFileUploads;

    /** OTP codes are bound to this flow; auth-page codes use their own. */
    private const OTP_CONTEXT = 'checkout_signup';

    public $step = 1;

    // Step 1: Guest identity gate (mobile → OTP code → new-user name).
    public string $identityStage = 'mobile'; // mobile | code | name
    public string $mobile = '';
    public string $name = '';
    public bool $mobileExists = false;
    public string $otpCode = '';
    public ?string $otpDevHint = null;
    public int $otpResendIn = 0;
    public int $otpSentCount = 0;
    public int $otpCodeLength = 6;

    // Step 1: Package Selection
    #[Url(as: 'reseller')]
    public $resellerId = null;

    #[Url(as: 'package')]
    public $selectedPackageId = null;

    #[Url(as: 'period')]
    public $billingPeriod = 'monthly_price';

    public bool $showPackageSelector = false;

    // Step 1: Domain Selection
    public string $subdomain = '';
    public string $domainError = '';
    public string $domainSuccess = '';

    // Step 1: White-Label Branding
    public string $whiteLabelType = 'default'; // 'default' or 'custom'
    public string $brandTitle = '';
    public string $brandPrimaryColor = '#4f46e5';
    public string $brandFooterText = '';
    public string $supportPhone = '';
    public string $supportEmail = '';
    public $brandLogo = null;
    public $brandFavicon = null;

    // Step 1: Payment Gateway Selection
    public string $selectedGateway = '';

    public function mount()
    {
        $this->selectedGateway = ResellerHelper::getDefaultGateway();
        $user = Auth::user();
        if ($user && $user->tenant_id) {
            return redirect()->route('user.dashboard');
        }

        if (request()->has('reseller')) {
            $this->resellerId = (int)request()->query('reseller');
        }

        if (request()->has('package')) {
            $this->selectedPackageId = (int)request()->query('package');
        }

        if (request()->has('period')) {
            $this->billingPeriod = request()->query('period');
        }

        // Restore the checkout form after a guest signed in to pay.
        if ($user && is_array($draft = session()->pull('auth.checkout_draft'))) {
            if (!empty($draft['selectedPackageId'])) {
                $this->selectedPackageId = (int) $draft['selectedPackageId'];
            }
            if (!empty($draft['billingPeriod'])) {
                $this->billingPeriod = (string) $draft['billingPeriod'];
            }
            if (!empty($draft['subdomain'])) {
                $this->subdomain = (string) $draft['subdomain'];
            }
            if (!empty($draft['whiteLabelType'])) {
                $this->whiteLabelType = in_array($draft['whiteLabelType'], ['default', 'custom'], true) ? $draft['whiteLabelType'] : 'default';
            }
            $this->brandTitle = (string) ($draft['brandTitle'] ?? $this->brandTitle);
            $this->brandPrimaryColor = (string) ($draft['brandPrimaryColor'] ?? $this->brandPrimaryColor);
            $this->brandFooterText = (string) ($draft['brandFooterText'] ?? $this->brandFooterText);
            $this->supportPhone = (string) ($draft['supportPhone'] ?? $this->supportPhone);
            $this->supportEmail = (string) ($draft['supportEmail'] ?? $this->supportEmail);
        }

        // Onboarding always ships with the reseller's default branding; the
        // custom white-label step is no longer part of this checkout.
        $this->whiteLabelType = 'default';

        $reseller = $this->resolveReseller();
        if ($reseller) {
            $defaultColor = ResellerSetting::get($reseller->id, 'brand_primary_color', '#4f46e5');
            $this->brandPrimaryColor = $defaultColor ?: '#4f46e5';
        }

        // If package is already specified and exists for this reseller, keep selector collapsed
        $packageExistsQuery = ResellerPackage::active();
        if ($reseller) {
            $packageExistsQuery->where('reseller_id', $reseller->id);
        }
        $existingPkg = $this->selectedPackageId ? (clone $packageExistsQuery)->find($this->selectedPackageId) : null;

        if ($existingPkg) {
            $this->showPackageSelector = false;
            if (!$existingPkg->isFree() && (empty($this->billingPeriod) || !$existingPkg->isPeriodActive($this->billingPeriod))) {
                $active = $existingPkg->getActivePeriods();
                if (!empty($active)) {
                    $this->billingPeriod = $active[0];
                }
            }
        } else {
            // Check if reseller configured an active default package for direct registration
            $defaultPkg = $reseller ? ResellerSetting::getDefaultRegistrationPackage($reseller->id) : null;
            if ($defaultPkg) {
                $this->selectedPackageId = $defaultPkg->id;
                $this->showPackageSelector = false;
            } else {
                // Fallback: pre-select first package of this reseller and open the selector
                $firstQuery = ResellerPackage::active();
                if ($reseller) {
                    $firstQuery->where('reseller_id', $reseller->id);
                }
                $first = $firstQuery->orderBy('monthly_price')->first();
                if ($first) {
                    $this->selectedPackageId = $first->id;
                }
                $this->showPackageSelector = true;
            }
        }

        // A signed-in buyer with a chosen package goes straight to the invoice.
        // Guests start with the shared identity gate (mobile → name).
        if ($user && !$user->tenant_id) {
            $this->name = $user->name ?? $this->name;
            $this->mobile = MobileNumber::normalize($user->mobile) ?: $this->mobile;
            if ($this->selectedPackageId && !$this->showPackageSelector) {
                $this->ensureSubdomain();
                $this->step = 2;
            }
        } else {
            $this->step = 1;
            $this->identityStage = 'mobile';
            $this->otpCodeLength = app(OtpService::class)->codeLength();
        }
    }

    public function updatedMobile(): void
    {
        $this->mobileExists = false;
        $this->resetErrorBag('mobile');
    }

    public function editMobile(): void
    {
        if (Auth::check()) {
            return;
        }

        $this->identityStage = 'mobile';
        $this->mobileExists = false;
        $this->name = '';
        $this->otpCode = '';
        $this->otpDevHint = null;
        $this->otpResendIn = 0;
        $this->resetErrorBag();
    }

    /**
     * First half of the shared checkout identity gate: claim a mobile number.
     * Existing accounts are sent to the login page instead of being duplicated.
     */
    public function submitMobile(): void
    {
        $this->resetErrorBag(['mobile', 'identity']);
        $this->mobileExists = false;

        if (Auth::check()) {
            $this->advanceToPayment();
            return;
        }

        if ($this->identityRateLimited('mobile')) {
            return;
        }

        $mobile = MobileNumber::normalize(trim($this->mobile));

        if (!MobileNumber::isMobile($mobile)) {
            $this->addError('mobile', 'شماره موبایل معتبر نیست.');
            return;
        }

        $this->mobile = $mobile;

        if (PostAuthRedirector::findUserByMobile($mobile)) {
            $this->mobileExists = true;
            $this->addError('mobile', 'با این شماره تلفن قبلا سامانه ساخته شده است. لطفاً وارد حساب کاربری خود شوید.');
            return;
        }

        // A number already proven on the shared auth page (same session
        // marker UnifiedAuth writes) does not need a second code here.
        if ($this->mobileVerificationValid($mobile)) {
            $this->identityStage = 'name';
            $this->resetErrorBag('mobile');
            return;
        }

        $result = app(OtpService::class)->send($mobile, self::OTP_CONTEXT);

        if (!$result['ok']) {
            $this->addError('mobile', $result['message']);
            $this->otpResendIn = (int) ($result['retry_after'] ?? 0);
            return;
        }

        $this->otpDevHint = $result['dev_hint'] ?? null;
        $this->otpResendIn = (int) ($result['retry_after'] ?? 0);
        $this->otpSentCount++;
        $this->identityStage = 'code';
        $this->resetErrorBag('mobile');
    }

    /**
     * Second half of the identity gate: the SMS code proves ownership of the
     * number before a name is even asked for.
     */
    public function submitOtp(): void
    {
        $this->resetErrorBag(['otpCode', 'identity']);

        if (Auth::check()) {
            $this->advanceToPayment();
            return;
        }

        $mobile = MobileNumber::normalize(trim($this->mobile));
        $result = app(OtpService::class)->verify($mobile, $this->otpCode, self::OTP_CONTEXT);

        if (!$result['ok']) {
            $this->addError('otpCode', $result['message']);
            $this->otpCode = '';
            return;
        }

        // Same session contract UnifiedAuth uses, so a number verified on
        // either page carries over within the verification window.
        session([
            'auth.verified_mobile' => $mobile,
            'auth.verified_at' => now()->timestamp,
        ]);

        $this->otpCode = '';
        $this->identityStage = 'name';
        $this->resetErrorBag();
    }

    public function resendOtp(): void
    {
        $this->resetErrorBag(['mobile', 'otpCode', 'identity']);

        $result = app(OtpService::class)->send($this->mobile, self::OTP_CONTEXT);

        if (!$result['ok']) {
            $this->addError('otpCode', $result['message']);
            $this->otpResendIn = (int) ($result['retry_after'] ?? 0);
            return;
        }

        $this->otpDevHint = $result['dev_hint'] ?? null;
        $this->otpResendIn = (int) ($result['retry_after'] ?? 0);
        $this->otpSentCount++;
    }

    /**
     * Whether the session already holds a live mobile verification for this
     * exact number — written by OtpService consumers on this or the shared
     * auth page.
     */
    protected function mobileVerificationValid(string $mobile): bool
    {
        $verified = (string) session('auth.verified_mobile', '');
        $verifiedAt = (int) session('auth.verified_at', 0);

        return $verified !== ''
            && $verified === $mobile
            && (time() - $verifiedAt) <= app(OtpService::class)->verificationWindowSeconds();
    }

    protected function forgetMobileVerification(): void
    {
        session()->forget(['auth.verified_mobile', 'auth.verified_at']);
    }

    /**
     * Second half of the identity gate: create and sign in the central account
     * with the same SignupService the unified login flow uses.
     */
    public function submitProfile(): void
    {
        $this->resetErrorBag(['name', 'identity', 'mobile']);

        if (Auth::check()) {
            $this->advanceToPayment();
            return;
        }

        $mobile = MobileNumber::normalize(trim($this->mobile));
        $name = trim($this->name);

        if (!MobileNumber::isMobile($mobile)) {
            $this->identityStage = 'mobile';
            $this->addError('mobile', 'شماره موبایل معتبر نیست.');
            return;
        }

        // The account may only be created for a number proven by OTP within
        // the verification window — never on the strength of typed input.
        if (!$this->mobileVerificationValid($mobile)) {
            $this->forgetMobileVerification();
            $this->identityStage = 'mobile';
            $this->addError('identity', 'تایید شماره موبایل الزامی است. لطفاً کد تایید را دریافت و وارد کنید.');
            return;
        }

        if ($this->identityRateLimited('profile')) {
            return;
        }

        $nameValidator = Validator::make(
            ['name' => $name],
            ['name' => ['required', 'string', 'min:3', 'max:100']],
            [
                'name.required' => 'نام و نام خانوادگی خود را وارد کنید.',
                'name.min' => 'نام باید حداقل ۳ حرف باشد.',
            ]
        );

        if ($nameValidator->fails()) {
            $this->addError('name', $nameValidator->errors()->first('name'));
            return;
        }

        $this->mobile = $mobile;

        if (PostAuthRedirector::findUserByMobile($mobile)) {
            $this->forgetMobileVerification();
            $this->identityStage = 'mobile';
            $this->mobileExists = true;
            $this->addError('mobile', 'با این شماره تلفن قبلا سامانه ساخته شده است. لطفاً وارد حساب کاربری خود شوید.');
            return;
        }

        $settings = app(RegistrationSettings::class);
        $signup = app(SignupService::class);
        $directWorkspace = $settings->directWorkspaceEnabled() && $signup->workspaceAvailable();
        $role = $directWorkspace ? null : $settings->resolvePublicRole('');

        if (!$directWorkspace && !$role) {
            $this->addError('identity', 'ثبت‌نام در حال حاضر غیرفعال است.');
            return;
        }

        try {
            $user = $signup->createMobileAccount($name, $mobile, $role);
        } catch (Throwable $e) {
            Log::error('[Checkout] Account creation failed: ' . $e->getMessage(), [
                'mobile' => MobileNumber::mask($mobile),
            ]);
            $this->addError('identity', 'ساخت حساب ناموفق بود. لطفاً چند لحظه بعد دوباره تلاش کنید.');
            return;
        }

        $this->name = $name;

        // Checkout-created accounts hold an unverified mobile: keep the
        // session short-lived instead of issuing a host-wide remember cookie.
        Auth::login($user);
        session()->regenerate();
        $this->forgetMobileVerification();
        session([
            'login_method' => 'mobile',
            'auth_via_mobile' => true,
            'auth_login_method' => 'mobile',
        ]);

        $this->advanceToPayment();
    }

    protected function identityRateLimited(string $action): bool
    {
        $key = 'checkout-identity:' . $action . ':' . (request()?->ip() ?? 'cli');

        if (RateLimiter::tooManyAttempts($key, 30)) {
            $this->addError($action === 'mobile' ? 'mobile' : 'identity', 'تعداد تلاش بیش از حد مجاز است. لطفاً کمی بعد دوباره تلاش کنید.');
            return true;
        }

        RateLimiter::hit($key, 60);

        return false;
    }

    protected function ensureSubdomain(): void
    {
        $current = strtolower(trim($this->subdomain));

        if ($current !== ''
            && preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $current)
            && !$this->subdomainIsTaken()) {
            return;
        }

        $user = Auth::user();
        $reseller = $this->resolveReseller();

        $this->subdomain = ResellerHelper::generateTenantSubdomain(
            $reseller?->id,
            $user?->mobile ?? $this->mobile,
            $user?->name ?? $this->name
        );
        $this->domainError = '';
        $this->domainSuccess = '';
    }

    protected function advanceToPayment(): void
    {
        $this->step = 1;
        $this->resetErrorBag(['package']);

        if (!Auth::check()) {
            return;
        }

        $user = Auth::user();
        if (!$this->saveBuyerProfile($user)) {
            return;
        }

        if (!$this->selectedPackageId) {
            $this->showPackageSelector = true;
            return;
        }

        $reseller = $this->resolveReseller();
        $packageValidator = Validator::make(
            ['selectedPackageId' => $this->selectedPackageId],
            PortalCheckoutRequest::packageRules($reseller?->id),
            PortalCheckoutRequest::packageMessages()
        );

        if ($packageValidator->fails()) {
            $this->showPackageSelector = true;
            $this->addError('package', $packageValidator->errors()->first('selectedPackageId'));
            return;
        }

        $this->showPackageSelector = false;
        $this->ensureSubdomain();
        $this->step = 2;
    }

    /**
     * Persist buyer identity edits made on the package step. The mobile
     * keeps the canonical 09… form and stays unique across central accounts;
     * a blank mobile keeps the existing one.
     */
    protected function saveBuyerProfile(User $user): bool
    {
        $name = trim($this->name);
        $mobile = MobileNumber::normalize(trim($this->mobile));

        $validator = Validator::make(
            ['name' => $name],
            ['name' => ['required', 'string', 'min:3', 'max:100']],
            [
                'name.required' => 'نام و نام خانوادگی خود را وارد کنید.',
                'name.min' => 'نام باید حداقل ۳ حرف باشد.',
                'name.max' => 'نام نمی‌تواند بیشتر از ۱۰۰ حرف باشد.',
            ]
        );

        $valid = !$validator->fails();
        if (!$valid) {
            foreach ($validator->errors()->messages() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        }

        if ($mobile !== '') {
            $unchanged = $mobile === MobileNumber::normalize($user->mobile);
            if (!MobileNumber::isMobile($mobile)) {
                $this->addError('mobile', 'شماره موبایل معتبر نیست.');
                $valid = false;
            } elseif (!$unchanged) {
                $existing = PostAuthRedirector::findUserByMobile($mobile);
                if ($existing && (int) $existing->id !== (int) $user->id) {
                    $this->addError('mobile', 'این شماره موبایل متعلق به حساب کاربری دیگری است.');
                    $valid = false;
                }
            }
        }

        if (!$valid) {
            return false;
        }

        $user->name = $name;
        if ($mobile !== '') {
            $user->mobile = $mobile;
        }
        $user->save();

        $this->name = $name;
        $this->mobile = $mobile;

        return true;
    }

    public function setWhiteLabelType(string $type): void
    {
        $this->whiteLabelType = in_array($type, ['default', 'custom'], true) ? $type : 'default';
    }

    public function setPrimaryColor(string $color): void
    {
        $color = trim($color);
        if (preg_match('/^#([a-f0-9]{6}|[a-f0-9]{3})$/i', $color)) {
            $this->brandPrimaryColor = $color;
        }
    }

    public function removeBrandLogo(): void
    {
        $this->brandLogo = null;
        $this->resetErrorBag('brandLogo');
    }

    public function removeBrandFavicon(): void
    {
        $this->brandFavicon = null;
        $this->resetErrorBag('brandFavicon');
    }

    public function resolveReseller(): ?Reseller
    {
        if ($this->resellerId) {
            $r = Reseller::find($this->resellerId);
            if ($r) return $r;
        }

        if ($this->selectedPackageId) {
            $pkg = ResellerPackage::find($this->selectedPackageId);
            if ($pkg?->reseller_id) {
                $r = Reseller::find($pkg->reseller_id);
                if ($r) {
                    $this->resellerId = $r->id;
                    return $r;
                }
            }
        }

        return null;
    }

    public function getWhiteLabelFee(int $months): array
    {
        return app(CheckoutPricingService::class)
            ->getWhiteLabelFee($this->resolveReseller(), 'default', $months);
    }

    public function isRegistrationWithoutPaymentAllowed(): bool
    {
        if (!$this->selectedPackageId) {
            return false;
        }

        $package = ResellerPackage::find($this->selectedPackageId);
        if (!$package || !$package->isFree()) {
            return false;
        }

        // "Free" must mean the whole checkout is free, not just the base price.
        // Setup fees and white-label fees are part of what the customer owes.
        return $this->calculatePayableTotal($package, $this->resolveMonths()) <= 0;
    }

    /**
     * Server-side mirror of the values shown in the UI. Livewire state is
     * client-controlled, so nothing may be trusted at submit time.
     */
    protected function assertCheckoutStateIsValid(): bool
    {
        $this->resetErrorBag();

        $reseller = $this->resolveReseller();

        $packageValidator = Validator::make(
            ['selectedPackageId' => $this->selectedPackageId],
            PortalCheckoutRequest::packageRules($reseller?->id),
            PortalCheckoutRequest::packageMessages()
        );

        if ($packageValidator->fails()) {
            $this->addError('payment', $packageValidator->errors()->first('selectedPackageId'));
            return false;
        }

        $this->ensureSubdomain();

        if (!$this->validateSubdomain()) {
            $this->addError('payment', $this->domainError);
            return false;
        }

        if ($this->subdomainIsTaken()) {
            $this->domainError = __('resellerhub::messages.errors.subdomain_taken', ['subdomain' => $this->subdomain]);
            $this->addError('payment', $this->domainError);
            return false;
        }

        return true;
    }

    /**
     * Total the customer would actually be charged for this checkout.
     */
    protected function calculatePayableTotal(ResellerPackage $package, int $months): int
    {
        $reseller = $this->resolveReseller();
        $resellerId = $reseller?->id ?? $package->reseller_id;
        $unitPrice = ResellerHelper::roundPrice($package->getFinalPriceForMonths($months), $resellerId);
        $items = $this->resolveInvoiceItems($package, $months, $unitPrice);

        $total = 0;

        foreach ($items as $item) {
            $total += max(0, (int)($item['unit_price'] ?? 0) - (int)($item['discount_amount'] ?? 0));
        }

        if ($total > 0 && $resellerId) {
            return app(PriceRoundingService::class)->round($total, $resellerId);
        }

        return $total;
    }

    public function getTotalPrice(ResellerPackage $package, int $months): int
    {
        if ($this->isRegistrationWithoutPaymentAllowed() && (int)$this->selectedPackageId === (int)$package->id) {
            return 0;
        }

        return app(CheckoutPricingService::class)
            ->getTotalPrice($package, $months, $this->resolveReseller(), $this->whiteLabelType);
    }

    public function togglePackageSelector()
    {
        $this->showPackageSelector = !$this->showPackageSelector;
    }

    public function selectPackage($id)
    {
        $this->selectedPackageId = $id;

        $package = ResellerPackage::find($id);
        if ($package && !$package->isFree() && (empty($this->billingPeriod) || !$package->isPeriodActive($this->billingPeriod))) {
            $active = $package->getActivePeriods();
            if (!empty($active)) {
                $this->billingPeriod = $active[0];
            }
        }
        $this->showPackageSelector = false;
    }

    public function updatedSubdomain()
    {
        $this->validateSubdomain();
    }

    public function validateSubdomain(): bool
    {
        $this->subdomain = strtolower(trim($this->subdomain));
        $this->domainError = '';
        $this->domainSuccess = '';

        $reusableId = null;
        $user = Auth::user();
        if ($user) {
            $reusable = app(PendingCheckoutService::class)
                ->findReusable($user, (int)$this->resolveReseller()?->id);
            $reusableId = $reusable?->id;
        }

        $validator = Validator::make(
            ['subdomain' => $this->subdomain],
            PortalCheckoutRequest::subdomainRules($reusableId),
            PortalCheckoutRequest::subdomainMessages()
        );

        if ($validator->fails()) {
            $this->domainError = $validator->errors()->first('subdomain');
            return false;
        }

        $this->domainSuccess = 'زیردامنه آزاد و آماده استفاده است.';
        return true;
    }

    protected function subdomainIsTaken(): bool
    {
        $query = Tenant::query()->where('subdomain', $this->subdomain);

        $user = Auth::user();
        if ($user) {
            $reusable = app(PendingCheckoutService::class)
                ->findReusable($user, (int)$this->resolveReseller()?->id);

            if ($reusable) {
                $query->whereKeyNot($reusable->id);
            }
        }

        return $query->exists();
    }

    public function nextStep()
    {
        $this->resetErrorBag();

        if (!Auth::check()) {
            match ($this->identityStage) {
                'name' => $this->submitProfile(),
                'code' => $this->submitOtp(),
                default => $this->submitMobile(),
            };

            return;
        }

        $this->advanceToPayment();
    }

    protected function resolveMonths(): int
    {
        $package = $this->selectedPackageId ? ResellerPackage::find($this->selectedPackageId) : null;

        // One-time and free packages have no billing period: lifetime licence.
        if ($package && !$package->getPriceTypeEnum()->hasRenewal()) {
            return 0;
        }

        return ResellerPackage::resolveMonthFromPeriodKey($this->billingPeriod);
    }

    /**
     * Same default-branding payload as WorkspaceRegistrationService: every
     * self-service checkout starts with the reseller's default identity.
     */
    protected function resolveBranding($reseller, $user): array
    {
        $defaultColor = $reseller ? ResellerSetting::get($reseller->id, 'brand_primary_color', '#4f46e5') : '#4f46e5';

        return [
            'is_custom' => false,
            'brand_title' => $reseller?->brand_title ?: ($user->name ?: $this->subdomain),
            'brand_primary_color' => $defaultColor ?: '#4f46e5',
            'brand_logo' => $reseller?->brand_logo,
            'brand_favicon' => $reseller?->brand_favicon,
            'brand_footer_text' => $reseller?->brand_footer_text,
            'support_phone' => $reseller?->support_phone,
            'support_email' => $reseller?->support_email,
        ];
    }

    protected function resolveInvoiceItems($package, int $months, int $unitPrice): array
    {
        $resellerId = $this->resolveReseller()?->id ?? $package->reseller_id;
        $rawPrice = ResellerHelper::roundPrice($package->getPriceForMonths($months), $resellerId);
        $finalPrice = ResellerHelper::roundPrice($package->getFinalPriceForMonths($months), $resellerId);
        $hasDiscount = ($package->isSubscription() ? $package->hasActiveDiscountForMonths($months) : $package->hasActiveDiscount()) && $finalPrice < $rawPrice;
        $discountAmount = $hasDiscount ? max(0, $rawPrice - $finalPrice) : 0;
        $itemUnitPrice = $hasDiscount ? $rawPrice : ResellerHelper::roundPrice($unitPrice, $resellerId);

        $durationLabel = $months > 0 ? "{$months} ماهه" : 'مادام‌العمر';

        $items = [
            [
                'item_type' => 'package',
                'item_id' => 'package_' . $package->id,
                'title' => "خرید پکیج {$package->name} - {$durationLabel}" . ($hasDiscount ? ' (با تخفیف ویژه)' : ''),
                'description' => "راه‌اندازی و تخصیص سامانه مدیریت مشتریان",
                'duration_months' => $months,
                'quantity' => 1,
                'unit_price' => $itemUnitPrice,
                'discount_amount' => $discountAmount,
                'tax_rate' => 0,
            ]
        ];

        $packageSetupFee = $package->getFinalSetupFeeAttribute();
        if ($packageSetupFee > 0) {
            $items[] = [
                'item_type' => 'setup_fee',
                'item_id' => 'package_' . $package->id . '_setup',
                'title' => "هزینه راه‌اندازی اولیه پکیج «{$package->name}»",
                'description' => 'هزینه راه‌اندازی و کانفیگ اولیه سامانه',
                'duration_months' => 0,
                'quantity' => 1,
                'unit_price' => $packageSetupFee,
                'discount_amount' => 0,
                'tax_rate' => 0,
            ];
        }

        $wlFee = $this->getWhiteLabelFee($months);
        if ($wlFee['recurring'] > 0) {
            $brandLabel = !empty($this->brandTitle) ? $this->brandTitle : 'سفارشی';
            $items[] = [
                'item_type' => 'white_label',
                'item_id' => 'white_label',
                'title' => "برندینگ اختصاصی وایت‌لیبل ({$brandLabel})",
                'description' => "لایسنس و پیکربندی برندینگ و تم سازمانی اختصاصی برای دوره {$months} ماهه",
                'duration_months' => $months,
                'quantity' => 1,
                'unit_price' => $wlFee['recurring'],
                'discount_amount' => 0,
                'tax_rate' => 0,
            ];
        }

        if ($wlFee['setup'] > 0) {
            $items[] = [
                'item_type' => 'setup_fee',
                'item_id' => 'white_label_setup',
                'title' => "هزینه راه‌اندازی و پیکربندی وایت‌لیبل",
                'description' => "هزینه اولیه پیکربندی هویت بصری، لوگو و تم اختصاصی",
                'duration_months' => 0,
                'quantity' => 1,
                'unit_price' => $wlFee['setup'],
                'discount_amount' => 0,
                'tax_rate' => 0,
            ];
        }

        return $items;
    }

    /**
     * Guests can browse the checkout; the account is needed only to pay.
     * Send them to the portal login and back here with the same selection.
     */
    protected function redirectGuestToLogin()
    {
        session(['auth.checkout_draft' => [
            'selectedPackageId' => $this->selectedPackageId,
            'billingPeriod' => $this->billingPeriod,
            'subdomain' => $this->subdomain,
            'whiteLabelType' => $this->whiteLabelType,
            'brandTitle' => $this->brandTitle,
            'brandPrimaryColor' => $this->brandPrimaryColor,
            'brandFooterText' => $this->brandFooterText,
            'supportPhone' => $this->supportPhone,
            'supportEmail' => $this->supportEmail,
        ]]);

        return redirect()->route('login', array_filter([
            'intent' => 'signup',
            'package' => $this->selectedPackageId,
            'period' => $this->billingPeriod,
        ]));
    }

    /**
     * A checkout buyer is always a central, non-platform account with no
     * workspace yet. Livewire actions can be called directly, so the rule is
     * enforced on submit, not only in mount().
     */
    protected function rejectIneligibleBuyer(User $user): mixed
    {
        if (!empty($user->tenant_id)) {
            return redirect()->route('user.dashboard');
        }

        $boundary = app(TenantRoleBoundary::class);

        if ($boundary->isPlatformStaff($user) || $boundary->hasPlatformOnlyRole($user)) {
            Log::warning('[security] Blocked platform staff from portal checkout.', [
                'user_id' => $user->id,
                'roles' => $boundary->platformRolesOn($user),
            ]);

            $this->addError('payment', __('resellerhub::messages.portal.platform_staff_cannot_purchase'));

            return false;
        }

        return true;
    }

    public function pay()
    {
        $user = Auth::user();

        if (!$user) {
            $this->step = 1;
            $this->identityStage = 'mobile';
            return null;
        }

        $eligible = $this->rejectIneligibleBuyer($user);
        if ($eligible !== true) {
            return $eligible ?: null;
        }

        if (!$this->assertCheckoutStateIsValid()) {
            return;
        }

        $reseller = $this->resolveReseller();

        if (!$reseller || !$reseller->isActive()) {
            $this->addError('payment', __('resellerhub::messages.portal.reseller_unavailable'));
            return;
        }

        $package = ResellerPackage::where('reseller_id', $reseller->id)
            ->where('is_active', true)
            ->find($this->selectedPackageId);

        if (!$package) {
            $this->addError('payment', __('resellerhub::messages.portal.invalid_package'));
            return;
        }

        // If package is free or eligible for default package free registration, proceed directly
        if ($this->isRegistrationWithoutPaymentAllowed()) {
            return $this->registerFree();
        }

        $months = $this->resolveMonths();

        // Gateway determination
        $gateway = $this->selectedGateway ?: ResellerHelper::getDefaultGateway();
        if (!ResellerHelper::isGatewayActive($gateway)) {
            $gateway = ResellerHelper::getDefaultGateway();
        }

        if (!$gateway || !ResellerHelper::isGatewayActive($gateway)) {
            $this->addError('payment', __('resellerhub::messages.portal.no_gateway_available'));
            return;
        }

        $this->selectedGateway = $gateway;

        $invoice = null;

        try {
            $invoice = DB::transaction(function () use ($user, $reseller, $package, $months, $gateway) {
                // 1. Find or Create SubAccount for Reseller
                $subAccount = ResellerSubAccount::firstOrCreate(
                    [
                        'reseller_id' => $reseller->id,
                        'mobile' => $user->mobile,
                    ],
                    [
                        'name' => $user->name ?: $user->mobile,
                        'email' => $user->email,
                        'user_id' => $user->id,
                        'company_name' => $user->name ?: $user->mobile,
                        'status' => ResellerSubAccount::STATUS_ACTIVE,
                        'limits' => $package->limits ?? null,
                        'settings' => [
                            'source' => 'portal_purchase',
                            'source_label' => 'خرید آنلاین از سایت',
                            'package_id' => $package->id,
                            'package_name' => $package->name,
                            'billing_period' => $this->billingPeriod,
                            'acquired_at' => now()->toIso8601String(),
                        ],
                    ]
                );

                // 2. Resolve Branding & Reusable Pending Tenant
                $pending = app(PendingCheckoutService::class);
                $tenant = $pending->findReusable($user, (int)$reseller->id);

                $branding = $this->resolveBranding($reseller, $user);
                $tenantName = ($this->whiteLabelType === 'custom' && !empty($this->brandTitle))
                    ? trim($this->brandTitle)
                    : ($user->name ?: $user->mobile);

                $attributes = [
                    'reseller_id' => $reseller->id,
                    'package_id' => $package->id,
                    'sub_account_id' => $subAccount->id,
                    'name' => $tenantName,
                    'subdomain' => $this->subdomain,
                    'custom_domain' => null,
                    'branding' => $branding,
                    'settings' => array_merge(
                        is_array($tenant?->settings) ? $tenant->settings : [],
                        ['source' => 'online_purchase']
                    ),
                ];

                if ($tenant) {
                    $pending->releaseOpenInvoices($tenant);          // I6: یک فاکتور باز در هر لحظه
                    $tenant = $pending->markPending($tenant, $attributes);
                } else {
                    $tenant = $pending->markPending(new Tenant(), $attributes);
                }

                // لینک sub-account: فقط اگر به تننت مرده/درانتظار اشاره میکند
                $current = $subAccount->tenant_id ? Tenant::withTrashed()->find($subAccount->tenant_id) : null;
                if (!$current || $current->trashed() || $current->isPendingPayment()) {
                    $subAccount->update(['tenant_id' => $tenant->id]);
                }

                // Auto-complete initial profile step since user registered with name and verified mobile
                try {
                    app(OnboardingStateService::class)->markCompleted($tenant->id, 'complete_profile', [
                        'source' => 'online_registration',
                        'user_id' => $user->id,
                    ]);
                } catch (Throwable) {
                }

                // 3. Generate Invoice
                $unitPrice = ResellerHelper::roundPrice($package->getFinalPriceForMonths($months), $reseller->id);
                $items = $this->resolveInvoiceItems($package, $months, $unitPrice);

                $billingService = app(ResellerBillingService::class);
                return $billingService->createInvoice($reseller, [
                    'tenant_id' => $tenant->id,
                    'package_id' => $package->id,
                    'type' => InvoiceType::OFFICIAL->value,
                    'status' => InvoiceStatus::UNPAID->value,
                    'sub_account_name' => $user->name ?: $user->mobile,
                    'sub_account_mobile' => $user->mobile,
                    'sub_account_email' => $user->email ?? '',
                    'meta' => [
                        'source' => 'portal_purchase',
                        'source_label' => 'خرید آنلاین از سایت',
                        'buyer_user_id' => $user->id,
                        'package_id' => $package->id,
                        'package_name' => $package->name,
                        'billing_period' => $this->billingPeriod,
                        'domain_type' => 'subdomain',
                        'subdomain' => $this->subdomain,
                        'white_label_type' => $this->whiteLabelType,
                        'brand_title' => $branding['brand_title'] ?? null,
                        'gateway' => $gateway,
                        'gateway_name' => ResellerHelper::getGatewayName($gateway),
                    ],
                    'items' => $items,
                ], $user);
            }, 3);
        } catch (Throwable $e) {
            Log::error('[Checkout] Failed to create checkout order: ' . $e->getMessage(), [
                'reseller_id' => $reseller->id,
                'package_id' => $package->id,
                'user_id' => $user->id,
            ]);

            $this->addError('payment', __('resellerhub::messages.portal.unexpected_error'));
            return;
        }

        // 4. Connect to Selected Payment Gateway
        try {
            $paymentService = new PaymentService($gateway);
            $returnToken = app(PaymentReturnTokenService::class)->issue($invoice, $user);
            $verifyUrl = route('portal.checkout.verify', [
                'invoice' => $invoice->id,
                'gateway' => $gateway,
                'return_token' => $returnToken,
            ]);

            $result = $paymentService->requestPayment(
                (float)app(GatewayAmountResolver::class)->forInvoice($invoice)['amount'],
                "سفارش شماره {$invoice->invoice_number}",
                $user->email ?? '',
                $user->mobile,
                $verifyUrl
            );
        } catch (Throwable $e) {
            Log::error('[Checkout] Gateway initiation failed: ' . $e->getMessage(), [
                'invoice_id' => $invoice->id,
                'gateway' => $gateway,
            ]);

            $this->addError('payment', __('resellerhub::messages.portal.gateway_server_error'));
            return;
        }

        if (!empty($result['success']) && !empty($result['payment_url'])) {
            // Persist the initiation authority/order id so the callback can be matched
            // to this exact payment attempt (same contract as the booking gateway).
            try {
                $meta = is_array($invoice->meta) ? $invoice->meta : [];
                $meta['gateway'] = $gateway;
                $meta['gateway_authority'] = (string) ($result['authority'] ?? '');
                if (!empty($result['order_id'])) {
                    $meta['gateway_order_id'] = (string) $result['order_id'];
                }
                $invoice->forceFill(['meta' => $meta])->save();
            } catch (Throwable $metaException) {
                Log::warning('[Checkout] Could not persist gateway authority: ' . $metaException->getMessage(), [
                    'invoice_id' => $invoice->id,
                ]);
            }

            Log::info(json_encode([
                'checkout_id' => $invoice->meta['checkout_id'] ?? $invoice->invoice_number,
                'invoice_id' => $invoice->id,
                'tenant_id' => $invoice->tenant_id,
                'stage' => 'pay_initiated',
            ], JSON_UNESCAPED_UNICODE));

            return redirect()->away($result['payment_url']);
        }

        $gatewayLabel = ResellerHelper::getGatewayName($gateway);
        $this->addError('payment', 'خطا در ارتباط با درگاه پرداخت (' . $gatewayLabel . '): ' . ($result['message'] ?? 'ناشناخته'));
    }

    public function selectGateway(string $gateway): void
    {
        if (ResellerHelper::isGatewayActive($gateway)) {
            $this->selectedGateway = $gateway;
        }
    }

    public function registerFree()
    {
        $user = Auth::user();

        if (!$user) {
            $this->step = 1;
            $this->identityStage = 'mobile';
            return null;
        }

        $eligible = $this->rejectIneligibleBuyer($user);
        if ($eligible !== true) {
            return $eligible ?: null;
        }

        if (!$this->assertCheckoutStateIsValid()) {
            return;
        }

        $reseller = $this->resolveReseller();

        if (!$reseller || !$reseller->isActive()) {
            $this->addError('payment', __('resellerhub::messages.portal.reseller_unavailable'));
            return;
        }

        $package = ResellerPackage::where('reseller_id', $reseller->id)
            ->where('is_active', true)
            ->find($this->selectedPackageId);

        if (!$package) {
            $this->addError('payment', __('resellerhub::messages.portal.invalid_package'));
            return;
        }

        // Enterprise Security Guard: Strictly verify registration without payment is allowed!
        if (!$this->isRegistrationWithoutPaymentAllowed()) {
            $this->addError('payment', __('resellerhub::messages.portal.payment_required'));
            return;
        }

        $months = $this->resolveMonths();

        $tenant = null;

        try {
            $tenant = DB::transaction(function () use ($user, $reseller, $package, $months) {
                $subAccount = ResellerSubAccount::firstOrCreate(
                    [
                        'reseller_id' => $reseller->id,
                        'mobile' => $user->mobile,
                    ],
                    [
                        'name' => $user->name ?: $user->mobile,
                        'email' => $user->email,
                        'user_id' => $user->id,
                        'company_name' => $user->name ?: $user->mobile,
                        'status' => ResellerSubAccount::STATUS_ACTIVE,
                        'limits' => $package->limits ?? null,
                        'settings' => [
                            'source' => 'portal_free_registration',
                            'source_label' => 'ثبت‌نام مستقیم و رایگان از سایت',
                            'package_id' => $package->id,
                            'package_name' => $package->name,
                            'billing_period' => $this->billingPeriod,
                            'acquired_at' => now()->toIso8601String(),
                        ],
                    ]
                );

                $pending = app(PendingCheckoutService::class);
                $tenant = $pending->findReusable($user, (int)$reseller->id);

                $branding = $this->resolveBranding($reseller, $user);
                $tenantName = ($this->whiteLabelType === 'custom' && !empty($this->brandTitle))
                    ? trim($this->brandTitle)
                    : ($user->name ?: $user->mobile);

                $attributes = [
                    'reseller_id' => $reseller->id,
                    'package_id' => $package->id,
                    'sub_account_id' => $subAccount->id,
                    'name' => $tenantName,
                    'subdomain' => $this->subdomain,
                    'custom_domain' => null,
                    'branding' => $branding,
                    'settings' => array_merge(
                        is_array($tenant?->settings) ? $tenant->settings : [],
                        ['source' => 'online_free_registration']
                    ),
                ];

                if ($tenant) {
                    $pending->releaseOpenInvoices($tenant);
                    $t = $pending->markPending($tenant, $attributes);
                } else {
                    $t = $pending->markPending(new Tenant(), $attributes);
                }

                $current = $subAccount->tenant_id ? Tenant::withTrashed()->find($subAccount->tenant_id) : null;
                if (!$current || $current->trashed() || $current->isPendingPayment()) {
                    $subAccount->update(['tenant_id' => $t->id]);
                }

                // Auto-complete initial profile step
                try {
                    app(OnboardingStateService::class)->markCompleted($t->id, 'complete_profile', [
                        'source' => 'online_registration',
                        'user_id' => $user->id,
                    ]);
                } catch (Throwable) {
                }

                $items = $this->resolveInvoiceItems(
                    $package,
                    $months,
                    $package->getFinalPriceForMonths($months)
                );

                $payable = collect($items)->sum(
                    fn(array $item): int => max(0, (int)($item['unit_price'] ?? 0) - (int)($item['discount_amount'] ?? 0))
                );

                if ($payable > 0) {
                    throw new \RuntimeException('Free registration is not allowed for a payable checkout.');
                }

                $billingService = app(ResellerBillingService::class);
                $invoice = $billingService->createInvoice($reseller, [
                    'tenant_id' => $t->id,
                    'package_id' => $package->id,
                    'type' => InvoiceType::OFFICIAL->value,
                    'status' => InvoiceStatus::PAID->value,
                    'paid_at' => now(),
                    'paid_amount' => 0,
                    'payment_method' => 'free_grant',
                    'sub_account_name' => $user->name ?: $user->mobile,
                    'sub_account_mobile' => $user->mobile,
                    'sub_account_email' => $user->email ?? '',
                    'meta' => [
                        'source' => 'portal_free_registration',
                        'source_label' => 'ثبت‌نام مجاز بدون پرداخت',
                        'buyer_user_id' => $user->id,
                        'package_id' => $package->id,
                        'package_name' => $package->name,
                        'billing_period' => $this->billingPeriod,
                        'domain_type' => 'subdomain',
                        'subdomain' => $this->subdomain,
                        'white_label_type' => $this->whiteLabelType,
                        'brand_title' => $branding['brand_title'] ?? null,
                    ],
                    'items' => $items,
                ], $user);

                $billingService->convertInvoiceToOrder($invoice);

                return $t;
            }, 3);
        } catch (Throwable $e) {
            Log::error('[Checkout] Free registration failed: ' . $e->getMessage(), [
                'reseller_id' => $reseller->id,
                'package_id' => $package->id,
                'user_id' => $user->id,
            ]);

            $this->addError('payment', __('resellerhub::messages.portal.unexpected_error'));
            return;
        }

        // 4. Dispatch provisioning job and redirect to loading screen
        ProvisionTenantJob::dispatch($tenant->id);

        return redirect()->route('portal.onboarding.loading', ['tenant' => $tenant->id]);
    }

    /**
     * Backward compatibility alias for registerFree with strict payment enforcement.
     */
    public function payLater()
    {
        return $this->registerFree();
    }

    public function resolveBaseDomain(): string
    {
        return ResellerHelper::getBaseDomain();
    }

    public static function getColorPresets(): array
    {
        return ResellerHelper::getColorPresets();
    }

    public function render()
    {
        $packages = [];
        $availablePeriods = ResellerHelper::getAllAvailablePeriods();
        $defaultPeriod = 'monthly_price';

        $reseller = $this->resolveReseller();

        if (class_exists(ResellerPackage::class)) {
            $packagesQuery = ResellerPackage::active();
            if ($reseller) {
                $packagesQuery->where('reseller_id', $reseller->id);
            }
            $packages = $packagesQuery->orderBy('monthly_price')->get();
        }

        $baseDomain = $this->resolveBaseDomain();

        $availableGateways = ResellerHelper::getAvailableGateways();
        if (empty($this->selectedGateway) || !isset($availableGateways[$this->selectedGateway])) {
            $this->selectedGateway = ResellerHelper::getDefaultGateway();
        }

        $selectedPackage = $this->selectedPackageId ? collect($packages)->firstWhere('id', $this->selectedPackageId) : null;

        // Dynamic package periods specifically for selected package
        $packagePeriods = ($selectedPackage && method_exists($selectedPackage, 'getPackagePeriods'))
            ? $selectedPackage->getPackagePeriods()
            : $availablePeriods;

        // Ensure currently selected billing period is active for this package
        if ($selectedPackage && !$selectedPackage->isFree() && (empty($this->billingPeriod) || !$selectedPackage->isPeriodActive($this->billingPeriod))) {
            $active = $selectedPackage->getActivePeriods();
            if (!empty($active)) {
                $this->billingPeriod = $active[0];
            }
        }

        $resellerSettings = $reseller ? ResellerSetting::allForReseller($reseller->id) : [];
        $currency = $resellerSettings['currency'] ?? 'toman';
        $currencyLabel = reseller_currency_label($currency);
        $urlScheme = (request()?->getScheme() ? request()->getScheme() . '://' : 'https://');

        $defaultBrandTitle = $reseller?->brand_title ?: config('app.name', 'CRM');
        $defaultBrandColor = $reseller ? ResellerSetting::get($reseller->id, 'brand_primary_color', '#4f46e5') : '#4f46e5';
        $defaultBrandLogo = $reseller?->brand_logo;
        $defaultBrandFavicon = $reseller?->brand_favicon;
        $whiteLabelFee = $this->getWhiteLabelFee($this->resolveMonths());

        return view('resellerhub::livewire.portal.checkout', [
            'packages' => $packages,
            'availablePeriods' => $availablePeriods,
            'packagePeriods' => $packagePeriods,
            'defaultPeriod' => $defaultPeriod,
            'availableGateways' => $availableGateways,
            'selectedGateway' => $this->selectedGateway,
            'baseDomain' => $baseDomain,
            'selectedPackage' => $selectedPackage,
            'reseller' => $reseller,
            'currency' => $currency,
            'currencyLabel' => $currencyLabel,
            'urlScheme' => $urlScheme,
            'colorPresets' => self::getColorPresets(),
            'defaultBrandTitle' => $defaultBrandTitle,
            'defaultBrandColor' => $defaultBrandColor,
            'defaultBrandLogo' => $defaultBrandLogo,
            'defaultBrandFavicon' => $defaultBrandFavicon,
            'whiteLabelFee' => $whiteLabelFee,
            'isRegistrationWithoutPaymentAllowed' => $this->isRegistrationWithoutPaymentAllowed(),
        ]);
    }
}

<?php

namespace App\Livewire\Auth;

use App\Auth\AuthMethod;
use App\Auth\OtpService;
use App\Auth\PostAuthRedirector;
use App\Auth\RegistrationSettings;
use App\Auth\SignupService;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Support\MobileNumber;
use App\Tenancy\Scopes\TenantUserScope;
use App\Tenancy\TenantManager;
use App\Tenancy\TenantRoleBoundary;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Component;
use Throwable;

/**
 * The single entry for sign in and sign up.
 *
 * Mobile numbers use a verified OTP: the same code signs in an existing
 * account or proves ownership before a new account is created. Email addresses
 * use the existing password form. No step tells the visitor whether a number
 * already has an account.
 */
class UnifiedAuth extends Component
{
    public string $step = 'identifier'; // identifier | code | profile | password
    public string $mode = 'otp';        // otp | password
    public string $identifier = '';
    public string $code = '';
    public string $name = '';
    public bool $terms = false;
    public string $error = '';
    public string $notice = '';
    public ?string $devHint = null;
    public int $resendIn = 0;
    public bool $smsAvailable = false;
    public bool $passwordAvailable = true;
    public bool $isNew = false;          // no account yet for this identifier → sign-up form
    public string $method = '';          // '' | mobile | email: what the identifier field asks for
    public string $signupRole = '';      // public role posted to /register for e-mail sign-up
    public array $signupErrors = [];     // /register validation errors after its redirect back
    public int $sentCount = 0;           // bumps on every OTP send so the resend timer restarts
    public string $requestedRole = '';    // ?role= from the landing URL, kept for Livewire requests
    public int $codeLength = 6;          // digits shown in the OTP step, mirrors auth_otp_length

    public function mount(): void
    {
        $this->smsAvailable = $this->smsEnabled();
        $this->passwordAvailable = $this->passwordEnabled();
        $this->requestedRole = trim((string) request()->query('role', ''));
        $this->codeLength = app(OtpService::class)->codeLength();

        $flashStatus = session('status');
        if (is_string($flashStatus) && trim($flashStatus) !== '') {
            $this->notice = trim($flashStatus);
        }

        $prefill = trim((string) (request()->query('identifier') ?? request()->query('phone') ?? ''));
        if ($prefill !== '') {
            $this->identifier = $prefill;
        }

        $this->rememberCheckoutIntent();

        if (!$this->smsAvailable && $this->passwordAvailable) {
            $this->mode = 'password';
        }

        if (!$this->smsAvailable && !$this->passwordAvailable) {
            $this->error = 'ورود به سامانه در حال حاضر غیرفعال است. با پشتیبانی تماس بگیرید.';
        }

        $this->mode = $this->preferredMode();

        $this->restoreFailedPasswordAttempt();
        $this->restoreFailedSignup();
    }

    /**
     * /register redirects back here on a validation error. Reopen the e-mail
     * sign-up form with its errors; passwords are never kept.
     */
    protected function restoreFailedSignup(): void
    {
        if (!old('_auth_signup')) {
            return;
        }

        $this->identifier = Str::lower((string) old('email', ''));
        $this->name = (string) old('name', '');
        $this->mode = 'password';
        $this->step = 'password';
        $this->isNew = true;

        $postedRole = trim((string) old('role', ''));
        if ($postedRole !== '') {
            $this->requestedRole = $postedRole;
        }

        $this->signupRole = $this->publicRoleName();
        $this->error = '';

        $bag = session('errors');
        $this->signupErrors = $bag ? collect($bag->getMessages())->map(fn ($m) => $m[0])->all() : [];
    }

    protected function publicRoleName(): string
    {
        return (string) (app(RegistrationSettings::class)->resolvePublicRole($this->requestedRole)?->name ?? '');
    }

    protected function emailExists(string $email): bool
    {
        return User::withoutGlobalScope(TenantUserScope::class)
            ->whereRaw('LOWER(email) = ?', [Str::lower($email)])
            ->exists();
    }

    /**
     * Honour the "auth_priority_method" setting from /settings#registration.
     */
    protected function preferredMode(): string
    {
        if (!$this->smsAvailable) {
            return 'password';
        }

        $priority = function_exists('get_setting') ? get_setting('auth_priority_method', 'password') : 'password';

        return $priority === 'sms' ? 'otp' : 'password';
    }

    /**
     * A failed Fortify login bounces back to this page with no old input and
     * no visible error. Put the visitor back on the password step so the
     * submit has an obvious result and the identifier does not have to be
     * typed again. No password is ever kept in the session.
     */
    protected function restoreFailedPasswordAttempt(): void
    {
        $identifier = trim((string) session('auth.failed_login_email', ''));
        $message = trim((string) session('auth.failed_login_message', ''));

        if ($identifier === '' && $message === '') {
            return;
        }

        session()->forget(['auth.failed_login_email', 'auth.failed_login_message']);

        $this->error = $message !== '' ? $message : 'رمز عبور وارد شده صحیح نیست.';

        // Never trap the visitor on an empty password form.
        if ($identifier === '') {
            return;
        }

        // A phone number is an OTP identity, never a password identity. If a
        // failed Fortify attempt flashed a mobile number, send the visitor back
        // to the identifier step in OTP mode instead of trapping them on a
        // password form whose password they were never given.
        if (AuthMethod::requiresOtp($identifier)) {
            $this->identifier = MobileNumber::normalize($identifier);
            $this->mode = 'otp';
            $this->step = 'identifier';
            $this->error = $message !== ''
                ? $message
                : 'ورود با شماره موبایل با کد پیامکی انجام می‌شود. لطفاً «ادامه» را بزنید تا کد تایید ارسال شود.';

            return;
        }

        $this->identifier = $identifier;
        $this->mode = 'password';
        $this->step = 'password';
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:191'],
            'code' => ['required', 'string'],
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'identifier.required' => 'شماره موبایل یا ایمیل خود را وارد کنید.',
            'name.required' => 'نام و نام خانوادگی خود را وارد کنید.',
            'name.min' => 'نام باید حداقل ۳ حرف باشد.',
            'terms.accepted' => 'برای ساخت حساب باید قوانین را بپذیرید.',
        ];
    }

    public function submitIdentifier(OtpService $otp): void
    {
        $this->resetFeedback();

        $value = trim($this->identifier);

        if ($value === '') {
            $this->error = 'شماره موبایل یا ایمیل خود را وارد کنید.';
            return;
        }

        if (str_contains($value, '@')) {
            if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $this->error = 'ایمیل معتبر نیست.';
                return;
            }

            $value = Str::lower($value);
            $this->isNew = !$this->emailExists($value);

            if ($this->isNew) {
                $this->signupRole = $this->publicRoleName();

                if ($this->signupRole === '') {
                    $this->error = 'ورود یا ثبت‌نام با ایمیل در حال حاضر امکان‌پذیر نیست. لطفاً با شماره موبایل وارد شوید.';
                    return;
                }
            }

            $this->identifier = $value;
            $this->mode = 'password';
            $this->step = 'password';
            return;
        }

        $mobile = MobileNumber::normalize($value);

        if (!MobileNumber::isMobile($mobile)) {
            $this->error = 'شماره موبایل معتبر نیست.';
            return;
        }

        $this->identifier = $mobile;
        $this->isNew = PostAuthRedirector::findUserByMobile($mobile) === null;

        // When SMS login is available a mobile number ALWAYS means OTP sign-in:
        // never fall back to the password form. Workspace / sub-account admins
        // are provisioned with a random password they were never shown, so a
        // password prompt for their phone strands them at the login screen.
        if (!$this->smsAvailable) {
            if ($this->passwordAvailable) {
                // SMS is switched off platform-wide: password is the only path
                // left, so keep the legacy fallback for existing accounts.
                $this->mode = 'password';
                $this->step = 'password';
                return;
            }

            $this->error = 'ورود پیامکی در این سامانه فعال نیست. لطفاً با پشتیبانی تماس بگیرید.';
            return;
        }

        $result = $otp->send($mobile);

        if (!$result['ok']) {
            $this->error = $result['message'];
            $this->resendIn = (int) ($result['retry_after'] ?? 0);
            return;
        }

        $this->mode = 'otp';
        $this->devHint = $result['dev_hint'] ?? null;
        $this->resendIn = (int) ($result['retry_after'] ?? 0);
        $this->sentCount++;
        $this->step = 'code';
        $this->notice = 'کد تایید برای شما پیامک شد.';
    }

    public function resend(OtpService $otp): void
    {
        $this->resetFeedback();

        $result = $otp->send($this->identifier);

        if (!$result['ok']) {
            $this->error = $result['message'];
            $this->resendIn = (int) ($result['retry_after'] ?? 0);
            return;
        }

        $this->devHint = $result['dev_hint'] ?? null;
        $this->resendIn = (int) ($result['retry_after'] ?? 0);
        $this->sentCount++;
        $this->notice = 'کد تایید ارسال شد.';
    }

    public function verifyCode(OtpService $otp, PostAuthRedirector $redirector)
    {
        $this->resetFeedback();

        $result = $otp->verify($this->identifier, $this->code);

        if (!$result['ok']) {
            $this->error = $result['message'];
            $this->code = '';
            return null;
        }

        $tenantManager = app(TenantManager::class);
        $tenant = $tenantManager->getTenant();
        $user = PostAuthRedirector::findUserByMobile($this->identifier, $tenant?->id);

        if ($user) {
            if ($tenant) {
                $boundary = app(TenantRoleBoundary::class);

                if ((int) $user->tenant_id !== (int) $tenant->id
                    || !$boundary->hasValidTenantIdentity($user)) {
                    session()->forget(['auth.verified_mobile', 'auth.verified_at']);
                    $this->code = '';
                    $this->error = 'حساب کاربری شما متعلق به این سازمان یا کلینیک نمی‌باشد.';

                    return null;
                }
            }

            $this->login($user);

            return redirect()->to($redirector->for($user));
        }

        // A workspace login page only signs in its own members; new accounts
        // are created from the central site, never from a tenant's login page.
        if ($tenantManager->hasTenant()) {
            session()->forget(['auth.verified_mobile', 'auth.verified_at']);
            $this->step = 'identifier';
            $this->code = '';
            $this->error = 'حسابی با این شماره وجود ندارد.';

            return null;
        }

        // No account and sign-up closed from /settings#registration: stop here.
        if (!$this->signupOpen()) {
            session()->forget(['auth.verified_mobile', 'auth.verified_at']);
            $this->step = 'identifier';
            $this->code = '';
            $this->error = 'حسابی با این شماره وجود ندارد و ثبتنام در حال حاضر غیرفعال است.';

            return null;
        }

        // The phone is proven. Now, and only now, the visitor is told that a
        // profile is needed to create the account.
        session([
            'auth.verified_mobile' => $this->identifier,
            'auth.verified_at' => now()->timestamp,
        ]);

        $this->step = 'profile';
        $this->code = '';
        $this->notice = 'شماره شما تایید شد. برای ساخت حساب، نام خود را وارد کنید.';

        return null;
    }

    public function completeSignup(PostAuthRedirector $redirector, SignupService $signup)
    {
        $this->resetFeedback();

        $this->name = trim($this->name);
        $this->validateOnly('name');
        $this->validateOnly('terms');

        $mobile = (string) session('auth.verified_mobile', '');
        $verifiedAt = (int) session('auth.verified_at', 0);

        if (!MobileNumber::isMobile($mobile) || (time() - $verifiedAt) > app(OtpService::class)->verificationWindowSeconds()) {
            session()->forget(['auth.verified_mobile', 'auth.verified_at']);
            $this->step = 'identifier';
            $this->error = 'زمان تایید شماره به پایان رسید. دوباره تلاش کنید.';
            return null;
        }

        // Accounts are created on the central site only, even if a Livewire
        // client calls completeSignup directly while a tenant context is bound.
        if (app(TenantManager::class)->hasTenant()) {
            session()->forget(['auth.verified_mobile', 'auth.verified_at']);
            $this->step = 'identifier';
            $this->error = 'ایجاد حساب جدید در صفحه ورود سازمان‌ها امکان‌پذیر نیست.';

            return null;
        }

        if (PostAuthRedirector::findUserByMobile($mobile)) {
            session()->forget(['auth.verified_mobile', 'auth.verified_at']);
            $this->step = 'identifier';
            $this->error = 'حسابی با این شماره وجود دارد. وارد شوید.';
            return null;
        }

        $settings = app(RegistrationSettings::class);

        // Direct multi-tenant sign-up: no sign-up role. The workspace
        // provisioning gives the new user the "admin" role in that workspace.
        $directWorkspace = $settings->directWorkspaceEnabled() && $signup->workspaceAvailable();
        $role = $directWorkspace ? null : $settings->resolvePublicRole($this->requestedRole);

        if (!$directWorkspace && !$role) {
            session()->forget(['auth.verified_mobile', 'auth.verified_at']);
            $this->step = 'identifier';
            $this->error = 'ثبتنام در حال حاضر غیرفعال است.';

            return null;
        }

        $name = $this->name;
        $email = $signup->placeholderEmail($mobile);
        $password = Hash::make(Str::random(40));

        // Manual approval: no account and no login until a reviewer approves.
        if ($role && $settings->approvalFor($role) === 'manual') {
            $payload = [
                'role_id' => $role->id,
                'name' => $name,
                'mobile' => $mobile,
                'password' => $password,
                'custom_fields' => [],
                'status' => 'pending',
                'rejection_reason' => null,
            ];

            $existing = RegistrationRequest::where(function ($query) use ($email, $mobile) {
                $query->where('email', $email)->orWhere('mobile', $mobile);
            })->first();

            if ($existing) {
                $existing->update($payload);
            } else {
                RegistrationRequest::create(array_merge($payload, ['email' => $email]));
            }

            session()->forget(['auth.verified_mobile', 'auth.verified_at']);
            $this->step = 'identifier';
            $this->name = '';
            $this->terms = false;
            $this->notice = 'درخواست ثبتنام شما ارسال شد و در انتظار تایید مدیریت است.';

            return null;
        }

        try {
            $user = $signup->createMobileAccount($name, $mobile, $role);
        } catch (Throwable $e) {
            Log::error('[auth] Account creation failed: ' . $e->getMessage(), [
                'mobile' => MobileNumber::mask($mobile),
            ]);
            $this->error = 'ساخت حساب ناموفق بود. لطفاً چند لحظه بعد دوباره تلاش کنید.';

            return null;
        }

        // A plan chosen before login: the checkout owns provisioning.
        $intent = session('auth.checkout_intent');
        if (!empty($intent['package']) && Route::has('portal.checkout.index')) {
            session()->forget(['auth.verified_mobile', 'auth.verified_at', 'auth.checkout_intent']);
            $this->login($user);

            return redirect()->route('portal.checkout.index', array_filter($intent));
        }

        // Direct workspace sign-up: the buyer picks a package on the pricing
        // page first, then the checkout creates the tenant after payment.
        if ($directWorkspace && Route::has('website.pricing')) {
            session()->forget(['auth.verified_mobile', 'auth.verified_at']);
            $this->login($user);

            return redirect()->route('website.pricing');
        }

        if ($directWorkspace && Route::has('portal.checkout.index')) {
            session()->forget(['auth.verified_mobile', 'auth.verified_at']);
            $this->login($user);

            return redirect()->route('portal.checkout.index');
        }

        // Legacy fallback when the ResellerHub checkout is not routed.
        if ($directWorkspace) {
            $url = $signup->provisionWorkspace($user);

            if (!$url) {
                $signup->deleteAccount($user);
                $this->error = 'ساخت سامانه شما با خطا مواجه شد. لطفاً دوباره تلاش کنید یا با پشتیبانی تماس بگیرید.';

                return null;
            }

            session()->forget(['auth.verified_mobile', 'auth.verified_at']);
            $this->login($user);

            return redirect()->to($url);
        }

        session()->forget(['auth.verified_mobile', 'auth.verified_at']);
        $this->login($user);

        return redirect()->to($redirector->for($user));
    }

    public function usePassword(): void
    {
        if (!$this->passwordAvailable) {
            return;
        }

        $this->resetFeedback();

        // A mobile number is an OTP identity; never switch it to the password
        // form. Password sign-in is reserved for e-mail identifiers.
        if (AuthMethod::requiresOtp($this->identifier)) {
            $this->identifier = '';
            $this->mode = 'otp';
            $this->step = 'identifier';
            $this->notice = 'ورود با شماره موبایل با کد پیامکی است. برای ورود با رمز عبور، ایمیل خود را وارد کنید.';

            return;
        }

        $this->mode = 'password';
        $this->step = 'password';
    }

    public function useOtp(): void
    {
        if (!$this->smsAvailable) {
            return;
        }

        $this->resetFeedback();

        if (!MobileNumber::isMobile($this->identifier)) {
            $this->mode = 'otp';
            $this->step = 'identifier';
            $this->error = 'برای ورود پیامکی، شماره موبایل خود را وارد کنید.';
            return;
        }

        $this->mode = 'otp';
        $this->step = 'identifier';
        $this->submitIdentifier(app(OtpService::class));
    }

    public function backToIdentifier(): void
    {
        $this->resetFeedback();
        $this->step = 'identifier';
        $this->code = '';
        $this->isNew = false;
        $this->signupErrors = [];
        $this->mode = $this->preferredMode();
    }

    /**
     * "ورود/ثبت نام با شماره|ایمیل": start over asking for the other identifier.
     */
    public function switchMethod(string $method): void
    {
        $this->backToIdentifier();
        $this->identifier = '';
        $this->method = in_array($method, ['mobile', 'email'], true) ? $method : '';
    }

    public function render()
    {
        // The active website theme may ship its own markup for this flow.
        $theme = strtolower((string) (function_exists('get_setting') ? get_setting('app_theme', 'default') : 'default'));

        // A tenant workspace can pin its own public auth theme via web_theme_key.
        try {
            $tenantManager = app(TenantManager::class);
            if ($tenantManager->hasTenant()) {
                $tenant = $tenantManager->getTenant();
                $settings = is_array($tenant->settings ?? null) ? $tenant->settings : [];
                $appearance = is_array($settings['appearance'] ?? null) ? $settings['appearance'] : [];
                $tenantTheme = strtolower(trim((string) ($appearance['web_theme_key'] ?? '')));
                if (preg_match('/^[a-z0-9_-]+$/', $tenantTheme)) {
                    $theme = $tenantTheme;
                }
            }
        } catch (Throwable) {
        }

        return view(view()->exists("themes.{$theme}.auth.unified-auth") ? "themes.{$theme}.auth.unified-auth" : 'livewire.auth.unified-auth');
    }

    protected function login(User $user): void
    {
        // Never write a host-wide remember cookie from a workspace login: it
        // would survive across path-based tenants and browser tabs.
        Auth::login($user, !app(TenantManager::class)->hasTenant());

        session()->regenerate();

        session([
            'login_method' => 'mobile',
            'auth_via_mobile' => true,
            'auth_login_method' => 'mobile',
        ]);

    }

    protected function rememberCheckoutIntent(): void
    {
        if ((string) request()->query('intent', '') !== 'signup') {
            return;
        }

        $package = (string) request()->query('package', '');
        $period = (string) request()->query('period', '');

        if ($package === '' || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $package)) {
            return;
        }

        $periods = ['monthly_price', 'yearly_price', 'one_time_price', 'free', 'monthly', 'yearly'];

        session(['auth.checkout_intent' => array_filter([
            'package' => $package,
            'period' => in_array($period, $periods, true) ? $period : null,
        ])]);
    }

    /**
     * Sign-up is open when the direct workspace switch is on (multi-tenant
     * install) or when at least one public sign-up role is enabled.
     */
    protected function signupOpen(): bool
    {
        $settings = app(RegistrationSettings::class);

        if ($settings->directWorkspaceEnabled() && app(SignupService::class)->workspaceAvailable()) {
            return true;
        }

        return $settings->enabledPublicRoles()->isNotEmpty();
    }

    protected function resetFeedback(): void
    {
        $this->error = '';
        $this->notice = '';
        $this->resetValidation();
    }

    protected function smsEnabled(): bool
    {
        return AuthMethod::smsEnabled();
    }

    protected function passwordEnabled(): bool
    {
        return AuthMethod::passwordEnabled();
    }
}

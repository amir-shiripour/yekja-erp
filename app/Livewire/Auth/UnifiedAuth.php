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
 * Mobile numbers can sign in with a verified OTP code (the same code signs in
 * an existing account or proves ownership before a new account is created) or
 * with a password, depending on the Settings › registration switches. When both
 * are enabled the visitor chooses the method. Email addresses use the password
 * form. No step tells the visitor whether a number already has an account.
 */
class UnifiedAuth extends Component
{
    public string $step = 'identifier'; // identifier | method | code | profile | password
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
    public bool $canUsePassword = false; // the current identifier has a password its owner set
    public bool $isNew = false;          // no account yet for this identifier → sign-up form
    public string $method = '';          // '' | mobile | email: what the identifier field asks for
    public string $signupRole = '';      // public role posted to /register for e-mail sign-up
    public array $signupErrors = [];     // /register validation errors after its redirect back
    public int $sentCount = 0;           // bumps on every OTP send so the resend timer restarts
    public string $requestedRole = '';    // ?role= from the landing URL, kept for Livewire requests
    public int $codeLength = 6;          // digits shown in the OTP step, mirrors auth_otp_length

    public function mount(): void
    {
        $this->method = AuthMethod::emailChannel()
            ? AuthMethod::CHANNEL_EMAIL
            : (AuthMethod::mobileChannel() ? AuthMethod::CHANNEL_MOBILE : '');
        $this->smsAvailable = $this->smsEnabled() && AuthMethod::allowsMobileLogin();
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
        if (AuthMethod::emailChannel()) {
            return AuthMethod::PASSWORD;
        }

        if (!$this->passwordAvailable) {
            return AuthMethod::OTP;
        }

        if (!$this->smsAvailable) {
            return AuthMethod::PASSWORD;
        }

        $priority = function_exists('get_setting') ? get_setting('auth_priority_method', 'password') : 'password';

        return $priority === 'sms' ? AuthMethod::OTP : AuthMethod::PASSWORD;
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

        // E-mail channel: only an e-mail address has a password form.
        if (AuthMethod::emailChannel()) {
            if (!AuthMethod::isEmail($identifier)) {
                $this->step = 'identifier';
                $this->identifier = '';
                return;
            }

            $this->identifier = Str::lower($identifier);
            $this->mode = AuthMethod::PASSWORD;
            $this->step = 'password';
            $this->canUsePassword = true;

            return;
        }

        // A phone number with no usable password (new number, generated
        // password, or passwords switched off) must never be trapped on a
        // password form: send the visitor back to the identifier step in OTP
        // mode. Only accounts with an owner-set password stay on the password
        // step, where they can also switch to the SMS code.
        if (AuthMethod::isMobile($identifier)) {
            $normalized = MobileNumber::normalize($identifier);
            $this->identifier = $normalized;

            if (! $this->passwordUsableFor($normalized)) {
                $this->mode = AuthMethod::OTP;
                $this->step = 'identifier';
                $this->canUsePassword = false;
                $this->error = AuthMethod::allowsOtp($normalized)
                    ? 'ورود با شماره موبایل با کد پیامکی انجام می‌شود. لطفاً «ادامه» را بزنید تا کد تایید ارسال شود.'
                    : ($message !== '' ? $message : 'ورود با شماره موبایل با کد پیامکی انجام می‌شود.');

                return;
            }

            $this->mode = AuthMethod::PASSWORD;
            $this->step = 'password';
            $this->canUsePassword = true;

            return;
        }

        $this->identifier = $identifier;
        $this->mode = AuthMethod::PASSWORD;
        $this->step = 'password';
        $this->canUsePassword = true;
    }

    /**
     * Whether this identifier has a password its owner can actually use: the
     * account must exist and must not carry a generated (unknown) password.
     * A new mobile number signs up through OTP, so it has no password yet.
     */
    protected function passwordUsableFor(string $identifier): bool
    {
        if (! AuthMethod::allowsPassword($identifier)) {
            return false;
        }

        if (! AuthMethod::isMobile($identifier)) {
            return true;
        }

        $tenant = app(TenantManager::class)->getTenant();
        $user = PostAuthRedirector::findUserByMobile(MobileNumber::normalize($identifier), $tenant?->id);

        return $user !== null && ! $user->password_generated;
    }

    /**
     * Sign-in methods actually usable for this mobile number: the password is
     * only offered when the account exists and the owner has set a password.
     *
     * @return array<int, string>
     */
    protected function mobileMethods(string $mobile): array
    {
        $methods = AuthMethod::availableMethods($mobile);

        if (in_array(AuthMethod::PASSWORD, $methods, true) && ! $this->passwordUsableFor($mobile)) {
            $methods = array_values(array_diff($methods, [AuthMethod::PASSWORD]));
        }

        return $methods;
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
            $this->error = match (AuthMethod::channel()) {
                AuthMethod::CHANNEL_EMAIL => 'ایمیل خود را وارد کنید.',
                AuthMethod::CHANNEL_BOTH => 'شماره موبایل یا ایمیل خود را وارد کنید.',
                default => 'شماره موبایل خود را وارد کنید.',
            };
            return;
        }

        // E-mail identifier: e-mail + password (when e-mail is an allowed channel).
        if (str_contains($value, '@')) {
            if (!AuthMethod::allowsEmailLogin()) {
                $this->error = 'ورود با ایمیل در حال حاضر غیرفعال است. لطفاً با شماره موبایل وارد شوید.';
                return;
            }

            if (!AuthMethod::isEmail($value)) {
                $this->error = 'لطفاً ایمیل معتبر خود را وارد کنید.';
                return;
            }

            if (!AuthMethod::allowsPassword($value)) {
                $this->error = 'ورود با ایمیل و رمز عبور در حال حاضر غیرفعال است.';
                return;
            }

            $value = Str::lower($value);
            $this->isNew = !$this->emailExists($value);

            if ($this->isNew) {
                $this->signupRole = $this->publicRoleName();

                if ($this->signupRole === '') {
                    $this->error = 'ثبت‌نام با ایمیل در حال حاضر امکان‌پذیر نیست.';
                    return;
                }
            }

            $this->identifier = $value;
            $this->mode = AuthMethod::PASSWORD;
            $this->step = 'password';
            $this->canUsePassword = true;
            return;
        }

        // Mobile channel is closed: only an e-mail address is accepted.
        if (!AuthMethod::allowsMobileLogin()) {
            $this->error = 'لطفاً ایمیل معتبر خود را وارد کنید.';
            return;
        }

        $mobile = MobileNumber::normalize($value);

        if (!MobileNumber::isMobile($mobile)) {
            $this->error = 'شماره موبایل معتبر نیست.';
            return;
        }

        $this->identifier = $mobile;
        // Mobile sign-up happens after the OTP step, never through the e-mail
        // registration form, so a mobile identifier is never "a new e-mail".
        $this->isNew = false;

        $methods = $this->mobileMethods($mobile);

        if ($methods === []) {
            $this->error = 'ورود به سامانه در حال حاضر غیرفعال است. با پشتیبانی تماس بگیرید.';
            return;
        }

        $this->canUsePassword = in_array(AuthMethod::PASSWORD, $methods, true);

        // Both methods are usable for this number (the account exists and has a
        // password): let the visitor choose. New numbers and accounts without a
        // usable password go straight to the OTP code.
        if (count($methods) > 1) {
            $this->mode = $this->preferredMode();
            $this->step = 'method';
            return;
        }

        if ($methods[0] === AuthMethod::OTP) {
            $this->sendOtpCode($otp);
            return;
        }

        $this->mode = AuthMethod::PASSWORD;
        $this->step = 'password';
    }

    /**
     * Pick password or OTP after the visitor entered a mobile number.
     */
    public function chooseMethod(string $method, OtpService $otp): void
    {
        $this->resetFeedback();

        if (!AuthMethod::allowsMobileLogin()) {
            $this->error = 'در حالت ورود با ایمیل، ورود فقط با رمز عبور انجام می‌شود.';
            return;
        }

        if ($method === AuthMethod::OTP) {
            if (!AuthMethod::allowsOtp($this->identifier)) {
                $this->error = 'ورود پیامکی برای این شناسه فعال نیست.';
                return;
            }

            $this->sendOtpCode($otp);
            return;
        }

        if ($method === AuthMethod::PASSWORD) {
            if (! $this->canUsePassword || ! AuthMethod::allowsPassword($this->identifier)) {
                $this->error = 'ورود با رمز عبور برای این شناسه در حال حاضر امکان‌پذیر نیست.';
                return;
            }

            $this->mode = AuthMethod::PASSWORD;
            $this->step = 'password';
        }
    }

    /**
     * Send the sign-in code to the normalized mobile number and open the code step.
     */
    protected function sendOtpCode(OtpService $otp): void
    {
        if (!AuthMethod::allowsOtp($this->identifier)) {
            $this->step = 'identifier';
            $this->mode = AuthMethod::PASSWORD;
            $this->error = 'ورود با کد پیامکی در حال حاضر غیرفعال است.';
            return;
        }

        $this->mode = AuthMethod::OTP;

        $result = $otp->send($this->identifier);

        if (!$result['ok']) {
            $this->error = $result['message'];
            $this->resendIn = (int) ($result['retry_after'] ?? 0);
            return;
        }

        $this->devHint = $result['dev_hint'] ?? null;
        $this->resendIn = (int) ($result['retry_after'] ?? 0);
        $this->sentCount++;
        $this->step = 'code';
        $this->notice = 'کد تایید برای شما پیامک شد.';
    }

    public function resend(OtpService $otp): void
    {
        $this->resetFeedback();

        if (!AuthMethod::allowsOtp($this->identifier)) {
            $this->error = 'ارسال کد پیامکی در حال حاضر امکان‌پذیر نیست.';
            return;
        }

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

        if (!AuthMethod::allowsOtp($this->identifier)) {
            $this->step = 'identifier';
            $this->code = '';
            $this->error = 'ورود با کد پیامکی در حال حاضر غیرفعال است.';

            return null;
        }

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

        // Mobile sign-up does not exist when mobile is not an allowed channel.
        if (!AuthMethod::allowsMobileLogin()) {
            session()->forget(['auth.verified_mobile', 'auth.verified_at']);
            $this->step = 'identifier';
            $this->error = 'ثبت‌نام با شماره موبایل در حال حاضر غیرفعال است.';

            return null;
        }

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

        // E-mail channel: the password form only exists for an e-mail address.
        if (AuthMethod::emailChannel()) {
            if ($this->identifier === '' || !AuthMethod::isEmail($this->identifier)) {
                $this->mode = AuthMethod::PASSWORD;
                $this->step = 'identifier';
                return;
            }

            $this->canUsePassword = true;
            $this->mode = AuthMethod::PASSWORD;
            $this->step = 'password';
            return;
        }

        // A mobile number without a usable password (new number, generated
        // password, or passwords switched off) must never open the password
        // form. When OTP is available the visitor stays on the OTP path with a
        // clear notice; otherwise fall back to the identifier step.
        if ($this->identifier !== ''
            && AuthMethod::isMobile($this->identifier)
            && ! $this->passwordUsableFor($this->identifier)) {
            $this->canUsePassword = false;
            $this->mode = AuthMethod::OTP;

            if (AuthMethod::allowsOtp($this->identifier)) {
                if ($this->step !== 'code') {
                    $this->step = 'identifier';
                }
                $this->notice = 'برای این شماره هنوز رمز عبوری تعیین نشده است؛ ورود با کد پیامکی انجام می‌شود.';

                return;
            }

            $this->identifier = '';
            $this->step = 'identifier';
            $this->notice = 'ورود با شماره موبایل با کد پیامکی است. برای ورود با رمز عبور، ایمیل خود را وارد کنید.';

            return;
        }

        if ($this->identifier === '') {
            $this->mode = AuthMethod::PASSWORD;
            $this->step = 'identifier';
            return;
        }

        $this->canUsePassword = true;
        $this->mode = AuthMethod::PASSWORD;
        $this->step = 'password';
    }

    public function useOtp(): void
    {
        if (!$this->smsAvailable || !AuthMethod::allowsMobileLogin() || !AuthMethod::smsEnabled()) {
            return;
        }

        $this->resetFeedback();

        if (!MobileNumber::isMobile($this->identifier)) {
            $this->mode = AuthMethod::OTP;
            $this->step = 'identifier';
            $this->error = 'برای ورود پیامکی، شماره موبایل خود را وارد کنید.';
            return;
        }

        $this->identifier = MobileNumber::normalize($this->identifier);
        $this->isNew = false;
        $this->canUsePassword = $this->passwordUsableFor($this->identifier);
        $this->sendOtpCode(app(OtpService::class));
    }

    public function backToIdentifier(): void
    {
        $this->resetFeedback();
        $this->step = 'identifier';
        $this->code = '';
        $this->isNew = false;
        $this->canUsePassword = false;
        $this->signupErrors = [];
        $this->method = AuthMethod::emailChannel()
            ? AuthMethod::CHANNEL_EMAIL
            : (AuthMethod::mobileChannel() ? AuthMethod::CHANNEL_MOBILE : '');
        $this->mode = $this->preferredMode();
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

<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Auth\AuthMethod;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Auth\CentralSessionCleaner;
use App\Auth\PostAuthRedirector;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use App\Support\MobileNumber;
use App\Tenancy\Scopes\TenantUserScope;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\LockoutResponse as LockoutResponseContract;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        // Allow login with email or mobile
        Fortify::authenticateUsing(function (Request $request) {
            $smsEnabled = AuthMethod::smsEnabled();
            $passwordEnabled = AuthMethod::passwordEnabled();

            $input = trim((string) $request->email);
            $email = Str::lower($input);
            $mobile = MobileNumber::normalize($input);
            $isMobile = MobileNumber::isMobile($mobile);

            // A phone number is an OTP identity, never a password identity.
            // Even if someone POSTs a phone number to the password form, refuse
            // password authentication and point them back to the OTP flow.
            if ($smsEnabled && $isMobile) {
                session()->flash('auth.failed_login_email', $input);
                session()->flash('auth.failed_login_message', 'ورود با شماره موبایل فقط با کد پیامکی انجام می‌شود. لطفاً شماره موبایل خود را وارد کرده و «ادامه» را بزنید.');

                return null;
            }

            // اگر ورود پیامکی فعال بوده و ورود با رمز عبور توسط مدیریت غیرفعال شده باشد
            if ($smsEnabled && !$passwordEnabled) {
                session()->flash('auth.failed_login_email', $input);
                session()->flash('auth.failed_login_message', 'ورود با رمز عبور غیرفعال است. لطفاً با کد پیامکی وارد شوید.');

                return null;
            }

            $user = User::withoutGlobalScope(TenantUserScope::class)
                ->where(function ($query) use ($email, $isMobile, $mobile) {
                    $query->whereRaw('LOWER(email) = ?', [$email]);

                    if ($isMobile && !$smsEnabled) {
                        // Only when OTP is disabled may a mobile number fall back
                        // to password authentication.
                        $query->orWhereIn('mobile', MobileNumber::storageVariants($mobile));
                    }
                })
                ->first();

            if ($user && Hash::check($request->password, $user->password)) {
                session()->forget(['auth.failed_login_email', 'auth.failed_login_message']);

                if ($isMobile) {
                    session([
                        'login_method' => 'mobile',
                        'auth_via_mobile' => true,
                        'auth_login_method' => 'mobile',
                    ]);
                } else {
                    session([
                        'login_method' => 'email',
                        'auth_via_mobile' => false,
                        'auth_login_method' => 'email',
                    ]);
                }

                return $user;
            }

            // Fortify redirects back without old input on a failed login.
            // Keep only the identifier and message so the form can return to
            // the password step instead of silently resetting.
            session()->flash('auth.failed_login_email', $input);
            session()->flash('auth.failed_login_message', 'ایمیل یا رمز عبور اشتباه است.');

            return null;
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())) . '|' . $request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        // ثبت‌نام عمومی در routes/web.php با RegisteredUserController انجام می‌شود؛
        // پس روت‌ها و View فورتیفای برای register لازم نیستند.

        // A lockout is also a failed submit. Keep the identifier and show a
        // Persian message on the login form rather than a silent reset.
        $this->app->singleton(LockoutResponseContract::class, function () {
            return new class implements LockoutResponseContract {
                public function toResponse($request)
                {
                    $seconds = app(LoginRateLimiter::class)->availableIn($request);
                    $message = "تعداد تلاش‌های ناموفق بیش از حد مجاز است. لطفاً {$seconds} ثانیه بعد دوباره تلاش کنید.";

                    session()->flash('auth.failed_login_email', trim((string) $request->input('email', '')));
                    session()->flash('auth.failed_login_message', $message);

                    return redirect()->back()->withErrors(['email' => $message])->withInput();
                }
            };
        });

        // A workspace sign-in and sign-out end a leftover central session of
        // the same user; otherwise central URLs keep redirecting back to the
        // workspace even after logout.
        $endCentralSession = function (Login|Logout $event) {
            if ($event->user instanceof User && app(TenantManager::class)->hasTenant()) {
                app(CentralSessionCleaner::class)->endForUser(request(), (int) $event->user->id);
            }
        };

        Event::listen(Login::class, $endCentralSession);
        Event::listen(Logout::class, $endCentralSession);

        // همه روش‌های ورود از یک مسیر عبور میکنند: PostAuthRedirector
        $this->app->singleton(LoginResponse::class, function () {
            return new class implements LoginResponse {
                public function toResponse($request)
                {
                    if ($request->wantsJson()) {
                        return response()->json(['two_factor' => false]);
                    }

                    return redirect()->to(
                        app(PostAuthRedirector::class)->for($request->user(), $request)
                    );
                }
            };
        });
    }
}

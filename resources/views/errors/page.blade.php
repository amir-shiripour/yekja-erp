@php
    use App\Services\ThemeManager;
    use App\Tenancy\TenantManager;
    use Illuminate\Support\Facades\Route;use Modules\Settings\Entities\Setting;

    $code = (int) ($code ?? (isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 500));
    $isServerError = $code >= 500;

    $req = request();
    $area = match (true) {
        $req->is('clients', 'clients/*') => 'portal',
        $req->is('admin', 'admin/*') => 'admin',
        $req->is('user', 'user/*', 'reseller', 'reseller/*') => 'crm',
        default => 'public',
    };

    $heroPortal = false;
    if ($area === 'portal') {
        try { $heroPortal = app(ThemeManager::class)->getActiveCrmTheme() === 'client-portal'; } catch (\Throwable) {}
    }

    $texts = [
        401 => ['احراز هویت نشده!', 'نشست شما تایید نشده یا لینک امضاشده منقضی شده است.', 'lock', 'amber'],
        402 => ['نیاز به پرداخت', 'برای ادامه، پرداخت یا تمدید اشتراک لازم است.', 'card', 'blue'],
        403 => ['دسترسی غیرمجاز', 'شما اجازه دسترسی به این صفحه را ندارید.', 'ban', 'rose'],
        404 => ['صفحه پیدا نشد', 'صفحه‌ای که دنبالش هستید وجود ندارد یا جابه‌جا شده است.', 'search', 'indigo'],
        419 => ['نشست منقضی شد', 'مدت اعتبار صفحه تمام شده است. لطفاً دوباره تلاش کنید.', 'clock', 'blue'],
        429 => ['درخواست‌های زیاد', 'تعداد درخواست‌های شما زیاد بوده است. کمی صبر کنید و دوباره تلاش کنید.', 'bolt', 'orange'],
        500 => ['خطای سرور', 'مشکلی در سرور پیش آمده است. لطفاً چند دقیقه دیگر دوباره تلاش کنید.', 'warning', 'red'],
        503 => ['در حال به‌روزرسانی', 'سامانه موقتاً در دسترس نیست و به‌زودی بازمی‌گردد.', 'wrench', 'amber'],
    ];
    $fallback = $isServerError
        ? ['خطای سرور', 'مشکلی در سرور پیش آمده است. لطفاً چند دقیقه دیگر دوباره تلاش کنید.', 'warning', 'red']
        : ['خطا در درخواست', 'درخواست شما قابل انجام نیست.', 'warning', 'amber'];
    [$defaultTitle, $defaultText, $icon, $tone] = $texts[$code] ?? $fallback;

    $abortMessage = isset($exception) ? (string) $exception->getMessage() : '';
    $pageTitle = $title ?? $defaultTitle;
    $pageText = $message ?? ((!$isServerError && preg_match('/\p{Arabic}/u', $abortMessage)) ? $abortMessage : $defaultText);

    $route = static fn (string $name) => Route::has($name) ? route($name) : url('/');
    $needsLogin = in_array($code, [401, 419], true);
    $redirect ??= match ($area) {
        'portal' => $route($needsLogin ? 'client.login' : 'client.dashboard'),
        'crm' => $route($needsLogin ? 'login' : 'user.dashboard'),
        'admin' => $route($needsLogin ? 'login' : 'admin.dashboard'),
        default => url('/'),
    };
    $delay = $isServerError ? 0 : (int) ($delay ?? 5);
    $buttonLabel ??= $area === 'public' ? 'بازگشت به صفحه اصلی' : ($needsLogin ? 'ورود مجدد به پنل' : 'بازگشت به پیشخوان');

    $tenant ??= $currentTenant ?? null;
    if (!$tenant) {
        try { $tenant = app(TenantManager::class)->getTenant(); } catch (\Throwable) {}
    }
    $brandColor = null;
    try { $brandColor = $tenant?->getBranding('brand_primary_color'); } catch (\Throwable) {}
    $publicTheme = 'default';
    if ($area === 'public') {
        try { $publicTheme = Setting::where('key', 'app_theme')->value('value') ?: 'default'; } catch (\Throwable) {}
    }
    $publicButton = [
        'default' => 'bg-indigo-600 hover:bg-indigo-700 shadow-indigo-500/30',
        'booking' => 'bg-teal-600 hover:bg-teal-700 shadow-teal-500/30',
        'market' => 'bg-orange-600 hover:bg-orange-700 shadow-orange-500/30',
        'properties' => 'bg-blue-600 hover:bg-blue-700 shadow-blue-500/30',
    ];
    $buttonColor = $area === 'public'
        ? ($publicButton[$publicTheme] ?? $publicButton['default'])
        : 'bg-(--brand-primary) hover:brightness-90 shadow-black/10';

    $tones = [
        'amber' => 'bg-amber-100 text-amber-700',
        'blue' => 'bg-blue-100 text-blue-700',
        'rose' => 'bg-rose-100 text-rose-700',
        'indigo' => 'bg-indigo-100 text-indigo-700',
        'orange' => 'bg-orange-100 text-orange-700',
        'red' => 'bg-red-100 text-red-700',
    ];
    $darkTones = [
        'amber' => 'dark:bg-amber-500/15 dark:text-amber-300',
        'blue' => 'dark:bg-blue-500/15 dark:text-blue-300',
        'rose' => 'dark:bg-rose-500/15 dark:text-rose-300',
        'indigo' => 'dark:bg-indigo-500/15 dark:text-indigo-300',
        'orange' => 'dark:bg-orange-500/15 dark:text-orange-300',
        'red' => 'dark:bg-red-500/15 dark:text-red-300',
    ];
    $blob = $tones[$tone] . ($heroPortal ? '' : ' ' . $darkTones[$tone]);

    $icons = [
        'lock' => 'M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z',
        'card' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z',
        'ban' => 'M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636',
        'search' => 'm21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z',
        'clock' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'bolt' => 'm3.75 13.5 10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z',
        'warning' => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z',
        'wrench' => 'M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z',
    ];
    $backIcon = 'M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3';

    $faDigits = static fn ($n) => strtr((string) $n, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
@endphp
    <!DOCTYPE html>
<html lang="fa" dir="rtl" class="antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $faDigits($code) }} - {{ $pageTitle }}</title>
    <script>try {
            const t = localStorage.getItem('theme');
            document.documentElement.classList.toggle('dark', t === 'dark' || (t !== 'light' && matchMedia('(prefers-color-scheme: dark)').matches));
        } catch (e) {
        }</script>
    @vite(['resources/css/app.css'])
    @if($heroPortal)
        @include('themes.client-portal.partials.tokens')
    @else
        <style>:root {
                --brand-primary: {{ preg_match('/^#[0-9a-f]{3,8}$/i', (string) $brandColor) ? $brandColor : '#4f46e5' }};
            }</style>
    @endif
</head>
<body
    class="{{ $heroPortal ? 'bg-(--color-bg) dark:bg-gray-950' : 'bg-white dark:bg-gray-950' }} text-gray-900 dark:text-gray-100">
<main class="flex min-h-screen flex-col items-center justify-center px-6 py-12 text-center">
    <div
        class="mb-10 flex size-48 items-center justify-center rounded-[58%_42%_55%_45%/45%_55%_45%_55%] sm:size-56 {{ $blob }}"
        aria-hidden="true">
        <svg class="size-16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$icon] }}"/>
        </svg>
    </div>
    <p class="text-7xl font-black leading-none text-gray-900 sm:text-8xl dark:text-white"
       aria-hidden="true">{{ $faDigits($code) }}</p>
    <h1 class="mt-6 text-2xl font-bold text-gray-900 sm:text-3xl dark:text-white">{{ $pageTitle }}</h1>
    <p class="mt-4 max-w-md text-sm leading-relaxed text-gray-500 dark:text-gray-400">{{ $pageText }}</p>

    @yield('extra')

    @unless($isServerError)
        <div class="mt-12">
            @if($heroPortal)
                <x-portal.button :href="$redirect" size="lg" :icon="$backIcon">{{ $buttonLabel }}</x-portal.button>
            @else
                <a href="{{ $redirect }}"
                   class="inline-flex items-center gap-2 rounded-xl px-6 py-2.5 text-sm font-bold text-white shadow-lg transition {{ $buttonColor }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900 dark:focus-visible:outline-white">
                    <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                         aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $backIcon }}"/>
                    </svg>
                    {{ $buttonLabel }}
                </a>
            @endif
        </div>
        @if($delay > 0)
            <p id="error-redirect" class="mt-4 text-xs text-gray-500 dark:text-gray-400" aria-live="polite">
                انتقال خودکار تا <span id="error-countdown">{{ $faDigits($delay) }}</span> ثانیه دیگر
            </p>
            <script>
                (() => {
                    const target = @json($redirect);
                    // never redirect to this same page (it would loop)
                    if (new URL(target, location.href).href === location.href) {
                        document.getElementById('error-redirect').hidden = true;
                        return;
                    }
                    let left = {{ $delay }};
                    const out = document.getElementById('error-countdown');
                    const timer = setInterval(() => {
                        left -= 1;
                        out.textContent = left.toLocaleString('fa-IR');
                        if (left <= 0) {
                            clearInterval(timer);
                            location.replace(target);
                        }
                    }, 1000);
                })();
            </script>
        @endif
    @endunless
</main>
</body>
</html>

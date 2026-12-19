@php($hold = app()->isLocal() && request()->boolean('hold')) {{-- local design aid: ?hold=1 freezes the redirect --}}
<!DOCTYPE html>
<html lang="fa" dir="rtl" class="antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @unless($hold)<meta http-equiv="refresh" content="10;url={{ $redirectUrl }}">@endunless
    <title>سامانه شما آماده شد - {{ $brandTitle }}</title>

    @if(function_exists('is_panel_indexing_blocked') && is_panel_indexing_blocked())
        <meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="yk-checkout yk-dots min-h-screen flex flex-col bg-gray-50 dark:bg-gray-950 font-sans text-gray-800 dark:text-gray-100">
    @include('themes.yekja-website.partials.portal-topbar')

    <main class="w-full my-auto max-w-lg mx-auto px-4 sm:px-6 pb-10 pt-2 sm:pt-8">
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs">
            {{-- Brand row --}}
            <div class="flex items-center justify-between gap-3 px-5 sm:px-7 py-4 border-b border-gray-100 dark:border-gray-700/50">
                @if($brandLogo)
                    <img src="{{ asset('storage/' . $brandLogo) }}" alt="{{ $brandTitle }}" class="h-7 w-auto max-w-[140px] object-contain">
                @else
                    <span class="text-xs font-bold text-gray-500 dark:text-gray-400 truncate">{{ $brandTitle }}</span>
                @endif
                <x-ui.badge variant="emerald" dot>آماده‌سازی کامل</x-ui.badge>
            </div>

            {{-- Success header --}}
            <div class="px-5 sm:px-7 pt-7 pb-6 text-center">
                <div class="size-14 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mx-auto mb-4">
                    <svg class="size-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white">
                    {{ $userName ? '' . $userName : '، ' }} <br>
                    سامانه شما با موفقیت آماده شد
                </h1>
                <p class="mt-2 text-xs sm:text-sm text-gray-500 dark:text-gray-400 leading-relaxed">
                    پایگاه داده اختصاصی، ماژول‌ها و میزکار شما پیکربندی و فعال شدند.
                </p>
            </div>

            {{-- Completed steps --}}
            <ul class="mx-5 sm:mx-7 mb-6 divide-y divide-gray-100 dark:divide-gray-700/50 border-y border-gray-100 dark:border-gray-700/50 text-xs">
                @foreach(['تخصیص زیردامنه و فضای ابری' => 'فعال', 'پیکربندی پایگاه داده و کاربر مدیر' => 'انجام شد', 'فعال‌سازی ماژول‌ها و لایسنس پکیج' => 'آماده'] as $label => $state)
                    <li class="flex items-center justify-between gap-3 py-3">
                        <div class="flex items-center gap-2.5 min-w-0 font-bold text-gray-900 dark:text-white">
                            <span class="size-6 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            </span>
                            <span class="truncate">{{ $label }}</span>
                        </div>
                        <x-ui.badge variant="emerald">{{ $state }}</x-ui.badge>
                    </li>
                @endforeach
            </ul>

            {{-- Countdown to dashboard --}}
            <div class="px-5 sm:px-7 pb-5 space-y-2">
                <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                    <span>انتقال به میزکار</span>
                    <span><span id="countdown-sec" class="font-black text-gray-900 dark:text-white tabular-nums">۱۰</span> ثانیه</span>
                </div>
                <div class="w-full h-2 rounded-full bg-gray-100 dark:bg-gray-700/60 overflow-hidden">
                    <div id="progress-bar-el" class="h-full rounded-full bg-indigo-600 dark:bg-indigo-400 transition-[width] duration-1000 ease-linear" style="width: 100%;"></div>
                </div>
            </div>

            <div class="px-5 sm:px-7 pb-6">
                <a id="btn-dashboard" href="{{ $redirectUrl }}"
                   class="yk-btn-gold h-12 w-full inline-flex items-center justify-center gap-2 rounded-xl text-sm font-black transition-all active:scale-[0.99] cursor-pointer">
                    <span>ورود مستقیم به داشبورد سامانه</span>
                    <svg class="size-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                </a>
            </div>

            <div class="px-5 sm:px-7 py-4 border-t border-gray-100 dark:border-gray-700/50 text-center text-xs text-gray-400 dark:text-gray-500">
                اتصال امن برقرار شد • سامانه ابری CRM
            </div>
        </div>
    </main>

    <script>
        (function () {
            var targetUrl = @json($redirectUrl);
            var total = 10;
            var remaining = total;
            var numEl = document.getElementById('countdown-sec');
            var barEl = document.getElementById('progress-bar-el');
            var btn = document.getElementById('btn-dashboard');
            var redirected = false;
            var farsiDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

            function toPersianDigits(n) {
                return (n + '').replace(/\d/g, function (x) { return farsiDigits[x]; });
            }

            function doRedirect() {
                if (redirected) return;
                redirected = true;
                // block a second click while the dashboard loads
                if (btn) btn.classList.add('opacity-60', 'pointer-events-none');
                if (targetUrl) window.location.replace(targetUrl);
            }

            if (@json($hold)) return;
            var timer = setInterval(function () {
                remaining--;
                if (numEl) numEl.textContent = toPersianDigits(Math.max(0, remaining));
                if (barEl) barEl.style.width = Math.max(0, (remaining / total) * 100) + '%';
                if (remaining <= 0) {
                    clearInterval(timer);
                    doRedirect();
                }
            }, 1000);

            if (btn) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    doRedirect();
                });
            }
        })();
    </script>
</body>
</html>

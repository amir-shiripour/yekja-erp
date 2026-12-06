@php
    use Modules\Clients\App\Services\ClientPortalConfigService;$portalData = $portal ?? app(ClientPortalConfigService::class)
        ->buildLayoutViewData(auth('client')->user(), request());

    $labelPlural        = $portalData['labelPlural'];
    $branding           = $portalData['branding'];
    $appearance         = $portalData['appearance'] ?? [];
    $portalTitle        = $branding['title'];
    $portalSubtitle     = $branding['subtitle'];
    $portalFooterText   = $branding['footer_text'];
    $showFooter         = (bool) ($appearance['show_footer'] ?? true);
    $portalLogoUrl      = (string) ($appearance['logo_url'] ?? '');
    $defaultThemeMode   = (string) ($appearance['default_theme_mode'] ?? 'system');

    $access             = $portalData['access'];
    $maintenanceEnabled = $access['maintenance_enabled'];
    $maintenanceTitle   = $access['maintenance_title'];
    $maintenanceMessage = $access['maintenance_message'];
    $showAccountLogout  = $access['show_logout'];
    $blockedMessage     = $access['blocked_message'];
    $isClientBlocked    = $portalData['isBlocked'];
@endphp
    <!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? ($portalTitle ?: 'پنل ' . $labelPlural) }} | {{ $portalSubtitle ?: config('app.name') }}</title>

    @vite(['resources/css/app.css','resources/js/app.js'])
    @livewireStyles
    <script>
        try {
            const t = localStorage.getItem('theme');
            const def = @js($defaultThemeMode);
            const mode = (t === 'dark' || t === 'light') ? t : def;
            document.documentElement.classList.toggle('dark', mode === 'dark' || (mode === 'system' && matchMedia('(prefers-color-scheme: dark)').matches));
        } catch (e) {
        }
    </script>
    @include('themes.client-portal.partials.tokens')
    <style>
        body {
            font-family: 'IRANYekanX', sans-serif;
            background-color: var(--color-bg);
        }

        :root.dark body {
            background-color: var(--color-gray-950);
        }
    </style>
</head>
<body
    class="h-full text-gray-900 dark:text-gray-100 antialiased selection:bg-(--portal-primary) selection:text-(--portal-on-primary)">
<div class="min-h-screen flex flex-col">

    {{-- Placeholder header hidden by shell.blade.php (keeps layout compatibility for views extending clients::layouts.client) --}}
    <header class="hidden"></header>

    <main class="flex-1 py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
            @auth('client')
                @if($maintenanceEnabled)
                    <div class="min-h-[70vh] flex items-center justify-center p-4">
                        <div
                            class="w-full max-w-lg rounded-(--portal-radius) bg-white dark:bg-gray-900 p-8 sm:p-10 text-center shadow-(--portal-shadow) space-y-5">
                            @if($portalLogoUrl !== '')
                                <img src="{{ $portalLogoUrl }}" alt="{{ $portalTitle ?: $labelPlural }}"
                                     class="mx-auto size-14 rounded-full object-cover shadow-(--portal-shadow)">
                            @else
                                <span
                                    class="mx-auto grid size-14 place-items-center rounded-full bg-amber-100 text-amber-700">
                                    <svg class="size-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.64l-7.5-13a1 1 0 00-1.72 0z"/>
                                    </svg>
                                </span>
                            @endif
                            <div class="space-y-2">
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $portalTitle ?: ('پنل ' . $labelPlural) }}</p>
                                <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">{{ $maintenanceTitle }}</h1>
                                <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">{{ $maintenanceMessage }}</p>
                            </div>
                            @if($showAccountLogout)
                                <form method="POST" action="{{ route('client.logout') }}" class="pt-2">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center gap-2 rounded-full bg-(--portal-tint) px-5 py-2.5 text-xs font-semibold text-(--portal-tint-ink) hover:opacity-90 transition-opacity cursor-pointer">
                                        خروج از حساب کاربری
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @elseif($isClientBlocked)
                    <div class="min-h-[70vh] flex items-center justify-center p-4">
                        <div
                            class="w-full max-w-lg rounded-(--portal-radius) bg-white dark:bg-gray-900 p-8 sm:p-10 text-center shadow-(--portal-shadow) space-y-5">
                            <span
                                class="mx-auto grid size-14 place-items-center rounded-full bg-rose-100 text-rose-700">
                                <svg class="size-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                </svg>
                            </span>
                            <div class="space-y-2">
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $portalTitle ?: ('پنل ' . $labelPlural) }}</p>
                                <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">محدودیت دسترسی به
                                    پرتال</h1>
                                <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">{{ $blockedMessage }}</p>
                            </div>
                            @if($showAccountLogout)
                                <form method="POST" action="{{ route('client.logout') }}" class="pt-2">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center gap-2 rounded-full bg-rose-100 px-5 py-2.5 text-xs font-semibold text-rose-700 hover:bg-rose-200 transition-colors cursor-pointer">
                                        خروج از حساب کاربری
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @else
                    @yield('content')
                @endif
            @else
                @yield('content')
            @endauth
        </div>
    </main>

    @if($showFooter)
        <footer class="mt-auto py-6">
            <div class="mx-auto max-w-7xl px-4 text-center sm:px-6 lg:px-8">
                <p class="text-xs text-gray-600 dark:text-gray-400">
                    @if($portalFooterText !== '')
                        {{ $portalFooterText }}
                    @else
                        &copy; {{ date('Y') }} {{ $portalTitle ?: config('app.name') }}. تمامی حقوق محفوظ است.
                    @endif
                </p>
            </div>
        </footer>
    @endif
</div>

@auth('client')
    @php
        $termsGate        = $portalData['termsGate'];
        $isForcedPage     = $termsGate['isForcedPage'];
        $showTermsModal   = $termsGate['show'];
        $termsPayload     = $termsGate['terms'];
        $termsVersion     = $termsPayload['version'];
        $termsTitle       = $termsPayload['title'];
        $termsContent     = $termsPayload['content'];
        $termsBtnAccept   = $termsPayload['btn_accept'];
        $termsBtnLater    = $termsPayload['btn_later'];
        $termsAllowLater  = $termsPayload['allow_later'];
        $termsForceScroll = $termsPayload['force_scroll'];
    @endphp

    @if($showTermsModal)
        <div x-data="{
                open: true,
                loading: false,
                forceScroll: {{ $termsForceScroll ? 'true' : 'false' }},
                allowLater: {{ $termsAllowLater ? 'true' : 'false' }},
                isForcedPage: {{ $isForcedPage ? 'true' : 'false' }},
                hasScrolledToBottom: {{ $termsForceScroll ? 'false' : 'true' }},
                version: '{{ $termsVersion }}',
                init() {
                    if (!this.isForcedPage && this.allowLater && sessionStorage.getItem('terms_dismissed_' + this.version)) {
                        this.open = false;
                        return;
                    }
                    this.$nextTick(() => this.checkScroll());
                },
                checkScroll() {
                    if (!this.forceScroll) {
                        this.hasScrolledToBottom = true;
                        return;
                    }
                    let el = this.$refs.termsBody;
                    if (!el) return;
                    if (el.scrollHeight <= el.clientHeight + 10 || el.scrollTop + el.clientHeight >= el.scrollHeight - 15) {
                        this.hasScrolledToBottom = true;
                    }
                },
                acceptTerms() {
                    if (!this.hasScrolledToBottom || this.loading) return;
                    this.loading = true;
                    fetch('{{ route('client.terms.accept') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            this.open = false;
                        } else {
                            alert(data.message || 'خطا در ثبت قوانین');
                        }
                    })
                    .catch(() => alert('خطایی در ارتباط با سرور رخ داد.'))
                    .finally(() => { this.loading = false; });
                },
                readLater() {
                    if (!this.allowLater) return;
                    sessionStorage.setItem('terms_dismissed_' + this.version, 'true');
                    this.open = false;
                }
            }"
             x-show="open"
             x-cloak
             class="fixed inset-0 z-50 overflow-y-auto"
             style="display: none;">
            <div x-show="open" x-transition.opacity class="fixed inset-0 bg-black/50 backdrop-blur-md"></div>
            <div class="flex min-h-full items-center justify-center p-4 sm:p-6">
                <div x-show="open"
                     class="relative overflow-hidden rounded-(--portal-radius) bg-white dark:bg-gray-900 text-right shadow-2xl w-full max-w-2xl flex flex-col max-h-[85vh]">
                    <div
                        class="px-6 py-5 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between shrink-0">
                        <div class="flex items-center gap-3">
                            <span
                                class="size-10 rounded-full bg-(--portal-tint) text-(--portal-tint-ink) flex items-center justify-center shrink-0">
                                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </span>
                            <div>
                                <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $termsTitle }}</h3>
                                <span
                                    class="text-[11px] text-gray-500 dark:text-gray-400">نسخه {{ $termsVersion }}</span>
                            </div>
                        </div>
                        @if($termsAllowLater)
                            <button type="button" @click="readLater"
                                    class="text-gray-400 hover:text-gray-600 p-1.5 rounded-full hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        @endif
                    </div>

                    <div x-ref="termsBody" @scroll="checkScroll()"
                         class="p-6 overflow-y-auto flex-1 text-sm text-gray-700 dark:text-gray-300 leading-relaxed prose dark:prose-invert max-w-none space-y-4">
                        @if(!empty($termsContent))
                            {!! $termsContent !!}
                        @else
                            <p class="text-gray-500 text-center py-6">متن قوانینی ثبت نشده است.</p>
                        @endif
                    </div>

                    <div
                        class="px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row items-center justify-between gap-3 shrink-0">
                        @if($termsForceScroll)
                            <div class="text-xs text-amber-600 dark:text-amber-400 flex items-center gap-1.5"
                                 x-show="!hasScrolledToBottom">
                                <svg class="size-4 shrink-0 animate-bounce" fill="none" viewBox="0 0 24 24"
                                     stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                                </svg>
                                <span>لطفاً متن قوانین را تا انتها مطالعه کنید.</span>
                            </div>
                        @else
                            <div></div>
                        @endif

                        <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
                            @if($termsAllowLater)
                                <button type="button" @click="readLater"
                                        class="w-full sm:w-auto px-5 py-2.5 rounded-full bg-gray-100 dark:bg-gray-800 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-200 transition-colors cursor-pointer">
                                    {{ $termsBtnLater }}
                                </button>
                            @endif
                            <button type="button" @click="acceptTerms()" :disabled="!hasScrolledToBottom || loading"
                                    class="w-full sm:w-auto px-6 py-2.5 rounded-full bg-(--portal-primary) text-(--portal-on-primary) text-xs font-semibold hover:bg-(--portal-primary-strong) transition-colors disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer">
                                {{ $termsBtnAccept }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endauth

@livewireScripts
@livewireScriptConfig
</body>
</html>

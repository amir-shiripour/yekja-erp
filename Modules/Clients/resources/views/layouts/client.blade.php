{{-- clients::layouts.client --}}
@php
    $portalData = $portal ?? app(\Modules\Clients\App\Services\ClientPortalConfigService::class)
        ->buildLayoutViewData(auth('client')->user(), request());

    $labelPlural        = $portalData['labelPlural'];
    $branding           = $portalData['branding'];
    $appearance         = $portalData['appearance'] ?? [];
    $portalTitle        = $branding['title'];
    $portalSubtitle     = $branding['subtitle'];
    $portalFooterText   = $branding['footer_text'];
    $portalCustomCss    = $branding['custom_css'];
    $showFooter         = (bool) ($appearance['show_footer'] ?? true);
    $portalLogoUrl      = (string) ($appearance['logo_url'] ?? '');
    $defaultThemeMode   = (string) ($appearance['default_theme_mode'] ?? 'system');
    $logoGradient       = $portalData['logoGradient'];

    $access             = $portalData['access'];
    $maintenanceEnabled = $access['maintenance_enabled'];
    $maintenanceTitle   = $access['maintenance_title'];
    $maintenanceMessage = $access['maintenance_message'];
    $showAccountLogout  = $access['show_logout'];
    $blockedMessage     = $access['blocked_message'];

    $clientGuardUser    = $portalData['clientUser'];
    $isClientBlocked    = $portalData['isBlocked'];

    $ann                = $portalData['announcement'];
    $annEnabled         = $ann['enabled'];
    $annVariant         = $ann['variant'];
    $annTitle           = $ann['title'];
    $annBody            = $ann['body'];
    $annCtaLabel        = $ann['cta_label'];
    $annCtaUrl          = $ann['cta_url'];
    $annDismissible     = $ann['dismissible'];

    $sup                = $portalData['support'];
    $supportEnabled     = $sup['enabled'];
    $supportLabel       = $sup['label'];
    $supportPhone       = $sup['phone'];
    $supportWhatsapp    = $sup['whatsapp'];
    $supportTelegram    = $sup['telegram'];
    $supportEmail       = $sup['email'];
    $supportHours       = $sup['hours'];
@endphp
    <!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? ($portalTitle ?: 'پنل ' . $labelPlural) }} | {{ config('app.name') }}</title>

    @vite(['resources/css/app.css','resources/js/app.js'])
    @livewireStyles
    <style>
        body { font-family: 'IRANYekanX', sans-serif; }
        @if($portalCustomCss !== '')
            {!! $portalCustomCss !!}
        @endif
    </style>
</head>
<body class="h-full bg-gray-50 dark:bg-gray-950 text-gray-900 dark:text-gray-100 antialiased selection:bg-indigo-500 selection:text-white">
<div class="min-h-screen flex flex-col">

    {{-- هدر سایت --}}
    <header class="sticky top-0 z-40 w-full border-b border-gray-200 dark:border-gray-800 bg-white/80 dark:bg-gray-900/80 backdrop-blur-md transition-colors">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between">

                {{-- بخش لوگو و عنوان --}}
                <div class="flex items-center gap-3">
                    @if($portalLogoUrl !== '')
                        <img src="{{ $portalLogoUrl }}" alt="{{ $portalTitle ?: ('پنل ' . $labelPlural) }}" class="h-10 w-10 shrink-0 rounded-xl object-cover bg-white shadow-lg">
                    @else
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br {{ $logoGradient }} text-white shadow-lg">
                            {{-- آیکون کاربر --}}
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                    @endif
                    <div class="flex flex-col justify-center">
                        <h1 class="text-sm font-bold text-gray-900 dark:text-white">
                            {{ $portalTitle !== '' ? $portalTitle : ('پنل ' . $labelPlural) }}
                        </h1>
                        <span class="text-[10px] text-gray-500 dark:text-gray-400 font-medium">
                            {{ $portalSubtitle !== '' ? $portalSubtitle : config('app.name') }}
                        </span>
                    </div>
                </div>

                {{-- بخش پروفایل و خروج --}}
                @auth('client')
                    <div class="flex items-center gap-4">
                        {{-- نام کاربر (فقط دسکتاپ) --}}
                        <div class="hidden md:flex flex-col items-end">
                            <span class="text-sm font-medium text-gray-800 dark:text-gray-200">
                                {{ $clientGuardUser->full_name }}
                            </span>
                            <span class="text-[10px] text-gray-500 dark:text-gray-400 dir-ltr">
                                {{ $clientGuardUser->username }}
                            </span>
                        </div>

                        @if($showAccountLogout)
                            {{-- دیوایدر عمودی --}}
                            <div class="hidden md:block h-8 w-px bg-gray-200 dark:bg-gray-700"></div>

                            {{-- دکمه خروج --}}
                            <form method="POST" action="{{ route('client.logout') }}">
                                @csrf
                                <button type="submit"
                                        class="group flex items-center gap-2 rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-600 transition-all hover:bg-red-100 hover:text-red-700 dark:bg-red-900/10 dark:text-red-400 dark:hover:bg-red-900/20"
                                        title="خروج از حساب">
                                    <svg class="h-4 w-4 transition-transform group-hover:-translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                    <span class="hidden sm:inline">خروج</span>
                                </button>
                            </form>
                        @endif
                    </div>
                @endauth
            </div>
        </div>
    </header>

    {{-- محتوای اصلی --}}
    <main class="flex-1 py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
            @auth('client')
                @if($maintenanceEnabled)
                    <div class="max-w-xl mx-auto my-10 rounded-3xl bg-white dark:bg-gray-900 border border-amber-200 dark:border-amber-800/50 p-8 text-center shadow-lg space-y-4">
                        <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.64l-7.5-13a1 1 0 00-1.72 0z"/>
                            </svg>
                        </div>
                        <h2 class="text-lg font-black text-gray-900 dark:text-white">{{ $maintenanceTitle }}</h2>
                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">{{ $maintenanceMessage }}</p>
                    </div>
                @elseif($isClientBlocked)
                    <div class="max-w-xl mx-auto my-10 rounded-3xl bg-white dark:bg-gray-900 border border-rose-200 dark:border-rose-800/50 p-8 text-center shadow-lg space-y-4">
                        <div class="w-14 h-14 mx-auto rounded-2xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                            </svg>
                        </div>
                        <h2 class="text-lg font-black text-gray-900 dark:text-white">محدودیت دسترسی به پرتال</h2>
                        <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">{{ $blockedMessage }}</p>
                    </div>
                @else
                    @if($annEnabled && ($annTitle !== '' || $annBody !== ''))
                        @php
                            $annStyles = match ($annVariant) {
                                'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900 dark:bg-emerald-950/40 dark:border-emerald-800/50 dark:text-emerald-200',
                                'warning' => 'bg-amber-50 border-amber-200 text-amber-900 dark:bg-amber-950/40 dark:border-amber-800/50 dark:text-amber-200',
                                'danger'  => 'bg-rose-50 border-rose-200 text-rose-900 dark:bg-rose-950/40 dark:border-rose-800/50 dark:text-rose-200',
                                default   => 'bg-blue-50 border-blue-200 text-blue-900 dark:bg-blue-950/40 dark:border-blue-800/50 dark:text-blue-200',
                            };
                            $annKey = 'portal_ann_' . md5($annTitle . '|' . $annBody);
                        @endphp
                        <div x-data="{ shown: true }"
                             x-init="if ({{ $annDismissible ? 'true' : 'false' }} && sessionStorage.getItem('{{ $annKey }}')) shown = false;"
                             x-show="shown"
                             x-cloak
                             class="rounded-2xl border p-4 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $annStyles }}">
                            <div class="flex items-start gap-3 min-w-0">
                                <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                                </svg>
                                <div class="min-w-0">
                                    @if($annTitle !== '')
                                        <div class="text-sm font-black">{{ $annTitle }}</div>
                                    @endif
                                    @if($annBody !== '')
                                        <p class="text-xs opacity-90 mt-0.5 leading-relaxed">{{ $annBody }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0 justify-end">
                                @if($annCtaLabel !== '' && $annCtaUrl !== '' && preg_match('/^(https?:\/\/|\/)/i', $annCtaUrl))
                                    <a href="{{ $annCtaUrl }}" target="_blank" rel="noopener noreferrer"
                                       class="px-3.5 py-2 rounded-xl bg-white/90 dark:bg-gray-900/60 text-xs font-bold shadow-2xs hover:bg-white transition-colors">
                                        {{ $annCtaLabel }}
                                    </a>
                                @endif
                                @if($annDismissible)
                                    <button type="button"
                                            @click="shown = false; sessionStorage.setItem('{{ $annKey }}', '1')"
                                            aria-label="بستن"
                                            class="p-1.5 rounded-lg hover:bg-black/5 dark:hover:bg-white/10 transition-colors cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endif
                    @yield('content')
                @endif
            @else
                @yield('content')
            @endauth
        </div>
    </main>

    {{-- فوتر --}}
    @if($showFooter)
        <footer class="mt-auto border-t border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 py-6">
            <div class="mx-auto max-w-7xl px-4 text-center sm:px-6 lg:px-8">
                <p class="text-xs text-gray-500 dark:text-gray-400">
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
    @if($supportEnabled && !$maintenanceEnabled && !$isClientBlocked)
        <div x-data="{ openSupport: false }" @click.outside="openSupport = false" class="fixed bottom-5 left-5 z-40">
            <div x-show="openSupport" x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                 class="mb-3 w-72 rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 shadow-2xl p-4 space-y-3 text-right">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-2.5">
                    <div>
                        <div class="text-xs font-black text-gray-900 dark:text-white">{{ $supportLabel }}</div>
                        @if($supportHours !== '')
                            <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">{{ $supportHours }}</div>
                        @endif
                    </div>
                    <button type="button" @click="openSupport = false" class="text-gray-400 hover:text-gray-600 p-1 rounded-lg cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="space-y-2 text-xs">
                    @if($supportPhone !== '')
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $supportPhone) }}"
                           class="flex items-center justify-between p-2.5 rounded-xl bg-gray-50 dark:bg-gray-800/70 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 text-gray-800 dark:text-gray-200 font-bold transition-colors">
                            <span>تماس تلفنی</span>
                            <span dir="ltr" class="font-mono text-[11px] text-indigo-600 dark:text-indigo-400">{{ $supportPhone }}</span>
                        </a>
                    @endif
                    @if($supportWhatsapp !== '')
                        @php $waHref = str_starts_with($supportWhatsapp, 'http') ? $supportWhatsapp : ('https://wa.me/' . preg_replace('/[^0-9]/', '', $supportWhatsapp)); @endphp
                        <a href="{{ $waHref }}" target="_blank" rel="noopener noreferrer"
                           class="flex items-center justify-between p-2.5 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 hover:bg-emerald-100/70 text-emerald-700 dark:text-emerald-300 font-bold transition-colors">
                            <span>گفتگو در واتساپ</span>
                            <span class="text-[11px]">ارسال پیام</span>
                        </a>
                    @endif
                    @if($supportTelegram !== '')
                        @php $tgHref = str_starts_with($supportTelegram, 'http') ? $supportTelegram : ('https://t.me/' . ltrim($supportTelegram, '@')); @endphp
                        <a href="{{ $tgHref }}" target="_blank" rel="noopener noreferrer"
                           class="flex items-center justify-between p-2.5 rounded-xl bg-sky-50/70 dark:bg-sky-950/30 hover:bg-sky-100/70 text-sky-700 dark:text-sky-300 font-bold transition-colors">
                            <span>پشتیبانی تلگرام</span>
                            <span dir="ltr" class="font-mono text-[11px]">{{ '@' . ltrim($supportTelegram, '@') }}</span>
                        </a>
                    @endif
                    @if($supportEmail !== '')
                        <a href="mailto:{{ $supportEmail }}"
                           class="flex items-center justify-between p-2.5 rounded-xl bg-gray-50 dark:bg-gray-800/70 hover:bg-gray-100 text-gray-700 dark:text-gray-200 font-bold transition-colors">
                            <span>ایمیل پشتیبانی</span>
                            <span dir="ltr" class="font-mono text-[11px] truncate max-w-[140px]">{{ $supportEmail }}</span>
                        </a>
                    @endif
                </div>
            </div>

            <button type="button"
                    @click="openSupport = !openSupport"
                    class="h-11 px-4 rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black shadow-xl shadow-indigo-600/30 inline-flex items-center gap-2 transition-all active:scale-95 cursor-pointer">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
                <span>{{ $supportLabel }}</span>
            </button>
        </div>
    @endif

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
                    // در صفحات دارای نمایش اجباری، به sessionStorage وابسته نیست و در هر بار ورود باز می‌شود
                    if (!this.isForcedPage && this.allowLater && sessionStorage.getItem('terms_dismissed_' + this.version)) {
                        this.open = false;
                        return;
                    }
                    this.$nextTick(() => {
                        this.checkScroll();
                    });
                },
                checkScroll() {
                    if (!this.forceScroll) {
                        this.hasScrolledToBottom = true;
                        return;
                    }
                    let el = this.$refs.termsBody;
                    if (!el) return;
                    // اگر طول متن کم باشد و نیاز به اسکرول نداشته باشد
                    if (el.scrollHeight <= el.clientHeight + 10) {
                        this.hasScrolledToBottom = true;
                    } else {
                        if (el.scrollTop + el.clientHeight >= el.scrollHeight - 15) {
                            this.hasScrolledToBottom = true;
                        }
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
                    .catch(err => {
                        console.error(err);
                        alert('خطایی در ارتباط با سرور رخ داد.');
                    })
                    .finally(() => {
                        this.loading = false;
                    });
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

            {{-- پس زمینه تاریک و تار (Backdrop) --}}
            <div x-show="open"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-gray-950/70 backdrop-blur-md transition-opacity"></div>

            {{-- کارت مودال --}}
            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-6">
                <div x-show="open"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-4"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-200"
                     x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                     x-transition:leave-end="opacity-0 scale-95 translate-y-4"
                     class="relative transform overflow-hidden rounded-3xl bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 text-right shadow-2xl transition-all w-full max-w-2xl flex flex-col max-h-[85vh]">

                    {{-- هدر مودال --}}
                    <div class="px-6 py-5 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between bg-gray-50/80 dark:bg-gray-900/80 shrink-0">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-100 dark:border-indigo-900/50 flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                    {{ $termsTitle }}
                                </h3>
                                <span class="text-[11px] text-gray-400">نسخه {{ $termsVersion }}</span>
                            </div>
                        </div>

                        @if($termsAllowLater)
                            <button type="button" @click="readLater" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors p-1.5 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-800">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        @endif
                    </div>

                    {{-- بدنه اصلی متنی با اسکرول --}}
                    <div x-ref="termsBody"
                         @scroll="checkScroll()"
                         class="p-6 overflow-y-auto flex-1 text-sm text-gray-700 dark:text-gray-300 leading-relaxed prose dark:prose-invert max-w-none space-y-4">
                        @if(!empty($termsContent))
                            {!! $termsContent !!}
                        @else
                            <p class="text-gray-500 text-center py-6">متن قوانینی ثبت نشده است.</p>
                        @endif
                    </div>

                    {{-- فوتر و دکمه‌ها --}}
                    <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-900/50 flex flex-col sm:flex-row items-center justify-between gap-3 shrink-0">
                        @if($termsForceScroll)
                            <div class="text-xs text-amber-600 dark:text-amber-400 flex items-center gap-1.5" x-show="!hasScrolledToBottom">
                                <svg class="w-4 h-4 shrink-0 animate-bounce" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                                <span>لطفاً متن قوانین را تا انتها مطالعه کنید.</span>
                            </div>
                        @else
                            <div></div>
                        @endif

                        <div class="flex items-center gap-3 w-full sm:w-auto mr-auto justify-end">
                            @if($termsAllowLater)
                                <button type="button"
                                        @click="readLater"
                                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-all">
                                    {{ $termsBtnLater }}
                                </button>
                            @endif

                            <button type="button"
                                    @click="acceptTerms()"
                                    :disabled="!hasScrolledToBottom || loading"
                                    class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700 shadow-lg shadow-indigo-600/30 transition-all disabled:opacity-50 disabled:cursor-not-allowed disabled:shadow-none flex items-center justify-center gap-2">
                                <template x-if="loading">
                                    <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                </template>
                                <span>{{ $termsBtnAccept }}</span>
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

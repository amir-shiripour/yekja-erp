@php
    $labelPlural = config('clients.labels.plural', 'مشتریان');
    $labelSingular = config('clients.labels.singular', 'مشتری');
    $title = 'مرکز کنترل داشبورد و پرتال ' . $labelPlural;
    $cancelUrl = Route::has('user.clients.index') ? route('user.clients.index') : url()->previous();
    $authUser = auth()->user();
    $activeTabVal = $activeTab ?? 'branding';
    $portalTitleVal = $portalTitle ?? '';
    $portalSubtitleVal = $portalSubtitle ?? '';
    $portalThemeColorVal = $portalThemeColor ?? 'indigo';
    $heroEnabledVal = $heroEnabled ?? true;
    $welcomeTitleVal = $welcomeTitle ?? 'خوش آمدید، {name}';
    $welcomeSubtitleVal = $welcomeSubtitle ?? '';
    $showStatusBadgeVal = $showStatusBadge ?? true;
    $footerTextVal = $footerText ?? '';
    $customCssVal = $customCss ?? '';

    $showAppointmentsVal = $showAppointments ?? true;
    $showServicesOrdersVal = $showServicesOrders ?? true;
    $showInvoicesVal = $showInvoices ?? true;
    $showPaymentsVal = $showPayments ?? true;
    $showMarketVal = $showMarket ?? true;
    $showTicketsVal = $showTickets ?? true;
    $showQuickAccessVal = $showQuickAccess ?? true;
    $showPendingPaymentAlertVal = $showPendingPaymentAlert ?? true;
    $customQuickLinksVal = is_array($customQuickLinks ?? null) ? $customQuickLinks : [];

    $announcementEnabledVal = $announcementEnabled ?? false;
    $announcementVariantVal = $announcementVariant ?? 'info';
    $announcementTitleVal = $announcementTitle ?? '';
    $announcementBodyVal = $announcementBody ?? '';
    $announcementCtaLabelVal = $announcementCtaLabel ?? '';
    $announcementCtaUrlVal = $announcementCtaUrl ?? '';
    $announcementDismissibleVal = $announcementDismissible ?? true;

    $supportEnabledVal = $supportEnabled ?? false;
    $supportLabelVal = $supportLabel ?? 'پشتیبانی آنلاین';
    $supportPhoneVal = $supportPhone ?? '';
    $supportWhatsappVal = $supportWhatsapp ?? '';
    $supportTelegramVal = $supportTelegram ?? '';
    $supportEmailVal = $supportEmail ?? '';
    $supportHoursVal = $supportHours ?? '';

    $maintenanceEnabledVal = $maintenanceEnabled ?? false;
    $maintenanceTitleVal = $maintenanceTitle ?? 'پرتال در حال بروزرسانی است';
    $maintenanceMessageVal = $maintenanceMessage ?? '';
    $allowProfileEditVal = $allowProfileEdit ?? true;
    $allowPasswordChangeVal = $allowPasswordChange ?? true;
    $showAccountLogoutVal = $showAccountLogout ?? true;
    $blockedStatusKeysVal = is_array($blockedStatusKeys ?? null) ? $blockedStatusKeys : [];
    $blockedMessageVal = $blockedMessage ?? '';

    $termsEnabledVal = $termsEnabled ?? false;
    $termsTitleVal = $termsTitle ?? 'قوانین و مقررات استفاده از پرتال';
    $termsContentVal = $termsContent ?? '';
    $termsVersionVal = $termsVersion ?? '1.0';
    $termsBtnAcceptVal = $termsBtnAccept ?? 'قوانین را می‌پذیرم';
    $termsBtnLaterVal = $termsBtnLater ?? 'بعداً می‌خوانم';
    $termsAllowLaterVal = $termsAllowLater ?? true;
    $termsForceScrollVal = $termsForceScroll ?? true;
    $termsForceAppointmentShowVal = $termsForceAppointmentShow ?? false;
    $termsForceBookingPaymentShowVal = $termsForceBookingPaymentShow ?? false;
    $termsForceInvoicesShowVal = $termsForceInvoicesShow ?? false;
    $termsForceProfileShowVal = $termsForceProfileShow ?? false;

    $statusOptionsVal = is_array($statusOptions ?? null) ? $statusOptions : [];
    $termsStatsVal = is_array($termsStats ?? null) ? $termsStats : [
        'totalClients' => 0,
        'acceptedCount' => 0,
        'acceptancePercent' => 0,
    ];

    $faNum = function ($val): string {
        return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], (string) $val);
    };

    $inputClass = 'w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-4 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-900 focus:ring-2 focus:ring-indigo-500/20 outline-hidden transition-all';
    $textareaClass = 'w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-4 py-2.5 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-900 focus:ring-2 focus:ring-indigo-500/20 outline-hidden transition-all';
    $labelClass = 'block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5';

    $quickAccessGroups = [
        [
            'title' => 'تنظیمات ' . $labelPlural,
            'items' => array_values(array_filter([
                Route::has('user.clients.index') ? [
                    'label' => 'لیست ' . $labelPlural,
                    'description' => 'مشاهده و مدیریت پرونده‌های فعال',
                    'href' => route('user.clients.index'),
                    'variant' => 'indigo',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
                ] : null,
                Route::has('user.settings.clients.forms') ? [
                    'label' => 'فرم‌ساز',
                    'description' => 'طراحی و تنظیم فیلدهای سفارشی پرونده',
                    'href' => route('user.settings.clients.forms'),
                    'variant' => 'sky',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
                ] : null,
                Route::has('user.settings.clients.auth') ? [
                    'label' => 'احراز هویت پرتال',
                    'description' => 'تنظیمات ورود با رمز یا کد یک‌بارمصرف',
                    'href' => route('user.settings.clients.auth'),
                    'variant' => 'purple',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>',
                ] : null,
                Route::has('user.settings.clients.statuses') ? [
                    'label' => 'وضعیت‌ها',
                    'description' => 'مدیریت برچسب‌ها و رنگ وضعیت پرونده',
                    'href' => route('user.settings.clients.statuses'),
                    'variant' => 'amber',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>',
                ] : null,
            ])),
        ],
    ];

    $tabsConfig = [
        [
            'key' => 'branding',
            'label' => 'برندینگ و ظاهر',
            'short' => 'برندینگ',
            'icon' => '<svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>',
        ],
        [
            'key' => 'modules',
            'label' => 'ماژول‌ها و ویجت‌ها',
            'short' => 'ماژول‌ها',
            'badge' => count($customQuickLinksVal) > 0 ? $faNum(count($customQuickLinksVal)) : null,
            'icon' => '<svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>',
        ],
        [
            'key' => 'announcement',
            'label' => 'اطلاعیه و پشتیبانی',
            'short' => 'اطلاعیه',
            'icon' => '<svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>',
        ],
        [
            'key' => 'access',
            'label' => 'دسترسی و امنیت',
            'short' => 'امنیت',
            'icon' => '<svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>',
        ],
        [
            'key' => 'terms',
            'label' => 'قوانین و مقررات',
            'short' => 'قوانین',
            'icon' => '<svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
        ],
    ];

    $themeSwatches = [
        'charcoal'=> ['label' => 'مینیمال تیره', 'swatch' => 'bg-zinc-900', 'hero' => 'from-zinc-800 to-zinc-950'],
        'indigo'  => ['label' => 'نیلی', 'swatch' => 'bg-indigo-600', 'hero' => 'from-indigo-600 to-violet-700'],
        'emerald' => ['label' => 'زمردی', 'swatch' => 'bg-emerald-600', 'hero' => 'from-emerald-600 to-teal-700'],
        'blue'    => ['label' => 'آبی', 'swatch' => 'bg-blue-600', 'hero' => 'from-blue-600 to-indigo-700'],
        'violet'  => ['label' => 'بنفش', 'swatch' => 'bg-violet-600', 'hero' => 'from-violet-600 to-purple-700'],
        'rose'    => ['label' => 'رز', 'swatch' => 'bg-rose-600', 'hero' => 'from-rose-600 to-pink-700'],
        'amber'   => ['label' => 'کهربایی', 'swatch' => 'bg-amber-600', 'hero' => 'from-amber-500 to-orange-600'],
        'slate'   => ['label' => 'خاکستری تیره', 'swatch' => 'bg-slate-700', 'hero' => 'from-slate-700 to-gray-900'],
        'custom'  => ['label' => 'رنگ دلخواه', 'swatch' => 'bg-gradient-to-tr from-indigo-500 via-rose-500 to-amber-500', 'hero' => 'from-indigo-600 to-violet-700'],
    ];

    $themeModeOptions = [
        'system' => 'هماهنگ با سیستم',
        'light'  => 'روشن',
        'dark'   => 'تاریک',
    ];

    $activePublicTheme = 'client-portal';
    try {
        if (class_exists(\Modules\Settings\Entities\Setting::class)) {
            $activePublicTheme = strtolower((string) (\Modules\Settings\Entities\Setting::where('key', 'client_portal_theme_key')->value('value') ?: 'client-portal'));
        }
    } catch (\Throwable) {
    }
    $defaultPreviewMode = $activePublicTheme === 'default' ? 'default' : 'client-portal';
    $isPortalTheme = $defaultPreviewMode === 'client-portal';

    $radiusOptions = [
        '20' => '۲۰px (کلاسیک)',
        '28' => '۲۸px (پیشنهادی)',
        '36' => '۳۶px (فوق‌گرد)',
    ];

    $moduleWidgets = [
        ['prop' => 'showAppointments', 'title' => 'کارت نوبت‌ها و آخرین نوبت‌ها', 'desc' => 'نمایش آمار نوبت‌های فعال و جدول سوابق رزرواسیون در داشبورد'],
        ['prop' => 'showServicesOrders', 'title' => 'کارت سفارش‌های خدمات', 'desc' => 'نمایش تعداد سرویس‌های فعال و دسترسی به لیست سفارشات خدمات'],
        ['prop' => 'showInvoices', 'title' => 'کارت فاکتورهای خدمات', 'desc' => 'نمایش تعداد فاکتورهای پرداخت‌نشده و جدول فاکتورهای اخیر'],
        ['prop' => 'showPayments', 'title' => 'کارت صورت‌حساب و تراکنش‌ها', 'desc' => 'نمایش مجموع بدهی‌های باز و تاریخچه پرداخت‌های مشتری'],
        ['prop' => 'showMarket', 'title' => 'کارت سفارشات فروشگاه', 'desc' => 'نمایش آمار سفارشات فروشگاه و لینک محصولات / دیدگاه‌ها'],
        ['prop' => 'showTickets', 'title' => 'کارت تیکت‌های پشتیبانی', 'desc' => 'نمایش کارت وضعیت تیکت‌ها و دسترسی سریع ارسال تیکت'],
        ['prop' => 'showQuickAccess', 'title' => 'بخش دسترسی سریع داشبورد', 'desc' => 'نمایش کارت‌های میانبر پروفایل، تیکت، نوبت و لینک‌های سفارشی'],
        ['prop' => 'showPendingPaymentAlert', 'title' => 'بنر هشدار نوبت در انتظار پرداخت', 'desc' => 'نمایش بنر اطلاع‌رسانی بالای داشبورد در زمان وجود نوبت پرداخت‌نشده'],
    ];
@endphp

@once
    @push('styles')
        <style>
            .custom-quill-wrapper .ql-toolbar.ql-snow {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 0.375rem 0.5rem;
                padding: 0.625rem 0.75rem;
                border: 0;
                border-bottom: 1px solid #e5e7eb;
                border-top-left-radius: 0.75rem;
                border-top-right-radius: 0.75rem;
                background-color: #f9fafb;
                direction: ltr;
                text-align: left;
                font-family: inherit;
            }

            .dark .custom-quill-wrapper .ql-toolbar.ql-snow {
                border-bottom-color: #374151;
                background-color: #1f2937;
            }

            .custom-quill-wrapper .ql-toolbar.ql-snow .ql-formats {
                display: inline-flex;
                align-items: center;
                gap: 0.125rem;
                margin: 0 !important;
                padding-right: 0.5rem;
                border-right: 1px solid #e5e7eb;
            }

            .dark .custom-quill-wrapper .ql-toolbar.ql-snow .ql-formats {
                border-right-color: #374151;
            }

            .custom-quill-wrapper .ql-toolbar.ql-snow .ql-formats:last-child {
                padding-right: 0;
                border-right: 0;
            }

            .custom-quill-wrapper .ql-toolbar.ql-snow button {
                float: none !important;
                display: inline-flex !important;
                align-items: center;
                justify-content: center;
                width: 2rem !important;
                height: 2rem !important;
                padding: 0.35rem !important;
                border-radius: 0.5rem;
                transition: background-color 0.15s ease, color 0.15s ease;
            }

            .custom-quill-wrapper .ql-toolbar.ql-snow button:hover,
            .custom-quill-wrapper .ql-toolbar.ql-snow button.ql-active {
                background-color: rgba(79, 70, 229, 0.1);
                color: #4f46e5;
            }

            .custom-quill-wrapper .ql-toolbar.ql-snow .ql-picker {
                float: none !important;
                height: 2rem;
                display: inline-flex;
                align-items: center;
            }

            .custom-quill-wrapper .ql-toolbar.ql-snow .ql-picker-label {
                display: inline-flex;
                align-items: center;
                gap: 0.25rem;
                height: 2rem;
                padding: 0 0.5rem;
                border-radius: 0.5rem;
            }

            .dark .custom-quill-wrapper .ql-toolbar.ql-snow .ql-stroke {
                stroke: #d1d5db;
            }

            .dark .custom-quill-wrapper .ql-toolbar.ql-snow .ql-fill {
                fill: #d1d5db;
            }

            .dark .custom-quill-wrapper .ql-toolbar.ql-snow .ql-picker-label {
                color: #d1d5db;
            }

            .dark .custom-quill-wrapper .ql-toolbar.ql-snow .ql-picker-options {
                background-color: #1f2937;
                border-color: #374151;
                color: #e5e7eb;
                border-radius: 0.75rem;
            }

            .custom-quill-wrapper .ql-toolbar.ql-snow button:hover .ql-stroke,
            .custom-quill-wrapper .ql-toolbar.ql-snow button.ql-active .ql-stroke {
                stroke: #4f46e5;
            }

            .custom-quill-wrapper .ql-toolbar.ql-snow button:hover .ql-fill,
            .custom-quill-wrapper .ql-toolbar.ql-snow button.ql-active .ql-fill {
                fill: #4f46e5;
            }

            .custom-quill-wrapper .ql-container.ql-snow {
                border: 0;
                border-bottom-left-radius: 0.75rem;
                border-bottom-right-radius: 0.75rem;
                min-height: 220px;
                font-family: inherit;
                font-size: 0.9rem;
                direction: rtl;
                text-align: right;
            }

            .dark .custom-quill-wrapper .ql-container.ql-snow {
                background-color: #111827;
                color: #f3f4f6;
            }

            .custom-quill-wrapper .ql-editor {
                min-height: 220px;
                padding: 1rem 1.25rem;
                line-height: 1.8;
            }

            .custom-quill-wrapper .ql-editor.ql-blank::before {
                right: 1.25rem;
                left: auto;
                font-style: normal;
                color: #9ca3af;
            }
        </style>
    @endpush
@endonce

<div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8"
     x-data="{
         activeTab: $wire.entangle('activeTab'),
         themeColor: @js($portalThemeColorVal),
         customBrandColor: @js($customBrandColor ?? '#4f46e5'),
         defaultThemeMode: @js($defaultThemeMode ?? 'system'),
         allowThemeToggle: @js((bool) ($allowThemeToggle ?? true)),
         portalRadius: @js((string) ($portalRadius ?? 28)),
         portalLogoUrl: @js($portalLogoUrl ?? ''),
         showFooter: @js((bool) ($showFooter ?? true)),
         showAccountLogout: @js((bool) ($showAccountLogoutVal ?? true)),
         heroEnabled: @js((bool) $heroEnabledVal),
         showStatusBadge: @js((bool) $showStatusBadgeVal),
         announcementEnabled: @js((bool) $announcementEnabledVal),
         supportEnabled: @js((bool) $supportEnabledVal),
         maintenanceEnabled: @js((bool) $maintenanceEnabledVal),
         termsEnabled: @js((bool) $termsEnabledVal),
         previewPortalTitle: @js($portalTitleVal),
         previewPortalSubtitle: @js($portalSubtitleVal),
         previewWelcomeTitle: @js($welcomeTitleVal),
         previewWelcomeSubtitle: @js($welcomeSubtitleVal),
         previewFooterText: @js($footerTextVal),
         previewAnnVariant: @js($announcementVariantVal),
         previewAnnTitle: @js($announcementTitleVal),
         previewAnnBody: @js($announcementBodyVal),
         previewAnnCta: @js($announcementCtaLabelVal),
         showCustomCss: false,
         init() {
             this.$watch('customBrandColor', (val) => {
                 if (typeof $wire !== 'undefined' && val) {
                     $wire.set('customBrandColor', val, false);
                 }
             });
         },
         portalPrimaryHex() {
             const map = {
                 charcoal: '#27272a',
                 indigo: '#4f46e5',
                 emerald: '#059669',
                 blue: '#2563eb',
                 violet: '#7c3aed',
                 rose: '#e11d48',
                 amber: '#d97706',
                 slate: '#475569',
             };
             if (this.themeColor === 'custom' && /^#[0-9A-Fa-f]{6}$/.test(this.customBrandColor)) {
                 return this.customBrandColor;
             }
             return map[this.themeColor] || '#4f46e5';
         },
         selectTab(tab) {
             this.activeTab = tab;
         }
     }">

    <header class="space-y-2.5 sm:space-y-3">

        <div class="flex flex-row items-center justify-between gap-2 sm:gap-6">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <span
                    class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                    <svg class="w-5 h-5 sm:w-5.5 sm:h-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                         stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            {{ $title }}
                        </h1>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 shrink-0 flex-wrap">
                <x-ui.quick-access :groups="$quickAccessGroups"/>
                @if(Route::has('user.clients.index'))
                    <a href="{{ route('user.clients.index') }}"
                       title="بازگشت به لیست {{ $labelPlural }}"
                       aria-label="بازگشت به لیست {{ $labelPlural }}"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold shadow-2xs transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor"
                             viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span class="hidden sm:inline">بازگشت به لیست</span>
                    </a>
                @endif
            </div>
        </div>
    </header>

    @if(session('success'))
        <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز"
                    :dismissible="true">{{ session('success') }}</x-ui.alert>
    @endif
    @if(session('error'))
        <x-ui.alert variant="error" title="بروز خطا" :dismissible="true">{{ session('error') }}</x-ui.alert>
    @endif

    <div
        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 shadow-xs overflow-visible">
        <x-ui.responsive-tabs
            :tabs="$tabsConfig"
            active-var="activeTab"
            select-fn="selectTab"
            :primary-count="2"
            more-label="سایر بخش‌ها"
        />

        <div class="p-4 sm:p-6">
            <div x-show="activeTab === 'branding'" x-cloak>
                <form wire:submit.prevent="saveBranding" class="space-y-6">
                    <div class="space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="{{ $labelClass }}">عنوان اختصاصی پرتال</label>
                                    <input type="text"
                                           wire:model.defer="portalTitle"
                                           x-model="previewPortalTitle"
                                           class="{{ $inputClass }}"
                                           placeholder="پیش‌فرض: پنل {{ $labelPlural }}">
                                    @error('portalTitle') <span
                                        class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="{{ $labelClass }}">زیرعنوان یا شعار برند</label>
                                    <input type="text"
                                           wire:model.defer="portalSubtitle"
                                           x-model="previewPortalSubtitle"
                                           class="{{ $inputClass }}"
                                           placeholder="پیش‌فرض: {{ config('app.name') }}">
                                    @error('portalSubtitle') <span
                                        class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="{{ $labelClass }}">رنگ اصلی و تم کارت خوش‌آمدگویی پرتال</label>
                                <div class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-7 gap-2">
                                    @foreach($themeSwatches as $colorKey => $swatchMeta)
                                        <button type="button"
                                                @click="themeColor = '{{ $colorKey }}'; if (typeof $wire !== 'undefined') $wire.set('portalThemeColor', '{{ $colorKey }}', false)"
                                                class="flex items-center gap-2 p-2.5 rounded-xl border text-xs font-bold transition-all cursor-pointer"
                                                :class="themeColor === '{{ $colorKey }}'
                                                    ? 'border-indigo-500 bg-indigo-50/70 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 ring-2 ring-indigo-500/15'
                                                    : 'border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-900/40 text-gray-700 dark:text-gray-300 hover:border-gray-300'">
                                            <span
                                                class="w-4 h-4 rounded-full {{ $swatchMeta['swatch'] }} shrink-0 shadow-2xs"></span>
                                            <span class="truncate">{{ $swatchMeta['label'] }}</span>
                                        </button>
                                    @endforeach
                                </div>

                                <div x-show="themeColor === 'custom'" x-cloak
                                     class="mt-3 p-3.5 rounded-2xl border border-indigo-200/80 dark:border-indigo-800/60 bg-indigo-50/40 dark:bg-indigo-950/20 space-y-2">
                                    <div wire:ignore>
                                        <x-ui.color-picker
                                            label="انتخاب رنگ برند دلخواه (OKLCH / Hex)"
                                            x-model="customBrandColor"
                                            :value="$customBrandColor ?? '#4f46e5'"
                                        />
                                    </div>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400">تمام رنگ‌های اصلی و سایه‌های پورتال در تم جدید به‌صورت خودکار با OKLCH از همین رنگ ساخته می‌شوند.</p>
                                </div>
                            </div>

                            {{-- تنظیمات پوسته و تجربه کاربری پورتال --}}
                            <div class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/40 p-4 space-y-4">
                                <div>
                                    <h3 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">توکن‌های ظاهری و تجربه کاربری پورتال</h3>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                        @if($isPortalTheme)
                                            کنترل حالت شب، انحنای کارت‌ها، لوگو و فوتر در تم فعال پورتال
                                        @else
                                            کنترل لوگوی اختصاصی و نمایش فوتر در پورتال پیش‌فرض
                                        @endif
                                    </p>
                                </div>

                                @if($isPortalTheme)
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="{{ $labelClass }}">حالت پیش‌فرض تم پورتال</label>
                                            <x-ui.segmented-button
                                                model="defaultThemeMode"
                                                @change="if (typeof $wire !== 'undefined') $wire.set('defaultThemeMode', $event.detail, false)"
                                                :value="$defaultThemeMode ?? 'system'"
                                                :options="$themeModeOptions"
                                                size="sm"
                                                full-width
                                            />
                                        </div>

                                        <div>
                                            <label class="{{ $labelClass }}">انحنای گوشه کارت‌ها (Radius)</label>
                                            <x-ui.segmented-button
                                                model="portalRadius"
                                                @change="if (typeof $wire !== 'undefined') $wire.set('portalRadius', parseInt($event.detail, 10), false)"
                                                :value="(string) ($portalRadius ?? 28)"
                                                :options="$radiusOptions"
                                                size="sm"
                                                full-width
                                            />
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 gap-3">
                                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/70 dark:border-gray-700/60">
                                            <div>
                                                <span class="text-xs font-bold text-gray-800 dark:text-gray-200 block">دکمه تغییر حالت شب/روز توسط مشتری</span>
                                                <span class="text-[11px] text-gray-500 dark:text-gray-400">نمایش کلید خورشید/ماه در هدر پورتال</span>
                                            </div>
                                            <x-ui.toggle wire:model.defer="allowThemeToggle"
                                                         x-on:change="allowThemeToggle = $event.target.checked"
                                                         size="sm"/>
                                        </div>
                                    </div>
                                @endif

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 items-end">
                                    <div>
                                        <label class="{{ $labelClass }}">آدرس لوگوی اختصاصی منوی کناری (اختیاری)</label>
                                        <input type="text"
                                               wire:model.defer="portalLogoUrl"
                                               x-model="portalLogoUrl"
                                               dir="ltr"
                                               class="{{ $inputClass }} text-left"
                                               placeholder="/storage/logo.png یا https://...">
                                    </div>

                                    <div class="flex items-center justify-between gap-3 p-3 h-11 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/70 dark:border-gray-700/60">
                                        <span class="text-xs font-bold text-gray-800 dark:text-gray-200">نمایش متن فوتر پورتال</span>
                                        <x-ui.toggle wire:model.defer="showFooter"
                                                     x-on:change="showFooter = $event.target.checked"
                                                     size="sm"/>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/40 p-4 space-y-4">
                                <div class="flex items-center justify-between gap-4">
                                    <div>
                                        <h3 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">نمایش
                                            بنر خوش‌آمدگویی</h3>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">کارت رنگی بالای
                                            داشبورد پرتال شامل نام {{ $labelSingular }} و وضعیت حساب.</p>
                                    </div>
                                    <x-ui.toggle wire:model.defer="heroEnabled"
                                                 x-on:change="heroEnabled = $event.target.checked"/>
                                </div>

                                <div x-show="heroEnabled" x-cloak
                                     class="grid grid-cols-1 gap-3.5 pt-2 border-t border-gray-200/70 dark:border-gray-700/60">
                                    <div>
                                        <label class="{{ $labelClass }}">تیتر خوش‌آمدگویی</label>
                                        <input type="text"
                                               wire:model.defer="welcomeTitle"
                                               x-model="previewWelcomeTitle"
                                               class="{{ $inputClass }}"
                                               placeholder="خوش آمدید، {name}">
                                        <p class="text-[11px] text-gray-400 mt-1">از <code
                                                class="font-mono text-indigo-600 dark:text-indigo-400">{name}</code>
                                            برای نمایش خودکار نام کامل {{ $labelSingular }} استفاده کنید.</p>
                                    </div>

                                    <div>
                                        <label class="{{ $labelClass }}">متن توضیحی زیر تیتر</label>
                                        <textarea rows="2"
                                                  wire:model.defer="welcomeSubtitle"
                                                  x-model="previewWelcomeSubtitle"
                                                  class="{{ $textareaClass }}"
                                                  placeholder="پیش‌فرض: به پنل مدیریت {{ $labelPlural }} خوش آمدید..."></textarea>
                                    </div>

                                    <div
                                        class="flex items-center justify-between gap-4 p-3 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/70 dark:border-gray-700/60">
                                        <div>
                                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200 block">نمایش نشان وضعیت پرونده در بنر</span>
                                            <span class="text-[11px] text-gray-500 dark:text-gray-400">نمایش برچسب وضعیت فعلی حساب در سمت چپ کارت خوش‌آمدگویی</span>
                                        </div>
                                        <x-ui.toggle wire:model.defer="showStatusBadge"
                                                     x-on:change="showStatusBadge = $event.target.checked"/>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-4">
                                <div
                                    class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 overflow-hidden">
                                    <button type="button"
                                            @click="showCustomCss = !showCustomCss"
                                            class="w-full px-4 py-3 bg-gray-50/70 dark:bg-gray-900/50 flex items-center justify-between text-xs font-bold text-gray-700 dark:text-gray-200 cursor-pointer">
                                        <span class="flex items-center gap-2">
                                            <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24"
                                                 stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                                            </svg>
                                            <span>تنظیمات پیشرفته CSS سفارشی پرتال</span>
                                        </span>
                                        <svg class="w-4 h-4 transition-transform"
                                             :class="showCustomCss ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <div x-show="showCustomCss" x-cloak
                                         class="p-4 border-t border-gray-200/70 dark:border-gray-700/60 bg-white dark:bg-gray-900/30 space-y-2">
                                        <textarea rows="4"
                                                  wire:model.defer="customCss"
                                                  dir="ltr"
                                                  class="{{ $textareaClass }} font-mono text-xs text-left"
                                                  placeholder=".portal-hero { border-radius: 1.5rem; }"></textarea>
                                        <p class="text-[11px] text-gray-400">کدهای CSS واردشده فقط در صفحات پرتال
                                            مشتریان اعمال می‌شوند و تگ‌های HTML خودکار پاکسازی می‌گردند.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-gray-50/70 dark:bg-gray-900/40 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 p-4 space-y-2">
                                <label class="{{ $labelClass }}">متن اختصاصی فوتر پرتال</label>
                                <input type="text"
                                       wire:model.defer="footerText"
                                       x-model="previewFooterText"
                                       class="{{ $inputClass }}"
                                       placeholder="پیش‌فرض: نام سامانه و کپی‌رایت خودکار">
                                @error('footerText') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                    <x-ui.submit-bar
                        :cancel-href="$cancelUrl"
                        cancel-label="انصراف و بازگشت"
                        wire-target="saveBranding"
                        submit-label="ذخیره تنظیمات برندینگ"
                    />
                </form>
            </div>

            <div x-show="activeTab === 'modules'" x-cloak>
                <form wire:submit.prevent="saveModules" class="space-y-6">
                    <div>
                        <h2 class="text-sm font-black text-gray-900 dark:text-white">کنترل نمایش کارت‌ها و ویجت‌های
                            داشبورد پرتال</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">بخش‌هایی که در این قسمت غیرفعال کنید
                            حتی با وجود فعال بودن ماژول، در داشبورد مشتری نمایش داده نمی‌شوند.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        @foreach($moduleWidgets as $mw)
                            <div
                                class="flex items-center justify-between gap-4 p-4 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/40">
                                <div class="min-w-0">
                                    <div
                                        class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white">{{ $mw['title'] }}</div>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 leading-relaxed">{{ $mw['desc'] }}</p>
                                </div>
                                <x-ui.toggle wire:model.defer="{{ $mw['prop'] }}"/>
                            </div>
                        @endforeach
                    </div>

                    {{-- لینک‌های سفارشی دسترسی سریع --}}
                    <div class="pt-5 border-t border-gray-100 dark:border-gray-700/60 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-black text-gray-900 dark:text-white">لینک‌های سفارشی در دسترسی
                                    سریع پرتال</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">حداکثر ۶ میانبر دلخواه (مانند
                                    آموزش استفاده، قوانین رزرو یا لینک سایت اصلی) به کارت‌های دسترسی سریع اضافه
                                    کنید.</p>
                            </div>
                            <button type="button"
                                    wire:click="addCustomLink"
                                    class="h-9 px-3.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 border border-indigo-200/80 dark:border-indigo-800/60 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 text-xs font-bold inline-flex items-center gap-1.5 transition-colors cursor-pointer shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                </svg>
                                <span>افزودن لینک سریع</span>
                            </button>
                        </div>

                        @if(empty($customQuickLinksVal))
                            <x-ui.empty-state
                                title="هنوز لینک سفارشی ثبت نشده است"
                                description="با کلیک روی دکمه افزودن لینک سریع، میانبرهای دلخواه خود را به داشبورد پرتال اضافه کنید."
                                class="border border-dashed border-gray-200 dark:border-gray-700/60 bg-gray-50/40 dark:bg-gray-900/20"
                            />
                        @else
                            <div class="space-y-3">
                                @foreach($customQuickLinksVal as $idx => $linkItem)
                                    <div wire:key="custom-link-{{ $idx }}"
                                         class="p-3.5 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                                        <div class="sm:col-span-4">
                                            <input type="text"
                                                   wire:model.defer="customQuickLinks.{{ $idx }}.title"
                                                   class="{{ $inputClass }}"
                                                   placeholder="عنوان دکمه (مثلاً: راهنمای رزرو)">
                                        </div>
                                        <div class="sm:col-span-5">
                                            <input type="text"
                                                   wire:model.defer="customQuickLinks.{{ $idx }}.url"
                                                   dir="ltr"
                                                   class="{{ $inputClass }} text-left"
                                                   placeholder="https://example.com/guide">
                                        </div>
                                        <div
                                            class="sm:col-span-2 flex items-center justify-between sm:justify-center gap-2">
                                            <span
                                                class="text-[11px] font-bold text-gray-600 dark:text-gray-300">تب جدید</span>
                                            <x-ui.toggle wire:model.defer="customQuickLinks.{{ $idx }}.new_tab"
                                                         size="sm"/>
                                        </div>
                                        <div class="sm:col-span-1 flex justify-end">
                                            <x-ui.delete-button size="sm"
                                                                x-on:confirmed="$wire.removeCustomLink({{ $idx }})"/>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <x-ui.submit-bar
                        :cancel-href="$cancelUrl"
                        cancel-label="انصراف و بازگشت"
                        wire-target="saveModules"
                        submit-label="ذخیره ماژول‌ها و لینک‌ها"
                    />
                </form>
            </div>

            {{-- تب ۳: اطلاعیه سراسری و پشتیبانی --}}
            <div x-show="activeTab === 'announcement'" x-cloak>
                <form wire:submit.prevent="saveAnnouncement" class="space-y-6">
                    {{-- کارت ۱: اطلاعیه سراسری --}}
                    <div
                        class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30 p-4 sm:p-5 space-y-5">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <h2 class="text-sm font-black text-gray-900 dark:text-white">بنر اطلاعیه سراسری در تمام
                                    صفحات پرتال</h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">نمایش اعلان مهم (تخفیف، تغییر
                                    ساعات کاری یا اطلاعیه سیستمی) در بالای صفحات پرتال.</p>
                            </div>
                            <x-ui.toggle wire:model.defer="announcementEnabled"
                                         x-on:change="announcementEnabled = $event.target.checked"/>
                        </div>

                            <div x-show="announcementEnabled" x-cloak class="space-y-4 pt-3 border-t border-gray-200/70 dark:border-gray-700/60">
                                <div class="space-y-2">
                                    <label class="{{ $labelClass }}">نوع و رنگ‌بندی اطلاعیه</label>
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                        @foreach(['info' => 'اطلاع‌رسانی (آبی)', 'success' => 'موفقیت / خبر خوب (سبز)', 'warning' => 'هشدار مهم (کهربایی)', 'danger' => 'اضطراری (قرمز)'] as $vKey => $vLabel)
                                            <button type="button"
                                                    @click="previewAnnVariant = '{{ $vKey }}'; if (typeof $wire !== 'undefined') $wire.set('announcementVariant', '{{ $vKey }}', false)"
                                                    class="p-2.5 rounded-xl border text-xs font-bold transition-all cursor-pointer text-center"
                                                    :class="previewAnnVariant === '{{ $vKey }}'
                                                        ? 'border-indigo-500 bg-indigo-50/70 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 ring-2 ring-indigo-500/15'
                                                        : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300'">
                                                {{ $vLabel }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="{{ $labelClass }}">عنوان اطلاعیه</label>
                                        <input type="text" wire:model.defer="announcementTitle"
                                               x-model="previewAnnTitle" class="{{ $inputClass }}"
                                               placeholder="مثلاً: تغییر ساعت کاری در ایام تعطیل">
                                    </div>
                                    <div
                                        class="flex items-center justify-between gap-3 px-4 py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 self-end h-11">
                                        <span class="text-xs font-bold text-gray-700 dark:text-gray-200">امکان بستن بنر توسط کاربر</span>
                                        <x-ui.toggle wire:model.defer="announcementDismissible" size="sm"/>
                                    </div>
                                </div>

                                <div>
                                    <label class="{{ $labelClass }}">متن کامل اطلاعیه</label>
                                    <textarea rows="2" wire:model.defer="announcementBody" x-model="previewAnnBody"
                                              class="{{ $textareaClass }}" placeholder="متن پیام اطلاعیه..."></textarea>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="{{ $labelClass }}">متن دکمه اقدام (اختیاری)</label>
                                        <input type="text" wire:model.defer="announcementCtaLabel"
                                               x-model="previewAnnCta" class="{{ $inputClass }}"
                                               placeholder="مثلاً: مشاهده جزئیات">
                                    </div>
                                    <div>
                                        <label class="{{ $labelClass }}">لینک دکمه اقدام (اختیاری)</label>
                                        <input type="text" wire:model.defer="announcementCtaUrl" dir="ltr"
                                               class="{{ $inputClass }} text-left"
                                               placeholder="https://example.com/news">
                                    </div>
                                </div>

                                {{-- پیش‌نمایش زنده بنر --}}
                                <div
                                    class="p-3.5 rounded-2xl border flex items-center justify-between gap-3 transition-colors"
                                    :class="{
                                         'bg-blue-50 border-blue-200 text-blue-900 dark:bg-blue-950/40 dark:border-blue-800/60 dark:text-blue-200': previewAnnVariant === 'info',
                                         'bg-emerald-50 border-emerald-200 text-emerald-900 dark:bg-emerald-950/40 dark:border-emerald-800/60 dark:text-emerald-200': previewAnnVariant === 'success',
                                         'bg-amber-50 border-amber-200 text-amber-900 dark:bg-amber-950/40 dark:border-amber-800/60 dark:text-amber-200': previewAnnVariant === 'warning',
                                         'bg-rose-50 border-rose-200 text-rose-900 dark:bg-rose-950/40 dark:border-rose-800/60 dark:text-rose-200': previewAnnVariant === 'danger'
                                     }">
                                    <div class="min-w-0">
                                        <div class="text-xs font-black"
                                             x-text="previewAnnTitle || 'عنوان اطلاعیه سراسری'"></div>
                                        <p class="text-[11px] opacity-85 mt-0.5 truncate"
                                           x-text="previewAnnBody || 'پیش‌نمایش متن اطلاعیه در بالای صفحات پرتال...'"></p>
                                    </div>
                                    <span x-show="previewAnnCta" x-text="previewAnnCta"
                                          class="px-3 py-1.5 rounded-xl bg-white/80 dark:bg-gray-900/50 text-[11px] font-bold shrink-0"></span>
                                </div>
                            </div>
                    </div>

                    {{-- کارت ۲: ویجت پشتیبانی شناور --}}
                    <div
                        class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30 p-4 sm:p-5 space-y-5">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <h2 class="text-sm font-black text-gray-900 dark:text-white">دکمه و منوی پشتیبانی شناور
                                    پرتال</h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">نمایش یک دکمه شناور همیشگی
                                    برای تماس سریع با پشتیبانی، واتساپ، تلگرام و ایمیل.</p>
                            </div>
                            <x-ui.toggle wire:model.defer="supportEnabled"
                                         x-on:change="supportEnabled = $event.target.checked"/>
                        </div>

                            <div x-show="supportEnabled" x-cloak
                                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 pt-3 border-t border-gray-200/70 dark:border-gray-700/60">
                                <div>
                                    <label class="{{ $labelClass }}">عنوان دکمه پشتیبانی</label>
                                    <input type="text" wire:model.defer="supportLabel" class="{{ $inputClass }}"
                                           placeholder="پشتیبانی آنلاین">
                                </div>
                                <div>
                                    <label class="{{ $labelClass }}">ساعات پاسخگویی</label>
                                    <input type="text" wire:model.defer="supportHours" class="{{ $inputClass }}"
                                           placeholder="شنبه تا چهارشنبه ۹ تا ۱۷">
                                </div>
                                <div>
                                    <label class="{{ $labelClass }}">شماره تلفن پشتیبانی</label>
                                    <input type="text" wire:model.defer="supportPhone" dir="ltr"
                                           class="{{ $inputClass }} text-left" placeholder="021-12345678">
                                </div>
                                <div>
                                    <label class="{{ $labelClass }}">شماره یا لینک واتساپ</label>
                                    <input type="text" wire:model.defer="supportWhatsapp" dir="ltr"
                                           class="{{ $inputClass }} text-left" placeholder="989123456789">
                                </div>
                                <div>
                                    <label class="{{ $labelClass }}">آیدی یا لینک تلگرام</label>
                                    <input type="text" wire:model.defer="supportTelegram" dir="ltr"
                                           class="{{ $inputClass }} text-left" placeholder="@support_id">
                                </div>
                                <div>
                                    <label class="{{ $labelClass }}">ایمیل پشتیبانی</label>
                                    <input type="email" wire:model.defer="supportEmail" dir="ltr"
                                           class="{{ $inputClass }} text-left" placeholder="support@example.com">
                                    @error('supportEmail') <span
                                        class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>
                            </div>
                    </div>

                    <x-ui.submit-bar
                        :cancel-href="$cancelUrl"
                        cancel-label="انصراف و بازگشت"
                        wire-target="saveAnnouncement"
                        submit-label="ذخیره اطلاعیه و پشتیبانی"
                    />
                </form>
            </div>

            {{-- تب ۴: دسترسی، امنیت و حالت تعمیر --}}
            <div x-show="activeTab === 'access'" x-cloak>
                <form wire:submit.prevent="saveAccess" class="space-y-6">
                    {{-- حالت تعمیر --}}
                    <div
                        class="rounded-2xl border p-4 sm:p-5 space-y-4 {{ $maintenanceEnabledVal ? 'border-amber-300 bg-amber-50/70 dark:border-amber-800/60 dark:bg-amber-950/30' : 'border-gray-200/80 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30' }}">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <h2 class="text-sm font-black text-gray-900 dark:text-white">حالت تعمیر و بروزرسانی
                                    پرتال (Maintenance Mode)</h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">در زمان فعال بودن،
                                    تمام {{ $labelPlural }} به جای محتوای پرتال پیام در حال بروزرسانی را مشاهده
                                    می‌کنند.</p>
                            </div>
                            <x-ui.toggle wire:model.defer="maintenanceEnabled"
                                         x-on:change="maintenanceEnabled = $event.target.checked"/>
                        </div>

                            <div x-show="maintenanceEnabled" x-cloak
                                class="grid grid-cols-1 gap-3.5 pt-3 border-t border-amber-200/70 dark:border-amber-800/40">
                                <div>
                                    <label class="{{ $labelClass }}">تیتر صفحه تعمیر <span
                                            class="text-rose-500">*</span></label>
                                    <input type="text" wire:model.defer="maintenanceTitle" class="{{ $inputClass }}">
                                    @error('maintenanceTitle') <span
                                        class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="{{ $labelClass }}">متن پیام به {{ $labelPlural }} <span
                                            class="text-rose-500">*</span></label>
                                    <textarea rows="2" wire:model.defer="maintenanceMessage"
                                              class="{{ $textareaClass }}"></textarea>
                                    @error('maintenanceMessage') <span
                                        class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>
                            </div>
                    </div>

                    {{-- مجوزهای پروفایل --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                        <div
                            class="flex items-center justify-between gap-3 p-4 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/40">
                            <div>
                                <div class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white">اجازه ویرایش
                                    پروفایل
                                </div>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">امکان ذخیره تغییرات
                                    اطلاعات فردی توسط {{ $labelSingular }}</p>
                            </div>
                            <x-ui.toggle wire:model.defer="allowProfileEdit"/>
                        </div>

                        <div
                            class="flex items-center justify-between gap-3 p-4 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/40">
                            <div>
                                <div class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white">اجازه تغییر رمز
                                    عبور
                                </div>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">نمایش و فعال بودن تب
                                    تغییر رمز عبور در پروفایل پرتال</p>
                            </div>
                            <x-ui.toggle wire:model.defer="allowPasswordChange"/>
                        </div>

                        <div
                            class="flex items-center justify-between gap-3 p-4 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/40">
                            <div>
                                <div class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white">نمایش دکمه خروج از حساب</div>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">نمایش دکمه خروج در هدر پورتال کلاسیک و در منوی کناری / آواتار موبایل پوسته جدید</p>
                            </div>
                            <x-ui.toggle wire:model.defer="showAccountLogout"
                                         x-on:change="showAccountLogout = $event.target.checked"/>
                        </div>
                    </div>

                    {{-- مسدودسازی بر اساس وضعیت --}}
                    <div
                        class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30 p-4 sm:p-5 space-y-4">
                        <div>
                            <h3 class="text-sm font-black text-gray-900 dark:text-white">مسدودسازی دسترسی بر اساس وضعیت
                                پرونده</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">اگر وضعیت فعلی
                                پرونده {{ $labelSingular }} در این لیست باشد، به جای داشبورد پیام مسدودیت به او نمایش
                                داده می‌شود.</p>
                        </div>

                        <div wire:ignore
                             @change="if (typeof $wire !== 'undefined') $wire.set('blockedStatusKeys', Array.isArray($event.detail) ? $event.detail : ($event.detail ? [$event.detail] : []), false)">
                            <label class="{{ $labelClass }}">وضعیت‌های مسدود از پرتال</label>
                            <x-ui.select
                                :options="$statusOptionsVal"
                                :value="$blockedStatusKeysVal"
                                :multiple="true"
                                :searchable="true"
                                :clearable="true"
                                placeholder="انتخاب وضعیت‌هایی که دسترسی به پرتال ندارند..."
                            />
                        </div>

                        <div>
                            <label class="{{ $labelClass }}">پیام نمایش‌داده‌شده در زمان مسدودیت <span
                                    class="text-rose-500">*</span></label>
                            <textarea rows="2" wire:model.defer="blockedMessage"
                                      class="{{ $textareaClass }}"></textarea>
                            @error('blockedMessage') <span
                                class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <x-ui.submit-bar
                        :cancel-href="$cancelUrl"
                        cancel-label="انصراف و بازگشت"
                        wire-target="saveAccess"
                        submit-label="ذخیره تنظیمات دسترسی و امنیت"
                    />
                </form>
            </div>

            {{-- تب ۵: قوانین و مقررات --}}
            <div x-show="activeTab === 'terms'" x-cloak>
                <form wire:submit.prevent="saveTerms" class="space-y-6">
                    {{-- آمار پذیرش قوانین --}}
                    <div
                        class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-black text-gray-900 dark:text-white">آمار پذیرش نسخه فعلی قوانین ({{ $faNum($termsVersionVal) }})</span>
                            <span class="font-bold text-indigo-600 dark:text-indigo-400">
                                {{ $faNum($termsStatsVal['acceptedCount'] ?? 0) }} از {{ $faNum($termsStatsVal['totalClients'] ?? 0) }} {{ $labelSingular }}
                            </span>
                        </div>
                        <x-ui.progress :value="$termsStatsVal['acceptancePercent'] ?? 0" color="emerald" size="sm"
                                       :showPercent="true" label="نرخ پذیرش کاربران"/>
                    </div>

                    {{-- سوییچ فعال‌سازی --}}
                    <div
                        class="p-4 rounded-2xl bg-indigo-50/60 dark:bg-indigo-950/30 border border-indigo-100 dark:border-indigo-900/50 flex items-center justify-between gap-4">
                        <div>
                            <h3 class="text-sm font-black text-gray-900 dark:text-white">فعال‌سازی مودال قوانین و
                                مقررات</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                در صورت فعال بودن، هر {{ $labelSingular }} پس از ورود به پرتال ملزم به مشاهده و تایید
                                قوانین خواهد بود.
                            </p>
                        </div>
                        <x-ui.toggle wire:model.defer="termsEnabled"
                                     x-on:change="termsEnabled = $event.target.checked"/>
                    </div>

                        <div x-show="termsEnabled" x-cloak class="space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="{{ $labelClass }}">عنوان مودال <span
                                            class="text-rose-500">*</span></label>
                                    <input type="text" wire:model.defer="termsTitle" class="{{ $inputClass }}"
                                           placeholder="مثلاً: قوانین و شرایط استفاده از خدمات">
                                    @error('termsTitle') <span
                                        class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="{{ $labelClass }}">شماره نسخه قوانین <span
                                            class="text-rose-500">*</span></label>
                                    <div class="flex items-center gap-2">
                                        <input type="text" wire:model.defer="termsVersion"
                                               class="{{ $inputClass }} font-mono dir-ltr flex-1" placeholder="1.0">
                                        <button type="button"
                                                wire:click="bumpTermsVersion"
                                                class="h-11 px-3.5 rounded-xl border border-indigo-200 dark:border-indigo-800/60 bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-100 text-xs font-bold whitespace-nowrap transition-colors cursor-pointer shrink-0">
                                            +۰.۱ افزایش نسخه
                                        </button>
                                    </div>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">با افزایش نسخه، مودال
                                        مجدداً برای تمام {{ $labelPlural }} نمایش داده می‌شود.</p>
                                    @error('termsVersion') <span
                                        class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="relative">
                                <label class="{{ $labelClass }}">متن قوانین و مقررات</label>
                                <div wire:ignore
                                     x-data="{
                                         content: @js($termsContentVal),
                                         initQuill() {
                                             if (typeof window.Quill === 'undefined') { setTimeout(() => this.initQuill(), 200); return; }
                                             if (this.$refs.editor.__quill) return;
                                             let quill = new window.Quill(this.$refs.editor, {
                                                 theme: 'snow',
                                                 placeholder: 'متن کامل قوانین و مقررات را در اینجا تایپ کنید...',
                                                 modules: { toolbar: [[{ 'header': [1, 2, 3, false] }], ['bold', 'italic', 'underline', 'strike'], [{ 'color': [] }, { 'background': [] }], [{ 'list': 'ordered'}, { 'list': 'bullet' }], [{ 'align': [] }, { 'direction': 'rtl' }], ['link'], ['clean']] }
                                             });
                                             this.$refs.editor.__quill = quill;
                                             quill.root.innerHTML = this.content || '';
                                             quill.on('text-change', () => {
                                                 this.content = quill.root.innerHTML;
                                                 if (typeof $wire !== 'undefined') {
                                                     $wire.set('termsContent', this.content, false);
                                                 }
                                             });
                                         }
                                     }"
                                     x-init="initQuill()"
                                     class="custom-quill-wrapper border border-gray-200 dark:border-gray-700 rounded-xl overflow-visible bg-white dark:bg-gray-900/50">
                                    <div x-ref="editor" class="focus:outline-none min-h-[200px]"></div>
                                </div>
                                @error('termsContent') <span
                                    class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="{{ $labelClass }}">عنوان دکمه پذیرش <span
                                            class="text-rose-500">*</span></label>
                                    <input type="text" wire:model.defer="termsBtnAccept" class="{{ $inputClass }}">
                                    @error('termsBtnAccept') <span
                                        class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="{{ $labelClass }}">عنوان دکمه انصراف / بعداً <span
                                            class="text-rose-500">*</span></label>
                                    <input type="text" wire:model.defer="termsBtnLater" class="{{ $inputClass }}">
                                    @error('termsBtnLater') <span
                                        class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div
                                    class="flex items-center justify-between gap-3 p-4 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/40">
                                    <div>
                                        <span class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white block">اجبار به اسکرول تا انتهای متن</span>
                                        <span class="text-[11px] text-gray-500 dark:text-gray-400">تا زمان اسکرول کامل متن، دکمه قبول غیرفعال می‌ماند.</span>
                                    </div>
                                    <x-ui.toggle wire:model.defer="termsForceScroll"/>
                                </div>

                                <div
                                    class="flex items-center justify-between gap-3 p-4 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/40">
                                    <div>
                                        <span class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white block">امکان بستن موقت (بعداً می‌خوانم)</span>
                                        <span class="text-[11px] text-gray-500 dark:text-gray-400">در صورت غیرفعال بودن، بستن مودال بدون پذیرش ممکن نیست.</span>
                                    </div>
                                    <x-ui.toggle wire:model.defer="termsAllowLater"/>
                                </div>
                            </div>

                            <div class="pt-4 border-t border-gray-100 dark:border-gray-700/60 space-y-3">
                                <div>
                                    <h4 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white flex items-center gap-2">
                                        <span class="w-1.5 h-3.5 bg-indigo-600 rounded-full"></span>
                                        <span>صفحات با نمایش اجباری قوانین و مقررات</span>
                                    </h4>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">
                                        با فعال‌سازی هر گزینه، مودال قوانین در هر بار ورود کاربر به آن مسیر مجدداً نمایش
                                        داده می‌شود.
                                    </p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div
                                        class="flex items-center justify-between gap-3 p-3.5 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/40">
                                        <div>
                                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200 block">صفحه جزئیات نوبت</span>
                                            <span class="text-[10px] text-gray-400 font-mono" dir="ltr">/clients/appointments/{id}</span>
                                        </div>
                                        <x-ui.toggle wire:model.defer="termsForceAppointmentShow" size="sm"/>
                                    </div>

                                    <div
                                        class="flex items-center justify-between gap-3 p-3.5 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/40">
                                        <div>
                                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200 block">صفحه صورت‌حساب مالی نوبت</span>
                                            <span class="text-[10px] text-gray-400 font-mono" dir="ltr">/clients/payments/booking/{id}</span>
                                        </div>
                                        <x-ui.toggle wire:model.defer="termsForceBookingPaymentShow" size="sm"/>
                                    </div>

                                    <div
                                        class="flex items-center justify-between gap-3 p-3.5 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/40">
                                        <div>
                                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200 block">صفحات فاکتورهای {{ $labelSingular }}</span>
                                            <span class="text-[10px] text-gray-400 font-mono" dir="ltr">/clients/invoices/*</span>
                                        </div>
                                        <x-ui.toggle wire:model.defer="termsForceInvoicesShow" size="sm"/>
                                    </div>

                                    <div
                                        class="flex items-center justify-between gap-3 p-3.5 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/40">
                                        <div>
                                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200 block">صفحه پروفایل کاربری</span>
                                            <span class="text-[10px] text-gray-400 font-mono"
                                                  dir="ltr">/clients/profile</span>
                                        </div>
                                        <x-ui.toggle wire:model.defer="termsForceProfileShow" size="sm"/>
                                    </div>
                                </div>
                            </div>
                        </div>

                    <x-ui.submit-bar
                        :cancel-href="$cancelUrl"
                        cancel-label="انصراف و بازگشت"
                        wire-target="saveTerms"
                        submit-label="ذخیره تنظیمات قوانین"
                    />
                </form>
            </div>
        </div>
    </div>
</div>

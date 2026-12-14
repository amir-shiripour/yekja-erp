@php use App\Tenancy\TenantManager;use Modules\ResellerHub\App\Enums\KycCapability;use Modules\ResellerHub\App\Services\Kyc\KycGateService; @endphp
@extends('layouts.user')
@include('partials.jalali-date-picker')

@php
    $pos_devices = is_array($settings['pos_devices'] ?? null) ? array_values($settings['pos_devices']) : [];
    $bank_transfer_accounts = is_array($settings['bank_transfer_accounts'] ?? null) ? array_values($settings['bank_transfer_accounts']) : [];
    $installment_types = is_array($settings['installment_types'] ?? null) ? array_values($settings['installment_types']) : [];

    $activePaymentMethods = $settings['active_payment_methods'] ?? ['online'];
    if (is_string($activePaymentMethods)) {
        $activePaymentMethods = json_decode($activePaymentMethods, true) ?: ['online'];
    }
    if (!is_array($activePaymentMethods)) {
        $activePaymentMethods = ['online'];
    }

    $currency = ($settings['payment_currency'] ?? 'toman') === 'rial' ? 'rial' : 'toman';
    $currencyLabel = $currency === 'rial' ? 'ریال' : 'تومان';

    // KYC visibility: locked payment methods must never be rendered for a
    // tenant that has not reached the required verification level.
    $kycCanOnline = $kycCanTransfer = $kycCanInstallment = $kycCanPos = $kycCanCod = true;
    $kycLockedLabels = [];
    if (class_exists(TenantManager::class) && class_exists(KycGateService::class)) {
        $kycTenantManager = app(TenantManager::class);
        if ($kycTenantManager->hasTenant() && !$kycTenantManager->isBypassed() && ($kycTenant = $kycTenantManager->getTenant())) {
            $kycGate = app(KycGateService::class);
            $kycCanTransfer = $kycGate->can($kycTenant, KycCapability::PaymentCardToCard);
            $kycCanOnline = $kycGate->can($kycTenant, KycCapability::PaymentOnlineGateway);
            $kycCanInstallment = $kycGate->can($kycTenant, KycCapability::PaymentInstallment);
            $kycCanPos = $kycGate->can($kycTenant, KycCapability::PaymentPos);
            $kycCanCod = $kycGate->can($kycTenant, KycCapability::PaymentCashOnDelivery);

            if (!$kycCanTransfer) {
                $kycLockedLabels[] = 'انتقال بانکی / کارت به کارت';
            }
            if (!$kycCanOnline) {
                $kycLockedLabels[] = 'درگاه پرداخت اینترنتی';
            }
            if (!$kycCanInstallment) {
                $kycLockedLabels[] = 'پرداخت قسطی';
            }
            if (!$kycCanPos) {
                $kycLockedLabels[] = 'دستگاه POS';
            }
            if (!$kycCanCod) {
                $kycLockedLabels[] = 'پرداخت در محل';
            }
        }
    }

    $faNum = fn ($val): string => str_replace(
        ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
        ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
        (string) $val
    );

    $bankOptions = [];
    foreach ($banks as $bank) {
        $bankOptions[(string) $bank->id] = $bank->name;
    }

    $gatewayOptions = [
        'zarinpal'    => 'زرین‌پال (Zarinpal)',
        'zibal'       => 'زیبال (Zibal)',
        'behpardakht' => 'به‌پرداخت ملت',
        'sep'         => 'سامان کیش (سپ)',
    ];
    $defaultGatewayVal = (string) ($settings['default_payment_gateway'] ?? '');
    if ($defaultGatewayVal === 'saman') {
        $defaultGatewayVal = 'sep';
    }

    $intervalSelectOptions = [
        ''   => 'خودکار (اولین فاصله مجاز یا ۱ ماه)',
        '1'  => 'هر ۱ ماه یک‌بار',
        '2'  => 'هر ۲ ماه یک‌بار',
        '3'  => 'هر ۳ ماه یک‌بار',
        '4'  => 'هر ۴ ماه یک‌بار',
        '6'  => 'هر ۶ ماه یک‌بار',
        '12' => 'هر ۱۲ ماه یک‌بار',
    ];

    $rawDueDays = $settings['installment_due_days'] ?? [];
    if (is_string($rawDueDays)) {
        $dueDays = (str_starts_with($rawDueDays, '[') || str_starts_with($rawDueDays, '{'))
            ? (json_decode($rawDueDays, true) ?? [])
            : array_filter(array_map('intval', explode(',', $rawDueDays)));
    } else {
        $dueDays = is_array($rawDueDays) ? $rawDueDays : [];
    }
    $dueDays = array_values(array_unique(array_map('intval', $dueDays)));

    $rawMinChequeVal = (string) ($settings['installment_min_cheque_amount'] ?? '');
    $cleanMinChequeVal = preg_replace('/[^\d]/', '', $rawMinChequeVal) ?: '';

    $currentRoundingMode = strtolower(trim((string) ($settings['installment_rounding_mode'] ?? 'none')));
    if (!in_array($currentRoundingMode, ['none', 'up', 'down'], true)) {
        $currentRoundingMode = 'none';
    }
    $currentRoundingFactor = (int) ($settings['installment_rounding_factor'] ?? 1000);

    $normalizedPlans = collect($installment_types)->map(function ($plan, $idx) {
        $cfg = is_array($plan['default_tier_config'] ?? null) ? $plan['default_tier_config'] : [];
        $allowed = $cfg['allowed_intervals'] ?? ($plan['allowed_intervals'] ?? []);
        if (is_string($allowed)) {
            $allowed = json_decode($allowed, true) ?: [];
        }
        $allowed = array_values(array_map('intval', is_array($allowed) ? $allowed : []));

        $tiers = collect($plan['price_tiers'] ?? [])->values()->map(function ($t, $ti) {
            return [
                'id'        => $t['id'] ?? ('tier_' . $ti . '_' . uniqid()),
                'min_price' => (string) preg_replace('/[^\d]/', '', (string) ($t['min_price'] ?? '')),
                'max_price' => (string) preg_replace('/[^\d]/', '', (string) ($t['max_price'] ?? '')),
            ];
        })->all();

        $brandConfigs = is_array($plan['brand_configs'] ?? null) ? $plan['brand_configs'] : [];

        return [
            'id'           => $plan['id'] ?? ('inst_' . $idx . '_' . uniqid()),
            'title'        => (string) ($plan['title'] ?? ''),
            'is_special'   => !empty($plan['is_special']),
            'teeth_limit'  => (string) ($plan['teeth_limit'] ?? ''),
            'start_month'  => (string) ($plan['start_month'] ?? ''),
            'end_month'    => (string) ($plan['end_month'] ?? ''),
            'open'         => $idx === 0,
            'price_tiers'  => $tiers,
            'brand_configs' => $brandConfigs,
            'default_tier_config' => [
                'max_months'         => (string) ($cfg['max_months'] ?? ''),
                'payment_stages'     => (string) ($cfg['payment_stages'] ?? ''),
                'annual_fee_percent' => (string) ($cfg['annual_fee_percent'] ?? ''),
                'calculation_mode'   => in_array(($cfg['calculation_mode'] ?? 'default'), ['default', 'flat_rate', 'custom'], true) ? $cfg['calculation_mode'] : 'default',
                'custom_formula'     => (string) ($cfg['custom_formula'] ?? ''),
                'allowed_intervals'  => $allowed,
                'default_interval'   => (string) ($cfg['default_interval'] ?? ($plan['default_interval'] ?? '')),
                'down_payments_map'  => is_array($cfg['down_payments_map'] ?? null) ? $cfg['down_payments_map'] : new \stdClass(),
                'fees_map'           => is_array($cfg['fees_map'] ?? null) ? $cfg['fees_map'] : new \stdClass(),
            ],
        ];
    })->values()->all();

    $labelClass = 'block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5';
    $inputClass = 'w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-4 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-hidden transition-all';
    $textareaClass = 'w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-4 py-3 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-hidden transition-all';

    $cancelUrl = Route::has('user.dashboard') ? route('user.dashboard') : url()->previous();

    $quickAccessGroups = [
        [
            'title' => 'دسترسی سریع پنل',
            'items' => array_values(array_filter([
                Route::has('user.dashboard') ? [
                    'label' => 'داشبورد کاربری',
                    'description' => 'بازگشت به نمای کلی و گزارش‌های پنل',
                    'href' => route('user.dashboard'),
                    'variant' => 'indigo',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>',
                ] : null,
                Route::has('user.settings.clients.dashboard') ? [
                    'label' => 'کنترل پرتال مشتریان',
                    'description' => 'تنظیمات بخش پرداخت و مالی پرتال',
                    'href' => route('user.settings.clients.dashboard'),
                    'variant' => 'sky',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
                ] : null,
                Route::has('user.settings.market.general') ? [
                    'label' => 'تنظیمات فروشگاه',
                    'description' => 'پیکربندی سفارش‌ها و پرداخت فروشگاه',
                    'href' => route('user.settings.market.general'),
                    'variant' => 'emerald',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>',
                ] : null,
                Route::has('user.clients.index') ? [
                    'label' => 'لیست مشتریان',
                    'description' => 'مشاهده پرونده‌ها و سوابق مالی مشتریان',
                    'href' => route('user.clients.index'),
                    'variant' => 'amber',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
                ] : null,
            ])),
        ],
    ];

    $tabsConfig = [
        [
            'key' => 'gateways',
            'label' => 'پایه و درگاه‌های آنلاین',
            'short' => 'درگاه‌ها',
            'icon' => '<svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9"/></svg>',
        ],
        [
            'key' => 'pos_cod',
            'label' => 'کارتخوان (POS) و پرداخت در محل',
            'short' => 'کارتخوان',
            'badge' => count($pos_devices) > 0 ? $faNum(count($pos_devices)) : null,
            'icon' => '<svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>',
        ],
        [
            'key' => 'bank_transfer',
            'label' => 'حساب‌های انتقال بانکی',
            'short' => 'بانکی',
            'badge' => count($bank_transfer_accounts) > 0 ? $faNum(count($bank_transfer_accounts)) : null,
            'icon' => '<svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>',
        ],
        [
            'key' => 'installments',
            'label' => 'پرداخت قسطی و سررسیدها',
            'short' => 'اقساط',
            'badge' => count($installment_types) > 0 ? $faNum(count($installment_types)) : null,
            'icon' => '<svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>',
        ],
    ];

    // Remove tabs the tenant is not verified to use (no empty/locked tabs).
    $tabsConfig = array_values(array_filter($tabsConfig, function (array $tab) use ($kycCanOnline, $kycCanTransfer, $kycCanInstallment, $kycCanPos, $kycCanCod): bool {
        return match ($tab['key']) {
            'gateways' => true, // base currency settings stay available
            'pos_cod' => $kycCanPos || $kycCanCod,
            'bank_transfer' => $kycCanTransfer,
            'installments' => $kycCanInstallment,
            default => true,
        };
    }));

    $activeGatewaysCount = collect(['zarinpal_status', 'zibal_status', 'behpardakht_status', 'sep_status'])
        ->filter(fn ($k) => ($settings[$k] ?? 'inactive') === 'active')
        ->count();
@endphp

@section('title', 'تنظیمات مالی و پرداخت')

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-12"
         @portal-toast.window="window.toast?.success($event.detail || 'کپی شد')"
         x-data="{
             activeTab: 'gateways',
             currency: @js($currency),
             zarinpalActive: @js(($settings['zarinpal_status'] ?? 'inactive') === 'active'),
             zibalActive: @js(($settings['zibal_status'] ?? 'inactive') === 'active'),
             behpardakhtActive: @js(($settings['behpardakht_status'] ?? 'inactive') === 'active'),
             sepActive: @js(($settings['sep_status'] ?? 'inactive') === 'active'),
             posActive: @js(($settings['pos_status'] ?? 'inactive') === 'active'),
             bankTransferActive: @js(($settings['bank_transfer_status'] ?? 'inactive') === 'active'),
             codActive: @js(($settings['cod_status'] ?? 'inactive') === 'active'),
             installmentActive: @js(($settings['installment_status'] ?? 'inactive') === 'active'),
             roundingMode: @js($currentRoundingMode),
             roundingFactor: @js((string) $currentRoundingFactor),
             posDevices: @js(collect($pos_devices)->map(fn ($d, $i) => [
                 'id' => $d['id'] ?? ('pos_' . $i . '_' . uniqid()),
                 'name' => $d['name'] ?? '',
                 'bank_id' => (string) ($d['bank_id'] ?? ''),
                 'account_number' => $d['account_number'] ?? '',
             ])->values()->all()),
             bankAccounts: @js(collect($bank_transfer_accounts)->map(fn ($a, $i) => [
                 'id' => $a['id'] ?? ('bank_' . $i . '_' . uniqid()),
                 'bank_id' => (string) ($a['bank_id'] ?? ''),
                 'bank_name' => $a['bank_name'] ?? ($a['name'] ?? ''),
                 'owner_name' => $a['owner_name'] ?? ($a['name'] ?? ''),
                 'card_number' => preg_replace('/\D/', '', (string) ($a['card_number'] ?? '')),
                 'account_number' => $a['account_number'] ?? '',
                 'iban' => (string) ($a['iban'] ?? ''),
                 'is_active' => !isset($a['is_active']) || (bool) $a['is_active'],
             ])->values()->all()),
             installmentPlans: @js($normalizedPlans),
             availableServices: @js($availableServices ?? []),
             banksMap: @js($bankOptions),
             isAccountingActive: @js((bool) $isAccountingActive),
             intervalChoices: [
                 { val: 1, label: '۱ ماهه (ماهانه)' },
                 { val: 2, label: '۲ ماه یک‌بار' },
                 { val: 3, label: '۳ ماهه (فصلی)' },
                 { val: 4, label: '۴ ماه یک‌بار' },
                 { val: 6, label: '۶ ماه یک‌بار' },
                 { val: 12, label: '۱۲ ماهه (سالانه)' }
             ],
             toFa(val) {
                 const fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
                 return String(val ?? '').replace(/\d/g, (d) => fa[Number(d)]);
             },
             toEn(val) {
                 const fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
                 const ar = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
                 let s = String(val ?? '');
                 for (let i = 0; i < 10; i++) s = s.replaceAll(fa[i], i).replaceAll(ar[i], i);
                 return s;
             },
             formatNumFa(val) {
                 const n = Number(this.toEn(val).replace(/[^\d]/g, '') || 0);
                 return this.toFa(n.toLocaleString('en-US'));
             },
             currencyLabel() {
                 return this.currency === 'rial' ? 'ریال' : 'تومان';
             },
             addPos() {
                 this.posDevices.push({
                     id: 'pos_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6),
                     name: '',
                     bank_id: '',
                     account_number: ''
                 });
                 window.toast?.success('یک دستگاه کارتخوان جدید اضافه شد.');
             },
             removePos(idx) {
                 this.posDevices.splice(idx, 1);
                 window.toast?.success('دستگاه کارتخوان حذف شد.');
             },
             addBank() {
                 this.bankAccounts.push({
                     id: 'bank_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6),
                     bank_id: '',
                     bank_name: '',
                     owner_name: '',
                     card_number: '',
                     account_number: '',
                     iban: '',
                     is_active: true
                 });
                 window.toast?.success('یک حساب بانکی جدید اضافه شد.');
             },
             removeBank(idx) {
                 this.bankAccounts.splice(idx, 1);
                 window.toast?.success('حساب بانکی حذف شد.');
             },
             bankTitle(acc) {
                 if (acc.bank_id && this.banksMap[acc.bank_id]) return this.banksMap[acc.bank_id];
                 return acc.bank_name || '';
             },
             addPlan() {
                 this.installmentPlans.push({
                     id: 'inst_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6),
                     title: '',
                     is_special: false,
                     teeth_limit: '',
                     start_month: '',
                     end_month: '',
                     open: true,
                     price_tiers: [],
                     brand_configs: {},
                     default_tier_config: {
                         max_months: '',
                         payment_stages: '',
                         annual_fee_percent: '',
                         calculation_mode: 'default',
                         custom_formula: '',
                         allowed_intervals: [],
                         default_interval: '',
                         down_payments_map: {},
                         fees_map: {}
                     }
                 });
                 window.toast?.success('یک طرح اقساطی جدید اضافه شد.');
                 this.$nextTick(() => {
                     if (window.jalaliDatepicker) {
                         jalaliDatepicker.startWatch({ selector: '[data-jdp-only-date]', minDate: 'attr' });
                     }
                 });
             },
             removePlan(idx) {
                 this.installmentPlans.splice(idx, 1);
                 window.toast?.success('طرح اقساطی حذف شد.');
             },
             addTier(plan) {
                 if (!Array.isArray(plan.price_tiers)) plan.price_tiers = [];
                 plan.price_tiers.push({
                     id: 'tier_' + Date.now() + '_' + Math.random().toString(36).slice(2, 6),
                     min_price: '',
                     max_price: ''
                 });
                 window.toast?.success('بازه قیمتی جدید اضافه شد.');
             },
             removeTier(plan, tIdx) {
                 plan.price_tiers.splice(tIdx, 1);
                 window.toast?.success('بازه قیمتی حذف شد.');
             },
             planMonthsList(cfg) {
                 const maxM = parseInt(this.toEn(cfg.max_months || '0'), 10) || 0;
                 const step = Math.max(1, parseInt(this.toEn(cfg.payment_stages || '1'), 10) || 1);
                 if (maxM <= 0) return [];
                 const list = [];
                 for (let m = step; m <= maxM; m += step) list.push(m);
                 return list;
             },
             copyFirstMapVal(mapObj, monthsList) {
                 if (!monthsList.length) return;
                 const first = mapObj[monthsList[0]] ?? mapObj[String(monthsList[0])] ?? '';
                 monthsList.forEach(m => { mapObj[m] = first; });
                 window.toast?.info('مقدار اولین بازه در تمام بازه‌ها کپی شد.');
             },
             togglePlanInterval(cfg, val) {
                 if (!Array.isArray(cfg.allowed_intervals)) cfg.allowed_intervals = [];
                 const idx = cfg.allowed_intervals.indexOf(val);
                 if (idx >= 0) cfg.allowed_intervals.splice(idx, 1);
                 else cfg.allowed_intervals.push(val);
             },
             insertFormulaToken(plan, token) {
                 const cur = plan.default_tier_config.custom_formula || '';
                 plan.default_tier_config.custom_formula = cur ? (cur + ' ' + token) : token;
                 window.toast?.info('متغیر به فرمول اضافه شد.');
             },
             brandKey(serviceId, tabTitle, sectionTitle, brandName, brandUuid = null) {
                 if (brandUuid) return 'uuid__' + String(brandUuid).trim();
                 const cl = (v) => String(v || '').trim().replace(/\s+/g, ' ');
                 return `${cl(serviceId)}__${cl(tabTitle)}__${cl(sectionTitle)}__${cl(brandName)}`;
             },
             isBrandActive(plan, key, fallbackKey) {
                 const bc = plan.brand_configs || {};
                 return Boolean((bc[key] && bc[key].active) || (fallbackKey && bc[fallbackKey] && bc[fallbackKey].active));
             },
             toggleBrand(plan, key, checked) {
                 if (!plan.brand_configs) plan.brand_configs = {};
                 if (checked) {
                     const prev = plan.brand_configs[key] || {};
                     plan.brand_configs[key] = { active: true, tiers: prev.tiers || {} };
                 } else {
                     delete plan.brand_configs[key];
                 }
             },
             toggleSectionBrands(plan, serviceId, tabTitle, section, checked) {
                 (section.brands || []).forEach(b => {
                     const k = this.brandKey(serviceId, tabTitle, section.title, b.name, b.brand_uuid);
                     this.toggleBrand(plan, k, checked);
                 });
             },
             isSectionAllActive(plan, serviceId, tabTitle, section) {
                 const bs = section.brands || [];
                 if (!bs.length) return false;
                 return bs.every(b => this.isBrandActive(
                     plan,
                     this.brandKey(serviceId, tabTitle, section.title, b.name, b.brand_uuid),
                     this.brandKey(serviceId, tabTitle, section.title, b.name)
                 ));
             },
             countPlanBrands(plan) {
                 return Object.values(plan.brand_configs || {}).filter(c => c && c.active).length;
             },
             get roundedPreview() {
                 const sample = 345200;
                 const factor = parseInt(this.toEn(this.roundingFactor), 10) || 0;
                 if (this.roundingMode === 'none' || factor <= 0) return sample;
                 if (this.roundingMode === 'up') return Math.ceil(sample / factor) * factor;
                 if (this.roundingMode === 'down') return Math.floor(sample / factor) * factor;
                 return sample;
             },
             selectAllDueDays(checked) {
                 document.querySelectorAll('.due-day-checkbox').forEach(cb => { cb.checked = checked; });
                 window.toast?.info(checked ? 'تمام روزهای ماه انتخاب شدند.' : 'انتخاب روزهای سررسید پاک شد.');
             },
             init() {
                 this.$nextTick(() => {
                     if (window.jalaliDatepicker) {
                         jalaliDatepicker.startWatch({ selector: '[data-jdp-only-date]', minDate: 'attr' });
                     }
                 });
             }
         }">

        {{-- هدر صفحه --}}
        <header class="space-y-2.5 sm:space-y-3">
            <div class="flex flex-row items-center justify-between gap-2 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5 sm:w-5.5 sm:h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                                تنظیمات مالی و پرداخت
                            </h1>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 shrink-0 flex-wrap">
                    <x-ui.quick-access :groups="$quickAccessGroups"/>
                    <a href="{{ $cancelUrl }}"
                       title="بازگشت"
                       aria-label="بازگشت"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold shadow-2xs transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor"
                             viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span class="hidden sm:inline">بازگشت</span>
                    </a>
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
        @if($errors->any())
            <x-ui.alert variant="error" title="خطا در اعتبارسنجی اطلاعات" :dismissible="true">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif
        @if(!$isAccountingActive)
            <x-ui.alert variant="warning" title="ماژول حسابداری غیرفعال است">
                برای اتصال درگاه‌ها، کارتخوان‌ها و حساب‌های بانکی به صندوق‌های مالی، ابتدا ماژول حسابداری باید توسط مدیر
                سیستم فعال شود.
            </x-ui.alert>
        @endif

        @if(!empty($kycLockedLabels))
            <div
                class="rounded-2xl border border-amber-200 dark:border-amber-800/60 bg-amber-50 dark:bg-amber-950/30 p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs sm:text-sm font-black text-amber-900 dark:text-amber-200">برخی روش‌های پرداخت به
                        دلیل سطح احراز هویت فعلی نمایش داده نمیشوند:</p>
                    <p class="text-xs font-bold text-amber-800/80 dark:text-amber-300/80 mt-1">{{ implode('، ', $kycLockedLabels) }}</p>
                </div>
                <a href="{{ \Illuminate\Support\Facades\Route::has('tenant.kyc.index') ? route('tenant.kyc.index') : url('/user/kyc') }}"
                   class="inline-flex items-center justify-center h-10 px-4 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-black transition-colors">
                    تکمیل احراز هویت
                </a>
            </div>
        @endif

        <form action="{{ route('user.settings.payment.update') }}" method="POST" id="main-settings-form"
              class="space-y-6">
            @csrf

            <div
                class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 shadow-xs overflow-visible">
                <x-ui.responsive-tabs
                    :tabs="$tabsConfig"
                    active-var="activeTab"
                    :primary-count="2"
                    more-label="سایر بخش‌ها"
                />

                <div class="p-5 sm:p-7">
                    <div x-show="activeTab === 'gateways'" class="space-y-8">

                        <section class="space-y-4">
                            <div
                                class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-gray-700/60">
                                <div>
                                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۱.
                                        پیکربندی پایه مالی</h2>
                                </div>
                                <x-ui.badge variant="neutral" size="xs">تنظیمات سراسری</x-ui.badge>
                            </div>

                            <div
                                class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/35 p-5 sm:p-6 space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-5 items-start">
                                    <div>
                                        <label class="{{ $labelClass }}">واحد پول سیستم</label>
                                        <x-ui.segmented-button
                                            name="payment_currency"
                                            model="currency"
                                            :value="$currency"
                                            :options="['toman' => 'تومان', 'rial' => 'ریال']"
                                            size="md"
                                            :full-width="true"
                                            class="h-11"
                                        />
                                    </div>

                                    <div>
                                        @if($kycCanOnline)
                                            <x-ui.searchable-select
                                                name="default_payment_gateway"
                                                id="default_payment_gateway"
                                                label="درگاه اینترنتی پیش‌فرض"
                                                :options="$gatewayOptions"
                                                :value="$defaultGatewayVal"
                                                placeholder="انتخاب درگاه پیش‌فرض..."
                                                :searchable="false"
                                                size="lg"
                                            />
                                        @else
                                            {{-- Keep the stored value when saving unrelated settings. --}}
                                            <input type="hidden" name="default_payment_gateway"
                                                   value="{{ $defaultGatewayVal }}">
                                        @endif
                                    </div>

                                    <div>
                                        <label class="{{ $labelClass }}">آدرس بازگشت درگاه (Callback)</label>
                                        <div
                                            class="h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3.5 flex items-center justify-between gap-2">
                                            <span class="text-xs font-medium text-gray-600 dark:text-gray-300 truncate"
                                                  dir="ltr">
                                                /settings/payment/verify/{{ $defaultGatewayVal ?: 'zarinpal' }}
                                            </span>
                                            <x-portal.copy
                                                :text="route('settings.payment.verify', ['gateway' => $defaultGatewayVal ?: 'zarinpal'])"
                                                label="کپی آدرس بازگشت"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <div class="pt-5 border-t border-gray-200/70 dark:border-gray-700/60 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-gray-800 dark:text-gray-200">روش‌های پرداخت فعال سیستم</span>
                                        <span class="text-[11px] text-gray-400">در فرم‌های نوبت‌دهی، فاکتور و پرتال مشتریان اعمال می‌شوند</span>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                                        @if($kycCanOnline)
                                            <x-ui.checkbox :card="true" name="active_payment_methods[]" value="online"
                                                           label="درگاه اینترنتی" description="پرداخت آنلاین شتاب"
                                                           :checked="in_array('online', $activePaymentMethods)"/>
                                        @endif
                                        @if($kycCanPos)
                                            <x-ui.checkbox :card="true" name="active_payment_methods[]" value="pos"
                                                           label="دستگاه POS" description="کارتخوان حضوری"
                                                           :checked="in_array('pos', $activePaymentMethods)"/>
                                        @endif
                                        @if($kycCanTransfer)
                                            <x-ui.checkbox :card="true" name="active_payment_methods[]" value="transfer"
                                                           label="انتقال بانکی" description="کارت به کارت و شبا"
                                                           :checked="in_array('transfer', $activePaymentMethods)"/>
                                        @endif
                                        @if($kycCanCod)
                                            <x-ui.checkbox :card="true" name="active_payment_methods[]" value="cod"
                                                           label="پرداخت در محل" description="تسویه هنگام تحویل"
                                                           :checked="in_array('cod', $activePaymentMethods)"/>
                                        @endif
                                        @if($kycCanInstallment)
                                            <x-ui.checkbox :card="true" name="active_payment_methods[]"
                                                           value="installment"
                                                           label="پرداخت قسطی" description="اقساط و چک صیادی"
                                                           :checked="in_array('installment', $activePaymentMethods)"/>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </section>

                        @if($kycCanOnline)
                            <section class="space-y-4">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-gray-700/60">
                                    <div>
                                        <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۲.
                                            درگاه‌های پرداخت آنلاین</h2>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">اطلاعات پذیرنده هر
                                            درگاه
                                            را وارد کرده و با دکمه «تست اتصال» صحت اتصال را بررسی کنید</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
                                    <div class="h-full">
                                        <input type="hidden" name="zarinpal_status"
                                               :value="zarinpalActive ? 'active' : 'inactive'">
                                        <x-ui.accordion-card
                                            title="زرین‌پال"
                                            :open="($settings['zarinpal_status'] ?? 'inactive') === 'active'"
                                            variant="neutral"
                                            class="h-full flex flex-col border-gray-200/80 dark:border-gray-700/60"
                                            body-class="p-5 flex-1 flex flex-col justify-between gap-5"
                                        >
                                            <x-slot:icon>
                                                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                                </svg>
                                            </x-slot:icon>
                                            <x-slot:badge>
                                            <span x-show="zarinpalActive" x-cloak><x-ui.badge variant="emerald"
                                                                                              size="xs"
                                                                                              dot>فعال</x-ui.badge></span>
                                                <span x-show="!zarinpalActive" x-cloak><x-ui.badge variant="neutral"
                                                                                                   size="xs">غیرفعال</x-ui.badge></span>
                                            </x-slot:badge>
                                            <x-slot:actions>
                                                <x-ui.toggle x-model="zarinpalActive" color="emerald" size="sm"/>
                                            </x-slot:actions>

                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                                                <div>
                                                    <label class="{{ $labelClass }}">محیط اجرا</label>
                                                    <x-ui.segmented-button
                                                        name="zarinpal_sandbox"
                                                        :value="(string) ($settings['zarinpal_sandbox'] ?? '0')"
                                                        :options="['0' => 'عملیاتی (Live)', '1' => 'تست (Sandbox)']"
                                                        size="md"
                                                        :full-width="true"
                                                        class="h-11"
                                                    />
                                                </div>

                                                <div>
                                                    <x-ui.searchable-select
                                                        name="zarinpal_bank_id"
                                                        id="zarinpal_bank_id"
                                                        label="بانک متصل (حسابداری)"
                                                        :options="$bankOptions"
                                                        :value="(string) ($settings['zarinpal_bank_id'] ?? '')"
                                                        :disabled="!$isAccountingActive"
                                                        size="lg"
                                                    />
                                                </div>

                                                <div class="sm:col-span-2">
                                                    <label for="zarinpal_merchant_id" class="{{ $labelClass }}">کد مرچنت
                                                        (Merchant ID)</label>
                                                    <input type="text" id="zarinpal_merchant_id"
                                                           name="zarinpal_merchant_id"
                                                           value="{{ $settings['zarinpal_merchant_id'] ?? '' }}"
                                                           dir="ltr" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"
                                                           class="{{ $inputClass }} text-left">
                                                </div>
                                            </div>

                                            <div
                                                class="pt-4 mt-auto border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-3">
                                                <span class="text-[11px] font-medium text-gray-400">ارسال تراکنش آزمایشی به درگاه</span>
                                                <x-ui.action-button id="test-zarinpal-btn" variant="indigo" size="md"
                                                                    label="تست اتصال زرین‌پال"
                                                                    toast-message="در حال اتصال آزمایشی به زرین‌پال..."
                                                                    toast-type="info">
                                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                         stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                              d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                                    </svg>
                                                </x-ui.action-button>
                                            </div>
                                        </x-ui.accordion-card>
                                    </div>

                                    <div class="h-full">
                                        <input type="hidden" name="zibal_status"
                                               :value="zibalActive ? 'active' : 'inactive'">
                                        <x-ui.accordion-card
                                            title="زیبال"
                                            :open="($settings['zibal_status'] ?? 'inactive') === 'active'"
                                            variant="neutral"
                                            class="h-full flex flex-col border-gray-200/80 dark:border-gray-700/60"
                                            body-class="p-5 flex-1 flex flex-col justify-between gap-5"
                                        >
                                            <x-slot:icon>
                                                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                                </svg>
                                            </x-slot:icon>
                                            <x-slot:badge>
                                            <span x-show="zibalActive" x-cloak><x-ui.badge variant="emerald" size="xs"
                                                                                           dot>فعال</x-ui.badge></span>
                                                <span x-show="!zibalActive" x-cloak><x-ui.badge variant="neutral"
                                                                                                size="xs">غیرفعال</x-ui.badge></span>
                                            </x-slot:badge>
                                            <x-slot:actions>
                                                <x-ui.toggle x-model="zibalActive" color="emerald" size="sm"/>
                                            </x-slot:actions>

                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                                                <div>
                                                    <label for="zibal_merchant_id" class="{{ $labelClass }}">کد مرچنت
                                                        (Merchant)</label>
                                                    <input type="text" id="zibal_merchant_id" name="zibal_merchant_id"
                                                           value="{{ $settings['zibal_merchant_id'] ?? '' }}"
                                                           dir="ltr" placeholder="zibal"
                                                           class="{{ $inputClass }} text-left">
                                                </div>

                                                <div>
                                                    <x-ui.searchable-select
                                                        name="zibal_bank_id"
                                                        id="zibal_bank_id"
                                                        label="بانک متصل (حسابداری)"
                                                        :options="$bankOptions"
                                                        :value="(string) ($settings['zibal_bank_id'] ?? '')"
                                                        :disabled="!$isAccountingActive"
                                                        size="lg"
                                                    />
                                                </div>
                                            </div>

                                            <div
                                                class="pt-4 mt-auto border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-3">
                                                <span class="text-[11px] font-medium text-gray-400">ارسال تراکنش آزمایشی به درگاه</span>
                                                <x-ui.action-button id="test-zibal-btn" variant="indigo" size="md"
                                                                    label="تست اتصال زیبال"
                                                                    toast-message="در حال اتصال آزمایشی به زیبال..."
                                                                    toast-type="info">
                                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                         stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                              d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                                    </svg>
                                                </x-ui.action-button>
                                            </div>
                                        </x-ui.accordion-card>
                                    </div>

                                    <div class="h-full">
                                        <input type="hidden" name="behpardakht_status"
                                               :value="behpardakhtActive ? 'active' : 'inactive'">
                                        <x-ui.accordion-card
                                            title="به‌پرداخت ملت"
                                            :open="($settings['behpardakht_status'] ?? 'inactive') === 'active'"
                                            variant="neutral"
                                            class="h-full flex flex-col border-gray-200/80 dark:border-gray-700/60"
                                            body-class="p-5 flex-1 flex flex-col justify-between gap-5"
                                        >
                                            <x-slot:icon>
                                                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                                </svg>
                                            </x-slot:icon>
                                            <x-slot:badge>
                                            <span x-show="behpardakhtActive" x-cloak><x-ui.badge variant="emerald"
                                                                                                 size="xs"
                                                                                                 dot>فعال</x-ui.badge></span>
                                                <span x-show="!behpardakhtActive" x-cloak><x-ui.badge variant="neutral"
                                                                                                      size="xs">غیرفعال</x-ui.badge></span>
                                            </x-slot:badge>
                                            <x-slot:actions>
                                                <x-ui.toggle x-model="behpardakhtActive" color="emerald" size="sm"/>
                                            </x-slot:actions>

                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                                                <div
                                                    x-data="{ rawTerm: @js((string) ($settings['behpardakht_terminal_id'] ?? '')) }">
                                                    <label for="behpardakht_terminal_id" class="{{ $labelClass }}">شماره
                                                        ترمینال (Terminal ID)</label>
                                                    <input type="hidden" name="behpardakht_terminal_id"
                                                           :value="toEn(rawTerm)">
                                                    <input type="text" id="behpardakht_terminal_id"
                                                           :value="toFa(rawTerm)"
                                                           @input="rawTerm = toEn($event.target.value); $event.target.value = toFa(rawTerm)"
                                                           dir="ltr" class="{{ $inputClass }} text-left">
                                                </div>
                                                <div>
                                                    <label for="behpardakht_username" class="{{ $labelClass }}">نام
                                                        کاربری
                                                        (Username)</label>
                                                    <input type="text" id="behpardakht_username"
                                                           name="behpardakht_username"
                                                           value="{{ $settings['behpardakht_username'] ?? '' }}"
                                                           dir="ltr" class="{{ $inputClass }} text-left">
                                                </div>
                                                <div>
                                                    <x-ui.password-input
                                                        name="behpardakht_password"
                                                        id="behpardakht_password"
                                                        label="رمز عبور (Password)"
                                                        :value="$settings['behpardakht_password'] ?? ''"
                                                    />
                                                </div>
                                                <div>
                                                    <x-ui.searchable-select
                                                        name="behpardakht_bank_id"
                                                        id="behpardakht_bank_id"
                                                        label="بانک متصل (حسابداری)"
                                                        :options="$bankOptions"
                                                        :value="(string) ($settings['behpardakht_bank_id'] ?? '')"
                                                        :disabled="!$isAccountingActive"
                                                        size="lg"
                                                    />
                                                </div>
                                            </div>

                                            <div
                                                class="pt-4 mt-auto border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-3">
                                                <span class="text-[11px] font-medium text-gray-400">ارسال تراکنش آزمایشی به درگاه</span>
                                                <x-ui.action-button id="test-behpardakht-btn" variant="indigo" size="md"
                                                                    label="تست اتصال ملت"
                                                                    toast-message="در حال اتصال آزمایشی به به‌پرداخت ملت..."
                                                                    toast-type="info">
                                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                         stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                              d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                                    </svg>
                                                </x-ui.action-button>
                                            </div>
                                        </x-ui.accordion-card>
                                    </div>

                                    <div class="h-full">
                                        <input type="hidden" name="sep_status"
                                               :value="sepActive ? 'active' : 'inactive'">
                                        <x-ui.accordion-card
                                            title="سامان کیش (سپ)"
                                            :open="($settings['sep_status'] ?? 'inactive') === 'active'"
                                            variant="neutral"
                                            class="h-full flex flex-col border-gray-200/80 dark:border-gray-700/60"
                                            body-class="p-5 flex-1 flex flex-col justify-between gap-5"
                                        >
                                            <x-slot:icon>
                                                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                                </svg>
                                            </x-slot:icon>
                                            <x-slot:badge>
                                            <span x-show="sepActive" x-cloak><x-ui.badge variant="emerald" size="xs"
                                                                                         dot>فعال</x-ui.badge></span>
                                                <span x-show="!sepActive" x-cloak><x-ui.badge variant="neutral"
                                                                                              size="xs">غیرفعال</x-ui.badge></span>
                                            </x-slot:badge>
                                            <x-slot:actions>
                                                <x-ui.toggle x-model="sepActive" color="emerald" size="sm"/>
                                            </x-slot:actions>

                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                                                <div
                                                    x-data="{ rawTerm: @js((string) ($settings['sep_terminal_id'] ?? '')) }">
                                                    <label for="sep_terminal_id" class="{{ $labelClass }}">شماره ترمینال
                                                        (Terminal ID)</label>
                                                    <input type="hidden" name="sep_terminal_id" :value="toEn(rawTerm)">
                                                    <input type="text" id="sep_terminal_id"
                                                           :value="toFa(rawTerm)"
                                                           @input="rawTerm = toEn($event.target.value); $event.target.value = toFa(rawTerm)"
                                                           dir="ltr" placeholder="۱۲۳۴۵۶۷۸"
                                                           class="{{ $inputClass }} text-left">
                                                </div>
                                                <div>
                                                    <x-ui.searchable-select
                                                        name="sep_bank_id"
                                                        id="sep_bank_id"
                                                        label="بانک متصل (حسابداری)"
                                                        :options="$bankOptions"
                                                        :value="(string) ($settings['sep_bank_id'] ?? '')"
                                                        :disabled="!$isAccountingActive"
                                                        size="lg"
                                                    />
                                                </div>
                                            </div>

                                            <div
                                                class="pt-4 mt-auto border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-3">
                                                <span class="text-[11px] font-medium text-gray-400">ارسال تراکنش آزمایشی به درگاه</span>
                                                <x-ui.action-button id="test-sep-btn" variant="indigo" size="md"
                                                                    label="تست اتصال سپ"
                                                                    toast-message="در حال اتصال آزمایشی به سامان کیش..."
                                                                    toast-type="info">
                                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                         stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                              d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                                    </svg>
                                                </x-ui.action-button>
                                            </div>
                                        </x-ui.accordion-card>
                                    </div>
                                </div>
                            </section>
                        @endif
                    </div>

                    @if($kycCanPos || $kycCanCod)
                    <div x-show="activeTab === 'pos_cod'" x-cloak>
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
                            <div class="lg:col-span-7 flex flex-col">
                                <input type="hidden" name="pos_status" :value="posActive ? 'active' : 'inactive'">
                                <x-ui.accordion-card
                                    title="دستگاه‌های کارتخوان (POS)"
                                    variant="neutral"
                                    class="h-full flex flex-col border-gray-200/80 dark:border-gray-700/60"
                                    body-class="p-5 sm:p-6 flex-1 flex flex-col justify-between gap-5"
                                >
                                    <x-slot:icon>
                                        <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                        </svg>
                                    </x-slot:icon>
                                    <x-slot:badge>
                                        <span x-show="posActive" x-cloak><x-ui.badge variant="emerald" size="xs" dot>فعال</x-ui.badge></span>
                                        <span x-show="!posActive" x-cloak><x-ui.badge variant="neutral" size="xs">غیرفعال</x-ui.badge></span>
                                    </x-slot:badge>
                                    <x-slot:actions>
                                        <x-ui.toggle x-model="posActive" color="emerald" size="sm"/>
                                    </x-slot:actions>

                                    <div class="space-y-4">
                                        <div class="flex flex-wrap items-center justify-between gap-3">
                                            <p class="text-xs text-gray-500 dark:text-gray-400">دستگاه‌های کارتخوان
                                                حضوری و حساب بانکی متصل به هر دستگاه</p>
                                            <x-ui.action-button variant="indigo" size="md" label="افزودن دستگاه جدید"
                                                                @click="addPos()">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                     stroke-width="2.2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M12 4v16m8-8H4"/>
                                                </svg>
                                            </x-ui.action-button>
                                        </div>

                                        <div id="pos-devices-container" data-alpine-managed class="space-y-3.5">
                                            <template x-if="posDevices.length === 0">
                                                <x-ui.empty-state
                                                    title="هیچ دستگاه کارتخوانی ثبت نشده"
                                                    description="برای ثبت دستگاه جدید روی دکمه «افزودن دستگاه جدید» کلیک کنید."
                                                />
                                            </template>

                                            <template x-for="(dev, idx) in posDevices" :key="dev.id">
                                                <div
                                                    class="p-4 sm:p-5 rounded-2xl border border-gray-200/80 dark:border-gray-700/70 bg-gray-50/60 dark:bg-gray-900/40 space-y-4">
                                                    <input type="hidden" :name="`pos_devices[${idx}][id]`"
                                                           :value="dev.id">

                                                    <div
                                                        class="flex items-center justify-between gap-3 pb-3 border-b border-gray-200/70 dark:border-gray-700/60">
                                                        <div class="flex items-center gap-2 min-w-0">
                                                            <span
                                                                class="w-7 h-7 rounded-lg bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs font-black text-gray-700 dark:text-gray-200 flex items-center justify-center shrink-0"
                                                                x-text="toFa(idx + 1)"></span>
                                                            <span
                                                                class="text-xs font-black text-gray-800 dark:text-gray-100 truncate"
                                                                x-text="dev.name || 'دستگاه کارتخوان'"></span>
                                                        </div>
                                                        <x-ui.delete-button size="sm" @confirmed="removePos(idx)"/>
                                                    </div>

                                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                                                        <div class="space-y-1.5">
                                                            <label
                                                                class="block text-xs font-bold text-gray-700 dark:text-gray-300">نام
                                                                دستگاه</label>
                                                            <input type="text" :name="`pos_devices[${idx}][name]`"
                                                                   x-model="dev.name"
                                                                   placeholder="مثال: کارتخوان سامان"
                                                                   class="{{ $inputClass }}">
                                                        </div>

                                                        <div>
                                                            <x-ui.searchable-select
                                                                name-expr="`pos_devices[${idx}][bank_id]`"
                                                                label="بانک متصل"
                                                                :options="$bankOptions"
                                                                x-model="dev.bank_id"
                                                                dynamic-value="dev.bank_id"
                                                                :disabled="!$isAccountingActive"
                                                                size="lg"
                                                            />
                                                        </div>

                                                        <div class="space-y-1.5">
                                                            <label
                                                                class="block text-xs font-bold text-gray-700 dark:text-gray-300">شماره
                                                                حساب / ترمینال</label>
                                                            <input type="hidden"
                                                                   :name="`pos_devices[${idx}][account_number]`"
                                                                   :value="toEn(dev.account_number)">
                                                            <input type="text" dir="ltr"
                                                                   :value="toFa(dev.account_number)"
                                                                   @input="dev.account_number = toEn($event.target.value); $event.target.value = toFa(dev.account_number)"
                                                                   placeholder="۱۲۳-۴۵۶-۷۸۹"
                                                                   class="{{ $inputClass }} text-left">
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="mt-auto">
                                        <label for="pos_guidance" class="{{ $labelClass }}">متن راهنمای پرداخت با
                                            کارتخوان</label>
                                        <textarea id="pos_guidance" name="pos_guidance" rows="3"
                                                  placeholder="مثال: لطفاً پس از پرداخت در محل، رسید خود را به صندوقدار تحویل دهید."
                                                  class="{{ $textareaClass }}">{{ $settings['pos_guidance'] ?? '' }}</textarea>
                                    </div>
                                </x-ui.accordion-card>
                            </div>

                            <div class="lg:col-span-5 flex flex-col">
                                <input type="hidden" name="cod_status" :value="codActive ? 'active' : 'inactive'">
                                <x-ui.accordion-card
                                    title="پرداخت در محل (COD)"
                                    variant="neutral"
                                    class="h-full flex flex-col border-gray-200/80 dark:border-gray-700/60"
                                    body-class="p-5 sm:p-6 flex-1 flex flex-col justify-between gap-5"
                                >
                                    <x-slot:icon>
                                        <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                        </svg>
                                    </x-slot:icon>
                                    <x-slot:badge>
                                        <span x-show="codActive" x-cloak><x-ui.badge variant="emerald" size="xs" dot>فعال</x-ui.badge></span>
                                        <span x-show="!codActive" x-cloak><x-ui.badge variant="neutral" size="xs">غیرفعال</x-ui.badge></span>
                                    </x-slot:badge>
                                    <x-slot:actions>
                                        <x-ui.toggle x-model="codActive" color="emerald" size="sm"/>
                                    </x-slot:actions>

                                    <x-ui.alert variant="info">
                                        این روش نیازی به اتصال به درگاه یا بانک ندارد و مشتریان هنگام ثبت سفارش یا تحویل
                                        حضوری مبلغ را تسویه می‌کنند.
                                    </x-ui.alert>

                                    <div class="mt-auto">
                                        <label for="cod_guidance" class="{{ $labelClass }}">متن راهنمای پرداخت در
                                            محل</label>
                                        <textarea id="cod_guidance" name="cod_guidance" rows="3"
                                                  placeholder="مثال: پس از تأیید سفارش، مبلغ را هنگام تحویل به پیک یا مسئول پذیرش پرداخت نمایید."
                                                  class="{{ $textareaClass }}">{{ $settings['cod_guidance'] ?? '' }}</textarea>
                                    </div>
                                </x-ui.accordion-card>
                            </div>
                        </div>
                    </div>

                    @endif
                    @if($kycCanTransfer)
                        <div x-show="activeTab === 'bank_transfer'" x-cloak class="space-y-6">
                            <input type="hidden" name="bank_transfer_status"
                                   :value="bankTransferActive ? 'active' : 'inactive'">
                            <x-ui.accordion-card
                                title="انتقال بانکی (کارت به کارت و شبا)"
                                variant="neutral"
                                class="border-gray-200/80 dark:border-gray-700/60"
                                body-class="p-5 sm:p-6 space-y-6"
                            >
                                <x-slot:icon>
                                    <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                    </svg>
                                </x-slot:icon>
                                <x-slot:badge>
                                    <span x-show="bankTransferActive" x-cloak><x-ui.badge variant="emerald" size="xs"
                                                                                          dot>فعال</x-ui.badge></span>
                                    <span x-show="!bankTransferActive" x-cloak><x-ui.badge variant="neutral" size="xs">غیرفعال</x-ui.badge></span>
                                </x-slot:badge>
                                <x-slot:actions>
                                    <x-ui.toggle x-model="bankTransferActive" color="emerald" size="sm"/>
                                </x-slot:actions>

                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <p class="text-xs text-gray-500 dark:text-gray-400">حساب‌های فعال به‌صورت کارت بانکی
                                        با
                                        امکان کپی یک‌کلیک در پرتال مشتریان نمایش داده می‌شوند.</p>
                                    <x-ui.action-button variant="indigo" size="md" label="افزودن حساب بانکی"
                                                        @click="addBank()">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                        </svg>
                                    </x-ui.action-button>
                                </div>

                                @if(!empty($bank_transfer_accounts))
                                    <div class="space-y-3">
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300">پیش‌نمایش کارت‌های ثبت‌شده</span>
                                            <x-ui.badge variant="neutral" size="xs">نمایش در پرتال</x-ui.badge>
                                        </div>
                                        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                                            @foreach($bank_transfer_accounts as $savedAcc)
                                                @if(!empty($savedAcc['card_number']) || !empty($savedAcc['iban']) || !empty($savedAcc['account_number']))
                                                    <x-portal.holo-card
                                                        :bank="$savedAcc['bank_name'] ?? 'کارت بانکی'"
                                                        :owner="$savedAcc['owner_name'] ?? ($savedAcc['name'] ?? '')"
                                                        :card="preg_replace('/\D/', '', (string) ($savedAcc['card_number'] ?? ''))"
                                                        :account="$savedAcc['account_number'] ?? ''"
                                                        :iban="ltrim(strtoupper((string) ($savedAcc['iban'] ?? '')), 'IR')"
                                                    />
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <div id="bank-accounts-container" data-alpine-managed class="space-y-4">
                                    <template x-if="bankAccounts.length === 0">
                                        <x-ui.empty-state
                                            title="حساب بانکی برای انتقال وجه ثبت نشده"
                                            description="با افزودن شماره کارت و شبا، امکان کارت به کارت برای مشتریان فعال می‌شود."
                                        />
                                    </template>

                                    <template x-for="(acc, idx) in bankAccounts" :key="acc.id">
                                        <div
                                            class="rounded-2xl border border-gray-200/80 dark:border-gray-700/70 bg-gray-50/60 dark:bg-gray-900/40 p-5 space-y-5">
                                            <input type="hidden" :name="`bank_transfer_accounts[${idx}][id]`"
                                                   :value="acc.id">
                                            <input type="hidden" :name="`bank_transfer_accounts[${idx}][is_active]`"
                                                   :value="acc.is_active ? '1' : '0'">

                                            <div
                                                class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-gray-200/70 dark:border-gray-700/60">
                                                <div class="flex items-center gap-2.5">
                                                <span
                                                    class="w-7 h-7 rounded-lg bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs font-black text-gray-700 dark:text-gray-200 flex items-center justify-center"
                                                    x-text="toFa(idx + 1)"></span>
                                                    <span
                                                        class="text-xs sm:text-sm font-black text-gray-800 dark:text-gray-100"
                                                        x-text="(bankTitle(acc) || 'حساب بانکی') + (acc.owner_name ? ' — ' + acc.owner_name : '')"></span>
                                                    <span x-show="acc.is_active"><x-ui.badge variant="emerald" size="xs"
                                                                                             dot>نمایش به مشتری</x-ui.badge></span>
                                                    <span x-show="!acc.is_active"><x-ui.badge variant="neutral"
                                                                                              size="xs">مخفی</x-ui.badge></span>
                                                </div>
                                                <div class="flex items-center gap-2.5">
                                                    <x-ui.toggle x-model="acc.is_active" color="emerald" size="sm"/>
                                                    <x-ui.delete-button size="sm" @confirmed="removeBank(idx)"/>
                                                </div>
                                            </div>

                                            <div
                                                class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 items-start">
                                                <div>
                                                    <template x-if="isAccountingActive">
                                                        <div>
                                                            <x-ui.searchable-select
                                                                name-expr="`bank_transfer_accounts[${idx}][bank_id]`"
                                                                label="نام بانک"
                                                                :options="$bankOptions"
                                                                x-model="acc.bank_id"
                                                                dynamic-value="acc.bank_id"
                                                                size="lg"
                                                            />
                                                            <input type="hidden"
                                                                   :name="`bank_transfer_accounts[${idx}][bank_name]`"
                                                                   :value="bankTitle(acc)">
                                                        </div>
                                                    </template>
                                                    <template x-if="!isAccountingActive">
                                                        <div>
                                                            <label class="{{ $labelClass }}">نام بانک</label>
                                                            <input type="text"
                                                                   :name="`bank_transfer_accounts[${idx}][bank_name]`"
                                                                   x-model="acc.bank_name"
                                                                   placeholder="مثلاً بانک سامان"
                                                                   class="{{ $inputClass }}">
                                                            <input type="hidden"
                                                                   :name="`bank_transfer_accounts[${idx}][bank_id]`"
                                                                   :value="acc.bank_id">
                                                        </div>
                                                    </template>
                                                </div>

                                                <div>
                                                    <label class="{{ $labelClass }}">نام صاحب حساب</label>
                                                    <input type="text"
                                                           :name="`bank_transfer_accounts[${idx}][owner_name]`"
                                                           x-model="acc.owner_name"
                                                           placeholder="مثال: علی محمدی" class="{{ $inputClass }}">
                                                </div>

                                                <div>
                                                    <label class="{{ $labelClass }}">شماره حساب</label>
                                                    <input type="hidden"
                                                           :name="`bank_transfer_accounts[${idx}][account_number]`"
                                                           :value="toEn(acc.account_number)">
                                                    <input type="text" dir="ltr"
                                                           :value="toFa(acc.account_number)"
                                                           @input="acc.account_number = toEn($event.target.value); $event.target.value = toFa(acc.account_number)"
                                                           placeholder="۱۲۳-۴۵۶-۷۸۹"
                                                           class="{{ $inputClass }} text-left">
                                                </div>

                                                <div>
                                                    <x-ui.card-number-input
                                                        name-expr="`bank_transfer_accounts[${idx}][card_number]`"
                                                        x-model="acc.card_number"
                                                        label="شماره کارت ۱۶ رقمی"
                                                        :fa-digits="true"
                                                        placeholder="۶۰۳۷ ۹۹۷۱ ۰۰۰۰ ۰۰۰۰"
                                                    />
                                                </div>

                                                <div class="lg:col-span-2">
                                                    <x-ui.iban-input
                                                        name-expr="`bank_transfer_accounts[${idx}][iban]`"
                                                        x-model="acc.iban"
                                                        label="شماره شبا (IR)"
                                                        :fa-digits="true"
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div>
                                    <label for="bank_transfer_guidance" class="{{ $labelClass }}">متن راهنمای واریز و
                                        آپلود
                                        فیش</label>
                                    <textarea id="bank_transfer_guidance" name="bank_transfer_guidance" rows="2"
                                              placeholder="مثال: لطفاً پس از واریز مبلغ، تصویر فیش یا کد پیگیری را در این قسمت ثبت کنید."
                                              class="{{ $textareaClass }}">{{ $settings['bank_transfer_guidance'] ?? '' }}</textarea>
                                </div>
                            </x-ui.accordion-card>
                        </div>

                    @endif

                    @if($kycCanInstallment)
                        <div x-show="activeTab === 'installments'" x-cloak class="space-y-6">
                            <input type="hidden" name="installment_status"
                                   :value="installmentActive ? 'active' : 'inactive'">
                            <div
                                class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/35 p-5 sm:p-6 grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                                <div>
                                    <label class="{{ $labelClass }}">وضعیت کلی پرداخت قسطی</label>
                                    <div
                                        class="h-11 px-4 rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200 truncate">فعالسازی سیستم اقساط و چک صیادی</span>
                                            <span x-show="installmentActive" x-cloak><x-ui.badge variant="emerald"
                                                                                                 size="xs"
                                                                                                 dot>فعال</x-ui.badge></span>
                                            <span x-show="!installmentActive" x-cloak><x-ui.badge variant="neutral"
                                                                                                  size="xs">غیرفعال</x-ui.badge></span>
                                        </div>
                                        <x-ui.toggle x-model="installmentActive" color="emerald" size="sm"/>
                                    </div>
                                </div>

                                <div>
                                    <x-ui.price-input
                                        label="حداقل مبلغ هر برگ چک (اختیاری)"
                                        name="installment_min_cheque_amount"
                                        :value="$cleanMinChequeVal"
                                        :currency="$currencyLabel"
                                        currency-expr="currencyLabel()"
                                        :fa-digits="true"
                                        placeholder="مثال: ۱۰,۰۰۰,۰۰۰"
                                    />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
                                <div
                                    class="h-full flex flex-col justify-between rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/35 p-5 sm:p-6 space-y-5">
                                    <div class="flex items-center justify-between gap-2">
                                        <div>
                                            <h3 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">
                                                روزهای
                                                مجاز سررسید چک در ماه</h3>
                                            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">روزهای قابل
                                                انتخاب برای تاریخ سررسید</p>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <x-ui.action-button variant="indigo" size="sm" label="انتخاب همه"
                                                                @click="selectAllDueDays(true)"/>
                                            <x-ui.action-button variant="neutral" size="sm" label="پاک کردن"
                                                                @click="selectAllDueDays(false)"/>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-7 sm:grid-cols-8 gap-2">
                                        @for ($i = 1; $i <= 31; $i++)
                                            <label class="relative cursor-pointer">
                                                <input type="checkbox" name="installment_due_days[]" value="{{ $i }}"
                                                       class="peer sr-only due-day-checkbox" @checked(in_array($i, $dueDays, true))>
                                                <div class="w-full h-9 flex items-center justify-center rounded-xl border text-xs font-bold transition-all duration-150
                                                        border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-300
                                                        hover:border-indigo-400 hover:text-indigo-600
                                                        peer-checked:border-indigo-600 peer-checked:bg-indigo-600 peer-checked:text-white peer-checked:shadow-xs">
                                                    {{ $faNum($i) }}
                                                </div>
                                            </label>
                                        @endfor
                                    </div>
                                </div>

                                <div
                                    class="h-full flex flex-col justify-between rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/35 p-5 sm:p-6 space-y-5">
                                    <div>
                                        <h3 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">رند کردن
                                            مبالغ اقساط و چک‌ها</h3>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">جهت گرد کردن و
                                            ضریب
                                            مبنا همراه با پیش‌نمایش زنده</p>
                                    </div>

                                    <div class="space-y-4">
                                        <div>
                                            <label class="{{ $labelClass }}">نوع رندسازی</label>
                                            <x-ui.segmented-button
                                                name="installment_rounding_mode"
                                                model="roundingMode"
                                                :value="$currentRoundingMode"
                                                :options="['none' => 'بدون رندسازی', 'up' => 'رو به بالا', 'down' => 'رو به پایین']"
                                                size="md"
                                                :full-width="true"
                                                class="h-11"
                                            />
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                                            <div>
                                                <x-ui.price-input
                                                    label="ضریب گرد کردن"
                                                    name="installment_rounding_factor"
                                                    x-model="roundingFactor"
                                                    :value="(string) $currentRoundingFactor"
                                                    currency="واحد"
                                                    :show-words="false"
                                                    :fa-digits="true"
                                                    placeholder="مثال: ۱,۰۰۰"
                                                />
                                            </div>

                                            <div>
                                                <label class="{{ $labelClass }}">نتیجه نمونه (
                                                    <x-ui.price :amount="345200" :unit="$currencyLabel" size="sm"
                                                                class="inline-flex !flex-row"/>
                                                    )</label>
                                                <div
                                                    class="h-11 px-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 flex items-center justify-between gap-2">
                                                    <span class="text-[11px] text-gray-400">خروجی:</span>
                                                    <x-ui.price amount-expr="roundedPreview"
                                                                currency-expr="currencyLabel()"
                                                                size="sm"/>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <x-ui.accordion-card
                                title="طرح‌ها و شرایط پرداخت قسطی"
                                variant="neutral"
                                class="border-gray-200/80 dark:border-gray-700/60"
                                body-class="p-5 sm:p-6 space-y-6"
                            >
                                <x-slot:icon>
                                    <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                    </svg>
                                </x-slot:icon>
                                <x-slot:badge>
                                    <x-ui.badge variant="indigo" size="xs">
                                        <span x-text="toFa(installmentPlans.length) + ' طرح'">{{ $faNum(count($installment_types)) }} طرح</span>
                                    </x-ui.badge>
                                </x-slot:badge>

                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <p class="text-xs text-gray-500 dark:text-gray-400">تعریف پله‌های قیمتی، درصد
                                        پیش‌پرداخت، کارمزد و اتصال به خدمات</p>
                                    <x-ui.action-button id="add-installment-btn" variant="indigo" size="md"
                                                        label="افزودن نوع اقساط" @click="addPlan()">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                        </svg>
                                    </x-ui.action-button>
                                </div>

                                <div id="installment-types-container" data-alpine-managed class="space-y-5">
                                    <template x-if="installmentPlans.length === 0">
                                        <x-ui.empty-state
                                            title="هیچ طرح اقساطی تعریف نشده"
                                            description="برای تعریف طرح جدید روی دکمه «افزودن نوع اقساط» کلیک کنید."
                                        />
                                    </template>

                                    <template x-for="(plan, pIdx) in installmentPlans" :key="plan.id">
                                        <div
                                            class="rounded-2xl border border-gray-200/80 dark:border-gray-700/70 bg-gray-50/50 dark:bg-gray-900/35 overflow-visible">
                                            <input type="hidden" :name="`installment_types[${pIdx}][id]`"
                                                   :value="plan.id">

                                            <div @click="plan.open = !plan.open"
                                                 :class="plan.open ? 'border-b border-gray-200/70 dark:border-gray-700/60 rounded-t-2xl' : 'rounded-2xl'"
                                                 class="px-5 py-4 bg-white dark:bg-gray-800/80 flex flex-wrap items-center justify-between gap-3 cursor-pointer select-none transition-colors hover:bg-gray-50/80 dark:hover:bg-gray-800">
                                                <div class="flex items-center gap-3 min-w-0">
                                                <span
                                                    class="w-8 h-8 rounded-xl bg-gray-100 dark:bg-gray-700/70 text-gray-800 dark:text-gray-200 font-black text-xs flex items-center justify-center shrink-0"
                                                    x-text="toFa(pIdx + 1)"></span>
                                                    <div class="min-w-0">
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <h4 class="text-sm font-black text-gray-900 dark:text-white truncate"
                                                                x-text="plan.title || 'طرح اقساطی بدون عنوان'"></h4>
                                                            <x-ui.badge variant="neutral" size="xs">
                                                                <span
                                                                    x-text="plan.is_special ? 'مناسبتی' : 'عمومی'"></span>
                                                            </x-ui.badge>
                                                            <x-ui.badge variant="neutral" size="xs">
                                                            <span
                                                                x-text="toFa((plan.price_tiers || []).length) + ' بازه قیمتی'"></span>
                                                            </x-ui.badge>
                                                            <x-ui.badge variant="indigo" size="xs">
                                                            <span
                                                                x-text="toFa(countPlanBrands(plan)) + ' برند فعال'"></span>
                                                            </x-ui.badge>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="flex items-center gap-2.5 shrink-0" @click.stop>
                                                    <x-ui.delete-button size="sm" @confirmed="removePlan(pIdx)"/>
                                                    <button type="button" @click="plan.open = !plan.open"
                                                            class="w-8 h-8 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-gray-500 flex items-center justify-center cursor-pointer">
                                                        <svg class="w-4 h-4 transition-transform duration-200"
                                                             :class="plan.open && 'rotate-180'" fill="none"
                                                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                  d="M19 9l-7 7-7-7"/>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </div>

                                            <div x-show="plan.open" x-cloak class="p-5 sm:p-6 space-y-6">
                                                <div
                                                    class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-white dark:bg-gray-800/70 p-5 sm:p-6 space-y-5">
                                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                                    <span
                                                        class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">گام ۱: مشخصات کلی و محدودیت‌ها</span>
                                                        <div class="flex items-center gap-2.5">
                                                        <span
                                                            class="text-xs font-bold text-gray-600 dark:text-gray-300">طرح مناسبتی / دارای محدودیت</span>
                                                            <input type="hidden"
                                                                   :name="`installment_types[${pIdx}][is_special]`"
                                                                   :value="plan.is_special ? '1' : ''">
                                                            <x-ui.toggle x-model="plan.is_special" color="indigo"
                                                                         size="sm"/>
                                                        </div>
                                                    </div>

                                                    <div class="grid grid-cols-1 md:grid-cols-4 gap-5 items-start">
                                                        <div>
                                                            <label class="{{ $labelClass }}">عنوان طرح</label>
                                                            <input type="text"
                                                                   :name="`installment_types[${pIdx}][title]`"
                                                                   x-model="plan.title"
                                                                   placeholder="مثال: طرح لبخند"
                                                                   class="{{ $inputClass }}">
                                                        </div>

                                                        <div x-show="plan.is_special" x-cloak>
                                                            <label class="{{ $labelClass }}">محدودیت تعداد دندان</label>
                                                            <input type="hidden"
                                                                   :name="`installment_types[${pIdx}][teeth_limit]`"
                                                                   :value="toEn(plan.teeth_limit)">
                                                            <input type="text" inputmode="numeric" dir="ltr"
                                                                   :value="toFa(plan.teeth_limit)"
                                                                   @input="plan.teeth_limit = toEn($event.target.value).replace(/\D/g, ''); $event.target.value = toFa(plan.teeth_limit)"
                                                                   placeholder="۵" class="{{ $inputClass }} text-left">
                                                        </div>

                                                        <div x-show="plan.is_special" x-cloak>
                                                            <label class="{{ $labelClass }}">تاریخ شروع</label>
                                                            <input type="text" data-jdp-only-date readonly
                                                                   :name="`installment_types[${pIdx}][start_month]`"
                                                                   x-model="plan.start_month"
                                                                   placeholder="۱۴۰۵/۰۱/۰۱" dir="ltr"
                                                                   class="{{ $inputClass }} text-left">
                                                        </div>

                                                        <div x-show="plan.is_special" x-cloak>
                                                            <label class="{{ $labelClass }}">تاریخ پایان</label>
                                                            <input type="text" data-jdp-only-date readonly
                                                                   :name="`installment_types[${pIdx}][end_month]`"
                                                                   x-model="plan.end_month"
                                                                   placeholder="۱۴۰۵/۱۲/۲۹" dir="ltr"
                                                                   class="{{ $inputClass }} text-left">
                                                        </div>
                                                    </div>
                                                </div>

                                                <div
                                                    class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-white dark:bg-gray-800/70 p-5 sm:p-6 space-y-5">
                                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                                        <div>
                                                        <span
                                                            class="text-xs sm:text-sm font-black text-gray-900 dark:text-white block">گام ۲-الف: بازه‌های قیمتی طرح</span>
                                                            <span class="text-[11px] text-gray-400">محدوده حداقل تا حداکثر مبلغ قابل پوشش در این طرح</span>
                                                        </div>
                                                        <x-ui.action-button variant="indigo" size="md"
                                                                            label="افزودن بازه قیمتی"
                                                                            @click="addTier(plan)">
                                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                                 stroke-width="2.2">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                      d="M12 4v16m8-8H4"/>
                                                            </svg>
                                                        </x-ui.action-button>
                                                    </div>

                                                    <template x-if="!plan.price_tiers || plan.price_tiers.length === 0">
                                                        <x-ui.empty-state
                                                            title="بازه‌ای تعریف نشده"
                                                            description="در صورت خالی بودن، تنظیمات پیش‌فرض طرح برای تمام مبالغ اعمال می‌شود."
                                                        />
                                                    </template>

                                                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
                                                        <template x-for="(tier, tIdx) in (plan.price_tiers || [])"
                                                                  :key="tier.id">
                                                            <div
                                                                class="p-4 sm:p-5 rounded-2xl border border-gray-200/80 dark:border-gray-700/70 bg-gray-50/70 dark:bg-gray-900/40 space-y-4">
                                                                <input type="hidden"
                                                                       :name="`installment_types[${pIdx}][price_tiers][${tIdx}][id]`"
                                                                       :value="tier.id">

                                                                <div
                                                                    class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-200/70 dark:border-gray-700/60">
                                                                    <div class="flex flex-wrap items-center gap-2">
                                                                        <x-ui.badge variant="neutral" size="xs">
                                                                            <span
                                                                                x-text="'بازه ' + toFa(tIdx + 1)"></span>
                                                                        </x-ui.badge>
                                                                        <div class="flex items-center gap-1.5 text-xs">
                                                                            <x-ui.price amount-expr="tier.min_price"
                                                                                        currency-expr="currencyLabel()"
                                                                                        size="sm"/>
                                                                            <span class="text-gray-400">تا</span>
                                                                            <x-ui.price amount-expr="tier.max_price"
                                                                                        currency-expr="currencyLabel()"
                                                                                        size="sm"/>
                                                                        </div>
                                                                    </div>
                                                                    <x-ui.delete-button size="sm"
                                                                                        @confirmed="removeTier(plan, tIdx)"/>
                                                                </div>

                                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                                                    <x-ui.price-input
                                                                        label="حداقل مبلغ"
                                                                        name-expr="`installment_types[${pIdx}][price_tiers][${tIdx}][min_price]`"
                                                                        x-model="tier.min_price"
                                                                        :currency="$currencyLabel"
                                                                        currency-expr="currencyLabel()"
                                                                        :show-words="false"
                                                                        :fa-digits="true"
                                                                        placeholder="۵۰,۰۰۰"
                                                                    />
                                                                    <x-ui.price-input
                                                                        label="حداکثر مبلغ"
                                                                        name-expr="`installment_types[${pIdx}][price_tiers][${tIdx}][max_price]`"
                                                                        x-model="tier.max_price"
                                                                        :currency="$currencyLabel"
                                                                        currency-expr="currencyLabel()"
                                                                        :show-words="false"
                                                                        :fa-digits="true"
                                                                        placeholder="۵۲۰,۰۰۰"
                                                                    />
                                                                </div>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>

                                                <div
                                                    class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-white dark:bg-gray-800/70 p-5 sm:p-6 space-y-6">
                                                    <div>
                                                    <span
                                                        class="text-xs sm:text-sm font-black text-gray-900 dark:text-white block">گام ۲-ب: شرایط اقساط و کارمزد</span>
                                                        <span class="text-[11px] text-gray-400">تعیین سقف ماه‌ها، مراحل، روش محاسبه کارمزد، فواصل چک و جدول پیش‌پرداخت</span>
                                                    </div>

                                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                                                        <div>
                                                            <label class="{{ $labelClass }}">حداکثر ماه‌ها</label>
                                                            <input type="hidden"
                                                                   :name="`installment_types[${pIdx}][default_tier_config][max_months]`"
                                                                   :value="toEn(plan.default_tier_config.max_months)">
                                                            <input type="text" inputmode="numeric" dir="ltr"
                                                                   :value="toFa(plan.default_tier_config.max_months)"
                                                                   @input="plan.default_tier_config.max_months = toEn($event.target.value).replace(/\D/g, ''); $event.target.value = toFa(plan.default_tier_config.max_months)"
                                                                   placeholder="۱۲" class="{{ $inputClass }} text-left">
                                                        </div>
                                                        <div>
                                                            <label class="{{ $labelClass }}">مراحل پرداخت</label>
                                                            <input type="hidden"
                                                                   :name="`installment_types[${pIdx}][default_tier_config][payment_stages]`"
                                                                   :value="toEn(plan.default_tier_config.payment_stages)">
                                                            <input type="text" inputmode="numeric" dir="ltr"
                                                                   :value="toFa(plan.default_tier_config.payment_stages)"
                                                                   @input="plan.default_tier_config.payment_stages = toEn($event.target.value).replace(/\D/g, ''); $event.target.value = toFa(plan.default_tier_config.payment_stages)"
                                                                   placeholder="۳" class="{{ $inputClass }} text-left">
                                                        </div>
                                                        <div>
                                                            <label class="{{ $labelClass }}">کارمزد سالانه (٪)</label>
                                                            <input type="hidden"
                                                                   :name="`installment_types[${pIdx}][default_tier_config][annual_fee_percent]`"
                                                                   :value="toEn(plan.default_tier_config.annual_fee_percent)">
                                                            <input type="text" inputmode="numeric" dir="ltr"
                                                                   :value="toFa(plan.default_tier_config.annual_fee_percent)"
                                                                   @input="plan.default_tier_config.annual_fee_percent = toEn($event.target.value).replace(/[^\d.]/g, ''); $event.target.value = toFa(plan.default_tier_config.annual_fee_percent)"
                                                                   placeholder="۲۰" class="{{ $inputClass }} text-left">
                                                        </div>
                                                    </div>

                                                    <div
                                                        class="space-y-3 pt-4 border-t border-gray-100 dark:border-gray-700/60">
                                                        <label class="{{ $labelClass }} !mb-0">روش محاسبه کارمزد و
                                                            اقساط</label>
                                                        <x-ui.segmented-button
                                                            name-expr="`installment_types[${pIdx}][default_tier_config][calculation_mode]`"
                                                            model="plan.default_tier_config.calculation_mode"
                                                            :options="['default' => 'پیش‌فرض سیستم', 'flat_rate' => 'کارمزد مقطوع', 'custom' => 'فرمول اختصاصی']"
                                                            size="md"
                                                            :full-width="true"
                                                            class="h-11"
                                                        />

                                                        <div
                                                            x-show="plan.default_tier_config.calculation_mode === 'custom'"
                                                            x-cloak
                                                            class="p-4 rounded-xl border border-gray-200/80 dark:border-gray-700/70 bg-gray-50/70 dark:bg-gray-900/40 space-y-3">
                                                            <input type="text"
                                                                   :name="`installment_types[${pIdx}][default_tier_config][custom_formula]`"
                                                                   x-model="plan.default_tier_config.custom_formula"
                                                                   dir="ltr"
                                                                   placeholder="(remaining * (1 + fee_percent / 100)) / months"
                                                                   class="{{ $inputClass }} text-left text-xs">
                                                            <div
                                                                class="flex flex-wrap items-center gap-2 text-[11px] text-gray-500">
                                                                <span class="font-bold">متغیرهای مجاز:</span>
                                                                <template
                                                                    x-for="tok in ['remaining', 'fee_percent', 'months', 'installments']"
                                                                    :key="tok">
                                                                    <button type="button"
                                                                            @click="insertFormulaToken(plan, tok)"
                                                                            class="px-2.5 py-1 rounded-lg bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-indigo-600 dark:text-indigo-400 text-xs hover:border-indigo-400 cursor-pointer"
                                                                            x-text="tok"></button>
                                                                </template>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div
                                                        class="space-y-4 pt-4 border-t border-gray-100 dark:border-gray-700/60">
                                                        <label class="{{ $labelClass }} !mb-0">فواصل مجاز صدور
                                                            چک‌ها</label>
                                                        <div
                                                            class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                                                            <template x-for="intOpt in intervalChoices"
                                                                      :key="intOpt.val">
                                                                <x-ui.checkbox
                                                                    :card="true"
                                                                    name-expr="`installment_types[${pIdx}][default_tier_config][allowed_intervals][]`"
                                                                    value-expr="intOpt.val"
                                                                    label-expr="intOpt.label"
                                                                    checked-expr="(plan.default_tier_config.allowed_intervals || []).includes(intOpt.val)"
                                                                    @change="togglePlanInterval(plan.default_tier_config, intOpt.val)"
                                                                />
                                                            </template>
                                                        </div>

                                                        <div class="pt-1 max-w-md">
                                                            <x-ui.searchable-select
                                                                name-expr="`installment_types[${pIdx}][default_tier_config][default_interval]`"
                                                                label="فاصله پیش‌فرض چک‌ها"
                                                                :options="$intervalSelectOptions"
                                                                x-model="plan.default_tier_config.default_interval"
                                                                dynamic-value="plan.default_tier_config.default_interval"
                                                                :searchable="false"
                                                                size="lg"
                                                            />
                                                        </div>
                                                    </div>

                                                    <template
                                                        x-if="planMonthsList(plan.default_tier_config).length > 0">
                                                        <div
                                                            class="space-y-5 pt-4 border-t border-gray-100 dark:border-gray-700/60">
                                                            <div class="space-y-3">
                                                                <div class="flex items-center justify-between">
                                                                <span
                                                                    class="text-xs font-bold text-gray-700 dark:text-gray-200">پیش‌پرداخت هر بازه (٪)</span>
                                                                    <x-ui.action-button variant="neutral" size="sm"
                                                                                        label="کپی اولین به همه"
                                                                                        @click="copyFirstMapVal(plan.default_tier_config.down_payments_map, planMonthsList(plan.default_tier_config))"/>
                                                                </div>
                                                                <div
                                                                    class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3.5">
                                                                    <template
                                                                        x-for="m in planMonthsList(plan.default_tier_config)"
                                                                        :key="'dp_' + m">
                                                                        <div>
                                                                            <label
                                                                                class="block text-[11px] font-bold text-gray-500 mb-1.5"
                                                                                x-text="toFa(m) + ' ماه'"></label>
                                                                            <input type="hidden"
                                                                                   :name="`installment_types[${pIdx}][default_tier_config][down_payments_map][${m}]`"
                                                                                   :value="toEn(plan.default_tier_config.down_payments_map[m] ?? '')">
                                                                            <input type="text" inputmode="numeric"
                                                                                   dir="ltr"
                                                                                   :value="toFa(plan.default_tier_config.down_payments_map[m] ?? '')"
                                                                                   @input="plan.default_tier_config.down_payments_map[m] = toEn($event.target.value).replace(/[^\d.]/g, ''); $event.target.value = toFa(plan.default_tier_config.down_payments_map[m])"
                                                                                   placeholder="۲۰"
                                                                                   class="{{ $inputClass }} text-left">
                                                                        </div>
                                                                    </template>
                                                                </div>
                                                            </div>

                                                            <div class="space-y-3">
                                                                <div class="flex items-center justify-between">
                                                                <span
                                                                    class="text-xs font-bold text-gray-700 dark:text-gray-200">کارمزد هر بازه (٪)</span>
                                                                    <x-ui.action-button variant="neutral" size="sm"
                                                                                        label="کپی اولین به همه"
                                                                                        @click="copyFirstMapVal(plan.default_tier_config.fees_map, planMonthsList(plan.default_tier_config))"/>
                                                                </div>
                                                                <div
                                                                    class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3.5">
                                                                    <template
                                                                        x-for="m in planMonthsList(plan.default_tier_config)"
                                                                        :key="'fee_' + m">
                                                                        <div>
                                                                            <label
                                                                                class="block text-[11px] font-bold text-gray-500 mb-1.5"
                                                                                x-text="toFa(m) + ' ماه'"></label>
                                                                            <input type="hidden"
                                                                                   :name="`installment_types[${pIdx}][default_tier_config][fees_map][${m}]`"
                                                                                   :value="toEn(plan.default_tier_config.fees_map[m] ?? '')">
                                                                            <input type="text" inputmode="numeric"
                                                                                   dir="ltr"
                                                                                   :value="toFa(plan.default_tier_config.fees_map[m] ?? '')"
                                                                                   @input="plan.default_tier_config.fees_map[m] = toEn($event.target.value).replace(/[^\d.]/g, ''); $event.target.value = toFa(plan.default_tier_config.fees_map[m])"
                                                                                   placeholder="۲"
                                                                                   class="{{ $inputClass }} text-left">
                                                                        </div>
                                                                    </template>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>

                                                <div
                                                    class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-white dark:bg-gray-800/70 p-5 sm:p-6 space-y-5">
                                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                                        <div>
                                                        <span
                                                            class="text-xs sm:text-sm font-black text-gray-900 dark:text-white block">گام ۳: برندها و خدمات مشمول طرح</span>
                                                            <span class="text-[11px] text-gray-400">خدمات یا برندهایی که این طرح اقساطی برای آن‌ها فعال است</span>
                                                        </div>
                                                        <x-ui.badge variant="indigo" size="xs">
                                                        <span
                                                            x-text="toFa(countPlanBrands(plan)) + ' برند انتخاب شده'"></span>
                                                        </x-ui.badge>
                                                    </div>

                                                    <template
                                                        x-if="!availableServices || availableServices.length === 0">
                                                        <x-ui.empty-state
                                                            title="سرویس دارای برند یافت نشد"
                                                            description="در حال حاضر خدمتی با تعرفه‌های برند در ماژول نوبت‌دهی تعریف نشده است."
                                                        />
                                                    </template>

                                                    <div class="space-y-4">
                                                        <template x-for="(service, sIdx) in availableServices"
                                                                  :key="'srv_' + service.id + '_' + sIdx">
                                                            <div class="space-y-3">
                                                                <template x-for="(tab, tIdx) in (service.tabs || [])"
                                                                          :key="'tab_' + sIdx + '_' + tIdx">
                                                                    <div
                                                                        class="rounded-xl border border-gray-200/80 dark:border-gray-700/70 overflow-hidden">
                                                                        <div
                                                                            class="px-4 py-3 bg-gray-50 dark:bg-gray-900/50 border-b border-gray-200/70 dark:border-gray-700/60 flex items-center justify-between gap-2">
                                                                        <span
                                                                            class="text-xs font-bold text-gray-800 dark:text-gray-200"
                                                                            x-text="tab.title + ' — ' + service.name"></span>
                                                                        </div>
                                                                        <div
                                                                            class="p-4 space-y-3 bg-white dark:bg-gray-800/40">
                                                                            <template
                                                                                x-for="(section, secIdx) in (tab.sections || [])"
                                                                                :key="'sec_' + secIdx">
                                                                                <div
                                                                                    class="rounded-xl border border-gray-200/70 dark:border-gray-700/60 overflow-hidden">
                                                                                    <div
                                                                                        class="px-4 py-2.5 bg-gray-50/70 dark:bg-gray-900/30 flex items-center justify-between">
                                                                                    <span
                                                                                        class="text-xs font-bold text-gray-700 dark:text-gray-200"
                                                                                        x-text="section.title || 'بخش'"></span>
                                                                                        <x-ui.checkbox
                                                                                            size="sm"
                                                                                            label="انتخاب همه"
                                                                                            checked-expr="isSectionAllActive(plan, service.id, tab.title, section)"
                                                                                            @change="toggleSectionBrands(plan, service.id, tab.title, section, $event.target.checked)"
                                                                                        />
                                                                                    </div>
                                                                                    <div
                                                                                        class="divide-y divide-gray-100 dark:divide-gray-700/50">
                                                                                        <template
                                                                                            x-for="(brand, bIdx) in (section.brands || [])"
                                                                                            :key="'br_' + bIdx">
                                                                                            <div
                                                                                                class="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-gray-50/70 dark:hover:bg-gray-800/60 transition-colors">
                                                                                                <x-ui.checkbox
                                                                                                    size="sm"
                                                                                                    name-expr="`installment_types[${pIdx}][brand_configs][${brandKey(service.id, tab.title, section.title, brand.name, brand.brand_uuid)}][active]`"
                                                                                                    value="1"
                                                                                                    label-expr="brand.name"
                                                                                                    checked-expr="isBrandActive(plan, brandKey(service.id, tab.title, section.title, brand.name, brand.brand_uuid), brandKey(service.id, tab.title, section.title, brand.name))"
                                                                                                    @change="toggleBrand(plan, brandKey(service.id, tab.title, section.title, brand.name, brand.brand_uuid), $event.target.checked)"
                                                                                                />
                                                                                                <div class="shrink-0">
                                                                                                    <x-ui.price
                                                                                                        amount-expr="brand.price || 0"
                                                                                                        currency-expr="currencyLabel()"
                                                                                                        size="sm"/>
                                                                                                </div>
                                                                                            </div>
                                                                                        </template>
                                                                                    </div>
                                                                                </div>
                                                                            </template>
                                                                        </div>
                                                                    </div>
                                                                </template>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div>
                                    <label for="installment_guidance" class="{{ $labelClass }}">متن راهنمای کلی پرداخت
                                        قسطی</label>
                                    <textarea id="installment_guidance" name="installment_guidance" rows="2"
                                              placeholder="مثال: پرداخت اقساط از زمان ثبت سفارش فعال شده و سررسیدها بر اساس جدول چک محاسبه می‌شوند."
                                              class="{{ $textareaClass }}">{{ $settings['installment_guidance'] ?? '' }}</textarea>
                                </div>
                            </x-ui.accordion-card>
                        </div>
                    @endif
                </div>
            </div>

            <x-ui.submit-bar
                :cancel-href="$cancelUrl"
                cancel-label="انصراف و بازگشت"
                submit-label="ذخیره تنظیمات مالی و پرداخت"
                variant="indigo"
            />
        </form>
    </div>
@endsection

@push('scripts')
    @include('settings::partials.payment_scripts')
@endpush

@extends('layouts.user')

@section('title', 'جزئیات پکیج: ' . $package->name)

@php
    use Morilog\Jalali\Jalalian;
    use Modules\ResellerHub\App\Models\ResellerSetting;
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    use Modules\ResellerHub\App\Enums\PackagePriceType;
    use Modules\ResellerHub\App\Enums\PackageDiscountType;
    use Modules\ResellerHub\App\Enums\PackageColor;
    use Modules\ResellerHub\App\Enums\PackageIcon;
    use Modules\ResellerHub\App\Enums\BillingCycle;
    use Modules\ResellerHub\App\Enums\InvoiceStatus;

    $colorConf = ResellerHelper::packageColorConfig($package->color);
    $packageModules = $package->modules ?? [];
    $packageFeatures = $package->features ?? [];
    $modulesMap = ($availableModules ?? collect())->keyBy('slug');
    $catalogMap = collect($catalog ?? [])->keyBy('slug');

    $resellerSettings = ResellerSetting::allForReseller($reseller->id);
    $invoiceNumbering = [
        'prefix'   => (string)($resellerSettings['invoice_prefix'] ?? 'INV-'),
        'middle'   => (string)($resellerSettings['invoice_middle_prefix'] ?? Jalalian::now()->getYear()),
        'suffix'   => (string)($resellerSettings['invoice_suffix'] ?? ''),
        'padding'  => (int)($resellerSettings['invoice_padding'] ?? 4),
        'auto'     => !empty($resellerSettings['invoice_auto']),
        'tax_mode' => (string)($resellerSettings['tax_mode'] ?? 'invoice'),
        'tax_rate' => (float)($resellerSettings['default_tax_rate'] ?? 10),
        'terms'    => (string)($resellerSettings['invoice_terms'] ?? ''),
        'footer'   => (string)($resellerSettings['invoice_footer_note'] ?? ''),
    ];

    $currency = $currency ?? ResellerSetting::getCurrencyForReseller($reseller->id);
    $currencyLabel = $currencyLabel ?? ResellerSetting::getCurrencyLabelForReseller($reseller->id);
    $catalogForJs = collect($catalog ?? [])->values();

    $resellerData = [
        'id' => $reseller->id,
        'name' => $reseller->company_name ?: ($reseller->user?->name ?? 'نماینده #' . $reseller->id),
    ];

    $isFree = (bool)$package->isFree();
    $priceType = $isFree ? PackagePriceType::FREE->value : ($package->price_type ?? PackagePriceType::SUBSCRIPTION->value);

    $rawActivePeriods = $package->active_periods ?? [];
    if (is_string($rawActivePeriods)) {
        $rawActivePeriods = json_decode($rawActivePeriods, true) ?: [];
    }
    $activePeriods = is_array($rawActivePeriods) ? array_values($rawActivePeriods) : [];

    if (empty($activePeriods) && $priceType === PackagePriceType::SUBSCRIPTION->value) {
        $periodFallbackMap = [
            'monthly_price' => (int)$package->monthly_price,
            'quarterly_price' => (int)$package->quarterly_price,
            'semi_annual_price' => (int)$package->semi_annual_price,
            'yearly_price' => (int)$package->yearly_price,
        ];
        $activePeriods = collect($periodFallbackMap)->filter(fn($v) => $v > 0)->keys()->values()->toArray();
    }

    $discountType = $package->discount_type ?? PackageDiscountType::AMOUNT->value;
    $discountValue = (float)($package->discount_value ?? 0);
    $hasDiscount = !$isFree && $package->hasActiveDiscount();
    $discountExpiresAtJalali = $package->discount_expires_at_jalali;
    // older packages can still hold a percent discount; the enum only formats amounts
    $discountAmountLabel = $discountType === 'percent'
        ? reseller_fa_num($discountValue) . '٪'
        : $package->getDiscountTypeEnum()->formatValue($discountValue, $currencyLabel);
    $discountLabel = $discountAmountLabel . ' تخفیف پکیج';
    if ($hasDiscount && $discountExpiresAtJalali) {
        $discountLabel .= ' (معتبر تا ' . reseller_fa_num($discountExpiresAtJalali) . ')';
    }

    $priceTypeLabels = reseller_package_meta('price_type', 'labels');

    // Base price used for hero/KPI summary card
    $basePriceLabel = 'تعرفه پایه پکیج';
    $basePriceValue = 0;
    $basePriceUnit = $currencyLabel;
    if ($isFree || $priceType === PackagePriceType::FREE->value) {
        $basePriceLabel = 'نوع تعرفه پکیج';
        $basePriceValue = 0;
        $basePriceUnit = 'رایگان';
    } elseif ($priceType === PackagePriceType::ONE_TIME->value) {
        $basePriceLabel = 'قیمت پکیج';
        $basePriceValue = (int)($package->one_time_price ?? 0);
        $basePriceUnit = $currencyLabel . ' (یک‌باره)';
    } elseif ($priceType === PackagePriceType::SUBSCRIPTION->value) {
        if (in_array('yearly_price', $activePeriods, true) && $package->yearly_price > 0) {
            $basePriceLabel = 'تعرفه سالانه (اصلی)';
            $basePriceValue = (int)$package->yearly_price;
            $basePriceUnit = $currencyLabel . '/سال';
        } elseif (in_array('monthly_price', $activePeriods, true) && $package->monthly_price > 0) {
            $basePriceLabel = 'تعرفه ماهانه (اصلی)';
            $basePriceValue = (int)$package->monthly_price;
            $basePriceUnit = $currencyLabel . '/ماه';
        } elseif (!empty($activePeriods)) {
            $firstKey = $activePeriods[0];
            $basePriceValue = (int)($package->{$firstKey} ?? 0);
            $basePriceUnit = $currencyLabel;
        }
    }

    $packageJson = [
        'id' => $package->id,
        'name' => $package->name,
        'slug' => $package->slug,
        'description' => $package->description ?? '',
        'icon' => $package->icon ?: PackageIcon::CUBE->value,
        'color' => $package->color ?: PackageColor::INDIGO->value,
        'color_hex' => $package->color_hex,
        'modules' => $packageModules,
        'modules_count' => count($packageModules),
        'features' => $packageFeatures,
        'features_count' => count($packageFeatures),
        'limits' => $package->limits ?? [],
        'tenants_count' => (int)($package->tenants_count ?? $package->tenants()->count()),
        'is_active' => (bool)$package->isActive(),
        'is_free' => $isFree,
        'price_type' => $priceType,
        'period_prices' => $package->period_prices ?? [],
        'active_periods' => $activePeriods,
        'monthly_price' => (int)($package->monthly_price ?? 0),
        'quarterly_price' => (int)($package->quarterly_price ?? 0),
        'semi_annual_price' => (int)($package->semi_annual_price ?? 0),
        'yearly_price' => (int)($package->yearly_price ?? 0),
        'one_time_price' => (int)($package->one_time_price ?? 0),
        'setup_fee' => (int)($package->setup_fee ?? 0),
        'discount_type' => $discountType,
        'discount_value' => $discountValue,
        'discount_expires_at' => $discountExpiresAtJalali ?? '',
        'modules_titles' => collect($packageModules)->map(fn($s) => ResellerHelper::getModuleTitle($s))->values(),
    ];

    $modulesListForJs = ($availableModules ?? collect())->map(function ($m) {
        $title = ResellerHelper::getModuleTitle($m->slug);
        return ['slug' => $m->slug, 'name' => $title, 'title' => $title, 'is_allowed' => $m->is_allowed];
    })->values();
    $subAccountsJson = collect($subAccounts ?? [])->values();

    $kpiPriceValue = $priceType === PackagePriceType::FREE->value ? 'رایگان' : reseller_fa_num(number_format($basePriceValue));
    $tipClass = 'pointer-events-none absolute top-full left-1/2 -translate-x-1/2 mt-1.5 w-max px-2.5 py-1.5 rounded-lg bg-gray-900 dark:bg-gray-700 text-white text-[11px] font-medium shadow-lg z-30 opacity-0 invisible transition-opacity group-hover/tip:opacity-100 group-hover/tip:visible group-has-focus-visible/tip:opacity-100 group-has-focus-visible/tip:visible';
    $lbIcon = '[&>span]:inline-flex [&>span]:items-center [&>span]:justify-center [&>span]:gap-1.5';
    $icon = [
        'modules' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
        'bolt' => 'M13 10V3L4 14h7v7l9-11h-7z',
        'price' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'building' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
        'edit' => 'M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z',
        'check' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        'external' => 'M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14',
        'eye' => 'M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z',
    ];
@endphp
@section('content')
    @include('resellerhub::user.packages.partials.icons-script')
    @include('partials.jalali-date-picker')

    <script>
        window.packageShowConfig = {
            reseller: {!! json_encode($resellerData) !!},
            package: {!! json_encode($packageJson, JSON_UNESCAPED_UNICODE) !!},
            modules: {!! json_encode($modulesListForJs, JSON_UNESCAPED_UNICODE) !!},
            catalog: {!! json_encode($catalogForJs, JSON_UNESCAPED_UNICODE) !!},
            subAccounts: {!! json_encode($subAccountsJson, JSON_UNESCAPED_UNICODE) !!},
            quickSubAccountUrl: "{{ route('reseller.sub-accounts.quick-store') }}",
            baseDomain: '{{ $baseDomain ?? request()->getHost() }}',
            defaultDuration: '{{ $defaultDuration ?? 12 }}',
            isSuperAdmin: {{ ($isSuperAdmin ?? false) ? 'true' : 'false' }},
            resellersList: {!! json_encode($resellersList ?? [], JSON_UNESCAPED_UNICODE) !!},
            storeTenantUrl: "{{ route('reseller.tenants.store') }}",
            checkSubdomainUrl: "{{ route('reseller.tenants.check-subdomain') }}",
            destroyPackageUrl: "{{ route('reseller.packages.destroy', $package->id) }}",
            invoiceNumbering: {!! json_encode($invoiceNumbering) !!},
            currencyLabel: '{{ $currencyLabel }}',
            csrfToken: '{{ csrf_token() }}'
        };

        function packageShowManager() {
            const config = window.packageShowConfig || {};
            const uiHelpers = window.resellerUiHelpers ? window.resellerUiHelpers() : {};
            return {
                ...uiHelpers,
                reseller: config.reseller || {},
                packageData: config.package || {},
                selectedPackage: config.package || {},
                packageToDelete: config.package || {},
                packages: [config.package || {}],
                modules: config.modules || [],
                catalog: config.catalog || [],
                baseDomain: (config.baseDomain || (typeof window !== 'undefined' ? window.location.hostname : '')).replace(/:\d+$/, ''),
                defaultDuration: config.defaultDuration || '12',
                isSuperAdmin: Boolean(config.isSuperAdmin),
                resellersList: config.resellersList || [],
                activeTab: (typeof window !== 'undefined' && window.location.hash && ['pricing', 'modules', 'tenants'].includes(window.location.hash.substring(1)))
                    ? window.location.hash.substring(1)
                    : 'pricing',

                setTab(tab) {
                    this.activeTab = tab;
                    if (typeof window !== 'undefined' && window.history && window.history.replaceState) {
                        window.history.replaceState(null, null, '#' + tab);
                    } else if (typeof window !== 'undefined') {
                        window.location.hash = '#' + tab;
                    }
                },

                // modals don't lock the page themselves
                lockScroll(on) {
                    const page = document.documentElement;
                    if (on === (page.style.overflow === 'hidden')) return;
                    page.style.scrollbarGutter = on && window.innerWidth !== page.clientWidth ? 'stable' : '';
                    page.style.overflow = on ? 'hidden' : '';
                },

                cleanBaseDomain() {
                    let d = this.baseDomain || (typeof window !== 'undefined' ? window.location.hostname : '');
                    return d ? d.replace(/:\d+$/, '') : '';
                },
                storeTenantUrl: config.storeTenantUrl || '',
                checkSubdomainUrl: config.checkSubdomainUrl || '',
                destroyPackageUrl: config.destroyPackageUrl || '',
                deleteActionUrl: config.destroyPackageUrl || '',
                csrfToken: config.csrfToken || '',
                invoiceNumbering: config.invoiceNumbering || {},
                currencyLabel: config.currencyLabel || @json($currencyLabel),
                invoiceNumberAuto: Boolean(config.invoiceNumbering && config.invoiceNumbering.auto),
                invoiceNumberOverride: '',
                taxRateLocked: true,
                invoiceTaxRate: parseFloat((config.invoiceNumbering && config.invoiceNumbering.tax_rate) || 0),
                invoiceTaxMode: (config.invoiceNumbering && config.invoiceNumbering.tax_mode) || 'invoice',
                invoiceTerms: (config.invoiceNumbering && config.invoiceNumbering.terms) || '',
                invoiceTermsLocked: true,
                invoiceNotes: (config.invoiceNumbering && config.invoiceNumbering.footer) || '',
                invoiceDiscountAmount: 0,
                invoiceItems: [],
                quickInvoiceItems: [],
                invoiceIssueDate: '',
                invoiceDueDate: '',
                deleteModalOpen: false,
                isDeleting: false,
                deleteErrorMsg: '',

                openDeleteModal(pkg = null) {
                    if (pkg) this.packageToDelete = pkg;
                    this.deleteActionUrl = this.destroyPackageUrl;
                    this.deleteErrorMsg = '';
                    this.isDeleting = false;
                    this.deleteModalOpen = true;
                },
                closeDeleteModal() {
                    if (this.isDeleting) return;
                    this.deleteModalOpen = false;
                    this.deleteErrorMsg = '';
                },
                async confirmDelete() {
                    if (!this.packageToDelete) return;
                    this.isDeleting = true;
                    this.deleteErrorMsg = '';

                    try {
                        const response = await fetch(this.deleteActionUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                _method: 'DELETE'
                            })
                        });

                        const data = await response.json().catch(() => ({}));

                        if (!response.ok || !data.success) {
                            this.isDeleting = false;
                            this.deleteErrorMsg = data.message || 'امکان حذف این پکیج وجود ندارد.';
                            return;
                        }

                        window.location.href = "{{ route('reseller.packages.index') }}";
                    } catch (e) {
                        this.isDeleting = false;
                        this.deleteErrorMsg = 'خطا در برقراری ارتباط با سرور. لطفاً مجدداً تلاش فرمایید.';
                    }
                },

                // Toggle Status Modal State & Actions
                statusModalOpen: false,
                packageToToggle: null,
                isTogglingStatus: false,
                statusErrorMsg: '',

                openStatusModal(pkg = null) {
                    this.packageToToggle = pkg || this.packageData;
                    this.statusErrorMsg = '';
                    this.isTogglingStatus = false;
                    this.statusModalOpen = true;
                },
                closeStatusModal() {
                    if (this.isTogglingStatus) return;
                    this.statusModalOpen = false;
                    this.statusErrorMsg = '';
                },
                async confirmToggleStatus() {
                    if (!this.packageToToggle) return;
                    this.isTogglingStatus = true;
                    this.statusErrorMsg = '';

                    try {
                        const url = "{{ route('reseller.packages.toggle-status', ':id') }}".replace(':id', this.packageToToggle.id);
                        const response = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        const data = await response.json().catch(() => ({}));

                        if (!response.ok || !data.success) {
                            this.isTogglingStatus = false;
                            this.statusErrorMsg = data.message || 'خطا در تغییر وضعیت پکیج.';
                            return;
                        }

                        window.location.reload();
                    } catch (e) {
                        this.isTogglingStatus = false;
                        this.statusErrorMsg = 'خطا در برقراری ارتباط با سرور. لطفاً مجدداً تلاش فرمایید.';
                    }
                },

                // Quick Provision CRM Modal State & Sub-Account Management
                quickProvisionModalOpen: false,
                submitting: false,
                createdTenant: null,
                createdInvoice: null,
                createdOrder: null,
                copiedUrl: false,
                copiedCreds: false,
                generalError: '',
                formErrors: {},
                showPassword: false,

                // Sub-Accounts (Buyer) Selection
                subAccounts: config.subAccounts || [],
                selectedSubAccount: null,
                subAccountSearchQuery: '',
                quickSubModalOpen: false,
                quickSubSaving: false,
                quickSubErrors: {},
                quickSubForm: {name: '', mobile: '', company_name: ''},
                quickSubAccountUrl: config.quickSubAccountUrl || '',

                subdomainChecking: false,
                subdomainStatus: 'idle',
                subdomainMsg: '',
                subdomainTimer: null,
                subdomainManuallyEdited: false,

                form: {
                    name: '',
                    subdomain: '',
                    reseller_id: '',
                    sub_account_id: '',
                    admin_name: '',
                    admin_mobile: '',
                    admin_email: '',
                    password: '',
                    password_confirmation: '',
                    expires_in_months: '12',
                    modules: [],
                    issue_invoice: true,
                    invoice_status: '{{ InvoiceStatus::UNPAID->value }}'
                },

                // Sub-Account Methods
                filteredSubAccounts() {
                    const q = (this.subAccountSearchQuery || '').trim().toLowerCase();
                    if (!q) return this.subAccounts;
                    return this.subAccounts.filter(s => {
                        const name = (s.name || '').toLowerCase();
                        const mobile = (s.mobile || '').toLowerCase();
                        const comp = (s.company_name || '').toLowerCase();
                        return name.includes(q) || mobile.includes(q) || comp.includes(q);
                    });
                },

                selectSubAccount(sub) {
                    this.selectedSubAccount = sub;
                    this.form.sub_account_id = sub ? sub.id : '';
                    this.form.admin_name = sub ? (sub.name || '') : '';
                    this.form.admin_mobile = sub ? (sub.mobile || '') : '';
                    this.form.admin_email = sub ? (sub.email || '') : '';
                    if (!this.form.name) {
                        this.form.name = (sub.company_name || sub.name || '');
                        this.autoSuggestSubdomain();
                    }
                    if (this.formErrors && this.formErrors.sub_account_id) {
                        delete this.formErrors.sub_account_id;
                    }
                },

                clearSubAccount() {
                    this.selectedSubAccount = null;
                    this.form.sub_account_id = '';
                    this.form.admin_name = '';
                    this.form.admin_mobile = '';
                    this.form.admin_email = '';
                },

                openQuickSubModal() {
                    this.quickSubForm = {name: '', mobile: '', company_name: ''};
                    this.quickSubErrors = {};
                    this.quickSubSaving = false;
                    this.quickSubModalOpen = true;
                },

                async submitQuickSubAccount() {
                    if (this.quickSubSaving) return;
                    this.quickSubSaving = true;
                    this.quickSubErrors = {};

                    try {
                        const res = await fetch(this.quickSubAccountUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken
                            },
                            body: JSON.stringify(this.quickSubForm)
                        });

                        const data = await res.json();
                        this.quickSubSaving = false;

                        if (!res.ok || !data.success) {
                            if (data.errors) {
                                this.quickSubErrors = data.errors;
                            } else if (data.message) {
                                this.quickSubErrors = {name: [data.message]};
                            }
                            return;
                        }

                        const newSub = data.sub_account;
                        this.subAccounts.unshift(newSub);
                        this.selectSubAccount(newSub);
                        this.quickSubModalOpen = false;
                    } catch (e) {
                        this.quickSubSaving = false;
                        this.quickSubErrors = {name: ['خطا در برقراری ارتباط با سرور']};
                    }
                },

                get durationOptions() {
                    const pkg = this.selectedPackage || this.packageData;
                    const fn = this.resolvePackageDurationOptions || window.resolvePackageDurationOptions;
                    if (fn) {
                        return fn(pkg, {
                            fallback: [{
                                value: '12',
                                key: 'yearly_price',
                                label: '{{ BillingCycle::ANNUAL->label(true) }}'
                            }],
                            oneTimeValue: '1200',
                            oneTimeLabel: '{{ BillingCycle::LIFETIME->label(true) }}',
                        });
                    }
                    return [{value: '12', key: 'yearly_price', label: '{{ BillingCycle::ANNUAL->label(true) }}'}];
                },

                openQuickProvision(pkg = null) {
                    const target = pkg || this.selectedPackage || this.packageData;
                    this.selectedPackage = target;
                    this.createdTenant = null;
                    this.createdInvoice = null;
                    this.createdOrder = null;
                    this.generalError = '';
                    this.formErrors = {};
                    this.copiedUrl = false;
                    this.copiedCreds = false;
                    this.submitting = false;
                    this.subdomainManuallyEdited = false;

                    this.selectedSubAccount = null;
                    this.subAccountSearchQuery = '';

                    this.form.name = '';
                    this.form.subdomain = '';
                    this.form.sub_account_id = '';
                    this.form.reseller_id = (this.reseller && this.reseller.id) ? this.reseller.id : '';
                    this.form.admin_name = '';
                    this.form.admin_mobile = '';
                    this.form.admin_email = '';
                    this.form.modules = (target && target.modules) ? [...target.modules] : [];

                    const priceType = (target && target.price_type) || '{{ PackagePriceType::SUBSCRIPTION->value }}';
                    if (priceType === '{{ PackagePriceType::FREE->value }}') {
                        this.form.issue_invoice = false;
                        this.form.invoice_status = '{{ InvoiceStatus::UNPAID->value }}';
                        this.form.expires_in_months = null;
                    } else if (priceType === '{{ PackagePriceType::ONE_TIME->value }}') {
                        this.form.issue_invoice = true;
                        this.form.invoice_status = '{{ InvoiceStatus::UNPAID->value }}';
                        this.form.expires_in_months = null;
                    } else {
                        this.form.issue_invoice = true;
                        this.form.invoice_status = '{{ InvoiceStatus::UNPAID->value }}';
                        const opts = this.durationOptions;
                        const preferred = opts.find(o => String(o.value) === String(this.defaultDuration));
                        this.form.expires_in_months = preferred ? preferred.value : (opts[0] ? opts[0].value : '12');
                    }

                    this.invoiceNumberAuto = Boolean(this.invoiceNumbering && this.invoiceNumbering.auto);
                    this.invoiceNumberOverride = '';
                    this.taxRateLocked = true;
                    this.invoiceTaxRate = parseFloat((this.invoiceNumbering && this.invoiceNumbering.tax_rate) || 0);
                    this.invoiceTermsLocked = true;
                    this.invoiceTerms = (this.invoiceNumbering && this.invoiceNumbering.terms) || '';
                    this.invoiceNotes = (this.invoiceNumbering && this.invoiceNumbering.footer) || '';
                    this.invoiceDiscountAmount = 0;
                    this.invoiceItems = [];

                    this.setTodayIssueDate();
                    this.invoiceDueDate = this.addDaysToJalaliToday(30);

                    this.syncQuickInvoiceItems();

                    this.subdomainStatus = 'idle';
                    this.subdomainMsg = '';

                    this.quickProvisionModalOpen = true;

                    this.$nextTick(() => {
                        if (window.jalaliDatepicker) {
                            window.jalaliDatepicker.startWatch({
                                selector: '[data-jdp]',
                                minDate: 'attr',
                            });
                        }
                    });
                },

                closeQuickProvision() {
                    if (this.submitting) return;
                    this.quickProvisionModalOpen = false;
                    this.createdTenant = null;
                    this.createdInvoice = null;
                    this.createdOrder = null;
                },

                selectPackageDuration(months) {
                    this.form.expires_in_months = String(months);
                    this.syncQuickInvoiceItems();
                },

                autoSuggestSubdomain() {
                    if (this.subdomainManuallyEdited) return;
                    const name = (this.form.name || '').trim();
                    if (!name) {
                        this.form.subdomain = '';
                        this.subdomainStatus = 'idle';
                        this.subdomainMsg = '';
                        return;
                    }
                    const suggest = this.suggestSubdomain || window.suggestSubdomain;
                    this.form.subdomain = suggest ? suggest(name) : '';
                    this.onSubdomainInput();
                },

                checkSubdomain() {
                    this.onSubdomainInput();
                },

                onSubdomainInput() {
                    this.subdomainManuallyEdited = true;
                    let val = this.form.subdomain.toLowerCase().trim();
                    val = val.replace(/[^a-z0-9-]/g, '');
                    this.form.subdomain = val;

                    clearTimeout(this.subdomainTimer);
                    if (!val) {
                        this.subdomainStatus = 'idle';
                        this.subdomainMsg = '';
                        return;
                    }
                    if (val.length < 3) {
                        this.subdomainStatus = 'unavailable';
                        this.subdomainMsg = 'حداقل ۳ کاراکتر الزامی است.';
                        return;
                    }

                    this.subdomainChecking = true;
                    this.subdomainTimer = setTimeout(() => this.checkSubdomainAvailability(val), 400);
                },

                async checkSubdomainAvailability(subdomain) {
                    try {
                        const res = await fetch(`${this.checkSubdomainUrl}?subdomain=${encodeURIComponent(subdomain)}`, {
                            headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}
                        });
                        const data = await res.json();
                        this.subdomainChecking = false;
                        if (data.available) {
                            this.subdomainStatus = 'available';
                            this.subdomainMsg = 'زیردامنه آزاد و قابل استفاده است.';
                        } else {
                            this.subdomainStatus = 'unavailable';
                            this.subdomainMsg = data.message || 'این زیردامنه قبلاً ثبت شده است.';
                        }
                    } catch (e) {
                        this.subdomainChecking = false;
                        this.subdomainStatus = 'idle';
                    }
                },

                getPackageDurationPrice(pkg, months) {
                    if (!pkg) return 0;
                    const priceType = pkg.price_type || '{{ PackagePriceType::SUBSCRIPTION->value }}';
                    if (priceType === '{{ PackagePriceType::FREE->value }}') return 0;
                    if (priceType === '{{ PackagePriceType::ONE_TIME->value }}') return parseInt(pkg.one_time_price) || 0;

                    months = parseInt(months, 10) || 12;

                    if (pkg.period_prices && typeof pkg.period_prices === 'object') {
                        const directPrice = parseInt(pkg.period_prices[months] || pkg.period_prices[String(months)]) || 0;
                        if (directPrice > 0) {
                            return directPrice;
                        }
                    }

                    const mPrice = parseInt(pkg.monthly_price) || 0;
                    const qPrice = parseInt(pkg.quarterly_price) || 0;
                    const sPrice = parseInt(pkg.semi_annual_price) || 0;
                    const yPrice = parseInt(pkg.yearly_price) || 0;
                    const yearlyBase = yPrice > 0 ? yPrice : (mPrice * 12);

                    if (months === 1) return mPrice;
                    if (months === 3) return qPrice > 0 ? qPrice : Math.round((yearlyBase / 12) * 3);
                    if (months === 6) return sPrice > 0 ? sPrice : Math.round((yearlyBase / 12) * 6);
                    if (months === 12) return yearlyBase;
                    if (months === 24) return yearlyBase * 2;
                    if (months === 36) return yearlyBase * 3;
                    return Math.round((yearlyBase / 12) * months);
                },

                getPackagePriceForDuration(durationMonths = null) {
                    const pkg = this.selectedPackage || this.packageData;
                    const months = (durationMonths !== null && durationMonths !== undefined)
                        ? durationMonths : this.form.expires_in_months;
                    return this.getPackageDurationPrice(pkg, months);
                },

                getPackageSetupFee() {
                    const pkg = this.selectedPackage || this.packageData;
                    if (pkg && pkg.price_type === '{{ PackagePriceType::FREE->value }}') return 0;
                    return parseInt(pkg && pkg.setup_fee) || 0;
                },

                getActivePackageDiscount() {
                    const pkg = this.selectedPackage || this.packageData;
                    if (!pkg || pkg.price_type === '{{ PackagePriceType::FREE->value }}') return 0;
                    const basePrice = this.getPackagePriceForDuration();
                    const type = pkg.discount_type || '{{ PackageDiscountType::AMOUNT->value }}';
                    const value = parseFloat(pkg.discount_value) || 0;
                    if (value <= 0 || basePrice <= 0) return 0;
                    if (type === '{{ PackageDiscountType::AMOUNT->value }}') return Math.min(basePrice, Math.round(value));
                    return Math.round(basePrice * (Math.min(value, 100) / 100));
                },

                getPackageDiscountAmount(baseAmount) {
                    return this.getActivePackageDiscount();
                },

                getPackageTotalAmount() {
                    const base = this.getPackagePriceForDuration() + this.getPackageSetupFee();
                    const discount = this.getActivePackageDiscount();
                    return Math.max(0, base - discount);
                },

                get durationLabel() {
                    return this.getDurationLabel(this.form.expires_in_months);
                },

                getDurationTitle(months) {
                    return this.getDurationSubtitle ? this.getDurationSubtitle(months) : this.getDurationLabel(months);
                },

                // Custom Invoice Items Management
                addCustomInvoiceItem() {
                    this.invoiceItems.push({
                        description: '',
                        item_type: 'custom',
                        item_id: 'custom_' + Date.now(),
                        duration_months: 0,
                        unit_price: 0,
                        quantity: 1,
                        discount_amount: 0,
                        tax_rate: 0
                    });
                },

                removeInvoiceItem(idx) {
                    if (this.invoiceItems[idx] && this.invoiceItems[idx].item_type === 'custom') {
                        this.invoiceItems.splice(idx, 1);
                    }
                },

                formatPriceInput(val) {
                    if (val === null || val === undefined || val === '') return '';
                    const n = parseInt(String(val).replace(/[^0-9]/g, '')) || 0;
                    return n.toLocaleString('en-US');
                },

                syncQuickInvoiceItems() {
                    const pkg = this.selectedPackage || this.packageData;
                    if (!pkg) return;

                    const customItems = (this.invoiceItems || []).filter(it => it.item_type === 'custom');

                    const items = [];
                    const isOneTime = pkg.price_type === '{{ PackagePriceType::ONE_TIME->value }}';
                    const months = isOneTime ? 0 : (parseInt(this.form.expires_in_months, 10) || 12);
                    const basePrice = this.getPackagePriceForDuration(months);
                    const discountAmount = this.getActivePackageDiscount();
                    const durationText = isOneTime ? 'مادام‌العمر' : this.getDurationLabel(months);
                    const pkgMods = pkg.modules || [];
                    const pkgFeats = pkg.features || [];

                    const desc = isOneTime
                        ? `خرید مادام‌العمر پکیج «${pkg.name || ''}» (شامل ${this.faNum(pkgMods.length)} ماژول و ${this.faNum(pkgFeats.length)} قابلیت)`
                        : `اشتراک ${durationText} پکیج «${pkg.name || ''}» (شامل ${this.faNum(pkgMods.length)} ماژول و ${this.faNum(pkgFeats.length)} قابلیت)`;

                    items.push({
                        description: desc,
                        item_type: 'package',
                        item_id: 'package_' + pkg.id,
                        duration_months: months,
                        unit_price: basePrice,
                        quantity: 1,
                        discount_amount: discountAmount,
                        tax_rate: parseFloat(this.invoiceTaxRate) || 0,
                        is_bundled: true,
                        is_extra: false,
                    });

                    const setupFee = this.getPackageSetupFee();
                    if (setupFee > 0) {
                        items.push({
                            description: `هزینه راه‌اندازی و کانفیگ اولیه پکیج «${pkg.name || ''}»`,
                            item_type: 'setup_fee',
                            item_id: 'package_' + pkg.id + '_setup',
                            duration_months: 0,
                            unit_price: setupFee,
                            quantity: 1,
                            discount_amount: 0,
                            tax_rate: parseFloat(this.invoiceTaxRate) || 0,
                            is_bundled: true,
                            is_extra: false,
                        });
                    }
                    this.invoiceItems = [...items, ...customItems];
                },

                getItemRowTotal(item) {
                    const qty = Math.max(1, parseFloat(item.quantity) || 1);
                    const price = Math.max(0, parseInt(item.unit_price) || 0);
                    const disc = Math.max(0, parseInt(item.discount_amount) || 0);
                    return Math.max(0, (qty * price) - disc);
                },

                getInvoiceSubtotal() {
                    return (this.invoiceItems || []).reduce((sum, it) => sum + this.getItemRowTotal(it), 0);
                },

                getInvoiceTax() {
                    const subtotal = this.getInvoiceSubtotal();
                    const rate = parseFloat(this.invoiceTaxRate) || 0;
                    return Math.round((subtotal * rate) / 100);
                },

                getInvoiceDiscount() {
                    return Math.max(0, parseInt(this.invoiceDiscountAmount) || 0);
                },

                getInvoiceTotal() {
                    const sub = this.getInvoiceSubtotal();
                    const tax = this.getInvoiceTax();
                    const disc = this.getInvoiceDiscount();
                    return Math.max(0, (sub + tax) - disc);
                },

                toggleInvoiceNumberAuto() {
                    this.invoiceNumberAuto = !this.invoiceNumberAuto;
                },

                get invoiceNumberPreview() {
                    const cfg = this.invoiceNumbering || {};
                    const pad = parseInt(cfg.padding) || 4;
                    const num = String(1).padStart(pad, '0');
                    const mid = cfg.middle ? (cfg.middle + '-') : '';
                    return (cfg.prefix || '') + mid + num + (cfg.suffix || '');
                },

                toggleTaxRateLock() {
                    this.taxRateLocked = !this.taxRateLocked;
                    if (this.taxRateLocked) {
                        this.invoiceTaxRate = parseFloat((this.invoiceNumbering && this.invoiceNumbering.tax_rate) || 0);
                    }
                },

                setTodayIssueDate() {
                    const formatter = new Intl.DateTimeFormat('fa-IR-u-nu-latn', {
                        year: 'numeric',
                        month: '2-digit',
                        day: '2-digit'
                    });
                    const parts = formatter.format(new Date()).split('/');
                    if (parts.length === 3) this.invoiceIssueDate = parts[0] + '/' + parts[1] + '/' + parts[2];
                },

                addDaysToJalaliToday(days) {
                    const d = new Date();
                    d.setDate(d.getDate() + days);
                    const formatter = new Intl.DateTimeFormat('fa-IR-u-nu-latn', {
                        year: 'numeric',
                        month: '2-digit',
                        day: '2-digit'
                    });
                    const parts = formatter.format(d).split('/');
                    return (parts.length === 3) ? (parts[0] + '/' + parts[1] + '/' + parts[2]) : '';
                },

                buildInvoicePayload() {
                    if (!this.form.issue_invoice) return {issue_invoice: false};
                    return {
                        issue_invoice: true,
                        invoice_auto: this.invoiceNumberAuto,
                        invoice_number: this.invoiceNumberAuto ? '' : (this.invoiceNumberOverride || '').trim(),
                        tax_from_settings: Boolean(this.taxRateLocked),
                        invoice_tax_rate: parseFloat(this.invoiceTaxRate) || 0,
                        invoice_tax_mode: 'invoice',
                        invoice_issue_date: this.invoiceIssueDate,
                        invoice_due_date: this.invoiceDueDate,
                        invoice_status: this.form.invoice_status || '{{ InvoiceStatus::UNPAID->value }}',
                        invoice_discount_amount: this.getInvoiceDiscount(),
                        invoice_terms: this.invoiceTerms,
                        invoice_notes: this.invoiceNotes,
                        invoice_items: (this.invoiceItems || [])
                            .filter(it => (it.item_type === 'custom') ? ((it.description || '').trim() !== '') : true)
                            .map(it => ({
                                description: (it.description || '').trim(),
                                item_type: it.item_type,
                                item_id: it.item_id || '',
                                duration_months: parseInt(it.duration_months) || 0,
                                unit_price: parseInt(it.unit_price) || 0,
                                quantity: Math.max(1, parseInt(it.quantity) || 1),
                                discount_amount: Math.max(0, parseInt(it.discount_amount) || 0),
                                tax_rate: parseFloat(it.tax_rate) || 0,
                            })),
                    };
                },

                setFieldError(field, msg) {
                    this.formErrors[field] = [msg];
                    if (!this.generalError) this.generalError = 'لطفاً موارد مشخص‌شده در فرم را اصلاح کنید.';
                },

                normalizeDigits(val) {
                    return String(val || '').replace(/[۰-۹٠-٩]/g, d => d.charCodeAt(0) & 15).trim();
                },

                async submitQuickProvision() {
                    if (this.submitting) return;
                    this.generalError = '';
                    this.formErrors = {};

                    if (this.isSuperAdmin && this.resellersList.length > 0 && !this.form.reseller_id) {
                        this.setFieldError('reseller_id', 'انتخاب نماینده الزامی است.');
                        return;
                    }
                    if (!this.form.sub_account_id) {
                        this.setFieldError('sub_account_id', 'انتخاب حساب خریدار (زیرمجموعه) الزامی است.');
                        return;
                    }
                    if (this.subdomainStatus === 'unavailable' || this.subdomainChecking) {
                        this.setFieldError('subdomain', 'لطفاً یک سابدامین معتبر و آزاد انتخاب فرمایید.');
                        return;
                    }

                    this.submitting = true;
                    try {
                        const pkg = this.selectedPackage || this.packageData;
                        const invoicePayload = this.buildInvoicePayload();

                        const payload = {
                            name: this.form.name.trim(),
                            subdomain: this.form.subdomain.trim(),
                            sub_account_id: this.form.sub_account_id,
                            reseller_id: this.form.reseller_id,
                            admin_name: this.form.admin_name.trim(),
                            admin_mobile: this.normalizeDigits(this.form.admin_mobile),
                            admin_email: this.form.admin_email ? this.form.admin_email.trim() : null,
                            expires_in_months: this.form.expires_in_months,
                            package_id: (pkg && pkg.id) ? pkg.id : null,
                            modules: (pkg && pkg.modules) ? pkg.modules : [],
                            features: (pkg && pkg.features) ? pkg.features : [],
                            ...invoicePayload,
                            _token: this.csrfToken
                        };

                        const res = await fetch(this.storeTenantUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken
                            },
                            body: JSON.stringify(payload)
                        });

                        const data = await res.json();

                        if (!res.ok || !data.success) {
                            this.submitting = false;
                            if (data.errors) this.formErrors = data.errors;
                            this.generalError = data.message || 'خطا در ثبت سامانه. لطفاً فیلدها را بررسی فرمایید.';
                            return;
                        }

                        this.submitting = false;
                        this.createdTenant = data.tenant || null;

                        if (this.createdTenant) {
                            this.createdTenant.url = (data.tenant && data.tenant.url)
                                ? data.tenant.url
                                : ('https://' + this.form.subdomain + '.' + this.cleanBaseDomain());
                            this.createdTenant.redirect_url = data.redirect_url || '';
                        }
                        this.createdInvoice = data.invoice || null;
                        this.createdOrder = data.order || null;

                    } catch (err) {
                        this.submitting = false;
                        this.generalError = 'ارتباط با سرور برقرار نشد. لطفاً مجدداً تلاش نمایید.';
                    }
                },

                copyToClipboard(text, type) {
                    if (!text) return;
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(text);
                    } else {
                        const ta = document.createElement('textarea');
                        ta.value = text;
                        ta.style.position = 'fixed';
                        ta.style.opacity = '0';
                        document.body.appendChild(ta);
                        ta.select();
                        document.execCommand('copy');
                        document.body.removeChild(ta);
                    }
                    if (type === 'url') {
                        this.copiedUrl = true;
                        setTimeout(() => this.copiedUrl = false, 2500);
                    } else if (type === 'creds') {
                        this.copiedCreds = true;
                        setTimeout(() => this.copiedCreds = false, 2500);
                    }
                },

                get adminCredsText() {
                    return 'نام کسب‌وکار: ' + (this.form.name || '') +
                        '\nآدرس: ' + ((this.createdTenant && this.createdTenant.url) || '') +
                        '\nنام کاربری: ' + (this.form.admin_mobile || '') +
                        '\nرمز عبور: ' + (this.form.password || '');
                },

                getModuleTitle(slug) {
                    const found = (this.modules || []).find(m => m.slug === slug);
                    return found ? (found.title || found.name || slug) : (this.catalog?.find(c => c.slug === slug)?.title || slug);
                },

                getModuleFeatureCount(slug) {
                    const s = String(slug).toLowerCase();
                    const cat = (this.catalog || []).find(c => (c.slug || '').toLowerCase() === s);
                    if (!cat || !Array.isArray(cat.features)) return 0;
                    const pkgFeatures = (this.selectedPackage && this.selectedPackage.features) || [];
                    return cat.features.filter(f => pkgFeatures.includes(f.key)).length;
                },

                formatPrice(num) {
                    return this.formatAmount ? this.formatAmount(num) : (window.formatAmount ? window.formatAmount(num) : this.faNum(num));
                }
            };
        }
    </script>

    <div x-data="packageShowManager()"
         x-effect="lockScroll(statusModalOpen || deleteModalOpen || quickProvisionModalOpen)"
         class="max-sm:[&_input::placeholder]:text-xs max-sm:[&_textarea::placeholder]:text-xs max-w-screen-2xl mx-auto space-y-4 sm:space-y-6 relative">

        {{-- Header (admin-pro hero box) --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs">
            <div class="flex items-center justify-between gap-3 sm:gap-x-6">
                <div class="flex items-center gap-1 min-w-0 flex-1">
                    <x-ui.back-button :href="route('reseller.packages.index')" label="بازگشت به لیست" />
                    <h1 class="min-w-0 text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight"><x-ui.clamp chevron-class="sm:mt-1.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">{{ $package->name }}</x-ui.clamp></h1>
                </div>

                <div class="md:hidden shrink-0">
                    @include('resellerhub::user.packages.partials.actions-menu', ['pkg' => $package, 'statusClick' => 'openStatusModal(packageData)', 'deleteClick' => 'openDeleteModal()', 'showView' => false, 'provisionClick' => 'openQuickProvision()'])
                </div>
                <div class="max-md:hidden shrink-0 flex items-center gap-2">
                    <x-ui.link-button variant="solid" :arrow="false" :class="$lbIcon . ' h-8'" x-on:click="openQuickProvision()">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['bolt'] }}"/></svg>
                        ساخت فوری سامانه با این پکیج
                    </x-ui.link-button>
                    <span class="relative inline-flex group/tip">
                        <x-ui.action-button variant="amber" aria-label="ویرایش پکیج" :href="route('reseller.packages.edit', $package->id)">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['edit'] }}"/></svg>
                        </x-ui.action-button>
                        <span role="tooltip" class="{{ $tipClass }}">ویرایش پکیج</span>
                    </span>
                    <span class="relative inline-flex group/tip">
                        <x-ui.action-button :variant="$package->isActive() ? 'neutral' : 'emerald'" :aria-label="$package->isActive() ? 'غیرفعال‌سازی' : 'فعال‌سازی مجدد'" x-on:click="openStatusModal(packageData)">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $package->isActive() ? 'M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z' : 'M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z M21 12a9 9 0 11-18 0 9 9 0 0118 0z' }}"/></svg>
                        </x-ui.action-button>
                        <span role="tooltip" class="{{ $tipClass }}">{{ $package->isActive() ? 'غیرفعال‌سازی' : 'فعال‌سازی مجدد' }}</span>
                    </span>
                    <span class="relative inline-flex group/tip">
                        <x-ui.action-button variant="rose" aria-label="حذف پکیج" x-on:click="openDeleteModal()">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </x-ui.action-button>
                        <span role="tooltip" class="{{ $tipClass }}">حذف پکیج</span>
                    </span>
                </div>
            </div>
        </header>

        {{-- KPI cards: 2 per row on mobile, small icon in the corner so the number gets the full width --}}
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 max-sm:[&>*]:relative max-sm:[&>*]:p-3! max-sm:[&>*]:flex-col! max-sm:[&>*]:justify-start! max-sm:[&>*]:text-start! max-sm:[&>*>div:first-child]:order-1! max-sm:[&_.leading-snug]:order-0! max-sm:[&_.leading-snug]:mt-0! max-sm:[&_.leading-snug]:pe-8 max-sm:[&_.leading-snug]:min-h-7 max-sm:[&>*>div>div]:justify-start! max-sm:[&>*>div>div]:mt-1! max-sm:[&>*>div>div]:gap-x-1! max-sm:[&>*>div:last-child]:absolute max-sm:[&>*>div:last-child]:top-3 max-sm:[&>*>div:last-child]:left-3 max-sm:[&>*>div:last-child]:size-7! max-sm:[&>*>div:last-child]:rounded-lg! max-sm:[&>*>div:last-child>svg]:size-4! [&_.leading-snug]:text-gray-600! dark:[&_.leading-snug]:text-gray-300!">
            <x-ui.kpi-card label="ماژول‌های فعال پکیج" :value="reseller_fa_num(count($packageModules))" unit="ماژول اصلی" variant="indigo">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['modules'] }}"/></svg></x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="قابلیت‌های تفکیکی" :value="reseller_fa_num(count($packageFeatures))" unit="قابلیت فعال" variant="teal">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['bolt'] }}"/></svg></x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card :label="$basePriceLabel" :value="$kpiPriceValue"
                           :unit="$priceType === PackagePriceType::FREE->value ? null : $basePriceUnit"
                           :variant="$priceType === PackagePriceType::FREE->value ? 'emerald' : 'default'"
                           :class="mb_strlen($kpiPriceValue) > 11 ? '[&_p]:text-base!' : ''">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['price'] }}"/></svg></x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="سامانه‌های فعال" :value="reseller_fa_num(number_format($tenants->count()))" unit="سامانه" variant="purple">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['building'] }}"/></svg></x-slot:icon>
            </x-ui.kpi-card>
        </div>

        {{-- Tab bar: full pill bar from md; one scrollable segmented row below md --}}
        @php
            $tabIcon = fn ($key) => '<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="' . $icon[$key] . '"/></svg>';
            $packageTabs = [
                ['key' => 'pricing', 'label' => 'تعرفه‌گذاری و دوره‌ها', 'short' => 'تعرفه‌ها',
                 'badge' => $hasDiscount ? 'تخفیف‌دار' : null, 'icon' => $tabIcon('price')],
                ['key' => 'modules', 'label' => 'ماژول‌ها و امکانات', 'short' => 'ماژول‌ها', 'badge' => reseller_fa_num(count($packageModules)), 'icon' => $tabIcon('modules')],
                ['key' => 'tenants', 'label' => 'سامانه‌های متصل CRM', 'short' => 'سامانه‌ها', 'badge' => reseller_fa_num($tenants->count()), 'icon' => $tabIcon('building')],
            ];
            $packageTabOptions = collect($packageTabs)->mapWithKeys(fn ($t) => [$t['key'] => ['label' => $t['short'], 'badge' => $t['badge']]])->all();
        @endphp
        <div class="max-md:hidden bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs [&>div]:border-b-0 [&>div]:rounded-2xl">
            <x-ui.responsive-tabs :tabs="$packageTabs" active-var="activeTab" select-fn="setTab" :primary-count="2" />
        </div>
        <div class="md:hidden">
            <x-ui.segmented-button model="activeTab" :options="$packageTabOptions" aria-label="بخش‌های پکیج"
                                   x-on:change="setTab($event.detail)"
                                   class="max-w-full flex-nowrap! overflow-x-auto scrollbar-thin [&>button]:flex-auto! [&>button]:shrink-0! [&_span]:whitespace-nowrap!" />
        </div>

        {{-- Tab 1: pricing --}}
        <div x-show="activeTab === 'pricing'"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0">
            <x-ui.card title="تعرفه‌ها و چرخه‌های مالی پکیج" header-class="max-sm:px-4! max-sm:flex-nowrap!" body-class="p-4 sm:p-6 space-y-4">
                <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['price'] }}"/></svg></x-slot:icon>
                <x-slot:actions>
                    <div class="flex flex-wrap items-center justify-end gap-2 ms-auto max-sm:shrink-0">
                        <div class="hidden sm:contents">
                            <x-ui.badge variant="secondary">نوع فروش: {{ $priceTypeLabels[$priceType] ?? 'اشتراکی' }}</x-ui.badge>
                            @if($hasDiscount)
                                <x-ui.badge variant="success" class="whitespace-normal!">{{ $discountLabel }}</x-ui.badge>
                            @endif
                        </div>
                        @if(!$hasDiscount && $priceType !== PackagePriceType::FREE->value)
                            <x-ui.link-button :href="route('reseller.packages.edit', $package->id)" :arrow="false" class="max-sm:text-[11px]!">افزودن تخفیف</x-ui.link-button>
                        @endif
                    </div>
                </x-slot:actions>

                {{-- Mobile: the header badges sit here --}}
                <div class="sm:hidden flex flex-wrap items-center gap-2">
                    <x-ui.badge variant="secondary">نوع فروش: {{ $priceTypeLabels[$priceType] ?? 'اشتراکی' }}</x-ui.badge>
                    @if($hasDiscount)
                        <x-ui.badge variant="success" class="whitespace-normal!">{{ $discountLabel }}</x-ui.badge>
                    @endif
                </div>

                @if($priceType === PackagePriceType::FREE->value)
                    {{-- mobile: icon + title on one row, description below; from sm the icon spans both --}}
                    <div class="p-4 rounded-2xl bg-emerald-50/50 dark:bg-emerald-950/15 grid grid-cols-[auto_1fr] items-center gap-x-1.5 sm:gap-x-3 gap-y-1.5 sm:gap-y-1 text-emerald-700 dark:text-emerald-400">
                        <svg class="size-4 sm:size-6 sm:row-span-2 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['check'] }}"/></svg>
                        <span class="text-[11px] sm:text-sm font-black">این پکیج به صورت رایگان در اختیار مشتریان قرار می‌گیرد</span>
                        <span class="max-sm:col-span-2 text-xs opacity-80">هیچ هزینه‌ای بابت اشتراک یا راه‌اندازی از مشتری دریافت نمی‌شود.</span>
                    </div>
                @else
                    @php
                        // [label, final price, price before discount (null = none), highlighted, recommended (star), own discount badge]
                        $priceTiles = [];
                        if ($priceType === PackagePriceType::ONE_TIME->value) {
                            $priceTiles[] = ['قیمت یک‌باره (مادام‌العمر)', (int) $package->one_time_price, null, true, false, false];
                        } else {
                            foreach ($package->getActiveMonths() ?: [1, 3, 6, 12] as $m) {
                                $pPrice = $package->getPriceForMonths($m);
                                $pHasDiscount = $package->hasActiveDiscountForMonths($m);
                                $pFinalPrice = $pHasDiscount ? $package->getFinalPriceForMonths($m) : $pPrice;
                                $pIsCustomDiscount = $package->hasCustomDiscountForMonths($m);
                                $isYearly = BillingCycle::fromMonths($m) === BillingCycle::ANNUAL;
                                $priceTiles[] = [
                                    ResellerHelper::durationLabel($m, true),
                                    $pFinalPrice,
                                    $pHasDiscount && $pFinalPrice < $pPrice ? $pPrice : null,
                                    $isYearly,
                                    $isYearly,
                                    $pIsCustomDiscount && $pHasDiscount,
                                ];
                            }
                        }
                        // an odd count leaves a gap in the last row: the last tile fills it (2 columns, 4 from lg)
                        $tileCount = count($priceTiles);
                        $lastTileSpan = $tileCount > 1 && $tileCount % 2 ? 'col-span-2 ' . ($tileCount % 4 === 1 ? 'lg:col-span-4' : '') : '';
                    @endphp

                    <x-ui.show-more :count="count($priceTiles)" :limit="8" button-class="col-span-full"
                                    class="grid {{ count($priceTiles) === 1 ? 'grid-cols-1' : 'grid-cols-2 lg:grid-cols-4' }} gap-3 sm:gap-4">
                        @foreach($priceTiles as [$tLabel, $tPrice, $tOldPrice, $tMain, $tStar, $tOwnDiscount])
                            <div class="relative min-w-0 rounded-2xl {{ $loop->last ? $lastTileSpan : '' }} {{ $tMain ? 'bg-indigo-50/60 dark:bg-indigo-950/20' : 'bg-gray-50 dark:bg-gray-900/40' }}"
                                 @if($loop->index >= 8) x-show="more" x-collapse x-cloak @endif>
                                @if($tStar)
                                    <svg class="absolute -top-2 -left-2 size-6 text-indigo-600 dark:text-indigo-400 stroke-white dark:stroke-gray-800" fill="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linejoin="round" role="img" aria-label="پیشنهادی"><title>پیشنهادی</title><path d="M12 2.5l2.94 5.95 6.56.96-4.75 4.63 1.12 6.54L12 17.5l-5.87 3.08 1.12-6.54L2.5 9.41l6.56-.96z"/></svg>
                                @endif
                                @if($tOwnDiscount && $tOldPrice)
                                    <x-ui.badge variant="success" title="تخفیف اختصاصی این دوره" class="absolute -top-2.5 {{ $tStar ? 'left-5' : 'left-3' }} px-1.5! text-[10px]! dark:bg-emerald-950!">{{ ResellerHelper::toPersianDigits((string) max(1, round(($tOldPrice - $tPrice) / $tOldPrice * 100))) }}٪</x-ui.badge>
                                @endif
                                <div class="h-full p-3.5 sm:p-4 flex flex-col gap-3">
                                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                                        <span class="text-xs font-bold {{ $tMain ? 'text-indigo-900 dark:text-indigo-300' : 'text-gray-600 dark:text-gray-300' }}">{{ $tLabel }}</span>
                                    </div>
                                    <div class="mt-auto space-y-1">
                                        @if($tOldPrice)
                                            <x-ui.money :amount="$tOldPrice" :currency="$currencyLabel" class="block whitespace-normal! text-xs text-gray-400 line-through" />
                                        @endif
                                        @if($tPrice > 0)
                                            <x-ui.money :amount="$tPrice" :currency="$currencyLabel"
                                                        class="block whitespace-normal! text-sm sm:text-lg font-black {{ $tOldPrice ? 'text-emerald-600 dark:text-emerald-400' : ($tMain ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-900 dark:text-white') }}" />
                                        @else
                                            <span class="block text-xs sm:text-sm font-bold text-gray-400">تعریف نشده</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </x-ui.show-more>

                    {{-- Discount + setup fee --}}
                    <div class="grid grid-cols-1 {{ $hasDiscount ? 'md:grid-cols-2' : '' }} gap-3 sm:gap-4">
                        @if($hasDiscount)
                        <div class="p-3.5 sm:p-4 rounded-2xl bg-emerald-50/50 dark:bg-emerald-950/15 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                            <div class="flex items-center gap-1.5">
                                <span class="text-xs font-bold text-gray-600 dark:text-gray-300">تخفیف پکیج</span>
                                <x-ui.info-tip title="تخفیف پکیج" text="مبلغ این تخفیف به صورت پیش‌فرض در صورتحساب و فاکتور اولیه ساخت فوری این پکیج کسر می‌شود." />
                            </div>
                                <div class="text-end">
                                    @if($discountType === 'percent')
                                        <span class="block text-sm sm:text-base font-black text-emerald-600 dark:text-emerald-400">{{ $discountAmountLabel }}</span>
                                    @else
                                        <x-ui.money :amount="$discountValue" :currency="$currencyLabel" class="block text-sm sm:text-base font-black text-emerald-600 dark:text-emerald-400" />
                                    @endif
                                    @if($discountExpiresAtJalali)
                                        <span class="block mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">معتبر تا {{ reseller_fa_num($discountExpiresAtJalali) }}</span>
                                    @endif
                                </div>
                        </div>
                        @endif

                        <div class="p-3.5 sm:p-4 rounded-2xl bg-gray-50 dark:bg-gray-900/40 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                            <span class="text-xs font-bold text-gray-600 dark:text-gray-300">راه‌اندازی اولیه</span>
                            @if($package->setup_fee > 0)
                                <x-ui.money :amount="$package->setup_fee" :currency="$currencyLabel" class="text-sm sm:text-base font-black text-gray-900 dark:text-white" />
                            @else
                                <span class="text-sm sm:text-base font-black text-emerald-600 dark:text-emerald-400">رایگان</span>
                            @endif
                        </div>
                    </div>
                @endif
            </x-ui.card>
        </div>

        {{-- Tab 2: modules & capabilities --}}
        <div x-show="activeTab === 'modules'"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="space-y-4 sm:space-y-5"
             style="display: none;">

            {{-- Title only; it and the module cards sit on the page --}}
            <x-ui.card title="ماژول‌ها و دسترسی‌های فعال این پکیج" body-class="hidden" header-class="px-0! pb-1! border-b-0!"
                       class="bg-transparent! border-0! shadow-none! rounded-none!">
                <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['modules'] }}"/></svg></x-slot:icon>
            </x-ui.card>

            @if(empty($packageModules))
                <x-ui.empty-state title="هیچ ماژولی در این پکیج تعریف نشده است." description="">
                    <x-slot:icon><svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['modules'] }}"/></svg></x-slot:icon>
                </x-ui.empty-state>
            @else
                {{-- from md up every card spans 3 shared rows (header, capabilities, limits), so sections line up across a row --}}
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
                    @foreach($packageModules as $slug)
                        @php
                            $mod = $modulesMap[$slug] ?? null;
                            $catMod = $catalogMap[$slug] ?? null;
                            $isAllowed = $mod ? $mod->is_allowed : false;

                            $allModFeatures = $catMod ? collect($catMod['features'] ?? []) : collect();
                            $booleanFeatures = $allModFeatures->where('type', 'feature');
                            $quotaFeatures = $allModFeatures->where('type', 'quota');
                            $activeModFeatures = $booleanFeatures->filter(fn ($f) => in_array($f['key'], $packageFeatures, true))->values();

                            // [title, limit (null / -1 = unlimited), unit]
                            $limitRows = $quotaFeatures->map(fn ($q) => [$q['title'], $package->getLimit($q['key']), $q['unit'] ?? 'عدد'])->values()->all();
                            if (!$limitRows && !is_null($package->getLimit($slug))) {
                                $limitRows = [['سقف مصرف', $package->getLimit($slug), 'عدد']];
                            }
                        @endphp
                        <x-ui.card class="md:grid! md:grid-cols-1 md:row-span-3 md:grid-rows-subgrid md:gap-y-0!"
                                   header-class="px-4! sm:px-5! items-start! content-start gap-y-2!"
                                   body-class="flex-1 p-4 sm:px-5 space-y-3"
                                   footer-class="px-4! sm:px-5! items-start!">
                            <x-slot:header>
                                <div class="min-w-0 flex-1 basis-24">
                                    <h3 class="text-sm font-black text-gray-900 dark:text-white wrap-anywhere">{{ ResellerHelper::getModuleTitle($slug) }}</h3>
                                    <span dir="ltr" class="mt-0.5 block text-end text-[11px] text-gray-400 break-all">{{ $slug }}</span>
                                </div>
                                {{-- drops below the name when the card is too narrow for both --}}
                                <div class="shrink-0 flex items-center gap-1.5">
                                    @if(!$isAllowed)
                                        <x-ui.badge variant="danger">خارج از سهمیه فعلی نماینده</x-ui.badge>
                                    @endif
                                    <x-ui.badge variant="success">فعال</x-ui.badge>
                                </div>
                            </x-slot:header>

                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-bold text-gray-700 dark:text-gray-300">قابلیت‌های پکیج</span>
                                @if($booleanFeatures->isNotEmpty())
                                    <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ reseller_fa_num($activeModFeatures->count()) }} از {{ reseller_fa_num($booleanFeatures->count()) }}</span>
                                @endif
                            </div>
                            @if($activeModFeatures->isNotEmpty())
                                <ul class="max-h-52 overflow-y-auto scrollbar-thin space-y-1.5">
                                    @foreach($activeModFeatures as $feat)
                                        <li class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 text-xs font-medium text-gray-800 dark:text-gray-200">
                                            <span class="min-w-0 wrap-anywhere">{{ $feat['title'] }}</span>
                                            <svg class="w-4 h-4 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5" role="img" aria-label="فعال در پکیج"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        </li>
                                    @endforeach
                                </ul>
                            @elseif($booleanFeatures->isEmpty())
                                <p class="px-3 py-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 text-xs text-gray-500 dark:text-gray-400">تمام امکانات این ماژول به صورت کامل فعال است.</p>
                            @else
                                <p class="px-3 py-2.5 rounded-xl bg-amber-50/60 dark:bg-amber-950/15 text-xs font-bold text-amber-700 dark:text-amber-400">هیچ قابلیت تفکیکی برای این ماژول انتخاب نشده است.</p>
                            @endif

                            @if($limitRows)
                                <x-slot:footer>
                                    <dl class="w-full space-y-2">
                                        @foreach($limitRows as [$limitTitle, $limitValue, $limitUnit])
                                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                                <dt class="min-w-0 font-medium text-gray-600 dark:text-gray-400 wrap-anywhere">{{ $limitTitle }}</dt>
                                                <dd class="ms-auto">
                                                    @if(is_null($limitValue) || (int) $limitValue === -1)
                                                        <span class="text-gray-400">نامحدود</span>
                                                    @else
                                                        <span class="text-gray-900 dark:text-white">حداکثر {{ reseller_fa_num(number_format((int) $limitValue)) }} {{ $limitUnit }}</span>
                                                    @endif
                                                </dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </x-slot:footer>
                            @endif
                        </x-ui.card>
                    @endforeach
                </div>
            @endif

            {{-- Other system modules, not in this package --}}
            @php
                $excludedModules = $availableModules->filter(fn ($m) => !in_array($m->slug, $packageModules))->values();
                // no bottom border on the last item of each column: 1 col / sm 2 / lg 3 / 2xl 4
                $exLastRow = fn ($i, $cols) => $i + $cols >= $excludedModules->count();
            @endphp
            @if($excludedModules->isNotEmpty())
                <x-ui.accordion-card title="سایر ماژول‌های سیستم" variant="neutral" body-class="px-4 sm:px-6 py-2">
                    <x-slot:badge><x-ui.badge variant="gray">{{ reseller_fa_num($excludedModules->count()) }} ماژول غیرفعال</x-ui.badge></x-slot:badge>
                    <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-x-6">
                        @foreach($excludedModules as $m)
                            <li @class([
                                'flex items-center gap-2 py-2.5 border-gray-100 dark:border-gray-700/50 min-w-0',
                                $exLastRow($loop->index, 1) ? 'border-b-0' : 'border-b',
                                $exLastRow($loop->index, 2) ? 'sm:border-b-0' : 'sm:border-b',
                                $exLastRow($loop->index, 3) ? 'lg:border-b-0' : 'lg:border-b',
                                $exLastRow($loop->index, 4) ? '2xl:border-b-0' : '2xl:border-b',
                            ])>
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-300 dark:bg-gray-600 shrink-0"></span>
                                <span class="min-w-0 text-xs font-bold text-gray-700 dark:text-gray-300 wrap-anywhere">{{ $m->title }}</span>
                                <span dir="ltr" class="ms-auto shrink-0 text-[11px] text-gray-400 dark:text-gray-500">{{ $m->slug }}</span>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.accordion-card>
            @endif
        </div>

        {{-- Tab 3: connected tenants --}}
        <div x-show="activeTab === 'tenants'"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="space-y-4 sm:space-y-6"
             style="display: none;">

            {{-- Below xl the card list sits directly on the page --}}
            <x-ui.card title="سامانه‌های دارای این پکیج" icon-tone="purple" body-class="flex-1 min-w-0"
                       header-class="max-xl:px-0! max-xl:pb-5! max-xl:border-b-0!"
                       class="max-xl:bg-transparent! max-xl:border-0! max-xl:shadow-none! max-xl:rounded-none!">
                <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['building'] }}"/></svg></x-slot:icon>

                @if($tenants->isEmpty())
                    <div class="xl:p-6">
                        <x-ui.empty-state title="هنوز هیچ سامانه‌ای با این پکیج ایجاد نشده است"
                                          description="می‌توانید با استفاده از دکمه زیر، در عرض چند ثانیه سامانه مشتری جدید را با این پکیج راه‌اندازی نمایید.">
                            <x-slot:icon><svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['building'] }}"/></svg></x-slot:icon>
                            <x-slot:actions>
                                <x-ui.link-button variant="solid" :arrow="false" :class="$lbIcon . ' px-4! py-2.5!'" x-on:click="openQuickProvision()">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['bolt'] }}"/></svg>
                                    راه‌اندازی فوری اولین CRM این پکیج
                                </x-ui.link-button>
                            </x-slot:actions>
                        </x-ui.empty-state>
                    </div>
                @else
                    @php
                        $tenantManager = app(\App\Tenancy\TenantManager::class);
                        // the controller sends every tenant; render one page of them
                        $tenantPage = \Illuminate\Pagination\Paginator::resolveCurrentPage('tenants_page');
                        $tenantsPager = new \Illuminate\Pagination\LengthAwarePaginator(
                            $tenants->forPage($tenantPage, 15), $tenants->count(), 15, $tenantPage,
                            ['path' => request()->url(), 'pageName' => 'tenants_page']
                        );
                        $tenantRow = function ($t) use ($tenantManager) {
                            $isExpired = $t->isExpired();
                            $daysLeft = reseller_days_remaining($t->plan_expires_at);
                            return [
                                'loginUrl' => route('reseller.tenants.login-as', $t->id),
                                'displayUrl' => $tenantManager->getTenantDisplayUrl($t),
                                'status' => $isExpired ? ['rose', 'منقضی'] : ($t->status === 'active' ? ['emerald', 'فعال'] : ['amber', 'معلق']),
                                'expires' => $t->plan_expires_at ? reseller_fa_num(Jalalian::fromCarbon($t->plan_expires_at)->format('Y/m/d')) : null,
                                'daysLeft' => $daysLeft > 0 ? $daysLeft : null,
                                'contact' => $t->subAccount?->mobile ? reseller_fa_num($t->subAccount->mobile) : $t->subAccount?->email,
                            ];
                        };
                    @endphp

                    {{-- Cards (< xl): the 6 columns need the width --}}
                    <div class="xl:hidden grid grid-cols-1 md:grid-cols-2 gap-3 [&>*]:min-w-0">
                        @foreach($tenantsPager as $t)
                            @php $row = $tenantRow($t); @endphp
                            <x-ui.card body-class="p-3.5 space-y-2.5 text-xs" header-class="px-3.5! py-3! flex-nowrap! items-start!" footer-class="p-3!">
                                <x-slot:header>
                                    <div class="min-w-0">
                                        <a href="{{ route('reseller.tenants.show', $t->id) }}" class="block text-sm font-bold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 wrap-anywhere transition-colors">{{ $t->name }}</a>
                                        <span dir="ltr" class="mt-0.5 block text-end text-[11px] text-indigo-600 dark:text-indigo-400 break-all">{{ $row['displayUrl'] }}</span>
                                    </div>
                                    <x-ui.badge :variant="$row['status'][0]" class="shrink-0">{{ $row['status'][1] }}</x-ui.badge>
                                </x-slot:header>

                                <div class="flex items-start justify-between gap-3">
                                    <span class="shrink-0 text-gray-500 dark:text-gray-400">خریدار / زیرمجموعه</span>
                                    <span class="min-w-0 text-end font-bold text-gray-800 dark:text-gray-200 wrap-anywhere">{{ $t->subAccount?->name ?? '—' }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="shrink-0 text-gray-500 dark:text-gray-400">اعتبار لایسنس</span>
                                    <span class="flex flex-wrap items-center justify-end gap-1.5 font-bold text-gray-800 dark:text-gray-200">
                                        {{ $row['expires'] ?? 'بدون انقضا' }}
                                        @if($row['daysLeft'])
                                            <x-ui.badge :variant="$row['daysLeft'] > 7 ? 'success' : 'danger'">{{ reseller_fa_num($row['daysLeft']) }} روز</x-ui.badge>
                                        @endif
                                    </span>
                                </div>

                                <x-slot:footer>
                                    <div class="w-full flex items-center gap-2">
                                        <form method="POST" action="{{ $row['loginUrl'] }}" target="_blank" class="flex-1">
                                            @csrf
                                            <x-ui.link-button :arrow="false" :class="$lbIcon . ' w-full justify-center py-2!'" data-prevent-double-click x-on:click="$el.closest('form').requestSubmit()">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['external'] }}"/></svg>
                                                ورود مستقیم
                                            </x-ui.link-button>
                                        </form>
                                        <x-ui.link-button tone="gray" :arrow="false" :href="route('reseller.tenants.show', $t->id)" :class="$lbIcon . ' flex-1 justify-center py-2!'">مدیریت</x-ui.link-button>
                                        <x-ui.action-button variant="amber" title="ویرایش سامانه" :href="route('reseller.tenants.edit', $t->id)">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['edit'] }}"/></svg>
                                        </x-ui.action-button>
                                    </div>
                                </x-slot:footer>
                            </x-ui.card>
                        @endforeach
                    </div>

                    {{-- Table (xl+) --}}
                    <div class="max-xl:hidden overflow-x-auto scrollbar-thin">
                        <table class="w-full text-right text-xs">
                            <thead>
                            <tr class="border-b border-gray-100 dark:border-gray-700/40 bg-gray-50/60 dark:bg-gray-900/35 text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                <th scope="col" class="py-3.5 px-4 font-bold text-start">نام کسب‌وکار / سازمان</th>
                                <th scope="col" class="py-3.5 px-4 font-bold text-start">آدرس اختصاصی سامانه</th>
                                <th scope="col" class="py-3.5 px-4 font-bold text-start">مدیر ارشد سامانه</th>
                                <th scope="col" class="py-3.5 px-4 font-bold text-start">وضعیت</th>
                                <th scope="col" class="py-3.5 px-4 font-bold text-start">اعتبار لایسنس</th>
                                <th scope="col" class="py-3.5 px-4 font-bold text-end">عملیات</th>
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300">
                            @foreach($tenantsPager as $t)
                                @php $row = $tenantRow($t); @endphp
                                <tr class="hover:bg-indigo-50/25 dark:hover:bg-indigo-950/20 transition-colors">
                                    <td class="py-4 px-4 min-w-44">
                                        <a href="{{ route('reseller.tenants.show', $t->id) }}" class="text-sm font-bold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 wrap-anywhere transition-colors">{{ $t->name }}</a>
                                        <span class="mt-1 block text-[11px] text-gray-400">شناسه: {{ reseller_fa_num($t->id) }} &bull; ایجاد شده در: {{ $t->created_at ? reseller_fa_num(Jalalian::fromCarbon($t->created_at)->format('Y/m/d')) : '-' }}</span>
                                    </td>
                                    <td class="py-4 px-4">
                                        <form method="POST" action="{{ $row['loginUrl'] }}" target="_blank">
                                            @csrf
                                            <button type="submit" data-no-spinner title="ورود مستقیم به پنل CRM"
                                                    class="inline-flex items-center gap-1.5 max-w-[200px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer">
                                                <span dir="ltr" class="truncate">{{ $row['displayUrl'] }}</span>
                                                <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['external'] }}"/></svg>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="py-4 px-4">
                                        <span class="block font-bold text-gray-800 dark:text-gray-200 wrap-anywhere">{{ $t->subAccount?->name ?? '—' }}</span>
                                        @if($row['contact'])
                                            <span dir="ltr" class="mt-1 block text-end text-[11px] text-gray-400 break-all">{{ $row['contact'] }}</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4"><x-ui.badge :variant="$row['status'][0]">{{ $row['status'][1] }}</x-ui.badge></td>
                                    <td class="py-4 px-4 whitespace-nowrap">
                                        @if($row['expires'])
                                            <span class="block font-bold">{{ $row['expires'] }}</span>
                                            <span class="mt-1 block text-[11px] text-gray-400">{{ reseller_fa_num($t->plan_expires_at->diffForHumans()) }}</span>
                                        @else
                                            <span class="text-gray-400">نامحدود</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <form method="POST" action="{{ $row['loginUrl'] }}" target="_blank" data-no-spinner>
                                                @csrf
                                                <x-ui.action-button type="submit" variant="indigo" title="ورود مستقیم به پنل سامانه">
                                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['external'] }}"/></svg>
                                                </x-ui.action-button>
                                            </form>
                                            <x-ui.action-button :href="route('reseller.tenants.show', $t->id)" title="مشاهده جزئیات سامانه">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['eye'] }}"/></svg>
                                            </x-ui.action-button>
                                            <x-ui.action-button variant="amber" :href="route('reseller.tenants.edit', $t->id)" title="ویرایش ماژول‌ها و اشتراک سامانه">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['edit'] }}"/></svg>
                                            </x-ui.action-button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>

            @if($tenants->count() > 15)
                <x-ui.pagination :paginator="$tenantsPager" fragment="tenants" :per-page-options="[15]" item-label="سامانه" />
            @endif
        </div>

        {{-- Modals --}}
        @include('resellerhub::user.packages.partials.status-modal')
        @include('resellerhub::user.packages.partials.delete-modal')
        @include('resellerhub::user.packages.partials.quick-provision-modal')
        @include('resellerhub::partials.toast')
        @include('resellerhub::partials.prevent-double-submit')

    </div>
@endsection

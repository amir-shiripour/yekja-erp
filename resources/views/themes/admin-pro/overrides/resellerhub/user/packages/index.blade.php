@php
    use Modules\ResellerHub\App\Enums\QuotaKey;use Modules\ResellerHub\App\Models\ResellerSetting;
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    use Morilog\Jalali\Jalalian;
@endphp
@extends('layouts.user')

@section('title', 'مدیریت پکیج‌ها')

@php
    $resellerId = $reseller->id ?? (auth()->user()?->reseller?->id ?? 0);
    $currency = $currency ?? ResellerSetting::getCurrencyForReseller($resellerId);
    $currencyLabel = $currencyLabel ?? ResellerSetting::getCurrencyLabelForReseller($resellerId);
    $priceTypeLabels = reseller_package_meta('price_type', 'badges');

    $modulesMap = $availableModules->keyBy('slug');

    $resellerData = [
        'id' => $reseller->id,
        'name' => $reseller->company_name ?: ($reseller->user?->name ?? 'نماینده #' . $reseller->id),
    ];

    $packagesJson = $packages->map(function ($p) use ($modulesMap) {
        $pMods = $p->modules ?? [];
        $pFeats = $p->features ?? [];
        $activePeriods = (is_array($p->active_periods) && !empty($p->active_periods))
            ? $p->active_periods
            : ['monthly_price', 'quarterly_price', 'semi_annual_price', 'yearly_price'];

        return [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug ?? null,
            'description' => $p->description ?? '',
            'icon' => $p->icon ?: 'cube',
            'color' => $p->color ?: 'indigo',
            'color_hex' => $p->color_hex,
            'modules' => $pMods,
            'modules_count' => count($pMods),
            'features' => $pFeats,
            'features_count' => count($pFeats),
            'limits' => $p->limits ?? [],
            'tenants_count' => (int)($p->tenants_count ?? $p->tenants()->count()),
            'is_active' => (bool)$p->isActive(),

            'price_type' => $p->isFree() ? 'free' : ($p->price_type ?? 'subscription'),
            'is_free' => (bool)$p->isFree(),
            'period_prices' => $p->period_prices ?? [],
            'active_periods' => $activePeriods,

            'monthly_price' => (int)($p->monthly_price ?? 0),
            'quarterly_price' => (int)($p->quarterly_price ?? 0),
            'semi_annual_price' => (int)($p->semi_annual_price ?? 0),
            'yearly_price' => (int)($p->yearly_price ?? 0),
            'one_time_price' => (int)($p->one_time_price ?? 0),
            'setup_fee' => (int)($p->setup_fee ?? 0),

            'final_monthly_price' => (int)($p->final_monthly_price ?? 0),
            'final_quarterly_price' => (int)($p->final_quarterly_price ?? 0),
            'final_semi_annual_price' => (int)($p->final_semi_annual_price ?? 0),
            'final_yearly_price' => (int)($p->final_yearly_price ?? 0),
            'final_one_time_price' => (int)($p->final_one_time_price ?? 0),
            'final_setup_fee' => (int)($p->final_setup_fee ?? 0),

            'discount_type' => 'amount',
            'discount_value' => (int)($p->discount_value ?? 0),

            'modules_titles' => collect($pMods)->map(fn($s) => ResellerHelper::getModuleTitle($s))->values(),
        ];
    })->values();

    $modulesListForJs = $availableModules->map(function ($m) {
        $title = ResellerHelper::getModuleTitle($m->slug);
        return [
            'slug' => $m->slug,
            'name' => $title,
            'title' => $title,
            'is_allowed' => $m->is_allowed,
        ];
    })->values();

    $resellerSettings = ResellerSetting::allForReseller($resellerId);
    $financialSettings = $financialSettings ?? $resellerSettings;
    $subAccountsJson = collect($subAccounts ?? [])->values();
    $invoiceNumbering = $invoiceNumbering ?? [
        'prefix'   => (string)($financialSettings['invoice_prefix'] ?? 'INV-'),
        'middle'   => (string)($financialSettings['invoice_middle_prefix'] ?? Jalalian::now()->getYear()),
        'suffix'   => (string)($financialSettings['invoice_suffix'] ?? ''),
        'padding'  => (int)($financialSettings['invoice_padding'] ?? 4),
        'auto'     => !empty($financialSettings['invoice_auto']),
        'tax_mode' => (string)($financialSettings['tax_mode'] ?? 'invoice'),
        'tax_rate' => (float)($financialSettings['default_tax_rate'] ?? 10),
        'terms'    => (string)($financialSettings['invoice_terms'] ?? ''),
        'footer'   => (string)($financialSettings['invoice_footer_note'] ?? ''),
    ];
@endphp

@section('content')
    @include('resellerhub::user.packages.partials.icons-script')
    @include('partials.jalali-date-picker')

    <script>
        window.packagesIndexConfig = {
            reseller: {!! json_encode($resellerData) !!},
            packages: {!! json_encode($packagesJson, JSON_UNESCAPED_UNICODE) !!},
            modules: {!! json_encode($modulesListForJs, JSON_UNESCAPED_UNICODE) !!},
            catalog: {!! json_encode($catalog ?? [], JSON_UNESCAPED_UNICODE) !!},
            subAccounts: {!! json_encode($subAccountsJson, JSON_UNESCAPED_UNICODE) !!},
            quickSubAccountUrl: "{{ route('reseller.sub-accounts.quick-store') }}",
            invoiceNumbering: {!! json_encode($invoiceNumbering) !!},
            currencyLabel: '{{ $currencyLabel }}',
            baseDomain: '{{ $baseDomain ?? request()->getHost() }}',
            defaultDuration: '{{ $defaultDuration ?? 12 }}',
            isSuperAdmin: {{ ($isSuperAdmin ?? false) ? 'true' : 'false' }},
            resellersList: {!! json_encode($resellersList ?? []) !!},
            storeTenantUrl: "{{ route('reseller.tenants.store') }}",
            checkSubdomainUrl: "{{ route('reseller.tenants.check-subdomain') }}",
            destroyPackageUrl: "{{ route('reseller.packages.destroy', ':id') }}",
            csrfToken: '{{ csrf_token() }}'
        };

        function packagesIndexManager() {
            const config = window.packagesIndexConfig || {};
            const uiHelpers = window.resellerUiHelpers ? window.resellerUiHelpers() : {};
            return {
                ...uiHelpers,
                reseller: config.reseller || {},
                packages: config.packages || [],
                modules: config.modules || [],
                catalog: config.catalog || [],
                baseDomain: (config.baseDomain || (typeof window !== 'undefined' ? window.location.hostname : '')).replace(/:\d+$/, ''),
                defaultDuration: config.defaultDuration || '12',
                isSuperAdmin: Boolean(config.isSuperAdmin),
                resellersList: config.resellersList || [],
                storeTenantUrl: config.storeTenantUrl || '',
                checkSubdomainUrl: config.checkSubdomainUrl || '',
                destroyPackageUrl: config.destroyPackageUrl || '',
                csrfToken: config.csrfToken || '',

                cleanBaseDomain() {
                    let d = this.baseDomain || (typeof window !== 'undefined' ? window.location.hostname : '');
                    return d ? d.replace(/:\d+$/, '') : '';
                },

                // Delete Modal State
                deleteModalOpen: false,
                packageToDelete: null,
                isDeleting: false,
                deleteActionUrl: '',
                deleteErrorMsg: '',

                openDeleteModalById(pkgId) {
                    const pkg = (this.packages || []).find(p => p.id === pkgId);
                    if (pkg) {
                        this.openDeleteModal(pkg);
                    }
                },

                openDeleteModal(pkg) {
                    this.packageToDelete = pkg;
                    this.deleteActionUrl = this.destroyPackageUrl.replace(':id', pkg.id);
                    this.deleteErrorMsg = '';
                    this.isDeleting = false;
                    this.deleteModalOpen = true;
                },

                closeDeleteModal() {
                    if (this.isDeleting) return;
                    this.deleteModalOpen = false;
                    this.packageToDelete = null;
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

                        window.location.reload();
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
                    if (pkg) this.packageToToggle = pkg;
                    this.statusErrorMsg = '';
                    this.isTogglingStatus = false;
                    this.statusModalOpen = true;
                },
                openStatusModalById(id) {
                    const found = this.packages.find(p => p.id === id);
                    if (found) {
                        this.openStatusModal(found);
                    }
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
                        const url = `/reseller/packages/${this.packageToToggle.id}/toggle-status`;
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
                selectedPackage: null,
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
                    invoice_status: 'unpaid'
                },

                // Subdomain validation
                subdomainChecking: false,
                subdomainStatus: 'idle', // idle, checking, available, unavailable
                subdomainMsg: '',
                subdomainTimer: null,

                // Invoice Management State
                invoiceNumbering: config.invoiceNumbering || {},
                currencyLabel: config.currencyLabel || '{{ $currencyLabel }}',
                invoiceNumberAuto: Boolean(config.invoiceNumbering && config.invoiceNumbering.auto),
                invoiceNumberOverride: '',
                taxRateLocked: true,
                invoiceTaxRate: parseFloat((config.invoiceNumbering && config.invoiceNumbering.tax_rate) || 0),
                invoiceIssueDate: '',
                invoiceDueDate: '',
                invoiceTerms: (config.invoiceNumbering && config.invoiceNumbering.terms) || '',
                invoiceTermsLocked: true,
                invoiceNotes: (config.invoiceNumbering && config.invoiceNumbering.footer) || '',
                invoiceDiscountAmount: 0,
                invoiceDiscountDisplay: '',
                invoiceItems: [],
                quickInvoiceItems: [],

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

                // Duration Getters & Actions
                get durationOptions() {
                    const fn = this.resolvePackageDurationOptions || window.resolvePackageDurationOptions;
                    if (fn) {
                        return fn(this.selectedPackage, {
                            fallback: this.durationList,
                            oneTimeValue: '1200',
                            oneTimeLabel: 'مادام‌العمر (یک‌باره)',
                        });
                    }
                    return this.durationList;
                },

                get durationLabel() {
                    if (this.selectedPackage && this.selectedPackage.price_type === 'free') {
                        return 'رایگان';
                    }
                    if (this.selectedPackage && this.selectedPackage.price_type === 'one_time') {
                        return 'مادام‌العمر (یک‌بار پرداخت)';
                    }
                    if (!this.form.expires_in_months || String(this.form.expires_in_months) === '1200' || String(this.form.expires_in_months) === '0') {
                        return 'مادام‌العمر (یک‌بار پرداخت)';
                    }
                    const opt = this.durationOptions.find(o => String(o.value) === String(this.form.expires_in_months));
                    return opt ? opt.label : (this.faNum(this.form.expires_in_months) + ' ماهه');
                },

                selectPackageDuration(val) {
                    this.form.expires_in_months = String(val);
                    this.syncQuickInvoiceItems();
                },

                // Invoice Number & Tax Helpers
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
                    if (parts.length === 3) {
                        this.invoiceIssueDate = parts[0] + '/' + parts[1] + '/' + parts[2];
                    }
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

                parsePriceInput(val) {
                    if (!val) return 0;
                    const p = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
                    const a = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
                    let str = String(val);
                    for (let i = 0; i < 10; i++) str = str.replaceAll(p[i], i).replaceAll(a[i], i);
                    return parseInt(str.replace(/[^0-9]/g, '')) || 0;
                },

                syncQuickInvoiceItems() {
                    const pkg = this.selectedPackage;
                    if (!pkg) return;

                    const customItems = (this.invoiceItems || []).filter(it => it.item_type === 'custom');

                    const items = [];
                    const isOneTime = pkg.price_type === 'one_time';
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

                handleInvoiceDiscountInput(e) {
                    const parsed = this.parsePriceInput(e.target.value);
                    this.invoiceDiscountAmount = parsed;
                    this.invoiceDiscountDisplay = parsed > 0 ? this.formatPriceInput(parsed) : '';
                },

                updateInvoiceDiscount() {
                    const maxAllowed = this.getInvoiceSubtotal() + this.getInvoiceTax();
                    this.invoiceDiscountAmount = Math.min(Math.max(0, this.invoiceDiscountAmount), maxAllowed);
                    this.invoiceDiscountDisplay = this.invoiceDiscountAmount > 0 ? this.formatPriceInput(this.invoiceDiscountAmount) : '';
                },

                buildInvoicePayload() {
                    if (!this.form.issue_invoice) {
                        return {issue_invoice: false};
                    }
                    return {
                        issue_invoice: true,
                        invoice_auto: this.invoiceNumberAuto,
                        invoice_number: this.invoiceNumberAuto ? '' : (this.invoiceNumberOverride || '').trim(),
                        tax_from_settings: Boolean(this.taxRateLocked),
                        invoice_tax_rate: parseFloat(this.invoiceTaxRate) || 0,
                        invoice_tax_mode: 'invoice',
                        invoice_issue_date: this.invoiceIssueDate,
                        invoice_due_date: this.invoiceDueDate,
                        invoice_status: this.form.invoice_status || 'unpaid',
                        invoice_discount_amount: this.invoiceDiscountAmount,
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

                // Opening & Submitting Provision
                openQuickProvisionById(pkgId) {
                    const pkg = (this.packages || []).find(p => p.id === pkgId);
                    if (pkg) {
                        this.openQuickProvision(pkg);
                    }
                },

                openQuickProvision(pkg) {
                    this.selectedPackage = pkg;
                    this.createdTenant = null;
                    this.createdInvoice = null;
                    this.createdOrder = null;
                    this.generalError = '';
                    this.formErrors = {};
                    this.copiedUrl = false;
                    this.copiedCreds = false;
                    this.submitting = false;

                    // Reset Buyer Selection
                    this.selectedSubAccount = null;
                    this.subAccountSearchQuery = '';

                    this.form.name = '';
                    this.form.subdomain = '';
                    this.form.sub_account_id = '';
                    this.form.reseller_id = (this.reseller && this.reseller.id) ? this.reseller.id : '';
                    this.form.admin_name = '';
                    this.form.admin_mobile = '';
                    this.form.admin_email = '';
                    this.form.modules = (pkg && pkg.modules) ? [...pkg.modules] : [];

                    const priceType = (pkg && pkg.price_type) ? pkg.price_type : 'subscription';

                    if (priceType === 'free') {
                        this.form.issue_invoice = false;
                        this.form.invoice_status = 'unpaid';
                        this.form.expires_in_months = null;
                    } else if (priceType === 'one_time') {
                        this.form.issue_invoice = true;
                        this.form.invoice_status = 'unpaid';
                        this.form.expires_in_months = null;
                    } else {
                        this.form.issue_invoice = true;
                        this.form.invoice_status = 'unpaid';
                        const availableDurations = this.durationOptions;
                        const preferred = availableDurations.find(d => String(d.value) === String(this.defaultDuration));
                        this.form.expires_in_months = preferred
                            ? preferred.value
                            : (availableDurations[0] ? availableDurations[0].value : '12');
                    }

                    this.subdomainStatus = 'idle';
                    this.subdomainMsg = '';

                    // Initialize Invoice
                    this.invoiceNumberAuto = Boolean(this.invoiceNumbering && this.invoiceNumbering.auto);
                    this.invoiceNumberOverride = '';
                    this.taxRateLocked = true;
                    this.invoiceTaxRate = parseFloat((this.invoiceNumbering && this.invoiceNumbering.tax_rate) || 0);
                    this.invoiceTermsLocked = true;
                    this.invoiceTerms = (this.invoiceNumbering && this.invoiceNumbering.terms) || '';
                    this.invoiceNotes = (this.invoiceNumbering && this.invoiceNumbering.footer) || '';
                    this.invoiceDiscountAmount = 0;
                    this.invoiceDiscountDisplay = '';
                    this.invoiceItems = [];

                    this.setTodayIssueDate();
                    this.invoiceDueDate = this.addDaysToJalaliToday(30);

                    this.syncQuickInvoiceItems();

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
                    this.selectedPackage = null;
                    this.createdTenant = null;
                    this.createdInvoice = null;
                    this.createdOrder = null;
                },

                autoSuggestSubdomain() {
                    if (this.createdTenant) return;
                    const name = (this.form.name || '').trim();
                    if (!name) return;

                    const suggest = this.suggestSubdomain || window.suggestSubdomain;
                    const slug = suggest ? suggest(name) : '';

                    if (slug && (!this.form.subdomain || this.form.subdomain.length < 3)) {
                        this.form.subdomain = slug.slice(0, 30);
                        this.checkSubdomain();
                    }
                },

                onSubdomainInput() {
                    this.checkSubdomain();
                },

                checkSubdomain() {
                    clearTimeout(this.subdomainTimer);
                    const sub = (this.form.subdomain || '').toLowerCase().trim();

                    if (!sub || sub.length < 3) {
                        this.subdomainStatus = 'idle';
                        this.subdomainMsg = '';
                        return;
                    }

                    if (!/^[a-z0-9]+(-[a-z0-9]+)*$/.test(sub)) {
                        this.subdomainStatus = 'unavailable';
                        this.subdomainMsg = 'فقط حروف انگلیسی، اعداد و خط تیره مجاز است';
                        return;
                    }

                    this.subdomainChecking = true;
                    this.subdomainStatus = 'checking';

                    this.subdomainTimer = setTimeout(async () => {
                        try {
                            const res = await fetch(`${this.checkSubdomainUrl}?subdomain=${encodeURIComponent(sub)}`, {
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            });
                            const data = await res.json();
                            this.subdomainChecking = false;
                            if (data.available) {
                                this.subdomainStatus = 'available';
                                this.subdomainMsg = data.message || 'سابدامین آزاد است';
                            } else {
                                this.subdomainStatus = 'unavailable';
                                this.subdomainMsg = data.message || 'این سابدامین غیرقابل استفاده است';
                            }
                        } catch (e) {
                            this.subdomainChecking = false;
                            this.subdomainStatus = 'idle';
                        }
                    }, 350);
                },

                async submitQuickProvision() {
                    if (this.submitting) return;

                    this.generalError = '';
                    this.formErrors = {};

                    if (!this.form.sub_account_id) {
                        this.formErrors.sub_account_id = ['انتخاب حساب کاربر زیرمجموعه الزامی است.'];
                        this.generalError = 'لطفاً ابتدا کاربر این سامانه را انتخاب کنید یا کاربر جدید ثبت نمایید.';
                        return;
                    }

                    if (this.subdomainStatus === 'unavailable' || this.subdomainChecking) {
                        this.generalError = 'لطفاً یک سابدامین معتبر و آزاد انتخاب فرمایید.';
                        return;
                    }

                    this.submitting = true;

                    try {
                        const invoicePayload = this.buildInvoicePayload();

                        const payload = {
                            name: this.form.name,
                            subdomain: this.form.subdomain,
                            sub_account_id: this.form.sub_account_id,
                            reseller_id: (this.reseller && this.reseller.id) ? this.reseller.id : this.form.reseller_id,
                            package_id: (this.selectedPackage && this.selectedPackage.id) ? this.selectedPackage.id : null,
                            admin_name: this.form.admin_name,
                            admin_mobile: this.normalizeDigits(this.form.admin_mobile),
                            admin_email: this.form.admin_email,
                            expires_in_months: this.form.expires_in_months,
                            modules: this.form.modules,
                            features: (this.selectedPackage && this.selectedPackage.features) ? this.selectedPackage.features : [],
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
                            if (data.errors) {
                                this.formErrors = data.errors;
                            }
                            this.generalError = data.message || 'خطا در ثبت سامانه. لطفاً فیلدها را بررسی فرمایید.';
                            return;
                        }

                        // Success!
                        this.submitting = false;
                        this.createdTenant = data.tenant;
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

                renderIcon(key, sizeClass) {
                    return window.renderIndustryIcon ? window.renderIndustryIcon(key, sizeClass) : '';
                },

                getColorHex(color) {
                    return window.getColorHex ? window.getColorHex(color) : '#4f46e5';
                },

                getColorClass(color) {
                    return window.getColorClass ? window.getColorClass(color) : 'bg-indigo-600';
                },

                getColorLightClass(color) {
                    return window.getColorLightClass ? window.getColorLightClass(color) : (window.getColorClass ? window.getColorClass('indigo') : '');
                },

                faNum(str) {
                    return window.faNum ? window.faNum(str) : (str ?? '');
                },

                durationList: window.resellerStandardDurations || [],

                formatPrice(num) {
                    return window.formatAmount ? window.formatAmount(num) : this.faNum(parseInt(num || 0).toLocaleString('en-US'));
                },

                getPackagePriceForDuration(durationMonths = null) {
                    const pkg = this.selectedPackage;
                    if (!pkg) return 0;

                    if (pkg.price_type === 'free') {
                        return 0;
                    }

                    if (pkg.price_type === 'one_time') {
                        return parseInt(pkg.final_one_time_price) || 0;
                    }

                    const months = parseInt(durationMonths !== null ? durationMonths : (this.form.expires_in_months || 12), 10);

                    // Dynamic period_prices support
                    if (pkg.period_prices && typeof pkg.period_prices === 'object') {
                        const directPrice = parseInt(pkg.period_prices[months] || pkg.period_prices[String(months)]) || 0;
                        if (directPrice > 0) {
                            return directPrice;
                        }
                    }

                    const monthly = parseInt(pkg.final_monthly_price) || 0;
                    const quarterly = parseInt(pkg.final_quarterly_price) || 0;
                    const semiAnnual = parseInt(pkg.final_semi_annual_price) || 0;
                    const yearly = parseInt(pkg.final_yearly_price) || 0;

                    if (months === 1) {
                        return monthly > 0 ? monthly : (yearly > 0 ? Math.round(yearly / 12) : 0);
                    } else if (months === 3) {
                        if (quarterly > 0) return quarterly;
                        if (monthly > 0) return monthly * 3;
                        return yearly > 0 ? Math.round((yearly / 12) * 3) : 0;
                    } else if (months === 6) {
                        if (semiAnnual > 0) return semiAnnual;
                        if (monthly > 0) return monthly * 6;
                        return yearly > 0 ? Math.round(yearly / 2) : 0;
                    } else if (months === 12) {
                        if (yearly > 0) return yearly;
                        if (monthly > 0) return monthly * 12;
                        return 0;
                    } else if (months === 24) {
                        const y = yearly > 0 ? yearly : (monthly * 12);
                        return y * 2;
                    } else if (months === 36) {
                        const y = yearly > 0 ? yearly : (monthly * 12);
                        return y * 3;
                    } else {
                        if (monthly > 0) return monthly * months;
                        if (yearly > 0) return Math.round((yearly / 12) * months);
                        return 0;
                    }
                },

                getPackageSetupFee() {
                    if (!this.selectedPackage) return 0;
                    if (this.selectedPackage.price_type === 'free') return 0;
                    return parseInt(this.selectedPackage.final_setup_fee) || 0;
                },

                getActivePackageDiscount() {
                    const pkg = this.selectedPackage;
                    if (!pkg || pkg.price_type === 'free') return 0;
                    const basePrice = this.getPackagePriceForDuration();
                    const val = parseFloat(pkg.discount_value) || 0;
                    if (val <= 0 || basePrice <= 0) return 0;
                    return Math.min(basePrice, Math.round(val));
                },

                getPackageTotalAmount() {
                    const base = this.getPackagePriceForDuration() + this.getPackageSetupFee();
                    const discount = this.getActivePackageDiscount();
                    return Math.max(0, base - discount);
                },

                getDurationLabel(months) {
                    return window.getDurationLabel ? window.getDurationLabel(months) : ((this.faNum(months) || months) + ' ماهه');
                },

                getDurationSubtitle(months) {
                    return window.getDurationSubtitle ? window.getDurationSubtitle(months) : 'اشتراک دوره‌ای';
                }
            };
        }
    </script>

    @php
        $packagesActiveFilters = count(array_filter(request()->only(['search', 'status', 'price_type', 'sort_by']), fn($v, $k) => $v !== null && $v !== '' && !($k === 'sort_by' && $v === 'latest'), ARRAY_FILTER_USE_BOTH));
    @endphp
    <div x-data="packagesIndexManager()" class="max-w-screen-2xl mx-auto space-y-6 sm:space-y-8 relative max-sm:[&_input::placeholder]:text-xs max-sm:[&_textarea::placeholder]:text-xs">

        {{-- Success/Error Alerts --}}
        @if(session('success'))
            <x-ui.alert variant="success">{{ session('success') }}</x-ui.alert>
        @endif

        @if(session('error'))
            <x-ui.alert variant="error">{{ session('error') }}</x-ui.alert>
        @endif

        {{-- Header (admin-pro hero box) --}}
        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            مدیریت پکیج‌ها
                        </h1>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 shrink-0 flex-wrap">
                    <x-ui.filter-trigger target="packages-filter" :active-count="$packagesActiveFilters" />

                    @include('resellerhub::partials.quick-access')

                    <a href="{{ route('reseller.packages.create') }}"
                       class="group inline-flex items-center justify-center gap-1.5 px-3 sm:px-4 h-9 sm:h-auto sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer shrink-0 whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0 transition-transform group-hover:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span class="hidden sm:inline">ساخت پکیج جدید</span>
                        <span class="sm:hidden">پکیج جدید</span>
                    </a>
                </div>
            </div>
        </header>

        {{-- Packages Content Area --}}
        @if(($totalCount ?? 0) === 0)
            <x-ui.empty-state title="هنوز هیچ پکیجی نساخته‌اید"
                              description="برای سرعت بخشیدن به راه‌اندازی سامانه‌ها، می‌توانید ماژول‌های مخصوص یک صنف (مثلاً نوبت‌دهی و پرونده برای دندانپزشکان) را به عنوان پکیج تعریف کنید."
                              action-label="ساخت اولین پکیج"
                              :action-url="route('reseller.packages.create')" />
        @else
            {{-- Summary Strip --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <x-ui.kpi-card label="کل پکیج‌های ماژول" :value="reseller_fa_num($totalCount ?? $packages->total())" unit="پکیج">
                    <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg></x-slot:icon>
                </x-ui.kpi-card>

                <x-ui.kpi-card label="پکیج‌های فعال" variant="emerald" :value="reseller_fa_num($activeCount ?? 0)" unit="آماده سفارش">
                    <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></x-slot:icon>
                </x-ui.kpi-card>

                <x-ui.kpi-card label="پکیج‌های غیرفعال" variant="rose" :value="reseller_fa_num($inactiveCount ?? 0)" unit="مخفی از خرید">
                    <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></x-slot:icon>
                </x-ui.kpi-card>

                <x-ui.kpi-card label="سامانه‌های متصل" variant="purple" :value="reseller_fa_num($connectedTenantsCount ?? 0)" unit="سامانه">
                    <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg></x-slot:icon>
                </x-ui.kpi-card>
            </div>

            {{-- Filters Form --}}
            <form method="GET" action="{{ route('reseller.packages.index') }}" class="mb-8">
                <x-ui.filter-bar id="packages-filter" title="فیلتر و جستجوی پکیج‌ها" grid-class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:items-center gap-3">
                    {{-- Search Input --}}
                    <div class="sm:col-span-2 lg:flex-1 lg:min-w-0">
                        <div class="relative">
                            <span class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input type="text" name="search" value="{{ request('search') }}"
                                   placeholder="جستجو در نام و توضیحات پکیج..."
                                   class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 ps-10 pe-3 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all">
                        </div>
                    </div>

                    @php
                        $pkgStatusOptions = [
                            ['value' => '', 'label' => 'همه وضعیت‌ها (' . reseller_fa_num($totalCount ?? $packages->total()) . ')'],
                            ['value' => 'active', 'label' => 'فقط فعال‌ها (' . reseller_fa_num($activeCount ?? 0) . ')'],
                            ['value' => 'inactive', 'label' => 'فقط غیرفعال‌ها (' . reseller_fa_num($inactiveCount ?? 0) . ')'],
                        ];
                        $pkgPriceTypeOptions = [
                            ['value' => '', 'label' => 'همه مدل‌های تعرفه'],
                            ['value' => 'subscription', 'label' => 'اشتراکی / دوره‌ای'],
                            ['value' => 'one_time', 'label' => 'یک‌بار پرداخت'],
                            ['value' => 'free', 'label' => 'رایگان'],
                        ];
                        $pkgSortOptions = [
                            ['value' => 'latest', 'label' => 'جدیدترین (پیش‌فرض)'],
                            ['value' => 'oldest', 'label' => 'قدیمی‌ترین'],
                            ['value' => 'name_asc', 'label' => 'نام پکیج (الفبا صعودی)'],
                            ['value' => 'name_desc', 'label' => 'نام پکیج (الفبا نزولی)'],
                            ['value' => 'price_desc', 'label' => 'تعرفه ماهانه (بیشترین)'],
                            ['value' => 'price_asc', 'label' => 'تعرفه ماهانه (کمترین)'],
                        ];
                    @endphp

                    <div class="sm:col-span-1 lg:w-52 lg:shrink-0">
                        <x-ui.select name="status" :options="$pkgStatusOptions" :value="(string) request('status', '')"
                                     :searchable="false" :clearable="false" />
                    </div>

                    <div class="sm:col-span-1 lg:w-52 lg:shrink-0">
                        <x-ui.select name="price_type" :options="$pkgPriceTypeOptions" :value="(string) request('price_type', '')"
                                     :searchable="false" :clearable="false" />
                    </div>

                    <div class="sm:col-span-1 lg:w-52 lg:shrink-0">
                        <x-ui.select name="sort_by" :options="$pkgSortOptions" :value="(string) request('sort_by', 'latest')"
                                     :searchable="false" :clearable="false" />
                    </div>

                    @if(request('sort_order'))
                        <input type="hidden" name="sort_order" value="{{ request('sort_order') }}">
                    @endif
                    @if(request('per_page'))
                        <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                    @endif

                    {{-- Submit & Reset Buttons --}}
                    <div class="sm:col-span-1 lg:shrink-0 flex items-center gap-2 flex-wrap">
                        <button type="submit"
                                class="flex-1 h-[42px] inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer whitespace-nowrap">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                            <span>اعمال فیلتر</span>
                        </button>

                        @if(request()->hasAny(['search', 'status', 'price_type', 'sort_by', 'sort_order', 'per_page']))
                            <a href="{{ route('reseller.packages.index') }}"
                               class="inline-flex items-center justify-center w-[42px] h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-rose-600 hover:border-rose-200 transition-colors cursor-pointer shrink-0"
                               title="پاکسازی فیلترها" aria-label="پاکسازی فیلترها">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </a>
                        @endif
                    </div>
                </x-ui.filter-bar>
            </form>

            {{-- Packages Grid or No-Results Card --}}
            @if($packages->isEmpty())
                <x-ui.empty-state title="هیچ پکیجی با مشخصات انتخابی یافت نشد"
                                  description="عبارت جستجو یا فیلترهای انتخابی را تغییر دهید یا پاک کنید."
                                  action-label="پاکسازی فیلترها و مشاهده همه"
                                  :action-url="route('reseller.packages.index')" />
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-x-5 lg:gap-x-6 gap-y-5 lg:gap-y-6">
                    @foreach($packages as $pkg)
                        @php
                            $pkgModules = $pkg->modules ?? [];
                            $pkgFeatCount = count($pkg->features ?? []);
                            $isFree = $pkg->isFree();
                            $pkgPriceType = $isFree ? 'free' : ($pkg->price_type ?? 'subscription');
                            $ptLabel = $priceTypeLabels[$pkgPriceType] ?? $priceTypeLabels['subscription'];
                            $activePeriods = (is_array($pkg->active_periods) && !empty($pkg->active_periods))
                                ? $pkg->active_periods
                                : ['monthly_price', 'quarterly_price', 'semi_annual_price', 'yearly_price'];

                            $modsShown = array_slice($pkgModules, 0, 4);
                            $modsRest = max(0, count($pkgModules) - 4);
                            $limitsAll = is_array($pkg->limits ?? null) ? $pkg->limits : [];
                            $limitsShown = array_slice($limitsAll, 0, 2, true);
                            $limitsRest = max(0, count($limitsAll) - 2);
                            $price = null; // [label, final, old, colorClass]
                            $discountAmount = 0;
                            $discountPercent = 0;
                            if ($pkgPriceType === 'one_time') {
                                $price = ['قیمت یک‌باره', $pkg->final_one_time_price, $pkg->one_time_price, 'text-purple-600 dark:text-purple-400'];
                            } elseif ($pkgPriceType !== 'free') {
                                if (in_array('yearly_price', $activePeriods) && $pkg->yearly_price > 0) {
                                    $price = ['تعرفه سالانه', $pkg->final_yearly_price, $pkg->yearly_price, 'text-emerald-600 dark:text-emerald-400'];
                                } elseif (in_array('monthly_price', $activePeriods) && $pkg->monthly_price > 0) {
                                    $price = ['تعرفه ماهانه', $pkg->final_monthly_price, $pkg->monthly_price, 'text-indigo-600 dark:text-indigo-400'];
                                } elseif (in_array('quarterly_price', $activePeriods) && $pkg->quarterly_price > 0) {
                                    $price = ['تعرفه ۳ ماهه', $pkg->final_quarterly_price, $pkg->quarterly_price, 'text-indigo-600 dark:text-indigo-400'];
                                } elseif (in_array('semi_annual_price', $activePeriods) && $pkg->semi_annual_price > 0) {
                                    $price = ['تعرفه ۶ ماهه', $pkg->final_semi_annual_price, $pkg->semi_annual_price, 'text-indigo-600 dark:text-indigo-400'];
                                }
                            }
                            if ($price && $price[2] > $price[1]) {
                                $discountAmount = (int)($price[2] - $price[1]);
                                $discountPercent = (int)round(($discountAmount / $price[2]) * 100);
                            }
                        @endphp

                        <div
                            class="group row-span-5 grid grid-rows-subgrid gap-y-3.5 sm:gap-y-4 p-4 sm:p-5 lg:p-6 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs transition-shadow hover:shadow-md bg-white dark:bg-gray-800">

                            {{-- Header --}}
                            <div class="flex items-start justify-between gap-2.5 sm:gap-3 flex-wrap">
                                <a href="{{ route('reseller.packages.show', $pkg->id) }}" class="min-w-0 flex-1 basis-40">
                                    <h3 class="font-black text-sm sm:text-base text-gray-900 dark:text-white leading-snug group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition"
                                        title="{{ $pkg->name }}">
                                        {{ $pkg->name }}
                                    </h3>
                                    <div class="flex items-center gap-1.5 flex-wrap mt-1.5">
                                        <x-ui.badge :variant="$pkgPriceType === 'free' ? 'success' : ($pkgPriceType === 'one_time' ? 'purple' : 'indigo')">{{ $ptLabel['label'] }}</x-ui.badge>
                                        @if($pkg->isActive())
                                            <x-ui.badge variant="success">فعال</x-ui.badge>
                                        @else
                                            <x-ui.badge variant="warning">غیرفعال</x-ui.badge>
                                        @endif
                                    </div>
                                </a>

                                <div class="shrink-0 pt-0.5">
                                    @include('resellerhub::user.packages.partials.actions-menu', ['pkg' => $pkg, 'statusClick' => 'openStatusModalById(' . $pkg->id . ')', 'deleteClick' => 'openDeleteModalById(' . $pkg->id . ')'])
                                </div>
                            </div>

                            {{-- Stats --}}
                            <div class="grid grid-cols-2 gap-2">
                                <div class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-gray-50 dark:bg-gray-900/40">
                                    <span class="w-7 h-7 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                                        </svg>
                                    </span>
                                    <div class="leading-tight">
                                        <div class="text-sm font-black text-gray-900 dark:text-white">{{ reseller_fa_num(count($pkgModules)) }}</div>
                                        <div class="text-xs text-gray-400 font-bold">ماژول</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-gray-50 dark:bg-gray-900/40">
                                    <span class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </span>
                                    <div class="leading-tight">
                                        <div class="text-sm font-black text-gray-900 dark:text-white">{{ reseller_fa_num($pkgFeatCount) }}</div>
                                        <div class="text-xs text-gray-400 font-bold">قابلیت</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Modules & limits --}}
                            <div class="space-y-3">
                                <div>
                                    <div class="text-xs font-black text-gray-500 dark:text-gray-400 mb-1.5">ماژول‌های پکیج</div>
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse($modsShown as $slug)
                                            <span class="inline-flex items-center px-2 py-1 rounded-lg text-xs font-bold bg-gray-100 dark:bg-gray-700/60 text-gray-700 dark:text-gray-300">
                                                {{ ResellerHelper::getModuleTitle($slug) }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-gray-400">ماژولی انتخاب نشده</span>
                                        @endforelse
                                        @if($modsRest > 0)
                                            <span class="inline-flex items-center px-2 py-1 rounded-lg text-xs font-black bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300"
                                                  title="{{ collect(array_slice($pkgModules, 4))->map(fn($s) => ResellerHelper::getModuleTitle($s))->implode('، ') }}">
                                                +{{ reseller_fa_num($modsRest) }} مورد دیگر
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                @if(!empty($limitsShown))
                                    <div>
                                        <div class="text-xs font-black text-gray-500 dark:text-gray-400 mb-1.5">سقف مصرف</div>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($limitsShown as $lSlug => $lVal)
                                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-xs font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300">
                                                    @php
                                                        $qEnum = QuotaKey::tryFrom($lSlug);
                                                        $limitTitle = $qEnum ? $qEnum->shortTitle() : ResellerHelper::getModuleTitle($lSlug);
                                                        $limitFormatted = $qEnum ? $qEnum->formatLimit((int)$lVal) : ($lVal == -1 ? 'نامحدود' : reseller_fa_num($lVal));
                                                    @endphp
                                                    <span>{{ $limitTitle }}:</span>
                                                    <span class="font-black">{{ $limitFormatted }}</span>
                                                </span>
                                            @endforeach
                                            @if($limitsRest > 0)
                                                <span class="inline-flex items-center px-2 py-1 rounded-lg text-xs font-black bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300">
                                                    +{{ reseller_fa_num($limitsRest) }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>

                            {{-- Pricing box --}}
                            <div class="rounded-2xl bg-gray-50 dark:bg-gray-900/40 overflow-hidden self-start w-full">
                                <div class="px-4 py-3 flex items-center justify-between gap-3 flex-wrap min-h-[64px]">
                                    <div class="shrink-0">
                                        @if($pkgPriceType === 'free')
                                            <div class="text-xs text-gray-400 font-bold">نوع تعرفه</div>
                                            <div class="text-sm font-black text-emerald-600 dark:text-emerald-400">رایگان</div>
                                        @elseif($price)
                                            <div class="text-xs text-gray-400 font-bold">{{ $price[0] }}</div>
                                            <div class="text-sm font-black {{ $price[3] }}">
                                                {{ reseller_fa_num(number_format($price[1])) }}
                                                <span class="text-xs font-medium text-gray-400">{{ $currencyLabel }}</span>
                                            </div>
                                        @else
                                            <div class="text-xs text-gray-400 font-bold">قیمت‌ گذاری انعطاف ‌پذیر</div>
                                        @endif
                                    </div>

                                    @if($pkg->setup_fee > 0)
                                        <div class="text-end shrink-0 ps-3 border-s border-gray-200 dark:border-gray-700">
                                            <div class="text-xs text-gray-400 font-bold">راه‌اندازی</div>
                                            <div class="text-xs font-black text-amber-600 dark:text-amber-400">
                                                {{ reseller_fa_num(number_format($pkg->setup_fee)) }}
                                                <span class="text-xs font-medium">{{ $currencyLabel }}</span>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                @if($discountAmount > 0)
                                    <div class="px-4 py-2 flex items-center justify-between gap-2 flex-wrap bg-emerald-50 dark:bg-emerald-950/30">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-black text-emerald-700 dark:text-emerald-300">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                            </svg>
                                            شامل تخفیف
                                            @if($discountPercent > 0)
                                                <span class="px-1.5 py-0.5 rounded-md bg-emerald-100 dark:bg-emerald-900/60 text-xs">{{ reseller_fa_num($discountPercent) }}٪</span>
                                            @endif
                                        </span>
                                        <span class="text-xs font-black text-emerald-700 dark:text-emerald-300">
                                            {{ reseller_fa_num(number_format($discountAmount)) }}
                                            <span class="text-xs font-medium">{{ $currencyLabel }}</span>
                                        </span>
                                    </div>
                                @endif
                            </div>

                            {{-- Fast CRM Provision --}}
                            <button type="button"
                                    @click="openQuickProvisionById({{ $pkg->id }})"
                                    class="w-full h-11 inline-flex items-center justify-center gap-1.5 px-3.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:hover:bg-indigo-950/70 text-indigo-600 dark:text-indigo-400 text-xs font-bold transition-colors cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"
                                          d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                                <span>ساخت سریع سامانه با این پکیج</span>
                            </button>
                        </div>
                    @endforeach
                </div>

                {{-- Pagination & Per-Page Controls --}}
                @if($packages->total() > 0)
                    <x-ui.pagination :paginator="$packages" :per-page-options="[6, 9, 12, 15, 24, 30]" item-label="پکیج ثبت‌شده" />
                @endif
            @endif
        @endif

        {{-- Separated Modals Included Here --}}
        @include('resellerhub::user.packages.partials.status-modal')
        @include('resellerhub::user.packages.partials.delete-modal')
        @include('resellerhub::user.packages.partials.quick-provision-modal')
        @include('resellerhub::partials.toast')

    </div>
@endsection

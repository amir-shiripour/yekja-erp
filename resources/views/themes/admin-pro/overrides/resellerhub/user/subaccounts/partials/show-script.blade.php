    <script>
        function subAccountDetailManager() {
            const config = window.subAccountDetailConfig || {};
            return {
                id: config.id,
                name: config.name,
                mobile: config.mobile || '',
                email: config.email || '',
                status: config.status,

                activeTab: (window.location.hash && ['tenants', 'profile', 'modules', 'invoices', 'orders'].includes(window.location.hash.substring(1)))
                    ? window.location.hash.substring(1)
                    : 'tenants',
                setTab(tab) {
                    this.activeTab = tab;
                    if (window.history && window.history.replaceState) {
                        window.history.replaceState(null, null, '#' + tab);
                    } else {
                        window.location.hash = '#' + tab;
                    }
                },

                // page scroll stays put while a modal is open
                lockScroll(on) {
                    const page = document.documentElement;
                    if (on === (page.style.overflow === 'hidden')) return;
                    page.style.scrollbarGutter = on && window.innerWidth !== page.clientWidth ? 'stable' : '';
                    page.style.overflow = on ? 'hidden' : '';
                },

                showToggleModal: false,
                isToggling: false,
                showToast(msg, type = 'success') {
                    if (window._rhToastComponent) {
                        window._rhToastComponent.showToast(msg, type);
                    } else if (typeof window.showToast === 'function') {
                        window.showToast(msg, type);
                    } else {
                        this.$dispatch('toast', {message: msg, type: type});
                    }
                },

                async executeToggleStatus() {
                    if (this.isToggling) return;
                    this.isToggling = true;

                    try {
                        const res = await fetch(config.toggleStatusUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        const data = await res.json();
                        if (data.success) {
                            this.showToast(data.message, 'success');
                            this.status = data.new_status;
                            this.showToggleModal = false;
                            setTimeout(() => {
                                window.location.reload();
                            }, 600);
                        } else {
                            this.showToast(data.message || 'خطا در تغییر وضعیت.', 'error');
                        }
                    } catch (e) {
                        this.showToast('خطای ارتباط با سرور هنگام ثبت تغییرات.', 'error');
                    } finally {
                        this.isToggling = false;
                    }
                },

                quickProvisionModalOpen: false,
                packagesList: config.packages || [],
                selectedPackage: null,
                resellerData: config.reseller || {},
                modules: config.modules || [],
                catalog: config.catalog || [],
                baseDomain: config.baseDomain || window.location.hostname,
                defaultDuration: config.defaultDuration || '12',
                storeTenantUrl: config.storeTenantUrl || '',
                checkSubdomainUrl: config.checkSubdomainUrl || '',
                csrfToken: config.csrfToken || '',

                cleanBaseDomain() {
                    let d = this.baseDomain || (typeof window !== 'undefined' ? window.location.hostname : '');
                    return d ? d.replace(/:\d+$/, '') : '';
                },

                durationList: window.resellerStandardDurations || [],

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
                    const opt = this.durationOptions.find(o => String(o.value) === String(this.form.expires_in_months));
                    return opt ? opt.label : (this.faNum(this.form.expires_in_months) + ' ماهه');
                },

                getDurationLabel(months) {
                    const opt = this.durationOptions.find(o => String(o.value) === String(months));
                    return opt ? opt.label : (this.faNum(months) + ' ماهه');
                },

                ...(window.resellerUiHelpers ? window.resellerUiHelpers() : {}),

                formatPrice(num) {
                    if (!num && num !== 0) return '۰';
                    return this.formatAmount ? this.formatAmount(num) : num;
                },

                selectPackageDuration(val) {
                    this.form.expires_in_months = String(val);
                    this.syncQuickInvoiceItems();
                },

                form: {
                    name: '',
                    subdomain: '',
                    package_id: null,
                    reseller_id: (config.reseller && config.reseller.id) ? config.reseller.id : '',
                    sub_account_id: config.id,
                    admin_name: config.name || '',
                    admin_mobile: config.mobile || '',
                    admin_email: config.email || '',
                    expires_in_months: '12',
                    modules: [],
                    issue_invoice: true,
                    invoice_status: 'unpaid'
                },

                subdomainChecking: false,
                subdomainStatus: 'idle',
                subdomainMsg: '',
                subdomainTimer: null,
                subdomainManuallyEdited: false,

                // Invoice Management State
                invoiceNumbering: config.invoiceNumbering || {},
                currencyLabel: config.currencyLabel || 'تومان',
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
                invoiceItems: [],
                quickInvoiceItems: [],

                submitting: false,
                generalError: '',
                formErrors: {},
                createdTenant: null,
                createdInvoice: null,
                createdOrder: null,
                copiedUrl: false,
                copiedCreds: false,

                openQuickProvisionForSub() {
                    this.formErrors = {};
                    this.generalError = '';
                    this.createdTenant = null;
                    this.createdInvoice = null;
                    this.createdOrder = null;
                    this.copiedUrl = false;
                    this.copiedCreds = false;
                    this.subdomainStatus = 'idle';
                    this.subdomainMsg = '';
                    this.subdomainManuallyEdited = false;

                    this.form.admin_name = config.name || '';
                    this.form.admin_mobile = config.mobile || '';
                    this.form.admin_email = config.email || '';
                    this.form.sub_account_id = config.id;
                    this.form.reseller_id = (config.reseller && config.reseller.id) ? config.reseller.id : '';
                    this.form.name = config.name ? (config.name + ' CRM') : '';
                    this.form.subdomain = '';
                    this.form.issue_invoice = true;
                    this.form.invoice_status = 'unpaid';

                    // Select first package by default if available
                    if (this.packagesList.length > 0) {
                        this.selectPackage(this.packagesList[0]);
                    }

                    // Reset Invoice fields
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
                    this.autoSuggestSubdomain();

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

                selectPackage(pkg) {
                    this.selectedPackage = pkg;
                    this.form.package_id = pkg.id;
                    this.form.modules = Array.isArray(pkg.modules) ? [...pkg.modules] : [];

                    const priceType = pkg.price_type || 'subscription';
                    if (priceType === 'free') {
                        this.form.issue_invoice = false;
                        this.form.expires_in_months = null;
                    } else if (priceType === 'one_time') {
                        this.form.issue_invoice = true;
                        this.form.expires_in_months = null;
                    } else {
                        this.form.issue_invoice = true;
                        const availableDurations = this.durationOptions;
                        const preferred = availableDurations.find(d => String(d.value) === String(this.defaultDuration));
                        this.form.expires_in_months = preferred
                            ? preferred.value
                            : (availableDurations[0] ? availableDurations[0].value : '12');
                    }

                    this.syncQuickInvoiceItems();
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

                autoSuggestSubdomain() {
                    if (this.createdTenant || this.subdomainManuallyEdited) return;
                    const name = (this.form.name || '').trim();
                    if (!name) return;
                    const fn = this.suggestSubdomain || window.suggestSubdomain;
                    this.form.subdomain = fn ? fn(name) : '';
                    this.onSubdomainInput();
                },

                onSubdomainInput() {
                    this.subdomainManuallyEdited = true;
                    let val = (this.form.subdomain || '').toLowerCase().trim();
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
                    const priceType = pkg.price_type || 'subscription';
                    if (priceType === 'free') return 0;
                    if (priceType === 'one_time') return parseInt(pkg.one_time_price) || 0;

                    months = parseInt(months, 10) || 12;

                    // Dynamic period_prices support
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
                    const pkg = this.selectedPackage;
                    const months = (durationMonths !== null && durationMonths !== undefined)
                        ? durationMonths : this.form.expires_in_months;
                    return this.getPackageDurationPrice(pkg, months);
                },

                getPackageSetupFee() {
                    const pkg = this.selectedPackage;
                    if (pkg && pkg.price_type === 'free') return 0;
                    return parseInt(pkg && pkg.setup_fee) || 0;
                },

                getActivePackageDiscount() {
                    const pkg = this.selectedPackage;
                    if (!pkg || pkg.price_type === 'free') return 0;
                    const basePrice = this.getPackagePriceForDuration();
                    const type = pkg.discount_type || 'percent';
                    const value = parseFloat(pkg.discount_value) || 0;
                    if (value <= 0 || basePrice <= 0) return 0;
                    if (type === 'amount') return Math.min(basePrice, Math.round(value));
                    return Math.round(basePrice * (Math.min(value, 100) / 100));
                },

                getPackageTotalAmount() {
                    const base = this.getPackagePriceForDuration() + this.getPackageSetupFee();
                    const discount = this.getActivePackageDiscount();
                    return Math.max(0, base - discount);
                },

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
                    return window.parsePriceInput ? window.parsePriceInput(val) : (parseInt(String(val).replace(/[^0-9]/g, '')) || 0);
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
                        invoice_status: 'unpaid',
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

                async submitQuickProvision() {
                    if (this.submitting) return;
                    if (!this.selectedPackage) {
                        this.generalError = 'لطفاً یک پکیج را انتخاب فرمایید.';
                        return;
                    }
                    if (this.subdomainStatus === 'unavailable' || this.subdomainChecking) {
                        this.generalError = 'لطفاً یک سابدامین معتبر و آزاد انتخاب فرمایید.';
                        return;
                    }

                    this.submitting = true;
                    this.generalError = '';
                    this.formErrors = {};

                    try {
                        const pkg = this.selectedPackage;
                        const invoicePayload = this.buildInvoicePayload();

                        const payload = {
                            name: (this.form.name || '').trim(),
                            subdomain: (this.form.subdomain || '').trim(),
                            sub_account_id: this.form.sub_account_id,
                            reseller_id: this.form.reseller_id,
                            admin_name: (this.form.admin_name || '').trim(),
                            admin_mobile: (this.form.admin_mobile || '').trim(),
                            admin_email: this.form.admin_email ? this.form.admin_email.trim() : null,
                            expires_in_months: this.form.expires_in_months,
                            package_id: pkg.id,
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
                            if (data.errors) {
                                this.formErrors = data.errors;
                                this.generalError = 'لطفاً خطاهای مشخص‌شده در فرم را اصلاح نمایید.';
                            } else {
                                this.generalError = data.message || 'خطا در ثبت سامانه. لطفاً فیلدها را بررسی فرمایید.';
                            }
                            return;
                        }

                        this.submitting = false;
                        this.createdTenant = data.tenant || null;
                        if (this.createdTenant) {
                            this.createdTenant.url = (data.tenant && data.tenant.url)
                                ? data.tenant.url
                                : ('https://' + this.cleanBaseDomain() + '/' + this.form.subdomain);
                            this.createdTenant.redirect_url = data.redirect_url || '';
                        }
                        this.createdInvoice = data.invoice || null;
                        this.createdOrder = data.order || null;

                        this.showToast('سامانه خریدار با موفقیت راه‌اندازی شد.', 'success');
                    } catch (err) {
                        this.submitting = false;
                        this.generalError = 'خطای ارتباط با سرور هنگام ایجاد سامانه.';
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
                        ta.style.left = '-999999px';
                        ta.style.top = '-999999px';
                        ta.style.opacity = '0';
                        document.body.appendChild(ta);
                        ta.focus();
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
                }
            };
        }
    </script>

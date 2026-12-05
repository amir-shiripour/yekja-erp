    <script>
        function treatmentPlanApp(services, existingPlan = null, isReadOnly = false, clients = [], appSettings = null, installmentTypesRaw = [], assignableRolesWithUsers = [], cureStatuses = []) {

            // استخراج امن روزهای مجاز از تنظیمات
            let rawDueDays = appSettings?.installment_due_days || appSettings?.cure_installment_due_days || [];
            if (typeof rawDueDays === 'string') {
                try { rawDueDays = JSON.parse(rawDueDays); } catch (e) {
                    rawDueDays = rawDueDays.split(',').map(d => parseInt(d, 10)).filter(d => !isNaN(d));
                }
            }
            if (!Array.isArray(rawDueDays)) rawDueDays = [];
            const parsedDueDays = rawDueDays.map(d => Number(d)).filter(d => d > 0);

            return {
                // ── Core state ──────────────────────────────────────────────
                mobileTab: 'builder',
                wizardStep: 1,
                maxWizardStep: (existingPlan || isReadOnly) ? 4 : 1,
                get effectiveMaxWizardStep() {
                    if (this.existingPlan || this.isReadOnly) return 4;
                    if (this.clientId && this.planItems.length > 0) return 4;
                    if (this.clientId) return Math.max(2, this.maxWizardStep);
                    return 1;
                },
                goToWizardStep(step) {
                    const target = Number(step) || 1;
                    if (!this.existingPlan && !this.isReadOnly) {
                        if (target >= 2 && !this.clientId) {
                            if (typeof showToast === 'function') showToast('لطفاً ابتدا بیمار را انتخاب کنید.', 'error');
                            return;
                        }
                        if (target >= 3 && this.planItems.length === 0) {
                            if (typeof showToast === 'function') showToast('لطفاً ابتدا حداقل یک خدمت به طرح اضافه کنید.', 'error');
                            return;
                        }
                    }
                    this.wizardStep = Math.min(4, Math.max(1, target));
                    this.maxWizardStep = Math.max(this.maxWizardStep, this.wizardStep);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },
                nextWizardStep() {
                    this.goToWizardStep(Math.min(4, this.wizardStep + 1));
                },
                prevWizardStep() {
                    this.wizardStep = Math.max(1, this.wizardStep - 1);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },

                // ── UI Component Bridges (Select / Searchable Select) ───────
                getClientSelectOptions() {
                    return (this.clients || []).map(c => ({
                        value: String(c.id),
                        label: c.full_name || 'بدون نام',
                        initial: (c.full_name || 'م').trim().charAt(0),
                        phone: c.phone || '',
                        email: c.email || '',
                        badge: c.case_number ? ('پرونده ' + c.case_number) : (c.national_code ? ('کد ملی ' + c.national_code) : null),
                        subtitle: [c.phone, c.national_code ? ('کد ملی: ' + c.national_code) : null].filter(Boolean).join(' · '),
                    }));
                },
                onClientSelectChange(val) {
                    if (this.isReadOnly) return;
                    if (!val) {
                        this.clientId = null;
                        this.patientName = '';
                        return;
                    }
                    const idNum = Number(val) || val;
                    this.clientId = idNum;
                    const found = (this.clients || []).find(c => String(c.id) === String(val));
                    if (found) {
                        this.patientName = found.full_name || '';
                    }
                },
                onClientOptionSelected(opt) {
                    if (this.isReadOnly || !opt || !opt.value) return;
                    const exists = (this.clients || []).some(c => String(c.id) === String(opt.value));
                    if (!exists) {
                        this.clients.unshift({
                            id: Number(opt.value) || opt.value,
                            full_name: opt.label || '',
                            phone: opt.phone || '',
                            email: opt.email || '',
                            case_number: opt.badge ? String(opt.badge).replace(/^پرونده\s*/, '') : '',
                        });
                    }
                    this.patientName = opt.label || '';
                },
                getStatusSelectOptions() {
                    return (this.availableStatusesForSelection() || []).map(st => ({
                        value: String(st.id),
                        label: st.name,
                    }));
                },
                getAllStatusSelectOptions() {
                    return (this.cureStatuses || []).map(st => ({
                        value: String(st.id),
                        label: st.name,
                    }));
                },
                getRoleUserSelectOptions(role) {
                    const list = [{ value: '', label: 'بدون انتساب' }];
                    (role?.users || []).forEach(u => {
                        list.push({ value: String(u.id), label: u.name });
                    });
                    return list;
                },
                get discountPriceInput() {
                    return this.discountAmount ? String(this.discountAmount) : '';
                },
                set discountPriceInput(val) {
                    const num = val ? Number(val) : 0;
                    const maxVal = Number(this.totalPrice) || 0;
                    this.discountAmount = this.discountType === 'percent'
                        ? Math.min(num, this.settings?.cure?.max_discount_percent ?? 100)
                        : Math.min(num, maxVal);
                },
                get manualChequePriceInput() {
                    return this.manualChequeAmount ? String(this.manualChequeAmount) : '';
                },
                set manualChequePriceInput(val) {
                    this.manualChequeAmount = val ? Number(val) : 0;
                },
                getBatchBrandSelectOptions(tIdx, sIdx) {
                    const tab = this.selectedService?.custom_prices?.tabs?.[tIdx];
                    const section = tab?.sections?.[sIdx];
                    return (section?.brands || []).map((brand, bIdx) => {
                        const hasInst = brand.is_installment && this.getInstallmentPlansForBrand(this.selectedService?.id, tab?.title, section?.title, brand.name).length > 0;
                        return {
                            value: String(bIdx),
                            label: brand.name || ('برند ' + (bIdx + 1)),
                            badge: hasInst ? 'اقساطی' : null,
                            subtitle: (Number(brand.price) || 0).toLocaleString('fa-IR') + ' ' + this.currencyLabel,
                        };
                    });
                },
                getBatchSelectedStrArray(tIdx, sIdx) {
                    return (this.batchBrandSelections?.[`${tIdx}-${sIdx}`] || []).map(String);
                },
                onBatchBrandSelectChange(tIdx, sIdx, selectedArr) {
                    const key = `${tIdx}-${sIdx}`;
                    const section = this.selectedService?.custom_prices?.tabs?.[tIdx]?.sections?.[sIdx];
                    const prev = (this.batchBrandSelections[key] || []).map(Number);
                    const incoming = Array.isArray(selectedArr) ? selectedArr.map(Number).filter(n => !isNaN(n)) : [];
                    let next = incoming;
                    if (this.isSingleChoiceType(section?.type)) {
                        const added = incoming.find(idx => !prev.includes(idx));
                        next = (added !== undefined) ? [added] : incoming.slice(-1);
                    }
                    this.batchBrandSelections[key] = next;
                    this.batchBrandSelections = { ...this.batchBrandSelections };
                    this.recalculateBatchPrice();
                },
                getToothBrandSelectOptions(aIdx, tIdx, sIdx) {
                    const assignment = this.perToothAssignments?.[aIdx];
                    const tab = this.selectedService?.custom_prices?.tabs?.[tIdx];
                    const section = tab?.sections?.[sIdx];
                    return (section?.brands || []).map((brand, bIdx) => {
                        const hasInst = brand.is_installment && this.getInstallmentPlansForBrand(this.selectedService?.id, tab?.title, section?.title, brand.name).length > 0;
                        const matchesTooth = section?.type === 'براساس نقشه دندانی' && Array.isArray(brand.teeth) && brand.teeth.map(Number).includes(Number(assignment?.toothId));
                        return {
                            value: String(bIdx),
                            label: brand.name || ('برند ' + (bIdx + 1)),
                            badge: matchesTooth ? 'مطابق با دندان' : (hasInst ? 'اقساطی' : null),
                            subtitle: (Number(brand.price) || 0).toLocaleString('fa-IR') + ' ' + this.currencyLabel,
                        };
                    });
                },
                getToothSelectedStrArray(aIdx, tIdx, sIdx) {
                    return (this.perToothAssignments?.[aIdx]?.brandSelections?.[`${tIdx}-${sIdx}`] || []).map(String);
                },
                onToothBrandSelectChange(aIdx, tIdx, sIdx, selectedArr) {
                    const a = this.perToothAssignments?.[aIdx];
                    if (!a) return;
                    if (!a.brandSelections) a.brandSelections = {};
                    const key = `${tIdx}-${sIdx}`;
                    const section = this.selectedService?.custom_prices?.tabs?.[tIdx]?.sections?.[sIdx];
                    const prev = (a.brandSelections[key] || []).map(Number);
                    const incoming = Array.isArray(selectedArr) ? selectedArr.map(Number).filter(n => !isNaN(n)) : [];
                    let next = incoming;
                    if (this.isSingleChoiceType(section?.type)) {
                        const added = incoming.find(idx => !prev.includes(idx));
                        next = (added !== undefined) ? [added] : incoming.slice(-1);
                    }
                    a.brandSelections[key] = next;
                    this.recalculateToothPrice(aIdx);
                },
                getChequeIntervalSelectOptions() {
                    return (this.availableChequeIntervals || []).map(item => ({
                        value: String(item.interval),
                        label: item.label,
                    }));
                },
                getWorkflowSelectOptions() {
                    return (this.allWorkflows || []).map(wf => ({
                        value: String(wf.id),
                        label: wf.name,
                    }));
                },
                getBindingItemSelectOptions(allowEmpty = false) {
                    const list = allowEmpty ? [{ value: '', label: 'کل طرح درمان (عمومی)' }] : [];
                    (this.planItems || []).forEach(item => {
                        const teethStr = item.teeth && item.teeth.length ? ' (دندان ' + item.teeth.join('، ') + ')' : '';
                        list.push({
                            value: String(item.item_uuid || item.id),
                            label: (item.service?.name || 'سرویس') + teethStr,
                        });
                    });
                    return list;
                },
                get discountPriceInput() {
                    return this.discountAmount ? String(this.discountAmount) : '';
                },
                set discountPriceInput(val) {
                    const num = val ? Number(val) : 0;
                    const maxVal = Number(this.totalPrice) || 0;
                    this.discountAmount = this.discountType === 'percent'
                        ? Math.min(num, this.settings?.cure?.max_discount_percent ?? 100)
                        : Math.min(num, maxVal);
                },
                get manualChequePriceInput() {
                    return this.manualChequeAmount ? String(this.manualChequeAmount) : '';
                },
                set manualChequePriceInput(val) {
                    this.manualChequeAmount = val ? Number(val) : 0;
                },

                isReadOnly: isReadOnly,
                isSaving: false,
                draftSaved: false,
                get currentWorkflowStep() {
                    if (this.selectedService && (this.perToothAssignments.length > 0 || !this.hasDentalChartPricing)) {
                        return 3;
                    }
                    if (this.selectedService) return 2;
                    if (this.selectedTeeth.length > 0) return 2;
                    if (this.planItems.length > 0) return 4;
                    return 1;
                },
                get paymentMode() {
                    return this.useInstallment ? 'installment' : 'cash';
                },
                set paymentMode(val) {
                    if (this.isReadOnly) return;
                    this.useInstallment = (val === 'installment');
                    if (!this.useInstallment) {
                        this.selectedInstallmentOptionId = null;
                    }
                },
                setPaymentMode(mode) {
                    if (this.isReadOnly) return;
                    this.useInstallment = (mode === 'installment');
                },
                existingPlan: existingPlan,
                currentUserRoleIds: @js(auth()->user()->roles->pluck('id')->toArray()),
                assignableRoles: assignableRolesWithUsers,
                cureStatuses: cureStatuses,
                status: existingPlan?.status || appSettings?.cure_default_status || 'draft',
                assignedUsers: existingPlan?.assigned_users || [],
snapshots: existingPlan?.snapshots || [],

                // ── Workflow Bindings State ──
                workflowBindings: [],
                allWorkflows: @js($allWorkflows ?? []),
                bindingModalOpen: false,
                isSubmittingBinding: false,
                editingBinding: null,
                selectedToothForWorkflow: null, // used for specific tooth side-panel trigger
                selectedTeethForBinding: [], // selected teeth for the active binding modal

                // Form fields for new binding
                bindingForm: {
                    workflow_id: '',
                    scope: 'plan',
                    item_key: '',
                    tooth: '',
                    trigger_statuses: [],
                    previous_status: '',
                    min_amount: '',
                    auto_trigger: true,
                    is_active: true
                },

                getStatusProgressPercent() {
                    if (!this.cureStatuses || this.cureStatuses.length <= 1) return 0;
                    const sorted = [...this.cureStatuses].sort((a, b) => a.order - b.order);
                    const currentIndex = sorted.findIndex(s => s.id === this.status);
                    if (currentIndex === -1) return 0;
                    return (currentIndex / (sorted.length - 1)) * 100;
                },
                getStatusColor(statusId) {
                    const found = this.cureStatuses.find(s => s.id === statusId);
                    return found ? found.color : '#6b7280';
                },
                getStatusName(statusId) {
                    const found = this.cureStatuses.find(s => s.id === statusId);
                    return found ? found.name : statusId;
                },
                isStatusPassed(statusId) {
                    const currentSt = this.cureStatuses.find(s => s.id === this.status);
                    const checkSt = this.cureStatuses.find(s => s.id === statusId);
                    if (!currentSt || !checkSt) return false;
                    return checkSt.order < currentSt.order;
                },
                getAvailableTransitions() {
                    const userRoleIds = this.currentUserRoleIds || [];
                    const originalStatus = this.existingPlan?.status || this.settings?.cure?.default_status || 'draft';
                    return this.cureStatuses.filter(st => {
                        if (st.id === originalStatus) return false;

                        const allowedFrom = st.allowed_from || [];
                        if (allowedFrom.length > 0 && !allowedFrom.includes(originalStatus)) return false;

                        const allowedRoles = st.allowed_roles || [];
                        if (allowedRoles.length > 0) {
                            const intersection = allowedRoles.filter(rId => userRoleIds.map(Number).includes(Number(rId)));
                            if (intersection.length === 0) return false;
                        }

                        return true;
                    });
                },
                get hasPermissionForCurrentStatus() {
                    const currentStatusData = this.cureStatuses.find(s => s.id === this.status);
                    if (!currentStatusData) return true;
                    const allowedRoles = currentStatusData.allowed_roles || [];
                    if (allowedRoles.length > 0) {
                        const userRoleIds = this.currentUserRoleIds || [];
                        const intersection = allowedRoles.filter(rId => userRoleIds.map(Number).includes(Number(rId)));
                        if (intersection.length === 0) return false;
                    }
                    return true;
                },
                availableStatusesForSelection() {
                    const originalStatus = this.existingPlan?.status || this.settings?.cure?.default_status || 'draft';
                    const current = this.cureStatuses.find(s => s.id === originalStatus);
                    const transitions = this.getAvailableTransitions();
                    const list = [];
                    if (current) {
                        const userRoleIds = this.currentUserRoleIds || [];
                        const allowedRoles = current.allowed_roles || [];
                        let isAllowed = true;
                        if (allowedRoles.length > 0) {
                            const intersection = allowedRoles.filter(rId => userRoleIds.map(Number).includes(Number(rId)));
                            if (intersection.length === 0) isAllowed = false;
                        }
                        if (isAllowed) {
                            list.push(current);
                        }
                    }
                    transitions.forEach(tr => {
                        if (!list.some(item => item.id === tr.id)) {
                            list.push(tr);
                        }
                    });
                    return list;
                },
                get discountPriceInput() {
                    return this.discountAmount ? String(this.discountAmount) : '';
                },
                set discountPriceInput(val) {
                    const num = val ? Number(val) : 0;
                    const maxVal = Number(this.totalPrice) || 0;
                    this.discountAmount = this.discountType === 'percent'
                        ? Math.min(num, this.settings?.cure?.max_discount_percent ?? 100)
                        : Math.min(num, maxVal);
                },
                get manualChequePriceInput() {
                    return this.manualChequeAmount ? String(this.manualChequeAmount) : '';
                },
                set manualChequePriceInput(val) {
                    this.manualChequeAmount = val ? Number(val) : 0;
                },
                getAssignedUserId(roleId) {
                    const found = this.assignedUsers.find(au => Number(au.role_id) === Number(roleId));
                    return found ? found.user_id : '';
                },
                getAssignedUserName(roleId) {
                    const found = this.assignedUsers.find(au => Number(au.role_id) === Number(roleId));
                    return found ? found.user_name : 'انتخاب نشده';
                },
                setAssignedUser(roleId, roleName, userId, usersList) {
                    this.assignedUsers = this.assignedUsers.filter(au => Number(au.role_id) !== Number(roleId));
                    if (userId) {
                        const user = usersList.find(u => Number(u.id) === Number(userId));
                        this.assignedUsers.push({
                            role_id: Number(roleId),
                            role_name: roleName,
                            user_id: Number(userId),
                            user_name: user ? user.name : ''
                        });
                    }
                },
                clients: clients,
                clientSearchLoading: false,
                clientDdOpen: false,
                clientSearch: '',
                showQuickClientModal: false,
                clientId: null,
                patientName: '',
                planItems: [],
                notes: '',
                discountAmount: 0,
                discountAmountDisplay: '',
                discountType: 'amount',
                highlightedItemId: null,
                showPerToothDetail: false,
                editingItemId: null,

                // ── Teeth ────────────────────────────────────────────────────
                selectedTeeth: [],
                preset: 'none',
                upperJawIds: [1,2,3,4,5,6,7,8,9,10,11,12,13,14],
                lowerJawIds: [15,16,17,18,19,20,21,22,23,24,25,26,27,28],

                // ── Service picker ───────────────────────────────────────────
                services: services,
                selectedService: null,
                serviceSearch: '',
                filterCategory: null,
                perToothAssignments: [],
                batchBrandSelections: {},
                batchManualPrice: 0,
                generalQuantity: 1,
                warrantyMonths: 0,
                warrantyText: '',

                // ── Settings ─────────────────────────────────────────────────
                settings: {
                    currency: appSettings?.currency_unit || 'IRT',
                    tax_enabled: Number(appSettings?.tax_enabled) === 1,
                    tax_type: appSettings?.tax_type ?? 'PERCENT',
                    tax_amount: Number(appSettings?.tax_amount) || 0,
                    cure: {
                        default_status:           appSettings?.cure_default_status ?? 'draft',
                        allow_edit_confirmed:     Number(appSettings?.cure_allow_edit_confirmed) === 1,
                        allow_discount:           Number(appSettings?.cure_allow_discount) === 1,
                        discount_type:            appSettings?.cure_discount_type ?? 'both',
                        max_discount_percent:     Number(appSettings?.cure_max_discount_percent) ?? 100,
                        auto_tax:                 Number(appSettings?.cure_auto_tax) === 1,
                        warranty_enabled:         Number(appSettings?.cure_warranty_enabled) === 1,
                        default_warranty_months:  Number(appSettings?.cure_default_warranty_months) || 0,
                        default_warranty_text:    appSettings?.cure_default_warranty_text ?? '',
                        default_notes:            appSettings?.cure_default_notes ?? '',
                        require_notes:            Number(appSettings?.cure_require_notes) === 1,
                        tooth_numbering_system:   appSettings?.cure_tooth_numbering_system ?? 'universal',
                        auto_highlight_teeth:     Number(appSettings?.cure_auto_highlight_teeth) === 1,
                        show_tooth_filter:        Number(appSettings?.cure_show_tooth_filter) === 1,
                        dental_chart_enabled:     appSettings?.cure_dental_chart_enabled !== undefined ? (Number(appSettings.cure_dental_chart_enabled) === 1) : true,
                    },
                    rounding_mode: String(appSettings?.installment_rounding_mode ?? 'none').trim().toLowerCase(),
                    rounding_factor: Number(appSettings?.installment_rounding_factor) || 0,
                    min_cheque_amount: Number(appSettings?.installment_min_cheque_amount) || 0,

                },

                // ── Installment ──────────────────────────────────────────────
                installmentTypes: Array.isArray(installmentTypesRaw) ? installmentTypesRaw : [],
                useInstallment: false,
                selectedInstallmentOptionId: null,
                selectedInstallmentMonths: null,
                chequeIntervalMonths: 1,
                numberOfCheques: 0,
                dueDays: parsedDueDays,
                selectedDueDay: parsedDueDays.length > 0 ? parsedDueDays[0] : null,
                installmentStartDate: '',
                generatedCheques: [],
                isInitializing: true,
                jalaliMonthNames: ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'],
                instCalYear: null,
                instCalMonth: null,
                instCalDays: [],
                showInstDateModal: false,
                showChequeSection: false,
                chequeBankName: '',
                showManualChequeForm: false,
                manualChequeNumber: '',
                manualChequeAmount: 0,
                manualChequeAmountDisplay: '',
                manualChequeBankName: '',
                manualChequeDate: '',
                editingManualChequeIndex: null,
                showManualChequeCalendar: false,
                manualChequeCalYear: null,
                manualChequeCalMonth: null,
                manualChequeCalDays: [],

                makeBrandKey(serviceId, tabTitle, sectionTitle, brandName, brandUuid = null) {
                    if (brandUuid) return `uuid__${String(brandUuid).trim()}`;
                    const clean = (v) => String(v || '').trim();
                    return `${clean(serviceId)}__${clean(tabTitle)}__${clean(sectionTitle)}__${clean(brandName)}`;
                },

                isSingleChoiceType(type) {
                    const singleTypes = ['براساس نقشه دندانی', 'دو گزینه‌ای دارد یا ندارد', 'به ازای هر واحد', 'به ازای هر دندان', 'به ازای هر فک', 'به ازای کوادران', 'به ازای واحد دندان‌دار'];
                    return singleTypes.includes(type);
                },

                isGroupPriceType(type) {
                    const groupTypes = ['به ازای هر فک', 'به ازای کوادران', 'به ازای واحد دندان‌دار'];
                    return groupTypes.includes(type);
                },

                requiresToothForService(service) {
                    if (!service) return true;
                    if (!this.settings.cure.dental_chart_enabled) return false;
                    return service.requires_tooth_selection !== false;
                },

                getEffectiveTierForBrand(plan, brandKey, amount) {
                    let tiers = plan.price_tiers;
                    if (typeof tiers === 'string') {
                        try { tiers = JSON.parse(tiers); } catch (e) { tiers = []; }
                    }
                    if (!Array.isArray(tiers)) {
                        tiers = Object.values(tiers);
                    }

                    const checkAmount = Number(amount) || 0;
                    let matchedTier = null;

                    if (Array.isArray(tiers) && tiers.length > 0) {
                        matchedTier = tiers.find(t => {
                            const min = Number(t.min_price) || 0;
                            const max = Number(t.max_price) || Infinity;
                            return checkAmount >= min && checkAmount <= max;
                        });
                    }
                    let defaultCfg = plan.default_tier_config;
                    if (typeof defaultCfg === 'string') {
                        try { defaultCfg = JSON.parse(defaultCfg); } catch (e) { defaultCfg = null; }
                    }

                    const extractConfig = (tierCfg) => {
                        if (!tierCfg) return null;
                        let downPaymentsMap = tierCfg.down_payments_map || {};
                        if (typeof downPaymentsMap === 'string') { try { downPaymentsMap = JSON.parse(downPaymentsMap); } catch (e) { downPaymentsMap = {}; } }

                        let feesMap = tierCfg.fees_map || {};
                        if (typeof feesMap === 'string') { try { feesMap = JSON.parse(feesMap); } catch (e) { feesMap = {}; } }

                        const calcMode = (tierCfg.calculation_mode && tierCfg.calculation_mode !== 'inherit')
                            ? tierCfg.calculation_mode
                            : (defaultCfg?.calculation_mode || plan.calculation_mode || 'default');

                        const customFormula = tierCfg.custom_formula || defaultCfg?.custom_formula || plan.custom_formula || '';

                        return {
                            max_months: Number(tierCfg.max_months) || 0,
                            payment_stages: Number(tierCfg.payment_stages) || 1,
                            down_payments_map: downPaymentsMap,
                            fees_map: feesMap,
                            down_payment: Number(tierCfg.down_payment) || 0,
                            annual_fee_percent: Number(tierCfg.annual_fee_percent) || 0,
                            calculation_mode: calcMode,
                            custom_formula: customFormula
                        };
                    };

                    let configs = plan.brand_configs || {};
                    if (typeof configs === 'string') { try { configs = JSON.parse(configs); } catch (e) { configs = {}; } }

                    let brandCfg = configs[brandKey];
                    if (!brandCfg) {
                        const cleanStr = s => String(s || '').replace(/[\s_]+/g, '');
                        const parts = brandKey.split('__');
                        const matchKey = Object.keys(configs).find(k => {
                            const kParts = k.split('__');
                            return cleanStr(kParts[0]) === cleanStr(parts[0]) &&
                                cleanStr(kParts[1]) === cleanStr(parts[1]) &&
                                cleanStr(kParts[2]) === cleanStr(parts[2]) &&
                                cleanStr(kParts[3]) === cleanStr(parts[3]);
                        });
                        if (matchKey) brandCfg = configs[matchKey];
                    }

                    const isBasePrice = brandKey.includes('قیمت_پایه') || brandKey.includes('قیمت پایه');

                    if (!brandCfg && isBasePrice) {
                        const serviceId = brandKey.split('__')[0];
                        const fallbackKey = Object.keys(configs).find(k => k.startsWith(serviceId + '__') && configs[k]?.active !== false);
                        if (fallbackKey) {
                            brandCfg = configs[fallbackKey];
                        }
                    }

                    const isBrandActive = configs[brandKey] !== undefined ? configs[brandKey].active : (brandCfg !== undefined ? brandCfg.active : true);

                    if (!matchedTier) {
                        if (defaultCfg && Number(defaultCfg.max_months) > 0 && isBrandActive) {
                            return extractConfig(defaultCfg);
                        }
                        return null;
                    }

                    if (!brandCfg || !brandCfg.tiers) {
                        if (defaultCfg && Number(defaultCfg.max_months) > 0 && isBrandActive) {
                            return extractConfig(defaultCfg);
                        }
                        return null;
                    }

                    let tierCfg = brandCfg.tiers[matchedTier.id] || brandCfg.tiers[String(matchedTier.id)];

                    if (!tierCfg) {
                        if (defaultCfg && Number(defaultCfg.max_months) > 0 && isBrandActive) {
                            return extractConfig(defaultCfg);
                        }
                        return null;
                    }

                    const extracted = extractConfig(tierCfg);
                    if (extracted.max_months === 0 && defaultCfg && Number(defaultCfg.max_months) > 0 && isBrandActive) {
                        return extractConfig(defaultCfg);
                    }

                    return extracted;
                },

                evaluateCustomFormula(formula, vars) {
                    if (!formula || typeof formula !== 'string') return null;
                    try {
                        let sanitized = formula
                            .replace(/[\u06F0-\u06F9]/g, d => String.fromCharCode(d.charCodeAt(0) - 1728))
                            .replace(/[\u0660-\u0669]/g, d => String.fromCharCode(d.charCodeAt(0) - 1584))
                            .replace(/\{مانده\}|\[مانده\]|مانده/g, ' remaining ')
                            .replace(/\{کارمزد\}|\[کارمزد\]|کارمزد/g, ' fee_percent ')
                            .replace(/\{تعداد_ماه\}|\{ماه\}|\[ماه\]|ماه/g, ' months ')
                            .replace(/\{تعداد_اقساط\}|\{اقساط\}|\[اقساط\]|اقساط/g, ' installments ')
                            .replace(/\{remaining\}|\[remaining\]/g, ' remaining ')
                            .replace(/\{fee_percent\}|\[fee_percent\]/g, ' fee_percent ')
                            .replace(/\{months\}|\[months\]/g, ' months ')
                            .replace(/\{installments\}|\[installments\]/g, ' installments ');

                        const remVal = Number(vars.remaining) || 0;
                        const feeVal = Number(vars.fee_percent) || 0;
                        const mVal = Number(vars.months) || 1;
                        const instVal = Number(vars.installments) || 1;

                        sanitized = sanitized
                            .replace(/\bremaining\b/g, `(${remVal})`)
                            .replace(/\bfee_percent\b/g, `(${feeVal})`)
                            .replace(/\bmonths\b/g, `(${mVal})`)
                            .replace(/\binstallments\b/g, `(${instVal})`);

                        if (!/^[0-9+\-*/().\s]+$/.test(sanitized)) {
                            return null;
                        }

                        const result = Function(`'use strict'; return (${sanitized});`)();
                        return (result !== null && !isNaN(result) && isFinite(result)) ? Number(result) : null;
                    } catch (e) {
                        return null;
                    }
                },

                isPlanApplicable(plan, amount) {
                    if (!amount || amount <= 0) return false;
                    const planBrands = this.getPlanInstallmentBrands();
                    if (planBrands.length === 0) return false;
                    return planBrands.some(b => this.getEffectiveTierForBrand(plan, b.key, amount) !== null);
                },

                get availableInstallmentMonths() {
                    if (!this.selectedInstallmentOption) return [];
                    const opt = this.selectedInstallmentOption;
                    const coveredBrands = this.getPlanInstallmentBrands().filter(b => {
                        return this.getEligibleBrandKeysForOption(opt).includes(b.key);
                    });

                    if (coveredBrands.length === 0) return [];

                    let commonMonths = null;
                    coveredBrands.forEach(b => {
                        const tier = this.getEffectiveTierForBrand(opt, b.key, this.finalPayable);
                        if (!tier || tier.payment_stages <= 0) {
                            commonMonths = new Set();
                            return;
                        }
                        const months = new Set();
                        for (let m = tier.payment_stages; m <= tier.max_months; m += tier.payment_stages) {
                            months.add(m);
                        }
                        if (commonMonths === null) {
                            commonMonths = months;
                        } else {
                            commonMonths = new Set([...commonMonths].filter(m => months.has(m)));
                        }
                    });

                    return commonMonths ? Array.from(commonMonths).sort((a, b) => a - b) : [];
                },

                get availableChequeIntervals() {
                    const months = Number(this.selectedInstallmentMonths) || 0;
                    if (months <= 0) return [];

                    const opt = this.selectedInstallmentOption;
                    let allowed = null;
                    if (opt) {
                        let raw = opt.default_tier_config?.allowed_intervals;
                        if (raw === undefined || raw === null || (Array.isArray(raw) && raw.length === 0)) {
                            raw = opt.allowed_intervals;
                        }
                        if (typeof raw === 'string') {
                            try { raw = JSON.parse(raw); } catch(e) { raw = null; }
                        }
                        if (Array.isArray(raw) && raw.length > 0) {
                            allowed = raw.map(Number).filter(n => !isNaN(n) && n > 0);
                        }
                    }

                    const intervals = [];
                    for (let i = 1; i < months; i++) {
                        if (months % i === 0) {
                            if (allowed !== null && allowed.length > 0 && !allowed.includes(i)) {
                                continue;
                            }
                            const count = Math.round(months / i);
                            if (count >= 2) {
                                intervals.push({
                                    interval: i,
                                    count: count,
                                    label: `هر ${this.toFa(i)} ماه یک‌بار (${this.toFa(count)} برگ چک)`
                                });
                            }
                        }
                    }

                    if (intervals.length === 0 && months > 0) {
                        const fallbackInterval = (allowed && allowed.length > 0 && allowed.includes(months)) ? months : 1;
                        const count = Math.max(1, Math.round(months / fallbackInterval));
                        intervals.push({
                            interval: fallbackInterval,
                            count: count,
                            label: fallbackInterval === 1 ? `هر ۱ ماه یک‌بار (${this.toFa(count)} برگ چک)` : `هر ${this.toFa(fallbackInterval)} ماه یک‌بار (${this.toFa(count)} برگ چک)`
                        });
                    }

                    return intervals;
                },

                get maxChequeInterval() {
                    const list = this.availableChequeIntervals;
                    return list.length > 0 ? Math.max(...list.map(o => o.interval)) : 1;
                },

                onChequeIntervalChange() {
                    const months = Number(this.selectedInstallmentMonths) || 0;
                    const interval = Number(this.chequeIntervalMonths) || 1;
                    if (months > 0 && interval > 0) {
                        this.numberOfCheques = Math.max(1, Math.round(months / interval));
                    }
                    this.generatedCheques = [];
                },

                getPlanInstallmentBrands() {
                    const result = [];
                    this.planItems.forEach(item => {
                        const itemBasePrice = Number(item.base_price) || 0;
                        const hasInstallmentBrands = (item.brands || []).some(b => b.is_installment);
                        if (hasInstallmentBrands && itemBasePrice > 0) {
                            result.push({
                                key: this.makeBrandKey(item.service.id, '', '', 'قیمت پایه'),
                                serviceId: item.service.id,
                                serviceName: item.service.name,
                                brandName: 'قیمت پایه',
                                price: itemBasePrice,
                                quantity: 1,
                            });
                        }

                        (item.brands || []).forEach(b => {
                            if (!b.is_installment) return;
                            const key = this.makeBrandKey(item.service.id, b.tabTitle || '', b.sectionTitle || '', b.name, b.brand_uuid);
                            result.push({
                                key,
                                serviceId: item.service.id,
                                serviceName: item.service.name,
                                tabTitle: b.tabTitle || '',
                                sectionTitle: b.sectionTitle || '',
                                brandName: b.name,
                                brand_uuid: b.brand_uuid || null,
                                price: Number(b.price) || 0,
                                quantity: item.quantity,
                            });
                        });
                    });
                    return result;
                },

                getInstallmentPlansForBrand(serviceId, tabTitle, sectionTitle, brandName) {
                    const key = this.makeBrandKey(serviceId, tabTitle, sectionTitle, brandName);
                    return this.installmentTypes.filter(opt => {
                        const cfg = opt.brand_configs?.[key];
                        return cfg && cfg.active;
                    });
                },

                getEffectiveDownPayment(plan, serviceId, tabTitle, sectionTitle, brandName) {
                    const key = this.makeBrandKey(serviceId, tabTitle, sectionTitle, brandName);
                    const tier = this.getEffectiveTierForBrand(plan, key, this.finalPayable);
                    if (!tier) return 0;

                    if (this.selectedInstallmentMonths && tier.down_payments_map) {
                        const specificDp = tier.down_payments_map[String(this.selectedInstallmentMonths)];
                        if (specificDp !== undefined && specificDp !== '') {
                            return Number(specificDp);
                        }
                    }
                    return Number(tier.down_payment) || 0;
                },

                getEffectiveMonths(plan, serviceId, tabTitle, sectionTitle, brandName) {
                    const key = this.makeBrandKey(serviceId, tabTitle, sectionTitle, brandName);
                    const tier = this.getEffectiveTierForBrand(plan, key, this.finalPayable);
                    return tier ? tier.max_months : 0;
                },

                getEffectiveInterval(plan, serviceId, tabTitle, sectionTitle, brandName) {
                    const key = this.makeBrandKey(serviceId, tabTitle, sectionTitle, brandName);
                    const tier = this.getEffectiveTierForBrand(plan, key, this.finalPayable);
                    return tier ? tier.payment_stages : 1;
                },

                getEffectivePrice(plan, serviceId, tabTitle, sectionTitle, brandName, basePrice) {
                    return Number(basePrice || 0);
                },

                itemHasInstallmentBrands(item) {
                    return (item.brands || []).some(b => b.is_installment);
                },

                getInstallmentPlansForItem(item) {
                    const plans = new Set();
                    (item.brands || []).forEach(b => {
                        if (!b.is_installment) return;
                        this.getInstallmentPlansForBrand(item.service.id, b.tabTitle || '', b.sectionTitle || '', b.name).forEach(p => plans.add(p));
                    });
                    return Array.from(plans);
                },

                get eligibleInstallmentOptions() {
                    if (!this.useInstallment || this.installmentTypes.length === 0) {
                        return [];
                    }
                    const planInstBrands = this.getPlanInstallmentBrands();
                    if (planInstBrands.length === 0) {
                        return [];
                    }

                    const eligible = this.installmentTypes.filter(opt => {
                        const eligibleKeys = this.getEligibleBrandKeysForOption(opt);
                        if (eligibleKeys.length === 0) return false;
                        return true;
                    });

                    return eligible;
                },

                get selectedInstallmentOption() {
                    if (!this.selectedInstallmentOptionId) return null;
                    return this.installmentTypes.find(o => o.id === this.selectedInstallmentOptionId) || null;
                },

                getEligibleBrandKeysForOption(option) {
                    const planBrands = this.getPlanInstallmentBrands();
                    if (planBrands.length === 0) return [];

                    let configs = option.brand_configs || {};
                    if (typeof configs === 'string') {
                        try { configs = JSON.parse(configs); } catch (e) { configs = {}; }
                    }

                    const eligibleKeys = [];
                    const eligibleServiceIds = new Set();

                    planBrands.forEach(b => {
                        if (b.brandName === 'قیمت پایه') return;

                        let cfg = configs[b.key];
                        if (!cfg) {
                            const cleanStr = s => String(s || '').replace(/[\s_]+/g, '');
                            const parts = b.key.split('__');
                            const matchKey = Object.keys(configs).find(k => {
                                const kParts = k.split('__');
                                return cleanStr(kParts[0]) === cleanStr(parts[0]) &&
                                    cleanStr(kParts[1]) === cleanStr(parts[1]) &&
                                    cleanStr(kParts[2]) === cleanStr(parts[2]) &&
                                    cleanStr(kParts[3]) === cleanStr(parts[3]);
                            });
                            if (matchKey) cfg = configs[matchKey];
                        }

                        const effectiveTier = this.getEffectiveTierForBrand(option, b.key, this.finalPayable);
                        const isActive = cfg !== undefined ? cfg.active : true;

                        if (isActive && effectiveTier !== null) {
                            eligibleKeys.push(b.key);
                            eligibleServiceIds.add(b.serviceId);
                        }
                    });

                    planBrands.forEach(b => {
                        if (b.brandName === 'قیمت پایه' && eligibleServiceIds.has(b.serviceId)) {
                            if (!eligibleKeys.includes(b.key)) {
                                eligibleKeys.push(b.key);
                            }
                        }
                    });

                    return eligibleKeys;
                },
                parseBrandKey(key) {
                    const parts = key.split('__');
                    return { serviceId: parts[0] || '', tabTitle: parts[1] || '', sectionTitle: parts[2] || '', brandName: parts[3] || '' };
                },

                getBrandNameFromKey(key) { return this.parseBrandKey(key).brandName; },

                getBrandServiceFromKey(key) {
                    const { serviceId, tabTitle, sectionTitle } = this.parseBrandKey(key);
                    const svc = this.services.find(s => String(s.id) === String(serviceId));
                    return [svc?.name, tabTitle, sectionTitle].filter(Boolean).join(' › ');
                },

                get discountRatio() {
                    return this.subtotal > 0 ? (this.finalPayable / this.subtotal) : 1;
                },

                get installmentBrandBreakdown() {
                    if (!this.selectedInstallmentOption) return [];
                    const opt = this.selectedInstallmentOption;
                    const planBrands = this.getPlanInstallmentBrands();
                    if (planBrands.length === 0) return [];

                    const eligibleKeys = new Set(this.getEligibleBrandKeysForOption(opt));
                    const resultMap = {};
                    const selectedMonths = this.effectiveMonths;

                    if (eligibleKeys.size > 0) {
                        planBrands.filter(b => eligibleKeys.has(b.key)).forEach(b => {
                            const rawPrice = this.getEffectivePrice(opt, b.serviceId, b.tabTitle, b.sectionTitle, b.brandName, b.price) * b.quantity;
                            const totalPrice = rawPrice * this.discountRatio;
                            if (!resultMap[b.brandName]) {
                                const tier = this.getEffectiveTierForBrand(opt, b.key, this.finalPayable);
                                const downPct = tier && tier.down_payments_map && tier.down_payments_map[String(selectedMonths)] !== undefined
                                    ? Number(tier.down_payments_map[String(selectedMonths)]) : (tier ? Number(tier.down_payment) || 0 : 0);
                                const feePct = tier && tier.fees_map && tier.fees_map[String(selectedMonths)] !== undefined
                                    ? Number(tier.fees_map[String(selectedMonths)]) : 0;

                                const annualFeePct = tier ? Number(tier.annual_fee_percent) || 0 : 0;
                                const interval = tier ? tier.payment_stages : 1;
                                const installments = interval > 0 ? Math.ceil(selectedMonths / interval) : 0;

                                resultMap[b.brandName] = {
                                    brandName: b.brandName, price: 0, qty: 0,
                                    down_payment: downPct, fee: feePct, annual_fee: annualFeePct,
                                    interval: interval, installments: installments,
                                    calculation_mode: tier?.calculation_mode || opt.default_tier_config?.calculation_mode || opt.calculation_mode || 'default',
                                    custom_formula: tier?.custom_formula || opt.default_tier_config?.custom_formula || opt.custom_formula || ''
                                };
                            }
                            resultMap[b.brandName].price += totalPrice;
                            resultMap[b.brandName].qty += b.quantity;
                        });
                        return Object.values(resultMap);
                    }
                    return [];
                },
                get installmentTotalAmount() {
                    if (!this.selectedInstallmentOption) return this.finalPayable;
                    const breakdown = this.installmentBrandBreakdown;
                    const raw = breakdown.length === 0 ? 0 : breakdown.reduce((s, r) => s + (r.price || 0), 0);
                    return this.roundAmount(raw);
                },

                get effectiveDownPaymentPct() {
                    if (!this.selectedInstallmentOption) return 0;
                    const bd = this.installmentBrandBreakdown;
                    if (bd.length === 0) return 0;
                    if (bd.length === 1) return bd[0].down_payment;
                    const totalPrice = bd.reduce((s, r) => s + r.price, 0);
                    return totalPrice === 0 ? 0 : Math.round(bd.reduce((s, r) => s + r.down_payment * r.price, 0) / totalPrice);
                },

                get effectiveFeePct() {
                    if (!this.selectedInstallmentOption) return 0;
                    const bd = this.installmentBrandBreakdown;
                    if (bd.length === 0) return 0;
                    const totalPrice = bd.reduce((s, r) => s + r.price, 0);
                    return totalPrice === 0 ? 0 : Math.round(bd.reduce((s, r) => s + r.fee * r.price, 0) / totalPrice);
                },
                get annualFeePct() {
                    if (!this.selectedInstallmentOption) return 0;
                    const bd = this.installmentBrandBreakdown;
                    if (bd.length === 0) return 0;
                    const totalPrice = bd.reduce((s, r) => s + r.price, 0);
                    return totalPrice === 0 ? 0 : Math.round(bd.reduce((s, r) => s + r.annual_fee * r.price, 0) / totalPrice);
                },

                get effectiveMonths() {
                    return this.selectedInstallmentMonths || (this.availableInstallmentMonths.length > 0 ? this.availableInstallmentMonths[this.availableInstallmentMonths.length - 1] : 0);
                },

                get effectiveInterval() {
                    if (!this.selectedInstallmentOption) return 1;
                    const bd = this.installmentBrandBreakdown;
                    return bd.length === 0 ? 1 : Math.max(...bd.map(r => r.interval || 1));
                },

                // فاصله واقعی بین چک‌ها (به ماه) که مستقیماً از روی تاریخ چک‌های واقعاً تولید/ثبت‌شده محاسبه می‌شود.
                // این مقدار را عمداً از این تاریخ‌ها می‌گیریم (نه از numberOfCheques/effectiveMonths) چون آن دو
                // متغیر reactive هستند و ممکن است بین لحظه تولید چک‌ها و لحظه ذخیره، توسط watcherها مقداردهی مجدد شوند؛
                // در حالی که آرایه generatedCheques خودش حقیقت واقعی چیزی است که نمایش داده و ذخیره می‌شود.
                get realIntervalMonths() {
                    const autoCheques = (this.generatedCheques || []).filter(c => !c.isManual && c.date);
                    if (autoCheques.length >= 2) {
                        const toAbsMonth = (dateStr) => {
                            const p = String(dateStr).split('/').map(Number);
                            if (p.length < 2 || p.some(isNaN)) return null;
                            return p[0] * 12 + p[1];
                        };
                        const first = toAbsMonth(autoCheques[0].date);
                        const last = toAbsMonth(autoCheques[autoCheques.length - 1].date);
                        if (first !== null && last !== null && autoCheques.length > 1) {
                            const span = last - first;
                            const computed = Math.round(span / (autoCheques.length - 1));
                            if (computed > 0) return computed;
                        }
                    }
                    if (this.chequeIntervalMonths > 0) {
                        return this.chequeIntervalMonths;
                    }
                    // اگر هنوز چکی تولید نشده (مثلاً پیش از تولید، برای پیش‌نمایش فرمول)، از مدت کل ÷ تعداد چک استفاده می‌کنیم.
                    if (this.numberOfCheques > 0) {
                        const months = this.effectiveMonths || this.numberOfCheques;
                        return Math.max(1, Math.round(months / this.numberOfCheques));
                    }
                    return this.effectiveInterval || 1;
                },

                get installmentIntervalMonths() {
                    return this.realIntervalMonths;
                },

                get installmentsCount() {
                    if (!this.selectedInstallmentOption) return 0;
                    const bd = this.installmentBrandBreakdown;
                    return bd.length === 0 ? 0 : Math.max(...bd.map(r => r.installments || 0));
                },

                get installmentFeeValue() {
                    if (!this.selectedInstallmentOption) return 0;
                    const bd = this.installmentBrandBreakdown;
                    if (bd.length === 0) return 0;

                    const months = this.effectiveMonths || 1;
                    const isAnnualActive = months >= 12;
                    const years = months / 12;
                    const chequesCount = this.numberOfCheques || this.installmentsCount || 1;

                    const rawFee = bd.reduce((s, r) => {
                        const remainingPrincipal = r.price - (r.price * (r.down_payment / 100));

                        if (r.calculation_mode === 'flat_rate') {
                            const feeRate = r.annual_fee > 0 ? r.annual_fee : (r.fee || 0);
                            return s + (remainingPrincipal * (feeRate / 100));
                        } else if (r.calculation_mode === 'custom' && r.custom_formula) {
                            const feeRate = r.annual_fee > 0 ? r.annual_fee : (r.fee || 0);
                            const evaluatedMonthly = this.evaluateCustomFormula(r.custom_formula, {
                                remaining: remainingPrincipal,
                                fee_percent: feeRate,
                                months: months,
                                installments: chequesCount
                            });
                            if (evaluatedMonthly !== null) {
                                const totalWithFee = evaluatedMonthly * chequesCount;
                                return s + Math.max(0, totalWithFee - remainingPrincipal);
                            }
                        }

                        if (isAnnualActive && r.annual_fee > 0) {
                            return s + (remainingPrincipal * (r.annual_fee / 100) * years);
                        }
                        else if (!isAnnualActive) {
                            return s + (remainingPrincipal * (r.fee / 100));
                        }
                        return s;
                    }, 0);

                    return this.roundAmount(rawFee);
                },
                get downPaymentAmount() {
                    if (!this.selectedInstallmentOption) return 0;
                    const bd = this.installmentBrandBreakdown;
                    if (bd.length === 0) return 0;
                    const raw = bd.reduce((s, r) => s + (r.price * r.down_payment / 100), 0);
                    return this.roundAmount(raw);
                },

                get monthlyPaymentAmount() {
                    if (!this.selectedInstallmentOption || this.numberOfCheques <= 0) return 0;
                    const remaining = Math.max(0, this.targetChequesTotal);
                    let rounded = this.roundAmount(remaining / this.numberOfCheques);

                    const chequeCountForBase = Math.max(0, this.numberOfCheques - 1);
                    const factor = Number(this.settings.rounding_factor) || 0;
                    if (chequeCountForBase > 0 && (rounded * chequeCountForBase) >= remaining) {
                        if (factor > 0) {
                            rounded = Math.max(factor, rounded - factor);
                            if ((rounded * chequeCountForBase) >= remaining) {
                                rounded = Math.max(0, Math.floor(remaining / this.numberOfCheques));
                            }
                        } else {
                            rounded = Math.max(0, Math.floor(remaining / this.numberOfCheques));
                        }
                    }

                    return Math.max(0, rounded);
                },

                get targetChequesTotal() {
                    if (!this.useInstallment || !this.selectedInstallmentOption) return 0;
                    const baseTotal = this.installmentTotalAmount - this.downPaymentAmount + this.installmentFeeValue;
                    return Math.max(0, this.roundAmount(baseTotal));
                },

                get totalChequesAmount() {
                    return this.generatedCheques.reduce((sum, c) => sum + Number(c.amount || 0), 0);
                },
                onManualChequeAmountInput(event) {
                    const raw = event.target.value.replace(/[^\d]/g, '');
                    this.manualChequeAmount = raw ? Number(raw) : 0;
                    this.manualChequeAmountDisplay = raw ? Number(raw).toLocaleString('en-US') : '';
                },
                onDiscountAmountInput(event) {
                    const raw = event.target.value.replace(/[^\d]/g, '');
                    this.discountAmount = raw ? Number(raw) : 0;
                    this.discountAmountDisplay = raw ? Number(raw).toLocaleString('en-US') : '';
                },
                addManualCheque() {
                    if (!this.manualChequeNumber || !this.manualChequeAmount || !this.manualChequeDate) {
                        showToast('لطفاً شماره، مبلغ و تاریخ چک دستی را وارد کنید', 'error');
                        return;
                    }

                    const newAmount = Number(this.manualChequeAmount);

                    if (this.settings.min_cheque_amount > 0 && newAmount < this.settings.min_cheque_amount) {
                        showToast(`حداقل مبلغ مجاز برای هر برگ چک، ${this.formatPrice(this.settings.min_cheque_amount)} ${this.currencyLabel} است`, 'error', 5000);
                        return;
                    }

                    const newTotal = this.totalChequesAmount + newAmount;

                    if (newTotal > this.targetChequesTotal) {
                        const remaining = this.targetChequesTotal - this.totalChequesAmount;
                        showToast(`مبلغ این چک از مانده باقی‌مانده بیشتر است! حداکثر مبلغ مجاز: ${this.formatPrice(remaining)} ${this.currencyLabel}`, 'error', 5000);
                        return;
                    }

                    this.generatedCheques.push({
                        id: Date.now() + Math.random(),
                        number: this.manualChequeNumber,
                        total: '-',
                        amount: newAmount,
                        date: this.manualChequeDate,
                        display_date: this.toFaDigits(this.manualChequeDate),
                        bankName: this.manualChequeBankName || '',
                        isManual: true
                    });

                    this.resetManualChequeForm();
                    this.showManualChequeForm = false;

                    const remainingAfter = this.targetChequesTotal - this.totalChequesAmount;
                    if (remainingAfter > 1) {
                        showToast(`چک ثبت شد. برای تسویه کامل، ${this.formatPrice(remainingAfter)} ${this.currencyLabel} دیگر نیاز است`, 'info', 4000);
                    } else {
                        showToast('چک دستی اضافه شد و مبلغ اقساط تسویه شد', 'success');
                    }
                },

                resetManualChequeForm() {
                    this.manualChequeNumber = '';
                    this.manualChequeAmount = 0;
                    this.manualChequeAmountDisplay = '';
                    this.manualChequeBankName = '';
                    this.manualChequeDate = '';
                    this.editingManualChequeIndex = null;
                },

                editManualCheque(index) {
                    const cheque = this.generatedCheques[index];
                    if (!cheque || !cheque.isManual) return;
                    this.editingManualChequeIndex = index;
                    this.manualChequeNumber = cheque.number || '';
                    this.manualChequeAmount = Number(cheque.amount) || 0;
                    this.manualChequeAmountDisplay = this.manualChequeAmount ? this.manualChequeAmount.toLocaleString('en-US') : '';
                    this.manualChequeBankName = cheque.bankName || '';
                    this.manualChequeDate = cheque.date || '';
                    this.showManualChequeForm = true;
                },

                saveManualChequeEdit() {
                    if (this.editingManualChequeIndex === null) return;
                    if (!this.manualChequeNumber || !this.manualChequeAmount || !this.manualChequeDate) {
                        showToast('لطفاً شماره، مبلغ و تاریخ چک دستی را وارد کنید', 'error');
                        return;
                    }

                    const oldAmount = Number(this.generatedCheques[this.editingManualChequeIndex].amount || 0);
                    const newAmount = Number(this.manualChequeAmount);

                    if (this.settings.min_cheque_amount > 0 && newAmount < this.settings.min_cheque_amount) {
                        showToast(`حداقل مبلغ مجاز برای هر برگ چک، ${this.formatPrice(this.settings.min_cheque_amount)} ${this.currencyLabel} است`, 'error', 5000);
                        return;
                    }

                    const currentTotalWithoutOld = this.totalChequesAmount - oldAmount;
                    const newTotal = currentTotalWithoutOld + newAmount;

                    if (newTotal > this.targetChequesTotal) {
                        const remaining = this.targetChequesTotal - currentTotalWithoutOld;
                        showToast(`مبلغ این چک از مانده باقی‌مانده بیشتر است! حداکثر مبلغ مجاز: ${this.formatPrice(remaining)} ${this.currencyLabel}`, 'error', 5000);
                        return;
                    }

                    const cheque = this.generatedCheques[this.editingManualChequeIndex];
                    cheque.number = this.manualChequeNumber;
                    cheque.amount = newAmount;
                    cheque.bankName = this.manualChequeBankName || '';
                    cheque.date = this.manualChequeDate;
                    cheque.display_date = this.toFaDigits(this.manualChequeDate);
                    this.generatedCheques = [...this.generatedCheques];

                    this.resetManualChequeForm();
                    this.showManualChequeForm = false;

                    const remainingAfter = this.targetChequesTotal - this.totalChequesAmount;
                    if (remainingAfter > 1) {
                        showToast(`چک ویرایش شد. برای تسویه کامل، ${this.formatPrice(remainingAfter)} ${this.currencyLabel} دیگر نیاز است`, 'info', 4000);
                    } else {
                        showToast('چک ویرایش شد و مبلغ اقساط تسویه شد', 'success');
                    }
                },

                removeCheque(index) {
                    this.generatedCheques.splice(index, 1);
                    if (this.editingManualChequeIndex === index) {
                        this.resetManualChequeForm();
                        this.showManualChequeForm = false;
                    }
                },

                clearAllCheques() {
                    if (this.generatedCheques.length === 0) return;
                    if (!confirm('آیا از حذف تمام چک‌ها اطمینان دارید؟')) return;
                    this.generatedCheques = [];
                    showToast('تمام چک‌ها حذف شدند', 'success');
                },

                get allCartBrands() {
                    const cart = [];
                    this.planItems.forEach(item => {
                        const itemBasePrice = Number(item.base_price) || 0;
                        if (item.brands && item.brands.length > 0) {
                            item.brands.forEach(b => {
                                cart.push({
                                    serviceId: item.service.id, serviceName: item.service.name,
                                    tabTitle: b.tabTitle || '', sectionTitle: b.sectionTitle || '', brandName: b.name,
                                    price: (Number(b.price) || 0) * item.quantity, qty: item.quantity, is_installment: !!b.is_installment
                                });
                            });
                            if (itemBasePrice > 0) {
                                cart.push({
                                    serviceId: item.service.id, serviceName: item.service.name,
                                    tabTitle: '', sectionTitle: '', brandName: 'قیمت پایه',
                                    price: itemBasePrice, qty: 1, is_installment: false
                                });
                            }
                        } else {
                            cart.push({
                                serviceId: item.service.id, serviceName: item.service.name,
                                tabTitle: '', sectionTitle: '', brandName: 'سرویس پایه',
                                price: (Number(item.price) || 0) * item.quantity, qty: item.quantity, is_installment: false
                            });
                        }
                    });
                    return cart;
                },

                get selectedPlanCoveredKeys() {
                    if (!this.selectedInstallmentOption) return new Set();
                    return new Set(this.getEligibleBrandKeysForOption(this.selectedInstallmentOption));
                },

                get mixedPaymentBreakdown() {
                    if (!this.useInstallment || !this.selectedInstallmentOption) return { covered: [], uncovered: [] };
                    const coveredMap = {}, uncoveredMap = {};

                    // Quick lookup: brand name -> fee/down-payment info from installmentBrandBreakdown
                    const feeInfoByBrand = {};
                    this.installmentBrandBreakdown.forEach(r => {
                        feeInfoByBrand[r.brandName] = {
                            downPayment: r.down_payment || 0,
                            feePercent: r.fee || 0,
                            interval: r.interval || 1,
                            installments: r.installments || 0,
                        };
                    });

                    this.planItems.forEach(item => {
                        let itemHasCoveredBrand = false;
                        const itemCoveredBrands = [], itemUncoveredBrands = [];

                        (item.brands || []).forEach(b => {
                            const key = this.makeBrandKey(item.service.id, b.tabTitle || '', b.sectionTitle || '', b.name, b.brand_uuid);
                            const isCovered = this.selectedPlanCoveredKeys.has(key);
                            const totalPrice = (Number(b.price) || 0) * item.quantity * this.discountRatio;
                            if (isCovered) {
                                itemHasCoveredBrand = true;
                                itemCoveredBrands.push({ brandName: b.name, price: totalPrice });
                            } else {
                                itemUncoveredBrands.push({ brandName: b.name, price: totalPrice });
                            }
                        });

                        const itemBasePrice = (Number(item.base_price) || 0) * this.discountRatio;

                        if (itemBasePrice > 0) {
                            if (itemHasCoveredBrand) itemCoveredBrands.push({ brandName: 'قیمت پایه', price: itemBasePrice });
                            else itemUncoveredBrands.push({ brandName: 'قیمت پایه', price: itemBasePrice });
                        } else if (!item.brands || item.brands.length === 0) {
                            const totalPrice = (Number(item.price) || 0) * item.quantity * this.discountRatio;
                            if (totalPrice > 0) itemUncoveredBrands.push({ brandName: item.service.name, price: totalPrice });
                        }

                        itemCoveredBrands.forEach(b => {
                            if (!coveredMap[b.brandName]) {
                                const feeInfo = feeInfoByBrand[b.brandName] || { downPayment: 0, feePercent: 0, interval: 1, installments: 0 };
                                coveredMap[b.brandName] = {
                                    brandName: b.brandName,
                                    price: 0,
                                    downPaymentPercent: feeInfo.downPayment,
                                    feePercent: feeInfo.feePercent,
                                    feeValue: 0,
                                    intervalMonths: feeInfo.interval,
                                    installmentsCount: feeInfo.installments,
                                };
                            }
                            coveredMap[b.brandName].price += b.price;
                            const remPrincipal = coveredMap[b.brandName].price - (coveredMap[b.brandName].price * (coveredMap[b.brandName].downPaymentPercent / 100));
                            coveredMap[b.brandName].feeValue = Math.round(remPrincipal * (coveredMap[b.brandName].feePercent / 100));
                        });
                        itemUncoveredBrands.forEach(b => {
                            if (!uncoveredMap[b.brandName]) uncoveredMap[b.brandName] = { brandName: b.brandName, price: 0 };
                            uncoveredMap[b.brandName].price += b.price;
                        });
                    });

                    return { covered: Object.values(coveredMap), uncovered: Object.values(uncoveredMap) };
                },
                get uncoveredTotal() {
                    return this.mixedPaymentBreakdown.uncovered.reduce((s, b) => s + b.price, 0);
                },
                get totalCashToPayNow() {
                    if (!this.useInstallment || !this.selectedInstallmentOption) return this.finalPayable;
                    return this.downPaymentAmount + this.uncoveredTotal;
                },

                get currencyLabel() { return this.settings.currency === 'IRR' ? 'ریال' : 'تومان'; },

                get subtotal() {
                    return this.planItems.reduce((s, i) => {
                        return s + (i.price * i.quantity) + (i.base_price || 0);
                    }, 0);
                },
                get discountValue() {
                    const d = Number(this.discountAmount) || 0;
                    if (this.discountType === 'percent') return Math.min(this.subtotal, this.subtotal * d / 100);
                    return Math.min(this.subtotal, d);
                },

                get total() { return Math.max(0, this.subtotal - this.discountValue); },

                get taxValue() {
                    if (!this.settings.cure.auto_tax) return 0;
                    if (this.settings.tax_type === 'PERCENT') return this.total * (this.settings.tax_amount / 100);
                    return this.settings.tax_amount;
                },

                get totalWithTax() { return this.total + this.taxValue; },
                get totalPrice() { return this.subtotal; },
                get finalPayable() { return this.totalWithTax; },

                // ── توابع کمکی تقویم جلالی ──
                toFa(n) {
                    return new Intl.NumberFormat('fa-IR').format(n);
                },

                toFaDigits(n) {
                    return String(n).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
                },

                toEnglishDigits(str) {
                    if (str === null || str === undefined) return '';
                    return String(str)
                        .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
                        .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
                },

                gregorianToJalali(gy, gm, gd) {
                    const g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
                    const gy2 = (gm > 2) ? (gy + 1) : gy;
                    let days = 355666 + (365 * gy) + Math.floor((gy2 + 3) / 4) - Math.floor((gy2 + 99) / 100) + Math.floor((gy2 + 399) / 400) + gd + g_d_m[gm - 1];
                    let jy = -1595 + (33 * Math.floor(days / 12053));
                    days %= 12053;
                    jy += 4 * Math.floor(days / 1461);
                    days %= 1461;
                    if (days > 365) {
                        jy += Math.floor((days - 1) / 365);
                        days = (days - 1) % 365;
                    }
                    let jm, jd;
                    if (days < 186) {
                        jm = 1 + Math.floor(days / 31);
                        jd = 1 + (days % 31);
                    } else {
                        jm = 7 + Math.floor((days - 186) / 30);
                        jd = 1 + ((days - 186) % 30);
                    }
                    return { jy, jm, jd };
                },

                jalaliToGregorian(jy, jm, jd) {
                    jy = Number(jy); jm = Number(jm); jd = Number(jd);
                    let gy = (jy <= 979) ? 621 : 1600;
                    jy -= (jy <= 979) ? 0 : 979;
                    let days = (365 * jy) + (Math.floor(jy / 33) * 8) + Math.floor(((jy % 33) + 3) / 4) + 78 + jd + ((jm < 7) ? (jm - 1) * 31 : ((jm - 7) * 30) + 186);
                    gy += 400 * Math.floor(days / 146097);
                    days %= 146097;
                    if (days > 36524) {
                        gy += 100 * Math.floor(--days / 36524);
                        days %= 36524;
                        if (days >= 365) days++;
                    }
                    gy += 4 * Math.floor(days / 1461);
                    days %= 1461;
                    if (days > 365) {
                        gy += Math.floor((days - 1) / 365);
                        days = (days - 1) % 365;
                    }
                    let gd = days + 1;
                    let sal_a = [0, 31, ((gy % 4 === 0 && gy % 100 !== 0) || (gy % 400 === 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
                    let gm;
                    for (gm = 0; gm < 13 && gd > sal_a[gm]; gm++) gd -= sal_a[gm];
                    return new Date(gy, gm, gd);
                },

                getJalaliWeekday(jy, jm, jd) {
                    const date = this.jalaliToGregorian(jy, jm, jd);
                    let day = date.getDay(); // 0=Sunday, 6=Saturday
                    return (day + 1) % 7; // تبدیل به شنبه=0
                },

                getJalaliDaysInMonth(year, month) {
                    if (month <= 6) return 31;
                    if (month <= 11) return 30;
                    const breaks = [1, 5, 9, 13, 17, 22, 26, 30];
                    const y = year % 33;
                    return breaks.includes(y) ? 30 : 29;
                },

                buildInstCalendar() {
                    if (!this.instCalYear || !this.instCalMonth) return;
                    const maxDays = this.getJalaliDaysInMonth(this.instCalYear, this.instCalMonth);
                    const firstWeekday = this.getJalaliWeekday(this.instCalYear, this.instCalMonth, 1);

                    this.instCalDays = [];
                    for (let i = 0; i < firstWeekday; i++) {
                        this.instCalDays.push({ empty: true });
                    }

                    const allowedDays = Array.isArray(this.dueDays) ? this.dueDays.map(Number) : [];

                    const today = new Date();
                    const todayJalali = this.gregorianToJalali(today.getFullYear(), today.getMonth() + 1, today.getDate());

                    for (let d = 1; d <= maxDays; d++) {
                        let isPast = false;
                        if (this.instCalYear < todayJalali.jy) {
                            isPast = true;
                        } else if (this.instCalYear === todayJalali.jy) {
                            if (this.instCalMonth < todayJalali.jm) {
                                isPast = true;
                            } else if (this.instCalMonth === todayJalali.jm && d < todayJalali.jd) {
                                isPast = true;
                            }
                        }

                        const isDueDayValid = allowedDays.length > 0 ? allowedDays.includes(Number(d)) : true;
                        const valid = !isPast && isDueDayValid;
                        const dateStr = `${this.instCalYear}/${String(this.instCalMonth).padStart(2, '0')}/${String(d).padStart(2, '0')}`;
                        this.instCalDays.push({ day: d, valid: valid, date: dateStr, selected: this.installmentStartDate === dateStr });
                    }
                },

                initInstCalendar() {
                    if (this.installmentStartDate) {
                        const parts = this.installmentStartDate.split('/').map(Number);
                        if (parts.length === 3 && !parts.some(isNaN)) {
                            this.instCalYear = parts[0];
                            this.instCalMonth = parts[1];
                            this.buildInstCalendar();
                            return;
                        }
                    }

                    const today = new Date();
                    const currentJalali = this.gregorianToJalali(today.getFullYear(), today.getMonth() + 1, today.getDate());
                    this.instCalYear = currentJalali.jy;
                    this.instCalMonth = currentJalali.jm;
                    this.buildInstCalendar();
                },
                prevInstMonth() {
                    this.instCalMonth--;
                    if (this.instCalMonth < 1) {
                        this.instCalMonth = 12;
                        this.instCalYear--;
                    }
                    this.buildInstCalendar();
                },

                nextInstMonth() {
                    this.instCalMonth++;
                    if (this.instCalMonth > 12) {
                        this.instCalMonth = 1;
                        this.instCalYear++;
                    }
                    this.buildInstCalendar();
                },

                openInstCal() {
                    this.initInstCalendar();
                    this.showInstDateModal = true;
                },

                selectInstDate(dayObj) {
                    if (!dayObj.valid) return;
                    this.installmentStartDate = dayObj.date;
                    this.selectedDueDay = dayObj.day;
                    this.buildInstCalendar();
                    this.showInstDateModal = false;
                },
                updateManualCal() {
                    if (!this.manualChequeCalYear) return;
                    const maxDays = this.getJalaliDaysInMonth(this.manualChequeCalYear, this.manualChequeCalMonth);
                    const firstWeekday = this.getJalaliWeekday(this.manualChequeCalYear, this.manualChequeCalMonth, 1);
                    this.manualChequeCalDays = [];
                    for (let i = 0; i < firstWeekday; i++) this.manualChequeCalDays.push({ empty: true });

                    const today = new Date();
                    const todayJ = this.gregorianToJalali(today.getFullYear(), today.getMonth() + 1, today.getDate());
                    const allowedDays = Array.isArray(this.dueDays) ? this.dueDays.map(Number) : [];

                    for (let d = 1; d <= maxDays; d++) {
                        let isPast = this.manualChequeCalYear < todayJ.jy ||
                            (this.manualChequeCalYear === todayJ.jy && this.manualChequeCalMonth < todayJ.jm) ||
                            (this.manualChequeCalYear === todayJ.jy && this.manualChequeCalMonth === todayJ.jm && d < todayJ.jd);

                        const dateStr = `${this.manualChequeCalYear}/${String(this.manualChequeCalMonth).padStart(2, '0')}/${String(d).padStart(2, '0')}`;
                        this.manualChequeCalDays.push({
                            day: d,
                            valid: !isPast && (allowedDays.length === 0 || allowedDays.includes(d)),
                            date: dateStr,
                            selected: this.manualChequeDate === dateStr
                        });
                    }
                },
                openManualCal() {
                    this.showManualChequeCalendar = true;
                    if (!this.manualChequeCalYear) {
                        if (this.manualChequeDate) {
                            const p = this.manualChequeDate.split('/').map(Number);
                            this.manualChequeCalYear = p[0];
                            this.manualChequeCalMonth = p[1];
                        } else {
                            const t = new Date();
                            const j = this.gregorianToJalali(t.getFullYear(), t.getMonth()+1, t.getDate());
                            this.manualChequeCalYear = j.jy;
                            this.manualChequeCalMonth = j.jm;
                        }
                    }
                    this.updateManualCal();
                },
                changeManualMonth(dir) {
                    this.manualChequeCalMonth += dir;
                    if (this.manualChequeCalMonth > 12) { this.manualChequeCalMonth = 1; this.manualChequeCalYear++; }
                    if (this.manualChequeCalMonth < 1) { this.manualChequeCalMonth = 12; this.manualChequeCalYear--; }
                    this.updateManualCal();
                },
                pickManualDate(day) {
                    if (!day.valid) return;
                    this.manualChequeDate = day.date;
                    this.showManualChequeCalendar = false;
                },

                generateCheques() {
                    this.generatedCheques = [];
                    if (!this.useInstallment || !this.selectedInstallmentOption) {
                        showToast('ابتدا طرح اقساطی را انتخاب کنید', 'error'); return;
                    }
                    if (this.numberOfCheques <= 0) {
                        showToast('تعداد چک‌ها را مشخص کنید', 'error'); return;
                    }
                    if (!this.installmentStartDate) {
                        showToast('لطفاً تاریخ شروع اقساط را از تقویم انتخاب کنید', 'error'); return;
                    }

                    const parts = this.installmentStartDate.split('/').map(p => parseInt(p, 10));
                    if (parts.length !== 3 || parts.some(isNaN)) {
                        showToast('فرمت تاریخ شروع نامعتبر است', 'error'); return;
                    }

                    let currentYear = parts[0];
                    let currentMonth = parts[1];
                    const startDay = parts[2];
                    const bankName = this.chequeBankName || '';

                    const targetTotal = Math.max(0, this.targetChequesTotal);
                    let useBaseAmount = this.monthlyPaymentAmount;
                    const intervalMonths = this.chequeIntervalMonths || this.realIntervalMonths || 1;

                    const chequeCountForBase = Math.max(0, this.numberOfCheques - 1);
                    let sumBaseAmounts = useBaseAmount * chequeCountForBase;
                    let lastChequeAmount;

                    if (chequeCountForBase > 0 && sumBaseAmounts >= targetTotal) {
                        useBaseAmount = Math.floor(targetTotal / this.numberOfCheques);
                        sumBaseAmounts = useBaseAmount * chequeCountForBase;
                        lastChequeAmount = Math.max(0, targetTotal - sumBaseAmounts);
                    } else {
                        lastChequeAmount = Math.max(0, targetTotal - sumBaseAmounts);
                    }

                    if (this.settings.min_cheque_amount > 0) {
                        if (useBaseAmount < this.settings.min_cheque_amount || (this.numberOfCheques > 1 && lastChequeAmount < this.settings.min_cheque_amount)) {
                            showToast(`مبلغ هر برگ چک نمی‌تواند کمتر از ${this.formatPrice(this.settings.min_cheque_amount)} ${this.currencyLabel} باشد. لطفاً تعداد چک‌ها را کاهش دهید یا پیش‌پرداخت را افزایش دهید.`, 'error', 6000);
                            return;
                        }
                    }

                    for (let i = 1; i <= this.numberOfCheques; i++) {
                        if (i > 1) {
                            currentMonth += intervalMonths;
                            while (currentMonth > 12) {
                                currentMonth -= 12;
                                currentYear++;
                            }
                        }

                        let newDay = startDay;
                        const maxDaysInMonth = this.getJalaliDaysInMonth(currentYear, currentMonth);
                        if (newDay > maxDaysInMonth) newDay = maxDaysInMonth;

                        const formattedMonth = String(currentMonth).padStart(2, '0');
                        const formattedDay = String(newDay).padStart(2, '0');
                        const formattedDate = `${currentYear}/${formattedMonth}/${formattedDay}`;
                        const displayDate = `${this.toFaDigits(newDay)} ${this.jalaliMonthNames[currentMonth - 1]} ${this.toFaDigits(currentYear)}`;

                        this.generatedCheques.push({
                            id: Date.now() + i,
                            number: i,
                            total: this.numberOfCheques,
                            amount: i === this.numberOfCheques ? lastChequeAmount : useBaseAmount,
                            date: formattedDate,
                            display_date: displayDate,
                            bankName: bankName,
                            chequeNumber: ''
                        });
                    }
                    showToast(this.numberOfCheques + ' چک با موفقیت تولید شد', 'success');
                },

                async init() {
                    this.warrantyMonths = this.settings.cure.default_warranty_months || 0;
                    this.warrantyText = this.settings.cure.default_warranty_text || '';
                    if (this.dueDays.length > 0) this.selectedDueDay = this.dueDays[0];

                    if (!existingPlan) {
                        this.notes = this.settings.cure.default_notes || '';
                    } else if (existingPlan.items && existingPlan.items.length > 0) {
                        this.clientId = existingPlan.client?.id || null;
                        this.patientName = existingPlan.patient_name || '';
                        this.notes = existingPlan.notes || this.settings.cure.default_notes || '';
                        this.discountAmount = Number(existingPlan.discount_amount) || 0;
                        this.discountType = existingPlan.discount_type || 'amount';

                        this.planItems = (existingPlan.items || []).map((item, index) => {
                            const svc = this.services.find(s => String(s.id) === String(item.service_id));
                            return {
                                id: Date.now() + index + Math.random(),
                                teeth: Array.isArray(item.teeth) ? item.teeth.map(Number) : [],
                                service: { id: item.service_id, name: item.service_name },
                                brands: Array.isArray(item.brands) ? item.brands : [],
                                brandSelections: item.brand_selections || item.brandSelections || {},
                                price: Number(item.price) || 0,
                                base_price: svc ? (Number(svc.base_price) || 0) : (Number(item.base_price) || 0),
                                quantity: Number(item.quantity) || (Array.isArray(item.teeth) ? item.teeth.length : 1),
                                warranty: item.warranty || null,
                                item_uuid: item.item_uuid || null,
                            };
                        });
                        this.draftSaved = !!(existingPlan && existingPlan.id);
                        if (existingPlan.installment_option_id) {
                            this.useInstallment = true;
                            this.selectedInstallmentOptionId = existingPlan.installment_option_id;
                            this.selectedInstallmentMonths = existingPlan.installment_months || null;
                            this.numberOfCheques = existingPlan.installment_count || existingPlan.installment_months || 0;
                            if (this.selectedInstallmentMonths > 0 && this.numberOfCheques > 0) {
                                const compInt = Math.round(this.selectedInstallmentMonths / this.numberOfCheques);
                                this.chequeIntervalMonths = compInt > 0 ? compInt : 1;
                            }
                            this.installmentStartDate = existingPlan.installment_start_date || '';
                            this.generatedCheques = existingPlan.generated_cheques || [];
                            if (this.isReadOnly) {
                                this.showChequeSection = true;
                            }
                        }
                    }
                    if (!this.settings.cure.allow_discount) this.discountAmount = 0;
                    else if (this.settings.cure.discount_type !== 'both') this.discountType = this.settings.cure.discount_type;

                    this.$watch('clientId', () => { this.draftSaved = false; });
                    this.$watch('discountAmount', (val) => {
                        this.draftSaved = false;
                        const num = Number(val) || 0;
                        if (this.discountType === 'amount' && num > this.totalPrice) {
                            this.discountAmount = this.totalPrice;
                            return;
                        }
                        if (this.discountType === 'percent' && num > (this.settings?.cure?.max_discount_percent ?? 100)) {
                            this.discountAmount = this.settings?.cure?.max_discount_percent ?? 100;
                            return;
                        }
                        this.discountAmountDisplay = num ? num.toLocaleString('en-US') : '';
                    });
                    this.$watch('totalPrice', (newTotal) => {
                        if (this.discountType === 'amount' && Number(this.discountAmount) > Number(newTotal)) {
                            this.discountAmount = Number(newTotal) || 0;
                        }
                    });
                    this.$watch('discountType', (newType) => {
                        this.draftSaved = false;
                        if (newType === 'percent' && Number(this.discountAmount) > (this.settings?.cure?.max_discount_percent ?? 100)) {
                            this.discountAmount = this.settings?.cure?.max_discount_percent ?? 100;
                        } else if (newType === 'amount' && Number(this.discountAmount) > Number(this.totalPrice)) {
                            this.discountAmount = Number(this.totalPrice) || 0;
                        }
                    });
                    this.$watch('selectedService', val => { if (val) this.buildPerToothAssignments(); });
                    this.$watch('selectedInstallmentOptionId', (val) => {
                        if (this.isInitializing) return;
                        if (val) {
                            const months = this.availableInstallmentMonths;
                            this.selectedInstallmentMonths = months.length ? months[months.length - 1] : null;
                            const opt = this.selectedInstallmentOption;
                            const defInt = Number(opt?.default_tier_config?.default_interval || opt?.default_interval) || 0;
                            const validIntervals = this.availableChequeIntervals.map(i => i.interval);
                            if (defInt > 0 && validIntervals.includes(defInt)) {
                                this.chequeIntervalMonths = defInt;
                            } else {
                                this.chequeIntervalMonths = validIntervals.length ? validIntervals[0] : 1;
                            }
                            this.numberOfCheques = this.selectedInstallmentMonths > 0 ? Math.max(1, Math.round(this.selectedInstallmentMonths / this.chequeIntervalMonths)) : 0;
                        } else {
                            this.selectedInstallmentMonths = null;
                            this.chequeIntervalMonths = 1;
                            this.numberOfCheques = 0;
                        }
                        this.generatedCheques = [];
                    });
                    this.$watch('selectedInstallmentMonths', (val) => {
                        if (this.isInitializing) return;
                        const opt = this.selectedInstallmentOption;
                        const defInt = Number(opt?.default_tier_config?.default_interval || opt?.default_interval) || 0;
                        const validIntervals = this.availableChequeIntervals.map(i => i.interval);
                        if (defInt > 0 && validIntervals.includes(defInt)) {
                            this.chequeIntervalMonths = defInt;
                        } else if (!validIntervals.includes(this.chequeIntervalMonths)) {
                            this.chequeIntervalMonths = validIntervals.length ? validIntervals[0] : 1;
                        }
                        const months = Number(val) || 0;
                        this.numberOfCheques = months > 0 ? Math.max(1, Math.round(months / this.chequeIntervalMonths)) : 0;
                        this.generatedCheques = [];
                    });
                    this.$watch('numberOfCheques', () => {
                        if (this.isInitializing) return;
                        this.generatedCheques = [];
                    });
                    this.initInstCalendar();
                    this.initWorkflows();

                    window.addEventListener('client-quick-saved', async (e) => {
                        const newId = e?.detail?.clientId;
                        const newName = e?.detail?.clientName;
                        if (!newId) return;

                        this.clientSearch = '';

                        try {
                            const res = await fetch(`/user/clients/search?ids=${encodeURIComponent(newId)}`);
                            const data = await res.json();
                            if (data && data.results && data.results.length > 0) {
                                const clientData = data.results[0];
                                const formatted = {
                                    id: clientData.id,
                                    full_name: clientData.full_name,
                                    phone: clientData.phone || '',
                                    email: clientData.email || '',
                                    national_code: clientData.national_code || '',
                                    case_number: clientData.case_number || ''
                                };
                                const existingIdx = this.clients.findIndex(c => String(c.id) === String(newId));
                                if (existingIdx >= 0) {
                                    this.clients[existingIdx] = formatted;
                                } else {
                                    this.clients.unshift(formatted);
                                }
                                this.patientName = formatted.full_name;
                            } else {
                                if (!this.clients.some(c => String(c.id) === String(newId))) {
                                    this.clients.unshift({
                                        id: newId,
                                        full_name: newName || '{{ $clientLabel }} جدید',
                                        phone: '',
                                        email: '',
                                        national_code: '',
                                        case_number: ''
                                    });
                                }
                                this.patientName = newName || '';
                            }
                        } catch(err) {
                            console.error('Failed to load new client details:', err);
                            if (!this.clients.some(c => String(c.id) === String(newId))) {
                                this.clients.unshift({
                                    id: newId,
                                    full_name: newName || '{{ $clientLabel }} جدید',
                                    phone: '',
                                    email: '',
                                    national_code: '',
                                    case_number: ''
                                });
                            }
                            this.patientName = newName || '';
                        }

                        this.clientId = Number(newId) || newId;
                        this.showQuickClientModal = false;
                        this.clientDdOpen = false;

                        if (typeof showToast === 'function') {
                            showToast((this.patientName ? `«${this.patientName}»` : '{{ $clientLabel }} جدید') + ' با موفقیت ایجاد و انتخاب شد.', 'success');
                        }
                    });

                    this.$nextTick(() => { this.isInitializing = false; });
                },

                initWorkflows() {
                    if (this.existingPlan?.id) {
                        this.fetchWorkflowBindings();
                    }
                },

                fetchWorkflowBindings() {
                    fetch(`/user/booking/cure/${this.existingPlan.id}/workflow-bindings`)
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                this.workflowBindings = data.bindings || [];
                            }
                        })
                        .catch(err => console.error('Error fetching bindings:', err));
                },

                fetchWorkflows() {
                    fetch(`/user/booking/cure/${this.existingPlan.id}/workflows`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data && data.workflows) {
                            this.existingPlan.workflows = data.workflows;
                        }
                    })
                    .catch(err => console.error('Error fetching workflows:', err));
                },

                getWorkflowOptionsHtml() {
                    let html = '<option value="">-- انتخاب کنید --</option>';
                    (this.allWorkflows || []).forEach(wf => {
                        html += `<option value="${wf.id}">${wf.name}</option>`;
                    });
                    return html;
                },

                getItemOptionsHtml(allowEmpty = false) {
                    let html = allowEmpty ? '<option value="">-- کل طرح / انتخاب نشده --</option>' : '<option value="">-- انتخاب کنید --</option>';
                    (this.planItems || []).forEach(item => {
                        const teethStr = item.teeth && item.teeth.length ? ' (دندان ' + item.teeth.join('، ') + ')' : '';
                        html += `<option value="${item.item_uuid}">${item.service.name}${teethStr}</option>`;
                    });
                    return html;
                },

                openAddBindingModal(scope = 'plan', toothNum = '', itemKey = '') {
                    this.editingBinding = null;
                    this.bindingForm = {
                        workflow_id: '',
                        scope: scope,
                        item_key: itemKey,
                        tooth: toothNum,
                        trigger_statuses: [],
                        previous_status: '',
                        min_amount: '',
                        auto_trigger: true,
                        is_active: true
                    };
                    if (toothNum) {
                        this.selectedTeethForBinding = [String(toothNum)];
                    } else {
                        this.selectedTeethForBinding = [];
                    }
                    this.bindingModalOpen = true;
                },

                openEditBindingModal(binding) {
                    this.editingBinding = binding;
                    this.bindingForm = {
                        workflow_id: binding.workflow_id,
                        scope: binding.scope,
                        item_key: binding.item_key || '',
                        tooth: binding.tooth || '',
                        trigger_statuses: binding.trigger_statuses || [],
                        previous_status: binding.previous_status || '',
                        min_amount: binding.min_amount || '',
                        auto_trigger: binding.auto_trigger,
                        is_active: binding.is_active
                    };
                    if (binding.tooth) {
                        this.selectedTeethForBinding = String(binding.tooth).split(',');
                    } else {
                        this.selectedTeethForBinding = [];
                    }
                    this.bindingModalOpen = true;
                },

                saveWorkflowBinding() {
                    if (!this.bindingForm.workflow_id) {
                        showToast('لطفاً یک گردش‌کار انتخاب کنید.', 'error');
                        return;
                    }

                    if (this.bindingForm.scope === 'tooth') {
                        if (this.selectedTeethForBinding.length === 0) {
                            showToast('لطفاً حداقل یک دندان یا گزینه "همه دندان‌ها" را انتخاب کنید.', 'error');
                            return;
                        }
                        this.bindingForm.tooth = this.selectedTeethForBinding.join(',');
                    } else if (this.bindingForm.scope === 'plan') {
                        this.bindingForm.item_key = '';
                        this.bindingForm.tooth = '';
                    } else if (this.bindingForm.scope === 'item') {
                        this.bindingForm.tooth = '';
                    }

                    const selectedWorkflow = this.allWorkflows.find(w => String(w.id) === String(this.bindingForm.workflow_id));
                    const bindingData = {
                        ...this.bindingForm,
                        workflow: selectedWorkflow
                    };

                    if (!this.existingPlan) {
                        // Local storage for new plans
                        if (this.editingBinding) {
                            const idx = this.workflowBindings.findIndex(b => b.id === this.editingBinding.id);
                            if (idx !== -1) {
                                this.workflowBindings[idx] = { ...this.editingBinding, ...bindingData };
                            }
                        } else {
                            bindingData.id = 'local_' + Date.now() + Math.random();
                            this.workflowBindings.push(bindingData);
                        }
                        this.bindingModalOpen = false;
                        this.editingBinding = null;
                        showToast('اتصال با موفقیت ثبت شد (پس از ذخیره طرح درمان نهایی می‌شود)', 'success');
                        return;
                    }

                    this.isSubmittingBinding = true;
                    const url = this.editingBinding
                        ? `/user/booking/cure/${this.existingPlan.id}/workflow-bindings/${this.editingBinding.id}`
                        : `/user/booking/cure/${this.existingPlan.id}/workflow-bindings`;
                    const method = this.editingBinding ? 'PUT' : 'POST';

                    fetch(url, {
                        method: method,
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        },
                        body: JSON.stringify(this.bindingForm)
                    })
                    .then(res => res.json())
                    .then(data => {
                        this.isSubmittingBinding = false;
                        if (data.success) {
                            showToast(data.message, 'success');
                            this.bindingModalOpen = false;
                            this.fetchWorkflowBindings();
                            this.fetchWorkflows();
                        } else {
                            showToast(data.message || 'خطایی رخ داد.', 'error');
                        }
                    })
                    .catch(err => {
                        this.isSubmittingBinding = false;
                        console.error('Error saving binding:', err);
                        showToast('خطای شبکه رخ داد.', 'error');
                    });
                },

                deleteWorkflowBinding(bindingId) {
                    if (!confirm('آیا از حذف این اتصال گردش‌کار مطمئن هستید؟')) return;

                    if (!this.existingPlan) {
                        this.workflowBindings = this.workflowBindings.filter(b => b.id !== bindingId);
                        showToast('اتصال با موفقیت حذف شد', 'success');
                        return;
                    }

                    fetch(`/user/booking/cure/${this.existingPlan.id}/workflow-bindings/${bindingId}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            showToast(data.message, 'success');
                            this.fetchWorkflowBindings();
                            this.fetchWorkflows();
                        } else {
                            showToast(data.message, 'error');
                        }
                    })
                    .catch(err => {
                        console.error('Error deleting binding:', err);
                        showToast('خطای شبکه رخ داد.', 'error');
                    });
                },

                triggerWorkflowBinding(bindingId) {
                    fetch(`/user/booking/cure/${this.existingPlan.id}/workflow-bindings/${bindingId}/trigger`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            showToast(data.message, 'success');
                            this.fetchWorkflowBindings();
                            this.fetchWorkflows();
                        } else {
                            showToast(data.message, 'error');
                        }
                    })
                    .catch(err => {
                        console.error('Error triggering binding:', err);
                        showToast('خطای شبکه رخ داد.', 'error');
                    });
                },

                workflowsCountForTooth(tooth, status = null) {
                    if (!this.existingPlan || !this.existingPlan.workflows) return 0;
                    return this.existingPlan.workflows.filter(w => {
                        const toothMatch = w.tooth_context == tooth;
                        const statusMatch = !status || w.status === status;
                        return toothMatch && statusMatch;
                    }).length;
                },

                bindingsCountForTooth(tooth) {
                    return this.workflowBindings.filter(b => b.scope === 'tooth' && b.tooth == tooth).length;
                },

                toggle(id) {
                    if (this.isReadOnly) {
                        if (this.selectedToothForWorkflow === id) {
                            this.selectedToothForWorkflow = null;
                        } else {
                            this.selectedToothForWorkflow = id;
                        }
                        return;
                    }
                    if (this.selectedTeeth.includes(id)) {
                        this.selectedTeeth = this.selectedTeeth.filter(t => t !== id);
                    } else {
                        this.selectedTeeth.push(id);
                        this.selectedTeeth.sort((a, b) => a - b);
                    }
                    this.preset = 'none';
                    if (this.selectedService !== null) this.buildPerToothAssignments();
                },

                is(id) {
                    if (this.isReadOnly) {
                        if (this.selectedToothForWorkflow === id) return 'tooth-path tooth-selected-wf';

                        const hasActive = this.workflowsCountForTooth(id, 'ACTIVE') > 0;
                        const hasBinding = this.bindingsCountForTooth(id) > 0;

                        if (hasActive) return 'tooth-path tooth-active-wf';
                        if (hasBinding) return 'tooth-path tooth-bound-wf';
                        if (this.settings.cure.auto_highlight_teeth && this.planItems.some(i => i.teeth.includes(id))) return 'tooth-path tooth-in-plan';
                        return 'tooth-path tooth-unselected';
                    }
                    if (this.highlightedItemId !== null) {
                        const highlightedItem = this.planItems.find(i => i.id === this.highlightedItemId);
                        return highlightedItem?.teeth?.includes(id) ? 'tooth-path tooth-highlighted' : 'tooth-path tooth-unselected';
                    }
                    if (this.selectedTeeth.includes(id)) return 'tooth-path tooth-selected';
                    if (this.settings.cure.auto_highlight_teeth && this.planItems.some(i => i.id !== this.editingItemId && i.teeth.includes(id))) return 'tooth-path tooth-in-plan';
                    return 'tooth-path tooth-unselected';
                },

                selectJaw(type) {
                    if (this.isReadOnly) return;
                    if (this.preset === type) { this.resetTeeth(); return; }
                    this.preset = type;
                    this.selectedTeeth = type === 'upper' ? [...this.upperJawIds] : [...this.lowerJawIds];
                    if (this.selectedService !== null) this.buildPerToothAssignments();
                },

                selectAllTeeth() {
                    if (this.isReadOnly) return;
                    if (this.preset === 'all') { this.resetTeeth(); return; }
                    this.preset = 'all';
                    this.selectedTeeth = [...this.upperJawIds, ...this.lowerJawIds];
                    if (this.selectedService !== null) this.buildPerToothAssignments();
                },

                resetTeeth() {
                    if (this.isReadOnly) return;
                    this.selectedTeeth = [];
                    this.preset = 'none';
                    if (this.selectedService !== null) this.buildPerToothAssignments();
                },

                toggleHighlightItem(itemId) {
                    if (this.highlightedItemId === itemId) {
                        this.highlightedItemId = null;
                        this.selectedTeeth = [];
                    } else {
                        const item = this.planItems.find(i => i.id === itemId);
                        if (item && item.teeth?.length) {
                            this.highlightedItemId = itemId;
                            this.selectedTeeth = [...item.teeth];
                            showToast('دندان‌های این آیتم برجسته شدند', 'info');
                        }
                    }
                },

                getToothLabel(id) {
                    const system = this.settings.cure.tooth_numbering_system;
                    const palmerMap = {1:{num:7,pos:'UR'},2:{num:6,pos:'UR'},3:{num:5,pos:'UR'},4:{num:4,pos:'UR'},5:{num:3,pos:'UR'},6:{num:2,pos:'UR'},7:{num:1,pos:'UR'},8:{num:1,pos:'UL'},9:{num:2,pos:'UL'},10:{num:3,pos:'UL'},11:{num:4,pos:'UL'},12:{num:5,pos:'UL'},13:{num:6,pos:'UL'},14:{num:7,pos:'UL'},15:{num:7,pos:'LR'},16:{num:6,pos:'LR'},17:{num:5,pos:'LR'},18:{num:4,pos:'LR'},19:{num:3,pos:'LR'},20:{num:2,pos:'LR'},21:{num:1,pos:'LR'},22:{num:1,pos:'LL'},23:{num:2,pos:'LL'},24:{num:3,pos:'LL'},25:{num:4,pos:'LL'},26:{num:5,pos:'LL'},27:{num:6,pos:'LL'},28:{num:7,pos:'LL'}};
                    const fdiMap = {1:{num:17,pos:'UR'},2:{num:16,pos:'UR'},3:{num:15,pos:'UR'},4:{num:14,pos:'UR'},5:{num:13,pos:'UR'},6:{num:12,pos:'UR'},7:{num:11,pos:'UR'},8:{num:21,pos:'UL'},9:{num:22,pos:'UL'},10:{num:23,pos:'UL'},11:{num:24,pos:'UL'},12:{num:25,pos:'UL'},13:{num:26,pos:'UL'},14:{num:27,pos:'UL'},15:{num:47,pos:'LR'},16:{num:46,pos:'LR'},17:{num:45,pos:'LR'},18:{num:44,pos:'LR'},19:{num:43,pos:'LR'},20:{num:42,pos:'LR'},21:{num:41,pos:'LR'},22:{num:31,pos:'LL'},23:{num:32,pos:'LL'},24:{num:33,pos:'LL'},25:{num:34,pos:'LL'},26:{num:35,pos:'LL'},27:{num:36,pos:'LL'},28:{num:37,pos:'LL'}};
                    return (system === 'fdi' ? fdiMap : palmerMap)[id] ?? { num: id, pos: 'UR' };
                },

                getQuadrantClasses(id) {
                    switch(this.getToothLabel(id).pos) {
                        case 'UR': return '!border-l-4 !border-b-4 !border-cyan-600 dark:!border-cyan-600';
                        case 'UL': return '!border-r-4 !border-b-4 !border-cyan-600 dark:!border-cyan-600';
                        case 'LR': return '!border-l-4 !border-t-4 !border-cyan-600 dark:!border-cyan-600';
                        case 'LL': return '!border-r-4 !border-t-4 !border-cyan-600 dark:!border-cyan-600';
                        default: return '';
                    }
                },

                get groupedTeeth() {
                    const posOrder = { 'UR':1, 'UL':2, 'LR':3, 'LL':4 };
                    const sorted = [...this.selectedTeeth].sort((a,b) => posOrder[this.getToothLabel(a).pos] - posOrder[this.getToothLabel(b).pos]);
                    const groups = { 'UR':[], 'UL':[], 'LR':[], 'LL':[] };
                    sorted.forEach(t => groups[this.getToothLabel(t).pos].push(t));
                    return Object.entries(groups).filter(([,v]) => v.length > 0);
                },

                groupTeethList(teethArray) {
                    const posOrder = { 'UR':1, 'UL':2, 'LR':3, 'LL':4 };
                    const sorted = [...(teethArray || [])].map(Number).sort((a,b) => posOrder[this.getToothLabel(a).pos] - posOrder[this.getToothLabel(b).pos]);
                    const groups = { 'UR':[], 'UL':[], 'LR':[], 'LL':[] };
                    sorted.forEach(t => groups[this.getToothLabel(t).pos].push(t));
                    return Object.entries(groups).filter(([,v]) => v.length > 0);
                },

                getQuadrantTeeth(teethArray, pos) {
                    return (teethArray || [])
                        .map(Number)
                        .filter(t => this.getToothLabel(t).pos === pos)
                        .sort((a,b) => a - b);
                },

                get filteredServices() {
                    const q = this.serviceSearch.toLowerCase().trim();
                    return this.services
                        .filter(s => (!q || s.name.toLowerCase().includes(q)) && (this.filterCategory === null || (s.category_ids && s.category_ids.includes(this.filterCategory)) || s.category_id === this.filterCategory))
                        .sort((a, b) => {
                            const catOrderA = a.category_sort_order ?? 0;
                            const catOrderB = b.category_sort_order ?? 0;
                            if (catOrderA !== catOrderB) return catOrderA - catOrderB;

                            const svcOrderA = a.sort_order ?? 0;
                            const svcOrderB = b.sort_order ?? 0;
                            if (svcOrderA !== svcOrderB) return svcOrderA - svcOrderB;

                            return (a.name || '').localeCompare(b.name || '', 'fa');
                        });
                },

                serviceDragMoved: false,

                initServiceDrag(slider) {
                    if (!slider) return;
                    let isDown = false;
                    let startX = 0;
                    let scrollLeft = 0;
                    let moved = false;

                    // Mouse drag support
                    slider.addEventListener('mousedown', (e) => {
                        if (e.button !== 0) return;
                        isDown = true;
                        moved = false;
                        startX = e.pageX;
                        scrollLeft = slider.scrollLeft;
                    });

                    window.addEventListener('mousemove', (e) => {
                        if (!isDown) return;
                        const dx = e.pageX - startX;
                        if (Math.abs(dx) > 5) {
                            moved = true;
                            this.serviceDragMoved = true;
                        }
                        slider.scrollLeft = scrollLeft - dx;
                    });

                    const endMouseDrag = () => {
                        if (!isDown) return;
                        isDown = false;
                        if (moved) {
                            setTimeout(() => {
                                this.serviceDragMoved = false;
                            }, 80);
                        } else {
                            this.serviceDragMoved = false;
                        }
                    };

                    window.addEventListener('mouseup', endMouseDrag);

                    // Touch support for mobile devices
                    let touchStartX = 0;
                    let touchStartY = 0;
                    slider.addEventListener('touchstart', (e) => {
                        if (e.touches && e.touches.length > 0) {
                            touchStartX = e.touches[0].pageX;
                            touchStartY = e.touches[0].pageY;
                            moved = false;
                        }
                    }, { passive: true });

                    slider.addEventListener('touchmove', (e) => {
                        if (e.touches && e.touches.length > 0) {
                            const dx = e.touches[0].pageX - touchStartX;
                            const dy = e.touches[0].pageY - touchStartY;
                            if (Math.abs(dx) > 8) {
                                moved = true;
                                this.serviceDragMoved = true;
                            }
                        }
                    }, { passive: true });

                    slider.addEventListener('touchend', () => {
                        if (moved) {
                            setTimeout(() => {
                                this.serviceDragMoved = false;
                            }, 100);
                        } else {
                            this.serviceDragMoved = false;
                        }
                    }, { passive: true });

                    this.$nextTick(() => {
                        slider.scrollLeft = 0;
                    });
                },

                setCategoryFilter(catId) {
                    this.filterCategory = catId;
                    this.$nextTick(() => {
                        if (this.$refs.serviceSlider) {
                            this.$refs.serviceSlider.scrollLeft = 0;
                        }
                    });
                },

                scrollServices(direction) {
                    if (!this.$refs.serviceSlider) return;
                    const amount = direction === 'left' ? -280 : 280;
                    this.$refs.serviceSlider.scrollBy({ left: amount, behavior: 'smooth' });
                },

                filteredClients(search = '') {
                    const q = search.toLowerCase().trim();
                    if (!q) return this.clients;
                    return this.clients.filter(c => 
                        (c.full_name && c.full_name.toLowerCase().includes(q)) || 
                        (c.phone && c.phone.includes(q)) || 
                        (c.email && c.email.toLowerCase().includes(q)) ||
                        (c.national_code && String(c.national_code).includes(q)) ||
                        (c.case_number && String(c.case_number).includes(q))
                    );
                },

                searchClientsBackend(query) {
                    const q = query.trim();
                    if (q.length < 2) {
                        return;
                    }
                    this.clientSearchLoading = true;
                    fetch(`/user/clients/search?q=${encodeURIComponent(q)}`)
                        .then(res => res.json())
                        .then(data => {
                            if (data && data.results) {
                                const current = this.clients.find(c => c.id === this.clientId);
                                const newClients = data.results.map(c => ({
                                    id: c.id,
                                    full_name: c.full_name,
                                    phone: c.phone,
                                    email: c.email,
                                    national_code: c.national_code,
                                    case_number: c.case_number
                                }));
                                if (current && !newClients.some(c => c.id === current.id)) {
                                    newClients.push(current);
                                }
                                this.clients = newClients;
                            }
                        })
                        .catch(err => console.error(err))
                        .finally(() => {
                            this.clientSearchLoading = false;
                        });
                },

                selectService(service) {
                    if (this.isReadOnly) return;
                    if (this.serviceDragMoved) return;
                    if (this.selectedService && this.selectedService.id === service.id) { this.cancelAssignment(); return; }
                    this.selectedService = service;
                    this.perToothAssignments = [];
                    this.batchBrandSelections = {};
                    if (this.selectedTeeth.length > 0) {
                        this.buildPerToothAssignments();
                    }
                },

                cancelAssignment() {
                    this.selectedService = null;
                    this.perToothAssignments = [];
                    this.batchBrandSelections = {};
                    this.batchManualPrice = 0;
                    this.editingItemId = null;
                },

                get servicePlanCounts() {
                    const counts = {};
                    this.planItems.forEach(item => { counts[item.service.id] = (counts[item.service.id] || 0) + 1; });
                    return counts;
                },

                get hasDentalChartPricing() {
                    return (this.selectedService?.custom_prices?.tabs ?? []).some(t =>
                        (t.sections ?? []).some(s => s.type === 'براساس نقشه دندانی')
                    );
                },

                get dentalChartPricingItems() {
                    const items = [];
                    (this.selectedService?.custom_prices?.tabs ?? []).forEach((tab, tIdx) => {
                        (tab.sections ?? []).forEach((section, sIdx) => {
                            if (section.type === 'براساس نقشه دندانی') {
                                (section.brands ?? []).forEach((brand, bIdx) => {
                                    items.push({
                                        tabTitle: tab.title,
                                        sectionTitle: section.title,
                                        name: brand.name,
                                        price: Number(brand.price) || 0,
                                        teeth: Array.isArray(brand.teeth) ? brand.teeth.map(Number) : [],
                                        is_installment: !!brand.is_installment,
                                        tabIdx: tIdx,
                                        sectionIdx: sIdx,
                                        brandIdx: bIdx
                                    });
                                });
                            }
                        });
                    });
                    return items;
                },

                selectDentalGroupTeeth(brand) {
                    if (this.isReadOnly || !brand || !Array.isArray(brand.teeth) || brand.teeth.length === 0) return;
                    const brandTeeth = brand.teeth.map(Number);
                    brandTeeth.forEach(t => {
                        if (!this.selectedTeeth.includes(t)) {
                            this.selectedTeeth.push(t);
                        }
                    });
                    this.selectedTeeth.sort((a, b) => a - b);
                    this.preset = 'none';
                    this.buildPerToothAssignments();
                    showToast(`دندان‌های تعرفه «${brand.name || ''}» روی نقشه انتخاب شدند`, 'info');
                },

                buildPerToothAssignments() {
                    if (this.isReadOnly) return;
                    const basePrice = Number(this.selectedService?.base_price) || 0;
                    const existing = this.perToothAssignments.reduce((acc, a) => { acc[a.toothId] = a; return acc; }, {});

                    const hasDentalChartSections = (this.selectedService?.custom_prices?.tabs ?? []).some(t =>
                        (t.sections ?? []).some(s => s.type === 'براساس نقشه دندانی')
                    );

                    this.perToothAssignments = this.selectedTeeth.map(id => {
                        if (existing[id]) {
                            return existing[id];
                        }

                        const assignment = { toothId: id, brands: [], brandSelections: {}, price: 0, modified: false, autoMatched: false };

                        if (hasDentalChartSections) {
                            (this.selectedService?.custom_prices?.tabs ?? []).forEach((tab, tIdx) => {
                                (tab.sections ?? []).forEach((section, sIdx) => {
                                    if (section.type === 'براساس نقشه دندانی') {
                                        const key = `${tIdx}-${sIdx}`;
                                        const matchBIdx = (section.brands ?? []).findIndex(b =>
                                            Array.isArray(b.teeth) && b.teeth.map(Number).includes(Number(id))
                                        );
                                        if (matchBIdx !== -1) {
                                            assignment.brandSelections[key] = [matchBIdx];
                                            assignment.modified = true;
                                            assignment.autoMatched = true;
                                        }
                                    }
                                });
                            });
                        }

                        return assignment;
                    });

                    this.perToothAssignments.forEach((_, aIdx) => {
                        this.recalculateToothPrice(aIdx);
                    });
                },

                getToothSelectedBrandNames(aIdx, tIdx, sIdx) {
                    const a = this.perToothAssignments[aIdx];
                    const sel = (a?.brandSelections?.[`${tIdx}-${sIdx}`] || []).map(Number);
                    const section = this.selectedService?.custom_prices?.tabs?.[tIdx]?.sections?.[sIdx];
                    return sel.map(bIdx => section?.brands?.[bIdx]?.name).filter(Boolean).join('، ');
                },

                isBrandSelectedForTooth(aIdx, tabIdx, sectionIdx, brandIdx) {
                    const a = this.perToothAssignments[aIdx];
                    return (a?.brandSelections?.[`${tabIdx}-${sectionIdx}`] || []).map(Number).includes(Number(brandIdx));
                },

                getToothSelectedCountForTabAndSection(aIdx, tabIdx, sectionIdx) {
                    const a = this.perToothAssignments[aIdx];
                    return (a?.brandSelections?.[`${tabIdx}-${sectionIdx}`] || []).length;
                },

                toggleToothBrand(aIdx, tabIdx, sectionIdx, brandIdx) {
                    const a = this.perToothAssignments[aIdx];
                    if (!a.brandSelections) a.brandSelections = {};
                    const key = `${tabIdx}-${sectionIdx}`;
                    let sel = [...(a.brandSelections[key] || [])].map(Number);
                    const section = this.selectedService?.custom_prices?.tabs?.[tabIdx]?.sections?.[sectionIdx];
                    const isSingle = this.isSingleChoiceType(section?.type);

                    if (isSingle) {
                        sel = sel.includes(Number(brandIdx)) ? [] : [Number(brandIdx)];
                    } else {
                        sel = sel.includes(Number(brandIdx)) ? sel.filter(i => i !== Number(brandIdx)) : [...sel, Number(brandIdx)];
                    }

                    a.brandSelections[key] = sel;
                    this.recalculateToothPrice(aIdx);
                },

                recalculateToothPrice(aIdx) {
                    const a = this.perToothAssignments[aIdx];
                    let total = 0;
                    a.brands = [];
                    const selectedTeethCount = Math.max(1, this.selectedTeeth.length);
                    (this.selectedService?.custom_prices?.tabs ?? []).forEach((tab, tIdx) => {
                        const sections = tab.sections || [];
                        sections.forEach((section, sIdx) => {
                            const sel = ((a.brandSelections?.[`${tIdx}-${sIdx}`]) || []).map(Number);
                            const isGroup = this.isGroupPriceType(section?.type);
                            sel.forEach(bIdx => {
                                const brand = section.brands?.[bIdx];
                                if (brand) {
                                    const fullBrandPrice = Number(brand.price) || 0;
                                    const toothBrandPrice = isGroup ? (fullBrandPrice / selectedTeethCount) : fullBrandPrice;
                                    total += toothBrandPrice;
                                    a.brands.push({
                                        name: brand.name,
                                        price: toothBrandPrice,
                                        raw_price: fullBrandPrice,
                                        sectionTitle: section.title,
                                        tabTitle: tab.title,
                                        is_installment: !!brand.is_installment,
                                        is_group: isGroup,
                                        brand_uuid: brand.brand_uuid || null,
                                    });
                                }
                            });
                        });
                    });
                    a.price = total;
                    a.modified = Object.values(a.brandSelections || {}).some(arr => arr?.length > 0);
                    this.perToothAssignments = [...this.perToothAssignments];
                },

                isBrandSelectedInBatch(tabIdx, sectionIdx, brandIdx) {
                    return (this.batchBrandSelections[`${tabIdx}-${sectionIdx}`] || []).map(Number).includes(Number(brandIdx));
                },

                toggleBatchBrand(tabIdx, sectionIdx, brandIdx) {
                    const key = `${tabIdx}-${sectionIdx}`;
                    let sel = [...(this.batchBrandSelections[key] || [])].map(Number);
                    const section = this.selectedService?.custom_prices?.tabs?.[tabIdx]?.sections?.[sectionIdx];
                    const isSingle = this.isSingleChoiceType(section?.type);

                    if (isSingle) {
                        sel = sel.includes(Number(brandIdx)) ? [] : [Number(brandIdx)];
                    } else {
                        sel = sel.includes(Number(brandIdx)) ? sel.filter(i => i !== Number(brandIdx)) : [...sel, Number(brandIdx)];
                    }

                    this.batchBrandSelections[key] = sel;
                    this.batchBrandSelections = { ...this.batchBrandSelections };
                    this.recalculateBatchPrice();
                },

                getSelectedCountForTabAndSection(tabIdx, sectionIdx) {
                    return (this.batchBrandSelections[`${tabIdx}-${sectionIdx}`] || []).length;
                },

                recalculateBatchPrice() {
                    let total = 0;
                    (this.selectedService?.custom_prices?.tabs ?? []).forEach((tab, tIdx) => {
                        const sections = tab.sections || [];
                        sections.forEach((section, sIdx) => {
                            const sel = (this.batchBrandSelections[`${tIdx}-${sIdx}`] || []).map(Number);
                            sel.forEach(bIdx => {
                                const brand = section.brands?.[bIdx];
                                if (brand) total += Number(brand.price || 0);
                            });
                        });
                    });
                    this.batchManualPrice = total;
                },

                get hasBatchSelections() { return Object.values(this.batchBrandSelections || {}).some(arr => arr?.length > 0); },

                applyBatchToAll() {
                    if (!this.hasBatchSelections) { showToast('لطفاً حداقل یک برند انتخاب کنید', 'error'); return; }
                    this.perToothAssignments.forEach((_, aIdx) => {
                        this.perToothAssignments[aIdx].brandSelections = JSON.parse(JSON.stringify(this.batchBrandSelections));
                        this.recalculateToothPrice(aIdx);
                    });
                    this.perToothAssignments = [...this.perToothAssignments];
                    showToast(`برندهای انتخابی روی ${this.selectedTeeth.length} دندان اعمال شد`, 'success');
                },

                get assignmentGroups() {
                    const map = {};
                    this.perToothAssignments.forEach(a => {
                        const k = JSON.stringify(a.brandSelections || {}) + '||' + a.price;
                        if (!map[k]) map[k] = { brands: a.brands || [], brandSelections: a.brandSelections || {}, price: a.price, teeth: [] };
                        map[k].teeth.push(a.toothId);
                    });
                    return Object.values(map);
                },

                get assignmentTotal() {
                    const basePrice = Number(this.selectedService?.base_price || 0);
                    const basePriceMode = this.selectedService?.base_price_mode || 'per_unit';
                    const isFixed = basePriceMode === 'fixed';
                    if (!this.requiresToothForService(this.selectedService)) {
                        const qty = Math.max(1, Number(this.generalQuantity) || 1);
                        let unitBrandSum = 0;
                        (this.selectedService?.custom_prices?.tabs ?? []).forEach((tab, tIdx) => {
                            (tab.sections ?? []).forEach((section, sIdx) => {
                                const sel = (this.batchBrandSelections[`${tIdx}-${sIdx}`] || []).map(Number);
                                sel.forEach(bIdx => {
                                    const brand = section.brands?.[bIdx];
                                    if (brand) unitBrandSum += Number(brand.price || 0);
                                });
                            });
                        });
                        return isFixed ? (unitBrandSum * qty + basePrice) : ((unitBrandSum + basePrice) * qty);
                    }
                    const teethSum = this.perToothAssignments.reduce((s, a) => s + (Number(a.price) || 0), 0);
                    return isFixed ? (teethSum + basePrice) : (teethSum + (basePrice * this.selectedTeeth.length));
                },
                get groupedPlanItems() {
                    const groups = {};
                    this.planItems.forEach(item => {
                        if (!groups[item.service.id]) groups[item.service.id] = { service: item.service, items: [] };
                        groups[item.service.id].items.push(item);
                    });
                    return Object.values(groups);
                },

                get canAdd() {
                    if (this.isReadOnly || this.selectedService === null) return false;
                    const needsTeeth = this.requiresToothForService(this.selectedService);
                    if (needsTeeth) {
                        return this.selectedTeeth.length > 0;
                    }
                    return Number(this.generalQuantity) > 0;
                },

                addToPlan() {
                    if (this.isReadOnly || !this.canAdd) return;
                    const minMonths = Number(this.settings.cure.default_warranty_months) || 0;
                    if (this.settings.cure.warranty_enabled && this.warrantyMonths > 0 && this.warrantyMonths < minMonths) {
                        showToast(`حداقل مدت ضمانت ${minMonths} ماه است`, 'error'); return;
                    }

                    if (this.editingItemId) {
                        this.planItems = this.planItems.filter(i => i.id !== this.editingItemId);
                        this.editingItemId = null;
                    }

                    let warrantyStr = null;
                    if (this.settings.cure.warranty_enabled) {
                        warrantyStr = this.warrantyText || (this.warrantyMonths > 0 ? `${this.warrantyMonths} ماه ضمانت` : null);
                    }

                    const basePrice = Number(this.selectedService?.base_price) || 0;
                    const basePriceMode = this.selectedService?.base_price_mode || 'per_unit';
                    const isFixedBase = basePriceMode === 'fixed';
                    const needsTeeth = this.requiresToothForService(this.selectedService);

                    if (needsTeeth) {
                        for (const grp of this.assignmentGroups) {
                            for (const t of grp.teeth) {
                                const curBrands = grp.brands?.map(b => b.name).sort().join(',') || '';
                                const dup = this.planItems.some(item => item.service.id === this.selectedService.id && item.teeth.includes(t) && (item.brands?.map(b => b.name).sort().join(',') || '') === curBrands);
                                if (dup) { showToast(`دندان ${this.getToothLabel(t).num} قبلاً با همین مشخصات ثبت شده است`, 'error'); return; }
                            }
                        }

                        this.assignmentGroups.forEach((grp, idx) => {
                            const itemPrice = isFixedBase ? Number(grp.price) : (Number(grp.price) + basePrice);
                            const itemBasePrice = (isFixedBase && idx === 0) ? basePrice : 0;
                            this.planItems.push({
                                id: Date.now() + Math.random(),
                                teeth: [...grp.teeth],
                                service: { id: this.selectedService.id, name: this.selectedService.name, base_price_mode: basePriceMode },
                                brands: grp.brands?.length > 0 ? grp.brands.map(b => ({ ...b })) : null,
                                brandSelections: JSON.parse(JSON.stringify(grp.brandSelections || {})),
                                price: itemPrice,
                                base_price: itemBasePrice,
                                quantity: grp.teeth.length,
                                warranty: warrantyStr,
                                item_uuid: Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15),
                            });
                        });
                    } else {
                        const qty = Math.max(1, Number(this.generalQuantity) || 1);
                        let unitBrandSum = 0;
                        const selectedBrands = [];
                        (this.selectedService?.custom_prices?.tabs ?? []).forEach((tab, tIdx) => {
                            (tab.sections ?? []).forEach((section, sIdx) => {
                                const sel = (this.batchBrandSelections[`${tIdx}-${sIdx}`] || []).map(Number);
                                sel.forEach(bIdx => {
                                    const brand = section.brands?.[bIdx];
                                    if (brand) {
                                        unitBrandSum += Number(brand.price || 0);
                                        selectedBrands.push({
                                            name: brand.name,
                                            price: Number(brand.price) || 0,
                                            sectionTitle: section.title,
                                            tabTitle: tab.title,
                                            is_installment: !!brand.is_installment,
                                            brand_uuid: brand.brand_uuid || null,
                                        });
                                    }
                                });
                            });
                        });
                        const itemPrice = isFixedBase ? unitBrandSum : (unitBrandSum + basePrice);
                        const itemBasePrice = isFixedBase ? basePrice : 0;
                        this.planItems.push({
                            id: Date.now() + Math.random(),
                            teeth: [],
                            service: { id: this.selectedService.id, name: this.selectedService.name, base_price_mode: basePriceMode },
                            brands: selectedBrands.length > 0 ? selectedBrands : null,
                            brandSelections: JSON.parse(JSON.stringify(this.batchBrandSelections || {})),
                            price: itemPrice,
                            base_price: itemBasePrice,
                            quantity: qty,
                            warranty: warrantyStr,
                            item_uuid: Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15),
                        });
                    }

                    this.selectedTeeth = [];
                    this.preset = 'none';
                    this.generalQuantity = 1;
                    this.cancelAssignment();
                    this.draftSaved = false;
                    showToast('به طرح درمان اضافه شد', 'success');
                },

                removeItem(id) {
                    if (this.isReadOnly) return;
                    this.planItems = this.planItems.filter(i => i.id !== id);
                    this.draftSaved = false;
                    if (this.editingItemId === id) {
                        this.cancelAssignment();
                    }
                },

                editItem(id) {
                    if (this.isReadOnly) return;
                    const item = this.planItems.find(i => i.id === id);
                    if (!item) return;
                    this.selectedTeeth = [...item.teeth].map(Number);
                    this.preset = 'none';
                    this.selectedService = this.services.find(s => String(s.id) === String(item.service.id)) || null;
                    this.editingItemId = id;
                    setTimeout(() => {
                        this.buildPerToothAssignments();
                        const bs = item.brandSelections || {};
                        this.batchBrandSelections = JSON.parse(JSON.stringify(bs));
                        this.perToothAssignments.forEach((assignment, aIdx) => {
                            this.perToothAssignments[aIdx].brandSelections = JSON.parse(JSON.stringify(bs));
                            this.recalculateToothPrice(aIdx);
                        });
                        this.recalculateBatchPrice();
                        this.batchBrandSelections = { ...this.batchBrandSelections };
                        this.perToothAssignments = [...this.perToothAssignments];
                    }, 200);
                },

                getItemDiscountedTotal(item) {
                    const itemSub = (item.price * item.quantity) + (item.base_price || 0);
                    if (this.discountType === 'percent' && this.discountAmount > 0) return itemSub * (1 - this.discountAmount / 100);
                    if (this.discountType === 'amount' && this.discountValue > 0 && this.subtotal > 0) return itemSub - (this.discountValue * itemSub / this.subtotal);
                    return itemSub;
                },

                getPlanSummaryInfo(plan) {
                    const coveredBrands = this.getPlanInstallmentBrands().filter(b => {
                        return this.getEligibleBrandKeysForOption(plan).includes(b.key);
                    });
                    if (coveredBrands.length === 0) return { dp: 0, months: 0, stages: 1 };

                    let maxMonths = 0, maxStages = 1, dp = 0;
                    coveredBrands.forEach(b => {
                        const tier = this.getEffectiveTierForBrand(plan, b.key, this.finalPayable);
                        if (tier) {
                            maxMonths = Math.max(maxMonths, tier.max_months);
                            maxStages = Math.max(maxStages, tier.payment_stages);
                            if (dp === 0 && tier.down_payments_map) {
                                const lastMonth = Math.max(...Object.keys(tier.down_payments_map).map(Number));
                                dp = Number(tier.down_payments_map[String(lastMonth)]) || 0;
                            }
                        }
                    });
                    return { dp, months: maxMonths, stages: maxStages };
                },

                getItemInstallmentInfo(item) {
                    if (!this.useInstallment || !this.selectedInstallmentOption) {
                        return { totalPayable: 0, downPayment: 0, monthly: 0, count: 0 };
                    }

                    const opt = this.selectedInstallmentOption;
                    const coveredKeys = this.selectedPlanCoveredKeys || new Set();
                    const selectedMonths = this.effectiveMonths || 12;

                    let totalCash = 0;
                    let totalDownPayment = 0;
                    let totalRemaining = 0;
                    let isAnyBrandEligible = false;

                    (item.brands || []).forEach(b => {
                        const key = this.makeBrandKey(item.service.id, b.tabTitle || '', b.sectionTitle || '', b.name, b.brand_uuid);
                        const isEligible = coveredKeys.has(key);
                        const brandPrice = Number(b.price || 0) * (item.quantity || 1) * this.discountRatio;

                        if (isEligible) {
                            isAnyBrandEligible = true;
                            const effPrice = this.getEffectivePrice(opt, item.service.id, b.tabTitle, b.sectionTitle, b.name, b.price) * (item.quantity || 1) * this.discountRatio;
                            const tier = this.getEffectiveTierForBrand(opt, key, this.finalPayable);
                            const effDownPct = tier?.down_payments_map?.[String(selectedMonths)] !== undefined
                                ? Number(tier.down_payments_map[String(selectedMonths)])
                                : (tier ? Number(tier.down_payment) || 0 : 0);

                            const dp = effPrice * (effDownPct / 100);
                            totalDownPayment += dp;
                            totalRemaining += effPrice - dp;
                        } else {
                            totalCash += brandPrice;
                        }
                    });

                    const basePrice = Number(item.base_price || 0) * this.discountRatio;
                    if (basePrice > 0) {
                        if (isAnyBrandEligible) {
                            const baseKey = this.makeBrandKey(item.service.id, '', '', 'قیمت پایه');
                            const tier = this.getEffectiveTierForBrand(opt, baseKey, this.finalPayable);
                            const effDownPct = tier?.down_payments_map?.[String(selectedMonths)] !== undefined
                                ? Number(tier.down_payments_map[String(selectedMonths)])
                                : (tier ? Number(tier.down_payment) || 0 : 30);

                            const dp = basePrice * (effDownPct / 100);
                            totalDownPayment += dp;
                            totalRemaining += basePrice - dp;
                        } else {
                            totalCash += basePrice;
                        }
                    }

                    const count = this.installmentsCount || 3;
                    const months = this.effectiveMonths || 1;
                    const isAnnualActive = months >= 12 && this.annualFeePct > 0;

                    const calcMode = opt.default_tier_config?.calculation_mode || opt.calculation_mode || 'default';
                    const customFormula = opt.default_tier_config?.custom_formula || opt.custom_formula || '';

                    let itemFee = 0;
                    if (calcMode === 'flat_rate') {
                        const feeRate = this.annualFeePct > 0 ? this.annualFeePct : (this.effectiveFeePct || 0);
                        itemFee = totalRemaining * (feeRate / 100);
                    } else if (calcMode === 'custom' && customFormula) {
                        const feeRate = this.annualFeePct > 0 ? this.annualFeePct : (this.effectiveFeePct || 0);
                        const evaluatedMonthly = this.evaluateCustomFormula(customFormula, {
                            remaining: totalRemaining,
                            fee_percent: feeRate,
                            months: months,
                            installments: count
                        });
                        if (evaluatedMonthly !== null) {
                            const totalWithFee = evaluatedMonthly * count;
                            itemFee = Math.max(0, totalWithFee - totalRemaining);
                        } else {
                            itemFee = isAnnualActive ? (totalRemaining * (this.annualFeePct / 100) * (months / 12)) : (totalRemaining * (this.effectiveFeePct / 100));
                        }
                    } else if (isAnnualActive) {
                        const years = months / 12;
                        itemFee = totalRemaining * (this.annualFeePct / 100) * years;
                    } else {
                        itemFee = totalRemaining * (this.effectiveFeePct / 100);
                    }

                    const remainingWithFee = totalRemaining + itemFee;
                    const monthly = count > 0 ? this.roundAmount(remainingWithFee / count) : 0;

                    const roundedDownPayment = this.roundAmount(totalDownPayment);
                    const roundedRemainingWithFee = this.roundAmount(remainingWithFee);

                    return {
                        totalPayable: roundedDownPayment + roundedRemainingWithFee + totalCash,
                        downPayment: roundedDownPayment + totalCash,
                        monthly: monthly,
                        count: count
                    };
                },
                roundAmount(amount) {
                    let mode = String(this.settings.rounding_mode || 'none').trim().toLowerCase();

                    if ((mode.startsWith('"') && mode.endsWith('"')) ||
                        (mode.startsWith("'") && mode.endsWith("'"))) {
                        mode = mode.slice(1, -1).trim();
                    }

                    const factor = Number(this.settings.rounding_factor) || 0;
                    amount = Number(amount) || 0;

                    if (!mode || mode === 'none' || !factor || factor <= 0) {
                        return Math.round(amount);
                    }

                    if (mode === 'up') {
                        return Math.ceil(amount / factor) * factor;
                    }

                    if (mode === 'down') {
                        return Math.floor(amount / factor) * factor;
                    }

                    return Math.round(amount);
                },
                formatPrice(n) {
                    return (Number(n) || 0).toLocaleString('fa-IR');
                },

                serializeItemsForComparison(items) {
                    if (!items) return '[]';
                    return JSON.stringify(items.map(item => ({
                        service_id: Number(item.service_id || item.service?.id),
                        teeth: [...(item.teeth || [])].map(Number).sort((a,b)=>a-b),
                        brands: (item.brands || []).map(b => ({
                            name: String(b.name || '').trim(),
                            price: Number(b.price) || 0,
                            tabTitle: String(b.tabTitle || '').trim(),
                            sectionTitle: String(b.sectionTitle || '').trim(),
                        })).sort((a,b)=>a.name.localeCompare(b.name)),
                        brand_selections: item.brand_selections || item.brandSelections || {},
                        price: Number(item.price) || 0,
                        quantity: Number(item.quantity) || 0,
                        warranty: item.warranty || null,
                    })));
                },

                hasChanges() {
                    if (!this.existingPlan) return true;

                    const originalStatus = this.existingPlan.status || this.settings?.cure?.default_status || 'draft';
                    const statusChanged = (this.status !== originalStatus);

                    const clientChanged = Number(this.clientId) !== Number(this.existingPlan.client?.id || 0);
                    const nameChanged = (this.patientName || '').trim() !== (this.existingPlan.patient_name || '').trim();
                    const notesChanged = (this.notes || '').trim() !== (this.existingPlan.notes || '').trim();
                    const discountAmountChanged = Number(this.discountAmount) !== Number(this.existingPlan.discount_amount || 0);
                    const discountTypeChanged = (this.discountType || 'amount') !== (this.existingPlan.discount_type || 'amount');

                    const currentUseInst = !!(this.useInstallment && this.selectedInstallmentOptionId);
                    const oldUseInst = !!this.existingPlan.installment_option_id;
                    const useInstChanged = currentUseInst !== oldUseInst;

                    let installmentDetailsChanged = false;
                    if (currentUseInst && !useInstChanged) {
                        const optionIdChanged = this.selectedInstallmentOptionId !== this.existingPlan.installment_option_id;
                        const monthsChanged = Number(this.selectedInstallmentMonths) !== Number(this.existingPlan.installment_months);
                        const chequesCountChanged = Number(this.numberOfCheques) !== Number(this.existingPlan.installment_count);
                        const startDateChanged = (this.installmentStartDate || '') !== (this.existingPlan.installment_start_date || '');

                        const serializeCheques = (cheques) => {
                            return JSON.stringify((cheques || []).map(c => ({
                                amount: Number(c.amount) || 0,
                                date: c.date || '',
                                bankName: c.bankName || '',
                                chequeNumber: c.chequeNumber || '',
                            })));
                        };
                        const chequesChanged = serializeCheques(this.generatedCheques) !== serializeCheques(this.existingPlan.generated_cheques);

                        installmentDetailsChanged = optionIdChanged || monthsChanged || chequesCountChanged || startDateChanged || chequesChanged;
                    }

                    const serializeUsers = (users) => {
                        return JSON.stringify((users || []).map(u => ({
                            role_id: Number(u.role_id),
                            user_id: Number(u.user_id),
                        })).sort((a,b) => a.role_id - b.role_id));
                    };
                    const usersChanged = serializeUsers(this.assignedUsers) !== serializeUsers(this.existingPlan.assigned_users);

                    const itemsChanged = this.serializeItemsForComparison(this.planItems) !== this.serializeItemsForComparison(this.existingPlan.items);

                    return statusChanged || clientChanged || nameChanged || notesChanged || discountAmountChanged || discountTypeChanged || useInstChanged || installmentDetailsChanged || usersChanged || itemsChanged;
                },

                async savePlan(status = 'draft', shouldRedirect = true) {
                    if (this.planItems.length === 0 || this.isSaving) return;
                    if (!this.clientId) { showToast('لطفاً ابتدا مشتری را انتخاب کنید', 'error'); return; }
                    if (this.useInstallment && this.selectedInstallmentOption) {
                        if (this.generatedCheques.length === 0) {
                            showToast('لطفاً ابتدا چک‌های اقساط را تولید یا ثبت کنید', 'error', 4000);
                            this.showChequeSection = true;
                            return;
                        }
                        const diff = this.targetChequesTotal - this.totalChequesAmount;
                        if (Math.abs(diff) > 1) {
                            if (diff > 0) {
                                showToast(`مجموع مبلغ چک‌ها به مبلغ کل نرسیده است! ${this.formatPrice(diff)} ${this.currencyLabel} کم دارید.`, 'error', 5000);
                            } else {
                                showToast(`مجموع مبلغ چک‌ها از مبلغ کل بیشتر است! ${this.formatPrice(Math.abs(diff))} ${this.currencyLabel} اضافه است.`, 'error', 5000);
                            }
                            this.showChequeSection = true;
                            return;
                        }
                    }
                    this.isSaving = true;

                    let finalTotal = this.finalPayable;
                    let instDownPayment = 0, instMonthly = 0, instCount = 0, instMonths = 0, instOptionId = null, instOptionTitle = null, instFeeValue = 0;

                    if (this.useInstallment && this.selectedInstallmentOption) {
                        instOptionId = this.selectedInstallmentOptionId;
                        instOptionTitle = this.selectedInstallmentOption?.title || null;
                        instDownPayment = this.downPaymentAmount || 0;
                        instMonthly = this.monthlyPaymentAmount || 0;
                        instCount = this.numberOfCheques || 0;
                        instMonths = this.effectiveMonths || 0;
                        instFeeValue = this.installmentFeeValue || 0;
                        finalTotal = instDownPayment + (this.totalChequesAmount || 0) + (this.uncoveredTotal || 0);
                    }

                    const payload = {
                        client_id: this.clientId,
                        patient_name: this.patientName?.trim() || '',
                        status: status,
                        notes: this.notes || null,
                        assigned_users: this.assignedUsers,
                        discount_amount: Number(this.discountAmount) || 0,
                        discount_type: this.discountType,
                        subtotal: this.subtotal,
                        discount_value: this.discountValue,
                        tax_value: this.taxValue,
                        total: finalTotal,
                        installment_option_id: instOptionId,
                        installment_option_title: instOptionTitle,
                        installment_down_payment: instDownPayment,
                        installment_monthly_amount: instMonthly,
                        installment_months: instMonths,
                        installment_count: instCount,
                        installment_fee_value: instFeeValue,
                        installment_due_day: this.selectedDueDay,
                        generated_cheques: this.generatedCheques,
                        final_payable: finalTotal,
                        installment_start_date: this.installmentStartDate,
                        installment_interval_months: this.realIntervalMonths,
                        installment_down_payment_percent: this.effectiveDownPaymentPct,
                        installment_fee_percent: this.effectiveFeePct,
                        installment_cash_now: this.totalCashToPayNow,
                        installment_uncovered_total: this.uncoveredTotal,
                        installment_breakdown: this.mixedPaymentBreakdown,
                        items: this.planItems.map(item => ({
                            service_id: item.service.id,
                            service_name: item.service.name,
                            teeth: item.teeth,
                            brands: item.brands || [],
                            brand_selections: item.brandSelections || {},
                            price: Number(item.price) || 0,
                            base_price: Number(item.base_price) || 0,
                            quantity: item.quantity,
                            warranty: item.warranty || null,
                            item_uuid: item.item_uuid || null,
                        })),
                        workflow_bindings: this.workflowBindings,
                    };

                    const isEdit = !!existingPlan;
                    const url = isEdit ? `{{ route('user.booking.cure.update', ':id') }}`.replace(':id', existingPlan.id) : `{{ route('user.booking.cure.store') }}`;

                    try {
                        const res = await fetch(url, {
                            method: isEdit ? 'PUT' : 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify(payload),
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            showToast('تغییرات با موفقیت ذخیره شد', 'success');
                            if (status === 'draft') this.draftSaved = true;

                            // Redirect to edit page for new plans
                            if (!isEdit && data.id) {
                                window.location.href = `{{ route('user.booking.cure.edit', ':id') }}`.replace(':id', data.id);
                                return;
                            }

                            if (data.redirect && shouldRedirect) {
                                window.location.href = data.redirect;
                            } else {
                                window.location.reload();
                            }
                        } else {
                            showToast(data.message || 'خطا در ذخیره‌سازی', 'error');
                        }
                    } catch (e) {
                        showToast('خطا در اتصال به سرور', 'error');
                    } finally {
                        this.isSaving = false;
                    }
                },
            };
        }
    </script>

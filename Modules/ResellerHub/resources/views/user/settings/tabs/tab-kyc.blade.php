@php
    use Modules\ResellerHub\App\Enums\KycCapability;
    use Modules\ResellerHub\App\Enums\KycSubmissionStatus;
    use Modules\ResellerHub\App\Models\ResellerKycSubmission;
    use Modules\ResellerHub\App\Models\ResellerKycTier;$kycTiers = ResellerKycTier::forResellerOrSeed($reseller->id ?? null);
    $kycCapabilities = KycCapability::cases();
    $kycEnforcement = isset($settings['kyc_enforcement_enabled']) ? (bool) $settings['kyc_enforcement_enabled'] : true;
    $kycMaxAttempts = isset($settings['kyc_max_attempts_per_tier']) && (int) $settings['kyc_max_attempts_per_tier'] > 0
        ? (int) $settings['kyc_max_attempts_per_tier']
        : null;
    $kycPendingCount = \Illuminate\Support\Facades\Schema::hasTable('reseller_kyc_submissions')
        ? ResellerKycSubmission::query()
            ->when($reseller->id ?? null, fn($q, $rid) => $q->forReseller($rid))
            ->where('status', KycSubmissionStatus::Pending->value)
            ->count()
        : 0;
    $nextLevel = ResellerKycTier::nextLevelForReseller($reseller->id ?? null);
    $tierNameMap = $kycTiers->pluck('name', 'level')->all();
    $contractTemplateNames = $kycContractTemplates->pluck('name', 'id')->all();
    $kycContractCanUseSubAccount = class_exists(\Modules\ContractForge\Services\ContractModuleHelper::class)
        && array_key_exists('sub_account', \Modules\ContractForge\Services\ContractModuleHelper::getAvailableEntityTypes(auth()->user()));
    $fieldIdsByTier = $subAccountCustomFields
        ->filter(fn($f) => $f->kyc_tier !== null)
        ->groupBy(fn($f) => (int) $f->kyc_tier)
        ->map(fn($g) => $g->pluck('id')->map(fn($id) => (int) $id)->values()->all())
        ->all();
    $fieldTierById = $subAccountCustomFields
        ->filter(fn($f) => $f->kyc_tier !== null)
        ->mapWithKeys(fn($f) => [(int) $f->id => (int) $f->kyc_tier])
        ->all();
    $contractTierByTemplateId = $kycTiers
        ->filter(fn($t) => $t->required_contract_template_id !== null)
        ->groupBy(fn($t) => (int) $t->required_contract_template_id)
        ->map(fn($g) => (int) $g->min('level'))
        ->all();
    $fieldTypePersian = [
        'text' => 'متن کوتاه',
        'number' => 'عددی',
        'image' => 'تصویر',
        'video' => 'ویدیو سلفی',
        'file' => 'فایل / مدرک',
        'textarea' => 'متن چندخطی',
        'date' => 'تاریخ',
        'email' => 'ایمیل',
        'tel' => 'تلفن',
        'url' => 'وب‌سایت',
        'select' => 'لیست کشویی',
        'checkbox' => 'چک‌باکس',
        'radio' => 'رادیویی',
    ];
    $capabilityMap = [];
    foreach ($kycCapabilities as $c) {
        $capabilityMap[$c->value] = $c->label();
    }
    // Legacy keys removed from the product; hide them from old saved tiers.
    $hiddenCapabilities = ['sms.bulk', 'client.wallet'];

    // Capabilities already used by each stage are locked in other stages.
    $capabilityTiersByKey = [];
    foreach ($kycTiers as $tier) {
        foreach (array_diff($tier->unlocked_capabilities ?? [], $hiddenCapabilities) as $capKey) {
            $capabilityTiersByKey[$capKey][] = (int) $tier->level;
        }
    }
    foreach ($capabilityTiersByKey as $capKey => $levels) {
        $capabilityTiersByKey[$capKey] = array_values(array_unique($levels));
    }

    $kycPresets = [
        [
            'name' => 'احراز هویت پایه (کدملی)',
            'description' => 'ثبت کدملی و مشخصات هویتی مالک سامانه.',
            'requires_manual_review' => false,
            'unlocked_capabilities' => [],
        ],
        [
            'name' => 'احراز بانکی (کارت‌به‌کارت)',
            'description' => 'تایید حساب بانکی و کارت به نام مالک جهت فعال‌سازی کارت‌به‌کارت.',
            'requires_manual_review' => true,
            'unlocked_capabilities' => ['payment.card_to_card'],
        ],
        [
            'name' => 'احراز کسب‌وکار (درگاه آنلاین)',
            'description' => 'بارگذاری مدارک هویتی و شغلی جهت فعال‌سازی درگاه اینترنتی و اقساط.',
            'requires_manual_review' => true,
            'unlocked_capabilities' => ['payment.online_gateway', 'payment.installment'],
        ],
        [
            'name' => 'احراز حقوقی / پیشرفته',
            'description' => 'مدارک رسمی و حقوقی جهت دامنه اختصاصی، پیامک انبوه و کیف پول.',
            'requires_manual_review' => true,
            'unlocked_capabilities' => ['tenant.custom_domain'],
        ],
    ];

    $colorSwatches = [
        'indigo' => ['label' => 'بنفش', 'dot' => 'bg-indigo-600', 'ring' => 'ring-indigo-500'],
        'sky' => ['label' => 'آبی', 'dot' => 'bg-sky-500', 'ring' => 'ring-sky-500'],
        'emerald' => ['label' => 'سبز', 'dot' => 'bg-emerald-500', 'ring' => 'ring-emerald-500'],
        'amber' => ['label' => 'نارنجی', 'dot' => 'bg-amber-500', 'ring' => 'ring-amber-500'],
        'purple' => ['label' => 'ارغوانی', 'dot' => 'bg-purple-600', 'ring' => 'ring-purple-500'],
        'rose' => ['label' => 'قرمز', 'dot' => 'bg-rose-500', 'ring' => 'ring-rose-500'],
    ];
@endphp

<div role="tabpanel" id="tabpanel-kyc" aria-labelledby="tab-kyc" x-show="activeTab === 'kyc'" x-cloak
     x-data="{
        modalOpen: false,
        deleteModalOpen: false,
        deleteAction: '',
        deleteName: '',
        isEdit: false,
        formAction: '{{ route('reseller.kyc.tiers.store') }}',
        form: {
            level: {{ $nextLevel }},
            name: '',
            description: '',
            requires_manual_review: true,
            required_contract_template_id: '',
            is_active: true,
            unlocked_capabilities: [],
            custom_cap: '',
            selected_field_ids: []
        },
        fieldIdsByTier: {{ \Illuminate\Support\Js::from($fieldIdsByTier) }},
        fieldTierById: {{ \Illuminate\Support\Js::from($fieldTierById) }},
        contractTierByTemplateId: {{ \Illuminate\Support\Js::from($contractTierByTemplateId) }},
        capabilityTiersByKey: {{ \Illuminate\Support\Js::from($capabilityTiersByKey) }},
        tierNameByLevel: {{ \Illuminate\Support\Js::from($tierNameMap) }},
        toFa(value) {
            if (value === null || value === undefined) return '';
            return String(value).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[Number(d)]);
        },
        isFieldLocked(id) {
            const tier = this.fieldTierById[String(id)];
            return tier !== undefined && Number(tier) !== Number(this.form.level);
        },
        isCapabilityLockedAtLevel(key, level) {
            const levels = (this.capabilityTiersByKey[String(key)] || []).map(Number);
            if (!levels.length) return false;
            return !levels.includes(Number(level));
        },
        isCapabilityLocked(key) {
            return this.isCapabilityLockedAtLevel(key, this.form.level);
        },
        capabilityLockedTier(key) {
            const levels = (this.capabilityTiersByKey[String(key)] || []).map(Number);
            const own = levels.includes(Number(this.form.level));
            return own || !levels.length ? null : levels[0];
        },
        contractUsedTier(id) {
            const tier = this.contractTierByTemplateId[String(id)];
            return tier !== undefined && Number(tier) !== Number(this.form.level) ? Number(tier) : null;
        },
        openCreate(preset = null) {
            this.isEdit = false;
            this.formAction = '{{ route('reseller.kyc.tiers.store') }}';
            const nextLevel = {{ $nextLevel }};
            const presetCaps = preset ? [...preset.unlocked_capabilities] : [];
            this.form = {
                level: nextLevel,
                name: preset ? preset.name : '',
                description: preset ? preset.description : '',
                requires_manual_review: preset ? !!preset.requires_manual_review : true,
                required_contract_template_id: '',
                is_active: true,
                unlocked_capabilities: presetCaps.filter(key => !this.isCapabilityLockedAtLevel(key, nextLevel)),
                custom_cap: '',
                selected_field_ids: []
            };
            this.modalOpen = true;
        },
        openEdit(tier, updateUrl) {
            this.isEdit = true;
            this.formAction = updateUrl;
            const existingIds = this.fieldIdsByTier[tier.level] ? [...this.fieldIdsByTier[tier.level]] : [];
            this.form = {
                level: tier.level,
                name: tier.name,
                description: tier.description || '',
                requires_manual_review: !!tier.requires_manual_review,
                required_contract_template_id: tier.required_contract_template_id ? String(tier.required_contract_template_id) : '',
                is_active: tier.is_active !== false,
                unlocked_capabilities: Array.isArray(tier.unlocked_capabilities) ? tier.unlocked_capabilities.filter(c => !['sms.bulk','client.wallet'].includes(c)) : [],
                custom_cap: '',
                selected_field_ids: existingIds
            };
            this.modalOpen = true;
        },
        toggleFieldId(id) {
            if (this.isFieldLocked(id)) return;
            const num = parseInt(id, 10);
            const idx = this.form.selected_field_ids.indexOf(num);
            if (idx > -1) this.form.selected_field_ids.splice(idx, 1);
            else this.form.selected_field_ids.push(num);
        },
        toggleContract(id) {
            const value = String(id);
            this.form.required_contract_template_id = this.form.required_contract_template_id === value ? '' : value;
        },
        addCustomCap() {
            const k = (this.form.custom_cap || '').trim();
            if (k && !this.isCapabilityLocked(k) && !this.form.unlocked_capabilities.includes(k)) {
                this.form.unlocked_capabilities.push(k);
            }
            this.form.custom_cap = '';
        },
        openDelete(name, deleteUrl) {
            this.deleteName = name;
            this.deleteAction = deleteUrl;
            this.deleteModalOpen = true;
        },
        toggleCap(key) {
            if (this.isCapabilityLocked(key)) return;
            const idx = this.form.unlocked_capabilities.indexOf(key);
            if (idx > -1) this.form.unlocked_capabilities.splice(idx, 1);
            else this.form.unlocked_capabilities.push(key);
        },
        initSortable() {
            const el = this.$refs.kycTiersList;
            if (!el || typeof Sortable === 'undefined') return;
            if (el._sortableInit) return;
            el._sortableInit = true;
            new Sortable(el, {
                handle: '.kyc-drag-handle',
                animation: 180,
                ghostClass: 'tour-sortable-ghost',
                chosenClass: 'tour-sortable-chosen',
                dragClass: 'tour-sortable-drag',
                onEnd: () => {
                    const ids = Array.from(el.querySelectorAll('[data-tier-id]')).map(n => parseInt(n.dataset.tierId, 10));
                    fetch('{{ route('reseller.kyc.tiers.reorder') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ ids })
                    }).then(() => window.location.reload());
                }
            });
        }
     }"
     class="space-y-6">

    {{-- 1. Master Toggle Card (Exact Match with Tour Tab) --}}
    <x-resellerhub::card
        class="p-4 sm:p-6 bg-white dark:bg-gray-900 border border-gray-200/80 dark:border-gray-800 transition-all">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-start sm:items-center gap-3.5 min-w-0">
                <div
                    class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 transition-all {{ $kycEnforcement ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border border-emerald-200/80 dark:border-emerald-800/80 shadow-xs' : 'bg-gray-100 dark:bg-gray-800 text-gray-400 border border-gray-200 dark:border-gray-700' }}">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">کنترل دسترسی بر اساس احراز
                        هویت چندمرحله‌ای</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">با فعال بودن این گزینه، قابلیت‌های مالی و
                        عملیاتی هر مستاجر دقیقاً مطابق سطح تاییدشده او باز می‌شوند.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('reseller.kyc.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/50 dark:hover:bg-amber-900/60 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/60 text-xs font-black transition-all">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    <span>صف بررسی مدارک</span>
                    @if($kycPendingCount > 0)
                        <span
                            class="px-2 py-0.5 rounded-full bg-amber-600 text-white text-[10px] font-black">{{ reseller_fa_num($kycPendingCount) }}</span>
                    @endif
                </a>

                <form method="POST" action="{{ route('reseller.kyc.policy.update') }}" class="m-0">
                    @csrf
                    <input type="hidden" name="kyc_enforcement_enabled" value="{{ $kycEnforcement ? '0' : '1' }}">
                    <button type="submit" role="switch" aria-checked="{{ $kycEnforcement ? 'true' : 'false' }}"
                            class="inline-flex items-center gap-3 px-4 py-2 rounded-xl border text-xs font-black transition-all cursor-pointer {{ $kycEnforcement ? 'bg-indigo-50/80 dark:bg-indigo-950/40 border-indigo-200 dark:border-indigo-800 text-indigo-900 dark:text-indigo-200' : 'bg-gray-50 dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400' }}">
                        <span>{{ $kycEnforcement ? 'فعال' : 'غیرفعال' }}</span>
                        <span
                            class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors {{ $kycEnforcement ? 'bg-indigo-600' : 'bg-gray-300 dark:bg-gray-600' }}">
                            <span
                                class="inline-block h-4 w-4 transform rounded-full bg-white shadow-xs transition-transform {{ $kycEnforcement ? '-translate-x-1' : '-translate-x-6' }}"></span>
                        </span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Max Resubmission Attempts Limit --}}
        <div
            class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <p class="text-xs font-black text-gray-800 dark:text-gray-200">سقف مجاز ارسال درخواست برای هر مرحله</p>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">حداکثر دفعاتی که زیرمجموعه می‌تواند برای
                    یک مرحله درخواست (یا ارسال مجدد) ثبت کند. خالی یا ۰ یعنی نامحدود.</p>
            </div>
            <form method="POST" action="{{ route('reseller.kyc.policy.update') }}"
                  class="flex items-center gap-2 m-0 shrink-0">
                @csrf
                <input type="number" name="kyc_max_attempts_per_tier" min="0" max="50"
                       value="{{ $kycMaxAttempts ?? '' }}"
                       placeholder="نامحدود"
                       class="w-28 px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-xs font-bold text-center text-gray-900 dark:text-white">
                <button type="submit"
                        class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">
                    ذخیره سقف
                </button>
            </form>
        </div>
    </x-resellerhub::card>

    {{-- 2. Presets + Interactive Drag & Drop Stage Manager --}}
    <x-resellerhub::card
        class="p-5 sm:p-8 space-y-6 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800">
        <div
            class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-800 flex-wrap gap-4">
            <div class="flex items-center gap-3">
                <span
                    class="p-2.5 bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 rounded-2xl shadow-xs border border-indigo-100/60 dark:border-indigo-900/40">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-base font-black text-gray-900 dark:text-white">مراحل احراز هویت، ترتیب و مجوزهای هر
                        مرحله</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">با کشیدن و رها کردن (Drag & Drop) ترتیب
                        مراحل را تغییر دهید یا از قالب‌های پیشنهادی استفاده کنید.</p>
                </div>
            </div>

            <button type="button" @click="openCreate()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black rounded-xl shadow-xs transition-all active:scale-95 cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>افزودن مرحله سفارشی جدید</span>
            </button>
        </div>

        {{-- Suggested Presets Strip (Like Tour Presets) --}}
        <div class="space-y-2.5">
            <span class="text-[11px] font-black text-gray-500 dark:text-gray-400 block">قالب‌های پیشنهادی آماده (کلیک برای افزودن سریع):</span>
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                @foreach($kycPresets as $preset)
                    <button type="button"
                            @click="openCreate({{ \Illuminate\Support\Js::from($preset) }})"
                            class="group text-right p-3.5 rounded-2xl border border-dashed border-gray-200 dark:border-gray-700 hover:border-indigo-400 dark:hover:border-indigo-500 bg-gray-50/50 dark:bg-gray-800/40 hover:bg-indigo-50/40 dark:hover:bg-indigo-950/30 transition-all cursor-pointer flex items-start gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-black text-gray-800 dark:text-gray-100 group-hover:text-indigo-700 dark:group-hover:text-indigo-300 truncate">{{ $preset['name'] }}</p>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 line-clamp-2">{{ $preset['description'] }}</p>
                        </div>
                        <span class="text-indigo-500 opacity-60 group-hover:opacity-100 shrink-0 mt-0.5">+</span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Draggable Stages List --}}
        <div class="space-y-3" x-ref="kycTiersList" x-init="initSortable()">
            @forelse($kycTiers as $tier)
                @php
                    $sw = $colorSwatches[$tier->color] ?? $colorSwatches['indigo'];
                    $tierJson = [
                        'id' => $tier->id,
                        'level' => $tier->level,
                        'name' => $tier->name,
                        'description' => $tier->description,
                        'requires_manual_review' => $tier->requires_manual_review,
                        'required_contract_template_id' => $tier->required_contract_template_id,
                        'is_active' => $tier->is_active,
                        'unlocked_capabilities' => array_values(array_diff($tier->unlocked_capabilities ?? [], $hiddenCapabilities)),
                    ];
                @endphp
                <div data-tier-id="{{ $tier->id }}"
                     class="group relative bg-white dark:bg-gray-800 rounded-2xl border-2 transition-all duration-200 p-4 sm:p-5 shadow-xs {{ $tier->is_active ? 'border-gray-200/90 dark:border-gray-700 hover:border-indigo-400 dark:hover:border-indigo-500' : 'border-dashed border-gray-300 dark:border-gray-700 opacity-60' }}">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="flex items-start gap-3.5 min-w-0 flex-1">
                            {{-- Drag Handle (locked for mandatory Stage 1) --}}
                            @if((int) $tier->level === 1)
                                <div
                                    class="p-2 rounded-xl text-indigo-400 bg-indigo-50/60 dark:bg-indigo-950/40 shrink-0 mt-0.5"
                                    title="مرحله ۱ پایه است و همیشه اول می‌ماند">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                    </svg>
                                </div>
                            @else
                                <div
                                    class="kyc-drag-handle p-2 rounded-xl text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 cursor-grab active:cursor-grabbing shrink-0 mt-0.5"
                                    title="جابجایی ترتیب مرحله">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                        <path
                                            d="M7 4a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zm0 6a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zm-1.5 7.5a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM16 4a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zm-1.5 7.5a1.5 1.5 0 100-3 1.5 1.5 0 000 3zm1.5 4.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"/>
                                    </svg>
                                </div>
                            @endif

                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg border text-[11px] font-black {{ $tier->badgeClasses() }}">
                                        <span class="w-2 h-2 rounded-full {{ $sw['dot'] }}"></span>
                                        مرحله {{ reseller_fa_num($tier->level) }}
                                    </span>
                                    <h3 class="text-sm font-black text-gray-900 dark:text-white">{{ $tier->name }}</h3>
                                    <span
                                        class="px-2 py-0.5 rounded-md text-[10px] font-bold {{ $tier->requires_manual_review ? 'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300' : 'bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300' }}">
                                        {{ $tier->requires_manual_review ? 'تایید دستی مدیر' : 'تایید خودکار' }}
                                    </span>
                                    @if($tier->required_contract_template_id)
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200 dark:bg-sky-950/40 dark:text-sky-300">
                                            قرارداد: {{ $contractTemplateNames[$tier->required_contract_template_id] ?? ('#' . $tier->required_contract_template_id) }}
                                        </span>
                                    @endif
                                    @if(!$tier->is_active)
                                        <span
                                            class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-gray-100 text-gray-500">غیرفعال</span>
                                    @endif
                                </div>

                                @if($tier->description)
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $tier->description }}</p>
                                @endif

                                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                    @forelse(array_diff($tier->unlocked_capabilities ?? [], $hiddenCapabilities) as $capKey)
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50/80 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/50 text-[11px] font-bold">
                                            <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24"
                                                 stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span>{{ $capabilityMap[$capKey] ?? $capKey }}</span>
                                        </span>
                                    @empty
                                        <span
                                            class="text-[11px] text-gray-400">فقط ثبت هویت (بدون باز کردن قابلیت مالی)</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        {{-- Sleek Icon Actions (Edit + Delete) --}}
                        <div class="flex items-center gap-2 shrink-0 justify-end">
                            <button type="button"
                                    @click="openEdit({{ \Illuminate\Support\Js::from($tierJson) }}, '{{ route('reseller.kyc.tiers.update', $tier->id) }}')"
                                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-gray-50 hover:bg-indigo-50 dark:bg-gray-700/60 dark:hover:bg-indigo-950/60 text-gray-700 hover:text-indigo-700 dark:text-gray-200 dark:hover:text-indigo-300 border border-gray-200/80 dark:border-gray-600 text-xs font-bold transition-all cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                </svg>
                                <span>ویرایش</span>
                            </button>

                            @if((int) $tier->level > 1)
                                <button type="button"
                                        @click="openDelete({{ \Illuminate\Support\Js::from($tier->name) }}, '{{ route('reseller.kyc.tiers.destroy', $tier->id) }}')"
                                        class="p-2 rounded-xl text-gray-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 border border-transparent hover:border-rose-200/80 dark:hover:border-rose-800/50 transition-all cursor-pointer"
                                        title="حذف مرحله">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            @else
                                <span
                                    class="px-2.5 py-1.5 rounded-xl bg-gray-100 dark:bg-gray-700/60 text-gray-500 dark:text-gray-400 text-[11px] font-bold">مرحله پایه</span>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div
                    class="p-8 rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-700 text-center text-xs text-gray-500">
                    هنوز مرحله‌ای تعریف نشده است. از قالب‌های پیشنهادی بالا یا دکمه «افزودن مرحله سفارشی جدید» شروع
                    کنید.
                </div>
            @endforelse
        </div>
    </x-resellerhub::card>

    {{-- 3. Custom Fields Mapped to Stages --}}
    <x-resellerhub::card
        class="p-5 sm:p-6 space-y-5 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800">
        <div
            class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-gray-100 dark:border-gray-800">
            <div>
                <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">فیلدها و مدارک اختصاصی هر
                    مرحله</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">فیلدهای متنی یا آپلود فایل (تصویر/PDF) را
                    برای هر مرحله تعریف کنید.</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('admin.custom-fields.index', ['tab' => 'sub_account']) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 h-10 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-gray-800 text-slate-700 dark:text-gray-200 border border-slate-200/80 dark:border-gray-700 text-xs font-bold">
                    مدیریت پیشرفته فیلدها
                </a>
                <a href="{{ route('admin.custom-fields.create', ['entity_type' => 'sub_account']) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black">
                    + افزودن فیلد جدید
                </a>
            </div>
        </div>

        @if($subAccountCustomFields->isEmpty())
            <div
                class="p-6 rounded-2xl bg-gray-50/70 dark:bg-gray-900/30 border border-dashed border-gray-200 dark:border-gray-700 text-center text-xs text-gray-500">
                هنوز فیلد احراز هویتی تعریف نشده است.
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-gray-200/80 dark:border-gray-700/60">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-right text-xs">
                    <thead class="bg-gray-50 dark:bg-gray-800/60 text-gray-600 dark:text-gray-300 font-bold">
                    <tr>
                        <th class="px-4 py-3">عنوان فیلد</th>
                        <th class="px-4 py-3">شناسه سیستمی</th>
                        <th class="px-4 py-3 text-center">نوع ورودی</th>
                        <th class="px-4 py-3 text-center">الزام</th>
                        <th class="px-4 py-3 text-left">عملیات</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900/40">
                    @foreach($subAccountCustomFields as $field)
                        <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-800/40">
                            <td class="px-4 py-3 font-bold text-gray-900 dark:text-white">{{ $field->label }}</td>
                            <td class="px-4 py-3 text-gray-500 dir-ltr text-right">{{ $field->field_name }}</td>
                            <td class="px-4 py-3 text-center font-bold text-gray-600 dark:text-gray-300">{{ $fieldTypePersian[$field->field_type] ?? $field->field_type }}</td>
                            <td class="px-4 py-3 text-center">
                                    <span
                                        class="inline-flex px-2 py-0.5 rounded-md text-[11px] font-bold {{ $field->is_required ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-gray-100 text-gray-600' }}">
                                        {{ $field->is_required ? 'اجباری' : 'اختیاری' }}
                                    </span>
                            </td>
                            <td class="px-4 py-3 text-left">
                                <a href="{{ route('admin.custom-fields.edit', $field) }}" target="_blank"
                                   class="text-indigo-600 hover:underline font-bold">ویرایش</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-resellerhub::card>

    {{-- Add / Edit Stage Modal (Matching Tour Modal Style) --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="modalOpen = false"></div>
        <div class="flex min-h-screen items-center justify-center p-4">
            <div
                class="relative w-full max-w-2xl rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-2xl overflow-hidden text-right">
                <div
                    class="px-6 py-4 bg-gray-50/80 dark:bg-gray-900/50 border-b border-gray-200/80 dark:border-gray-700 flex items-center justify-between">
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white"
                        x-text="isEdit ? 'ویرایش مرحله احراز هویت' : 'افزودن مرحله احراز هویت جدید'"></h3>
                    <button type="button" @click="modalOpen = false"
                            class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200/60 dark:hover:bg-gray-700 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form method="POST" :action="formAction" class="p-6 space-y-5">
                    @csrf
                    <template x-if="isEdit"><input type="hidden" name="_method" value="PUT"></template>

                    {{-- Live Interactive Stage Preview --}}
                    <div
                        class="p-3.5 rounded-2xl bg-gradient-to-l from-indigo-50/70 to-gray-50/80 dark:from-indigo-950/40 dark:to-gray-900/50 border border-indigo-100 dark:border-indigo-900/50 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs font-black text-gray-800 dark:text-gray-100 shrink-0">
                                <span>مرحله <span x-text="form.level || 1"></span></span>
                            </span>
                            <span class="text-xs sm:text-sm font-black text-gray-900 dark:text-white truncate"
                                  x-text="form.name || 'عنوان مرحله را وارد کنید...'"></span>
                        </div>
                        <div
                            class="flex items-center gap-2 text-[11px] font-bold text-gray-500 dark:text-gray-400 shrink-0">
                            <span x-show="form.required_contract_template_id"
                                  class="px-2 py-0.5 rounded-md bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800">
                                قرارداد
                            </span>
                            <span
                                class="px-2 py-0.5 rounded-md bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                                <span x-text="form.unlocked_capabilities.length"></span> مجوز
                            </span>
                            <span
                                class="px-2 py-0.5 rounded-md bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                                <span x-text="form.selected_field_ids.length"></span> فیلد
                            </span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">عنوان مرحله
                            *</label>
                        <input type="text" name="name" x-model="form.name" required
                               placeholder="مثلاً: مرحله ۱ — آپلود کارت ملی"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-xs font-bold">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">توضیحات راهنما
                            برای زیرمجموعه</label>
                        <textarea name="description" rows="2" x-model="form.description"
                                  class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-xs"></textarea>
                    </div>

                    {{-- Permissions / Capabilities Grid + Custom Permission Input --}}
                    <div class="space-y-2.5">
                        <label class="block text-xs font-black text-gray-800 dark:text-gray-200">مجوزها و قابلیت‌هایی که
                            با این مرحله باز می‌شوند:</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($kycCapabilities as $cap)
                                <button type="button" @click="toggleCap('{{ $cap->value }}')"
                                        :disabled="isCapabilityLocked('{{ $cap->value }}')"
                                        :class="isCapabilityLocked('{{ $cap->value }}')
                                            ? 'bg-gray-100/80 dark:bg-gray-900/60 border-gray-200 dark:border-gray-700 text-gray-400 dark:text-gray-500 cursor-not-allowed'
                                            : (form.unlocked_capabilities.includes('{{ $cap->value }}')
                                                ? 'bg-indigo-50 dark:bg-indigo-950/60 border-indigo-400 text-indigo-900 dark:text-indigo-200'
                                                : 'bg-gray-50/70 dark:bg-gray-900/40 border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300')"
                                        class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl border text-xs font-bold transition-all cursor-pointer text-right disabled:cursor-not-allowed">
                                    <span class="flex items-center gap-1.5 min-w-0">
                                        <span class="truncate">{{ $cap->label() }}</span>
                                        <span x-show="isCapabilityLocked('{{ $cap->value }}')"
                                              :title="tierNameByLevel[capabilityLockedTier('{{ $cap->value }}')] || ''"
                                              class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/60 text-[10px] font-black shrink-0">
                                            <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                            مرحله <span x-text="toFa(capabilityLockedTier('{{ $cap->value }}'))"></span>
                                        </span>
                                    </span>
                                    <span class="w-5 h-5 rounded-md flex items-center justify-center border shrink-0"
                                          :class="isCapabilityLocked('{{ $cap->value }}') ? 'bg-gray-200 dark:bg-gray-700 border-gray-300 dark:border-gray-600 text-gray-500' : (form.unlocked_capabilities.includes('{{ $cap->value }}') ? 'bg-indigo-600 border-indigo-600 text-white' : 'bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-600')">
                                        <svg x-show="isCapabilityLocked('{{ $cap->value }}')"
                                             class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                        </svg>
                                        <svg x-show="!isCapabilityLocked('{{ $cap->value }}') && form.unlocked_capabilities.includes('{{ $cap->value }}')"
                                             class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="text" x-model="form.custom_cap" @keydown.enter.prevent="addCustomCap()"
                                   placeholder="افزودن کلید مجوز/پرمیشن سفارشی (مثلاً: sms.send یا booking.online)..."
                                   class="flex-1 px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-xs">
                            <button type="button" @click="addCustomCap()"
                                    class="px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-bold cursor-pointer">
                                + افزودن
                            </button>
                        </div>
                        <div class="flex flex-wrap gap-1.5"
                             x-show="form.unlocked_capabilities.filter(c => !{{ \Illuminate\Support\Js::from(array_keys($capabilityMap)) }}.includes(c)).length > 0">
                            <template
                                x-for="cap in form.unlocked_capabilities.filter(c => !{{ \Illuminate\Support\Js::from(array_keys($capabilityMap)) }}.includes(c))"
                                :key="cap">
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 text-[11px] font-bold">
                                    <span x-text="cap"></span>
                                    <button type="button" @click="toggleCap(cap)"
                                            class="hover:text-rose-600 cursor-pointer">✕</button>
                                </span>
                            </template>
                        </div>
                        <template x-for="cap in form.unlocked_capabilities" :key="cap">
                            <input type="hidden" name="unlocked_capabilities[]" :value="cap">
                        </template>
                    </div>

                    {{-- Pick Existing Sub-Account Custom Fields and Contract for This Stage --}}
                    <div class="space-y-3 pt-3 border-t border-gray-100 dark:border-gray-700">
                        <input type="hidden" name="sync_stage_fields" value="1">
                        <input type="hidden" name="required_contract_template_id" :value="form.required_contract_template_id">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <label class="text-xs font-black text-gray-800 dark:text-gray-200">انتخاب قرارداد احراز هویت، فیلدها و
                                    مدارک این مرحله:</label>
                                <span
                                    class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-black"
                                    x-show="form.selected_field_ids.length > 0">
                                    <span x-text="form.selected_field_ids.length"></span> انتخاب شده
                                </span>
                            </div>
                            <div class="flex items-center gap-3">
                                <a href="{{ route('admin.custom-fields.create', ['entity_type' => 'sub_account']) }}"
                                   target="_blank"
                                   class="text-xs font-black text-indigo-600 hover:underline">+ تعریف فیلد جدید</a>
                                @if(\Illuminate\Support\Facades\Route::has('user.contracts.templates.create'))
                                    <a href="{{ route('user.contracts.templates.create', ['entity_type' => 'user', 'purpose' => 'kyc']) }}"
                                       target="_blank" rel="noopener"
                                       class="text-xs font-black text-sky-600 hover:underline">+ قرارداد کاربر</a>
                                    @if($kycContractCanUseSubAccount)
                                        <a href="{{ route('user.contracts.templates.create', ['entity_type' => 'sub_account', 'purpose' => 'kyc']) }}"
                                           target="_blank" rel="noopener"
                                           class="text-xs font-black text-emerald-600 hover:underline">+ قرارداد زیرمجموعه</a>
                                    @endif
                                    <button type="button" onclick="window.location.reload()" title="بازخوانی لیست قراردادها"
                                            class="text-xs font-black text-gray-500 hover:text-indigo-600 dark:text-gray-400 cursor-pointer">↻</button>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-52 overflow-y-auto">
                            {{-- Contract is a selectable requirement alongside fields/docs, so it can be the only item of a stage --}}
                            @forelse($kycContractTemplates as $tpl)
                                @php $contractTier = $contractTierByTemplateId[(int) $tpl->id] ?? null; @endphp
                                <button type="button" @click="toggleContract({{ (int) $tpl->id }})"
                                        :class="form.required_contract_template_id === '{{ (int) $tpl->id }}'
                                            ? 'bg-sky-50 dark:bg-sky-950/50 border-sky-400 text-sky-900 dark:text-sky-200'
                                            : 'bg-gray-50/70 dark:bg-gray-900/40 border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:border-sky-300 dark:hover:border-sky-700'"
                                        class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl border text-xs font-bold transition-all text-right">
                                    <div class="min-w-0">
                                        <span class="flex items-center gap-1.5 min-w-0">
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-md bg-sky-100 dark:bg-sky-900/60 text-sky-700 dark:text-sky-300 text-[10px] font-black shrink-0">قرارداد</span>
                                            <span class="block truncate">{{ $tpl->name }}</span>
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-md border text-[10px] font-black shrink-0 {{ ($tpl->entity_type ?? 'user') === 'sub_account' ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800' : 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800' }}">
                                                {{ ($tpl->entity_type ?? 'user') === 'sub_account' ? 'برای زیرمجموعه' : 'برای کاربر' }}
                                            </span>
                                            @if($contractTier !== null)
                                                <span x-show="contractUsedTier({{ (int) $tpl->id }}) !== null"
                                                      :title="tierNameByLevel[contractUsedTier({{ (int) $tpl->id }})] || ''"
                                                      class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/60 text-[10px] font-black shrink-0">
                                                    <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    مرحله <span x-text="toFa(contractUsedTier({{ (int) $tpl->id }}))"></span>
                                                </span>
                                            @endif
                                        </span>
                                        <span class="text-[11px] opacity-75">امضای قرارداد پیش از تایید این مرحله · غیرفعال شدن تایید خودکار</span>
                                    </div>
                                    <span
                                        class="w-5 h-5 rounded-md flex items-center justify-center border shrink-0"
                                        :class="form.required_contract_template_id === '{{ (int) $tpl->id }}' ? 'bg-sky-600 border-sky-600 text-white' : 'bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-600'">
                                        <svg x-show="form.required_contract_template_id === '{{ (int) $tpl->id }}'"
                                             class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor" stroke-width="3">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </span>
                                </button>
                            @empty
                                <div class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl border border-dashed border-sky-200 dark:border-sky-800/70 bg-sky-50/40 dark:bg-sky-950/20 text-xs text-right">
                                    <div class="min-w-0">
                                        <span class="block font-bold text-gray-700 dark:text-gray-300">قرارداد</span>
                                        <span class="text-[11px] text-gray-500 dark:text-gray-400">قالب قرارداد فعالی با هدف احراز هویت وجود ندارد.</span>
                                    </div>
                                    @if(\Illuminate\Support\Facades\Route::has('user.contracts.templates.create'))
                                        <a href="{{ route('user.contracts.templates.create', ['entity_type' => 'user', 'purpose' => 'kyc']) }}"
                                           target="_blank" rel="noopener"
                                           class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-black transition-colors">
                                            + ساخت قرارداد
                                        </a>
                                    @endif
                                </div>
                            @endforelse

                            @forelse($subAccountCustomFields as $cf)
                                @php $assignedTier = $fieldTierById[(int) $cf->id] ?? null; @endphp
                                <button type="button" @click="toggleFieldId({{ (int) $cf->id }})"
                                        :disabled="isFieldLocked({{ (int) $cf->id }})"
                                        :class="isFieldLocked({{ (int) $cf->id }})
                                            ? 'bg-gray-100/80 dark:bg-gray-900/60 border-gray-200 dark:border-gray-700 text-gray-400 dark:text-gray-500 cursor-not-allowed'
                                            : (form.selected_field_ids.includes({{ (int) $cf->id }})
                                                ? 'bg-emerald-50 dark:bg-emerald-950/50 border-emerald-400 text-emerald-900 dark:text-emerald-200'
                                                : 'bg-gray-50/70 dark:bg-gray-900/40 border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300')"
                                        class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl border text-xs font-bold transition-all text-right disabled:cursor-not-allowed">
                                    <div class="min-w-0">
                                        <span class="flex items-center gap-1.5 min-w-0">
                                            <span class="block truncate">{{ $cf->label }}</span>
                                            @if($assignedTier !== null)
                                                <span x-show="isFieldLocked({{ (int) $cf->id }})"
                                                      title="{{ $tierNameMap[$assignedTier] ?? '' }}"
                                                      class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/60 text-[10px] font-black shrink-0">
                                                    <svg class="w-2.5 h-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                                    مرحله {{ reseller_fa_num($assignedTier) }}
                                                </span>
                                            @endif
                                        </span>
                                        <span
                                            class="text-[11px] opacity-75">{{ $fieldTypePersian[$cf->field_type] ?? $cf->field_type }}@if($cf->is_required)
                                                · اجباری
                                            @endif</span>
                                    </div>
                                    <span
                                        class="w-5 h-5 rounded-md flex items-center justify-center border shrink-0"
                                        :class="isFieldLocked({{ (int) $cf->id }}) ? 'bg-gray-200 dark:bg-gray-700 border-gray-300 dark:border-gray-600 text-gray-500' : (form.selected_field_ids.includes({{ (int) $cf->id }}) ? 'bg-emerald-600 border-emerald-600 text-white' : 'bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-600')">
                                        <svg x-show="isFieldLocked({{ (int) $cf->id }})"
                                             class="w-3 h-3" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor" stroke-width="2.4">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                        </svg>
                                        <svg x-show="!isFieldLocked({{ (int) $cf->id }}) && form.selected_field_ids.includes({{ (int) $cf->id }})"
                                             class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor" stroke-width="3">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </span>
                                </button>
                            @empty
                                <div class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl border border-dashed border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/40 text-xs text-right">
                                    <div class="min-w-0">
                                        <span class="block font-bold text-gray-500 dark:text-gray-400">فیلد / مدرک</span>
                                        <span class="text-[11px] text-gray-400">هنوز فیلد احراز هویتی تعریف نشده است.</span>
                                    </div>
                                    <a href="{{ route('admin.custom-fields.create', ['entity_type' => 'sub_account']) }}"
                                       target="_blank" rel="noopener"
                                       class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-[11px] font-black transition-colors">
                                        + تعریف فیلد
                                    </a>
                                </div>
                            @endforelse
                        </div>

                        <template x-for="fid in form.selected_field_ids" :key="fid">
                            <input type="hidden" name="selected_field_ids[]" :value="fid">
                        </template>
                    </div>

                    {{-- Checkboxes --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <label
                            class="flex items-center gap-2.5 p-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-900/40 cursor-pointer">
                            <input type="hidden" name="requires_manual_review" value="0">
                            <input type="checkbox" name="requires_manual_review" value="1"
                                   x-model="form.requires_manual_review"
                                   class="w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500">
                            <span
                                class="text-xs font-bold text-gray-800 dark:text-gray-200">نیاز به تایید دستی مدیر</span>
                        </label>
                        <label x-show="!(isEdit && Number(form.level) === 1)"
                               class="flex items-center gap-2.5 p-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-900/40 cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" x-model="form.is_active"
                                   class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500">
                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200">مرحله فعال باشد</span>
                        </label>
                    </div>

                    <div
                        class="flex items-center justify-end gap-2.5 pt-4 border-t border-gray-100 dark:border-gray-700">
                        <button type="button" @click="modalOpen = false"
                                class="px-4 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold cursor-pointer">
                            انصراف
                        </button>
                        <button type="submit"
                                class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black shadow-xs cursor-pointer">
                            ذخیره مرحله
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Clean Delete Confirmation Modal --}}
    <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="deleteModalOpen = false"></div>
        <div class="flex min-h-screen items-center justify-center p-4">
            <div
                class="relative w-full max-w-md rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-2xl p-6 text-center space-y-4">
                <div
                    class="w-12 h-12 mx-auto rounded-2xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white">حذف مرحله احراز هویت</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">آیا از حذف «<span
                            class="font-bold text-gray-800 dark:text-gray-200" x-text="deleteName"></span>» مطمئن هستید؟
                    </p>
                </div>
                <form method="POST" :action="deleteAction" class="flex items-center justify-center gap-2.5 pt-2">
                    @csrf
                    @method('DELETE')
                    <button type="button" @click="deleteModalOpen = false"
                            class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold cursor-pointer">
                        انصراف
                    </button>
                    <button type="submit"
                            class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black cursor-pointer">
                        بله، حذف شود
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

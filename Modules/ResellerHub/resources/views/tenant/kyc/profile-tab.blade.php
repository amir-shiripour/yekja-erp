@php
    use App\Models\CustomUserField;
    use App\Models\UserCustomValue;
    use App\Tenancy\TenantManager;
    use Modules\ResellerHub\App\Enums\KycCapability;
    use Modules\ResellerHub\App\Models\ResellerKycSubmission;
    use Modules\ResellerHub\App\Services\Kyc\KycGateService;
    use Modules\ContractForge\App\Models\Contract;

    $kycTenant = app(TenantManager::class)->getTenant();
    $kycGate = app(KycGateService::class);
    $currentLevel = $kycTenant ? (int) ($kycTenant->kyc_level ?? 0) : 0;
    $currentTierLabel = $kycGate->currentTierLabel($kycTenant);
    $activeTiers = $kycTenant ? $kycGate->getActiveTiers($kycTenant->reseller_id) : collect();
    $maxLevel = max(1, (int) ($activeTiers->max('level') ?? 1));
    $progressPct = min(100, (int) round(($currentLevel / $maxLevel) * 100));
    $maxAttemptsPerTier = $kycTenant ? $kycGate->maxAttemptsPerTier($kycTenant->reseller_id) : null;

    $kycSubmissions = ($kycTenant && \Illuminate\Support\Facades\Schema::hasTable('reseller_kyc_submissions'))
        ? ResellerKycSubmission::query()
            ->forTenant($kycTenant->id)
            ->latest('id')
            ->get()
        : collect();

    // Stage contracts are loaded in one query and always tenant-scoped by the
    // submission itself; the model is only touched when ContractForge exists.
    $kycContracts = collect();
    if (class_exists(Contract::class) && $kycSubmissions->whereNotNull('contract_id')->isNotEmpty()) {
        $kycContracts = Contract::query()
            ->whereIn('id', $kycSubmissions->pluck('contract_id')->filter()->all())
            ->where('tenant_id', (int) $kycTenant?->id)
            ->get()
            ->keyBy('id');
    }

    $allSubAccountFields = CustomUserField::withoutGlobalScopes()
        ->forSubAccounts()
        ->orderBy('sort_order')
        ->get();
    $hasAnyAssignedTier = $allSubAccountFields->contains(fn($f) => $f->kyc_tier !== null);
    $fieldsByTier = $hasAnyAssignedTier
        ? $allSubAccountFields->filter(fn($f) => $f->kyc_tier !== null)->groupBy(fn($f) => (int) $f->kyc_tier)
        : collect([1 => $allSubAccountFields]);

    $existingUserValues = auth()->check()
        ? UserCustomValue::where('user_id', auth()->id())->pluck('value', 'field_name')->all()
        : [];

    $hiddenCapabilities = ['sms.bulk', 'client.wallet'];
    $capLabels = [];
    foreach (KycCapability::cases() as $c) {
        $capLabels[$c->value] = $c->label();
    }
    $fieldTypeLabels = [
        'text' => 'متن',
        'number' => 'عدد',
        'image' => 'تصویر',
        'video' => 'ویدیو',
        'file' => 'فایل',
        'textarea' => 'متن',
        'date' => 'تاریخ',
        'email' => 'ایمیل',
        'tel' => 'تلفن',
        'select' => 'انتخابی',
    ];
    $capabilitiesSummary = $kycGate->summaryForTenant($kycTenant);

    $tiersModalData = $activeTiers->mapWithKeys(function ($t) use ($fieldsByTier, $existingUserValues) {
        $lvl = (int) $t->level;
        $flds = ($fieldsByTier->get($lvl) ?? collect())->map(fn($f) => [
            'field_name' => $f->field_name,
            'label' => $f->label,
            'field_type' => strtolower((string) ($f->field_type ?? 'text')),
            'is_required' => (bool) $f->is_required,
            'value' => $existingUserValues[$f->field_name] ?? '',
        ])->values()->all();

        return [$lvl => [
            'level' => $lvl,
            'name' => $t->name,
            'description' => $t->description,
            'requires_manual_review' => (bool) $t->requires_manual_review,
            'action' => route('tenant.kyc.submit', $lvl),
            'fields' => $flds,
        ]];
    })->all();
@endphp

<div x-show="activeTab === 'kyc'" x-cloak
     x-data="{
        upgradeModalOpen: false,
        activeTierData: null,
        tiersMap: {{ \Illuminate\Support\Js::from($tiersModalData) }},
        openUpgradeModal(level) {
            this.activeTierData = this.tiersMap[level] || null;
            if (this.activeTierData) this.upgradeModalOpen = true;
        }
     }"
     class="max-w-5xl mx-auto space-y-5">

    {{-- Flash Alerts --}}
    @if(session('success'))
        <div
            class="px-4 py-3 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 text-xs font-semibold flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('warning'))
        <div
            class="px-4 py-3 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-800/60 text-amber-800 dark:text-amber-300 text-xs font-semibold">
            {{ session('warning') }}
        </div>
    @endif
    @if($errors->any())
        <div
            class="px-4 py-3 rounded-xl bg-rose-50/70 dark:bg-rose-950/30 border border-rose-200/70 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 text-xs font-semibold">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 1. Minimal Summary Card --}}
    <div
        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/70 divide-y divide-gray-100 dark:divide-gray-700/60">
        <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1 min-w-0">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white">احراز هویت سامانه</h2>
                    <span
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $currentLevel > 0 ? 'bg-emerald-50/70 text-emerald-700 border-emerald-200/70 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-gray-100 text-gray-600 border-gray-200 dark:bg-gray-700/60 dark:text-gray-300 dark:border-gray-600' }}">
                        <span
                            class="w-1.5 h-1.5 rounded-full {{ $currentLevel > 0 ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                        {{ $currentTierLabel }}
                    </span>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">با تکمیل هر سطح، امکانات مالی و عملیاتی متناظر
                    به‌صورت خودکار فعال می‌شوند.</p>
            </div>

            <div class="w-full sm:w-44 shrink-0 space-y-1.5">
                <div class="flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400">
                    <span>پیشرفت کل</span>
                    <span class="font-bold text-gray-700 dark:text-gray-200">{{ reseller_fa_num($progressPct) }}٪</span>
                </div>
                <div class="w-full h-1.5 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                    <div class="h-full rounded-full bg-indigo-600 transition-all duration-300"
                         style="width: {{ $progressPct }}%"></div>
                </div>
            </div>
        </div>

        {{-- Compact Capabilities Strip --}}
        <div class="px-5 py-3.5 bg-gray-50/50 dark:bg-gray-900/20 flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-semibold text-gray-400 ml-1">وضعیت امکانات:</span>
            @foreach($capabilitiesSummary as $cap)
                <span
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-medium {{ $cap['allowed'] ? 'bg-white dark:bg-gray-800 border-gray-200/80 dark:border-gray-700 text-gray-700 dark:text-gray-200' : 'bg-transparent border-dashed border-gray-200 dark:border-gray-700 text-gray-400 dark:text-gray-500' }}">
                    <span
                        class="w-1.5 h-1.5 rounded-full {{ $cap['allowed'] ? 'bg-emerald-500' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                    <span>{{ $cap['label'] }}</span>
                </span>
            @endforeach
        </div>
    </div>

    {{-- 2. Minimal Stages List --}}
    <div
        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/70 divide-y divide-gray-100 dark:divide-gray-700/60 overflow-hidden">
        @php $prevLvl = 0; @endphp
        @foreach($activeTiers as $tier)
            @php
                $lvl = (int) $tier->level;
                $tierSubs = $kycSubmissions->where('tier', $lvl);
                $latestSub = $tierSubs->first();
                $usedAttempts = $tierSubs->count();
                $remainingAttempts = $maxAttemptsPerTier !== null ? max(0, $maxAttemptsPerTier - $usedAttempts) : null;
                $attemptsExhausted = $remainingAttempts !== null && $remainingAttempts <= 0;
                $isApproved = $currentLevel >= $lvl;
                $isPending = !$isApproved && $latestSub && $latestSub->isPending();
                $isRejected = !$isApproved && !$isPending && $latestSub && in_array($latestSub->status, ['rejected', 'revoked'], true);
                $isLocked = !$isApproved && $prevLvl > 0 && $currentLevel < $prevLvl;
                $tierFields = $fieldsByTier->get($lvl, collect());
                $prevLvl = $lvl;
            @endphp

            <div
                class="p-4 sm:px-5 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-colors {{ $isLocked ? 'opacity-60' : 'hover:bg-gray-50/50 dark:hover:bg-gray-900/20' }}">
                <div class="flex items-start gap-3.5 min-w-0 flex-1">
                    {{-- Step Indicator Circle --}}
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold shrink-0 mt-0.5 border
                        {{ $isApproved
                            ? 'bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-800'
                            : ($isPending
                                ? 'bg-amber-50 text-amber-600 border-amber-200 dark:bg-amber-950/40 dark:text-amber-400 dark:border-amber-800'
                                : ($isLocked
                                    ? 'bg-gray-50 text-gray-400 border-gray-200 dark:bg-gray-800 dark:border-gray-700'
                                    : 'bg-indigo-50 text-indigo-600 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-400 dark:border-indigo-800')) }}">
                        @if($isApproved)
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        @else
                            {{ reseller_fa_num($lvl) }}
                        @endif
                    </div>

                    <div class="min-w-0 flex-1 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white">{{ $tier->name }}</h3>

                            @if($isApproved)
                                <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">· تایید شده</span>
                            @elseif($isPending)
                                <span
                                    class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-600 dark:text-amber-400">
                                    · <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span> در حال بررسی
                                </span>
                            @elseif($isRejected)
                                <span class="text-[11px] font-semibold text-rose-600 dark:text-rose-400">· رد شده</span>
                            @elseif($isLocked)
                                <span class="text-[11px] text-gray-400">· نیازمند تکمیل مرحله قبل</span>
                            @endif
                        </div>

                        @if($tier->description)
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $tier->description }}</p>
                        @endif

                        @if($isRejected && $latestSub?->rejection_reason)
                            <p class="text-xs text-rose-600 dark:text-rose-400 bg-rose-50/70 dark:bg-rose-950/30 border border-rose-200/60 dark:border-rose-900/50 rounded-lg px-3 py-1.5">
                                دلیل: {{ $latestSub->rejection_reason }}
                            </p>
                        @endif

                        @if($tier->required_contract_template_id)
                            @php
                                $tierContract = $latestSub?->contract_id ? $kycContracts->get($latestSub->contract_id) : null;
                                $contractStatusLabels = [
                                    'draft' => 'پیش‌نویس',
                                    'active' => 'در انتظار امضا',
                                    'pending_signature' => 'در انتظار امضا',
                                    'signed' => 'امضا شده',
                                    'cancelled' => 'لغو شده',
                                ];
                            @endphp
                            <div class="flex flex-wrap items-center gap-2 text-[11px] text-gray-500 dark:text-gray-400">
                                <span class="text-gray-400">قرارداد الزامی:</span>
                                @if($tierContract)
                                    <span class="px-2 py-0.5 rounded-md bg-gray-100/80 dark:bg-gray-700/60 text-gray-700 dark:text-gray-200 font-medium">
                                        {{ $tierContract->contract_number }} — {{ $contractStatusLabels[$tierContract->status] ?? $tierContract->status }}
                                    </span>
                                    @if($tierContract->status !== 'signed' && \Illuminate\Support\Facades\Route::has('user.contracts.show'))
                                        {{-- The signing wizard lives in the profile contracts tab; link straight
                                             into it and auto-open this contract's modal. Linking to the read-only
                                             show route also got blocked by the module quota middleware for
                                             KYC-only tenants (no contractforge package) and bounced to the tour. --}}
                                        <a href="{{ route('profile.show', ['active_tab' => 'contracts', 'sign_contract' => $tierContract->id]) }}"
                                           data-kyc-sign-contract="{{ $tierContract->id }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold">
                                            امضای قرارداد
                                        </a>
                                    @endif
                                @else
                                    <span>پس از ارسال درخواست، قرارداد برای امضا صادر می‌شود.</span>
                                @endif
                            </div>
                        @endif

                        {{-- Compact Meta Row: Unlocks + Required Fields --}}
                        <div
                            class="flex flex-wrap items-center gap-x-4 gap-y-1.5 pt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                            @if(!empty(array_diff($tier->unlocked_capabilities, $hiddenCapabilities)))
                                <span class="inline-flex items-center gap-1 flex-wrap">
                                    <span class="text-gray-400">باز شدن:</span>
                                    @foreach(array_diff($tier->unlocked_capabilities, $hiddenCapabilities) as $ck)
                                        <span
                                            class="px-2 py-0.5 rounded-md bg-gray-100/80 dark:bg-gray-700/60 text-gray-700 dark:text-gray-200 font-medium">
                                            {{ $capLabels[$ck] ?? $ck }}
                                        </span>
                                    @endforeach
                                </span>
                            @endif

                            @if($tierFields->isNotEmpty())
                                <span class="inline-flex items-center gap-1 flex-wrap">
                                    <span class="text-gray-400">مدارک:</span>
                                    <span>{{ $tierFields->map(fn($f) => $f->label)->implode('، ') }}</span>
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Compact Action Button + Remaining Attempts Counter --}}
                <div class="shrink-0 flex flex-col sm:items-end justify-center gap-1.5">
                    @if($isPending)
                        <span
                            class="px-3 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200/70 dark:border-amber-800/50 text-amber-700 dark:text-amber-300 text-xs font-semibold">
                            در انتظار تایید
                        </span>
                    @elseif($isLocked)
                        <span
                            class="px-3 py-1.5 rounded-xl bg-gray-50 dark:bg-gray-800 border border-gray-200/70 dark:border-gray-700 text-gray-400 text-xs font-medium">
                            قفل شده
                        </span>
                    @elseif($attemptsExhausted && !$isApproved)
                        <span
                            class="px-3 py-1.5 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200/70 dark:border-rose-800/50 text-rose-700 dark:text-rose-300 text-xs font-semibold">
                            سقف ارسال تکمیل شد
                        </span>
                    @elseif($isApproved)
                        @if(!$attemptsExhausted)
                            <button type="button" @click="openUpgradeModal({{ $lvl }})"
                                    class="px-3.5 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white hover:bg-gray-50 dark:bg-gray-800 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-semibold transition-colors cursor-pointer">
                                ویرایش مدارک
                            </button>
                        @endif
                    @else
                        <button type="button" @click="openUpgradeModal({{ $lvl }})"
                                class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-2xs transition-colors cursor-pointer">
                            {{ $isRejected ? 'ارسال مجدد' : 'درخواست ارتقا' }}
                        </button>
                    @endif

                    @if($remainingAttempts !== null && !$isLocked && !$isPending && !$attemptsExhausted && !$isApproved)
                        <span class="text-[11px] text-gray-400 font-medium">
                            {{ reseller_fa_num($remainingAttempts) }} فرصت ارسال باقی‌مانده
                        </span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- Minimal Upgrade / Edit Modal --}}
    <div x-show="upgradeModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-xs" @click="upgradeModalOpen = false"></div>
        <div class="flex min-h-screen items-center justify-center p-4">
            <template x-if="activeTierData">
                <div
                    class="relative w-full max-w-lg rounded-2xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 shadow-xl overflow-hidden text-right">
                    <div
                        class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white truncate"
                                x-text="activeTierData.name"></h3>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 truncate"
                               x-text="activeTierData.description || 'تکمیل اطلاعات و مدارک موردنیاز'"></p>
                        </div>
                        <button type="button" @click="upgradeModalOpen = false"
                                class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer">
                            ✕
                        </button>
                    </div>

                    <form method="POST" :action="activeTierData.action" enctype="multipart/form-data">
                        @csrf
                        <div class="p-5 space-y-4 max-h-[65vh] overflow-y-auto">
                            <template x-if="activeTierData.fields.length === 0">
                                <p class="text-xs text-gray-500 text-center py-4">با تایید دکمه زیر، درخواست این مرحله
                                    ثبت می‌شود.</p>
                            </template>

                            <template x-for="fld in activeTierData.fields" :key="fld.field_name">
                                <div class="space-y-1.5">
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                        <span x-text="fld.label"></span>
                                        <span x-show="fld.is_required" class="text-rose-500">*</span>
                                    </label>

                                    <template x-if="fld.field_type === 'video'">
                                        <div>
                                            <input type="file" :name="`kycFiles[${fld.field_name}]`"
                                                   accept="video/mp4,video/webm,video/quicktime" capture="user"
                                                   :required="fld.is_required"
                                                   class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900 text-xs">
                                            <p class="text-[11px] text-gray-400 mt-1">ویدیو MP4 / WEBM / MOV (حداکثر ۲۵
                                                مگابایت)</p>
                                        </div>
                                    </template>

                                    <template x-if="fld.field_type === 'image' || fld.field_type === 'file'">
                                        <div>
                                            <input type="file" :name="`kycFiles[${fld.field_name}]`"
                                                   :accept="fld.field_type === 'image' ? '.jpg,.jpeg,.png,.webp' : '.jpg,.jpeg,.png,.webp,.pdf'"
                                                   :required="fld.is_required"
                                                   class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900 text-xs">
                                            <p class="text-[11px] text-gray-400 mt-1"
                                               x-text="fld.field_type === 'image' ? 'تصویر JPG / PNG / WEBP (حداکثر ۴ مگابایت)' : 'تصویر یا PDF (حداکثر ۴ مگابایت)'"></p>
                                        </div>
                                    </template>

                                    <template x-if="fld.field_type === 'textarea'">
                                        <textarea :name="`kycForm[${fld.field_name}]`" rows="2"
                                                  :required="fld.is_required" x-text="fld.value"
                                                  class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900 text-xs focus:bg-white focus:border-indigo-500 outline-none"></textarea>
                                    </template>

                                    <template x-if="!['video', 'image', 'file', 'textarea'].includes(fld.field_type)">
                                        <input
                                            :type="['number','date','email','tel'].includes(fld.field_type) ? fld.field_type : 'text'"
                                            :name="`kycForm[${fld.field_name}]`" :value="fld.value"
                                            :required="fld.is_required"
                                            class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900 text-xs font-medium focus:bg-white focus:border-indigo-500 outline-none">
                                    </template>
                                </div>
                            </template>
                        </div>

                        <div
                            class="px-5 py-3.5 bg-gray-50/70 dark:bg-gray-900/40 border-t border-gray-100 dark:border-gray-700 flex items-center justify-end gap-2">
                            <button type="button" @click="upgradeModalOpen = false"
                                    class="px-3.5 py-2 rounded-xl text-gray-600 dark:text-gray-300 hover:bg-gray-200/60 dark:hover:bg-gray-700 text-xs font-semibold cursor-pointer">
                                انصراف
                            </button>
                            <button type="submit"
                                    class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer"
                                    x-text="activeTierData.requires_manual_review ? 'ارسال جهت بررسی' : 'ثبت و تایید'"></button>
                        </div>
                    </form>
                </div>
            </template>
        </div>
    </div>
</div>

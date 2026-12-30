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

    // same look as x-ui.input / textarea; the modal fields keep native inputs because their names are Alpine-bound
    $kycInput = 'w-full px-4 bg-gray-50/70 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700 rounded-xl text-xs font-bold text-gray-900 dark:text-gray-100 placeholder:font-normal placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all';
    $kycFile = 'w-full rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 text-xs text-gray-600 dark:text-gray-300 file:me-3 file:h-10 file:px-4 file:border-0 file:bg-indigo-50 dark:file:bg-indigo-950/60 file:text-indigo-600 dark:file:text-indigo-400 file:text-xs file:font-bold cursor-pointer';
    $modalTitle = new \Illuminate\Support\HtmlString('<span x-text="activeTierData.name"></span>');
@endphp

<div x-show="activeTab === 'kyc'" x-cloak
     x-data="{
        upgradeModalOpen: false,
        activeTierData: null,
        tiersMap: {{ \Illuminate\Support\Js::from($tiersModalData) }},
        openUpgradeModal(level) {
            this.activeTierData = this.tiersMap[level] || null;
            if (this.activeTierData) this.upgradeModalOpen = true;
        },
        // the page behind the open window must not scroll; the gutter keeps it from shifting sideways
        lockScroll(on) {
            const page = document.documentElement;
            if (on === (page.style.overflow === 'hidden')) return;
            page.style.scrollbarGutter = on && window.innerWidth !== page.clientWidth ? 'stable' : '';
            page.style.overflow = on ? 'hidden' : '';
        }
     }"
     x-effect="lockScroll(upgradeModalOpen)"
     class="space-y-5">

    {{-- Flash Alerts --}}
    {{-- success is shown by the layout's toast --}}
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

    {{-- 1. Summary --}}
    <x-ui.card title="احراز هویت سامانه" tip="با تکمیل هر سطح، امکانات مالی و عملیاتی متناظر به‌صورت خودکار فعال می‌شوند."
               body-class="p-4 sm:p-6 space-y-4">
        <x-slot:actions>
            <x-ui.badge :variant="$currentLevel > 0 ? 'success' : 'warning'" :dot="true"
                        class="ms-auto max-w-full whitespace-normal! leading-5 wrap-anywhere">{{ $currentTierLabel }}</x-ui.badge>
        </x-slot:actions>

        <div class="space-y-1.5">
            <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                <span>پیشرفت کل</span>
                <span class="text-sm font-bold text-gray-900 dark:text-white">{{ reseller_fa_num($progressPct) }}٪</span>
            </div>
            <div class="w-full h-1.5 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                <div class="h-full rounded-full bg-indigo-600 transition-all duration-300"
                     style="width: {{ $progressPct }}%"></div>
            </div>
        </div>

        <div class="space-y-2">
            <p class="text-xs text-gray-500 dark:text-gray-400">وضعیت امکانات:</p>
            {{-- phones: equal cells in two columns --}}
            <div class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap">
                @foreach($capabilitiesSummary as $cap)
                    <x-ui.badge size="md" :variant="$cap['allowed'] ? 'emerald' : 'gray'" class="min-w-0 max-w-full whitespace-normal! leading-5 max-sm:py-1!">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                @if($cap['allowed'])
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                @else
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                @endif
                            </svg>
                            <span class="min-w-0 wrap-anywhere max-sm:text-[11px]">{{ $cap['label'] }}</span>
                        </span>
                    </x-ui.badge>
                @endforeach
            </div>
        </div>
    </x-ui.card>

    {{-- 2. Minimal Stages List --}}
    <div class="space-y-3">
        @php $prevLvl = 0; @endphp
        @forelse($activeTiers as $tier)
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
                class="grid grid-cols-[auto_minmax(0,1fr)_auto] gap-x-3 gap-y-3 p-4 sm:p-5 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs {{ $isLocked ? 'bg-gray-50/70 dark:bg-gray-800/50' : 'bg-white dark:bg-gray-800' }}">
                {{-- Step circle --}}
                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold shrink-0 border
                    {{ $isApproved
                        ? 'bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-800'
                        : ($isPending
                            ? 'bg-amber-50 text-amber-600 border-amber-200 dark:bg-amber-950/40 dark:text-amber-400 dark:border-amber-800'
                            : ($isLocked
                                ? 'bg-gray-100 text-gray-400 border-gray-200 dark:bg-gray-800 dark:border-gray-700'
                                : 'bg-indigo-50 text-indigo-600 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-400 dark:border-indigo-800')) }}">
                    @if($isApproved)
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span class="sr-only">تایید شده</span>
                    @else
                        {{ reseller_fa_num($lvl) }}
                    @endif
                </div>

                <div class="min-w-0 self-center flex flex-wrap items-center gap-x-2 gap-y-1">
                    <h3 class="min-w-0 text-sm font-bold leading-6 wrap-anywhere text-gray-900 dark:text-white">{{ $tier->name }}</h3>

                    {{-- approved: the green check circle says it --}}
                    @if($isPending)
                        <x-ui.badge variant="warning">در حال بررسی</x-ui.badge>
                    @elseif($isRejected)
                        <x-ui.badge variant="danger">رد شده</x-ui.badge>
                    @elseif($isLocked)
                        <x-ui.badge variant="gray" class="max-w-full whitespace-normal! leading-5">نیازمند تکمیل مرحله قبل</x-ui.badge>
                    @endif
                </div>

                <div class="col-span-3 sm:col-span-2 sm:col-start-2 min-w-0 space-y-3">
                        @if($isRejected && $latestSub?->rejection_reason)
                            <p class="text-xs leading-relaxed wrap-anywhere text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/30 border border-rose-200/60 dark:border-rose-900/50 rounded-xl px-3 py-2">
                                دلیل: {{ $latestSub->rejection_reason }}
                            </p>
                        @endif

                        @php
                            $tierUnlocks = array_diff($tier->unlocked_capabilities, $hiddenCapabilities);
                            $tierContract = $latestSub?->contract_id ? $kycContracts->get($latestSub->contract_id) : null;
                            $contractStatusLabels = [
                                'draft' => 'پیش‌نویس',
                                'active' => 'در انتظار امضا',
                                'pending_signature' => 'در انتظار امضا',
                                'signed' => 'امضا شده',
                                'cancelled' => 'لغو شده',
                            ];
                        @endphp
                        {{-- label column + value column, so the facts line up --}}
                        @if($tierUnlocks || $tierFields->isNotEmpty() || $tier->required_contract_template_id)
                            <dl class="rounded-xl bg-gray-100/80 dark:bg-gray-900/40 px-4 text-xs divide-y divide-gray-200/70 dark:divide-gray-700/60 [&>div]:grid [&>div]:gap-x-4 [&>div]:gap-y-1.5 [&>div]:py-3 sm:[&>div]:grid-cols-[6rem_minmax(0,1fr)] [&_dt]:leading-6 [&_dt]:text-gray-500 dark:[&_dt]:text-gray-400 [&_dd]:min-w-0">
                                @if($tierUnlocks)
                                    <div>
                                        <dt>باز شدن:</dt>
                                        <dd class="flex flex-wrap items-center gap-1.5">
                                            @foreach($tierUnlocks as $ck)
                                                <x-ui.badge class="max-w-full whitespace-normal! wrap-anywhere">{{ $capLabels[$ck] ?? $ck }}</x-ui.badge>
                                            @endforeach
                                        </dd>
                                    </div>
                                @endif

                                @if($tierFields->isNotEmpty())
                                    <div>
                                        <dt>مدارک:</dt>
                                        <dd class="font-bold leading-6 wrap-anywhere text-gray-700 dark:text-gray-200">{{ $tierFields->map(fn($f) => $f->label)->implode('، ') }}</dd>
                                    </div>
                                @endif

                                @if($tier->required_contract_template_id)
                                    <div>
                                        <dt>قرارداد الزامی:</dt>
                                        <dd class="flex flex-wrap items-center gap-2 leading-6 text-gray-700 dark:text-gray-200">
                                            @if($tierContract)
                                                <span class="min-w-0 wrap-anywhere font-bold">{{ $tierContract->contract_number }} — {{ $contractStatusLabels[$tierContract->status] ?? $tierContract->status }}</span>
                                                @if($tierContract->status !== 'signed' && \Illuminate\Support\Facades\Route::has('user.contracts.show'))
                                                    <x-ui.link-button :href="route('user.contracts.show', $tierContract->id)" :arrow="false">امضای قرارداد</x-ui.link-button>
                                                @endif
                                            @else
                                                <span>پس از ارسال درخواست، قرارداد برای امضا صادر می‌شود.</span>
                                            @endif
                                        </dd>
                                    </div>
                                @endif
                            </dl>
                        @endif
                </div>

                {{-- Action + remaining attempts (pending / locked are already said by the badge) --}}
                @if(!$isPending && !$isLocked && !($isApproved && $attemptsExhausted))
                    {{-- top-left corner of the card --}}
                    <div class="col-start-3 row-start-1 self-start flex flex-col items-end gap-1.5">
                        @if($attemptsExhausted && !$isApproved)
                            <x-ui.badge variant="danger" class="max-sm:max-w-28 whitespace-normal! leading-5">سقف ارسال تکمیل شد</x-ui.badge>
                        @elseif($isApproved)
                            <x-ui.link-button tone="gray" :arrow="false" class="max-sm:hidden" x-on:click="openUpgradeModal({{ $lvl }})">ویرایش مدارک</x-ui.link-button>
                            <x-ui.kebab-menu class="sm:hidden" size="sm" label="گزینه‌های {{ $tier->name }}">
                                <x-portal.dropdown-item icon="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"
                                                        x-on:click="openUpgradeModal({{ $lvl }})">ویرایش مدارک</x-portal.dropdown-item>
                            </x-ui.kebab-menu>
                        @else
                            <x-ui.link-button variant="solid" :arrow="false" x-on:click="openUpgradeModal({{ $lvl }})">{{ $isRejected ? 'ارسال مجدد' : 'درخواست ارتقا' }}</x-ui.link-button>
                        @endif

                        @if($remainingAttempts !== null && !$attemptsExhausted && !$isApproved)
                            <span class="max-sm:max-w-24 text-end text-[11px] leading-5 text-gray-400 font-medium">
                                {{ reseller_fa_num($remainingAttempts) }} فرصت ارسال باقی‌مانده
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <x-ui.empty-state title="سطحی برای احراز هویت تعریف نشده است" description=""/>
        @endforelse
    </div>

    {{-- Upgrade / edit window --}}
    <x-ui.modal show="upgradeModalOpen" close="upgradeModalOpen = false" max-width="max-w-xl"
                role="dialog" aria-modal="true" aria-labelledby="kyc-tab-modal-title">
        <template x-if="activeTierData">
            <div class="space-y-4">
                <x-ui.modal-header id="kyc-tab-modal-title" close="upgradeModalOpen = false" :title="$modalTitle">
                    <x-slot:icon>
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </x-slot:icon>
                </x-ui.modal-header>

                <form method="POST" :action="activeTierData.action" enctype="multipart/form-data"
                      class="space-y-4 m-0" data-form-errors>
                    @csrf
                    <div class="space-y-4">
                        <template x-if="activeTierData.fields.length === 0">
                            <p class="text-xs leading-relaxed text-gray-500 dark:text-gray-400 text-center py-4">با تایید دکمه زیر، درخواست این مرحله
                                ثبت می‌شود.</p>
                        </template>

                        <template x-for="fld in activeTierData.fields" :key="fld.field_name">
                            <div class="min-w-0">
                                <label class="block mb-2 text-xs font-bold leading-5 wrap-anywhere text-gray-700 dark:text-gray-300">
                                    <span x-text="fld.label"></span>
                                    <span x-show="fld.is_required" class="text-rose-500">*</span>
                                </label>

                                <template x-if="fld.field_type === 'video'">
                                    <div>
                                        <input type="file" :name="`kycFiles[${fld.field_name}]`"
                                               accept="video/mp4,video/webm,video/quicktime" capture="user"
                                               :required="fld.is_required" :aria-label="fld.label"
                                               class="{{ $kycFile }}">
                                        <p class="text-[11px] leading-5 text-gray-400 mt-1.5">ویدیو MP4 / WEBM / MOV (حداکثر ۲۵
                                            مگابایت)</p>
                                    </div>
                                </template>

                                <template x-if="fld.field_type === 'image' || fld.field_type === 'file'">
                                    <div>
                                        <input type="file" :name="`kycFiles[${fld.field_name}]`"
                                               :accept="fld.field_type === 'image' ? '.jpg,.jpeg,.png,.webp' : '.jpg,.jpeg,.png,.webp,.pdf'"
                                               :required="fld.is_required" :aria-label="fld.label"
                                               class="{{ $kycFile }}">
                                        <p class="text-[11px] leading-5 text-gray-400 mt-1.5"
                                           x-text="fld.field_type === 'image' ? 'تصویر JPG / PNG / WEBP (حداکثر ۴ مگابایت)' : 'تصویر یا PDF (حداکثر ۴ مگابایت)'"></p>
                                    </div>
                                </template>

                                <template x-if="fld.field_type === 'textarea'">
                                    <textarea :name="`kycForm[${fld.field_name}]`" rows="3"
                                              :required="fld.is_required" x-text="fld.value" :aria-label="fld.label"
                                              class="{{ $kycInput }} block py-2.5 leading-6 scrollbar-thin"></textarea>
                                </template>

                                <template x-if="fld.field_type === 'date' && /birth|tavalod|تولد/i.test(fld.field_name + ' ' + fld.label)">
                                    <div class="relative" x-data="{ picked: fld.value || '' }"
                                         x-init="$el.querySelector('[inputmode=numeric]').setAttribute('aria-label', fld.label)">
                                        <x-gazal.birth-date x-model="picked"/>
                                        {{-- see-through: sends the value under its Alpine-bound name and gets the browser's required check --}}
                                        <input type="text" :name="`kycForm[${fld.field_name}]`" :value="picked" :required="fld.is_required"
                                               @beforeinput.prevent tabindex="-1" aria-hidden="true" class="absolute inset-0 size-full opacity-0 pointer-events-none">
                                    </div>
                                </template>

                                <template x-if="fld.field_type === 'date' && !/birth|tavalod|تولد/i.test(fld.field_name + ' ' + fld.label)">
                                    <div class="relative" x-data="{ picked: fld.value || '' }"
                                         x-init="$el.querySelector('[data-jdp-only-date]').setAttribute('aria-label', fld.label)">
                                        <x-ui.date-input x-model="picked"/>
                                        {{-- see-through: sends the value under its Alpine-bound name and gets the browser's required check --}}
                                        <input type="text" :name="`kycForm[${fld.field_name}]`" :value="picked" :required="fld.is_required"
                                               @beforeinput.prevent tabindex="-1" aria-hidden="true" class="absolute inset-0 size-full opacity-0 pointer-events-none">
                                    </div>
                                </template>

                                <template x-if="!['video', 'image', 'file', 'textarea', 'date'].includes(fld.field_type)">
                                    <input
                                        :type="['number','email','tel'].includes(fld.field_type) ? fld.field_type : 'text'"
                                        :name="`kycForm[${fld.field_name}]`" :value="fld.value"
                                        :required="fld.is_required" :aria-label="fld.label"
                                        class="{{ $kycInput }} h-11">
                                </template>
                            </div>
                        </template>
                    </div>

                    <div class="pt-4 flex items-center sm:justify-end gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
                        <button type="button" @click="upgradeModalOpen = false"
                                class="flex-1 sm:flex-none h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer">
                            انصراف
                        </button>
                        <button type="submit"
                                class="flex-1 sm:flex-none h-11 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-2"
                                x-text="activeTierData.requires_manual_review ? 'ارسال جهت بررسی' : 'ثبت و تایید'"></button>
                    </div>
                </form>
            </div>
        </template>
    </x-ui.modal>

    <x-ui.form-errors />
    @include('resellerhub::partials.prevent-double-submit')
</div>

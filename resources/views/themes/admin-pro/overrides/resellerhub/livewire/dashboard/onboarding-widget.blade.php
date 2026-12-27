@php
    use App\Tenancy\TenantManager;
    use Illuminate\Support\Js;
    use Modules\ResellerHub\App\Models\TenantOnboardingState;
    use Modules\ResellerHub\App\Models\ResellerSetting;

    $percentage = (int) ($progress['percentage'] ?? 0);
    $completedCount = $progress['completed'] ?? 0;
    $totalCount = $progress['total'] ?? 0;
    $nextStep = $progress['next_step'] ?? null;

    $tourConfig = $tourConfig ?? ResellerSetting::getOnboardingTourConfig($tenant->reseller_id);
    $celebrationTitle = !empty($tourConfig['celebration_title']) ? $tourConfig['celebration_title'] : 'تبریک! سامانه شما ۱۰۰٪ پیکربندی و فعال شد';
    $celebrationMessage = !empty($tourConfig['celebration_message']) ? $tourConfig['celebration_message'] : 'احراز هویت، دامنه اختصاصی، برند وایت‌لیبل و پکیج شما فعال هستند. تمامی ماژول‌ها در سایدبار در دسترس شما قرار دارند.';

    // a step link counts as external when its host is neither this site, the app host, a central domain nor yekja.app
    $isExternalUrl = function (?string $url): bool {
        $host = preg_match('#^https?://#i', (string) $url) ? parse_url($url, PHP_URL_HOST) : null;
        if (!$host) {
            return !empty($url) && (bool) preg_match('#^https?://#i', $url);
        }
        $own = array_map('strtolower', array_filter([
            request()->getHost(),
            request()->getHttpHost(),
            parse_url(config('app.url'), PHP_URL_HOST),
            ...(app()->bound(TenantManager::class) ? app(TenantManager::class)->getCentralDomains() : []),
        ]));

        return !in_array(strtolower($host), $own, true) && !str_ends_with(strtolower($host), 'yekja.app');
    };

    // core step slug => [Alpine action, label while open, label when done]; the windows open without waiting for the server
    $coreActions = [
        'complete_kyc' => ['$wire.showKycModal = true', 'ثبت و احراز هویت', 'ویرایش مشخصات هویتی'],
        'configure_domain' => ['$wire.showDomainModal = true', 'تنظیم دامین', 'تغییر تنظیمات دامنه'],
        'configure_branding' => ['$wire.showBrandingModal = true', 'تنظیم وایت‌لیبل', 'تغییر وایت‌لیبل'],
        'select_package' => ['openPackages()', 'انتخاب پکیج و پرداخت', 'مدیریت و ارتقای پکیج'],
    ];

    // the default badges name a position ("گام دوم", "گام نهایی"); shown only while the step really stands there
    $positionBadges = [
        __('resellerhub::messages.onboarding.default_steps.kyc_badge') => 1,
        __('resellerhub::messages.onboarding.default_steps.domain_badge') => 2,
        __('resellerhub::messages.onboarding.default_steps.branding_badge') => 3,
        __('resellerhub::messages.onboarding.default_steps.package_badge') => count($progress['journeys'][0]['steps'] ?? []),
    ];

    // everything the stepper, the cards and the compact bar need to know about a step, worked out once
    $cards = [];
    $lastOpenIndex = 0;
    foreach ($progress['journeys'][0]['steps'] ?? [] as $idx => $item) {
        $step = $item['step'];
        $isDone = $item['status'] === TenantOnboardingState::STATUS_COMPLETED;
        $isSkipped = $item['status'] === TenantOnboardingState::STATUS_SKIPPED;
        $isOpen = (bool) $item['is_accessible'];
        $isQuotaLocked = !empty($item['is_quota_locked']);
        $isForm = in_array(strtolower((string) $step->actionType), ['custom_fields', 'form'], true);
        $url = $this->getStepActionUrl($step);
        $isExternal = $isExternalUrl($url);
        $core = $coreActions[$step->slug] ?? null;

        $click = $onclick = $open = null;
        if ($isQuotaLocked && !$isDone) {
            $click = "handleQuotaLockedStep('{$step->slug}')";
        } elseif ($core) {
            $open = $core[0];
        } elseif ($isForm) {
            $open = "openFields('{$step->slug}')";
        } elseif ($url) {
            $onclick = $isExternal ? 'window.open(' . Js::from($url) . ", '_blank')" : 'window.location.href = ' . Js::from($url);
        } elseif ($step->canManualComplete && !$isDone) {
            $click = "completeCustomStep('{$step->slug}')";
        }

        if ($isOpen && !$isDone && !$isSkipped) {
            $lastOpenIndex = $idx;
        }

        $cards[] = [
            'step' => $step,
            'num' => reseller_fa_num($idx + 1),
            'done' => $isDone,
            'skipped' => $isSkipped,
            'open' => $isOpen,
            'quota' => $isQuotaLocked && !$isDone,
            'form' => $isForm,
            'url' => $url,
            'external' => $isExternal,
            'core' => $core,
            'click' => $click,      // Livewire method
            'action' => $open,      // Alpine expression
            'onclick' => $onclick,  // plain JS (links)
        ];
    }
    $nextCard = $nextStep ? collect($cards)->first(fn ($c) => $c['step']->slug === $nextStep->slug) : null;

    // long tours: the first 8 cards, and never fewer than what reaches the steps that can be done now
    $visibleCards = max(8, $lastOpenIndex + 1);

    $lockPath = 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z';
@endphp

<div class="tour-root relative w-full"
     dir="rtl"
     @scroll.capture="if ($event.target.classList) { const t = $event.target; t.classList.add('is-scrolling'); clearTimeout(t._hideBar); t._hideBar = setTimeout(() => t.classList.remove('is-scrolling'), 800); }"
     @onboarding-tour-updated.window="$wire.refreshWidget()"
     x-data="{
         {{-- the lists behind these two windows come from the server; the window itself opens at once with a skeleton --}}
         openPackages() {
             $wire.showPackageModal = true;
             if (!document.getElementById('tour-packages')) $wire.openPackageModal();
         },
         openFields(slug) {
             $wire.showCustomFieldsModal = true;
             $wire.openCustomFieldsModal(slug);
         }
     }"
     x-effect="document.body.style.overflow = ($wire.showKycModal || $wire.showDomainModal || $wire.showBrandingModal || $wire.showPackageModal || $wire.showCustomFieldsModal) ? 'hidden' : ''"
     x-init="if (window.BroadcastChannel) { const ch = new BroadcastChannel('crm_onboarding_sync'); ch.onmessage = (e) => { if (e.data && e.data.type === 'tour-updated') { $wire.refreshWidget(); } }; }">

    <style>
        /* windows of the tour: thin scrollbar, visible only while scrolling */
        .tour-root .scrollbar-thin { scrollbar-width: auto; scrollbar-color: auto; }
        .tour-root .scrollbar-thin:not(.is-scrolling)::-webkit-scrollbar-thumb { background: transparent; }
        @supports not selector(::-webkit-scrollbar) {
            .tour-root .scrollbar-thin { scrollbar-width: thin; scrollbar-color: transparent transparent; }
            .tour-root .scrollbar-thin.is-scrolling { scrollbar-color: var(--color-gray-300) transparent; }
        }

        /* stepper: 3 to 6 equal columns in view, connectors of one fixed length, the rest behind the arrows */
        .tour-steps { container-type: inline-size; }
        .tour-steps > div { --per: 3; --w: calc(100cqw / min(var(--per), var(--count))); max-width: none; padding: 4px 0; justify-content: flex-start; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; }
        .tour-steps > div::-webkit-scrollbar { display: none; }
        .tour-steps > div > button { flex: none; width: var(--w); padding-inline: 6px; scroll-snap-align: start; }
        .tour-steps > div > div { flex: none; min-width: 0; width: calc(var(--w) - 64px); margin-inline: calc(32px - var(--w) / 2); }
        .tour-steps button > span { width: 100%; }
        .tour-steps button > span > span:first-child { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 3; overflow: hidden; }
        .tour-steps button > span > span + span { display: none; }
        @media (max-width: 639px) { .tour-steps button > span { line-height: 1.6; } }
        @container (min-width: 42rem) { .tour-steps > div { --per: 4; } .tour-steps button > span > span:first-child { -webkit-line-clamp: 2; } }
        @container (min-width: 64rem) { .tour-steps > div { --per: 5; } }
        @container (min-width: 80rem) { .tour-steps > div { --per: 6; } }
    </style>

    {{-- Alert / Toast Notifications --}}
    @if (!empty($successMessage))
        <x-ui.alert variant="success" class="mb-4">
            <div class="flex items-start justify-between gap-3">
                <span class="font-bold">{{ $successMessage }}</span>
                {{-- Livewire-side close: the alert's own dismiss is client-only and a re-render would show it again --}}
                <button type="button" wire:click="$set('successMessage', '')" aria-label="بستن"
                        class="-me-1 -mt-1 p-1 rounded-lg opacity-60 hover:opacity-100 hover:bg-black/5 dark:hover:bg-white/10 transition-all shrink-0 cursor-pointer">
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </x-ui.alert>
    @endif

    @if (!empty($isCompleted) || !empty($isTourDismissedOrPostponed))

        {{-- Finished Celebratory Banner --}}
    @elseif ($isFinished)
        <div wire:key="tour-finished" class="flex flex-wrap items-center gap-4 rounded-2xl border border-gray-100 dark:border-gray-700/50 bg-emerald-50/50 dark:bg-emerald-950/20 p-4 sm:p-6 shadow-xs">
            <div class="flex items-start gap-3 min-w-0 grow basis-72">
                <svg class="w-6 h-6 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-black text-gray-900 dark:text-white wrap-anywhere">{{ $celebrationTitle }}</h2>
                        <x-ui.badge variant="success">۱۰۰٪</x-ui.badge>
                    </div>
                    <p class="text-xs text-gray-600 dark:text-gray-300 mt-1 leading-relaxed wrap-anywhere">{{ $celebrationMessage }}</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 max-sm:w-full sm:ms-auto">
                <x-ui.link-button variant="solid" :arrow="false" x-on:click="openPackages()" class="h-10 max-sm:flex-1 justify-center">مدیریت پکیج و تمدید</x-ui.link-button>
                <x-ui.link-button tone="gray" :arrow="false" wire:click="dismiss" class="h-10 max-sm:flex-1 justify-center">بستن پیام</x-ui.link-button>
            </div>
        </div>

        {{-- Tour: closed by default, folds and unfolds in the browser --}}
    @else
        <x-ui.accordion-card wire:key="tour" title="مراحل راه‌اندازی و فعال‌سازی سامانه" :wrap-title="true" class="[&>div:last-child>div]:min-w-0" body-class="p-4 sm:p-6 space-y-5 sm:space-y-6"
                             header-class="max-sm:flex-wrap max-sm:[&_div:has(>h2)]:flex-col-reverse max-sm:[&_div:has(>h2)]:items-start max-sm:[&_div:has(>h2)]:gap-1 max-[374px]:[&_h2]:text-[13px]! max-sm:[&>div:last-child]:contents max-sm:[&>div:last-child>button]:order-1 max-sm:[&>div:last-child>div]:order-2 max-sm:[&>div:last-child>div]:w-full">
            <x-slot:icon>
                <span class="relative inline-flex items-center justify-center size-11" role="img"
                      aria-label="{{ reseller_fa_num($completedCount) }} از {{ reseller_fa_num($totalCount) }} گام انجام شده">
                    <svg class="absolute inset-0 -rotate-90" viewBox="0 0 36 36" fill="none" stroke-width="3" aria-hidden="true">
                        <circle cx="18" cy="18" r="16" class="stroke-gray-200 dark:stroke-gray-700"/>
                        @if($percentage > 0)
                            <circle cx="18" cy="18" r="16" stroke="currentColor" stroke-linecap="round" pathLength="100" stroke-dasharray="{{ $percentage }} 100"/>
                        @endif
                    </svg>
                    <span class="text-[10px] font-black text-gray-900 dark:text-white">{{ reseller_fa_num($percentage) }}٪</span>
                </span>
            </x-slot:icon>
            <x-slot:badge>
                <span class="flex items-center gap-1.5">
                    <x-ui.badge variant="indigo" class="max-sm:text-[10px]! max-sm:px-1.5! max-sm:py-0!">{{ reseller_fa_num($completedCount) }} از {{ reseller_fa_num($totalCount) }} گام</x-ui.badge>
                </span>
            </x-slot:badge>
            <x-slot:actions>
                <div class="flex items-stretch sm:items-center gap-2 w-full">
                    @if ($nextCard)
                        @php
                            $nextClick = $nextCard['click'] ?? ($nextCard['onclick'] || $nextCard['action'] ? null : "completeCustomStep('{$nextStep->slug}')");
                        @endphp
                        <x-ui.link-button variant="solid" :tone="$nextCard['quota'] ? 'amber' : 'indigo'"
                                          :wire:click="$nextClick" :x-on:click="$nextCard['action']" :onclick="$nextCard['onclick']"
                                          @class(['min-h-10 justify-center whitespace-normal! shrink! max-sm:flex-1', 'bg-amber-700! hover:bg-amber-800!' => $nextCard['quota']])>
                            <span class="inline-flex items-center gap-1.5 wrap-anywhere">
                                @if($nextCard['quota'])
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $lockPath }}"/></svg>
                                    {{ $nextStep->title }} ({{ __('resellerhub::messages.onboarding.step_quota_locked_badge') }})
                                @else
                                    {{ $nextStep->title }}
                                @endif
                            </span>
                        </x-ui.link-button>
                    @endif
                    @if(!empty($onlyOptionalRemaining))
                        <x-ui.link-button wire:click="postponeOptionalTour" data-prevent-double-click
                                          title="ورود به پیشخوان و تکمیل موارد اختیاری در آینده" class="min-h-10 justify-center max-sm:only:flex-1">پر کردن بعداً</x-ui.link-button>
                    @endif
                </div>
            </x-slot:actions>

            @if(!empty($onlyOptionalRemaining))
                <x-ui.alert variant="success" class="items-center! max-sm:relative max-sm:[&>svg]:absolute max-sm:[&>svg]:top-5 max-sm:[&>svg]:start-4">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-black text-emerald-800 dark:text-emerald-300 max-sm:ps-7 max-sm:leading-7">تمامی مراحل پایه و اجباری راه‌اندازی با موفقیت انجام شدند</h3>
                            </div>
                            <p>بخش‌های باقیمانده برای شخصی‌سازی بیشتر و اختیاری هستند. می‌توانید هم‌اکنون وارد پیشخوان شوید و هر زمان مایل بودید آن‌ها را تکمیل کنید.</p>
                        </div>
                        <x-ui.link-button variant="solid" tone="emerald" wire:click="postponeOptionalTour" data-prevent-double-click class="h-10 justify-center">پر کردن بعداً و ورود به پیشخوان</x-ui.link-button>
                    </div>
                </x-ui.alert>
            @endif

            {{-- Progress stepper (x-ui.stepper, server-state mode) --}}
            @php
                $stepperItems = collect($cards)->map(fn ($c) => [
                    'state' => $c['done'] ? 'done' : ($c['skipped'] ? 'skipped' : ($c['quota'] ? 'locked' : ($c['open'] ? 'current' : 'pending'))),
                    'label' => $c['step']->title,
                    'mark' => 'رد شد',
                    'disabled' => !$c['open'],
                    'attributes' => array_filter([
                        'wire:click' => $c['open'] ? $c['click'] : null,
                        'x-on:click' => $c['open'] ? $c['action'] : null,
                        'onclick' => $c['open'] ? $c['onclick'] : null,
                    ]),
                ])->all();
            @endphp
            <div class="relative flex items-start sm:gap-2"
                 x-data="{
                     bar: null, prev: false, next: false,
                     sync() {
                         const at = Math.abs(this.bar.scrollLeft);
                         this.prev = at > 4;
                         this.next = at < this.bar.scrollWidth - this.bar.clientWidth - 4;
                     },
                     go(dir) { this.bar.scrollBy({ left: -dir * this.bar.clientWidth, behavior: 'smooth' }); }
                 }"
                 x-init="bar = $el.querySelector('nav > div'); bar.addEventListener('scroll', () => sync(), { passive: true }); new ResizeObserver(() => sync()).observe(bar)">
                <button type="button" wire:ignore x-show="prev || next" x-cloak @click="go(-1)" :class="prev || 'invisible'" aria-label="گام‌های قبلی"
                        class="max-sm:absolute max-sm:start-0 max-sm:top-0 z-10 shrink-0 mt-1.5 sm:mt-2 size-7 rounded-full inline-flex items-center justify-center border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                </button>
                <x-ui.stepper :limit="count($stepperItems)" :steps="$stepperItems" class="tour-steps flex-1 min-w-0 py-0! sm:py-0!" style="--count: {{ max(1, count($stepperItems)) }}"/>
                <button type="button" wire:ignore x-show="prev || next" x-cloak @click="go(1)" :class="next || 'invisible'" aria-label="گام‌های بعدی"
                        class="max-sm:absolute max-sm:end-0 max-sm:top-0 z-10 shrink-0 mt-1.5 sm:mt-2 size-7 rounded-full inline-flex items-center justify-center border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                </button>
            </div>

            {{-- Step cards: badge row, text and action line up across a row (subgrid) --}}
            <x-ui.show-more :count="count($cards)" :limit="$visibleCards" button-class="col-span-full"
                            @class(['grid grid-cols-1 gap-4',
                                'md:grid-cols-2' => count($cards) > 1,
                                'xl:grid-cols-3' => count($cards) === 3,
                                'xl:grid-cols-4' => count($cards) > 3])>
                @foreach($cards as $c)
                    @php
                        $sData = $c['step'];
                        $canSkip = !$sData->isCore && (!$sData->isRequired || $c['quota']) && !$c['done'] && !$c['skipped'];
                        $isExtra = $loop->index >= $visibleCards;
                        $isActive = $c['open'] && !$c['done'] && !$c['skipped'];
                        // waits for another step: its buttons are off until that one is done
                        $isWaiting = !$c['open'] && !$c['done'];
                        $badgeText = match (true) {
                            $c['done'] => 'تکمیل شد',
                            $c['skipped'] => 'رد شد',
                            $c['quota'] => __('resellerhub::messages.onboarding.step_quota_locked_badge'),
                            $c['open'] && $sData->badge && ($positionBadges[$sData->badge] ?? $loop->iteration) === $loop->iteration => $sData->badge,
                            $c['open'] => 'گام ' . $c['num'],
                            default => 'قفل شده',
                        };
                    @endphp
                    {{-- the status is in the key: wire:ignore.self keeps the unfolded state, a changed step still gets its new look --}}
                    <div wire:key="tour-step-{{ $sData->slug }}-{{ $c['done'] ? 'done' : ($c['skipped'] ? 'skipped' : ($c['quota'] ? 'quota' : ($c['open'] ? 'open' : 'locked'))) }}"
                         @if($isExtra) wire:ignore.self x-show="more" x-collapse x-cloak @endif
                         @class([
                            'min-w-0 row-span-3 grid grid-rows-subgrid gap-y-3 rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-gray-700/50',
                            'bg-emerald-50/50 dark:bg-emerald-950/20' => $c['done'],
                            'bg-indigo-50/60 dark:bg-indigo-950/25' => $isActive && !$c['quota'],
                            'bg-amber-50/50 dark:bg-amber-950/15' => $c['quota'] && !$c['skipped'],
                            'bg-gray-50/70 dark:bg-gray-900/40' => !$c['done'] && !$isActive && !$c['quota'] || $c['skipped'],
                         ])>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span @class([
                                'inline-flex items-center justify-center w-8 h-8 rounded-full text-xs font-black shrink-0',
                                'bg-emerald-600 dark:bg-emerald-500 text-white' => $c['done'],
                                'bg-indigo-600 text-white' => $isActive && !$c['quota'],
                                'bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400' => $c['quota'] && !$c['skipped'],
                                'bg-gray-200/70 dark:bg-gray-700 text-gray-500 dark:text-gray-400' => !$c['done'] && !$isActive && !$c['quota'] || $c['skipped'],
                            ])>
                                @if ($c['done'])
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                @elseif ($c['skipped'])
                                    -
                                @else
                                    {{ $c['num'] }}
                                @endif
                            </span>
                            <div class="flex flex-wrap items-center gap-1.5 ms-auto">
                                @if($canSkip)
                                    <x-ui.link-button variant="solid" tone="rose" :arrow="false" class="bg-red-700! hover:bg-red-800! px-2! py-0.5! rounded-lg! text-[11px]! active:scale-95"
                                                      :wire:click="'skipStep(\'' . $sData->slug . '\')'" data-prevent-double-click
                                                      :title="$c['quota'] ? __('resellerhub::messages.onboarding.skip_quota_locked_step') : 'رد کردن این مرحله اختیاری'">{{ __('رد کردن') }}</x-ui.link-button>
                                @endif
                                <x-ui.badge :variant="$c['done'] ? 'success' : ($c['skipped'] ? 'secondary' : ($c['quota'] ? 'warning' : ($c['open'] ? 'indigo' : 'secondary')))">{{ $badgeText }}</x-ui.badge>
                            </div>
                        </div>

                        <div class="min-w-0">
                            <h3 @class(['text-sm font-black wrap-anywhere', 'text-gray-900 dark:text-white' => $c['done'] || $isActive, 'text-gray-600 dark:text-gray-400' => !$c['done'] && !$isActive])>{{ $sData->title }}</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5 leading-relaxed wrap-anywhere">{{ $sData->description }}</p>
                        </div>

                        <div class="pt-3 border-t border-gray-200/60 dark:border-gray-700/60 flex flex-wrap items-center gap-2 content-start">
                            @if ($c['core'])
                                @php
                                    // the KYC step always opens, the others wait for their turn
                                    $enabled = $c['open'] || $sData->slug === 'complete_kyc';
                                @endphp
                                <x-ui.link-button :variant="$enabled && !$c['done'] ? 'solid' : 'light'" :tone="!$enabled || $c['done'] ? 'gray' : 'indigo'"
                                                  :x-on:click="$enabled ? $c['core'][0] : null" :disabled="!$enabled"
                                                  class="w-full h-10 justify-center">{{ $c['core'][$c['done'] ? 2 : 1] }}</x-ui.link-button>
                            @elseif($c['quota'])
                                <x-ui.link-button variant="solid" tone="amber" :arrow="false" :wire:click="$c['click']" class="bg-amber-700! hover:bg-amber-800! w-full min-h-10 justify-center whitespace-normal!">
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $lockPath }}"/></svg>
                                        {{ __('resellerhub::messages.onboarding.step_quota_locked_cta') }}
                                    </span>
                                </x-ui.link-button>
                            @elseif($c['url'])
                                {{-- with a confirm button beside it, that one is the main action --}}
                                <x-ui.link-button :href="$isWaiting ? null : $c['url']" :disabled="$isWaiting" :target="$c['external'] ? '_blank' : null" :rel="$c['external'] ? 'noopener noreferrer' : null"
                                                  :variant="$c['done'] || $isWaiting || $sData->canManualComplete ? 'light' : 'solid'"
                                                  :tone="$isWaiting ? 'gray' : 'indigo'" :arrow="!$c['external']"
                                                  @class(['flex-auto min-h-10 justify-center', 'bg-[rgba(var(--brand-primary-rgb,79,70,229),0.16)]! hover:bg-[rgba(var(--brand-primary-rgb,79,70,229),0.26)]! dark:bg-[rgba(var(--brand-primary-rgb,79,70,229),0.35)]!' => $isActive && $sData->canManualComplete])>
                                    @if($c['external'])
                                        <span class="inline-flex items-center gap-1.5">
                                            {{ $c['done'] ? 'ورود به این بخش' : 'مشاهده لینک خارجی' }}
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                        </span>
                                    @else
                                        {{ $c['done'] ? 'ورود به این بخش' : 'انجام مرحله (ورود به صفحه)' }}
                                    @endif
                                </x-ui.link-button>
                                @if(!$c['done'] && $sData->canManualComplete)
                                    <x-ui.link-button :variant="$isWaiting ? 'light' : 'solid'" :tone="$isWaiting ? 'gray' : 'indigo'" :arrow="false" :disabled="$isWaiting"
                                                      :wire:click="'completeCustomStep(\'' . $sData->slug . '\')'" data-prevent-double-click
                                                      class="flex-auto min-h-10 justify-center">تأیید انجام</x-ui.link-button>
                                @endif
                            @elseif($c['form'])
                                <x-ui.link-button :variant="$c['done'] || $isWaiting ? 'light' : 'solid'" :tone="$c['done'] || $isWaiting ? 'gray' : 'indigo'" :disabled="$isWaiting" :x-on:click="$c['action']"
                                                  class="w-full min-h-10 justify-center whitespace-normal!">{{ $c['done'] ? 'تکمیل شد (مشاهده یا ویرایش)' : 'تکمیل و ثبت فیلدهای این مرحله' }}</x-ui.link-button>
                            @elseif(!$c['done'])
                                {{-- no link: a plain checklist step --}}
                                <x-ui.link-button :variant="$isWaiting ? 'light' : 'solid'" :tone="$isWaiting ? 'gray' : 'indigo'" :disabled="$isWaiting" :arrow="false" :wire:click="'completeCustomStep(\'' . $sData->slug . '\')'" data-prevent-double-click
                                                  class="w-full min-h-10 justify-center whitespace-normal!">تأیید و ثبت انجام مرحله</x-ui.link-button>
                            @else
                                <p class="w-full min-h-10 flex items-center justify-center text-xs font-bold text-emerald-700 dark:text-emerald-300">این مرحله با موفقیت تأیید شد</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </x-ui.show-more>
        </x-ui.accordion-card>
    @endif

    {{-- Onboarding Step Modals --}}
    @include('resellerhub::livewire.dashboard.modals.kyc-modal')
    @include('resellerhub::livewire.dashboard.modals.domain-modal')
    @include('resellerhub::livewire.dashboard.modals.branding-modal')
    @include('resellerhub::livewire.dashboard.modals.package-modal')

    {{-- Custom Dynamic Fields Modal --}}
    <div wire:key="tour-fields-window">
        <x-ui.modal show="$wire.showCustomFieldsModal" close="$wire.showCustomFieldsModal = false; $wire.closeCustomFieldsModal()" max-width="max-w-xl"
                    aria-labelledby="custom-fields-modal-title" role="dialog" aria-modal="true">
        @if (!$showCustomFieldsModal)
            @include('resellerhub::livewire.dashboard.modals.skeleton', ['rows' => 4])
        @else
            <x-ui.modal-header id="custom-fields-modal-title" :title="$activeCustomStepTitle" close="$wire.showCustomFieldsModal = false; $wire.closeCustomFieldsModal()">
                <x-slot:icon>
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                </x-slot:icon>
            </x-ui.modal-header>

            {{-- data-no-double-submit: Livewire disables the button itself while saving --}}
            <form wire:submit.prevent="saveCustomFields" class="space-y-4 m-0" data-form-errors data-no-double-submit>
                @if(empty($activeCustomStepFields))
                    <x-ui.empty-state title="فیلد سفارشی برای این مرحله پیکربندی نشده است." description="می‌توانید دکمه ثبت را جهت تأیید گام بزنید."/>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($activeCustomStepFields as $field)
                            @php
                                $fName = $field['name'] ?? $field['field_name'] ?? '';
                                $fLabel = $field['label'] ?? $fName;
                                $fType = strtolower($field['type'] ?? $field['field_type'] ?? 'text');
                                $fRequired = !empty($field['required']) || !empty($field['is_required']);
                                $fPlaceholder = $field['placeholder'] ?? '';
                                $fKey = 'customFieldsForm.' . $fName;
                                $fId = 'tour-field-' . $loop->index;
                                $hasError = $errors->has($fKey);
                                $isLtr = in_array($fType, ['number', 'email', 'url'], true);
                            @endphp
                            <div wire:key="{{ $activeCustomStepSlug }}-{{ $fId }}"
                                 @class(['min-w-0', 'sm:col-span-2' => $fType === 'textarea', '[&_:is(input,textarea,.h-11)]:border-rose-400!' => $hasError]) @if($hasError) data-invalid @endif>
                                <x-ui.field-label :for="$fId" :required="$fRequired" class="leading-5">{{ $fLabel }}</x-ui.field-label>

                                @if($fType === 'textarea')
                                    <x-ui.textarea :id="$fId" wire:model="{{ $fKey }}" placeholder="{{ $fPlaceholder }}"/>
                                @elseif($fType === 'select')
                                    @php
                                        $selectOpts = [];
                                        if (is_array($field['options'] ?? null)) {
                                            $selectOpts = $field['options'];
                                        } elseif (!empty($field['options'])) {
                                            $selectOpts = array_map('trim', explode(',', $field['options']));
                                        }
                                    @endphp
                                    {{-- x-ui.select drops wire:model, so the choice is handed to Livewire here --}}
                                    <div class="[&_span]:text-xs!" wire:ignore
                                         x-data="{ picked: @js((string) ($customFieldsForm[$fName] ?? '')) }"
                                         x-init="$watch('picked', value => $wire.set(@js($fKey), value, false))">
                                        <x-ui.select size="lg" :id="$fId" x-model="picked" :value="$customFieldsForm[$fName] ?? ''" placeholder="انتخاب کنید..."
                                                     :options="collect($selectOpts)->mapWithKeys(fn ($o) => [$o => $o])->all()" :searchable="count($selectOpts) > 8"/>
                                    </div>
                                @elseif($fType === 'checkbox')
                                    <div class="[&>label]:min-h-11 [&>label]:bg-gray-50/70! dark:[&>label]:bg-gray-900/60!">
                                        <x-ui.checkbox :card="true" size="sm" :id="$fId" value="1" wire:model="{{ $fKey }}" :label="$fPlaceholder ?: 'فعال‌سازی / تأیید'"/>
                                    </div>
                                @elseif($fType === 'currency')
                                    {{-- the component has no id prop; the label needs one --}}
                                    <div x-init="$el.querySelector('input[type=text]').id = @js($fId)">
                                        <x-ui.price-input wire:model="{{ $fKey }}" placeholder="{{ $fPlaceholder ?: 'مبلغ به تومان' }}"/>
                                    </div>
                                @elseif(in_array($fType, ['mobile', 'tel', 'phone'], true))
                                    {{-- the component keeps the clean number in its hidden input --}}
                                    <div wire:ignore x-data x-on:input="$nextTick(() => $wire.set(@js($fKey), $el.querySelector('input[type=hidden]').value, false))">
                                        <x-ui.phone-input :id="$fId" :name="$fName" :value="$customFieldsForm[$fName] ?? ''" :mode="$fType === 'mobile' ? 'mobile' : 'line'"
                                                          :placeholder="$fPlaceholder ?: ($fType === 'mobile' ? '912 345 6789' : '')" :hint="false"/>
                                    </div>
                                @elseif($fType === 'date')
                                    <x-ui.date-input :id="$fId" wire:model="{{ $fKey }}"/>
                                @elseif($fType === 'time')
                                    <x-ui.time-picker wire:model="{{ $fKey }}" class="[&>[role=button]]:h-11! [&>[role=button]]:bg-gray-50/70! dark:[&>[role=button]]:bg-gray-900/60! [&>[role=button]]:text-xs! [&>[role=button]]:shadow-none!"/>
                                @else
                                    <x-ui.input :type="in_array($fType, ['number', 'email', 'url'], true) ? $fType : 'text'" :ltr="$isLtr" :id="$fId" wire:model="{{ $fKey }}"
                                                :placeholder="$fPlaceholder ?: ($fType === 'url' ? 'https://...' : '')"/>
                                @endif

                                @error($fKey)
                                <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                @endif

                <x-ui.alert>اطلاعات ثبت‌شده در این گام به شکل پایدار در بخش پروفایل و اطلاعات کاربری شما ذخیره می‌شوند و بعد از پایان تور نیز همواره قابل مشاهده و ویرایش هستند.</x-ui.alert>

                <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
                    <x-ui.link-button tone="gray" :arrow="false" x-on:click="$wire.showCustomFieldsModal = false; $wire.closeCustomFieldsModal()"
                                      class="w-full sm:w-auto h-11 px-5! justify-center">انصراف</x-ui.link-button>
                    <button type="submit"
                            class="w-full sm:w-auto h-11 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer">
                        ذخیره اطلاعات و تأیید گام
                    </button>
                </div>
            </form>
        @endif
        </x-ui.modal>
    </div>

    @includeIf('resellerhub::partials.invoice-payment-modal')
    @includeIf('resellerhub::partials.renewal-limit-modal')

    <x-ui.form-errors livewire :methods="['saveDomain', 'saveBranding', 'saveCustomFields']"/>
</div>

@php
    use App\Tenancy\TenantManager;
    use Modules\ResellerHub\App\Models\TenantOnboardingState;
    use Modules\ResellerHub\App\Services\Onboarding\OnboardingStateService;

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

    $kinds = ['complete_kyc' => 'identity', 'configure_domain' => 'address', 'configure_branding' => 'brand', 'select_package' => 'package'];

    // heading icon of each kind of step
    $icons = [
        'identity' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
        'address' => 'M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9',
        'brand' => 'M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01',
        'package' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        'fields' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
        'link' => 'M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14',
        'action' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
    ];

    // The user's rule for the package step: a customer with a package never sees it, one without a package does. Nothing else counts.
    $hasPackage = $tenant->package_id || $tenant->hasActivePaidPlan();
    // Done before the tour (by the reseller or at checkout) = done without a record of the customer doing it: not part of the tour.
    $records = app(OnboardingStateService::class)->getTenantStates($tenant->id);
    $doneInTour = fn (string $slug): bool => ($records[$slug]['status'] ?? null) === TenantOnboardingState::STATUS_COMPLETED
        && !in_array($records[$slug]['data']['source'] ?? null, ['online_registration', 'manual_provision', 'auto_verified'], true);

    // steps finished in the tour stay as done, skipped ones can still be filled in
    $cards = [];
    foreach ($progress['journeys'][0]['steps'] ?? [] as $item) {
        $step = $item['step'];
        $isPackageStep = $step->slug === 'select_package';
        if ($isPackageStep && $hasPackage) {
            continue;
        }
        $done = !$isPackageStep && $item['status'] === TenantOnboardingState::STATUS_COMPLETED;
        if ($done && !$doneInTour($step->slug)) {
            continue;
        }
        $skipped = $item['status'] === TenantOnboardingState::STATUS_SKIPPED;
        $needsPackage = !$done && !$hasPackage && !empty($item['is_quota_locked']);
        $isForm = in_array(strtolower((string) $step->actionType), ['custom_fields', 'form'], true);
        $url = $this->getStepActionUrl($step);
        $kind = $kinds[$step->slug] ?? ($needsPackage ? 'package' : ($isForm ? 'fields' : 'action'));
        $cards[] = [
            'slug' => $step->slug,
            'title' => $step->title,
            'desc' => (string) $step->description,
            'kind' => $done ? 'done' : $kind,
            'icon' => $icons[$kind === 'action' && $url ? 'link' : $kind],
            'done' => $done,
            'skipped' => $skipped,
            'needsPackage' => $needsPackage && !isset($kinds[$step->slug]),
            'open' => !$done && $item['is_accessible'],
            'skip' => !$done && !$skipped && !$step->isCore && (!$step->isRequired || $needsPackage),
            'optional' => !$step->isRequired,
            'manual' => (bool) $step->canManualComplete,
            'url' => $url,
            'external' => $isExternalUrl($url),
        ];
    }
    $count = count($cards);
    $doneCount = count(array_filter($cards, fn ($c) => $c['done']));
    $percentage = $count ? (int) round($doneCount / $count * 100) : 0;
    $slugs = array_column($cards, 'slug');
    $currentSlug = ($progress['next_step'] ?? null)?->slug ?? collect($cards)->firstWhere('done', false)['slug'] ?? ($slugs[0] ?? null);
    $pick = fn (string $key, $value) => array_values(array_column(array_filter($cards, fn ($c) => $c[$key] === $value), 'slug'));
    $packageSlugs = $pick('kind', 'package');
    // a changed list of steps is a new screen: it starts on the next step
    $screenKey = md5(json_encode(array_map(fn ($c) => [$c['slug'], $c['open'], $c['kind'], $c['skipped']], $cards)));
@endphp

<div class="tour-root relative w-full" dir="rtl"
     x-data
     @onboarding-tour-updated.window="$wire.refreshWidget()"
     x-init="if (window.BroadcastChannel) { const ch = new BroadcastChannel('crm_onboarding_sync'); ch.onmessage = (e) => { if (e.data && e.data.type === 'tour-updated') { $wire.refreshWidget(); } }; }">

    <style>
        /* x-ui.stepper with its own connecting lines: only the current step is bigger and shows its name, extra steps sit behind the arrows */
        .tour-steps > div { max-width: none; padding: 2px 2px 54px; overflow: auto hidden; scrollbar-width: none; }
        .tour-steps > div::-webkit-scrollbar { display: none; }
        .tour-steps > div > div { margin-top: 23px; } /* the middle of the 48px circle */
        .tour-steps > div > button { opacity: 1; }
        .tour-steps button > div { width: 36px; height: 36px; margin-block: 6px; }
        .tour-steps button > span { display: none; }
        .tour-steps button[aria-current] > div { width: 48px; height: 48px; margin-block: 0; font-size: 18px; }
        .tour-steps button:is([data-done], :disabled, [aria-current]) { cursor: auto; }
        .tour-steps button > div > span.leading-none { font-size: 18px; } /* the dash of a skipped step */
        .tour-steps button[data-done] > div { background: var(--color-indigo-50); color: var(--color-indigo-600); }
        .dark .tour-steps button[data-done] > div { background: color-mix(in oklab, var(--color-indigo-500) 20%, transparent); color: var(--color-indigo-300); }
        .tour-steps > div > div.bg-emerald-600 { background: var(--color-indigo-600); }
        .dark .tour-steps > div > div.bg-emerald-600 { background: var(--color-indigo-500); }
        .tour-steps button[aria-current] > div { background: var(--color-indigo-600); border-color: var(--color-indigo-600); color: #fff; }
        /* the name hangs under the circle without widening it, so the lines reach the circle; always centred */
        .tour-steps button[aria-current] { position: relative; }
        .tour-steps button[aria-current] > span { display: block; position: absolute; top: 100%; left: 50%; translate: calc(-50% + var(--shift, 0px)) 0; width: max-content; max-width: 11rem; font-size: 12px; line-height: 1.7; font-weight: 900; overflow-wrap: anywhere; color: var(--color-gray-900); }
        /* first and last: the circle moves in until its name fits centred under it (--half is measured in the script) */
        .tour-steps button[aria-current]:first-child { margin-right: var(--half, 0); }
        .tour-steps button[aria-current]:last-child { margin-left: var(--half, 0); }
        .dark .tour-steps button[aria-current] > span { color: #fff; }
        .tour-steps button[aria-current] > span > span:first-child { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; }
        .tour-steps button[aria-current] > span > span + span { display: none; }
        @media (max-width: 639px) {
            .tour-steps button[aria-current] > span { max-width: 14rem; }
            .tour-steps button[aria-current] > span > span:first-child { display: block; white-space: nowrap; text-overflow: ellipsis; }
        }
        /* an error from the server: gone while the field holds a value (data-fixed, set in steps/header) */
        .tour-root [data-invalid]:not([data-fixed]) :is(input, textarea, .h-11, [role=button], [tabindex='0'], label:has([type=checkbox])) { border-color: var(--color-rose-400) !important; }
        .tour-root [data-fixed] .tour-error { display: none; }
        /* a field that stopped the submit turns red; a file field holds its check in a see-through input */
        .tour-root form :is(input, textarea):user-invalid, .tour-root form div:has(> input[type=file]:user-invalid) { border-color: var(--color-rose-400) !important; }
        .tour-steps button:focus-visible > div { outline: 2px solid var(--color-indigo-500); outline-offset: 2px; }
    </style>

    @if (empty($isCompleted) && empty($isTourDismissedOrPostponed) && $count)
        {{-- One step at a time, inside the box. Colours: greys + the brand colour; amber and red only for a waiting or rejected answer. --}}
        <div @class(['space-y-6 xl:space-y-0 xl:grid xl:grid-cols-[minmax(0,1fr)_20rem] xl:gap-6 xl:items-start' => $count > 1])>
        <x-ui.accordion-card wire:key="tour" title="مراحل راه‌اندازی و فعال‌سازی سامانه" :wrap-title="true" :open="true" class="[&>div:last-child>div]:min-w-0" body-class="p-0"
                             header-class="max-sm:flex-wrap max-sm:[&_div:has(>h2)]:flex-col-reverse max-sm:[&_div:has(>h2)]:items-start max-sm:[&_div:has(>h2)]:gap-1 max-[374px]:[&_h2]:text-[13px]! max-sm:[&>div:last-child]:contents max-sm:[&>div:last-child>button]:hidden max-sm:[&>div:last-child>div]:order-2 max-sm:[&>div:last-child>div]:w-full">
            <x-slot:icon>
                <span class="relative inline-flex items-center justify-center size-11" role="img" aria-label="{{ reseller_fa_num($percentage) }} درصد انجام شده">
                    <svg class="absolute inset-0 -rotate-90" viewBox="0 0 36 36" fill="none" stroke-width="3" aria-hidden="true">
                        <circle cx="18" cy="18" r="16" class="stroke-gray-200 dark:stroke-gray-700"/>
                        @if($percentage > 0)
                            <circle cx="18" cy="18" r="16" stroke="currentColor" stroke-linecap="round" pathLength="100" stroke-dasharray="{{ $percentage }} 100"/>
                        @endif
                    </svg>
                    <span class="text-[10px] font-black text-gray-900 dark:text-white">{{ reseller_fa_num($percentage) }}٪</span>
                </span>
            </x-slot:icon>
            @if($count > 1)
            <x-slot:badge>
                {{-- the open step reports its number (tour-at) --}}
                <span wire:key="tour-count-{{ $screenKey }}" wire:ignore x-data="{ at: {{ array_search($currentSlug, $slugs, true) + 1 }} }" @tour-at.window="at = $event.detail">
                    <x-ui.badge variant="secondary" class="max-sm:text-[10px]! max-sm:mb-1.5! max-sm:px-1.5! max-sm:py-0!"><span x-text="'گام ' + at.toLocaleString('fa-IR') + ' از {{ reseller_fa_num($count) }}'"></span></x-ui.badge>
                </span>
            </x-slot:badge>
            @endif
            <x-slot:actions>
                <div class="flex items-stretch sm:items-center gap-2 w-full" @if(empty($onlyOptionalRemaining)) x-show="!accordionOpen" @endif>
                    <x-ui.link-button tone="gray" :arrow="false" x-show="!accordionOpen" x-on:click="toggleAccordion()" class="h-8 justify-center max-sm:flex-1"><span class="inline-flex items-center gap-1.5">ادامه راه‌اندازی<svg class="size-3.5 shrink-0 max-sm:-rotate-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg></span></x-ui.link-button>
                    @if(!empty($onlyOptionalRemaining))
                        <x-ui.link-button tone="gray" :arrow="false" wire:click="postponeOptionalTour" data-prevent-double-click
                                          title="ورود به پیشخوان و تکمیل موارد اختیاری در آینده" class="h-8 justify-center max-sm:flex-1">رد کردن</x-ui.link-button>
                    @endif
                </div>
            </x-slot:actions>

            <div wire:key="tour-screen-{{ $screenKey }}" class="scroll-mt-24"
                 x-data="{
                     current: @js($currentSlug),
                     order: @js($slugs),
                     openSlugs: @js($pick('open', true)),
                     forms: @js($pick('kind', 'fields')),
                     packageSteps: @js($packageSlugs),
                     loaded: null, formDirty: false, ask: null,
                     get at() { return this.order.indexOf(this.current); },
                     can(slug) { return this.openSlugs.includes(slug); },
                     go(slug, force = false) {
                         if (!slug || slug === this.current || !this.can(slug)) return;
                         {{-- the server holds one of the reseller's forms at a time --}}
                         if (!force && this.formDirty && this.forms.includes(slug) && slug !== this.loaded) { this.ask = slug; return; }
                         if (force) this.formDirty = false;
                         this.ask = null;
                         this.current = slug;
                         this.$nextTick(() => { if (this.$root.getBoundingClientRect().top < 80) this.$root.scrollIntoView({ behavior: 'smooth', block: 'start' }); });
                     },
                     load(slug) {
                         if (this.loaded === slug) return;
                         this.loaded = slug;
                         this.$wire.openCustomFieldsModal(slug);
                     }
                 }"
                 x-effect="$dispatch('tour-at', at + 1)"
                 @tour-go.window="go($event.detail); accordionOpen || toggleAccordion()">

                {{-- progress bar + x-ui.stepper; which step is open lives in the browser, so the circles follow aria-current --}}
                @php
                    $stepperItems = array_map(fn ($c) => [
                        'state' => $c['done'] ? 'done' : ($c['skipped'] ? 'skipped' : 'pending'),
                        'label' => $c['title'],
                        'mark' => '-',
                        'disabled' => !$c['open'],
                        'attributes' => ['title' => $c['title'], 'aria-label' => $c['title'] . ($c['skipped'] ? '، رد شد' : ''), 'x-on:click' => "go('{$c['slug']}')", 'x-bind:aria-current' => "current === '{$c['slug']}' ? 'step' : null"] + ($c['done'] ? ['data-done' => ''] : []),
                    ], $cards);
                @endphp
                @if($count > 1 || !empty($onlyOptionalRemaining))
                <div wire:ignore class="px-4 sm:px-6 pt-5 sm:pt-6 space-y-4">
                    @if($count > 1)
                    <div class="flex items-start gap-1 sm:gap-2"
                         x-data="{
                             bar: null, back: false, more: false,
                             sync() {
                                 const x = Math.abs(this.bar.scrollLeft);
                                 this.back = x > 4;
                                 this.more = x < this.bar.scrollWidth - this.bar.clientWidth - 4;
                             },
                             slide(dir) { this.bar.scrollBy({ left: -dir * this.bar.clientWidth, behavior: 'smooth' }); },
                             fit() {
                                 const all = this.bar.querySelectorAll('button'), b = this.bar.querySelector('button[aria-current]');
                                 if (!b) return;
                                 const name = b.querySelector(':scope > span');
                                 b.style.setProperty('--half', Math.max(0, (name.offsetWidth - 48) / 2) + 'px');
                                 {{-- second or last but one: a long name moves sideways to stay between the first and the last circle --}}
                                 b.style.setProperty('--shift', '0px');
                                 const n = name.getBoundingClientRect(), right = all[0].getBoundingClientRect().right, left = all[all.length - 1].getBoundingClientRect().left;
                                 if (b !== all[0] && b !== all[all.length - 1]) b.style.setProperty('--shift', (Math.min(0, right - n.right) || Math.max(0, left - n.left)) + 'px');
                             },
                             show(i) {
                                 this.fit();
                                 const el = this.bar.querySelectorAll('button')[i], b = this.bar.getBoundingClientRect(), e = el.getBoundingClientRect();
                                 this.bar.scrollBy({ left: e.left + e.width / 2 - b.left - b.width / 2, behavior: 'smooth' });
                             }
                         }"
                         x-init="bar = $el.querySelector('nav > div'); bar.addEventListener('scroll', () => sync(), { passive: true }); new ResizeObserver(() => { sync(); show(at); }).observe(bar); document.fonts?.ready.then(() => show(at)); $watch('current', () => $nextTick(() => show(at)))">
                        <button type="button" x-show="back || more" x-cloak @click="slide(-1)" :class="back || 'invisible'" aria-label="گام‌های قبلی" class="shrink-0 mt-3 size-7 rounded-full inline-flex items-center justify-center border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                        </button>
                        <x-ui.stepper :limit="$count" :steps="$stepperItems" class="tour-steps flex-1 min-w-0 py-0! sm:py-0!"/>
                        <button type="button" x-show="back || more" x-cloak @click="slide(1)" :class="more || 'invisible'" aria-label="گام‌های بعدی" class="shrink-0 mt-3 size-7 rounded-full inline-flex items-center justify-center border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                    </div>
                    @endif
                    @if(!empty($onlyOptionalRemaining))
                        <x-ui.alert variant="success" class="max-sm:text-[11px]">گام‌های اصلی انجام شده‌اند. بقیه اختیاری هستند و بعداً هم می‌توانید انجامشان دهید.</x-ui.alert>
                    @endif
                </div>
                @endif

                <div class="p-4 sm:p-6 pt-3! sm:pt-5!">

                @foreach($cards as $c)
                    @continue(in_array($c['kind'], ['done', 'package'], true))
                    <section wire:key="tour-panel-{{ $c['slug'] }}" wire:ignore.self aria-label="{{ $c['title'] }}"
                             x-show="current === '{{ $c['slug'] }}'" @if($c['slug'] !== $currentSlug) x-cloak @endif
                             @if($c['kind'] === 'fields') x-effect="if (accordionOpen && current === '{{ $c['slug'] }}') load('{{ $c['slug'] }}')" @endif
                             x-transition:enter="transition ease-out duration-300 motion-reduce:transition-none"
                             x-transition:enter-start="opacity-0 -translate-x-4" x-transition:enter-end="opacity-100 translate-x-0">
                        @include('resellerhub::livewire.dashboard.steps.' . $c['kind'])
                    </section>
                @endforeach

                {{-- one package list for the package step and every step that needs a package first --}}
                @if($packageSlugs)
                    <div wire:key="tour-panel-packages" wire:ignore.self class="flex flex-col max-sm:gap-5" x-show="packageSteps.includes(current)" @if(!in_array($currentSlug, $packageSlugs, true)) x-cloak @endif>
                        @foreach($cards as $c)
                            @if($c['kind'] === 'package')
                                {{-- `contents`: the sticky header belongs to the whole list, not to this wrapper --}}
                                <div wire:key="tour-package-header-{{ $c['slug'] }}" wire:ignore.self class="contents" x-show="current === '{{ $c['slug'] }}'" x-cloak>
                                    @include('resellerhub::livewire.dashboard.steps.header', ['submit' => null, 'actions' => null])
                                    @if($c['needsPackage'])
                                        <p class="sm:mt-5 text-xs text-gray-500 dark:text-gray-400 leading-6">این گام به یک پکیج فعال نیاز دارد. ابتدا یکی از پکیج‌های زیر را انتخاب کنید.</p>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                        <div class="sm:pt-6">@include('resellerhub::livewire.dashboard.steps.package')</div>
                    </div>
                @endif

                </div>

                <x-ui.modal show="ask" close="ask = null" role="dialog" aria-modal="true" aria-labelledby="tour-leave-title" panel-class="text-center">
                    <h3 id="tour-leave-title" class="text-sm font-black text-gray-900 dark:text-white">رفتن به گام دیگر بدون ذخیره؟</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 leading-6">اطلاعاتی که در این فرم وارد کرده‌اید ذخیره نشده‌اند و از بین می‌روند.</p>
                    <div class="flex items-center justify-center gap-2.5 pt-2">
                        <x-ui.link-button tone="gray" :arrow="false" x-on:click="ask = null" class="h-10 px-5!">ماندن در این گام</x-ui.link-button>
                        <x-ui.link-button variant="solid" :arrow="false" x-on:click="go(ask, true)" class="h-10 px-5!">رفتن بدون ذخیره</x-ui.link-button>
                    </div>
                </x-ui.modal>
            </div>
        </x-ui.accordion-card>

            {{-- desktop: overview of all steps, stays in view while the form scrolls. Follows the card through tour-at / tour-go. --}}
            @if($count > 1)
            <aside wire:key="tour-overview-{{ $screenKey }}" wire:ignore aria-label="نمای کلی گام‌ها"
                   x-data="{ at: {{ array_search($currentSlug, $slugs, true) + 1 }} }" @tour-at.window="at = $event.detail"
                   class="hidden xl:block sticky top-24 min-w-0">
                <x-ui.card title="نمای کلی" body-class="">
                    <x-ui.progress :value="$percentage" :show-percent="false" size="sm" class="p-5 border-b border-gray-100 dark:border-gray-700/60"
                                   :label="reseller_fa_num($doneCount) . ' از ' . reseller_fa_num($count) . ' گام انجام شده'"/>
                    <ol class="relative max-h-[28rem] overflow-y-auto scrollbar-thin rounded-b-2xl divide-y divide-gray-100 dark:divide-gray-700/60"
                        x-effect="const row = $el.children[at - 1]; if (row) $el.scrollTo({ top: row.offsetTop - ($el.clientHeight - row.offsetHeight) / 2, behavior: 'smooth' })">
                        @foreach($cards as $c)
                            <li class="relative px-5 py-4 transition-colors cursor-auto{{ $c['open'] ? ' hover:bg-gray-50 dark:hover:bg-gray-700/30' : '' }}" :class="at === {{ $loop->iteration }} && 'bg-gray-50 dark:bg-gray-700/30'">
                                {{-- the checkbox only shows the state; the button over the row opens the step (none on a finished one) --}}
                                <div inert class="[&>label]:flex! [&>label]:items-start!">
                                    <x-ui.checkbox size="sm" :checked="$c['done']" :label="$c['title']">
                                        @if($c['desc'])
                                            <span class="mt-1 line-clamp-2 text-[11px] leading-5 text-gray-500 dark:text-gray-400">{{ $c['desc'] }}</span>
                                        @endif
                                        @if($c['skipped'])
                                            <x-ui.badge variant="secondary" class="mt-1.5">رد شد</x-ui.badge>
                                        @endif
                                    </x-ui.checkbox>
                                </div>
                                @unless($c['done'])
                                <button type="button" @click="$dispatch('tour-go', '{{ $c['slug'] }}')" @disabled(!$c['open']) :aria-current="at === {{ $loop->iteration }} ? 'step' : null"
                                        title="{{ $c['desc'] ?: $c['title'] }}" aria-label="{{ $c['title'] }}{{ $c['skipped'] ? '، رد شد' : '' }}"
                                        class="absolute inset-0 cursor-pointer disabled:cursor-auto aria-[current]:cursor-auto focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-indigo-500"></button>
                                @endunless
                            </li>
                        @endforeach
                    </ol>
                </x-ui.card>
            </aside>
            @endif
        </div>
    @endif

    @includeIf('resellerhub::partials.invoice-payment-modal')
    @includeIf('resellerhub::partials.renewal-limit-modal')

    <x-ui.form-errors livewire :methods="['saveDomain', 'saveBranding', 'saveCustomFields']"/>
</div>

{{--
    Shown on the dashboard in the tour's place once every step is done or skipped, until it is closed (at most a week).
    Not a step: the tour's own component is gone by then. $tenant. Closing is remembered in this browser only.
--}}
@php
    use Modules\ResellerHub\App\Models\TenantOnboardingState;
    use Modules\ResellerHub\App\Services\Onboarding\OnboardingStateService;

    $finishedAt = $tenant->getOnboardingCompletedAt();
    $tourRecords = $finishedAt?->gt(now()->subWeek()) ? collect(app(OnboardingStateService::class)->getTenantStates($tenant->id)) : collect();
    $tourSkipped = $tourRecords->contains('status', TenantOnboardingState::STATUS_SKIPPED);
    // a tour whose steps were all settled for the customer was never seen, so there is nothing to celebrate
    $tourSeen = $tourSkipped || $tourRecords->contains(fn ($r) => $r['status'] === TenantOnboardingState::STATUS_COMPLETED
        && !in_array($r['data']['source'] ?? null, ['online_registration', 'manual_provision', 'auto_verified'], true));
@endphp
@if($tourSeen)
    <section role="status" aria-labelledby="tour-finish-title" x-cloak
             x-data="{ key: 'tour-finish-{{ $tenant->id }}-{{ $finishedAt->timestamp }}', open: false }" x-init="open = !localStorage.getItem(key)"
             x-show="open" x-collapse.duration.300ms>
        <div class="relative overflow-hidden rounded-2xl border border-gray-100 dark:border-gray-700/50 bg-white dark:bg-gray-800 shadow-xs px-4 py-8 sm:py-10 flex flex-col items-center text-center">
            <style>
                .tour-finish circle { stroke-dasharray: 100; animation: tour-finish .7s ease-out both; }
                .tour-finish path { stroke-dasharray: 100; animation: tour-finish .35s .55s ease-out both; }
                @keyframes tour-finish { from { stroke-dashoffset: 100; opacity: 0; } to { stroke-dashoffset: 0; opacity: 1; } }
                @media (prefers-reduced-motion: reduce) { .tour-finish * { animation: none !important; } }
            </style>
            <span class="size-16 sm:size-20 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400">
                <svg class="tour-finish size-full" viewBox="0 0 80 80" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="40" cy="40" r="37" stroke-width="3" pathLength="100" transform="rotate(-90 40 40)"/>
                    <path d="M26 41l10 10 19-20" stroke-width="5" pathLength="100"/>
                </svg>
            </span>
            <h2 id="tour-finish-title" class="mt-5 text-base sm:text-xl font-black text-gray-900 dark:text-white">راه‌اندازی سامانه کامل شد</h2>
            <p class="mt-2 max-w-md text-xs sm:text-sm leading-6 sm:leading-7 text-gray-500 dark:text-gray-400">
                {{ $tourSkipped ? 'گام‌های اصلی را انجام داده‌اید' : 'همه گام‌ها را انجام داده‌اید' }} و سامانه آماده استفاده است.
            </p>
            <x-ui.link-button variant="solid" x-on:click="localStorage.setItem(key, 1); open = false" class="mt-6 h-10 px-5! justify-center max-sm:w-full">شروع کار با سامانه</x-ui.link-button>
        </div>
    </section>
@endif

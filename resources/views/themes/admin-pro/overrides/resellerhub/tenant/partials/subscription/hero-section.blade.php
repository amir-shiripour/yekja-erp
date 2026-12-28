@php
    // an expired paid plan also has $hasActivePlan = false, so expiry is checked first
    [$statusVariant, $statusLabel] = match (true) {
        $isExpired => ['rose', __('resellerhub::messages.subscription.views.expired_badge')],
        !$hasActivePlan => ['amber', __('resellerhub::messages.subscription.views.no_active_plan_short')],
        !empty($isExpiringSoon) => ['amber', 'رو به پایان'],
        default => ['emerald', __('resellerhub::messages.subscription.views.active_badge')],
    };
    $factClass = 'flex items-center justify-between gap-3 py-3 min-w-0 sm:block sm:rounded-xl sm:bg-gray-100/80 sm:dark:bg-gray-900/40 sm:px-4';
    $factLabelClass = 'text-xs text-gray-500 dark:text-gray-400 shrink-0';
    $factValueClass = 'text-[13px] sm:text-sm font-bold text-gray-900 dark:text-white min-w-0 wrap-anywhere text-end sm:text-start sm:mt-1';
@endphp
<x-ui.card title="پلن اشتراکی سامانه" body-class="p-4 sm:p-6 space-y-5">
    <x-slot:icon>
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
    </x-slot:icon>
    <x-slot:actions>
        <x-ui.badge :variant="$statusVariant" dot class="whitespace-normal!">{{ $statusLabel }}</x-ui.badge>
    </x-slot:actions>

    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
        <h2 class="text-lg sm:text-xl font-black text-gray-900 dark:text-white leading-relaxed min-w-0 wrap-anywhere">{{ $packageName }}</h2>
        <x-ui.link-button variant="solid" class="w-full sm:w-auto justify-center min-h-10"
                          x-on:click="activeTab = 'package_upgrade'; window.scrollTo({top: 0, behavior: 'smooth'})">
            {{ $hasActivePlan ? __('resellerhub::messages.subscription.views.upgrade_or_renew_btn') : __('resellerhub::messages.subscription.views.select_package_btn') }}
        </x-ui.link-button>
    </div>

    <dl class="max-sm:rounded-xl max-sm:bg-gray-100/80 max-sm:dark:bg-gray-900/40 max-sm:px-4 max-sm:divide-y max-sm:divide-gray-200/80 max-sm:dark:divide-gray-700/60 sm:grid sm:grid-flow-col sm:auto-cols-fr sm:gap-3">
        <div class="{{ $factClass }}">
            <dt class="{{ $factLabelClass }}">{{ __('resellerhub::messages.subscription.views.org_prefix') }}</dt>
            <dd class="{{ $factValueClass }}">{{ $tenant->name }}</dd>
        </div>

        @if(($hasActivePlan || $isExpired) && !empty($expiresAt))
            <div class="{{ $factClass }}">
                <dt class="{{ $factLabelClass }}">{{ __('resellerhub::messages.subscription.views.expiry_date_label') }}</dt>
                <dd class="{{ $factValueClass }}">{{ reseller_fa_num($expiresAtJalali) }}</dd>
            </div>
        @endif

        @if($hasActivePlan && !$isExpired)
            <div class="{{ $factClass }}">
                <dt class="{{ $factLabelClass }}">{{ __('resellerhub::messages.subscription.views.license_remaining_term') }}</dt>
                <dd class="{{ $factValueClass }} {{ $daysRemainingClass ?? '' }}">
                    {{ $daysRemaining > 0 || !empty($expiresAt) ? reseller_fa_num($daysRemaining) . ' روز' : __('resellerhub::messages.subscription.views.unlimited') }}
                </dd>
            </div>
        @endif
    </dl>

    @if($hasActivePlan && !empty($expiresAt) && $daysRemaining > 0)
        @php
            $totalDaysEst = $daysRemaining > 30 ? (ceil($daysRemaining / 30) * 30) : 30;
            $passedDaysEst = max(0, $totalDaysEst - $daysRemaining);
            $progressPercent = min(100, max(5, round(($passedDaysEst / $totalDaysEst) * 100)));
        @endphp
        <x-ui.progress label="پیشرفت دوره اشتراک جاری" :value="$progressPercent" :show-percent="false"
                       :color="$daysRemaining <= 7 ? 'amber' : 'emerald'" size="sm"/>
    @endif
</x-ui.card>

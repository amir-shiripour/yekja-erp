<x-ui.accordion-card :title="__('resellerhub::messages.subscription.views.quotas_title')" :wrap-title="true" class="[&>.grid]:grid-cols-[minmax(0,1fr)]">
    <x-slot:icon>
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
        </svg>
    </x-slot:icon>
    <x-slot:badge>
        <x-ui.badge :variant="$hasActivePlan ? 'gray' : 'amber'" :class="$hasActivePlan ? 'max-sm:hidden' : ''">
            @if($hasActivePlan)
                {{ reseller_fa_num(count($quotasSummary['quotas'])) }} منبع
            @else
                {{ __('resellerhub::messages.subscription.views.no_active_plan_short') }}
            @endif
        </x-ui.badge>
    </x-slot:badge>

        @if(!$hasActivePlan)
            <x-ui.empty-state class="py-8!" title="سهمیه‌ها و ظرفیت منابع هنوز تخصیص نیافته‌اند"
                              description="به دلیل اینکه هنوز پکیج اشتراکی معتبری برای این سازمان فعال نشده است، دسترسی به ظرفیت منابع (تعداد فاکتورها، پرونده‌ها، نوبت‌ها و ...) موقتاً غیرفعال است. جهت تخصیص سهمیه‌ها و شروع استفاده، لطفاً پکیج مورد نظر خود را انتخاب فرمایید.">
                <x-slot:actions>
                    <x-ui.link-button x-on:click="activeTab = 'package_upgrade'; window.scrollTo({top: 0, behavior: 'smooth'})">
                        {{ $hasNoPackage ? __('resellerhub::messages.subscription.views.select_package_btn') : __('resellerhub::messages.subscription.views.pay_and_activate_pkg') }}
                    </x-ui.link-button>
                </x-slot:actions>
            </x-ui.empty-state>
        @elseif(empty($quotasSummary['quotas']))
            <x-ui.empty-state class="py-8!" title="برای این پکیج سهمیه عددی محدودی تعریف نشده است." description=""/>
        @else
            {{-- phones: the header's count badge moves here --}}
            <div class="sm:hidden flex justify-end mb-3">
                <x-ui.badge variant="gray">{{ reseller_fa_num(count($quotasSummary['quotas'])) }} منبع</x-ui.badge>
            </div>
            <x-ui.show-more :count="count($quotasSummary['quotas'])" button-class="col-span-full"
                            class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                @foreach($quotasSummary['quotas'] as $qKey => $qItem)
                    @php
                        $unlimited = !empty($qItem['is_unlimited']);
                        $exceeded = !empty($qItem['is_exceeded']);
                        $pVal = (int)($qItem['percent'] ?? 0);
                        // one calm colour; amber and red only when the limit is close
                        $tone = ($pVal >= 85 || $exceeded) ? 'rose' : ($pVal >= 70 ? 'amber' : 'indigo');
                        $nearFull = !$unlimited && ($pVal >= 80 || $exceeded);
                    @endphp
                    <div @if($loop->index >= 6) x-show="more" x-collapse x-cloak @endif
                         class="min-w-0 rounded-2xl p-4 sm:p-5 bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/50 flex flex-col gap-3">
                        {{-- grows, so usage, bar and footer line up across a row --}}
                        <div class="flex-1 space-y-2">
                            <div class="flex items-start gap-2.5">
                                <span class="shrink-0 mt-0.5 text-indigo-600 dark:text-indigo-400">
                        @if(($qItem['icon'] ?? '') === 'users')
                            <svg class="w-4 h-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path
                                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        @elseif(($qItem['icon'] ?? '') === 'calendar')
                            <svg class="w-4 h-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path
                                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        @elseif(($qItem['icon'] ?? '') === 'receipt')
                            <svg class="w-4 h-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path
                                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z"/></svg>
                        @elseif(($qItem['icon'] ?? '') === 'shopping-bag')
                            <svg class="w-4 h-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path
                                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        @elseif(($qItem['icon'] ?? '') === 'user-md')
                            <svg class="w-4 h-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path
                                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        @else
                            <svg class="w-4 h-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path
                                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        @endif
                                </span>
                                <div class="flex-1 min-w-0 wrap-anywhere">
                                    <h4 class="text-xs font-black text-gray-900 dark:text-white leading-5">{{ $qItem['title'] }}</h4>
                                    <span class="text-xs text-gray-400 block leading-5">{{ $qItem['module_title'] }}</span>
                                </div>
                                @if(!$unlimited)
                                    <x-ui.badge :variant="$tone === 'indigo' ? 'gray' : $tone" class="shrink-0">
                                        {{ $exceeded ? 'تکمیل سقف' : reseller_fa_num($qItem['percent']) . '٪' }}
                                    </x-ui.badge>
                                @endif
                            </div>
                            @if($nearFull && !$exceeded)
                                <p class="text-[11px] font-bold text-amber-700 dark:text-amber-400">ظرفیت رو به اتمام</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                            <span class="text-xs text-gray-500 dark:text-gray-400">میزان مصرف:</span>
                            <div class="flex flex-wrap items-baseline gap-1 text-gray-900 dark:text-white">
                                <span class="text-lg font-black">{{ reseller_fa_num(number_format($qItem['used'])) }}</span>
                                @if(!$unlimited)
                                    <span class="text-xs text-gray-400">از</span>
                                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">{{ reseller_fa_num(number_format($qItem['limit'])) }}</span>
                                @endif
                                <span class="text-xs text-gray-400">{{ $qItem['unit'] ?? '' }}</span>
                            </div>
                        </div>

                        <x-ui.progress :value="$unlimited ? 100 : $pVal" :color="$unlimited ? 'indigo' : $tone" :show-percent="false" size="sm"/>

                        <div class="min-h-10 pt-2 border-t border-gray-100 dark:border-gray-700/60 flex flex-wrap items-center justify-between gap-2 text-xs">
                            @if($unlimited)
                                <span class="text-gray-500 dark:text-gray-400 font-medium">ظرفیت کاملاً نامحدود</span>
                            @else
                                <span class="text-gray-400 font-medium">باقیمانده: <strong
                                        class="text-gray-700 dark:text-gray-300 font-bold">{{ reseller_fa_num(number_format($qItem['remaining'])) }}</strong> {{ $qItem['unit'] ?? '' }}</span>
                                <x-ui.link-button class="ms-auto max-sm:px-2.5! max-sm:py-1! max-sm:text-[11px]!" x-on:click="activeTab = 'package_upgrade'; window.scrollTo({top: 0, behavior: 'smooth'})">
                                    {{ $nearFull ? 'افزایش سقف' : 'ارتقای پکیج' }}
                                </x-ui.link-button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </x-ui.show-more>
        @endif
</x-ui.accordion-card>

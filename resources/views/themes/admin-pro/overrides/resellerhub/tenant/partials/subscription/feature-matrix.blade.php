<x-ui.accordion-card :title="__('resellerhub::messages.subscription.views.features_title')" :wrap-title="true" class="[&>.grid]:grid-cols-[minmax(0,1fr)]">
    <x-slot:icon>
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
        </svg>
    </x-slot:icon>
    <x-slot:actions>
        {{-- phones: the plan card above has the same button --}}
        <x-ui.link-button class="max-sm:hidden" x-on:click="activeTab = 'package_upgrade'; window.scrollTo({top: 0, behavior: 'smooth'})">
            {{ $hasActivePlan ? __('resellerhub::messages.subscription.views.upgrade_or_renew_btn') : __('resellerhub::messages.subscription.views.select_package_btn') }}
        </x-ui.link-button>
    </x-slot:actions>

        @if(!$hasActivePlan)
            <x-ui.empty-state class="py-8!" title="امکانات و ماژول‌ها در انتظار فعال‌سازی اشتراک"
                              description="قابلیت‌های پیشرفته سامانه (پذیرش آنلاین، اتصال درگاه پرداخت، گزارش‌گیری هوشمند و ...) پس از انتخاب و فعال‌سازی پکیج در دسترس قرار خواهند گرفت.">
                <x-slot:actions>
                    <x-ui.link-button x-on:click="activeTab = 'package_upgrade'; window.scrollTo({top: 0, behavior: 'smooth'})">
                        {{ $hasNoPackage ? 'انتخاب و خرید پکیج' : 'فعال‌سازی اشتراک' }}
                    </x-ui.link-button>
                </x-slot:actions>
            </x-ui.empty-state>
        @elseif(!empty($quotasSummary['features']))
            <x-ui.show-more :count="count($quotasSummary['features'])" button-class="col-span-full"
                            class="grid grid-cols-1 md:grid-cols-2 gap-x-8 -my-3">
                @foreach($quotasSummary['features'] as $fKey => $fItem)
                    <div @if($loop->index >= 6) x-show="more" x-collapse x-cloak @endif
                         class="min-w-0 py-3 border-b border-gray-100 dark:border-gray-700/50 last:border-b-0">
                        <div class="flex items-start justify-between gap-3">
                            <span class="min-w-0 wrap-anywhere text-xs font-black leading-5 {{ $fItem['is_enabled'] ? 'text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400' }}">{{ $fItem['title'] }}</span>
                            <x-ui.badge :variant="$fItem['is_enabled'] ? 'emerald' : 'gray'" class="shrink-0">
                                {{ $fItem['is_enabled'] ? 'فعال' : 'غیرفعال' }}
                            </x-ui.badge>
                        </div>
                        <p class="mt-1 text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 leading-relaxed wrap-anywhere">{{ $fItem['description'] }}</p>
                    </div>
                @endforeach
            </x-ui.show-more>
        @endif
</x-ui.accordion-card>

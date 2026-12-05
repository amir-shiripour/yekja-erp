@php
    $showServiceDesc = (bool) old('show_service_description', $settings->show_service_description ?? true);
    $showSupplementary = (bool) old('show_supplementary_info', $settings->show_supplementary_info ?? true);
    $showProviderInfo = (bool) old('show_provider_info', $settings->show_provider_info ?? true);
@endphp

<div class="w-full">
    <x-ui.accordion-card
        title="تنظیمات نمایش در داشبورد مشتریان"
        subtitle="کنترل بخش‌ها و اطلاعات قابل مشاهده در صفحه جزئیات نوبت بیماران و مراجعین"
        variant="indigo"
        :open="true"
        bodyClass="p-4 sm:p-6 grid grid-cols-1 lg:grid-cols-3 gap-4">
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
            </svg>
        </x-slot:icon>

        <div
            class="flex items-center justify-between gap-4 p-4 sm:p-5 rounded-2xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
            <div class="space-y-1 flex-1 min-w-0">
                <span class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white block">
                    نمایش توضیحات {{ $serviceLabel }}
                </span>
                <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                    نمایش توضیحات ثبتی {{ $serviceLabel }} در صفحه جزئیات نوبت مشتریان.
                </p>
            </div>
            <div class="shrink-0">
                <input type="hidden" name="show_service_description" value="0">
                <x-ui.toggle name="show_service_description" value="1" :checked="$showServiceDesc" color="indigo"/>
            </div>
        </div>

        <div
            class="flex items-center justify-between gap-4 p-4 sm:p-5 rounded-2xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
            <div class="space-y-1 flex-1 min-w-0">
                <span class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white block">
                    نمایش اطلاعات تکمیلی
                </span>
                <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                    نمایش پاسخ‌های فرم اختصاصی نوبت در پرتال کلاینت.
                </p>
            </div>
            <div class="shrink-0">
                <input type="hidden" name="show_supplementary_info" value="0">
                <x-ui.toggle name="show_supplementary_info" value="1" :checked="$showSupplementary" color="indigo"/>
            </div>
        </div>

        <div
            class="flex items-center justify-between gap-4 p-4 sm:p-5 rounded-2xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
            <div class="space-y-1 flex-1 min-w-0">
                <span class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white block">
                    نمایش {{ $providerLabel }}
                </span>
                <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                    نمایش نام و مشخصات {{ $providerLabel }} در صفحه نوبت مراجعه‌کننده.
                </p>
            </div>
            <div class="shrink-0">
                <input type="hidden" name="show_provider_info" value="0">
                <x-ui.toggle name="show_provider_info" value="1" :checked="$showProviderInfo" color="indigo"/>
            </div>
        </div>
    </x-ui.accordion-card>
</div>

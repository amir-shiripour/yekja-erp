@php
    // [done-at %, starts-at %, label]: same thresholds as the module view
    $deploySteps = [
        [15, 1, 'تخصیص زیردامنه و فضای ابری ایزوله'],
        [40, 15, 'پیکربندی پایگاه داده و کاربر مدیر سامانه'],
        [70, 40, 'فعال‌سازی ماژول‌های منتخب و لایسنس پکیج'],
        [100, 70, 'نهایی‌سازی تنظیمات و تحویل میزکار اختصاصی'],
    ];
@endphp
<div class="yk-checkout yk-dots min-h-screen bg-gray-50 dark:bg-gray-950 font-sans antialiased text-gray-800 dark:text-gray-100"
     wire:poll.10s="checkProgress"
     x-data="{
         progress: $wire.entangle('progress'),
         completed: $wire.entangle('completed'),
         redirectUrl: $wire.entangle('redirectUrl'),
         hasNavigated: false,
         toPersian(n) {
             const d = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
             return (n + '').replace(/\d/g, x => d[x]);
         },
         navigate() {
             if (this.hasNavigated) return;
             if (this.redirectUrl) {
                 this.hasNavigated = true;
                 window.location.replace(this.redirectUrl);
             }
         },
         init() {
             if (this.completed && this.redirectUrl) {
                 setTimeout(() => this.navigate(), 800);
             }
             this.$watch('completed', value => {
                 if (value && this.redirectUrl) {
                     setTimeout(() => this.navigate(), 800);
                 }
             });
             this.$watch('redirectUrl', url => {
                 if (this.completed && url) {
                     setTimeout(() => this.navigate(), 800);
                 }
             });
         }
     }">
    @include('themes.yekja-website.partials.portal-topbar')

    <main class="max-w-lg mx-auto px-4 sm:px-6 pb-10 pt-2 sm:pt-8">
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs">
            {{-- Status header --}}
            <div class="px-5 sm:px-7 pt-7 pb-6 text-center">
                <div class="size-14 rounded-2xl flex items-center justify-center mx-auto mb-4 transition-colors"
                     :class="completed ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400' : 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400'">
                    <svg x-show="!completed" class="animate-spin size-7" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <svg x-show="completed" x-cloak class="size-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                    </svg>
                </div>

                <div class="flex justify-center mb-3">
                    <x-ui.badge x-show="!completed" dot>در حال استقرار خودکار</x-ui.badge>
                    <x-ui.badge x-show="completed" x-cloak variant="emerald" dot>راه‌اندازی کامل شد</x-ui.badge>
                </div>

                <h1 class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white"
                    x-text="completed ? 'سامانه اختصاصی شما با موفقیت مستقر شد' : 'در حال پیکربندی و استقرار سامانه'"></h1>
                <p class="mt-2 text-xs sm:text-sm text-gray-500 dark:text-gray-400 leading-relaxed max-w-sm mx-auto"
                   x-text="completed ? 'میزکار شما با تمامی دسترسی‌ها آماده استفاده است. در حال انتقال امن...' : 'منابع اختصاصی، دیتابیس و ماژول‌های سامانه در حال راه‌اندازی هستند.'"></p>
            </div>

            {{-- Progress --}}
            <div class="px-5 sm:px-7 pb-6 space-y-2">
                <div class="flex items-center justify-between gap-3 text-xs font-bold">
                    <span class="text-gray-500 dark:text-gray-400 truncate">{{ $message }}</span>
                    <span class="text-sm font-black tabular-nums shrink-0"
                          :class="completed ? 'text-emerald-600 dark:text-emerald-400' : 'text-indigo-600 dark:text-indigo-400'"
                          x-text="toPersian(progress) + '٪'"></span>
                </div>
                <div class="w-full h-2 rounded-full bg-gray-100 dark:bg-gray-700/60 overflow-hidden">
                    <div class="h-full rounded-full transition-all duration-700 ease-out"
                         :class="completed ? 'bg-emerald-500' : 'bg-indigo-600 dark:bg-indigo-400'"
                         :style="`width: ${progress}%`"></div>
                </div>
            </div>

            {{-- Deployment steps --}}
            <ul class="mx-5 sm:mx-7 mb-6 divide-y divide-gray-100 dark:divide-gray-700/50 border-y border-gray-100 dark:border-gray-700/50 text-xs">
                @foreach($deploySteps as $i => [$doneAt, $startsAt, $label])
                    <li class="flex items-center justify-between gap-3 py-3">
                        <div class="flex items-center gap-2.5 min-w-0"
                             :class="progress >= {{ $doneAt }} ? 'text-gray-900 dark:text-white font-bold' : 'text-gray-400 dark:text-gray-500 font-medium'">
                            <span class="size-6 rounded-lg flex items-center justify-center shrink-0 transition-colors"
                                  :class="progress >= {{ $doneAt }} ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400' : 'bg-gray-100 dark:bg-gray-700/60 text-gray-400'">
                                <svg x-show="progress >= {{ $doneAt }}" x-cloak class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span x-show="progress < {{ $doneAt }}" class="text-[11px] font-bold tabular-nums">{{ reseller_fa_num($i + 1) }}</span>
                            </span>
                            <span class="leading-relaxed">{{ $label }}</span>
                        </div>
                        <x-ui.badge x-show="progress >= {{ $doneAt }}" x-cloak variant="emerald">انجام شد</x-ui.badge>
                        <x-ui.badge x-show="progress >= {{ $startsAt }} && progress < {{ $doneAt }}" x-cloak dot>در حال انجام</x-ui.badge>
                        <span x-show="progress < {{ $startsAt }}" class="text-[11px] font-bold text-gray-400 shrink-0">در انتظار</span>
                    </li>
                @endforeach
            </ul>

            {{-- Direct jump (on completion); navigate() guards against double clicks --}}
            <div class="px-5 sm:px-7 pb-6" x-show="completed" x-cloak>
                <a :href="redirectUrl" @click.prevent="navigate()"
                   :class="hasNavigated && 'opacity-60 pointer-events-none'"
                   class="yk-btn-gold h-12 w-full inline-flex items-center justify-center gap-2 rounded-xl text-sm font-black transition-all active:scale-[0.99] cursor-pointer">
                    <span>ورود مستقیم به پیشخوان سامانه</span>
                    <svg class="size-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                </a>
            </div>

            <div class="px-5 sm:px-7 py-4 border-t border-gray-100 dark:border-gray-700/50 text-center">
                <span class="inline-flex items-center gap-1.5 text-xs text-gray-400 dark:text-gray-500">
                    <svg class="size-3.5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    پیکربندی امن خودکار با ایزولاسیون کامل داده‌ها
                </span>
            </div>
        </div>
    </main>

    <style>[x-cloak] { display: none !important; }</style>
</div>

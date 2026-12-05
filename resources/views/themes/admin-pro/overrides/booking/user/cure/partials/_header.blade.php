@php
    $pageTitle = $isReadOnly ? 'مشاهده طرح درمان' : ($planJs ? 'ویرایش طرح درمان' : 'ایجاد طرح درمان');
@endphp

@if(!empty($isSnapshotView) && $isSnapshotView)
    <div class="rounded-2xl bg-indigo-950 text-white p-4 sm:p-5 shadow-md border border-indigo-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5 min-w-0">
            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-white/10 flex items-center justify-center border border-white/15 shrink-0">
                <svg class="w-5 h-5 text-indigo-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-indigo-500/25 text-indigo-200 border border-indigo-400/25">نسخه تاریخچه</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-500/25 text-emerald-300 border border-emerald-400/25">{{ $snapshotLabel ?? 'نامشخص' }}</span>
                </div>
                <h3 class="text-sm sm:text-base font-black mt-1">حالت فقط خواندنی (مشاهده تاریخچه)</h3>
                <p class="text-xs text-indigo-200/80 mt-0.5">شما در حال مشاهده وضعیت طرح درمان در این مرحله خاص هستید و امکان ویرایش وجود ندارد.</p>
            </div>
        </div>
        @if(isset($planJs['id']))
            <a href="{{ route('user.booking.cure.edit', $planJs['id']) }}"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white text-xs font-bold rounded-xl border border-white/15 transition-all shrink-0">
                <svg class="w-4 h-4 text-indigo-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>بازگشت به نسخه فعلی و فعال</span>
            </a>
        @endif
    </div>
@endif

{{-- هدر استاندارد admin-pro --}}
<header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs space-y-4">

    <div class="flex items-center justify-between gap-2.5 sm:gap-6">
        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
            <span class="flex items-center justify-center w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
            </span>
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-base sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                        {{ $pageTitle }}
                    </h1>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-[11px] font-bold rounded-full border shrink-0"
                          :style="{ backgroundColor: getStatusColor(status) + '15', color: getStatusColor(status), borderColor: getStatusColor(status) + '35' }">
                        <span class="w-1.5 h-1.5 rounded-full shrink-0" :style="{ backgroundColor: getStatusColor(status) }"></span>
                        <span x-text="getStatusName(status)"></span>
                    </span>
                </div>
                <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">
                    ثبت مرحله‌ای طرح درمان، انتخاب دندان‌ها و برندها، محاسبه اقساط و مدیریت گردش‌کارها
                </p>
            </div>
        </div>

        {{-- دکمه‌های اکشن هدر (Icon-Only در موبایل) --}}
        <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0">
            @if(isset($planJs['id']))
                <a href="{{ route('user.booking.cure.workflows', $planJs['id']) }}"
                   title="مسیر و بوم فرآیندها"
                   aria-label="مسیر و بوم فرآیندها"
                   class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:px-3.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-200/80 dark:border-indigo-800/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                    </svg>
                    <span class="hidden sm:inline">بوم فرآیندها</span>
                </a>
            @endif

            <a href="{{ route('user.booking.cure.index') }}"
               title="لیست طرح‌ها"
               aria-label="لیست طرح‌ها"
               class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:px-3.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
                <span class="hidden sm:inline">لیست طرح‌ها</span>
            </a>

            <x-ui.quick-access
                label="دسترسی سریع"
                :items="[
                    ['label' => 'لیست طرح‌های درمان', 'href' => route('user.booking.cure.index'), 'variant' => 'indigo'],
                    ['label' => 'داشبورد نوبت‌دهی', 'href' => Route::has('user.booking.dashboard') ? route('user.booking.dashboard') : '#', 'variant' => 'emerald'],
                    ['label' => 'تنظیمات طرح درمان', 'href' => Route::has('user.booking.settings.edit') ? route('user.booking.settings.edit') . '?tab=cure' : '#', 'variant' => 'amber'],
                ]"
            />
        </div>
    </div>

    {{-- خط جداکننده و Stepper مینیمال ۴ مرحله‌ای --}}
    <div class="pt-3 border-t border-gray-100 dark:border-gray-700/60">
        <x-ui.stepper
            model="wizardStep"
            maxUnlockedExpr="effectiveMaxWizardStep"
            onStepClick="goToWizardStep"
            :steps="[
                ['key' => 'patient', 'label' => 'بیمار و کادر درمان', 'short' => 'بیمار'],
                ['key' => 'services', 'label' => 'سرویس‌ها و دندان', 'short' => 'درمان'],
                ['key' => 'financial', 'label' => 'مالی و اقساط', 'short' => 'مالی'],
                ['key' => 'review', 'label' => 'فرآیندها و تایید', 'short' => 'تایید'],
            ]"
        />
    </div>
</header>

{{-- هشدار عدم دسترسی --}}
<div x-show="!isReadOnly && !hasPermissionForCurrentStatus" x-cloak
     class="p-4 rounded-2xl border border-amber-200 dark:border-amber-900 bg-amber-50 dark:bg-amber-950/30 text-amber-800 dark:text-amber-300 text-xs sm:text-sm flex items-start gap-3">
    <svg class="w-5 h-5 shrink-0 text-amber-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
    </svg>
    <div>
        <span class="font-bold">هشدار عدم دسترسی کافی:</span>
        شما مجاز به ثبت طرح درمان در وضعیت <span class="font-black" x-text="'«' + getStatusName(status) + '»'"></span> نیستید. برای ذخیره تغییرات، وضعیت طرح را تغییر دهید.
    </div>
</div>

@php use Morilog\Jalali\Jalalian; @endphp
@props([
    'scopeType' => 'GLOBAL', // GLOBAL, SERVICE, SERVICE_PROVIDER
    'scopeId' => null,
    'storeUrl' => route('user.booking.settings.holidays.store'),
    'batchUrl' => route('user.booking.settings.holidays.batch'),
    'exceptions' => [], // collection or array of exceptions
    'globalExceptions' => [], // global exceptions if viewing service or provider scope
])

@php
    $exceptionsArray = [];
    foreach ($exceptions as $ex) {
        $dateKey = is_string($ex['local_date'] ?? null)
            ? substr($ex['local_date'], 0, 10)
            : ($ex->local_date ? $ex->local_date->format('Y-m-d') : null);
        if ($dateKey) {
            $exceptionsArray[$dateKey] = [
                'id' => $ex['id'] ?? $ex->id,
                'is_closed' => (bool) ($ex['is_closed'] ?? $ex->is_closed),
                'override_capacity_per_day' => $ex['override_capacity_per_day'] ?? $ex->override_capacity_per_day ?? null,
            ];
        }
    }

    $globalArray = [];
    if (!empty($globalExceptions)) {
        foreach ($globalExceptions as $gex) {
            $gDateKey = is_string($gex['local_date'] ?? null)
                ? substr($gex['local_date'], 0, 10)
                : ($gex->local_date ? $gex->local_date->format('Y-m-d') : null);
            if ($gDateKey && ($gex['is_closed'] ?? $gex->is_closed)) {
                $globalArray[$gDateKey] = true;
            }
        }
    }

    $currentJalaliYear = (int) Jalalian::now()->getYear();
    $currentJalaliMonth = (int) Jalalian::now()->getMonth();
    $todayGregorian = now()->format('Y-m-d');
    $scopeLabel = match ($scopeType) {
        'GLOBAL' => 'سیستم کلی',
        'SERVICE_PROVIDER' => 'ارائه‌دهنده',
        default => 'سرویس',
    };
@endphp

<div
    x-data="jalaliHolidayCalendar({
        scopeType: @js($scopeType),
        storeUrl: @js($storeUrl),
        batchUrl: @js($batchUrl),
        initialYear: {{ $currentJalaliYear }},
        initialMonth: {{ $currentJalaliMonth }},
        todayGregorian: @js($todayGregorian),
        exceptions: @js($exceptionsArray),
        globalClosedDates: @js($globalArray),
        csrfToken: @js(csrf_token())
    })"
    class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-5 sm:p-6 space-y-5"
>
    <div
        class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-4 border-b border-gray-100 dark:border-gray-700/60">
        <div class="flex items-center gap-3 min-w-0">
            <span
                class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </span>
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                        تقویم شمسی مدیریت تعطیلات
                    </h2>
                    <x-ui.badge variant="indigo" size="xs">{{ $scopeLabel }}</x-ui.badge>
                </div>
                <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    روی هر روز کلیک کنید تا وضعیت تعطیلی تغییر کند، یا از ثبت گروهی برای بازه زمانی استفاده نمایید.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    @click="prevMonth()"
                    title="ماه قبل"
                    aria-label="ماه قبل"
                    class="w-10 h-10 rounded-xl inline-flex items-center justify-center border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 hover:text-indigo-600 transition-colors cursor-pointer shrink-0">
                <svg class="w-4 h-4 rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                     stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
            </button>

            <div class="relative min-w-[126px]"
                 @click.outside="monthMenuOpen = false"
                 @keydown.escape.window="monthMenuOpen = false">
                <button type="button"
                        @click="monthMenuOpen = !monthMenuOpen; yearMenuOpen = false"
                        :aria-expanded="monthMenuOpen.toString()"
                        class="w-full h-10 rounded-xl border px-3 text-right text-xs font-bold flex items-center justify-between gap-2 transition-all cursor-pointer select-none bg-gray-50/70 dark:bg-gray-900/60 border-gray-200 dark:border-gray-700 text-gray-900 dark:text-white hover:border-gray-300 dark:hover:border-gray-600"
                        :class="monthMenuOpen ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-900' : ''">
                    <span class="truncate" x-text="jalaliMonths[selectedMonth - 1] || ''"></span>
                    <svg class="w-4 h-4 text-gray-400 transition-transform duration-200 shrink-0"
                         :class="monthMenuOpen ? 'rotate-180 text-indigo-500' : ''"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div x-show="monthMenuOpen"
                     x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                     class="absolute z-40 mt-1.5 w-full min-w-[150px] right-0 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-xl py-1.5 max-h-64 overflow-y-auto">
                    <template x-for="(monthName, index) in jalaliMonths" :key="index">
                        <button type="button"
                                @click="selectMonth(index + 1)"
                                class="w-full px-3 py-2 text-right text-xs font-bold flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                :class="Number(selectedMonth) === index + 1
                                    ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400'
                                    : 'text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/60'">
                            <span x-text="monthName"></span>
                            <svg x-show="Number(selectedMonth) === index + 1"
                                 class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none"
                                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </button>
                    </template>
                </div>
            </div>

            <div class="relative min-w-[96px]"
                 @click.outside="yearMenuOpen = false"
                 @keydown.escape.window="yearMenuOpen = false">
                <button type="button"
                        @click="yearMenuOpen = !yearMenuOpen; monthMenuOpen = false"
                        :aria-expanded="yearMenuOpen.toString()"
                        class="w-full h-10 rounded-xl border px-3 text-right text-xs font-black tabular-nums flex items-center justify-between gap-2 transition-all cursor-pointer select-none bg-gray-50/70 dark:bg-gray-900/60 border-gray-200 dark:border-gray-700 text-gray-900 dark:text-white hover:border-gray-300 dark:hover:border-gray-600"
                        :class="yearMenuOpen ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-900' : ''">
                    <span x-text="toFaDigits(selectedYear)"></span>
                    <svg class="w-4 h-4 text-gray-400 transition-transform duration-200 shrink-0"
                         :class="yearMenuOpen ? 'rotate-180 text-indigo-500' : ''"
                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div x-show="yearMenuOpen"
                     x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                     class="absolute z-40 mt-1.5 w-full min-w-[110px] right-0 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-xl py-1.5 max-h-64 overflow-y-auto">
                    <template x-for="yr in yearRange" :key="yr">
                        <button type="button"
                                @click="selectYear(yr)"
                                class="w-full px-3 py-2 text-right text-xs font-black tabular-nums flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                :class="Number(selectedYear) === yr
                                    ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400'
                                    : 'text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/60'">
                            <span x-text="toFaDigits(yr)"></span>
                            <svg x-show="Number(selectedYear) === yr"
                                 class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none"
                                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </button>
                    </template>
                </div>
            </div>

            <button type="button"
                    @click="nextMonth()"
                    title="ماه بعد"
                    aria-label="ماه بعد"
                    class="w-10 h-10 rounded-xl inline-flex items-center justify-center border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 hover:text-indigo-600 transition-colors cursor-pointer shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
            </button>

            <button type="button"
                    @click="goToToday()"
                    class="h-10 px-3 rounded-xl inline-flex items-center justify-center border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 hover:text-indigo-600 text-xs font-bold transition-colors cursor-pointer whitespace-nowrap">
                امروز
            </button>

            <button type="button"
                    @click="openBatchModal = true"
                    title="تعطیلی گروهی (بازه)"
                    aria-label="تعطیلی گروهی (بازه)"
                    class="w-10 h-10 sm:w-auto sm:h-10 p-0 sm:px-4 inline-flex items-center justify-center gap-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs shadow-rose-600/20 transition-all active:scale-95 cursor-pointer whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span class="hidden sm:inline">تعطیلی گروهی (بازه)</span>
            </button>
        </div>
    </div>

    <div
        class="flex flex-wrap items-center gap-4 text-xs font-bold text-gray-600 dark:text-gray-300 bg-gray-50/70 dark:bg-gray-900/30 px-4 py-3 rounded-xl border border-gray-100 dark:border-gray-700/60">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block"></span>
            <span>روز کاری فعال</span>
        </div>
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-rose-500 inline-block"></span>
            <span>تعطیل (در این لایه)</span>
        </div>
        @if($scopeType !== 'GLOBAL')
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-indigo-500 inline-block"></span>
                <span>تعطیل سراسری سیستم (موروثی)</span>
            </div>
        @endif
        <div class="flex items-center gap-1.5 mr-auto text-[11px] font-medium text-gray-500 dark:text-gray-400">
            <svg class="w-4 h-4 text-amber-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                 stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>با کلیک روی هر روز، وضعیت آن بلافاصله ذخیره می‌شود.</span>
        </div>
    </div>

    <div class="space-y-2.5">
        <div
            class="grid grid-cols-7 text-center text-[11px] sm:text-xs font-black text-gray-500 dark:text-gray-400 py-2.5 bg-gray-50/80 dark:bg-gray-900/40 rounded-xl border border-gray-100 dark:border-gray-700/60">
            <div>شنبه</div>
            <div>یکشنبه</div>
            <div>دوشنبه</div>
            <div>سه‌شنبه</div>
            <div>چهارشنبه</div>
            <div>پنج‌شنبه</div>
            <div class="text-rose-500">جمعه</div>
        </div>

        <div class="grid grid-cols-7 gap-1.5 sm:gap-2 text-center">
            <template x-for="emptyCell in emptyDaysCount" :key="'empty-' + emptyCell">
                <div
                    class="h-14 sm:h-18 rounded-xl bg-gray-50/40 dark:bg-gray-900/15 border border-dashed border-gray-100 dark:border-gray-800/60"></div>
            </template>

            <template x-for="dayObj in monthDays" :key="dayObj.gregorianDate">
                <button type="button"
                        @click="toggleDayHoliday(dayObj)"
                        :disabled="dayObj.saving"
                        :class="[
                            dayObj.isClosed
                                ? 'border-rose-300 dark:border-rose-800/80 bg-rose-50/80 dark:bg-rose-950/35 text-rose-700 dark:text-rose-300 hover:bg-rose-100/80 dark:hover:bg-rose-950/50'
                                : (!dayObj.isClosed && dayObj.isGlobalClosed)
                                    ? 'border-indigo-300 dark:border-indigo-800/80 bg-indigo-50/80 dark:bg-indigo-950/35 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100/80 dark:hover:bg-indigo-950/50'
                                    : 'border-gray-200/80 dark:border-gray-700/70 bg-white dark:bg-gray-800/80 text-gray-800 dark:text-gray-200 hover:border-emerald-400 hover:bg-emerald-50/40 dark:hover:bg-emerald-950/20',
                            dayObj.isToday ? 'ring-2 ring-indigo-500/40 ring-offset-1 dark:ring-offset-gray-800' : ''
                        ]"
                        class="h-14 sm:h-18 rounded-xl border p-2 flex flex-col justify-between items-stretch cursor-pointer transition-all duration-150 active:scale-95 select-none relative group disabled:opacity-60">
                    <div class="flex items-center justify-between w-full">
                        <span class="text-xs sm:text-sm font-black tabular-nums"
                              x-text="toFaDigits(dayObj.dayNumber)"></span>
                        <span x-show="dayObj.saving"
                              class="w-3 h-3 border-2 border-current border-t-transparent rounded-full animate-spin"></span>
                        <span x-show="!dayObj.saving && dayObj.isClosed"
                              class="w-2 h-2 rounded-full bg-rose-500"></span>
                        <span x-show="!dayObj.saving && !dayObj.isClosed && dayObj.isGlobalClosed"
                              class="w-2 h-2 rounded-full bg-indigo-500" title="تعطیل سراسری سیستم"></span>
                        <span x-show="!dayObj.saving && !dayObj.isClosed && !dayObj.isGlobalClosed && dayObj.isToday"
                              class="w-2 h-2 rounded-full bg-emerald-500" title="امروز"></span>
                    </div>

                    <div class="text-[10px] font-bold text-right truncate">
                        <template x-if="dayObj.isClosed">
                            <span class="text-rose-600 dark:text-rose-400">تعطیل</span>
                        </template>
                        <template x-if="!dayObj.isClosed && dayObj.isGlobalClosed">
                            <span class="text-indigo-600 dark:text-indigo-400">سیستم تعطیل</span>
                        </template>
                        <template x-if="!dayObj.isClosed && !dayObj.isGlobalClosed">
                            <span
                                class="text-emerald-600 dark:text-emerald-400 opacity-0 group-hover:opacity-100 transition-opacity">فعال</span>
                        </template>
                    </div>
                </button>
            </template>
        </div>
    </div>

    <div x-show="openBatchModal"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @keydown.escape.window="openBatchModal = false"
         @click.self="openBatchModal = false"
         class="fixed inset-0 z-50 overflow-y-auto bg-gray-950/50 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div x-show="openBatchModal"
             x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0"
             x-transition:enter-end="translate-y-0 sm:scale-100 opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="translate-y-0 sm:scale-100 opacity-100"
             x-transition:leave-end="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0"
             class="bg-white dark:bg-gray-800 w-full sm:max-w-md rounded-t-3xl sm:rounded-2xl max-h-[90dvh] overflow-y-auto p-5 sm:p-6 pb-[calc(1.25rem+env(safe-area-inset-bottom))] sm:pb-6 shadow-2xl border-t sm:border border-gray-200 dark:border-gray-700 space-y-5">
            <div class="sm:hidden w-10 h-1 rounded-full bg-gray-300 dark:bg-gray-600 mx-auto -mt-1 mb-2"></div>
            <div class="flex items-center justify-between pb-3.5 border-b border-gray-100 dark:border-gray-700/60">
                <div class="flex items-center gap-2.5">
                    <span
                        class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                        <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">ثبت تعطیلی گروهی</h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">اعمال وضعیت روی یک بازه تاریخی شمسی</p>
                    </div>
                </div>
                <button type="button"
                        @click="openBatchModal = false"
                        aria-label="بستن"
                        class="w-8 h-8 rounded-xl inline-flex items-center justify-center text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">تاریخ شروع
                        (شمسی)</label>
                    <div class="relative">
                        <input type="text"
                               x-ref="batchStartDate"
                               data-jdp
                               placeholder="مثلاً 1405/01/01"
                               class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3.5 pl-10 text-xs sm:text-sm font-bold text-left dir-ltr text-gray-900 dark:text-white placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all">
                        <span
                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">تاریخ پایان
                        (شمسی)</label>
                    <div class="relative">
                        <input type="text"
                               x-ref="batchEndDate"
                               data-jdp
                               placeholder="مثلاً 1405/01/13"
                               class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3.5 pl-10 text-xs sm:text-sm font-bold text-left dir-ltr text-gray-900 dark:text-white placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all">
                        <span
                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">وضعیت بازه
                        انتخاب‌شده</label>
                    <x-ui.segmented-button
                        model="batchIsClosed"
                        size="default"
                        :full-width="true"
                        :options="['1' => 'تعطیل (رزرو بسته شود)', '0' => 'بازگشت به روز کاری']"
                    />
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-700/60">
                    <button type="button"
                            @click="openBatchModal = false"
                            class="h-10 px-4 rounded-xl bg-gray-100 dark:bg-gray-700/60 text-gray-700 dark:text-gray-200 text-xs font-bold hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                        انصراف
                    </button>
                    <button type="button"
                            @click="submitBatchHoliday()"
                            :disabled="submittingBatch"
                            class="h-10 inline-flex items-center gap-1.5 px-5 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-60 text-white text-xs font-black shadow-xs transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span x-text="submittingBatch ? 'در حال ثبت...' : 'ثبت تعطیلات بازه'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@once
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('jalaliHolidayCalendar', (config) => ({
                scopeType: config.scopeType,
                storeUrl: config.storeUrl,
                batchUrl: config.batchUrl,
                initialYear: config.initialYear,
                initialMonth: config.initialMonth,
                todayGregorian: config.todayGregorian,
                selectedYear: config.initialYear,
                selectedMonth: config.initialMonth,
                exceptions: config.exceptions || {},
                globalClosedDates: config.globalClosedDates || {},
                csrfToken: config.csrfToken,

                monthMenuOpen: false,
                yearMenuOpen: false,
                openBatchModal: false,
                batchIsClosed: '1',
                submittingBatch: false,

                jalaliMonths: [
                    'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
                    'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'
                ],
                yearRange: Array.from({length: 11}, (_, i) => (config.initialYear - 2) + i),

                emptyDaysCount: 0,
                monthDays: [],

                init() {
                    this.renderCalendar();
                },

                toFaDigits(val) {
                    const digits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
                    return String(val ?? '').replace(/\d/g, d => digits[d]);
                },

                notify(type, message) {
                    if (window.toast && typeof window.toast[type] === 'function') {
                        window.toast[type](message);
                    } else if (type === 'error') {
                        alert(message);
                    }
                },

                selectMonth(monthNum) {
                    this.selectedMonth = Number(monthNum);
                    this.monthMenuOpen = false;
                    this.renderCalendar();
                },

                selectYear(yr) {
                    this.selectedYear = Number(yr);
                    this.yearMenuOpen = false;
                    this.renderCalendar();
                },

                goToToday() {
                    this.selectedYear = this.initialYear;
                    this.selectedMonth = this.initialMonth;
                    this.monthMenuOpen = false;
                    this.yearMenuOpen = false;
                    this.renderCalendar();
                },

                prevMonth() {
                    if (Number(this.selectedMonth) === 1) {
                        this.selectedMonth = 12;
                        this.selectedYear = Number(this.selectedYear) - 1;
                    } else {
                        this.selectedMonth = Number(this.selectedMonth) - 1;
                    }
                    this.renderCalendar();
                },

                nextMonth() {
                    if (Number(this.selectedMonth) === 12) {
                        this.selectedMonth = 1;
                        this.selectedYear = Number(this.selectedYear) + 1;
                    } else {
                        this.selectedMonth = Number(this.selectedMonth) + 1;
                    }
                    this.renderCalendar();
                },

                jalaliToGregorian(j_y, j_m, j_d) {
                    j_y = parseInt(j_y, 10);
                    j_m = parseInt(j_m, 10);
                    j_d = parseInt(j_d, 10);

                    let jy = j_y - 979;
                    let jm = j_m - 1;
                    let jd = j_d - 1;

                    let j_day_no = 365 * jy + parseInt(jy / 33, 10) * 8 + parseInt((jy % 33 + 3) / 4, 10);
                    for (let i = 0; i < jm; ++i) {
                        j_day_no += (i < 6) ? 31 : 30;
                    }
                    j_day_no += jd;

                    let g_day_no = j_day_no + 79;

                    let gy = 1600 + 400 * parseInt(g_day_no / 146097, 10);
                    g_day_no = g_day_no % 146097;

                    let leap = true;
                    if (g_day_no >= 36525) {
                        g_day_no--;
                        gy += 100 * parseInt(g_day_no / 36524, 10);
                        g_day_no = g_day_no % 36524;

                        if (g_day_no >= 365) {
                            g_day_no++;
                        } else {
                            leap = false;
                        }
                    }

                    gy += 4 * parseInt(g_day_no / 1461, 10);
                    g_day_no = g_day_no % 1461;

                    if (g_day_no >= 366) {
                        leap = false;
                        g_day_no--;
                        gy += parseInt(g_day_no / 365, 10);
                        g_day_no = g_day_no % 365;
                    }

                    let g_m, g_d;
                    let sal_a = [0, 31, (leap ? 29 : 28), 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
                    for (g_m = 0; g_m < 13; g_m++) {
                        let v = sal_a[g_m];
                        if (g_day_no < v) break;
                        g_day_no -= v;
                    }
                    g_d = g_day_no + 1;

                    let mm = g_m < 10 ? '0' + g_m : g_m;
                    let dd = g_d < 10 ? '0' + g_d : g_d;
                    return `${gy}-${mm}-${dd}`;
                },

                isJalaliLeap(year) {
                    return ((((year - (year > 0 ? 474 : 473)) % 2820) + 474 + 38) * 682) % 2816 < 682;
                },

                getJalaliMonthDays(year, month) {
                    if (month <= 6) return 31;
                    if (month <= 11) return 30;
                    return this.isJalaliLeap(year) ? 30 : 29;
                },

                renderCalendar() {
                    const yr = Number(this.selectedYear);
                    const mo = Number(this.selectedMonth);
                    const totalDays = this.getJalaliMonthDays(yr, mo);

                    const firstDayGregorianStr = this.jalaliToGregorian(yr, mo, 1);
                    const firstDayObj = new Date(firstDayGregorianStr + 'T00:00:00');
                    const dayOfWeekGregorian = firstDayObj.getDay();
                    this.emptyDaysCount = (dayOfWeekGregorian + 1) % 7;

                    const days = [];
                    for (let d = 1; d <= totalDays; d++) {
                        const gDate = this.jalaliToGregorian(yr, mo, d);
                        const ex = this.exceptions[gDate];
                        const isClosed = ex ? !!ex.is_closed : false;
                        const isGlobalClosed = !!this.globalClosedDates[gDate];

                        days.push({
                            dayNumber: d,
                            gregorianDate: gDate,
                            isClosed: isClosed,
                            isGlobalClosed: isGlobalClosed,
                            isToday: gDate === this.todayGregorian,
                            saving: false,
                        });
                    }
                    this.monthDays = days;
                },

                async toggleDayHoliday(dayObj) {
                    if (dayObj.saving) return;

                    const newStatus = !dayObj.isClosed;
                    dayObj.isClosed = newStatus;
                    dayObj.saving = true;

                    if (newStatus) {
                        this.exceptions[dayObj.gregorianDate] = {is_closed: true};
                    } else {
                        delete this.exceptions[dayObj.gregorianDate];
                    }

                    try {
                        const response = await fetch(this.storeUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken
                            },
                            body: JSON.stringify({
                                local_date: dayObj.gregorianDate,
                                is_closed: newStatus ? 1 : 0
                            })
                        });
                        const resData = await response.json();
                        if (!resData.success) {
                            dayObj.isClosed = !newStatus;
                            if (newStatus) {
                                delete this.exceptions[dayObj.gregorianDate];
                            } else {
                                this.exceptions[dayObj.gregorianDate] = {is_closed: true};
                            }
                            this.notify('error', resData.message || 'خطا در بروزرسانی وضعیت روز.');
                        } else {
                            this.notify('success', newStatus ? 'روز به عنوان تعطیل ثبت شد.' : 'تعطیلی روز لغو شد.');
                        }
                    } catch (e) {
                        console.error('Error updating holiday status:', e);
                        dayObj.isClosed = !newStatus;
                        this.notify('error', 'خطا در ارتباط با سرور.');
                    } finally {
                        dayObj.saving = false;
                    }
                },

                async submitBatchHoliday() {
                    const startVal = this.$refs.batchStartDate?.value;
                    const endVal = this.$refs.batchEndDate?.value;

                    if (!startVal || !endVal) {
                        this.notify('error', 'لطفاً هر دو تاریخ شروع و پایان را وارد کنید.');
                        return;
                    }

                    this.submittingBatch = true;
                    try {
                        const response = await fetch(this.batchUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken
                            },
                            body: JSON.stringify({
                                start_date: startVal,
                                end_date: endVal,
                                is_closed: String(this.batchIsClosed) === '1' ? 1 : 0
                            })
                        });
                        const resData = await response.json();
                        if (resData.success) {
                            this.openBatchModal = false;
                            window.location.reload();
                        } else {
                            this.notify('error', resData.message || 'بروز خطا در ثبت تعطیلات گروهی.');
                        }
                    } catch (e) {
                        console.error('Error submitting batch holiday:', e);
                        this.notify('error', 'بروز خطا در ثبت تعطیلات گروهی.');
                    } finally {
                        this.submittingBatch = false;
                    }
                }
            }));
        });
    </script>
@endonce

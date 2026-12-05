<div class="space-y-6" x-data="{
    draggedAppointmentId: null,
    isDragging: false,
    showModal: @entangle('showModal'),
    showDetailsModal: @entangle('showDetailsModal'),
    init() {
        this.$watch('showModal', value => this.updateBodyScroll());
        this.$watch('showDetailsModal', value => this.updateBodyScroll());
        this.updateBodyScroll();
    },
    updateBodyScroll() {
        if (this.showModal || this.showDetailsModal) {
            document.body.classList.add('overflow-hidden');
        } else {
            document.body.classList.remove('overflow-hidden');
        }
    },
    handleDragStart(e, id) {
        this.draggedAppointmentId = id;
        this.isDragging = true;
        e.dataTransfer.setData('text/plain', id);
        e.dataTransfer.effectAllowed = 'move';
    },
    handleDragEnd(e) {
        this.isDragging = false;
        this.draggedAppointmentId = null;
    },
    handleDrop(e, providerId, startTime) {
        e.preventDefault();
        this.isDragging = false;
        const id = this.draggedAppointmentId || e.dataTransfer.getData('text/plain');
        if (id) {
            $wire.rescheduleAppointment(parseInt(id), parseInt(providerId), startTime);
        }
    }
}">

    {{-- Toast Notifications --}}
    @if ($toastSuccess)
        <div class="flex items-center justify-between gap-3 rounded-2xl border border-emerald-200/80 dark:border-emerald-800/60 bg-emerald-50/90 dark:bg-emerald-950/40 px-4 py-3.5 text-emerald-800 dark:text-emerald-200 shadow-xs">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-8 h-8 rounded-xl bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </span>
                <span class="text-xs sm:text-sm font-bold truncate">{{ $toastSuccess }}</span>
            </div>
            <button type="button" wire:click="$set('toastSuccess', null)" aria-label="بستن اعلان" class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-100 dark:text-emerald-400 dark:hover:bg-emerald-900/60 transition-colors cursor-pointer shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    @endif

    @if ($toastError)
        <div class="flex items-center justify-between gap-3 rounded-2xl border border-rose-200/80 dark:border-rose-800/60 bg-rose-50/90 dark:bg-rose-950/40 px-4 py-3.5 text-rose-800 dark:text-rose-200 shadow-xs">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-8 h-8 rounded-xl bg-rose-100 dark:bg-rose-900/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <span class="text-xs sm:text-sm font-bold truncate">{{ $toastError }}</span>
            </div>
            <button type="button" wire:click="$set('toastError', null)" aria-label="بستن خطا" class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-100 dark:text-rose-400 dark:hover:bg-rose-900/60 transition-colors cursor-pointer shrink-0">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    @endif

    {{-- Executive Dashboard KPI Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 {{ ($isQueueEnabled && $waitlistCount > 0) ? 'lg:grid-cols-5' : '' }} gap-3 sm:gap-4">
        <x-ui.kpi-card label="کل نوبت‌های امروز" :value="$totalAppointmentsCount" variant="indigo">
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </x-slot:icon>
        </x-ui.kpi-card>

        <x-ui.kpi-card label="نوبت‌های قطعی" :value="$confirmedCount" variant="emerald">
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </x-slot:icon>
        </x-ui.kpi-card>

        <x-ui.kpi-card label="پیش‌نویس‌ها" :value="$draftCount" variant="default">
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            </x-slot:icon>
            @if ($draftCount > 0)
                <x-slot:extra>
                    <button type="button" wire:click="confirmAllDrafts" class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200/80 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/60 transition-colors cursor-pointer" title="تایید قطعی همه">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span>تایید همه</span>
                    </button>
                </x-slot:extra>
            @endif
        </x-ui.kpi-card>

        <x-ui.kpi-card label="ظرفیت خالی پذیرش" :value="$totalRemainingCapacitySum" variant="amber">
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </x-slot:icon>
        </x-ui.kpi-card>

        @if ($isQueueEnabled && $waitlistCount > 0)
            <x-ui.kpi-card label="در صف انتظار" :value="$waitlistCount" unit="نفر" variant="amber" wire:click="toggleWaitlistDrawer" class="cursor-pointer border-amber-200/80 dark:border-amber-800/60">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </x-slot:icon>
                <x-slot:extra>
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-700 dark:text-amber-300">
                        <span>مشاهده صف انتظار</span>
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </span>
                </x-slot:extra>
            </x-ui.kpi-card>
        @endif
    </div>

    {{-- Top Navigation & View Mode Bar --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl p-3 sm:p-4 border border-gray-100 dark:border-gray-700/50 shadow-xs">
        <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-2.5 sm:gap-3">
            {{-- Date Navigation & Jalali DatePicker (Mobile-first 12-col grid) --}}
            <div class="grid grid-cols-12 sm:flex sm:items-center gap-2">
                <div class="col-span-5 sm:w-auto inline-flex items-center justify-between bg-gray-100/80 dark:bg-gray-900/70 rounded-xl p-1 border border-gray-200/80 dark:border-gray-700/60 shrink-0 h-10">
                    <button type="button" wire:click="previousPeriod" class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-600 dark:text-gray-300 hover:bg-white dark:hover:bg-gray-800 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors cursor-pointer" title="بازه قبل">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </button>
                    <button type="button" wire:click="today" class="px-2 sm:px-3 h-8 inline-flex items-center justify-center text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:bg-white dark:hover:bg-gray-800 rounded-lg transition-colors cursor-pointer">امروز</button>
                    <button type="button" wire:click="nextPeriod" class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-600 dark:text-gray-300 hover:bg-white dark:hover:bg-gray-800 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors cursor-pointer" title="بازه بعد">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                </div>

                <div class="col-span-7 sm:w-[175px] relative">
                    <div class="absolute inset-y-0 right-3 flex items-center pointer-events-none text-indigo-600 dark:text-indigo-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <input type="text"
                           wire:model.live="selectedDateJalali"
                           data-jdp
                           data-jdp-only-date
                           class="w-full h-10 pr-9 pl-3 bg-gray-50/70 dark:bg-gray-900/60 border border-gray-200/80 dark:border-gray-700/60 rounded-xl text-xs sm:text-sm font-bold text-gray-800 dark:text-gray-100 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden cursor-pointer text-center transition-colors tabular-nums"
                           placeholder="انتخاب تاریخ...">
                </div>

                <div class="hidden sm:inline-flex items-center gap-1.5 h-10 px-3 rounded-xl text-xs font-bold text-indigo-700 dark:text-indigo-300 bg-indigo-50/70 dark:bg-indigo-950/50 border border-indigo-100 dark:border-indigo-800/50 whitespace-nowrap tabular-nums">
                    <svg class="w-4 h-4 shrink-0 text-indigo-500 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    @if ($calendarView === 'week')
                        <span>هفته: {{ $weekDays[0]['jalali_date'] ?? '' }} تا {{ $weekDays[6]['jalali_date'] ?? '' }}</span>
                    @elseif ($calendarView === 'month')
                        <span>{{ $monthData['year_month_title'] ?? '' }}</span>
                    @else
                        <span>{{ $dayOfWeekJalali }}</span>
                    @endif
                </div>

                {{-- Non-blocking Livewire Loading Indicator --}}
                <div wire:loading.flex class="col-span-12 items-center justify-center gap-1.5 h-10 px-3 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-100 dark:border-indigo-800/50 text-indigo-600 dark:text-indigo-300 text-xs font-bold">
                    <svg class="w-3.5 h-3.5 animate-spin shrink-0" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span>در حال بارگذاری...</span>
                </div>
            </div>

            {{-- View Switchers & Waitlist Drawer Trigger (Full-width on mobile) --}}
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 lg:justify-end">
                @if ($isQueueEnabled || $calendarView === 'week')
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        @if ($isQueueEnabled)
                            <button type="button"
                                    wire:click="toggleWaitlistDrawer"
                                    class="flex-1 sm:flex-none h-10 px-3 rounded-xl text-xs font-bold transition-colors inline-flex items-center justify-center gap-1.5 border cursor-pointer {{ $showWaitlistDrawer ? 'bg-amber-500 text-white border-amber-600' : ($waitlistCount > 0 ? 'bg-amber-50 dark:bg-amber-950/50 border-amber-200 dark:border-amber-800/60 text-amber-800 dark:text-amber-200 hover:bg-amber-100 dark:hover:bg-amber-900/50' : 'bg-gray-50 dark:bg-gray-900/60 border-gray-200/80 dark:border-gray-700/60 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800') }}"
                                    title="نمایش یا پنهان‌سازی صف انتظار">
                                <svg class="w-4 h-4 shrink-0 {{ $showWaitlistDrawer ? 'text-white' : 'text-amber-600 dark:text-amber-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>صف انتظار</span>
                                @if ($waitlistCount > 0)
                                    <span class="inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-black rounded-full tabular-nums {{ $showWaitlistDrawer ? 'bg-white text-amber-700' : 'bg-amber-500 text-white' }}">
                                        {{ $waitlistCount }}
                                    </span>
                                @endif
                            </button>
                        @endif

                        @if ($calendarView === 'week')
                            <button type="button"
                                    wire:click="toggleShowEmptySlots"
                                    class="flex-1 sm:flex-none h-10 px-3 rounded-xl text-xs font-bold transition-colors inline-flex items-center justify-center gap-1.5 border cursor-pointer {{ $showEmptySlots ? 'bg-emerald-50 dark:bg-emerald-950/50 border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300' : 'bg-gray-50 dark:bg-gray-900/60 border-gray-200/80 dark:border-gray-700/60 text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800' }}"
                                    title="نمایش یا عدم نمایش اسلات‌های خالی در تقویم هفتگی">
                                <span class="w-2 h-2 rounded-full {{ $showEmptySlots ? 'bg-emerald-500' : 'bg-gray-400' }}"></span>
                                <span>اسلات خالی: {{ $showEmptySlots ? 'فعال' : 'غیرفعال' }}</span>
                            </button>
                        @endif
                    </div>
                @endif

                <div class="grid grid-cols-3 sm:inline-flex items-center bg-gray-100/80 dark:bg-gray-900/70 p-1 rounded-xl border border-gray-200/80 dark:border-gray-700/60 h-10 w-full sm:w-auto">
                    <button type="button" wire:click="setCalendarView('day')" class="h-8 px-2.5 sm:px-3 rounded-lg text-xs font-bold transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer {{ $calendarView === 'day' ? 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 shadow-2xs border border-gray-200/60 dark:border-gray-700' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>روزانه</span>
                    </button>
                    <button type="button" wire:click="setCalendarView('week')" class="h-8 px-2.5 sm:px-3 rounded-lg text-xs font-bold transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer {{ $calendarView === 'week' ? 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 shadow-2xs border border-gray-200/60 dark:border-gray-700' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7"/></svg>
                        <span>هفتگی</span>
                    </button>
                    <button type="button" wire:click="setCalendarView('month')" class="h-8 px-2.5 sm:px-3 rounded-lg text-xs font-bold transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer {{ $calendarView === 'month' ? 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 shadow-2xs border border-gray-200/60 dark:border-gray-700' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                        <span>ماهانه</span>
                    </button>
                </div>

                @if ($calendarView === 'day')
                    <div class="grid grid-cols-2 sm:inline-flex items-center bg-gray-100/80 dark:bg-gray-900/70 p-1 rounded-xl border border-gray-200/80 dark:border-gray-700/60 h-10 w-full sm:w-auto">
                        <button type="button" wire:click="setViewMode('grid')" class="h-8 px-2.5 sm:px-3 rounded-lg text-xs font-bold transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer {{ $viewMode === 'grid' ? 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 shadow-2xs border border-gray-200/60 dark:border-gray-700' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h7v5H4V6zm9 0h7v5h-7V6zM4 13h7v5H4v-5zm9 0h7v5h-7v-5z"/></svg>
                            <span>ماتریسی</span>
                        </button>
                        <button type="button" wire:click="setViewMode('timeline')" class="h-8 px-2.5 sm:px-3 rounded-lg text-xs font-bold transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer {{ $viewMode === 'timeline' ? 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 shadow-2xs border border-gray-200/60 dark:border-gray-700' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            <span>تایم‌لاین</span>
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Unified Responsive Filter Bar (Desktop Inline / Mobile Bottom Sheet via x-ui.filter-trigger) --}}
    @php
        $activeFiltersCount = ($selectedProviderId ? 1 : 0) + ($selectedServiceId ? 1 : 0) + ($statusFilter ? 1 : 0);
        $activeProviderLabel = $selectedProviderId
            ? (collect($filterProviders)->firstWhere('id', $selectedProviderId)?->name ?? ('همه ' . config('booking.labels.providers')))
            : ('همه ' . config('booking.labels.providers'));
        $activeServiceObj = $selectedServiceId ? collect($services)->firstWhere('id', $selectedServiceId) : null;
        $activeServiceLabel = $activeServiceObj
            ? ($activeServiceObj->name . ($activeServiceObj->custom_schedule_enabled ? ' (برنامه اختصاصی)' : ''))
            : ('همه ' . config('booking.labels.services', 'سرویس‌ها'));
        $statusFilterMeta = [
            '' => ['label' => 'همه وضعیت‌ها', 'color' => 'bg-gray-400'],
            'CONFIRMED' => ['label' => 'قطعی / تایید شده', 'color' => 'bg-emerald-500'],
            'PENDING' => ['label' => 'در انتظار تایید', 'color' => 'bg-amber-500'],
            'PENDING_PAYMENT' => ['label' => 'در انتظار پرداخت', 'color' => 'bg-yellow-500'],
            'DONE' => ['label' => 'انجام شده', 'color' => 'bg-blue-500'],
            'DRAFT' => ['label' => 'پیش‌نویس', 'color' => 'bg-gray-400'],
            'NO_SHOW' => ['label' => 'عدم حضور', 'color' => 'bg-rose-400'],
            'RESCHEDULED' => ['label' => 'جابجا شده', 'color' => 'bg-purple-500'],
            'CANCELED_BY_ADMIN' => ['label' => 'لغو شده (ادمین)', 'color' => 'bg-rose-600'],
            'CANCELED_BY_CLIENT' => ['label' => 'لغو شده (مشتری)', 'color' => 'bg-rose-600'],
        ];
        $activeStatusMeta = $statusFilterMeta[$statusFilter ?? ''] ?? $statusFilterMeta[''];
    @endphp

    <x-ui.filter-bar
        id="booking-schedule-filter"
        title="فیلتر و گام زمانی تقویم"
        grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end"
        class="sm:z-40"
    >
        {{-- 1. Provider Filter Dropdown (Single Livewire Round-trip) --}}
        <div x-data="{ open: false, search: '' }" @click.outside="open = false" class="relative">
            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">{{ config('booking.labels.provider') }}</label>
            <button @click="open = !open" type="button" class="w-full h-10 flex items-center justify-between gap-2 px-3 bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/60 rounded-xl text-xs sm:text-sm font-bold text-gray-800 dark:text-gray-100 hover:border-indigo-300 dark:hover:border-indigo-600 focus:border-indigo-500 transition-colors text-right cursor-pointer">
                <div class="flex items-center gap-2 truncate">
                    <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
                    <span class="truncate">{{ $activeProviderLabel }}</span>
                </div>
                <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="absolute z-50 mt-1.5 w-full min-w-[220px] bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 p-2 space-y-1 text-xs">
                <div class="relative mb-1">
                    <input type="text" x-model="search" placeholder="جستجوی {{ config('booking.labels.provider') }}..." class="w-full pl-3 pr-8 py-1.5 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-xs text-gray-800 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <svg class="w-3.5 h-3.5 text-gray-400 absolute right-2.5 top-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <div class="max-h-48 overflow-y-auto space-y-0.5 custom-scrollbar">
                    <button type="button" wire:click="$set('selectedProviderId', null)" @click="open = false" class="w-full text-right px-3 py-2 rounded-xl hover:bg-indigo-50 dark:hover:bg-indigo-950/50 flex items-center justify-between font-bold cursor-pointer {{ !$selectedProviderId ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/40' : 'text-gray-700 dark:text-gray-300' }}">
                        <span>همه {{ config('booking.labels.providers') }}</span>
                        @if (!$selectedProviderId)
                            <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        @endif
                    </button>
                    @foreach ($filterProviders as $prov)
                        <button type="button"
                                x-show="search === '' || '{{ addslashes($prov->name) }}'.toLowerCase().includes(search.toLowerCase())"
                                wire:click="$set('selectedProviderId', {{ $prov->id }})"
                                @click="open = false"
                                class="w-full text-right px-3 py-2 rounded-xl hover:bg-indigo-50 dark:hover:bg-indigo-950/50 flex items-center justify-between font-bold transition-colors cursor-pointer {{ (string)$selectedProviderId === (string)$prov->id ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/40' : 'text-gray-700 dark:text-gray-300' }}">
                            <div class="flex items-center gap-2 truncate">
                                <div class="w-5 h-5 rounded-md bg-indigo-100 dark:bg-indigo-900 text-indigo-600 dark:text-indigo-300 text-[10px] font-black flex items-center justify-center shrink-0">
                                    {{ mb_substr($prov->name, 0, 1) }}
                                </div>
                                <span class="truncate">{{ $prov->name }}</span>
                            </div>
                            @if ((string)$selectedProviderId === (string)$prov->id)
                                <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 2. Service Filter Dropdown (Single Livewire Round-trip) --}}
        <div x-data="{ open: false, search: '' }" @click.outside="open = false" class="relative">
            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">{{ config('booking.labels.service', 'سرویس') }} نوبت‌دهی</label>
            <button @click="open = !open" type="button" class="w-full h-10 flex items-center justify-between gap-2 px-3 bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/60 rounded-xl text-xs sm:text-sm font-bold text-gray-800 dark:text-gray-100 hover:border-indigo-300 dark:hover:border-indigo-600 focus:border-indigo-500 transition-colors text-right cursor-pointer">
                <div class="flex items-center gap-2 truncate">
                    <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
                    <span class="truncate">{{ $activeServiceLabel }}</span>
                </div>
                <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="absolute z-50 mt-1.5 w-full min-w-[220px] bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 p-2 space-y-1 text-xs">
                <div class="relative mb-1">
                    <input type="text" x-model="search" placeholder="جستجوی {{ config('booking.labels.service', 'سرویس') }}..." class="w-full pl-3 pr-8 py-1.5 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-xs text-gray-800 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <svg class="w-3.5 h-3.5 text-gray-400 absolute right-2.5 top-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <div class="max-h-48 overflow-y-auto space-y-0.5 custom-scrollbar">
                    <button type="button" wire:click="$set('selectedServiceId', null)" @click="open = false" class="w-full text-right px-3 py-2 rounded-xl hover:bg-indigo-50 dark:hover:bg-indigo-950/50 flex items-center justify-between font-bold cursor-pointer {{ !$selectedServiceId ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/40' : 'text-gray-700 dark:text-gray-300' }}">
                        <span>همه {{ config('booking.labels.services', 'سرویس‌ها') }}</span>
                        @if (!$selectedServiceId)
                            <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        @endif
                    </button>
                    @foreach ($services as $svc)
                        <button type="button"
                                x-show="search === '' || '{{ addslashes($svc->name) }}'.toLowerCase().includes(search.toLowerCase())"
                                wire:click="$set('selectedServiceId', {{ $svc->id }})"
                                @click="open = false"
                                class="w-full text-right px-3 py-2 rounded-xl hover:bg-indigo-50 dark:hover:bg-indigo-950/50 flex items-center justify-between gap-2 font-bold transition-colors cursor-pointer {{ (string)$selectedServiceId === (string)$svc->id ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/40' : 'text-gray-700 dark:text-gray-300' }}">
                            <span class="truncate">{{ $svc->name }}</span>
                            <div class="flex items-center gap-1.5 shrink-0">
                                @if ($svc->custom_schedule_enabled)
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400">اختصاصی</span>
                                @endif
                                @if ((string)$selectedServiceId === (string)$svc->id)
                                    <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                @endif
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 3. Status Filter Dropdown (Single Livewire Round-trip) --}}
        <div x-data="{ open: false, search: '' }" @click.outside="open = false" class="relative">
            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">وضعیت نوبت</label>
            <button @click="open = !open" type="button" class="w-full h-10 flex items-center justify-between gap-2 px-3 bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/60 rounded-xl text-xs sm:text-sm font-bold text-gray-800 dark:text-gray-100 hover:border-indigo-300 dark:hover:border-indigo-600 focus:border-indigo-500 transition-colors text-right cursor-pointer">
                <div class="flex items-center gap-2 truncate">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $activeStatusMeta['color'] }}"></span>
                    <span class="truncate">{{ $activeStatusMeta['label'] }}</span>
                </div>
                <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="absolute z-50 mt-1.5 w-full min-w-[220px] bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 p-2 space-y-1 text-xs">
                <div class="relative mb-1">
                    <input type="text" x-model="search" placeholder="جستجوی وضعیت..." class="w-full pl-3 pr-8 py-1.5 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-xs text-gray-800 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <svg class="w-3.5 h-3.5 text-gray-400 absolute right-2.5 top-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <div class="max-h-48 overflow-y-auto space-y-0.5 custom-scrollbar">
                    @foreach ($statusFilterMeta as $stKey => $stInfo)
                        <button type="button"
                                x-show="search === '' || '{{ addslashes($stInfo['label']) }}'.toLowerCase().includes(search.toLowerCase())"
                                wire:click="$set('statusFilter', '{{ $stKey }}')"
                                @click="open = false"
                                class="w-full text-right px-3 py-2 rounded-xl hover:bg-indigo-50 dark:hover:bg-indigo-950/50 flex items-center justify-between font-bold transition-colors cursor-pointer {{ ($statusFilter ?? '') === $stKey ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/40' : 'text-gray-700 dark:text-gray-300' }}">
                            <div class="flex items-center gap-2 truncate">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $stInfo['color'] }}"></span>
                                <span class="truncate">{{ $stInfo['label'] }}</span>
                            </div>
                            @if (($statusFilter ?? '') === $stKey)
                                <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 4. Time Step Control + Reset --}}
        <div>
            <div class="flex items-center justify-between gap-2 mb-1.5">
                <label class="flex items-center gap-1.5 text-xs font-bold text-gray-700 dark:text-gray-300">
                    <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>گام زمانی تقویم</span>
                </label>
                @if ($activeFiltersCount > 0)
                    <button type="button" wire:click="resetFilters" class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>پاکسازی</span>
                    </button>
                @endif
            </div>
            @if ($isStepLocked)
                <div class="flex items-center gap-2 h-10 px-3 bg-amber-50/80 border border-amber-200/80 rounded-xl text-amber-800 text-xs font-bold dark:bg-amber-950/40 dark:border-amber-800/60 dark:text-amber-200 tabular-nums">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span>ثابت ({{ $timeStepMinutes }} دقیقه)</span>
                </div>
            @else
                <div class="flex items-center justify-between gap-2 h-10 px-2.5 bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/60 rounded-xl">
                    <div class="flex items-center gap-1.5">
                        <input type="number" min="5" max="480" step="5" wire:model.blur="timeStepMinutes"
                               class="w-14 h-7 px-1 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg text-center text-xs font-black text-indigo-600 dark:text-indigo-400 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-hidden tabular-nums"
                               title="گام زمانی (دقیقه)">
                        <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 shrink-0">دقیقه</span>
                    </div>
                    <div class="flex items-center gap-1">
                        @foreach([15, 30, 60] as $step)
                            <button type="button" wire:click="setStep({{ $step }})"
                                    class="px-2 py-1 rounded-lg text-[10px] font-black transition-colors cursor-pointer tabular-nums {{ $timeStepMinutes == $step ? 'bg-indigo-600 text-white shadow-2xs' : 'bg-gray-100 dark:bg-gray-900 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700' }}">
                                {{ $step }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </x-ui.filter-bar>

    {{-- ========================================== --}}
    {{-- VIEW MODE 1: GRID VIEW (Vertical Columns)  --}}
    {{-- ========================================== --}}
    {{-- ========================================== --}}
    {{-- نمای ماتریس بلوک‌های زمانی (Time-Block Grid) با اطلاعات کامل --}}
    {{-- ========================================== --}}
    @if ($calendarView === 'day')
        @if ($viewMode === 'grid')
        <div class="flex flex-col gap-5">
            @forelse ($providerSchedules as $pData)
                @php
                    $sourceBadge = null;
                    if (!$pData['policy']['is_closed'] && !empty($pData['policy']['rule_source'])) {
                        $sourceBadge = match($pData['policy']['rule_source']) {
                            'SERVICE_PROVIDER' => ['label' => 'برنامه اختصاصی ' . config('booking.labels.provider'), 'variant' => 'indigo'],
                            'SERVICE' => ['label' => 'برنامه ' . config('booking.labels.service', 'سرویس'), 'variant' => 'purple'],
                            'EXCEPTION' => ['label' => 'استثنای تاریخی', 'variant' => 'amber'],
                            default => ['label' => 'برنامه عمومی سیستم', 'variant' => 'default'],
                        };
                    }
                @endphp
                <x-ui.accordion-card
                    wire:key="grid-provider-{{ $pData['provider']->id }}"
                    :open="true"
                    variant="indigo"
                    bodyClass="p-4 sm:p-5"
                >
                    <x-slot:icon>
                        <span class="font-black text-xs">{{ mb_substr($pData['provider']->name, 0, 2) }}</span>
                    </x-slot:icon>

                    <x-slot:heading>{{ $pData['provider']->name }}</x-slot:heading>

                    <x-slot:badge>
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <x-ui.badge :variant="$pData['policy']['is_closed'] ? 'rose' : 'emerald'" :dot="true" size="xs">
                                {{ $pData['policy']['is_closed'] ? 'تعطیل' : 'حضور دارد' }}
                            </x-ui.badge>
                            @if ($sourceBadge)
                                <x-ui.badge :variant="$sourceBadge['variant']" size="xs">
                                    {{ $sourceBadge['label'] }}
                                </x-ui.badge>
                            @endif
                        </div>
                    </x-slot:badge>

                    @if (!$pData['policy']['is_closed'])
                        <x-slot:actions>
                            <div class="hidden md:flex items-center gap-2 text-[11px] font-bold text-gray-600 dark:text-gray-300 tabular-nums">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-gray-50 dark:bg-gray-900/60 border border-gray-200/80 dark:border-gray-700/60">
                                    <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>{{ $pData['effective_slot_duration'] }} دقیقه</span>
                                </span>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-gray-50 dark:bg-gray-900/60 border border-gray-200/80 dark:border-gray-700/60">
                                    <span>ظرفیت اسلات: {{ $pData['policy']['capacity_per_slot'] ?: 'نامحدود' }}</span>
                                </span>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl border {{ $pData['daily_remaining'] === 0 ? 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800/60 text-rose-700 dark:text-rose-300' : 'bg-gray-50 dark:bg-gray-900/60 border-gray-200/80 dark:border-gray-700/60' }}">
                                    <span>ظرفیت روز: {{ $pData['capacity_per_day'] !== null ? ($pData['capacity_per_day'] . ' (' . $pData['daily_remaining'] . ' مانده)') : 'نامحدود' }}</span>
                                </span>
                            </div>
                        </x-slot:actions>
                    @endif

                    {{-- Time Slots Matrix --}}
                    <div>
                        @if ($pData['policy']['is_closed'] && empty($pData['slots']))
                            <div class="flex flex-col items-center justify-center text-gray-400 dark:text-gray-500 py-10 gap-2">
                                <svg class="w-10 h-10 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span class="text-sm font-bold">امروز برنامه کاری ندارد</span>
                            </div>
                        @else
                            @if ($pData['policy']['is_closed'])
                                <div class="mb-4 p-3 bg-amber-50 dark:bg-amber-950/40 border border-amber-200/80 dark:border-amber-800/60 text-amber-800 dark:text-amber-300 rounded-xl text-xs font-bold flex items-center justify-between">
                                    <span>این تاریخ تعطیل است (نوبت‌دهی جدید غیرفعال است)</span>
                                    <span class="text-[11px] font-bold opacity-80 tabular-nums">{{ count($pData['slots']) }} نوبت ثبت‌شده</span>
                                </div>
                            @endif
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-3.5">
                                @forelse ($pData['slots'] as $slot)
                                    @php
                                        $isMulti = ($slot['capacity'] ?? 1) > 1;
                                    @endphp

                                    {{-- 1. BREAK SLOT --}}
                                    @if ($slot['in_break'])
                                        <div class="flex flex-col justify-between p-3.5 rounded-2xl bg-slate-100/80 dark:bg-slate-900/80 border border-slate-200/80 dark:border-slate-800 opacity-75 cursor-not-allowed min-h-[100px]">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-xs font-black text-slate-800 dark:text-slate-200 bg-slate-200/80 dark:bg-slate-800 px-2.5 py-1 rounded-xl dir-ltr tabular-nums">
                                                    {{ $slot['start_time'] }} - {{ $slot['end_time'] }}
                                                </span>
                                                <span class="inline-flex items-center gap-1 text-xs font-bold text-slate-700 dark:text-slate-300 bg-slate-200/80 dark:bg-slate-800 border border-slate-300/80 dark:border-slate-700 px-2 py-0.5 rounded-lg">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    <span>استراحت</span>
                                                </span>
                                            </div>
                                            <p class="text-xs font-bold text-slate-500 dark:text-slate-400 mt-2">خارج از ساعات پذیرش نوبت</p>
                                        </div>

                                    {{-- 2. MULTI-CAPACITY GROUP CONTAINER (Renders 0 or 1+ booked appointments + next booking button) --}}
                                    @elseif ($isMulti)
                                        <div class="p-3.5 rounded-2xl border-2 border-slate-300 dark:border-slate-700 bg-slate-100/60 dark:bg-slate-900/50 shadow-xs flex flex-col justify-between min-h-[110px] space-y-2.5 relative">
                                            {{-- Group Header --}}
                                            <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-200 dark:border-slate-800">
                                                <div class="flex items-center gap-1.5 px-3 py-1 rounded-xl bg-slate-800 text-white dark:bg-slate-200 dark:text-slate-900 font-black text-xs dir-ltr shadow-xs">
                                                    <span>{{ $slot['start_time'] }}</span>
                                                    <span class="text-[10px] opacity-75 font-normal">تا</span>
                                                    <span>{{ $slot['end_time'] }}</span>
                                                </div>
                                                <div class="flex items-center gap-1.5 text-[10px] font-black text-slate-700 dark:text-slate-300 bg-slate-200/80 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 px-2.5 py-1 rounded-xl shadow-2xs">
                                                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20H2v-2a3 3 0 015.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                                                    <span>ظرفیت {{ $slot['capacity'] }} نفر</span>
                                                </div>
                                            </div>

                                            {{-- Existing Booked Appointments inside Group --}}
                                            @if (!empty($slot['appointments']))
                                                <div class="space-y-2">
                                                    @foreach ($slot['appointments'] as $apt)
                                                        @php
                                                            $cardBg = match($apt['status']) {
                                                                \Modules\Booking\Entities\Appointment::STATUS_DRAFT => 'border-r-4 border-r-dashed border-r-indigo-500 bg-indigo-50/90 dark:bg-indigo-950/60 text-indigo-950 dark:text-indigo-100 border border-indigo-300 dark:border-indigo-700 border-dashed shadow-2xs',
                                                                \Modules\Booking\Entities\Appointment::STATUS_CONFIRMED => 'border-r-4 border-r-emerald-500 bg-emerald-50/90 dark:bg-emerald-950/60 text-emerald-950 dark:text-emerald-100 border border-emerald-300 dark:border-emerald-700',
                                                                \Modules\Booking\Entities\Appointment::STATUS_PENDING => 'border-r-4 border-r-amber-500 bg-amber-50/90 dark:bg-amber-950/60 text-amber-950 dark:text-amber-100 border border-amber-300 dark:border-amber-700',
                                                                \Modules\Booking\Entities\Appointment::STATUS_PENDING_PAYMENT => 'border-r-4 border-r-yellow-500 bg-yellow-50/90 dark:bg-yellow-950/60 text-yellow-950 dark:text-yellow-100 border border-yellow-300 dark:border-yellow-700',
                                                                \Modules\Booking\Entities\Appointment::STATUS_DONE => 'border-r-4 border-r-blue-500 bg-blue-50/90 dark:bg-blue-950/60 text-blue-950 dark:text-blue-100 border border-blue-300 dark:border-blue-700',
                                                                \Modules\Booking\Entities\Appointment::STATUS_NO_SHOW => 'border-r-4 border-r-slate-500 bg-slate-100 dark:bg-slate-800 text-slate-900 dark:text-slate-100 border border-slate-300 dark:border-slate-700',
                                                                \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_ADMIN, \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_CLIENT => 'border-r-4 border-r-rose-500 bg-rose-50/90 dark:bg-rose-950/60 text-rose-950 dark:text-rose-100 border border-rose-300 dark:border-rose-700',
                                                                \Modules\Booking\Entities\Appointment::STATUS_RESCHEDULED => 'border-r-4 border-r-purple-500 bg-purple-50/90 dark:bg-purple-950/60 text-purple-950 dark:text-purple-100 border border-purple-300 dark:border-purple-700',
                                                                default => 'border-r-4 border-r-indigo-500 bg-indigo-50/90 dark:bg-indigo-950/60 text-indigo-950 dark:text-indigo-100 border border-indigo-300 dark:border-indigo-700',
                                                            };
                                                            $statusBadge = match($apt['status']) {
                                                                \Modules\Booking\Entities\Appointment::STATUS_DRAFT => ['label' => 'پیش‌نویس', 'class' => 'bg-indigo-200/90 text-indigo-900 dark:bg-indigo-900/90 dark:text-indigo-200 border border-indigo-300 dark:border-indigo-700 font-extrabold'],
                                                                \Modules\Booking\Entities\Appointment::STATUS_CONFIRMED => ['label' => 'قطعی', 'class' => 'bg-emerald-200/80 text-emerald-900 dark:bg-emerald-900/80 dark:text-emerald-200 border border-emerald-300 dark:border-emerald-700'],
                                                                \Modules\Booking\Entities\Appointment::STATUS_PENDING => ['label' => 'در انتظار', 'class' => 'bg-amber-200/80 text-amber-900 dark:bg-amber-900/80 dark:text-amber-200 border border-amber-300 dark:border-amber-700'],
                                                                \Modules\Booking\Entities\Appointment::STATUS_PENDING_PAYMENT => ['label' => 'در انتظار پرداخت', 'class' => 'bg-yellow-200/80 text-yellow-900 dark:bg-yellow-900/80 dark:text-yellow-200 border border-yellow-300 dark:border-yellow-700'],
                                                                \Modules\Booking\Entities\Appointment::STATUS_DONE => ['label' => 'انجام شده', 'class' => 'bg-blue-200/80 text-blue-900 dark:bg-blue-900/80 dark:text-blue-200 border border-blue-300 dark:border-blue-700'],
                                                                \Modules\Booking\Entities\Appointment::STATUS_NO_SHOW => ['label' => 'عدم حضور', 'class' => 'bg-slate-200/80 text-slate-800 dark:bg-slate-700 dark:text-slate-200 border border-slate-300 dark:border-slate-600'],
                                                                \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_ADMIN => ['label' => 'لغو ادمین', 'class' => 'bg-rose-200/80 text-rose-900 dark:bg-rose-900/80 dark:text-rose-200 border border-rose-300 dark:border-rose-700'],
                                                                \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_CLIENT => ['label' => 'لغو بیمار', 'class' => 'bg-rose-200/80 text-rose-900 dark:bg-rose-900/80 dark:text-rose-200 border border-rose-300 dark:border-rose-700'],
                                                                \Modules\Booking\Entities\Appointment::STATUS_RESCHEDULED => ['label' => 'جابجا شده', 'class' => 'bg-purple-200/80 text-purple-900 dark:bg-purple-900/80 dark:text-purple-200 border border-purple-300 dark:border-purple-700'],
                                                                default => ['label' => $apt['status'], 'class' => 'bg-gray-100 text-gray-700'],
                                                            };
                                                        @endphp
                                                        <div draggable="true" @dragstart="handleDragStart($event, {{ $apt['id'] }})" @dragend="handleDragEnd($event)"
                                                             wire:click="openDetailsModal({{ $apt['id'] }})"
                                                             class="flex flex-col justify-between p-3 rounded-xl {{ $cardBg }} shadow-2xs cursor-pointer hover:shadow-xs transition-all relative group">
                                                            <div class="flex justify-between items-center gap-2">
                                                                <span class="text-xs font-black truncate text-gray-900 dark:text-white">{{ $apt['client_name'] }}</span>
                                                                <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-lg flex-none {{ $statusBadge['class'] }}">
                                                                    {{ $statusBadge['label'] }}
                                                                </span>
                                                                <div class="opacity-0 group-hover:opacity-100 transition-opacity absolute top-1.5 left-1.5 bg-white/95 dark:bg-gray-900/95 rounded-xl flex gap-1 p-1 shadow-md border border-gray-200 dark:border-gray-700 z-20">
                                                                    @if ($apt['status'] === \Modules\Booking\Entities\Appointment::STATUS_DRAFT)
                                                                        <button wire:click.stop="updateStatus({{ $apt['id'] }}, '{{ \Modules\Booking\Entities\Appointment::STATUS_CONFIRMED }}')" class="bg-emerald-600 text-white p-1 rounded-lg hover:bg-emerald-700" title="تایید قطعی"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg></button>
                                                                    @endif
                                                                    <button wire:click.stop="cancelAppointment({{ $apt['id'] }})" class="bg-rose-600 text-white p-1 rounded-lg hover:bg-rose-700" title="لغو نوبت"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg></button>
                                                                </div>
                                                            </div>
                                                            <div class="text-[11px] font-bold opacity-85 truncate mt-1">
                                                                {{ $apt['service_name'] }} @if($apt['client_phone']) <span class="opacity-60">• {{ $apt['client_phone'] }}</span> @endif
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif

                                            {{-- Next Booking Button or Full Capacity Badge --}}
                                            @php
                                                $isSyncBlocked = !empty($slot['sync_blocked']);
                                                $remCap = $isSyncBlocked ? 0 : ($slot['remaining_capacity'] ?? ($slot['capacity'] - count($slot['appointments'] ?? [])));
                                            @endphp
                                            @if ($remCap > 0 && !$isSyncBlocked)
                                                <div wire:click="openCreateModal({{ $pData['provider']->id }}, '{{ $slot['start_time'] }}')"
                                                     class="group flex items-center justify-between p-2.5 rounded-xl border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white/80 dark:bg-slate-800/80 hover:bg-slate-200/60 dark:hover:bg-slate-700/60 cursor-pointer transition-all">
                                                    <span class="text-xs font-black text-slate-800 dark:text-slate-200 group-hover:translate-x-1 transition-transform flex items-center gap-1.5">
                                                        <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                                                        <span>ثبت نوبت</span>
                                                    </span>
                                                    <span class="text-[10px] font-black text-slate-700 dark:text-slate-300 bg-slate-200 dark:bg-slate-700 px-2 py-0.5 rounded-md border border-slate-300 dark:border-slate-600">
                                                        {{ $remCap }} ظرفیت آزاد
                                                    </span>
                                                </div>
                                            @else
                                                <div class="p-2 rounded-xl bg-rose-50/70 dark:bg-rose-950/40 text-center text-[11px] font-extrabold text-rose-600 dark:text-rose-400 border border-rose-200/80 dark:border-rose-900/40">
                                                    @if($isSyncBlocked)
                                                        تکمیل ظرفیت (هماهنگ‌شده)
                                                    @else
                                                        تکمیل ظرفیت ({{ count($slot['appointments'] ?? []) }}/{{ $slot['capacity'] }})
                                                    @endif
                                                </div>
                                            @endif
                                        </div>

                                    {{-- 3. SINGLE CAPACITY SLOT ($slot['capacity'] <= 1) --}}
                                    @else
                                        @if (!empty($slot['items']))
                                            @foreach ($slot['items'] as $item)

                                                {{-- 3A. EMPTY SLOT --}}
                                                @if ($item['type'] === 'empty_slot')
                                                    <div @dragover.prevent @drop="handleDrop($event, {{ $pData['provider']->id }}, '{{ $item['start_time'] }}')"
                                                         wire:click="openCreateModal({{ $pData['provider']->id }}, '{{ $item['start_time'] }}')"
                                                         :class="{ 'ring-2 ring-indigo-500 bg-indigo-50 dark:bg-indigo-950/50': isDragging }"
                                                         class="group flex flex-col justify-between p-3.5 rounded-2xl border-2 border-dashed border-slate-300 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-900/40 hover:border-indigo-400 dark:hover:border-indigo-500 hover:bg-indigo-50/50 dark:hover:bg-indigo-950/30 cursor-pointer transition-all min-h-[105px] shadow-2xs">

                                                        <div class="flex items-center justify-between gap-2">
                                                            <div class="flex items-center gap-1.5 px-3 py-1 rounded-xl bg-slate-200/80 dark:bg-slate-800 text-slate-800 dark:text-slate-200 group-hover:bg-indigo-600 group-hover:text-white dark:group-hover:bg-indigo-500 dark:group-hover:text-white transition-colors font-black text-xs dir-ltr shadow-xs">
                                                                <span>{{ $item['start_time'] }}</span>
                                                                <span class="text-[10px] opacity-75 font-normal">تا</span>
                                                                <span>{{ $item['end_time'] }}</span>
                                                            </div>
                                                            <span class="text-[10px] font-black text-slate-600 dark:text-slate-400 bg-slate-200/80 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 px-2 py-0.5 rounded-lg">
                                                                زمان کاملاً آزاد
                                                            </span>
                                                        </div>

                                                        <div class="flex items-center justify-between mt-2 pt-2 border-t border-slate-200 dark:border-slate-800 group-hover:border-indigo-200 dark:group-hover:border-indigo-900">
                                                            <span class="text-xs font-black text-slate-700 dark:text-slate-300 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 group-hover:translate-x-1 transition-all flex items-center gap-1">
                                                                <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                                                                <span>ثبت نوبت</span>
                                                            </span>
                                                            <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500">آزاد پذیرش</span>
                                                        </div>
                                                    </div>

                                                {{-- 3B. BOOKED APPOINTMENT --}}
                                                @elseif ($item['type'] === 'appointment')
                                                    @php
                                                        $apt = $item['data'];
                                                        $cardBg = match($apt['status']) {
                                                            \Modules\Booking\Entities\Appointment::STATUS_DRAFT => 'border-r-4 border-r-dashed border-r-indigo-500 bg-indigo-50/90 dark:bg-indigo-950/60 text-indigo-950 dark:text-indigo-100 border border-indigo-300 dark:border-indigo-700 border-dashed shadow-2xs',
                                                            \Modules\Booking\Entities\Appointment::STATUS_CONFIRMED => 'border-r-4 border-r-emerald-500 bg-emerald-50/90 dark:bg-emerald-950/60 text-emerald-950 dark:text-emerald-100 border border-emerald-300 dark:border-emerald-700',
                                                            \Modules\Booking\Entities\Appointment::STATUS_PENDING => 'border-r-4 border-r-amber-500 bg-amber-50/90 dark:bg-amber-950/60 text-amber-950 dark:text-amber-100 border border-amber-300 dark:border-amber-700',
                                                            \Modules\Booking\Entities\Appointment::STATUS_PENDING_PAYMENT => 'border-r-4 border-r-yellow-500 bg-yellow-50/90 dark:bg-yellow-950/60 text-yellow-950 dark:text-yellow-100 border border-yellow-300 dark:border-yellow-700',
                                                            \Modules\Booking\Entities\Appointment::STATUS_DONE => 'border-r-4 border-r-blue-500 bg-blue-50/90 dark:bg-blue-950/60 text-blue-950 dark:text-blue-100 border border-blue-300 dark:border-blue-700',
                                                            \Modules\Booking\Entities\Appointment::STATUS_NO_SHOW => 'border-r-4 border-r-slate-500 bg-slate-100 dark:bg-slate-800 text-slate-900 dark:text-slate-100 border border-slate-300 dark:border-slate-700',
                                                            \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_ADMIN, \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_CLIENT => 'border-r-4 border-r-rose-500 bg-rose-50/90 dark:bg-rose-950/60 text-rose-950 dark:text-rose-100 border border-rose-300 dark:border-rose-700',
                                                            \Modules\Booking\Entities\Appointment::STATUS_RESCHEDULED => 'border-r-4 border-r-purple-500 bg-purple-50/90 dark:bg-purple-950/60 text-purple-950 dark:text-purple-100 border border-purple-300 dark:border-purple-700',
                                                            default => 'border-r-4 border-r-indigo-500 bg-indigo-50/90 dark:bg-indigo-950/60 text-indigo-950 dark:text-indigo-100 border border-indigo-300 dark:border-indigo-700',
                                                        };
                                                        $statusBadge = match($apt['status']) {
                                                            \Modules\Booking\Entities\Appointment::STATUS_DRAFT => ['label' => 'پیش‌نویس', 'class' => 'bg-indigo-200/90 text-indigo-900 dark:bg-indigo-900/90 dark:text-indigo-200 border border-indigo-300 dark:border-indigo-700 font-extrabold'],
                                                            \Modules\Booking\Entities\Appointment::STATUS_CONFIRMED => ['label' => 'قطعی', 'class' => 'bg-emerald-200/80 text-emerald-900 dark:bg-emerald-900/80 dark:text-emerald-200 border border-emerald-300 dark:border-emerald-700'],
                                                            \Modules\Booking\Entities\Appointment::STATUS_PENDING => ['label' => 'در انتظار', 'class' => 'bg-amber-200/80 text-amber-900 dark:bg-amber-900/80 dark:text-amber-200 border border-amber-300 dark:border-amber-700'],
                                                            \Modules\Booking\Entities\Appointment::STATUS_PENDING_PAYMENT => ['label' => 'در انتظار پرداخت', 'class' => 'bg-yellow-200/80 text-yellow-900 dark:bg-yellow-900/80 dark:text-yellow-200 border border-yellow-300 dark:border-yellow-700'],
                                                            \Modules\Booking\Entities\Appointment::STATUS_DONE => ['label' => 'انجام شده', 'class' => 'bg-blue-200/80 text-blue-900 dark:bg-blue-900/80 dark:text-blue-200 border border-blue-300 dark:border-blue-700'],
                                                            \Modules\Booking\Entities\Appointment::STATUS_NO_SHOW => ['label' => 'عدم حضور', 'class' => 'bg-slate-200/80 text-slate-800 dark:bg-slate-700 dark:text-slate-200 border border-slate-300 dark:border-slate-600'],
                                                            \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_ADMIN => ['label' => 'لغو ادمین', 'class' => 'bg-rose-200/80 text-rose-900 dark:bg-rose-900/80 dark:text-rose-200 border border-rose-300 dark:border-rose-700'],
                                                            \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_CLIENT => ['label' => 'لغو بیمار', 'class' => 'bg-rose-200/80 text-rose-900 dark:bg-rose-900/80 dark:text-rose-200 border border-rose-300 dark:border-rose-700'],
                                                            \Modules\Booking\Entities\Appointment::STATUS_RESCHEDULED => ['label' => 'جابجا شده', 'class' => 'bg-purple-200/80 text-purple-900 dark:bg-purple-900/80 dark:text-purple-200 border border-purple-300 dark:border-purple-700'],
                                                            default => ['label' => $apt['status'], 'class' => 'bg-gray-100 text-gray-700'],
                                                        };
                                                    @endphp
                                                    <div draggable="true" @dragstart="handleDragStart($event, {{ $apt['id'] }})" @dragend="handleDragEnd($event)"
                                                         wire:click="openDetailsModal({{ $apt['id'] }})"
                                                         class="flex flex-col justify-between p-3.5 rounded-2xl {{ $cardBg }} shadow-sm cursor-pointer hover:shadow-md transition-all relative group min-h-[105px]">
                                                        <div class="flex justify-between items-center gap-2">
                                                            <span class="text-sm font-black truncate text-gray-900 dark:text-white">{{ $apt['client_name'] }}</span>
                                                            <span class="text-[10px] font-extrabold px-2.5 py-0.5 rounded-lg flex-none {{ $statusBadge['class'] }}">
                                                                {{ $statusBadge['label'] }}
                                                            </span>
                                                            <div class="opacity-0 group-hover:opacity-100 transition-opacity absolute top-2 left-2 bg-white/95 dark:bg-gray-900/95 rounded-xl flex gap-1 p-1 shadow-md border border-gray-200 dark:border-gray-700 z-20">
                                                                @if ($apt['status'] === \Modules\Booking\Entities\Appointment::STATUS_DRAFT)
                                                                    <button wire:click.stop="updateStatus({{ $apt['id'] }}, '{{ \Modules\Booking\Entities\Appointment::STATUS_CONFIRMED }}')" class="bg-emerald-600 text-white p-1 rounded-lg hover:bg-emerald-700" title="تایید قطعی"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg></button>
                                                                @endif
                                                                <button wire:click.stop="cancelAppointment({{ $apt['id'] }})" class="bg-rose-600 text-white p-1 rounded-lg hover:bg-rose-700" title="لغو نوبت"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg></button>
                                                            </div>
                                                        </div>
                                                        <div class="text-xs font-bold opacity-85 truncate mt-1">
                                                            {{ $apt['service_name'] }} @if($apt['client_phone']) <span class="opacity-60">• {{ $apt['client_phone'] }}</span> @endif
                                                        </div>
                                                        <div class="flex items-center justify-between mt-3 pt-2 border-t border-current/15">
                                                            <div class="flex items-center gap-1.5 px-3 py-1 rounded-xl bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900 font-black text-xs dir-ltr shadow-xs">
                                                                <svg class="w-3.5 h-3.5 text-indigo-400 dark:text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                                </svg>
                                                                <span>{{ $apt['start_time'] }}</span>
                                                                <span class="text-[10px] opacity-70 font-normal">تا</span>
                                                                <span>{{ $apt['end_time'] }}</span>
                                                            </div>
                                                            <span class="text-[10px] font-bold opacity-75">نوبت ثبت‌شده</span>
                                                        </div>
                                                    </div>

                                                {{-- 3C. FREE SEGMENT BETWEEN APPOINTMENTS --}}
                                                @elseif ($item['type'] === 'free_segment')
                                                    @php $seg = $item['data']; @endphp
                                                    <div wire:click="openCreateModal({{ $pData['provider']->id }}, '{{ $seg['start_time'] }}')"
                                                         class="flex flex-col justify-between p-3 rounded-2xl border-2 border-dashed border-sky-400/80 dark:border-sky-700/80 bg-sky-50/70 dark:bg-sky-950/40 hover:border-sky-500 dark:hover:border-sky-500 hover:bg-sky-100/80 dark:hover:bg-sky-900/60 cursor-pointer min-h-[90px] group transition-all shadow-2xs">
                                                        <div class="flex items-center justify-between gap-2">
                                                            <div class="flex items-center gap-1.5 text-xs font-black text-sky-950 dark:text-sky-100 group-hover:text-sky-700 dark:group-hover:text-sky-300">
                                                                <svg class="w-4 h-4 text-sky-600 dark:text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                                                                <span>ثبت در بازه آزاد</span>
                                                            </div>
                                                            <span class="text-[10px] font-black text-sky-900 dark:text-sky-200 bg-sky-100 dark:bg-sky-900/90 border border-sky-300 dark:border-sky-700 px-2.5 py-0.5 rounded-lg shadow-2xs">
                                                                {{ $seg['formatted_duration'] }} زمان آزاد
                                                            </span>
                                                        </div>
                                                        <div class="flex items-center justify-between mt-2 pt-1.5 border-t border-sky-200/80 dark:border-sky-800/80">
                                                            <span class="text-xs font-black text-sky-900 dark:text-sky-200 dir-ltr bg-sky-200/70 dark:bg-sky-900/90 border border-sky-300 dark:border-sky-700 px-2.5 py-0.5 rounded-lg">
                                                                {{ $seg['start_time'] }} تا {{ $seg['end_time'] }}
                                                            </span>
                                                        </div>
                                                    </div>

                                                {{-- 3D. CLOSED / NON-BOOKABLE SLOT --}}
                                                @elseif ($item['type'] === 'closed_slot')
                                                    <div class="flex items-center justify-between p-3 rounded-2xl border border-slate-200/80 dark:border-slate-800/80 bg-slate-100/60 dark:bg-slate-900/30 text-slate-400 dark:text-slate-500 min-h-[60px] opacity-75 select-none">
                                                        <div class="flex items-center gap-2 text-xs font-bold dir-ltr">
                                                            <svg class="w-3.5 h-3.5 text-slate-400 dark:text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                                            <span>{{ $item['start_time'] }} - {{ $item['end_time'] }}</span>
                                                        </div>
                                                        <span class="text-[10px] font-extrabold px-2.5 py-1 rounded-lg bg-slate-200/80 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-300/60 dark:border-slate-700/60">
                                                            {{ $item['label'] ?? 'غیرقابل رزرو' }}
                                                        </span>
                                                    </div>
                                                @endif

                                            @endforeach
                                        @endif
                                    @endif
                                @empty
                                    <div class="col-span-full p-4 text-center text-xs font-bold text-gray-400">بازه زمانی تعریف نشده است.</div>
                                @endforelse
                            </div>
                        @endif
                    </div>
                </x-ui.accordion-card>
            @empty
                <div class="col-span-full p-8 text-center text-gray-500 font-bold bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs">هیچ ارائه‌دهنده‌ای یافت نشد.</div>
            @endforelse
        </div>
    @endif

    {{-- ========================================== --}}
    {{-- VIEW MODE 2: SMART TIMELINE (هوشمند بر اساس تعداد پزشک) --}}
    {{-- ========================================== --}}
    @if ($viewMode === 'timeline')

        @php
            $isSingleDoctor = count($providerSchedules) === 1;
        @endphp

        <x-ui.accordion-card
            title="نمای تایم‌لاین روزانه"
            subtitle="کلیک روی بازه خالی برای ثبت نوبت یا درگ کارت برای جابجایی ساعت"
            variant="indigo"
            :open="true"
            bodyClass="p-0 overflow-hidden"
        >
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
            </x-slot:icon>
            <div class="flex flex-col">

            {{-- حالت اول: نمای عمودی اختصاصی (مخصوص زمانی که یک پزشک فیلتر شده) --}}
            @if ($isSingleDoctor)
                @foreach ($providerSchedules as $pData)

                    {{-- هدر اختصاصی پزشک --}}
                    <div class="p-4 sm:p-5 border-b border-gray-200 dark:border-gray-700/80 bg-gray-50/90 dark:bg-gray-900/90 flex items-center justify-between sticky top-0 z-10 backdrop-blur">
                        <div class="flex items-center gap-3 sm:gap-4">
                            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-indigo-600 text-white font-black text-base sm:text-lg flex items-center justify-center shadow-md shadow-indigo-500/20 flex-none">
                                {{ mb_substr($pData['provider']->name, 0, 2) }}
                            </div>
                            <div>
                                <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">برنامه کاری: {{ $pData['provider']->name }}</h3>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span class="bg-indigo-100 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 px-2.5 py-0.5 rounded-lg text-[10px] sm:text-[11px] font-bold">نمای تایم‌لاین اختصاصی</span>
                                    <span class="text-[10px] sm:text-[11px] font-bold text-gray-600 dark:text-gray-300">گام زمانی: {{ $pData['effective_slot_duration'] }} دقیقه</span>
                                </div>
                            </div>
                        </div>
                        <div class="text-[11px] font-bold text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/70 border border-indigo-200 dark:border-indigo-800 px-3 py-1.5 rounded-xl shadow-xs">
                            ثبت نوبت فقط با کلیک روی تایم‌های خالی جدول
                        </div>
                    </div>

                    {{-- بدنه اسکرول‌پذیر تایم‌لاین عمودی (ارتفاع داینامیک متناسب با تعداد اسلات‌ها) --}}
                    <div class="overflow-y-auto relative custom-scrollbar py-3" style="max-height: 680px;">
                        <div class="flex relative w-full bg-white dark:bg-gray-800" style="height: {{ max(960, count($timelineHeaders) * 56) }}px;">

                            {{-- ستون محور زمان (سمت راست) --}}
                            <div class="w-16 sm:w-22 flex-none border-l border-gray-200 dark:border-gray-700 bg-gray-50/90 dark:bg-gray-900/90 relative z-20">
                                @foreach ($timelineHeaders as $th)
                                    <div style="top: {{ $th['left_percent'] }}%;" class="absolute w-full flex items-center justify-center {{ $loop->first ? 'top-1' : '-mt-3.5' }}">
                                        <span class="text-[11px] sm:text-xs font-black text-gray-800 dark:text-gray-100 bg-gray-200 dark:bg-gray-800 px-2 sm:px-2.5 py-1 rounded-xl border border-gray-300 dark:border-gray-700 dir-ltr shadow-2xs tabular-nums">
                                            {{ $th['time_str'] }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>

                            {{-- محوطه قرارگیری نوبت‌ها (تمام عرض) --}}
                            <div class="flex-1 relative">

                                {{-- خطوط افقی راهنما (پرکنتراست در تم تاریک) --}}
                                <div class="absolute inset-0 pointer-events-none">
                                    @foreach ($timelineHeaders as $th)
                                        <div style="top: {{ $th['left_percent'] }}%;" class="absolute w-full border-t border-gray-200 dark:border-gray-700/80"></div>
                                    @endforeach
                                </div>

                            @if ($pData['policy']['is_closed'] && empty($pData['appointments']))
                                <div class="absolute inset-0 flex flex-col items-center justify-center text-gray-400 bg-gray-50/95 dark:bg-gray-900/95 z-10">
                                    <svg class="w-16 h-16 mb-4 text-indigo-500 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                                    <span class="text-lg font-black text-gray-800 dark:text-gray-200">{{ config('booking.labels.provider') }} در این تاریخ حضور ندارد</span>
                                </div>
                            @else
                                @if ($pData['policy']['is_closed'])
                                    <div class="sticky top-2 z-30 mx-4 p-2.5 bg-amber-500/90 text-white rounded-xl text-xs font-black backdrop-blur flex items-center justify-between shadow-md">
                                        <span>این تاریخ تعطیل است (نوبت‌دهی جدید غیرفعال است)</span>
                                        <span class="text-[11px] font-bold">{{ count($pData['appointments']) }} نوبت ثبت‌شده</span>
                                    </div>
                                @endif

                                {{-- زمان‌های استراحت --}}
                                @foreach ($pData['breaks'] as $brk)
                                    <div style="top: {{ $brk['left_percent'] }}%; height: {{ $brk['width_percent'] }}%;" class="absolute inset-x-0 bg-amber-50/80 dark:bg-amber-950/40 border-y border-amber-300/80 dark:border-amber-800/80 z-0 flex items-center justify-center pointer-events-none">
                                        <span class="inline-flex items-center gap-1.5 bg-amber-100 dark:bg-amber-900/80 px-3.5 py-1.5 rounded-xl text-xs font-black text-amber-800 dark:text-amber-200 border border-amber-300 dark:border-amber-700 shadow-xs">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            <span>زمان استراحت</span>
                                        </span>
                                    </div>
                                @endforeach

                                {{-- مناطق خالی (برای کلیک و درگ) --}}
                                @foreach ($pData['slotDropTargets'] as $sTarget)
                                    <div @dragover.prevent @drop="handleDrop($event, {{ $pData['provider']->id }}, '{{ $sTarget['start_time'] }}')"
                                         wire:click="openCreateModal({{ $pData['provider']->id }}, '{{ $sTarget['start_time'] }}')"
                                         style="top: {{ $sTarget['left_percent'] }}%; height: {{ $sTarget['width_percent'] }}%;"
                                         :class="{ 'bg-indigo-50 dark:bg-indigo-950/60 border-indigo-400': isDragging }"
                                         class="absolute inset-x-1 sm:inset-x-3 border border-transparent hover:border-indigo-400 dark:hover:border-indigo-600 rounded-2xl cursor-pointer group flex items-center justify-center transition-colors z-0">
                                        <span class="opacity-0 group-hover:opacity-100 text-xs font-black text-indigo-700 dark:text-indigo-300 bg-white dark:bg-gray-800 px-3.5 py-1.5 rounded-xl shadow-md border border-indigo-200 dark:border-indigo-800 flex items-center gap-1">
                                            <span>+</span>
                                            <span>ثبت نوبت در {{ $sTarget['start_time'] }}</span>
                                        </span>
                                    </div>
                                @endforeach

                                {{-- کارت‌های نوبت (با محاسبه دقیق ستون‌های عدم تداخل) --}}
                                @foreach ($pData['appointments'] as $apt)
                                    @php
                                        $vCard = match($apt['status']) {
                                            \Modules\Booking\Entities\Appointment::STATUS_DRAFT => 'border-r-4 border-r-slate-400 bg-white dark:bg-gray-800 text-gray-900 dark:text-white border border-gray-200 dark:border-gray-700 border-dashed',
                                            \Modules\Booking\Entities\Appointment::STATUS_CONFIRMED => 'border-r-4 border-r-emerald-500 bg-emerald-50/90 dark:bg-emerald-950/60 text-emerald-950 dark:text-emerald-100 border border-emerald-300 dark:border-emerald-700',
                                            \Modules\Booking\Entities\Appointment::STATUS_PENDING => 'border-r-4 border-r-amber-500 bg-amber-50/90 dark:bg-amber-950/60 text-amber-950 dark:text-amber-100 border border-amber-300 dark:border-amber-700',
                                            \Modules\Booking\Entities\Appointment::STATUS_PENDING_PAYMENT => 'border-r-4 border-r-yellow-500 bg-yellow-50/90 dark:bg-yellow-950/60 text-yellow-950 dark:text-yellow-100 border border-yellow-300 dark:border-yellow-700',
                                            \Modules\Booking\Entities\Appointment::STATUS_DONE => 'border-r-4 border-r-blue-500 bg-blue-50/90 dark:bg-blue-950/60 text-blue-950 dark:text-blue-100 border border-blue-300 dark:border-blue-700',
                                            \Modules\Booking\Entities\Appointment::STATUS_NO_SHOW => 'border-r-4 border-r-slate-500 bg-slate-100 dark:bg-slate-800 text-slate-900 dark:text-slate-100 border border-slate-300 dark:border-slate-700',
                                            \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_ADMIN, \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_CLIENT => 'border-r-4 border-r-rose-500 bg-rose-50/90 dark:bg-rose-950/60 text-rose-950 dark:text-rose-100 border border-rose-300 dark:border-rose-700',
                                            \Modules\Booking\Entities\Appointment::STATUS_RESCHEDULED => 'border-r-4 border-r-purple-500 bg-purple-50/90 dark:bg-purple-950/60 text-purple-950 dark:text-purple-100 border border-purple-300 dark:border-purple-700',
                                            default => 'border-r-4 border-r-indigo-500 bg-indigo-50/90 dark:bg-indigo-950/60 text-indigo-950 dark:text-indigo-100 border border-indigo-300 dark:border-indigo-700',
                                        };

                                        $statusBadge = match($apt['status']) {
                                            \Modules\Booking\Entities\Appointment::STATUS_DRAFT => ['label' => 'پیش‌نویس', 'class' => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-600'],
                                            \Modules\Booking\Entities\Appointment::STATUS_CONFIRMED => ['label' => 'قطعی', 'class' => 'bg-emerald-200/80 text-emerald-900 dark:bg-emerald-900/80 dark:text-emerald-200 border border-emerald-300 dark:border-emerald-700'],
                                            \Modules\Booking\Entities\Appointment::STATUS_PENDING => ['label' => 'در انتظار', 'class' => 'bg-amber-200/80 text-amber-900 dark:bg-amber-900/80 dark:text-amber-200 border border-amber-300 dark:border-amber-700'],
                                            \Modules\Booking\Entities\Appointment::STATUS_PENDING_PAYMENT => ['label' => 'در انتظار پرداخت', 'class' => 'bg-yellow-200/80 text-yellow-900 dark:bg-yellow-900/80 dark:text-yellow-200 border border-yellow-300 dark:border-yellow-700'],
                                            \Modules\Booking\Entities\Appointment::STATUS_DONE => ['label' => 'انجام شده', 'class' => 'bg-blue-200/80 text-blue-900 dark:bg-blue-900/80 dark:text-blue-200 border border-blue-300 dark:border-blue-700'],
                                            \Modules\Booking\Entities\Appointment::STATUS_NO_SHOW => ['label' => 'عدم حضور', 'class' => 'bg-slate-200/80 text-slate-800 dark:bg-slate-700 dark:text-slate-200 border border-slate-300 dark:border-slate-600'],
                                            \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_ADMIN => ['label' => 'لغو ادمین', 'class' => 'bg-rose-200/80 text-rose-900 dark:bg-rose-900/80 dark:text-rose-200 border border-rose-300 dark:border-rose-700'],
                                            \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_CLIENT => ['label' => 'لغو بیمار', 'class' => 'bg-rose-200/80 text-rose-900 dark:bg-rose-900/80 dark:text-rose-200 border border-rose-300 dark:border-rose-700'],
                                            \Modules\Booking\Entities\Appointment::STATUS_RESCHEDULED => ['label' => 'جابجا شده', 'class' => 'bg-purple-200/80 text-purple-900 dark:bg-purple-900/80 dark:text-purple-200 border border-purple-300 dark:border-purple-700'],
                                            default => ['label' => $apt['status'], 'class' => 'bg-gray-100 text-gray-700'],
                                        };

                                        $cIdx = $apt['col_index'] ?? 0;
                                        $mCols = max(1, $apt['max_cols'] ?? 1);
                                        $colWidthPct = (100 / $mCols) - 1.5;
                                        $colRightPct = ($cIdx / $mCols) * 100;
                                    @endphp
                                    <div draggable="true" @dragstart="handleDragStart($event, {{ $apt['id'] }})" @dragend="handleDragEnd($event)"
                                         wire:click="openDetailsModal({{ $apt['id'] }})"
                                         title="{{ $apt['client_name'] }} - {{ $apt['service_name'] }} ({{ $apt['start_time'] }} تا {{ $apt['end_time'] }})"
                                         style="top: {{ $apt['left_percent'] }}%; height: calc({{ max(4.0, $apt['width_percent']) }}% - 2px); min-height: 60px; width: calc({{ $colWidthPct }}% - 0.25rem); right: calc({{ $colRightPct }}% + 0.25rem);"
                                         class="absolute rounded-2xl p-3 sm:p-3.5 shadow-md hover:shadow-lg transition-all cursor-pointer flex items-center justify-between z-10 overflow-hidden group {{ $vCard }}">

                                        <div class="flex items-center gap-3 sm:gap-4 min-w-0 flex-1">

                                            {{-- بج زمان: مشکی کامل در روشن / سفید کامل در تاریک جهت خوانایی ۱۰۰٪ --}}
                                            <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900 font-black text-xs dir-ltr shadow-xs flex-none">
                                                <svg class="w-3.5 h-3.5 text-indigo-400 dark:text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <span>{{ $apt['start_time'] }}</span>
                                                <span class="text-[10px] opacity-70 font-normal">تا</span>
                                                <span>{{ $apt['end_time'] }}</span>
                                            </div>

                                            {{-- جزئیات بیمار و خدمات --}}
                                            <div class="truncate flex-1">
                                                <div class="flex items-center gap-2 truncate">
                                                    <h4 class="text-xs sm:text-sm font-black truncate leading-tight">{{ $apt['client_name'] }}</h4>
                                                    <span class="text-[9px] font-extrabold px-2 py-0.5 rounded-md flex-none {{ $statusBadge['class'] }}">
                                                        {{ $statusBadge['label'] }}
                                                    </span>
                                                </div>
                                                <p class="text-[11px] sm:text-xs font-bold opacity-80 truncate mt-0.5">
                                                    {{ $apt['service_name'] }} @if($apt['client_phone']) <span class="opacity-60">• {{ $apt['client_phone'] }}</span> @endif
                                                </p>
                                            </div>
                                        </div>

                                        {{-- اکشن‌های سریع --}}
                                        <div class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity bg-white/95 dark:bg-gray-900/95 p-1 rounded-xl shadow-md border border-gray-200 dark:border-gray-700 flex-none mr-2">
                                            @if ($apt['status'] === \Modules\Booking\Entities\Appointment::STATUS_DRAFT)
                                                <button wire:click.stop="updateStatus({{ $apt['id'] }}, '{{ \Modules\Booking\Entities\Appointment::STATUS_CONFIRMED }}')" class="bg-emerald-600 text-white text-[10px] font-black px-2.5 py-1 rounded-lg hover:bg-emerald-700">تایید</button>
                                            @endif
                                            <button wire:click.stop="cancelAppointment({{ $apt['id'] }})" class="bg-rose-600 text-white text-[10px] font-black px-2.5 py-1 rounded-lg hover:bg-rose-700">لغو</button>
                                        </div>
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach

                {{-- حالت دوم: نمای افقی اسکرول‌پذیر (مخصوص زمانی که چند پزشک وجود دارد) --}}
            @else
                <div class="w-full overflow-x-auto custom-scrollbar">
                    <div class="flex relative" style="min-width: {{ max(960, count($timelineHeaders) * 88) }}px;">

                        {{-- ستون ثابت راست برای اسامی پزشکان --}}
                        <div class="w-44 sm:w-52 flex-none sticky right-0 border-l border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700/80 z-10 shadow-sm">
                            <div class="h-14 px-4 flex items-center font-black text-xs text-gray-800 dark:text-gray-200 bg-gray-100/90 dark:bg-gray-900">{{ config('booking.labels.providers') }} / منابع</div>
                            @foreach ($providerSchedules as $pData)
                                <div class="h-32 px-3 flex items-center gap-2.5">
                                    <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white font-black text-xs flex items-center justify-center flex-none shadow-sm">
                                        {{ mb_substr($pData['provider']->name, 0, 2) }}
                                    </div>
                                    <div class="truncate">
                                        <h4 class="text-xs font-black text-gray-900 dark:text-gray-100 truncate">{{ $pData['provider']->name }}</h4>
                                        <p class="text-[10px] font-bold mt-0.5 text-gray-500 dark:text-gray-400">{{ $pData['policy']['is_closed'] ? 'تعطیل' : 'گام: '.$pData['effective_slot_duration'].'m' }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- مسیر افقی زمان --}}
                        <div class="flex-1 flex flex-col relative divide-y divide-gray-100 dark:divide-gray-800">

                            {{-- هدر محور زمان --}}
                            <div class="h-14 relative border-b border-gray-200 dark:border-gray-700/80 bg-gray-50 dark:bg-gray-900">
                                @foreach ($timelineHeaders as $th)
                                    <div style="right: {{ $th['left_percent'] }}%; width: {{ $th['width_percent'] }}%;" class="absolute inset-y-0 border-r border-gray-200 dark:border-gray-700/80 flex items-center pr-2">
                                        <span class="text-xs font-black text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/70 border border-indigo-200 dark:border-indigo-800 px-2 py-0.5 rounded-lg dir-ltr">
                                            {{ $th['time_str'] }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>

                            {{-- ردیف‌های پزشکان (ارتفاع ۱۲۸ پیکسل h-32 برای فضای عریض نوبت‌ها) --}}
                            @foreach ($providerSchedules as $pData)
                                <div class="h-32 relative bg-white dark:bg-gray-800">

                                    {{-- خطوط راهنمای پس‌زمینه --}}
                                    <div class="absolute inset-0 pointer-events-none">
                                        @foreach ($timelineHeaders as $th)
                                            <div style="right: {{ $th['left_percent'] }}%; width: {{ $th['width_percent'] }}%;" class="absolute inset-y-0 border-r border-gray-100 dark:border-gray-700/40"></div>
                                        @endforeach
                                    </div>

                                    @if ($pData['policy']['is_closed'] && empty($pData['appointments']))
                                        <div class="absolute inset-0 flex items-center justify-center text-gray-400 text-xs font-black bg-gray-50/70 dark:bg-gray-900/70">
                                            تعطیل
                                        </div>
                                    @else
                                        @if ($pData['policy']['is_closed'])
                                            <div class="absolute inset-0 bg-amber-500/10 pointer-events-none z-0 border-y border-amber-500/30"></div>
                                        @endif

                                        {{-- استراحت‌ها --}}
                                        @foreach ($pData['breaks'] as $brk)
                                            <div style="right: {{ $brk['left_percent'] }}%; width: {{ $brk['width_percent'] }}%;" class="absolute inset-y-1 bg-amber-50/80 dark:bg-amber-950/40 border-x border-amber-300 dark:border-amber-800 flex items-center justify-center overflow-hidden z-0">
                                                <span class="inline-flex items-center gap-1 text-[9px] text-amber-800 dark:text-amber-300 font-black">
                                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    <span>استراحت</span>
                                                </span>
                                            </div>
                                        @endforeach

                                        {{-- اسلات‌های خالی جهت درگ یا کلیک --}}
                                        @if (!$pData['policy']['is_closed'])
                                            @foreach ($pData['slotDropTargets'] as $sTarget)
                                                <div @dragover.prevent @drop="handleDrop($event, {{ $pData['provider']->id }}, '{{ $sTarget['start_time'] }}')" wire:click="openCreateModal({{ $pData['provider']->id }}, '{{ $sTarget['start_time'] }}')" style="right: {{ $sTarget['left_percent'] }}%; width: {{ $sTarget['width_percent'] }}%;" class="absolute inset-y-1 group hover:bg-indigo-50/60 dark:hover:bg-indigo-950/40 cursor-pointer border-r border-transparent hover:border-indigo-400 flex justify-center items-center z-1 transition-colors"></div>
                                            @endforeach
                                        @endif

                                        {{-- کارت‌های نوبت افقی --}}
                                        <div class="absolute inset-x-0 inset-y-2 pointer-events-none z-10">
                                            @foreach ($pData['appointments'] as $apt)
                                                @php
                                                    $hCard = match($apt['status']) {
                                                        \Modules\Booking\Entities\Appointment::STATUS_DRAFT => 'border-r-4 border-r-slate-400 bg-white dark:bg-gray-800 text-gray-900 dark:text-white border border-gray-200 dark:border-gray-700 border-dashed',
                                                        \Modules\Booking\Entities\Appointment::STATUS_CONFIRMED => 'border-r-4 border-r-emerald-500 bg-emerald-50 dark:bg-emerald-950/90 text-emerald-950 dark:text-emerald-100 border border-emerald-300 dark:border-emerald-700',
                                                        \Modules\Booking\Entities\Appointment::STATUS_PENDING => 'border-r-4 border-r-amber-500 bg-amber-50 dark:bg-amber-950/90 text-amber-950 dark:text-amber-100 border border-amber-300 dark:border-amber-700',
                                                        \Modules\Booking\Entities\Appointment::STATUS_PENDING_PAYMENT => 'border-r-4 border-r-yellow-500 bg-yellow-50 dark:bg-yellow-950/90 text-yellow-950 dark:text-yellow-100 border border-yellow-300 dark:border-yellow-700',
                                                        \Modules\Booking\Entities\Appointment::STATUS_DONE => 'border-r-4 border-r-blue-500 bg-blue-50 dark:bg-blue-950/90 text-blue-950 dark:text-blue-100 border border-blue-300 dark:border-blue-700',
                                                        \Modules\Booking\Entities\Appointment::STATUS_NO_SHOW => 'border-r-4 border-r-slate-500 bg-slate-100 dark:bg-slate-800 text-slate-900 dark:text-slate-100 border border-slate-300 dark:border-slate-700',
                                                        \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_ADMIN, \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_CLIENT => 'border-r-4 border-r-rose-500 bg-rose-50 dark:bg-rose-950/90 text-rose-950 dark:text-rose-100 border border-rose-300 dark:border-rose-700',
                                                        \Modules\Booking\Entities\Appointment::STATUS_RESCHEDULED => 'border-r-4 border-r-purple-500 bg-purple-50 dark:bg-purple-950/90 text-purple-950 dark:text-purple-100 border border-purple-300 dark:border-purple-700',
                                                        default => 'border-r-4 border-r-indigo-500 bg-indigo-50 dark:bg-indigo-950/90 text-indigo-950 dark:text-indigo-100 border border-indigo-300 dark:border-indigo-700',
                                                    };

                                                    $statusLabel = match($apt['status']) {
                                                        \Modules\Booking\Entities\Appointment::STATUS_DRAFT => 'پیش‌نویس',
                                                        \Modules\Booking\Entities\Appointment::STATUS_CONFIRMED => 'قطعی',
                                                        \Modules\Booking\Entities\Appointment::STATUS_PENDING => 'در انتظار',
                                                        \Modules\Booking\Entities\Appointment::STATUS_PENDING_PAYMENT => 'در انتظار پرداخت',
                                                        \Modules\Booking\Entities\Appointment::STATUS_DONE => 'انجام شده',
                                                        \Modules\Booking\Entities\Appointment::STATUS_NO_SHOW => 'عدم حضور',
                                                        \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_ADMIN => 'لغو ادمین',
                                                        \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_CLIENT => 'لغو بیمار',
                                                        \Modules\Booking\Entities\Appointment::STATUS_RESCHEDULED => 'جابجا شده',
                                                        default => $apt['status'],
                                                    };
                                                @endphp
                                                <div draggable="true" @dragstart="handleDragStart($event, {{ $apt['id'] }})" @dragend="handleDragEnd($event)"
                                                     wire:click="openDetailsModal({{ $apt['id'] }})"
                                                     title="{{ $apt['client_name'] }} - {{ $apt['service_name'] }} ({{ $apt['start_time'] }} تا {{ $apt['end_time'] }})"
                                                     style="right: {{ $apt['left_percent'] }}%; width: calc({{ max(2.5, $apt['width_percent']) }}% - 2px); min-width: 75px;"
                                                     class="absolute inset-y-0 rounded-2xl p-2 sm:p-2.5 pointer-events-auto cursor-pointer flex flex-col justify-between overflow-hidden shadow-sm hover:shadow-md transition-all z-20 group {{ $hCard }}">

                                                    <div class="flex items-center justify-between gap-1">
                                                        <span class="text-xs font-black truncate leading-tight">{{ $apt['client_name'] }}</span>
                                                        <span class="text-[8px] font-black px-1.5 py-0.2 rounded bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900 flex-none">
                                                            {{ $statusLabel }}
                                                        </span>
                                                    </div>

                                                    <div class="flex items-center justify-between gap-1 text-[9px] font-extrabold mt-auto pt-1 border-t border-current/15">
                                                        <span class="truncate">{{ $apt['service_name'] }}</span>
                                                        <span class="flex-none font-black dir-ltr bg-black/10 dark:bg-white/10 px-1 py-0.2 rounded">{{ $apt['start_time'] }}</span>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
            </div>
        </x-ui.accordion-card>
    @endif
    @elseif ($calendarView === 'week')
        <div class="flex flex-col gap-5">
            @forelse ($weekProviderSchedules as $wpData)
                <x-ui.accordion-card
                    wire:key="week-provider-{{ $wpData['provider']->id }}"
                    :open="true"
                    variant="indigo"
                    bodyClass="p-4 sm:p-5 space-y-5"
                >
                    <x-slot:icon>
                        <span class="font-black text-xs">{{ mb_substr($wpData['provider']->name, 0, 2) }}</span>
                    </x-slot:icon>
                    <x-slot:heading>{{ $wpData['provider']->name }}</x-slot:heading>
                    <x-slot:badge>
                        <x-ui.badge variant="indigo" size="xs">برنامه هفتگی شمسی</x-ui.badge>
                    </x-slot:badge>

                    {{-- Quick 7-Day Navigation Strip --}}
                    <div class="flex items-center gap-2 overflow-x-auto pb-2 border-b border-gray-100 dark:border-gray-700/60 max-w-full">
                        @foreach ($wpData['days'] as $wDayNav)
                            <button type="button" wire:click="goToDay('{{ $wDayNav['jalali_date'] }}')"
                                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition-colors flex flex-col items-center flex-none border cursor-pointer tabular-nums
                                    {{ $wDayNav['is_today'] ? 'border-indigo-400 bg-indigo-50/80 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-black' : 'border-gray-200/80 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/50 text-gray-700 dark:text-gray-200 hover:border-indigo-300 dark:hover:border-indigo-600' }}">
                                <span class="text-[10px] font-bold opacity-75">{{ $wDayNav['day_name'] }}</span>
                                <span class="font-black text-sm mt-0.5">{{ $wDayNav['day_num'] }}</span>
                                <span class="text-[9px] font-bold mt-1 px-2 py-0.5 rounded-md {{ $wDayNav['is_closed'] ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300' : ($wDayNav['daily_booked'] > 0 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300' : 'bg-gray-200/80 text-gray-600 dark:bg-gray-800 dark:text-gray-300') }}">
                                    {{ $wDayNav['is_closed'] ? 'تعطیل' : $wDayNav['daily_booked'].' نوبت' }}
                                </span>
                            </button>
                        @endforeach
                    </div>

                    {{-- 7 Days Grid --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                        @foreach ($wpData['days'] as $wDay)
                            <div class="bg-gray-50/70 dark:bg-gray-900/50 rounded-2xl border transition-all overflow-hidden flex flex-col justify-between
                                 {{ $wDay['is_today'] ? 'border-indigo-400 ring-2 ring-indigo-500/15' : 'border-gray-200/80 dark:border-gray-700/60 hover:border-indigo-300 dark:hover:border-indigo-600' }}">

                                {{-- Day Header --}}
                                <div class="p-4 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700/80 flex items-center justify-between">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-9 h-9 rounded-xl flex items-center justify-center font-black text-sm {{ $wDay['is_today'] ? 'bg-indigo-600 text-white shadow-sm' : 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200' }}">
                                            {{ $wDay['day_num'] }}
                                        </div>
                                        <div>
                                            <h4 class="text-sm font-black text-gray-900 dark:text-white flex items-center gap-1.5">
                                                {{ $wDay['day_name'] }}
                                                @if ($wDay['is_today'])
                                                    <span class="text-[9px] font-extrabold px-2 py-0.5 rounded-lg bg-indigo-600 text-white shadow-2xs">امروز</span>
                                                @endif
                                            </h4>
                                            <span class="text-[11px] font-extrabold text-gray-500 dark:text-gray-400">{{ $wDay['jalali_date'] }}</span>
                                        </div>
                                    </div>

                                    <div class="text-left">
                                        @if ($wDay['is_closed'])
                                            <span class="inline-flex items-center gap-1 text-xs font-black text-rose-700 dark:text-rose-300 bg-rose-100 dark:bg-rose-950/80 px-2.5 py-1 rounded-xl border border-rose-200 dark:border-rose-800">
                                                تعطیل
                                            </span>
                                        @else
                                            <div class="flex flex-col items-end">
                                                <span class="text-xs font-black text-emerald-800 dark:text-emerald-300 bg-emerald-100 dark:bg-emerald-950/80 px-2.5 py-1 rounded-xl border border-emerald-300 dark:border-emerald-700">
                                                    {{ $wDay['daily_booked'] }} نوبت ثبت‌شده
                                                </span>
                                                @if ($wDay['capacity_per_day'] !== null)
                                                    <span class="text-[10px] font-bold text-gray-500 dark:text-gray-400 mt-1">
                                                        {{ $wDay['daily_remaining'] }} ظرفیت مانده
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                 {{-- Appointments & Empty Slots List --}}
                                <div class="p-3.5 flex-1 space-y-2.5 min-h-[170px]">
                                    @if ($wDay['is_closed'] && empty($wDay['appointments']))
                                        <div class="p-6 text-center text-xs font-black text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/40 rounded-2xl border border-rose-200 dark:border-rose-900/60">
                                            {{ config('booking.labels.provider') }} در این روز حضور ندارد یا تعطیل رسمی است.
                                        </div>
                                    @elseif ($showEmptySlots && empty($wDay['items']))
                                        <div class="p-6 text-center text-xs font-black text-gray-400 dark:text-gray-500 bg-white/70 dark:bg-gray-800/60 rounded-2xl border border-dashed border-gray-300 dark:border-gray-700">
                                            هیچ نوبت یا اسلات کاری فعالی برای این روز وجود ندارد.
                                        </div>
                                    @elseif (!$showEmptySlots && empty($wDay['appointments']))
                                        <div class="p-6 text-center text-xs font-black text-gray-400 dark:text-gray-500 bg-white/70 dark:bg-gray-800/60 rounded-2xl border border-dashed border-gray-300 dark:border-gray-700">
                                            هیچ نوبتی برای این روز ثبت نشده است.
                                        </div>
                                    @else
                                        @if ($wDay['is_closed'])
                                            <div class="mb-2 p-2 bg-amber-100 text-amber-900 dark:bg-amber-950/70 dark:text-amber-200 text-[11px] font-black rounded-xl text-center border border-amber-300 dark:border-amber-800">
                                                این روز تعطیل است (نوبت‌های ثبت‌شده قبلی)
                                            </div>
                                        @endif

                                        @php
                                            $displayList = $showEmptySlots ? ($wDay['items'] ?? []) : array_map(fn($a) => ['type' => 'appointment', 'data' => $a], $wDay['appointments'] ?? []);
                                        @endphp

                                        @foreach ($displayList as $item)
                                            @if ($item['type'] === 'appointment')
                                                @php
                                                    $mApt = $item['data'];
                                                    $wStatusBadge = match($mApt['status']) {
                                                        \Modules\Booking\Entities\Appointment::STATUS_CONFIRMED => ['label' => 'قطعی', 'class' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 border-emerald-300 dark:border-emerald-700'],
                                                        \Modules\Booking\Entities\Appointment::STATUS_DRAFT => ['label' => 'پیش‌نویس', 'class' => 'bg-slate-100 text-slate-800 dark:bg-slate-900 dark:text-slate-200 border-slate-300 dark:border-slate-700'],
                                                        \Modules\Booking\Entities\Appointment::STATUS_DONE => ['label' => 'انجام شده', 'class' => 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300 border-blue-300 dark:border-blue-700'],
                                                        default => ['label' => 'در انتظار', 'class' => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 border-amber-300 dark:border-amber-700'],
                                                    };
                                                @endphp
                                                <div wire:click="openDetailsModal({{ $mApt['id'] }})"
                                                     class="p-3 rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-indigo-500 dark:hover:border-indigo-400 hover:shadow-md transition-all cursor-pointer flex flex-col sm:flex-row sm:items-center justify-between gap-3 group border-r-4 border-r-indigo-500 shadow-2xs">
                                                    
                                                    {{-- Patient & Service Details --}}
                                                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                                        <div class="w-8 h-8 rounded-xl bg-indigo-600 text-white font-black text-xs flex items-center justify-center flex-none shadow-xs">
                                                            {{ mb_substr($mApt['client_name'], 0, 1) }}
                                                        </div>
                                                        <div class="truncate">
                                                            <h5 class="text-sm font-black text-gray-900 dark:text-white truncate group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">
                                                                {{ $mApt['client_name'] }}
                                                            </h5>
                                                            <p class="text-[11px] font-bold text-gray-500 dark:text-gray-400 truncate mt-0.5">
                                                                {{ $mApt['service_name'] }}
                                                            </p>
                                                        </div>
                                                    </div>

                                                    {{-- Time & Status Badges --}}
                                                    <div class="flex items-center justify-between sm:justify-end gap-2 flex-none pt-2 sm:pt-0 border-t sm:border-t-0 border-gray-100 dark:border-gray-700/60">
                                                        {{-- Time Badge --}}
                                                        <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900 font-black text-xs dir-ltr shadow-xs">
                                                            <svg class="w-3.5 h-3.5 text-indigo-400 dark:text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                            </svg>
                                                            <span>{{ $mApt['start_time'] }}</span>
                                                            <span class="text-[10px] opacity-70 font-normal">تا</span>
                                                            <span>{{ $mApt['end_time'] }}</span>
                                                        </div>

                                                        {{-- Status Badge --}}
                                                        <span class="text-[10px] font-extrabold px-2.5 py-1 rounded-lg border {{ $wStatusBadge['class'] }}">
                                                            {{ $wStatusBadge['label'] }}
                                                        </span>
                                                    </div>
                                                </div>
                                            @elseif ($item['type'] === 'empty_slot')
                                                @php $eSlot = $item['data']; @endphp
                                                <div wire:click="openCreateModal({{ $wpData['provider']->id }}, '{{ $eSlot['start_time'] }}', '{{ $wDay['jalali_date'] }}')"
                                                     class="p-2.5 rounded-2xl border border-dashed border-emerald-300 dark:border-emerald-700/70 bg-emerald-50/40 dark:bg-emerald-950/20 hover:bg-emerald-100/70 dark:hover:bg-emerald-900/40 hover:border-emerald-500 transition-all cursor-pointer flex items-center justify-between gap-2 group shadow-2xs">
                                                    <div class="flex items-center gap-2">
                                                        <div class="w-6 h-6 rounded-lg bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 font-black text-xs flex items-center justify-center group-hover:scale-110 transition-transform">
                                                            +
                                                        </div>
                                                        <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300">
                                                            اسلات خالی
                                                        </span>
                                                        @if (($eSlot['capacity'] ?? 1) > 1)
                                                            <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded bg-emerald-200/70 dark:bg-emerald-900 text-emerald-800 dark:text-emerald-200">
                                                                {{ $eSlot['remaining_capacity'] }} از {{ $eSlot['capacity'] }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="flex items-center gap-2">
                                                        <span class="px-2 py-0.5 rounded-lg bg-white/90 dark:bg-gray-800 text-[11px] font-black text-gray-800 dark:text-gray-200 dir-ltr border border-emerald-200 dark:border-emerald-800/80 shadow-2xs">
                                                            {{ $eSlot['start_time'] }} - {{ $eSlot['end_time'] }}
                                                        </span>
                                                        <span class="inline-flex items-center gap-0.5 text-[10px] font-black text-emerald-700 dark:text-emerald-400 group-hover:underline">
                                                            <span>ثبت</span>
                                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                                                        </span>
                                                    </div>
                                                </div>
                                            @endif
                                        @endforeach
                                    @endif
                                </div>

                                {{-- Card Footer --}}
                                @if (!$wDay['is_closed'] && empty($wDay['is_past']))
                                    <div class="p-3 bg-white dark:bg-gray-800 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-2">
                                        <button type="button" wire:click="openCreateModal({{ $wpData['provider']->id }}, '09:00', '{{ $wDay['jalali_date'] }}')"
                                                class="flex-1 h-9 px-3 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 transition-colors inline-flex items-center justify-center gap-1.5 shadow-xs shadow-indigo-600/20 cursor-pointer">
                                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                            <span>ثبت نوبت جدید</span>
                                        </button>
                                        <button type="button" wire:click="goToDay('{{ $wDay['jalali_date'] }}')"
                                                class="h-9 px-3 rounded-xl text-xs font-bold text-gray-700 dark:text-gray-200 bg-gray-100 dark:bg-gray-700/70 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors inline-flex items-center gap-1 border border-gray-200/80 dark:border-gray-600/60 cursor-pointer"
                                                title="ورود به تقویم کامل روز">
                                            <span>روزانه</span>
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                                        </button>
                                    </div>
                                @elseif (!$wDay['is_closed'])
                                    <div class="p-3 bg-white dark:bg-gray-800 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-2">
                                        <div class="flex-1 h-9 px-2 inline-flex items-center justify-center gap-1.5 text-xs font-bold text-gray-400 dark:text-gray-500 bg-gray-50 dark:bg-gray-900/60 rounded-xl">
                                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            <span>زمان این روز سپری شده است</span>
                                        </div>
                                        <button type="button" wire:click="goToDay('{{ $wDay['jalali_date'] }}')"
                                                class="h-9 px-3 rounded-xl text-xs font-bold text-gray-700 dark:text-gray-200 bg-gray-100 dark:bg-gray-700/70 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors inline-flex items-center gap-1 border border-gray-200/80 dark:border-gray-600/60 cursor-pointer"
                                                title="مشاهده جزئیات روز">
                                            <span>روزانه</span>
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-ui.accordion-card>
            @empty
                <div class="p-10 text-center text-gray-500 font-bold bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs">
                    هیچ ارائه‌دهنده‌ای یافت نشد.
                </div>
            @endforelse
        </div>

    @elseif ($calendarView === 'month')
        <x-ui.accordion-card
            title="تقویم ماه {{ $monthData['year_month_title'] ?? '' }}"
            subtitle="نمای کلی وضعیت پذیرش و نوبت‌های ثبت‌شده ماه"
            variant="indigo"
            :open="true"
            bodyClass="p-4 sm:p-5 space-y-4"
        >
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </x-slot:icon>
            <x-slot:actions>
                <span class="hidden sm:inline-flex items-center gap-1.5 text-xs font-bold text-indigo-700 dark:text-indigo-300 bg-indigo-50/80 dark:bg-indigo-950/60 border border-indigo-100 dark:border-indigo-800/60 px-3 py-1.5 rounded-xl">
                    <span>جهت ورود به روز، روی خانه کلیک کنید</span>
                </span>
            </x-slot:actions>

            {{-- 7 Columns Header --}}
            <div class="grid grid-cols-7 gap-2 sm:gap-3 text-center text-xs font-black text-gray-700 dark:text-gray-300 pb-2">
                <div class="bg-gray-100 dark:bg-gray-900/80 py-2 rounded-xl border border-gray-200 dark:border-gray-700/80">شنبه</div>
                <div class="bg-gray-100 dark:bg-gray-900/80 py-2 rounded-xl border border-gray-200 dark:border-gray-700/80">یکشنبه</div>
                <div class="bg-gray-100 dark:bg-gray-900/80 py-2 rounded-xl border border-gray-200 dark:border-gray-700/80">دوشنبه</div>
                <div class="bg-gray-100 dark:bg-gray-900/80 py-2 rounded-xl border border-gray-200 dark:border-gray-700/80">سه‌شنبه</div>
                <div class="bg-gray-100 dark:bg-gray-900/80 py-2 rounded-xl border border-gray-200 dark:border-gray-700/80">چهارشنبه</div>
                <div class="bg-gray-100 dark:bg-gray-900/80 py-2 rounded-xl border border-gray-200 dark:border-gray-700/80 text-indigo-600 dark:text-indigo-400 font-black">پنجشنبه</div>
                <div class="bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 py-2 rounded-xl border border-rose-200 dark:border-rose-800 font-black">جمعه</div>
            </div>

            {{-- Month Grid Rows --}}
            <div class="space-y-2.5">
                @foreach ($monthData['grid'] as $weekRow)
                    <div class="grid grid-cols-7 gap-2 sm:gap-3">
                        @foreach ($weekRow as $cell)
                            @if ($cell === null)
                                <div class="min-h-[105px] rounded-2xl bg-gray-50/50 dark:bg-gray-900/30 border border-gray-100 dark:border-gray-800/40 opacity-40"></div>
                            @else
                                <div wire:click="goToDay('{{ $cell['jalali_date'] }}')"
                                     class="min-h-[105px] p-3 rounded-2xl border transition-all cursor-pointer flex flex-col justify-between group hover:shadow-sm relative overflow-hidden
                                     {{ $cell['is_today'] ? 'border-indigo-400 ring-2 ring-indigo-500/15 bg-indigo-50/50 dark:bg-indigo-950/40' : 'border-gray-200/80 dark:border-gray-700/60 bg-white dark:bg-gray-800 hover:border-indigo-300 dark:hover:border-indigo-600' }}">

                                    <div class="flex items-center justify-between">
                                        <span class="text-sm sm:text-base font-black tabular-nums {{ $cell['is_today'] ? 'text-indigo-700 dark:text-indigo-300' : 'text-gray-900 dark:text-gray-100' }}">
                                            {{ $cell['day_num'] }}
                                        </span>
                                        @if ($cell['is_today'])
                                            <span class="text-[9px] font-black px-2 py-0.5 rounded-lg bg-indigo-600 text-white shadow-2xs">امروز</span>
                                        @endif
                                    </div>

                                    <div class="mt-2 space-y-1">
                                        @if ($cell['total_appts'] > 0)
                                            <div class="flex items-center justify-between text-[11px] font-bold px-2.5 py-1 rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/60 tabular-nums">
                                                <span>{{ $cell['total_appts'] }} نوبت</span>
                                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                            </div>
                                        @else
                                            <span class="text-[10px] font-bold text-gray-400 dark:text-gray-500 block text-center opacity-70">بدون نوبت</span>
                                        @endif
                                    </div>

                                    <div class="inline-flex items-center justify-center gap-1 text-[10px] font-bold text-indigo-600 dark:text-indigo-400 opacity-0 group-hover:opacity-100 transition-opacity mt-1 bg-indigo-50 dark:bg-indigo-950/60 py-0.5 rounded-lg border border-indigo-100 dark:border-indigo-900/50">
                                        <span>ورود به روز</span>
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            </div>
        </x-ui.accordion-card>
    @endif

    {{-- Quick Create Appointment Modal (طراحی یکپارچه admin-pro) --}}
    @if ($showModal)
        @php
            $hasCustomForm = !empty($modalFormSchema) && !empty($modalFormSchema['fields']);
            $modalSelectedService = !empty($modalServiceId) ? collect($services)->firstWhere('id', $modalServiceId) : null;
            $modalSelectedProvider = !empty($modalProviderId) ? collect($providers)->firstWhere('id', $modalProviderId) : null;
        @endphp
        <div class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
             @keydown.escape.window="$wire.closeModal()">

            <div class="bg-white dark:bg-gray-800 rounded-t-3xl sm:rounded-2xl {{ $hasCustomForm && $modalStep === 2 ? 'max-w-4xl lg:max-w-5xl' : 'max-w-2xl sm:max-w-3xl' }} w-full shadow-2xl border border-gray-100 dark:border-gray-700/60 relative flex flex-col max-h-[92vh] overflow-hidden"
                 @click.outside="$wire.closeModal()">

                {{-- Modal Header (Fixed) --}}
                <div class="px-5 py-3.5 border-b border-gray-100 dark:border-gray-700/60 flex items-center justify-between shrink-0 bg-gray-50/70 dark:bg-gray-900/40">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate">
                                ثبت سریع نوبت
                            </h3>
                            <p class="text-[11px] sm:text-xs font-medium text-gray-500 dark:text-gray-400 mt-0.5 tabular-nums">
                                زمان‌بندی برای روز <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ $selectedDateJalali }}</span>
                            </p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeModal" aria-label="بستن مودال" class="w-8 h-8 flex items-center justify-center rounded-xl text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-200/60 dark:hover:bg-gray-700/60 transition-colors cursor-pointer shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Stepper Progress Bar (اگر سرویس فرم اختصاصی دارد) --}}
                @if ($hasCustomForm)
                    <div class="bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700/60 px-5 py-2.5 flex items-center justify-between shrink-0">
                        <div class="flex items-center gap-2 w-full">
                            <button type="button"
                                    wire:click="goToModalStep(1)"
                                    class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition-colors cursor-pointer
                                    {{ $modalStep === 1 ? 'bg-indigo-600 text-white shadow-2xs' : 'bg-gray-100/80 dark:bg-gray-900/60 text-gray-600 dark:text-gray-400 hover:bg-gray-200/70 dark:hover:bg-gray-700' }}">
                                <span class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-black {{ $modalStep === 1 ? 'bg-white/20 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300' }}">۱</span>
                                <span>مشخصات نوبت و {{ $clientLabel }}</span>
                            </button>

                            <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>

                            <button type="button"
                                    wire:click="goToModalStep(2)"
                                    class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold transition-colors cursor-pointer
                                    {{ $modalStep === 2 ? 'bg-indigo-600 text-white shadow-2xs' : 'bg-gray-100/80 dark:bg-gray-900/60 text-gray-600 dark:text-gray-400 hover:bg-gray-200/70 dark:hover:bg-gray-700' }}">
                                <span class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-black {{ $modalStep === 2 ? 'bg-white/20 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300' }}">۲</span>
                                <span>فرم اختصاصی {{ config('booking.labels.service', 'سرویس') }}</span>
                            </button>
                        </div>
                    </div>
                @endif

                {{-- Scrollable Content Body --}}
                <div class="overflow-y-auto px-5 py-4 sm:py-5 space-y-4 flex-1 custom-scrollbar">
                    @if ($modalError)
                        <div class="p-3.5 bg-rose-50 dark:bg-rose-950/40 border border-rose-200/80 dark:border-rose-800/60 text-rose-800 dark:text-rose-200 rounded-xl text-xs sm:text-sm font-bold flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{{ $modalError }}</span>
                        </div>
                    @endif

                    {{-- STEP 1: Basic Information & Client Selection --}}
                    @if (!$hasCustomForm || $modalStep === 1)
                        <div class="space-y-4">
                            {{-- Provider & Service Row (Unified admin-pro Dropdowns) --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                {{-- Provider Searchable Dropdown --}}
                                <div x-data="{
                                         open: false,
                                         search: '',
                                         popupStyle: '',
                                         positionPopup() {
                                             const el = this.$refs.provBtn;
                                             if (!el) return;
                                             const rect = el.getBoundingClientRect();
                                             const maxH = 240;
                                             const top = (window.innerHeight - rect.bottom > maxH + 12) ? (rect.bottom + 6) : Math.max(12, rect.top - maxH - 6);
                                             this.popupStyle = `position: fixed; z-index: 9999; top: ${Math.round(top)}px; left: ${Math.round(rect.left)}px; width: ${Math.round(rect.width)}px;`;
                                         }
                                     }"
                                     x-init="$watch('open', v => { if (v) $nextTick(() => positionPopup()); })"
                                     @resize.window="if (open) positionPopup()"
                                     class="relative">
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">{{ config('booking.labels.provider') }}</label>
                                    <button type="button" x-ref="provBtn" @click="open = !open" class="w-full h-10 flex items-center justify-between gap-2 px-3 bg-gray-50/70 dark:bg-gray-900/60 border border-gray-200/80 dark:border-gray-700/60 rounded-xl text-xs sm:text-sm font-bold text-gray-800 dark:text-gray-100 hover:bg-white dark:hover:bg-gray-800 focus:border-indigo-500 transition-colors text-right cursor-pointer">
                                        <span class="truncate">{{ $modalSelectedProvider?->name ?? ('انتخاب ' . config('booking.labels.provider') . '...') }}</span>
                                        <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <template x-teleport="body">
                                        <div x-show="open" x-cloak :style="popupStyle" @click.outside="if (!$refs.provBtn || !$refs.provBtn.contains($event.target)) open = false" x-transition.opacity.duration.150ms class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 p-2 space-y-1 text-xs">
                                            <div class="relative mb-1">
                                                <input type="text" x-model="search" placeholder="جستجوی {{ config('booking.labels.provider') }}..." class="w-full pl-3 pr-8 py-1.5 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-xs text-gray-800 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                <svg class="w-3.5 h-3.5 text-gray-400 absolute right-2.5 top-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                            </div>
                                            <div class="max-h-44 overflow-y-auto space-y-0.5 custom-scrollbar">
                                                @foreach ($providers as $prov)
                                                    <button type="button"
                                                            x-show="search === '' || '{{ addslashes($prov->name) }}'.toLowerCase().includes(search.toLowerCase())"
                                                            wire:click="$set('modalProviderId', {{ $prov->id }})"
                                                            @click="open = false"
                                                            class="w-full text-right px-3 py-2 rounded-xl hover:bg-indigo-50 dark:hover:bg-indigo-950/50 flex items-center justify-between font-bold transition-colors cursor-pointer {{ (string)$modalProviderId === (string)$prov->id ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/40' : 'text-gray-700 dark:text-gray-300' }}">
                                                        <span class="truncate">{{ $prov->name }}</span>
                                                        @if ((string)$modalProviderId === (string)$prov->id)
                                                            <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                        @endif
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                {{-- Service Searchable Dropdown --}}
                                <div x-data="{
                                         open: false,
                                         search: '',
                                         popupStyle: '',
                                         positionPopup() {
                                             const el = this.$refs.svcBtn;
                                             if (!el) return;
                                             const rect = el.getBoundingClientRect();
                                             const maxH = 240;
                                             const top = (window.innerHeight - rect.bottom > maxH + 12) ? (rect.bottom + 6) : Math.max(12, rect.top - maxH - 6);
                                             this.popupStyle = `position: fixed; z-index: 9999; top: ${Math.round(top)}px; left: ${Math.round(rect.left)}px; width: ${Math.round(rect.width)}px;`;
                                         }
                                     }"
                                     x-init="$watch('open', v => { if (v) $nextTick(() => positionPopup()); })"
                                     @resize.window="if (open) positionPopup()"
                                     class="relative">
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">نوع {{ config('booking.labels.service', 'سرویس') }}</label>
                                    <button type="button" x-ref="svcBtn" @click="open = !open" class="w-full h-10 flex items-center justify-between gap-2 px-3 bg-gray-50/70 dark:bg-gray-900/60 border border-gray-200/80 dark:border-gray-700/60 rounded-xl text-xs sm:text-sm font-bold text-gray-800 dark:text-gray-100 hover:bg-white dark:hover:bg-gray-800 focus:border-indigo-500 transition-colors text-right cursor-pointer">
                                        <span class="truncate">{{ $modalSelectedService?->name ?? ('انتخاب ' . config('booking.labels.service', 'سرویس') . '...') }}</span>
                                        <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <template x-teleport="body">
                                        <div x-show="open" x-cloak :style="popupStyle" @click.outside="if (!$refs.svcBtn || !$refs.svcBtn.contains($event.target)) open = false" x-transition.opacity.duration.150ms class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 p-2 space-y-1 text-xs">
                                            <div class="relative mb-1">
                                                <input type="text" x-model="search" placeholder="جستجوی {{ config('booking.labels.service', 'سرویس') }}..." class="w-full pl-3 pr-8 py-1.5 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-xs text-gray-800 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                                <svg class="w-3.5 h-3.5 text-gray-400 absolute right-2.5 top-2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                            </div>
                                            <div class="max-h-44 overflow-y-auto space-y-0.5 custom-scrollbar">
                                                @foreach ($services as $svc)
                                                    <button type="button"
                                                            x-show="search === '' || '{{ addslashes($svc->name) }}'.toLowerCase().includes(search.toLowerCase())"
                                                            wire:click="$set('modalServiceId', {{ $svc->id }})"
                                                            @click="open = false"
                                                            class="w-full text-right px-3 py-2 rounded-xl hover:bg-indigo-50 dark:hover:bg-indigo-950/50 flex items-center justify-between font-bold transition-colors cursor-pointer {{ (string)$modalServiceId === (string)$svc->id ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/40' : 'text-gray-700 dark:text-gray-300' }}">
                                                        <span class="truncate">{{ $svc->name }}</span>
                                                        @if ((string)$modalServiceId === (string)$svc->id)
                                                            <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                        @endif
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            {{-- Client Selector Component --}}
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                        انتخاب {{ $clientLabel }}
                                    </label>
                                    @if ($modalClientId)
                                        <x-ui.badge variant="emerald" :dot="true" size="xs">{{ $clientLabel }} انتخاب شد</x-ui.badge>
                                    @endif
                                </div>

                                @if (!empty($selectedModalClient))
                                    {{-- Selected Client Card (Unified admin-pro style) --}}
                                    <div class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/80 dark:border-gray-700/60 flex items-center justify-between gap-3 flex-wrap sm:flex-nowrap">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center font-black text-sm shrink-0">
                                                {{ mb_substr($selectedModalClient->full_name, 0, 1) }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="font-black text-sm text-gray-900 dark:text-white flex items-center flex-wrap gap-2">
                                                    <span class="truncate">{{ $selectedModalClient->full_name }}</span>
                                                    @if ($modalWaitlistId)
                                                        <span class="inline-flex items-center gap-1 text-[10px] px-2 py-0.5 rounded-md font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-200 border border-amber-200 dark:border-amber-700/70">
                                                            <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                                            <span>تخصیص از صف انتظار @if($selectedWaitlistEntry?->global_queue_rank) (نفر {{ $selectedWaitlistEntry->global_queue_rank }} کلینیک) @endif</span>
                                                            @if($selectedWaitlistEntry?->duration_minutes)
                                                                <span>• {{ $selectedWaitlistEntry->duration_minutes }} دقیقه</span>
                                                            @endif
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="text-xs font-medium text-gray-500 dark:text-gray-400 mt-0.5 flex items-center flex-wrap gap-x-3 gap-y-0.5 tabular-nums">
                                                    @if ($selectedModalClient->phone) <span class="dir-ltr text-right">{{ $selectedModalClient->phone }}</span> @endif
                                                    @if ($selectedModalClient->national_code) <span>کد ملی: {{ $selectedModalClient->national_code }}</span> @endif
                                                    @if ($selectedModalClient->case_number) <span>پرونده: {{ $selectedModalClient->case_number }}</span> @endif
                                                </div>
                                            </div>
                                        </div>
                                        <button type="button" wire:click="clearModalClient" class="px-3 py-1.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
                                            تغییر {{ $clientLabel }}
                                        </button>
                                    </div>

                                    {{-- Client Availability & Absence Notice (اگر ویژگی فعال باشد) --}}
                                    @php
                                        $clientSched = $this->modalClientSchedule;
                                    @endphp
                                    @if ($this->isClientScheduleEnabled && !empty($clientSched))
                                        <div class="space-y-2.5 pt-1">
                                            {{-- Absence Warning Banner (اگر مراجع در این تاریخ در دوره مرخصی/عدم حضور باشد) --}}
                                            @if ($clientSched['is_absent_on_selected_date'])
                                                <div class="px-4 py-2.5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 flex items-center justify-between gap-3 text-sm">
                                                    <div class="flex items-center gap-2 min-w-0">
                                                        <svg class="w-4 h-4 text-rose-600 dark:text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                                        </svg>
                                                        <span class="font-bold text-rose-900 dark:text-rose-200 shrink-0">عدم حضور موقت مراجع:</span>
                                                        <span class="text-rose-700 dark:text-rose-300 font-medium truncate">
                                                            از {{ $clientSched['temp_absence_start_jalali'] ?? $clientSched['temp_absence_start'] }} تا {{ $clientSched['temp_absence_end_jalali'] ?? $clientSched['temp_absence_end'] }}
                                                            @if(!empty($clientSched['temp_absence_reason']))
                                                                ({{ $clientSched['temp_absence_reason'] }})
                                                            @endif
                                                        </span>
                                                    </div>
                                                    <span class="text-xs text-rose-500 dark:text-rose-400 shrink-0 hidden sm:inline">توصیه به انتخاب روز دیگر</span>
                                                </div>
                                            @endif

                                            {{-- Compact Day Availability Bar --}}
                                            @php
                                                $dayStatus = $clientSched['day_schedule']['status'] ?? 'all_day_free';
                                                $daySlots = $clientSched['day_schedule']['slots'] ?? [];
                                            @endphp
                                            <div class="px-4 py-3 bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80 rounded-2xl flex items-center justify-between gap-3 flex-wrap text-sm shadow-2xs">
                                                <div class="flex items-center gap-2.5 flex-wrap min-w-0">
                                                    <span class="font-bold text-slate-800 dark:text-slate-100">
                                                        {{ $clientSched['day_schedule']['day_name'] ?? 'روز' }} ({{ $selectedDateJalali }})
                                                    </span>
                                                    <span class="text-slate-300 dark:text-slate-600">|</span>

                                                    {{-- Status Badge --}}
                                                    @if (in_array($dayStatus, ['all_day_free', 'free']))
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs font-medium">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                            <span>تمام‌وقت آزاد</span>
                                                        </span>
                                                    @elseif (in_array($dayStatus, ['all_day_busy', 'busy']))
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 text-xs font-medium">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                            <span>عدم امکان پذیرش</span>
                                                        </span>
                                                    @elseif (in_array($dayStatus, ['custom', 'specific_hours']))
                                                        <div class="flex items-center gap-2 flex-wrap">
                                                            <span class="text-slate-500 dark:text-slate-400 text-xs font-semibold">ساعات آزاد:</span>
                                                            @foreach ($daySlots as $s)
                                                                @php
                                                                    $sType = $s['type'] ?? 'available';
                                                                @endphp
                                                                <span class="px-2.5 py-1 rounded-lg border text-xs font-medium
                                                                    {{ $sType === 'preferred' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800' :
                                                                       ($sType === 'busy' ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border-rose-200 dark:border-rose-800' :
                                                                       ($sType === 'conditional' ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border-amber-200 dark:border-amber-800' :
                                                                        'bg-white dark:bg-slate-700 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-600')) }}">
                                                                    <span>{{ $s['start'] ?? '' }} تا {{ $s['end'] ?? '' }}</span>
                                                                    @if ($sType === 'preferred') <span class="text-[11px] text-emerald-600 dark:text-emerald-400 font-normal mr-1">(ترجیحی)</span> @endif
                                                                    @if ($sType === 'busy') <span class="text-[11px] text-rose-500 font-normal mr-1">(مشغول)</span> @endif
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    @endif

                                                    @if ($clientSched['is_preferred_day'])
                                                        <span class="px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 text-xs font-medium">
                                                            روز ترجیحی مراجع
                                                        </span>
                                                    @endif
                                                </div>

                                                <div class="flex items-center gap-3">
                                                    @if (!empty($clientSched['preferred_shift']) && $clientSched['preferred_shift'] !== 'any')
                                                        <span class="text-xs text-slate-500 dark:text-slate-400">
                                                            شیفت: <strong class="text-slate-700 dark:text-slate-200 font-bold">
                                                                {{ $clientSched['preferred_shift'] === 'morning' ? 'صبح' : ($clientSched['preferred_shift'] === 'evening' ? 'عصر' : ($clientSched['preferred_shift'] === 'night' ? 'شب' : 'شناور')) }}
                                                            </strong>
                                                        </span>
                                                    @endif

                                                    {{-- Button to expand 7-day mini schedule table --}}
                                                    <button type="button" wire:click="toggleModalClientScheduleExpanded"
                                                            class="text-xs text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 font-bold px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 transition-colors flex items-center gap-1 cursor-pointer">
                                                        <span>{{ $modalClientScheduleExpanded ? 'بستن برنامه' : 'برنامه هفتگی' }}</span>
                                                        <svg class="w-3.5 h-3.5 transition-transform duration-200 {{ $modalClientScheduleExpanded ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </div>

                                            {{-- Expanded 7-day mini schedule --}}
                                            @if ($modalClientScheduleExpanded)
                                                <div class="p-3.5 bg-slate-50/80 dark:bg-slate-900/60 rounded-2xl border border-slate-200 dark:border-slate-700/80 space-y-3 animate-in fade-in duration-200">
                                                    <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-2">
                                                        @foreach (($clientSched['weekly_schedule'] ?? []) as $wIdx => $wDay)
                                                            @php
                                                                $wStatus = $wDay['status'] ?? 'all_day_free';
                                                                $isPrefDay = in_array($wIdx, $clientSched['preferred_days'] ?? []);
                                                                $isCurrDay = ($wIdx === ($clientSched['day_index'] ?? null));
                                                            @endphp
                                                            <div class="p-2.5 rounded-xl border text-center transition-all
                                                                {{ $isCurrDay ? 'ring-2 ring-indigo-500 border-indigo-500 shadow-xs' : '' }}
                                                                {{ in_array($wStatus, ['all_day_free', 'free']) ? 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700' :
                                                                   (in_array($wStatus, ['all_day_busy', 'busy']) ? 'bg-slate-100/60 dark:bg-slate-800/40 border-slate-200 dark:border-slate-700/50 opacity-70' :
                                                                    'bg-amber-50/50 dark:bg-amber-950/20 border-amber-200 dark:border-amber-800/50') }}">
                                                                <div class="text-xs font-bold text-slate-800 dark:text-slate-200 flex items-center justify-center gap-1">
                                                                    <span>{{ $wDay['day_name'] ?? '' }}</span>
                                                                    @if ($isPrefDay)
                                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500" title="روز ترجیحی مراجع"></span>
                                                                    @endif
                                                                </div>
                                                                <div class="mt-1 text-xs font-medium
                                                                    {{ in_array($wStatus, ['all_day_free', 'free']) ? 'text-emerald-700 dark:text-emerald-400' :
                                                                       (in_array($wStatus, ['all_day_busy', 'busy']) ? 'text-slate-500 dark:text-slate-400' :
                                                                        'text-amber-700 dark:text-amber-400') }}">
                                                                    @if (in_array($wStatus, ['all_day_free', 'free']))
                                                                        <span>آزاد</span>
                                                                    @elseif (in_array($wStatus, ['all_day_busy', 'busy']))
                                                                        <span>عدم امکان</span>
                                                                    @else
                                                                        <div class="space-y-0.5">
                                                                            @foreach (($wDay['slots'] ?? []) as $sl)
                                                                                <div class="text-[11px] text-slate-600 dark:text-slate-300 font-medium">
                                                                                    {{ $sl['start'] ?? '' }} تا {{ $sl['end'] ?? '' }}
                                                                                </div>
                                                                            @endforeach
                                                                        </div>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>

                                                    @if (!empty($clientSched['general_notes']))
                                                        <div class="text-xs text-slate-600 dark:text-slate-300 bg-white dark:bg-slate-800 rounded-xl p-2.5 border border-slate-200 dark:border-slate-700 flex items-start gap-1.5">
                                                            <span class="font-bold text-slate-700 dark:text-slate-200 shrink-0">یادداشت کلی:</span>
                                                            <span>{{ $clientSched['general_notes'] }}</span>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                @else
                                    @if ($isQueueEnabled)
                                        {{-- 2-Way Mode Switcher (Search or Waitlist) --}}
                                        <div class="grid grid-cols-2 gap-1 p-1 bg-gray-100/80 dark:bg-gray-900/70 rounded-xl border border-gray-200/80 dark:border-gray-700/60 text-xs font-bold">
                                            <button type="button"
                                                    wire:click="setModalClientTab('search')"
                                                    class="h-9 px-3 rounded-lg transition-colors flex items-center justify-center gap-1.5 cursor-pointer {{ $modalClientTab !== 'waitlist' ? 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 shadow-2xs border border-gray-200/60 dark:border-gray-700' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200' }}">
                                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                                <span>جستجوی {{ $clientLabel }}</span>
                                            </button>

                                            <button type="button"
                                                    wire:click="setModalClientTab('waitlist')"
                                                    class="h-9 px-3 rounded-lg transition-colors flex items-center justify-center gap-1.5 cursor-pointer {{ $modalClientTab === 'waitlist' ? 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 shadow-2xs border border-gray-200/60 dark:border-gray-700' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200' }}">
                                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span>صف انتظار</span>
                                                @if($waitlistCount > 0)
                                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black tabular-nums {{ $modalClientTab === 'waitlist' ? 'bg-indigo-600 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300' }}">
                                                        {{ $waitlistCount }}
                                                    </span>
                                                @endif
                                            </button>
                                        </div>
                                    @endif

                                    {{-- Tab 1: Direct Type-Ahead Client Search (Exact match of appointments/create Step 1) --}}
                                    @if (!$isQueueEnabled || $modalClientTab !== 'waitlist')
                                        <div class="relative"
                                             x-data="{
                                                 q: '',
                                                 open: false,
                                                 loading: false,
                                                 items: [],
                                                 abortCtrl: null,
                                                 async runSearch() {
                                                     const term = (this.q || '').trim();
                                                     if (term.length < 2) {
                                                         if (this.abortCtrl) this.abortCtrl.abort();
                                                         this.items = [];
                                                         this.loading = false;
                                                         return;
                                                     }
                                                     if (this.abortCtrl) this.abortCtrl.abort();
                                                     const ctrl = new AbortController();
                                                     this.abortCtrl = ctrl;
                                                     this.loading = true;
                                                     try {
                                                         const url = `{{ route('user.booking.appointments.wizard.clients') }}?q=${encodeURIComponent(term)}`;
                                                         const res = await fetch(url, {
                                                             headers: { 'Accept': 'application/json' },
                                                             signal: ctrl.signal
                                                         });
                                                         const json = await res.json();
                                                         this.items = Array.isArray(json?.data) ? json.data : [];
                                                     } catch (e) {
                                                         if (e?.name !== 'AbortError') console.error(e);
                                                     } finally {
                                                         if (this.abortCtrl === ctrl) {
                                                             this.loading = false;
                                                         }
                                                     }
                                                 }
                                             }"
                                             @click.outside="open = false">
                                            <div class="relative">
                                                <input type="text"
                                                       autocomplete="off"
                                                       x-model="q"
                                                       @focus="open = true"
                                                       @click="open = true"
                                                       @input="if (q.trim().length < 2) { if (abortCtrl) abortCtrl.abort(); items = []; loading = false; }"
                                                       @input.debounce.300ms="open = true; runSearch()"
                                                       class="w-full h-10 bg-gray-50/70 dark:bg-gray-900/60 border border-gray-200/80 dark:border-gray-700/60 rounded-xl pr-10 pl-9 text-xs sm:text-sm font-medium text-gray-900 dark:text-gray-100 placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-colors"
                                                       placeholder="جستجو بر اساس نام، شماره تماس، کد ملی یا پرونده {{ $clientLabel }}...">
                                                <svg class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                                </svg>
                                                <div class="absolute left-3 top-1/2 -translate-y-1/2 flex items-center gap-1">
                                                    <svg x-show="loading" x-cloak class="animate-spin h-4 w-4 text-indigo-600" fill="none" viewBox="0 0 24 24">
                                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                                    </svg>
                                                    <button type="button"
                                                            x-show="q && !loading"
                                                            x-cloak
                                                            @click="q = ''; items = []; loading = false;"
                                                            class="p-1 rounded-md text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer"
                                                            title="پاک کردن">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                    </button>
                                                </div>
                                            </div>

                                            {{-- Type-ahead Dropdown Results Panel --}}
                                            <div x-show="open"
                                                 x-cloak
                                                 x-transition:enter="transition ease-out duration-150"
                                                 x-transition:enter-start="opacity-0 translate-y-1"
                                                 x-transition:enter-end="opacity-100 translate-y-0"
                                                 class="absolute right-0 top-full z-50 mt-1.5 w-full rounded-xl sm:rounded-2xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl overflow-hidden">
                                                <div class="max-h-56 overflow-y-auto divide-y divide-gray-50 dark:divide-gray-700/40 py-1 custom-scrollbar">
                                                    <template x-if="q.trim().length < 2">
                                                        <div class="px-4 py-4 text-center text-xs font-medium text-gray-400 dark:text-gray-500">
                                                            برای جستجو حداقل ۲ کاراکتر تایپ کنید...
                                                        </div>
                                                    </template>

                                                    <template x-if="q.trim().length >= 2 && loading">
                                                        <div class="px-4 py-4 text-center text-xs text-gray-500 dark:text-gray-400 font-bold">
                                                            در حال جستجو...
                                                        </div>
                                                    </template>

                                                    <template x-for="c in items" :key="c.id">
                                                        <button type="button"
                                                                class="w-full text-right px-3.5 py-2.5 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2.5 transition-colors cursor-pointer"
                                                                @click="$wire.selectModalClient(c.id); q = ''; items = []; open = false">
                                                            <div class="flex items-center gap-2.5 min-w-0">
                                                                <span class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 flex items-center justify-center font-bold text-xs shrink-0"
                                                                      x-text="c.full_name ? c.full_name.trim().charAt(0) : 'م'"></span>
                                                                <div class="min-w-0">
                                                                    <div class="font-bold text-xs sm:text-sm text-gray-900 dark:text-white truncate" x-text="c.full_name"></div>
                                                                    <div class="flex flex-wrap gap-x-2.5 text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 tabular-nums truncate">
                                                                        <span dir="ltr" x-show="c.phone" x-text="c.phone"></span>
                                                                        <span x-show="c.national_code" x-text="'کد ملی: ' + c.national_code"></span>
                                                                        <span x-show="c.case_number" x-text="'پرونده: ' + c.case_number"></span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <span class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 shrink-0">انتخاب</span>
                                                        </button>
                                                    </template>

                                                    <template x-if="q.trim().length >= 2 && !loading && items.length === 0">
                                                        <div class="px-4 py-4 text-center text-xs font-bold text-gray-400 dark:text-gray-500">
                                                            {{ $clientLabel }}ی با این مشخصات یافت نشد.
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>

                                    {{-- Tab 2: Select from Waitlist Queue --}}
                                    @elseif ($modalClientTab === 'waitlist' && $isQueueEnabled)
                                        <div class="space-y-2.5">
                                            @if($waitlistCount > 0)
                                                <div class="text-xs text-gray-500 dark:text-gray-400 flex items-center justify-between px-1">
                                                    <span>لیست مراجعین در انتظار ({{ $waitlistCount }} مورد)</span>
                                                    <span class="text-[10px] text-amber-600 dark:text-amber-400 font-bold">مرتب‌سازی بر اساس زمان و تطابق</span>
                                                </div>

                                                <div class="space-y-2.5 max-h-64 overflow-y-auto p-2 border border-gray-200 dark:border-gray-700/80 rounded-2xl bg-gray-50/50 dark:bg-gray-900/30">
                                                    @foreach($waitlistForModal as $wEntry)
                                                        @php
                                                            $isMatchBoth = ($modalServiceId && $wEntry->service_id == $modalServiceId && $modalProviderId && $wEntry->provider_user_id == $modalProviderId);
                                                            $isMatchService = ($modalServiceId && $wEntry->service_id == $modalServiceId);
                                                            $isMatchProvider = ($modalProviderId && $wEntry->provider_user_id == $modalProviderId);
                                                            $isGeneral = (!$wEntry->service_id && !$wEntry->provider_user_id);
                                                        @endphp
                                                        <div wire:click="selectWaitlistEntry({{ $wEntry->id }})"
                                                             class="p-3.5 rounded-2xl border transition-all duration-150 cursor-pointer flex flex-col gap-2.5 hover:shadow-md
                                                             {{ $isMatchBoth ? 'bg-indigo-50/90 dark:bg-indigo-950/50 border-indigo-300 dark:border-indigo-800 shadow-xs' : ($isMatchService ? 'bg-blue-50/80 dark:bg-blue-950/40 border-blue-200 dark:border-blue-800/70' : 'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 hover:border-amber-400 dark:hover:border-amber-600') }}">
                                                            
                                                            <div class="flex items-center justify-between gap-2">
                                                                <div class="flex items-center gap-2 flex-wrap">
                                                                    {{-- Queue Rank Badge --}}
                                                                    @if($wEntry->global_queue_rank === 1)
                                                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 font-black text-xs shadow-2xs border border-emerald-300 dark:border-emerald-800">
                                                                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                                                            نفر ۱ کلینیک
                                                                        </span>
                                                                    @else
                                                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200 font-bold text-xs border border-gray-200 dark:border-gray-600">
                                                                            نفر {{ $wEntry->global_queue_rank }} کلینیک
                                                                        </span>
                                                                    @endif
                                                                    @if($wEntry->service_id)
                                                                        <span class="text-[10px] text-indigo-600 dark:text-indigo-400 font-black">
                                                                            (نفر {{ $wEntry->service_queue_rank }} در {{ config('booking.labels.service', 'سرویس') }})
                                                                        </span>
                                                                    @endif

                                                                    <span class="font-black text-xs sm:text-sm text-gray-900 dark:text-white">{{ $wEntry->client?->full_name ?? 'بدون نام' }}</span>
                                                                    @if($wEntry->client?->phone)
                                                                        <span class="text-xs text-gray-500 dark:text-gray-400 dir-ltr">({{ $wEntry->client->phone }})</span>
                                                                    @endif
                                                                </div>

                                                                {{-- Priority Match Tag --}}
                                                                <div>
                                                                    @if($isMatchBoth)
                                                                        <span class="text-[10px] font-black px-2.5 py-1 rounded-lg bg-indigo-100 text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                                                                            تطابق کامل
                                                                        </span>
                                                                    @elseif($isMatchService)
                                                                        <span class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-blue-100 text-blue-700 dark:bg-blue-900/60 dark:text-blue-300">
                                                                            {{ config('booking.labels.service', 'سرویس') }} مرتبط
                                                                        </span>
                                                                    @elseif($isMatchProvider)
                                                                        <span class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-purple-100 text-purple-700 dark:bg-purple-900/60 dark:text-purple-300">
                                                                            ارائه‌دهنده
                                                                        </span>
                                                                    @elseif($isGeneral)
                                                                        <span class="text-[10px] font-bold px-2.5 py-1 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300">
                                                                            صف عمومی
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                            </div>

                                                            <div class="flex items-center justify-between text-xs text-gray-600 dark:text-gray-300 pt-2 border-t border-gray-100 dark:border-gray-700/60 flex-wrap gap-y-1">
                                                                <div class="flex items-center gap-2.5 flex-wrap">
                                                                    <span>{{ config('booking.labels.service', 'سرویس') }}: <strong class="text-gray-900 dark:text-gray-100">{{ $wEntry->service?->name ?? 'عمومی' }}</strong></span>
                                                                    @if($wEntry->provider)
                                                                        <span>• {{ config('booking.labels.provider') }}: <strong class="text-gray-900 dark:text-gray-100">{{ $wEntry->provider->name }}</strong></span>
                                                                    @endif
                                                                    @if($wEntry->preferred_date)
                                                                        <span>• تاریخ ترجیحی: <strong class="text-gray-900 dark:text-gray-100">{{ \Morilog\Jalali\Jalalian::fromDateTime($wEntry->preferred_date)->format('Y/m/d') }}</strong></span>
                                                                    @endif
                                                                    @if($wEntry->duration_minutes)
                                                                        <span>• مدت زمان: <strong class="text-indigo-600 dark:text-indigo-400">{{ $wEntry->duration_minutes }} دقیقه</strong></span>
                                                                    @endif
                                                                    @if(!empty($wEntry->appointment_form_response_json))
                                                                        <span class="inline-flex items-center gap-1 text-[10px] px-1.5 py-0.5 rounded bg-indigo-100 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 font-bold border border-indigo-200 dark:border-indigo-800/60">
                                                                            <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                                            <span>فرم اختصاصی</span>
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                                <span class="inline-flex items-center gap-1 text-indigo-600 dark:text-indigo-400 font-black hover:underline shrink-0 text-xs">
                                                                    <span>تخصیص نوبت</span>
                                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <div class="p-6 bg-white dark:bg-gray-800 border border-dashed border-gray-200 dark:border-gray-700 rounded-xl text-center space-y-1.5">
                                                    <div class="w-10 h-10 mx-auto rounded-xl bg-gray-100 dark:bg-gray-700/60 text-gray-400 flex items-center justify-center">
                                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    </div>
                                                    <div class="text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300">صف انتظار خالی است</div>
                                                    <div class="text-xs text-gray-400">در حال حاضر مراجعی در صف انتظار فعال ثبت نشده است.</div>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                @endif
                            </div>

                            {{-- Status & Time Row --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                {{-- Dynamic Status Selector from Settings (Opens Upward) --}}
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">وضعیت نوبت</label>
                                    @php
                                        $availableStatuses = $this->modalAvailableStatuses;
                                        $currentSelectedStatus = collect($availableStatuses)->firstWhere('id', $modalStatus);
                                        $currentColor = $currentSelectedStatus['color'] ?? '#6366f1';
                                        $currentStatusName = $currentSelectedStatus['name'] ?? 'تایید شده';
                                    @endphp
                                    <div x-data="{
                                             open: false,
                                             popupStyle: '',
                                             positionPopup() {
                                                 const el = this.$refs.statusBtn;
                                                 if (!el) return;
                                                 const rect = el.getBoundingClientRect();
                                                 const maxH = 220;
                                                 const top = (window.innerHeight - rect.bottom > maxH + 12) ? (rect.bottom + 6) : Math.max(12, rect.top - maxH - 6);
                                                 this.popupStyle = `position: fixed; z-index: 9999; top: ${Math.round(top)}px; left: ${Math.round(rect.left)}px; width: ${Math.round(rect.width)}px;`;
                                             }
                                         }"
                                         x-init="$watch('open', v => { if (v) $nextTick(() => positionPopup()); })"
                                         @resize.window="if (open) positionPopup()"
                                         class="relative">
                                        <button type="button" x-ref="statusBtn" @click="open = !open" class="w-full h-10 flex items-center justify-between gap-2 px-3 bg-gray-50/70 dark:bg-gray-900/60 border border-gray-200/80 dark:border-gray-700/60 rounded-xl text-xs sm:text-sm font-bold text-gray-800 dark:text-gray-100 hover:bg-white dark:hover:bg-gray-800 focus:border-indigo-500 transition-colors text-right cursor-pointer">
                                            <div class="flex items-center gap-2 truncate">
                                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $currentColor }};"></span>
                                                <span class="truncate">{{ $currentStatusName }}</span>
                                            </div>
                                            <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                        </button>

                                        <template x-teleport="body">
                                            <div x-show="open" x-cloak :style="popupStyle" @click.outside="if (!$refs.statusBtn || !$refs.statusBtn.contains($event.target)) open = false" x-transition.opacity.duration.150ms class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 p-1.5 space-y-0.5 text-xs max-h-52 overflow-y-auto custom-scrollbar">
                                                @forelse ($availableStatuses as $st)
                                                    <button type="button"
                                                            wire:click="$set('modalStatus', '{{ $st['id'] }}')"
                                                            @click="open = false"
                                                            class="w-full text-right px-3 py-2 rounded-xl hover:bg-indigo-50 dark:hover:bg-indigo-950/50 flex items-center justify-between font-bold transition-colors cursor-pointer {{ (string)$modalStatus === (string)$st['id'] ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/40' : 'text-gray-700 dark:text-gray-300' }}">
                                                        <div class="flex items-center gap-2 truncate">
                                                            <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $st['color'] ?? '#6366f1' }};"></span>
                                                            <span class="truncate">{{ $st['name'] }}</span>
                                                        </div>
                                                        @if ((string)$modalStatus === (string)$st['id'])
                                                            <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                        @endif
                                                    </button>
                                                @empty
                                                    <button type="button"
                                                            wire:click="$set('modalStatus', '{{ \Modules\Booking\Entities\Appointment::STATUS_CONFIRMED }}')"
                                                            @click="open = false"
                                                            class="w-full text-right px-3 py-2 rounded-xl text-indigo-600 dark:text-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/40 font-bold cursor-pointer">
                                                        تایید شده
                                                    </button>
                                                @endforelse
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                {{-- Time Input (Using x-ui.time-picker) --}}
                                <div>
                                    <div class="grid grid-cols-2 gap-2.5">
                                        <div wire:key="modal-start-tp-{{ $modalStartTime }}">
                                            <x-ui.time-picker
                                                label="ساعت شروع"
                                                :value="$modalStartTime"
                                                :step="5"
                                                placement="top"
                                                :clearable="false"
                                                placeholder="انتخاب ساعت..."
                                                @change="$wire.set('modalStartTime', $event.detail)"
                                            />
                                        </div>
                                        <div wire:key="modal-end-tp-{{ $modalEndTime }}">
                                            <x-ui.time-picker
                                                label="ساعت پایان"
                                                :value="$modalEndTime"
                                                :step="5"
                                                placement="top"
                                                :clearable="false"
                                                placeholder="انتخاب ساعت..."
                                                @change="$wire.set('modalEndTime', $event.detail)"
                                            />
                                        </div>
                                    </div>

                                    {{-- Quick-fill client suggested slots --}}
                                    @if (!empty($clientSched) && in_array($clientSched['day_schedule']['status'] ?? '', ['custom', 'specific_hours']) && !empty($clientSched['day_schedule']['slots']))
                                        <div class="mt-2 flex items-center gap-2 flex-wrap text-xs">
                                            <span class="text-slate-500 dark:text-slate-400 text-xs font-semibold">ساعات پیشنهادی مراجع:</span>
                                            @foreach ($clientSched['day_schedule']['slots'] as $sSlot)
                                                @if (($sSlot['type'] ?? 'available') !== 'busy')
                                                    <button type="button"
                                                            wire:click="applyClientSuggestedSlot('{{ $sSlot['start'] }}', '{{ $sSlot['end'] }}')"
                                                            class="px-2.5 py-1 rounded-lg text-xs font-medium border transition-colors cursor-pointer bg-slate-100 hover:bg-indigo-50 dark:bg-slate-800 dark:hover:bg-indigo-950/40 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:border-indigo-300 dark:hover:border-indigo-700"
                                                            title="درج خودکار ساعت {{ $sSlot['start'] }} تا {{ $sSlot['end'] }}">
                                                        <span>{{ $sSlot['start'] }} تا {{ $sSlot['end'] }}</span>
                                                        @if (($sSlot['type'] ?? '') === 'preferred')
                                                            <span class="text-[11px] text-emerald-600 dark:text-emerald-400 font-normal mr-1">(ترجیحی)</span>
                                                        @endif
                                                    </button>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif

                                    {{-- Time Conflict Warning --}}
                                    @if ($this->isClientScheduleEnabled && !empty($clientSched))
                                        @php
                                            $timeConflict = $this->modalTimeConflictStatus;
                                        @endphp
                                        @if ($timeConflict)
                                            <div class="mt-2 text-xs font-semibold {{ $timeConflict['type'] === 'danger' ? 'text-rose-600 dark:text-rose-400' : 'text-amber-600 dark:text-amber-400' }} flex items-center gap-1.5">
                                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                                <span>{{ $timeConflict['message'] }}</span>
                                            </div>
                                        @endif
                                    @endif

                                    {{-- Quick Available Free Slot Chips --}}
                                    @php
                                        $freeSlots = $this->availableModalSlots;
                                    @endphp
                                    @if (!empty($freeSlots) && count($freeSlots) > 0)
                                        <div class="mt-2.5 pt-2 border-t border-gray-100 dark:border-gray-700/60">
                                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                                <span class="text-[10px] font-bold text-gray-500 dark:text-gray-400 flex items-center gap-1">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    <span>اسلات‌های خالی پیشنهادی امروز:</span>
                                                </span>
                                                @if (!empty($modalStartTime) && in_array($modalStartTime, $freeSlots))
                                                    <span class="inline-flex items-center gap-1 text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/60 px-1.5 py-0.5 rounded-md border border-emerald-200 dark:border-emerald-800/60">
                                                        <span>زمان مجاز و آزاد انتخاب شده</span>
                                                        <svg class="w-2.5 h-2.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 custom-scrollbar text-xs tabular-nums">
                                                @foreach (array_slice($freeSlots, 0, 12) as $fSlot)
                                                    @php
                                                        $isSlotPref = $this->isClientScheduleEnabled && !empty($clientSched) && $this->isSlotPreferredForModalClient($fSlot);
                                                        $isSlotOutside = $this->isClientScheduleEnabled && !empty($clientSched) && $this->isSlotOutsideModalClientAvailability($fSlot);
                                                    @endphp
                                                    <button type="button"
                                                            wire:click="setModalTimeSlot('{{ $fSlot }}')"
                                                            class="px-2.5 py-1 rounded-lg text-xs font-bold transition-colors cursor-pointer shrink-0 border
                                                            {{ $modalStartTime === $fSlot ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' :
                                                               ($isSlotPref ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-700 hover:border-emerald-400' :
                                                               ($isSlotOutside ? 'bg-amber-50/50 dark:bg-amber-950/20 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800/60 opacity-80' :
                                                                'bg-gray-100 hover:bg-gray-200 dark:bg-gray-700/70 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 border-gray-200 dark:border-gray-600')) }}">
                                                        <span>{{ $fSlot }}</span>
                                                        @if ($isSlotPref)
                                                            <span class="text-[10px] text-emerald-600 dark:text-emerald-400 font-normal mr-0.5">• ترجیحی</span>
                                                        @elseif ($isSlotOutside)
                                                            <span class="text-[10px] text-amber-600 dark:text-amber-400 font-normal mr-0.5">• خارج از برنامه</span>
                                                        @endif
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- Notes --}}
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">توضیحات / یادداشت</label>
                                <textarea wire:model="modalNotes" rows="2" class="w-full bg-gray-50/70 dark:bg-gray-900/60 border border-gray-200/80 dark:border-gray-700/60 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm font-medium text-gray-900 dark:text-gray-100 placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-colors" placeholder="توضیحات اختیاری نوبت..."></textarea>
                            </div>
                        </div>

                    {{-- STEP 2: Custom Service Dynamic Form & Dental Chart --}}
                    @elseif ($hasCustomForm && $modalStep === 2)
                        <div class="space-y-5">
                            <div class="p-3.5 bg-indigo-50/70 dark:bg-indigo-950/40 rounded-xl border border-indigo-100 dark:border-indigo-800/60 flex items-center justify-between gap-3 flex-wrap">
                                <div class="flex items-center gap-3 flex-wrap text-xs font-bold text-indigo-950 dark:text-indigo-200">
                                    <span>{{ $clientLabel }}: <strong class="text-indigo-600 dark:text-indigo-400">{{ $selectedModalClient?->full_name }}</strong></span>
                                    <span>• {{ config('booking.labels.service', 'سرویس') }}: <strong class="text-indigo-600 dark:text-indigo-400">{{ $modalSelectedService?->name }}</strong></span>
                                    @if($modalSelectedProvider)
                                        <span>• {{ config('booking.labels.provider') }}: <strong class="text-indigo-600 dark:text-indigo-400">{{ $modalSelectedProvider->name }}</strong></span>
                                    @endif
                                    <span class="inline-flex items-center gap-1">• <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> ساعت: <strong class="text-indigo-600 dark:text-indigo-400 dir-ltr tabular-nums">{{ $modalStartTime }} تا {{ $modalEndTime }}</strong></span>
                                </div>
                                <button type="button" wire:click="goToModalStep(1)" class="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer">
                                    <span>ویرایش مشخصات</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                </button>
                            </div>

                            <div class="bg-white dark:bg-gray-800/80 rounded-xl">
                                <x-booking::service-dynamic-form
                                    :formSchema="$modalFormSchema"
                                    :formType="$modalFormType"
                                    :formName="$modalFormName"
                                    :formResponses="$modalFormResponses"
                                    modelPrefix="modalFormResponses" />
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Modal Footer (Fixed & Sticky) --}}
                <div class="px-5 py-3.5 bg-gray-50/80 dark:bg-gray-900/50 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-3 shrink-0">
                    @if ($hasCustomForm && $modalStep === 2)
                        <button type="button" wire:click="goToModalStep(1)" class="h-10 px-4 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 text-xs sm:text-sm font-bold hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            <span>بازگشت به مشخصات نوبت</span>
                        </button>
                    @else
                        <button type="button" wire:click="closeModal" class="h-10 px-4 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 text-xs sm:text-sm font-bold hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                            انصراف
                        </button>
                    @endif

                    @if ($hasCustomForm && $modalStep === 1)
                        <button type="button" wire:click="goToModalStep(2)"
                                class="h-10 inline-flex items-center gap-2 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs shadow-indigo-600/20 transition-all active:scale-98 cursor-pointer">
                            <span>ادامه و تکمیل فرم اختصاصی</span>
                            <svg class="w-4 h-4 rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    @else
                        <button type="button" wire:click="saveNewAppointment" wire:loading.attr="disabled"
                                class="h-10 inline-flex items-center gap-2 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs shadow-indigo-600/20 transition-all active:scale-98 disabled:opacity-50 cursor-pointer">
                            <span wire:loading.remove wire:target="saveNewAppointment" class="inline-flex items-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ $hasCustomForm ? 'ثبت نهایی نوبت' : 'ثبت نوبت' }}</span>
                            </span>
                            <span wire:loading wire:target="saveNewAppointment" class="inline-flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                در حال ثبت...
                            </span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Quick Details Appointment Modal (نمایش جزئیات سریع نوبت با استایل هماهنگ پنل) --}}
    @if ($showDetailsModal && $detailsAppointment)
        @php
            $mLabelClient = $detailsAppointment['label_client'] ?? ($labelClient ?? 'مراجع');
            $mLabelProvider = $detailsAppointment['label_provider'] ?? ($labelProvider ?? 'ارائه‌دهنده');
            $mLabelService = $detailsAppointment['label_service'] ?? ($labelService ?? 'سرویس');
        @endphp
        <div class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 font-sans"
             @keydown.escape.window="$wire.closeDetailsModal()">

            <div class="bg-white dark:bg-gray-800 rounded-t-3xl sm:rounded-3xl max-w-xl w-full shadow-2xl border border-gray-100 dark:border-gray-700/80 relative overflow-hidden font-sans max-h-[90vh] overflow-y-auto">

                {{-- Top Gradient Accent Line --}}
                <div class="h-1.5 w-full bg-gradient-to-r from-indigo-500 via-sky-500 to-indigo-600"></div>

                <div class="p-6 space-y-5 font-sans">
                    {{-- Modal Header --}}
                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-700/70 pb-4">
                        <div class="flex items-center gap-3">
                            <div class="p-2.5 rounded-2xl bg-indigo-50 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-base font-black text-gray-900 dark:text-white flex items-center gap-2 font-sans">
                                    جزئیات نوبت #{{ $detailsAppointment['id'] }}
                                </h3>
                                <p class="text-xs font-bold text-gray-400 mt-0.5 font-sans">{{ $detailsAppointment['date_jalali'] }}</p>
                            </div>
                        </div>
                        <button wire:click="closeDetailsModal" class="p-1.5 rounded-xl text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    {{-- Main Details Grid --}}
                    <div class="space-y-4 text-xs font-bold font-sans">
                        {{-- Status & Time Row --}}
                        <div class="grid grid-cols-2 gap-3 p-4 bg-gray-50/80 dark:bg-gray-900/60 rounded-2xl border border-gray-100 dark:border-gray-700/60">
                            <div>
                                <span class="text-[11px] text-gray-400 block mb-1.5 font-medium font-sans">وضعیت فعلی</span>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-black border font-sans {{ $detailsAppointment['status_badge'] }}"
                                      @if(!empty($detailsAppointment['status_color']))
                                          style="background-color: {{ $detailsAppointment['status_color'] }}18; color: {{ $detailsAppointment['status_color'] }}; border-color: {{ $detailsAppointment['status_color'] }}40;"
                                      @endif
                                >
                                    <span class="w-2 h-2 rounded-full shrink-0"
                                          @if(!empty($detailsAppointment['status_color']))
                                              style="background-color: {{ $detailsAppointment['status_color'] }};"
                                          @else
                                              class="bg-current"
                                          @endif
                                    ></span>
                                    <span>{{ $detailsAppointment['status_label'] }}</span>
                                </span>
                            </div>
                            <div>
                                <span class="text-[11px] text-gray-400 block mb-1.5 font-medium font-sans">ساعت نوبت</span>
                                <div class="flex items-center gap-1.5 text-sm font-black text-gray-900 dark:text-gray-100 font-sans">
                                    <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    {{ $detailsAppointment['start_time'] }} <span class="text-xs font-normal text-gray-400 font-sans">تا</span> {{ $detailsAppointment['end_time'] }}
                                </div>
                            </div>
                        </div>

                        {{-- Client & Provider & Service Grid (کاملاً داینامیک با تنظیمات لیبل) --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            {{-- Client Block --}}
                            <div class="p-3.5 bg-gray-50/80 dark:bg-gray-900/60 rounded-2xl border border-gray-100 dark:border-gray-700/60 flex flex-col justify-between gap-2">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <div class="p-2 rounded-xl bg-teal-50 dark:bg-teal-900/30 text-teal-600 dark:text-teal-400 shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"></path></svg>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <span class="text-[11px] font-medium text-gray-400 block mb-0.5 font-sans">{{ $mLabelClient }}</span>
                                        <span class="text-xs font-black text-gray-900 dark:text-gray-100 block truncate font-sans">{{ $detailsAppointment['client_name'] }}</span>
                                    </div>
                                </div>
                                <div class="space-y-1 pt-1.5 border-t border-gray-150 dark:border-gray-700/50">
                                    @if(!empty($detailsAppointment['client_phone']) && $detailsAppointment['client_phone'] !== '—')
                                        <span class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 block dir-ltr text-right font-sans">{{ $detailsAppointment['client_phone'] }}</span>
                                    @endif
                                    @if(!empty($detailsAppointment['client_national_code']) && $detailsAppointment['client_national_code'] !== '—')
                                        <span class="text-[10px] text-gray-400 block font-sans">کد ملی: {{ $detailsAppointment['client_national_code'] }}</span>
                                    @endif
                                    @if(!empty($detailsAppointment['client_case_number']))
                                        <span class="text-[10px] font-bold text-teal-700 dark:text-teal-300 bg-teal-50 dark:bg-teal-950/40 px-1.5 py-0.5 rounded border border-teal-200 dark:border-teal-800/50 inline-block font-sans">
                                            پرونده: {{ $detailsAppointment['client_case_number'] }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Provider Block --}}
                            <div class="p-3.5 bg-gray-50/80 dark:bg-gray-900/60 rounded-2xl border border-gray-100 dark:border-gray-700/60 flex flex-col justify-between gap-2">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <div class="p-2 rounded-xl bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"></path></svg>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <span class="text-[11px] font-medium text-gray-400 block mb-0.5 font-sans">{{ $mLabelProvider }}</span>
                                        <span class="text-xs font-black text-gray-900 dark:text-gray-100 block truncate font-sans">{{ $detailsAppointment['provider_name'] }}</span>
                                    </div>
                                </div>
                                <div class="pt-1.5 border-t border-gray-150 dark:border-gray-700/50">
                                    <span class="text-[10px] text-gray-400 block font-medium font-sans">مسئول ارائه‌دهنده</span>
                                </div>
                            </div>

                            {{-- Service Block --}}
                            <div class="p-3.5 bg-gray-50/80 dark:bg-gray-900/60 rounded-2xl border border-gray-100 dark:border-gray-700/60 flex flex-col justify-between gap-2">
                                <div class="flex items-start gap-2.5 min-w-0">
                                    <div class="p-2 rounded-xl bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 001.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 001.423 1.423l1.183.394-1.183.394a2.25 2.25 0 00-1.423 1.423z"></path></svg>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <span class="text-[11px] font-medium text-gray-400 block mb-0.5 font-sans">{{ $mLabelService }}</span>
                                        <span class="text-xs font-black text-indigo-600 dark:text-indigo-400 block truncate font-sans">{{ $detailsAppointment['service_name'] }}</span>
                                    </div>
                                </div>
                                <div class="pt-1.5 border-t border-gray-150 dark:border-gray-700/50">
                                    @if(!empty($detailsAppointment['service_duration']))
                                        <span class="inline-flex items-center gap-1 text-[10px] text-gray-500 dark:text-gray-400 font-sans tabular-nums">
                                            <svg class="w-3 h-3 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            <span>{{ $detailsAppointment['service_duration'] }} دقیقه</span>
                                        </span>
                                    @else
                                        <span class="text-[10px] text-gray-400 font-sans">سرویس تخصیص‌یافته</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Entry/Exit times --}}
                        @if ($detailsAppointment['entry_time'] || $detailsAppointment['exit_time'])
                            <div class="grid grid-cols-2 gap-3 p-3 bg-indigo-50/50 dark:bg-indigo-900/20 rounded-2xl border border-indigo-100 dark:border-indigo-900/40 text-center font-sans">
                                <div>
                                    <span class="text-gray-500 dark:text-gray-400 text-[11px] font-medium font-sans">زمان ورود:</span>
                                    <span class="text-gray-900 dark:text-gray-100 font-black mr-1.5 font-sans">{{ $detailsAppointment['entry_time'] ?? '—' }}</span>
                                </div>
                                <div>
                                    <span class="text-gray-500 dark:text-gray-400 text-[11px] font-medium font-sans">زمان خروج:</span>
                                    <span class="text-gray-900 dark:text-gray-100 font-black mr-1.5 font-sans">{{ $detailsAppointment['exit_time'] ?? '—' }}</span>
                                </div>
                            </div>
                        @endif

                        {{-- اطلاعات تکمیلی نوبت (فرم اختصاصی سرویس) --}}
                        @if(!empty($detailsAppointment['has_supplementary']) && !empty($detailsAppointment['supplementary_fields']))
                            <div class="p-4 bg-indigo-50/40 dark:bg-slate-900/50 rounded-2xl border border-indigo-100/80 dark:border-slate-700/70 space-y-3 font-sans">
                                <div class="flex items-center justify-between border-b border-indigo-100/60 dark:border-slate-800 pb-2">
                                    <div class="flex items-center gap-2 text-indigo-700 dark:text-indigo-300 font-bold text-xs font-sans">
                                        <svg class="w-4 h-4 text-indigo-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <span>اطلاعات تکمیلی نوبت ({{ $detailsAppointment['form_name'] ?? ('فرم ' . $mLabelService) }})</span>
                                    </div>
                                    <span class="text-[10px] text-slate-400 font-normal font-sans">{{ count($detailsAppointment['supplementary_fields']) }} فیلد</span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    @foreach($detailsAppointment['supplementary_fields'] as $sField)
                                        <div class="p-2.5 rounded-xl bg-white dark:bg-slate-800/90 border border-slate-200/70 dark:border-slate-700/60 shadow-2xs {{ $sField['is_tooth'] ? 'sm:col-span-2' : '' }}">
                                            <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 block mb-1 font-sans">
                                                {{ $sField['label'] }}:
                                            </span>
                                            @if($sField['is_tooth'] && !empty($sField['teeth']))
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    @foreach($sField['teeth'] as $toothNum)
                                                        <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-lg text-xs font-black bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/60 font-sans">
                                                            دندان #{{ $toothNum }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span class="text-xs font-bold text-slate-800 dark:text-slate-100 block font-sans break-words">
                                                    {{ $sField['value'] }}
                                                </span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Notes --}}
                        @if (!empty($detailsAppointment['notes']))
                            <div class="p-3.5 bg-gray-50/80 dark:bg-gray-900/60 rounded-2xl border border-gray-100 dark:border-gray-700/60 font-sans">
                                <span class="text-[11px] font-medium text-gray-400 block mb-1 font-sans">یادداشت / توضیحات</span>
                                <p class="text-gray-700 dark:text-gray-300 font-medium leading-relaxed font-sans">{{ $detailsAppointment['notes'] }}</p>
                            </div>
                        @endif

                        {{-- Cancel Reason --}}
                        @if (!empty($detailsAppointment['cancel_reason']))
                            <div class="p-3.5 bg-rose-50 dark:bg-rose-900/30 rounded-2xl border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 font-sans">
                                <span class="text-[11px] font-bold block mb-1 flex items-center gap-1 font-sans">
                                    <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    دلیل لغو نوبت:
                                </span>
                                <p class="font-medium text-xs font-sans">{{ $detailsAppointment['cancel_reason'] }}</p>
                            </div>
                        @endif
                    </div>

                    {{-- Modal Footer --}}
                    <div class="flex items-center justify-between gap-3 pt-4 border-t border-gray-100 dark:border-gray-700/70 font-sans flex-wrap">
                        <button wire:click="closeDetailsModal" class="px-4 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700/70 text-gray-700 dark:text-gray-200 text-xs font-bold hover:bg-gray-200 dark:hover:bg-gray-600 transition-all font-sans">
                            بستن
                        </button>
                        <div class="flex items-center gap-2 flex-wrap">
                            @if (!empty($detailsAppointment['client_url']))
                                <a href="{{ $detailsAppointment['client_url'] }}"
                                   target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-700/60 border border-slate-200 dark:border-slate-600 text-slate-700 dark:text-slate-200 text-xs font-bold hover:bg-slate-200 dark:hover:bg-slate-600 transition-all font-sans">
                                    <svg class="w-4 h-4 text-teal-600 dark:text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>پرونده {{ $mLabelClient }}</span>
                                </a>
                            @endif

                            @if ($detailsAppointment['status'] !== \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_ADMIN && $detailsAppointment['status'] !== \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_CLIENT)
                                <button wire:click="cancelAppointment({{ $detailsAppointment['id'] }})" class="px-3.5 py-2.5 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-bold hover:bg-rose-100 dark:hover:bg-rose-900/50 transition-all flex items-center gap-1 font-sans">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    لغو نوبت
                                </button>
                            @endif
                            <a href="{{ $detailsAppointment['show_url'] }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700 hover:shadow-lg hover:shadow-indigo-500/30 transition-all font-sans">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                مشاهده کامل و ویرایش
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ============================================================ --}}
    {{-- SMART WAITLIST DRAWER (کشوی هوشمند مدیریت و فیلتر صف انتظار) --}}
    {{-- ============================================================ --}}
    @if ($isQueueEnabled && $showWaitlistDrawer)
        <div class="fixed inset-0 z-50 overflow-hidden" aria-labelledby="waitlist-drawer-title" role="dialog" aria-modal="true">
            {{-- Backdrop with blur --}}
            <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity animate-in fade-in duration-200"
                 wire:click="closeWaitlistDrawer"></div>

            <div class="fixed inset-y-0 right-0 max-w-full flex pl-4 sm:pl-12">
                <div class="w-screen max-w-md sm:max-w-lg bg-white dark:bg-gray-800 shadow-2xl border-l border-gray-200 dark:border-gray-700 flex flex-col transform transition ease-in-out duration-300 animate-in slide-in-from-right relative z-10 overflow-hidden">
                    
                    {{-- Top Accent Gradient Bar --}}
                    <div class="h-1.5 w-full bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 shrink-0"></div>

                    {{-- Drawer Header --}}
                    <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between bg-white dark:bg-gray-800 shrink-0">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl bg-amber-50 dark:bg-amber-950/70 border border-amber-200 dark:border-amber-800/80 flex items-center justify-center text-amber-600 dark:text-amber-400 font-bold text-lg shrink-0 shadow-2xs">
                                <svg class="w-4 h-4 inline-block shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </div>
                            <div>
                                <h3 id="waitlist-drawer-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-gray-100 flex items-center gap-2">
                                    <span>دستیار هوشمند صف انتظار</span>
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/80 text-amber-800 dark:text-amber-200 text-[11px] font-black border border-amber-300 dark:border-amber-700">
                                        {{ $waitlistForDrawer->count() }} نفر
                                    </span>
                                </h3>
                                <p class="text-[11px] font-medium text-gray-500 dark:text-gray-400 mt-0.5">
                                    مشاهده، فیلتر و تخصیص مستقیم اسلات به مراجعین صف
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            @if(\Modules\Booking\Entities\BookingSetting::isQueueEnabled() && auth()->user()?->can('booking.queue.access'))
                            <a href="{{ route('user.booking.waitlist.index') }}" target="_blank"
                               class="px-3 py-1.5 rounded-xl bg-gray-100 dark:bg-gray-700/80 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-gray-600 text-xs font-bold transition shadow-2xs flex items-center gap-1"
                               title="ورود به صفحه مدیریت کامل صف">
                                <span>مدیریت صف</span>
                                <span class="text-xs">↗</span>
                            </a>
                            @endif
                            <button type="button" wire:click="closeWaitlistDrawer"
                                    class="p-2 rounded-xl bg-gray-100 dark:bg-gray-700/80 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/60 dark:hover:text-rose-300 text-gray-500 dark:text-gray-300 border border-gray-200 dark:border-gray-600 transition shadow-2xs cursor-pointer"
                                    title="بستن کشو">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                        </div>
                    </div>

                    {{-- Search & Filters Inside Drawer --}}
                    <div class="p-4 bg-gray-50/70 dark:bg-gray-800/80 border-b border-gray-200 dark:border-gray-700 space-y-3 shrink-0 shadow-2xs">
                        {{-- Search Input --}}
                        <div class="relative">
                            <div class="absolute inset-y-0 right-3 flex items-center pointer-events-none text-gray-400 dark:text-gray-500">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>
                            <input type="text"
                                   wire:model.live.debounce.300ms="drawerSearch"
                                   placeholder="جستجوی نام، تلفن، کدملی یا توضیحات مراجع..."
                                   class="w-full pr-9 pl-3 py-2 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-xs font-medium text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                        </div>

                        {{-- Service & Provider Filters --}}
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 dark:text-gray-400 mb-1">فیلتر {{ config('booking.labels.service', 'سرویس') }} صف</label>
                                <select wire:model.live="drawerFilterServiceId"
                                        class="w-full py-2 px-2.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-xs font-bold text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-amber-500">
                                    <option value="">همه {{ config('booking.labels.services', 'سرویس‌ها') }}</option>
                                    @foreach($services as $svc)
                                        <option value="{{ $svc->id }}">{{ $svc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-gray-500 dark:text-gray-400 mb-1">فیلتر {{ config('booking.labels.provider') }} صف</label>
                                <select wire:model.live="drawerFilterProviderId"
                                        class="w-full py-2 px-2.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-xs font-bold text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-amber-500">
                                    <option value="">همه {{ config('booking.labels.providers') }}</option>
                                    @foreach($filterProviders as $prv)
                                        <option value="{{ $prv->id }}">{{ $prv->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        @if ($drawerFilterServiceId || $drawerFilterProviderId || !empty($drawerSearch))
                            <div class="flex items-center justify-between pt-1">
                                <span class="text-[10px] text-amber-700 dark:text-amber-300 font-bold flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    <span>فیلترهای صف فعال است</span>
                                </span>
                                <button type="button" wire:click="resetDrawerFilters" class="inline-flex items-center gap-1 text-[10px] font-black text-rose-600 dark:text-rose-400 hover:underline cursor-pointer">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    <span>پاکسازی فیلترها</span>
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- Drawer Body: List of Waiting Clients --}}
                    <div class="flex-1 overflow-y-auto p-4 space-y-3.5 custom-scrollbar bg-gray-50/80 dark:bg-gray-900/80">
                        @forelse($waitlistForDrawer as $wItem)
                            @php
                                $statusColors = \Modules\Booking\Entities\BookingWaitlist::statusColors()[$wItem->status] ?? 'amber';
                                $isMatchingCalendarService = $selectedServiceId && $wItem->service_id == $selectedServiceId;
                                $isMatchingCalendarProvider = $selectedProviderId && $wItem->provider_user_id == $selectedProviderId;
                                $canViewClientDetails = auth()->user()?->can('clients.view');
                                $clientDisplayName = $canViewClientDetails ? ($wItem->client?->full_name ?? $wItem->client?->username ?? 'مشتری نامشخص') : 'مشتری #' . ($wItem->client_id ?? '—');
                                $clientDisplayPhone = $canViewClientDetails ? ($wItem->client?->phone ?? ($wItem->client?->national_code ?? '—')) : '—';
                                $canCreateAppt = auth()->user()?->canany(['booking.appointments.create', 'booking.appointments.manage']) || auth()->user()?->hasRole(['super-admin', 'admin']);
                            @endphp
                            <div class="bg-white dark:bg-gray-800 rounded-2xl border {{ ($isMatchingCalendarService && $isMatchingCalendarProvider) ? 'border-amber-400 dark:border-amber-500 ring-2 ring-amber-400/40 dark:ring-amber-500/30' : 'border-gray-200 dark:border-gray-700' }} p-4 shadow-sm hover:shadow-md transition-all space-y-3">
                                
                                {{-- Card Top Header: Rank, Client Info, Status --}}
                                <div class="flex items-start justify-between gap-2 border-b border-gray-100 dark:border-gray-700/80 pb-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        {{-- Position Badge --}}
                                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white font-black text-xs flex items-center justify-center shrink-0 shadow-sm">
                                            #{{ $wItem->global_queue_rank }}
                                        </div>
                                        <div class="min-w-0">
                                            <h4 class="text-xs sm:text-sm font-black text-gray-900 dark:text-gray-100 truncate">
                                                {{ $clientDisplayName }}
                                            </h4>
                                            <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 dir-ltr inline-block">
                                                {{ $clientDisplayPhone }}
                                            </span>
                                        </div>
                                    </div>

                                    {{-- Status Badge --}}
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-black bg-amber-50 dark:bg-amber-950/80 text-amber-800 dark:text-amber-200 border border-amber-200 dark:border-amber-800/80 shrink-0">
                                        {{ $wItem->status_label }}
                                    </span>
                                </div>

                                {{-- Details Grid --}}
                                <div class="grid grid-cols-2 gap-2.5 text-[11px] font-bold text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-900/60 p-3 rounded-xl border border-gray-100 dark:border-gray-700/60">
                                    <div>
                                        <span class="text-gray-400 dark:text-gray-500 block text-[10px]">{{ config('booking.labels.service', 'سرویس') }} مورد نیاز:</span>
                                        <span class="text-gray-900 dark:text-gray-100 font-extrabold truncate block">
                                            {{ $wItem->service?->name ?? 'صف عمومی' }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="text-gray-400 dark:text-gray-500 block text-[10px]">{{ config('booking.labels.provider') }} انتخابی:</span>
                                        <span class="text-gray-900 dark:text-gray-100 font-extrabold truncate block">
                                            {{ $wItem->provider?->name ?? 'هر ' . config('booking.labels.provider') . 'ی' }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="inline-flex items-center gap-1 text-gray-400 dark:text-gray-500 text-[10px]">
                                            <svg class="w-3 h-3 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            <span>مدت زمان خدمت:</span>
                                        </span>
                                        <span class="text-indigo-600 dark:text-indigo-400 font-black">
                                            {{ $wItem->duration_minutes ?: 30 }} دقیقه
                                        </span>
                                    </div>
                                    <div>
                                        <span class="text-gray-400 dark:text-gray-500 block text-[10px]">تاریخ ترجیحی:</span>
                                        <span class="text-gray-800 dark:text-gray-200 font-extrabold">
                                            @if ($wItem->preferred_date)
                                                {{ \Morilog\Jalali\Jalalian::fromCarbon(\Carbon\Carbon::parse($wItem->preferred_date))->format('Y/m/d') }}
                                            @else
                                                اولین فرصت
                                            @endif
                                        </span>
                                    </div>
                                </div>

                                {{-- Notes / Custom Form responses preview --}}
                                @if (!empty($wItem->notes))
                                    <div class="text-[11px] text-gray-700 dark:text-gray-300 bg-amber-50/80 dark:bg-amber-950/40 border border-amber-200/70 dark:border-amber-900/60 p-2.5 rounded-xl">
                                        <span class="font-bold text-amber-800 dark:text-amber-300">یادداشت:</span>
                                        <span>{{ \Illuminate\Support\Str::limit($wItem->notes, 90) }}</span>
                                    </div>
                                @endif

                                @if (!empty($wItem->appointment_form_response_json))
                                    <div class="flex items-center gap-1.5 text-[10px] font-black text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 px-2.5 py-1 rounded-lg">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        <span>دارای فرم اختصاصی و جزئیات بالینی تکمیل‌شده</span>
                                    </div>
                                @endif

                                {{-- Action Buttons --}}
                                <div class="grid {{ $canCreateAppt ? 'grid-cols-2' : 'grid-cols-1' }} gap-2.5 pt-1.5 border-t border-gray-100 dark:border-gray-700/80">
                                    {{-- Action 1: Filter Calendar & Sync Step --}}
                                    <button type="button"
                                            wire:click="applyWaitlistFilter({{ $wItem->id }})"
                                            class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/70 dark:hover:bg-indigo-900/90 text-indigo-700 dark:text-indigo-200 border border-indigo-200 dark:border-indigo-800 text-[11px] font-black transition-all active:scale-98 shadow-2xs cursor-pointer"
                                            title="تنظیم فیلتر تقویم، گام زمانی {{ $wItem->duration_minutes ?: 30 }} دقیقه‌ای و بستن کشو">
                                        <svg class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                                        <span>تنظیم فیلتر تقویم</span>
                                    </button>

                                    {{-- Action 2: Direct Book / Quick Modal --}}
                                    @if($canCreateAppt)
                                    <button type="button"
                                            wire:click="bookFromWaitlist({{ $wItem->id }})"
                                            class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-[11px] font-black transition-all shadow-xs active:scale-98 cursor-pointer"
                                            title="باز کردن مودال ثبت نوبت با تمام اطلاعات از پیش تکمیل‌شده">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                        <span>ثبت نوبت فوری</span>
                                    </button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-12 px-4 bg-white dark:bg-gray-800 rounded-3xl border border-dashed border-gray-300 dark:border-gray-700">
                                <div class="w-14 h-14 mx-auto rounded-3xl bg-amber-50 dark:bg-amber-950/50 text-amber-500 flex items-center justify-center text-2xl mb-3 shadow-inner">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                                <h4 class="text-xs sm:text-sm font-black text-gray-800 dark:text-gray-200">
                                    هیچ مراجعی در این بخش از صف یافت نشد
                                </h4>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 max-w-xs mx-auto">
                                    @if ($drawerFilterServiceId || $drawerFilterProviderId || !empty($drawerSearch))
                                        برای مشاهده مراجعین بیشتر، فیلترهای بالا را پاکسازی کنید.
                                    @else
                                        در حال حاضر مراجع فعالی در صف انتظار نوبت‌دهی وجود ندارد.
                                    @endif
                                </p>
                            </div>
                        @endforelse
                    </div>

                    {{-- Drawer Footer Note --}}
                    <div class="p-3.5 bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 flex items-center justify-between text-[11px] font-bold text-gray-600 dark:text-gray-300 shrink-0">
                        <span class="flex items-center gap-1 text-gray-600 dark:text-gray-300">
                            کلیک روی دکمه‌ها کشوی صف را می‌بندد تا تقویم یا فرم ثبت را ببینید.
                        </span>
                        @if(\Modules\Booking\Entities\BookingSetting::isQueueEnabled() && auth()->user()?->can('booking.queue.access'))
                        <a href="{{ route('user.booking.waitlist.index') }}" class="inline-flex items-center gap-1 text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 hover:underline font-black shrink-0">
                            <span>مدیریت صف</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

@inject('calendarService', 'App\Services\CalendarEventService')

@php
    $user = auth()->user();
    $todayCarbon = \Carbon\Carbon::now();
    $todayJalali = \Morilog\Jalali\Jalalian::now();

    $jYear  = $todayJalali->getYear();
    $jMonth = $todayJalali->getMonth();
    $jDay   = $todayJalali->getDay();
    $jMonthName = $todayJalali->format('%B');
    $jDayName   = $todayJalali->format('%A');

    $gMonthNameUpper = strtoupper($todayCarbon->format('F'));
    $gDayNameShort   = $todayCarbon->format('D');
    $gMonthNameShort = $todayCarbon->format('M');
    $gDay            = (int)$todayCarbon->format('d');
    $gYear           = $todayCarbon->format('Y');

    $daysInMonth = $todayJalali->getMonthDays();

    $firstDayJalali = new \Morilog\Jalali\Jalalian($jYear, $jMonth, 1);
    $lastDayJalali  = new \Morilog\Jalali\Jalalian($jYear, $jMonth, $daysInMonth);
    $firstDayCarbon = $firstDayJalali->toCarbon();
    $lastDayCarbon  = $lastDayJalali->toCarbon();
    $startDow       = ($firstDayCarbon->dayOfWeek + 1) % 7;

    $todayEvents = $user ? $calendarService->getEventsForDate($todayCarbon, $user, ['jalali_holidays']) : collect();
    $monthEvents = $user ? $calendarService->getEventsForRange($firstDayCarbon->copy()->startOfDay(), $lastDayCarbon->copy()->endOfDay(), $user, ['jalali_holidays']) : collect();
    $monthHolidaysByDay = $monthEvents->groupBy('day');

    $widgetDisplayMode = 'both';
    if (class_exists(\Modules\Settings\Entities\Setting::class) && \Illuminate\Support\Facades\Schema::hasTable('settings')) {
        $widgetDisplayMode = \Modules\Settings\Entities\Setting::where('key', 'widget_calendar_display_mode')->value('value') ?? 'both';
    }
@endphp

<div class="h-full flex flex-col justify-between select-none space-y-4">
    {{-- Header --}}
    <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-gray-100 dark:border-gray-800">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 border border-rose-100 dark:border-rose-800/50 shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </span>
            <div class="min-w-0">
                <h3 class="text-sm font-black text-gray-900 dark:text-white truncate">تقویم و مناسبت‌های روز</h3>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate">{{ $jDayName }}، {{ $jDay }} {{ $jMonthName }} {{ $jYear }}</p>
            </div>
        </div>

        <a href="{{ route('user.calendar') }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gray-50 dark:bg-gray-800 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-gray-700 dark:text-gray-200 hover:text-rose-600 dark:hover:text-rose-400 border border-gray-200/80 dark:border-gray-700 text-[11px] font-bold transition-colors whitespace-nowrap shrink-0">
            <span>تقویم کامل</span>
            <svg class="w-3.5 h-3.5 rtl:rotate-180 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
            </svg>
        </a>
    </div>

    {{-- Dual Cards --}}
    <div class="grid grid-cols-1 {{ $widgetDisplayMode === 'both' ? 'md:grid-cols-2' : '' }} gap-3">
        @if(in_array($widgetDisplayMode, ['both', 'counter_only']))
            {{-- Jalali Day Counter --}}
            <div class="bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white p-4 rounded-2xl border border-indigo-900/40 shadow-sm flex flex-col justify-between min-h-[200px]">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-black text-rose-400">{{ $jDayName }}</span>
                        <span class="text-xs font-bold text-gray-300">{{ $jMonthName }} {{ $jYear }}</span>
                    </div>
                    <div class="text-[11px] text-gray-400 mt-0.5 font-mono" dir="ltr">
                        {{ $gDayNameShort }} {{ $gDay }} {{ $gMonthNameShort }} {{ $gYear }}
                    </div>
                </div>

                <div class="text-center my-2">
                    <span class="text-6xl font-black tracking-tight text-white">
                        {{ $jDay }}
                    </span>
                </div>

                <div class="pt-2.5 border-t border-white/10 flex items-center justify-between text-xs font-bold text-gray-300">
                    <span>تاریخ امروز</span>
                    <span class="text-rose-400 font-extrabold">{{ $jDay }} {{ $jMonthName }} {{ $jYear }}</span>
                </div>
            </div>
        @endif

        @if(in_array($widgetDisplayMode, ['both', 'calendar_only']))
            {{-- Mini Month Grid --}}
            <div class="bg-gray-50/80 dark:bg-gray-800/40 border border-gray-200/80 dark:border-gray-800 p-4 rounded-2xl flex flex-col justify-between min-h-[200px]">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-black text-rose-600 dark:text-rose-400 tracking-wider uppercase font-mono">{{ $gMonthNameUpper }} {{ $gYear }}</span>
                    <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400">{{ $jYear }}</span>
                </div>

                <div class="grid grid-cols-7 text-center text-[10px] font-bold text-gray-500 dark:text-gray-400 mb-1">
                    <span>ش</span>
                    <span>ی</span>
                    <span>د</span>
                    <span>س</span>
                    <span>چ</span>
                    <span>پ</span>
                    <span class="text-rose-600 dark:text-rose-400">ج</span>
                </div>

                <div class="grid grid-cols-7 gap-1 text-center text-xs font-bold">
                    @for ($i = 0; $i < $startDow; $i++)
                        <span class="py-1 opacity-0">.</span>
                    @endfor

                    @for ($d = 1; $d <= $daysInMonth; $d++)
                        @php
                            $isToday = ($d == $jDay);
                            $dayEvents = $monthHolidaysByDay->get($d, collect());
                            $hasOfficialHoliday = $dayEvents->contains(fn($e) => !empty($e['is_holiday']));
                            $cDate = (new \Morilog\Jalali\Jalalian($jYear, $jMonth, $d))->toCarbon();
                            $gDayNum = $cDate->format('j');
                            $gFullText = $cDate->format('d M Y');
                        @endphp
                        <div class="flex flex-col items-center justify-center h-8 w-8 mx-auto rounded-xl transition-all text-[11px] relative
                            {{ $isToday ? 'bg-rose-500 text-white font-black shadow-xs ring-2 ring-rose-400/50' : ($hasOfficialHoliday ? 'text-rose-600 font-extrabold hover:bg-rose-100/70 dark:text-rose-400 dark:hover:bg-rose-950/40' : 'text-gray-700 hover:bg-gray-200/70 dark:text-gray-300 dark:hover:bg-gray-700') }}"
                             title="شمسی: {{ $d }} {{ $jMonthName }} {{ $jYear }} | میلادی: {{ $gFullText }}{{ $hasOfficialHoliday ? ' (تعطیل رسمی)' : '' }}">
                            <span class="leading-none font-bold">{{ $d }}</span>
                            <span class="text-[8px] opacity-70 leading-none mt-0.5 font-normal">{{ $gDayNum }}</span>
                            @if($hasOfficialHoliday && !$isToday)
                                <span class="w-1 h-1 rounded-full bg-rose-500 absolute bottom-0.5"></span>
                            @endif
                        </div>
                    @endfor
                </div>
            </div>
        @endif
    </div>

    {{-- Today Events --}}
    <div class="pt-3 border-t border-gray-100 dark:border-gray-800">
        <div class="flex items-center justify-between mb-2.5">
            <span class="text-xs font-extrabold text-gray-800 dark:text-gray-200 flex items-center gap-1.5">
                <svg class="w-4 h-4 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <span>مناسبت‌ها و تعطیلات امروز</span>
            </span>
            <x-ui.badge variant="rose" size="xs">{{ $todayEvents->count() }} مورد</x-ui.badge>
        </div>

        @if($todayEvents->isEmpty())
            <div class="py-3.5 text-center bg-gray-50/70 dark:bg-gray-800/40 border border-dashed border-gray-200 dark:border-gray-700 rounded-xl">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">هیچ مناسبت یا تعطیلی برای امروز ثبت نشده است.</p>
            </div>
        @else
            <div class="space-y-1.5 max-h-36 overflow-y-auto pr-1">
                @foreach($todayEvents->take(5) as $ev)
                    <a href="{{ route('user.calendar') }}"
                       class="group flex items-center justify-between gap-2 p-2.5 rounded-xl bg-gray-50/70 hover:bg-rose-50/60 border border-gray-200/70 dark:bg-gray-800/50 dark:hover:bg-rose-950/30 dark:border-gray-800 transition-colors">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2 h-2 rounded-full {{ !empty($ev['is_holiday']) ? 'bg-rose-500' : 'bg-emerald-500' }} shrink-0"></span>
                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200 truncate group-hover:text-rose-600 dark:group-hover:text-rose-400">
                                {{ $ev['title'] }}
                            </span>
                        </div>
                        <x-ui.badge :variant="!empty($ev['is_holiday']) ? 'rose' : 'emerald'" size="xs">
                            {{ !empty($ev['is_holiday']) ? 'تعطیل رسمی' : 'مناسبت' }}
                        </x-ui.badge>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>

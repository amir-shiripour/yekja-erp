@php use Illuminate\Pagination\AbstractPaginator;use Modules\Booking\Entities\BookingAvailabilityException;use Morilog\Jalali\Jalalian; @endphp
@extends('layouts.user')

@php
    $providerLabel = config('booking.labels.provider', 'ارائه‌دهنده');
    $providersLabel = config('booking.labels.providers', 'ارائه‌دهندگان');
    $title = 'روزهای خاص و استثناهای ' . $providerLabel . ': ' . $provider->name;

    $faNum = function ($str) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string) $str);
    };

    $globalExceptions = BookingAvailabilityException::query()
        ->where('scope_type', BookingAvailabilityException::SCOPE_GLOBAL)
        ->whereNull('scope_id')
        ->where('is_closed', true)
        ->get();

    $inputClass = 'w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3.5 text-xs sm:text-sm font-bold text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all';
    $labelClass = 'block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5';
@endphp

@section('title', $title)

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8">
        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs space-y-3 sm:space-y-4">

            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 border border-rose-100 dark:border-rose-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                            استثناهای {{ $providerLabel }}: {{ $provider->name }}
                        </h1>
                        <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">
                            @if($provider->email)
                                <span class="dir-ltr inline-block">{{ $provider->email }}</span> •
                            @endif
                            مدیریت روزهای تعطیل اختصاصی و تغییرات ساعت کاری
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0">
                    <a href="{{ route('user.booking.providers.availability.edit', $provider) }}"
                       title="برنامه هفتگی"
                       aria-label="برنامه هفتگی"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200/80 dark:border-sky-800/60 text-sky-700 dark:text-sky-300 hover:bg-sky-100 dark:hover:bg-sky-900/50 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="hidden sm:inline">برنامه هفتگی</span>
                    </a>

                    <a href="{{ route('user.booking.providers.index') }}"
                       title="لیست {{ $providersLabel }}"
                       aria-label="لیست {{ $providersLabel }}"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span class="hidden sm:inline">لیست {{ $providersLabel }}</span>
                    </a>
                </div>
            </div>
        </header>

        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز"
                        :dismissible="true">{{ session('success') }}</x-ui.alert>
        @endif

        @if($errors->any())
            <x-ui.alert variant="danger" title="خطا در ثبت اطلاعات" :dismissible="true">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <x-ui.alert variant="info" title="راهنمای ثبت استثناها">
            در این بخش می‌توانید روزهایی که این {{ $providerLabel }} استثنائاً تعطیل است یا ساعات کاری و استراحت متفاوتی
            دارد را روی تقویم یا از طریق فرم زیر تنظیم کنید.
        </x-ui.alert>

        @includeIf('partials.jalali-date-picker')

        @php
            $globalExceptions = BookingAvailabilityException::query()
                ->where('scope_type', BookingAvailabilityException::SCOPE_GLOBAL)
                ->whereNull('scope_id')
                ->where('is_closed', true)
                ->get();
        @endphp

        <x-booking::jalali-holiday-calendar
            scopeType="SERVICE_PROVIDER"
            :scopeId="$provider->id"
            :storeUrl="route('user.booking.providers.exceptions.store', $provider)"
            :batchUrl="route('user.booking.providers.exceptions.batch', $provider)"
            :exceptions="$exceptions"
            :globalExceptions="$globalExceptions"
        />

        <form method="POST"
              action="{{ route('user.booking.providers.exceptions.store', $provider) }}"
              x-data="providerExceptionForm(@js((string) old('is_closed', '0')))"
              class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-5 sm:p-6 space-y-5">
            @csrf

            <div class="flex items-center gap-2.5 pb-4 border-b border-gray-100 dark:border-gray-700/60">
                <span
                    class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">ثبت یا ویرایش استثنای
                        جدید</h2>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">اعمال محدودیت یا تغییر ساعت حضور در یک تاریخ
                        مشخص</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 items-start">
                <div>
                    <label class="{{ $labelClass }}">تاریخ (شمسی)</label>
                    <div class="relative">
                        <input type="text"
                               name="local_date"
                               class="{{ $inputClass }} text-left dir-ltr pl-10"
                               placeholder="مثلاً 1405/01/15"
                               data-jdp
                               value="{{ old('local_date') }}">
                        <span
                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                            <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </span>
                    </div>
                    @error('local_date')<p
                        class="text-xs font-semibold text-rose-600 dark:text-rose-400 mt-1.5">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="{{ $labelClass }}">وضعیت حضور در این روز</label>
                    <x-ui.segmented-button
                        name="is_closed"
                        model="isClosed"
                        size="default"
                        :full-width="true"
                        :options="['0' => 'باز (با تنظیم خاص)', '1' => 'تعطیل کامل']"
                    />
                    @error('is_closed')<p
                        class="text-xs font-semibold text-rose-600 dark:text-rose-400 mt-1.5">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="{{ $labelClass }}">ظرفیت روزانه (اختیاری)</label>
                    <input type="number"
                           name="override_capacity_per_day"
                           class="{{ $inputClass }} text-center dir-ltr"
                           min="0"
                           placeholder="مثلاً 10"
                           value="{{ old('override_capacity_per_day') }}">
                    @error('override_capacity_per_day')<p
                        class="text-xs font-semibold text-rose-600 dark:text-rose-400 mt-1.5">{{ $message }}</p>@enderror
                </div>
            </div>

            <div x-show="isClosed == '0'" x-cloak
                 class="pt-4 border-t border-gray-100 dark:border-gray-700/60 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs sm:text-sm font-black text-gray-800 dark:text-gray-100">ساعات کاری ویژه این
                            روز</h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">اگر بازه‌ای ثبت نشود، از برنامه
                            هفتگی {{ $providerLabel }} استفاده می‌شود.</p>
                    </div>
                    <button type="button"
                            @click="addWindow()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/60 text-xs font-bold hover:bg-indigo-100 dark:hover:bg-indigo-900/50 transition-colors cursor-pointer shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>افزودن بازه کاری</span>
                    </button>
                </div>

                <div class="space-y-2.5" x-show="workWindows.length > 0" x-cloak>
                    <template x-for="(w, index) in workWindows" :key="'w-'+index">
                        <div
                            class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center bg-gray-50/70 dark:bg-gray-900/40 p-3 rounded-xl border border-gray-200/70 dark:border-gray-700/60">
                            <input type="hidden" :name="`override_work_windows[${index}][start_local]`"
                                   :value="w.start_local">
                            <input type="hidden" :name="`override_work_windows[${index}][end_local]`"
                                   :value="w.end_local">

                            <div class="flex-1">
                                <x-ui.time-picker x-model="w.start_local" placeholder="شروع..."/>
                            </div>
                            <span class="text-xs font-bold text-gray-400 text-center">تا</span>
                            <div class="flex-1">
                                <x-ui.time-picker x-model="w.end_local" placeholder="پایان..."/>
                            </div>
                            <div class="shrink-0 flex items-center justify-end sm:justify-center">
                                <x-ui.delete-button size="sm" @confirmed="removeWindow(index)" title="حذف بازه کاری"/>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div x-show="isClosed == '0'" x-cloak
                 class="pt-4 border-t border-gray-100 dark:border-gray-700/60 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs sm:text-sm font-black text-gray-800 dark:text-gray-100">استراحت‌ها در این
                            روز</h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">مثال: ۱۲:۳۰ تا ۱۳:۰۰ (امکان ثبت چند
                            استراحت وجود دارد).</p>
                    </div>
                    <button type="button"
                            @click="addBreak()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200/70 dark:border-amber-800/60 text-xs font-bold hover:bg-amber-100 dark:hover:bg-amber-900/50 transition-colors cursor-pointer shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>افزودن استراحت</span>
                    </button>
                </div>

                <div class="space-y-2.5" x-show="breaks.length > 0" x-cloak>
                    <template x-for="(br, index) in breaks" :key="'b-'+index">
                        <div
                            class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center bg-gray-50/70 dark:bg-gray-900/40 p-3 rounded-xl border border-gray-200/70 dark:border-gray-700/60">
                            <input type="hidden" :name="`override_breaks[${index}][start_local]`"
                                   :value="br.start_local">
                            <input type="hidden" :name="`override_breaks[${index}][end_local]`" :value="br.end_local">

                            <div class="flex-1">
                                <x-ui.time-picker x-model="br.start_local" placeholder="شروع..."/>
                            </div>
                            <span class="text-xs font-bold text-gray-400 text-center">تا</span>
                            <div class="flex-1">
                                <x-ui.time-picker x-model="br.end_local" placeholder="پایان..."/>
                            </div>
                            <div class="shrink-0 flex items-center justify-end sm:justify-center">
                                <x-ui.delete-button size="sm" @confirmed="removeBreak(index)" title="حذف استراحت"/>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div
                class="pt-4 border-t border-gray-100 dark:border-gray-700/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <p class="text-[11px] text-gray-500 dark:text-gray-400">
                    اگر این روز تعطیل نباشد و همه فیلدها را خالی بگذارید، استثنا حذف و از برنامه عادی استفاده می‌شود.
                </p>
                <button type="submit"
                        class="h-10 inline-flex items-center justify-center gap-2 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-black shadow-xs shadow-indigo-600/20 transition-all active:scale-95 cursor-pointer shrink-0 whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>ذخیره استثنا</span>
                </button>
            </div>
        </form>

        <section
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
            <div
                class="px-5 py-4 border-b border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-3">
                <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                    استثناهای این {{ $providerLabel }}
                </h2>
                <x-ui.badge variant="indigo" size="xs">
                    {{ $faNum(method_exists($exceptions, 'total') ? $exceptions->total() : $exceptions->count()) }} مورد
                </x-ui.badge>
            </div>

            @if($exceptions->isEmpty())
                <div class="p-6">
                    <x-ui.empty-state
                        title="استثنایی ثبت نشده است"
                        description="هنوز هیچ روز خاص یا تعطیلی اختصاصی برای این {{ $providerLabel }} تعریف نشده است."
                    />
                </div>
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full whitespace-nowrap text-xs sm:text-sm text-right">
                        <thead
                            class="bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/60">
                        <tr>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">تاریخ</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">وضعیت</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">ساعات کاری</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">استراحت‌ها</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">ظرفیت روزانه</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 text-left">
                                عملیات
                            </th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                        @foreach($exceptions as $ex)
                            @php
                                $windows = is_array($ex->override_work_windows_json) ? $ex->override_work_windows_json : [];
                                $exBreaks = is_array($ex->override_breaks_json) ? $ex->override_breaks_json : [];
                                $displayDate = $ex->local_date;
                                try {
                                    if ($ex->local_date && class_exists(Jalalian::class)) {
                                        $displayDate = $faNum(Jalalian::fromDateTime(\Carbon\Carbon::parse($ex->local_date))->format('Y/m/d'));
                                    }
                                } catch (\Throwable) {
                                    $displayDate = $ex->local_date;
                                }
                            @endphp
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-900/30 transition-colors">
                                <td class="px-5 py-3.5 font-bold text-gray-900 dark:text-white tabular-nums">
                                    {{ $displayDate }}
                                </td>
                                <td class="px-5 py-3.5">
                                    @if($ex->is_closed)
                                        <x-ui.badge variant="rose" :dot="true" size="xs">تعطیل کامل</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="emerald" :dot="true" size="xs">باز با تنظیمات خاص
                                        </x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-gray-700 dark:text-gray-200 tabular-nums">
                                    @if(count($windows))
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($windows as $w)
                                                <x-ui.badge variant="sky"
                                                            size="xs">{{ $faNum(($w['start_local'] ?? '?') . ' تا ' . ($w['end_local'] ?? '?')) }}</x-ui.badge>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-gray-400 dark:text-gray-500">از برنامه عادی</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-gray-700 dark:text-gray-200 tabular-nums">
                                    @if(count($exBreaks))
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($exBreaks as $b)
                                                <x-ui.badge variant="amber"
                                                            size="xs">{{ $faNum(($b['start_local'] ?? '?') . ' تا ' . ($b['end_local'] ?? '?')) }}</x-ui.badge>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-gray-400 dark:text-gray-500">بدون استراحت خاص</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 font-bold text-gray-800 dark:text-gray-100 tabular-nums">
                                    {{ $ex->override_capacity_per_day !== null ? $faNum($ex->override_capacity_per_day) : '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-left">
                                    <div class="flex items-center justify-end">
                                        <form method="POST"
                                              action="{{ route('user.booking.providers.exceptions.destroy', [$provider, $ex]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.delete-button size="sm" title="حذف استثنا"/>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/50">
                    @foreach($exceptions as $ex)
                        @php
                            $windows = is_array($ex->override_work_windows_json) ? $ex->override_work_windows_json : [];
                            $exBreaks = is_array($ex->override_breaks_json) ? $ex->override_breaks_json : [];
                            $displayDate = $ex->local_date;
                            try {
                                if ($ex->local_date && class_exists(Jalalian::class)) {
                                    $displayDate = $faNum(Jalalian::fromDateTime(\Carbon\Carbon::parse($ex->local_date))->format('Y/m/d'));
                                }
                            } catch (\Throwable) {
                                $displayDate = $ex->local_date;
                            }
                        @endphp
                        <div class="p-4 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="text-sm font-black text-gray-900 dark:text-white tabular-nums">{{ $displayDate }}</span>
                                    @if($ex->is_closed)
                                        <x-ui.badge variant="rose" :dot="true" size="xs">تعطیل</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="emerald" :dot="true" size="xs">باز</x-ui.badge>
                                    @endif
                                </div>
                                <form method="POST"
                                      action="{{ route('user.booking.providers.exceptions.destroy', [$provider, $ex]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.delete-button size="sm" title="حذف استثنا"/>
                                </form>
                            </div>

                            <div
                                class="flex flex-wrap gap-1.5 text-[11px] text-gray-600 dark:text-gray-300 tabular-nums">
                                @if(count($windows))
                                    @foreach($windows as $w)
                                        <x-ui.badge variant="sky" size="xs">
                                            کار: {{ $faNum(($w['start_local'] ?? '?') . ' تا ' . ($w['end_local'] ?? '?')) }}</x-ui.badge>
                                    @endforeach
                                @endif
                                @if(count($exBreaks))
                                    @foreach($exBreaks as $b)
                                        <x-ui.badge variant="amber" size="xs">
                                            استراحت: {{ $faNum(($b['start_local'] ?? '?') . ' تا ' . ($b['end_local'] ?? '?')) }}</x-ui.badge>
                                    @endforeach
                                @endif
                                @if($ex->override_capacity_per_day !== null)
                                    <x-ui.badge variant="neutral" size="xs">
                                        ظرفیت: {{ $faNum($ex->override_capacity_per_day) }}</x-ui.badge>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($exceptions instanceof AbstractPaginator)
                    <x-ui.pagination :paginator="$exceptions" item-label="استثنا"/>
                @endif
            @endif
        </section>
    </div>

    <script>
        function providerExceptionForm(initialClosed) {
            return {
                isClosed: String(initialClosed ?? '0'),
                workWindows: [],
                breaks: [],
                addWindow() {
                    this.workWindows.push({start_local: '', end_local: ''});
                },
                removeWindow(i) {
                    this.workWindows.splice(i, 1);
                },
                addBreak() {
                    this.breaks.push({start_local: '', end_local: ''});
                },
                removeBreak(i) {
                    this.breaks.splice(i, 1);
                },
            };
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (window.jalaliDatepicker && typeof window.jalaliDatepicker.startWatch === 'function') {
                window.jalaliDatepicker.startWatch();
            }
        });
    </script>
@endsection

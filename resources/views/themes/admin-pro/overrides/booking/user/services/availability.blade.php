@extends('layouts.user')

@php
    $serviceLabel = config('booking.labels.service', 'سرویس');
    $servicesLabel = config('booking.labels.services', 'سرویس‌ها');
    $indexUrl = session('services_index_url', route('user.booking.services.index'));
    $title = 'برنامه زمانی ' . $serviceLabel . ': ' . $service->name;

    $faNum = function ($str) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string) $str);
    };

    $dayNames = [
        0 => 'شنبه',
        1 => 'یکشنبه',
        2 => 'دوشنبه',
        3 => 'سه‌شنبه',
        4 => 'چهارشنبه',
        5 => 'پنج‌شنبه',
        6 => 'جمعه',
    ];

    $inputClass = 'w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3 text-xs sm:text-sm font-bold text-gray-900 dark:text-white focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all text-center dir-ltr';
    $labelClass = 'block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5';
@endphp

@section('title', $title)

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8">

        {{-- مسیر راهنما و هدر --}}
        <header class="space-y-2.5 sm:space-y-3">

            <div class="flex flex-row items-center justify-between gap-2 sm:gap-4">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            برنامه زمانی {{ $serviceLabel }}: {{ $service->name }}
                        </h1>
                        <div class="flex items-center gap-2 mt-0.5 text-[11px] sm:text-xs text-gray-500 dark:text-gray-400">
                            <span>تنظیم ساعات کاری، ظرفیت و بازه‌های استراحت هفتگی</span>
                            @if($service->category)
                                <x-ui.badge variant="secondary" size="xs">{{ $service->category->name }}</x-ui.badge>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0">
                    <a href="{{ route('user.booking.services.exceptions.index', $service) }}"
                       title="روزهای خاص و استثناها"
                       aria-label="روزهای خاص و استثناها"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200/80 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-900/50 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span class="hidden sm:inline">روزهای خاص و استثناها</span>
                    </a>

                    <a href="{{ route('user.booking.services.edit', $service) }}"
                       title="ویرایش {{ $serviceLabel }}"
                       aria-label="ویرایش {{ $serviceLabel }}"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-200/80 dark:border-indigo-800/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        <span class="hidden sm:inline">ویرایش {{ $serviceLabel }}</span>
                    </a>

                    <a href="{{ $indexUrl }}"
                       title="بازگشت به لیست"
                       aria-label="بازگشت به لیست"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span class="hidden sm:inline">بازگشت</span>
                    </a>
                </div>
            </div>
        </header>

        {{-- هشدارها و راهنما --}}
        @if($errors->any())
            <x-ui.alert variant="danger" title="خطا در ثبت اطلاعات" :dismissible="true">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز" :dismissible="true">{{ session('success') }}</x-ui.alert>
        @endif

        <x-ui.alert variant="info" title="پیروی هوشمند از برنامه سراسری">
            در این بخش می‌توانید برنامه زمانی اختصاصی این {{ $serviceLabel }} را برای هر روز هفته تنظیم کنید. اگر برای یک روز هیچ مقداری ثبت نکنید، آن روز به صورت خودکار از
            <strong>برنامه زمانی سراسری (Global)</strong>
            پیروی می‌کند.
        </x-ui.alert>

        @includeIf('partials.jalali-date-picker')

        <form method="POST" action="{{ route('user.booking.services.availability.update', $service) }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 gap-5">
                @for($d = 0; $d <= 6; $d++)
                    @php
                        $r = $rules[$d] ?? null;
                        $isClosedValue = (string) old('rules.' . $d . '.is_closed', $r ? (($r->is_closed ?? false) ? '1' : '0') : '0');

                        $start = old('rules.' . $d . '.work_start_local', $r?->work_start_local);
                        $end = old('rules.' . $d . '.work_end_local', $r?->work_end_local);
                        $dur = old('rules.' . $d . '.slot_duration_minutes', $r?->slot_duration_minutes);
                        $capSlot = old('rules.' . $d . '.capacity_per_slot', $r?->capacity_per_slot);
                        $capDay = old('rules.' . $d . '.capacity_per_day', $r?->capacity_per_day);
                        $bufBefore = old('rules.' . $d . '.buffer_before_minutes', $r?->buffer_before_minutes);
                        $bufAfter = old('rules.' . $d . '.buffer_after_minutes', $r?->buffer_after_minutes);

                        $breaksArray = old('rules.' . $d . '.breaks');
                        if (is_null($breaksArray) && is_array($r?->breaks_json)) {
                            $breaksArray = $r->breaks_json;
                        }

                        $startValue = $start ? substr((string) $start, 0, 5) : null;
                        $endValue = $end ? substr((string) $end, 0, 5) : null;

                        if (is_array($breaksArray)) {
                            foreach ($breaksArray as $breakIndex => $breakItem) {
                                if (!is_array($breakItem)) {
                                    continue;
                                }
                                if (array_key_exists('start_local', $breakItem)) {
                                    $breaksArray[$breakIndex]['start_local'] = $breakItem['start_local']
                                        ? substr((string) $breakItem['start_local'], 0, 5)
                                        : null;
                                }
                                if (array_key_exists('end_local', $breakItem)) {
                                    $breaksArray[$breakIndex]['end_local'] = $breakItem['end_local']
                                        ? substr((string) $breakItem['end_local'], 0, 5)
                                        : null;
                                }
                            }
                        }
                    @endphp

                    <div x-data="availabilityDay(@js($breaksArray ?? []), @js($isClosedValue))"
                         class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs transition-all">

                        {{-- هدر کارت روز --}}
                        <div class="px-4 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/60 rounded-t-2xl flex flex-wrap items-center justify-between gap-3 bg-gray-50/60 dark:bg-gray-900/30">
                            <div class="flex items-center gap-3">
                                <span class="w-9 h-9 flex items-center justify-center rounded-xl font-black text-sm transition-colors"
                                      :class="isClosed == '1'
                                          ? 'bg-gray-200 text-gray-500 dark:bg-gray-700 dark:text-gray-400'
                                          : 'bg-indigo-100 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400 border border-indigo-200/60 dark:border-indigo-800/50'">
                                    {{ $faNum($d + 1) }}
                                </span>
                                <div>
                                    <h2 class="font-black text-gray-900 dark:text-white text-sm sm:text-base">{{ $dayNames[$d] ?? ('روز ' . $d) }}</h2>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">تنظیم ساعات کاری و استراحت</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5">
                                <input type="hidden" name="rules[{{ $d }}][weekday]" value="{{ $d }}">

                                <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border transition-colors"
                                      :class="isClosed == '0'
                                          ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'
                                          : 'bg-rose-50 text-rose-700 border-rose-200/80 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'">
                                    <span class="w-1.5 h-1.5 rounded-full" :class="isClosed == '0' ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                                    <span x-text="isClosed == '0' ? 'فعال' : 'تعطیل'"></span>
                                </span>

                                <x-ui.segmented-button
                                    name="rules[{{ $d }}][is_closed]"
                                    model="isClosed"
                                    size="xs"
                                    :options="['0' => 'باز (فعال)', '1' => 'تعطیل']"
                                />
                            </div>
                        </div>

                        {{-- محتوای کارت روز --}}
                        <div x-show="isClosed == '0'"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 -translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="p-4 sm:p-6 space-y-5">

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3.5 items-end">
                                <div>
                                    <x-ui.time-picker
                                        name="rules[{{ $d }}][work_start_local]"
                                        label="شروع کار"
                                        :value="$startValue"
                                        placeholder="۰۸:۰۰"
                                    />
                                </div>

                                <div>
                                    <x-ui.time-picker
                                        name="rules[{{ $d }}][work_end_local]"
                                        label="پایان کار"
                                        :value="$endValue"
                                        placeholder="۱۷:۰۰"
                                    />
                                </div>

                                <div>
                                    <label class="{{ $labelClass }}">مدت اسلات (دقیقه)</label>
                                    <input type="number"
                                           name="rules[{{ $d }}][slot_duration_minutes]"
                                           class="{{ $inputClass }}"
                                           min="5"
                                           step="5"
                                           placeholder="30"
                                           value="{{ $dur }}">
                                </div>

                                <div>
                                    <label class="{{ $labelClass }}">ظرفیت اسلات</label>
                                    <input type="number"
                                           name="rules[{{ $d }}][capacity_per_slot]"
                                           class="{{ $inputClass }}"
                                           min="1"
                                           placeholder="1"
                                           value="{{ $capSlot }}">
                                </div>

                                <div>
                                    <label class="{{ $labelClass }}">ظرفیت روز (اختیاری)</label>
                                    <input type="number"
                                           name="rules[{{ $d }}][capacity_per_day]"
                                           class="{{ $inputClass }}"
                                           min="0"
                                           placeholder="20"
                                           value="{{ $capDay }}">
                                </div>

                                <div>
                                    <label class="{{ $labelClass }}">بافر قبل (دقیقه)</label>
                                    <input type="number"
                                           name="rules[{{ $d }}][buffer_before_minutes]"
                                           class="{{ $inputClass }}"
                                           min="0"
                                           placeholder="0"
                                           value="{{ $bufBefore }}">
                                </div>

                                <div>
                                    <label class="{{ $labelClass }}">بافر بعد (دقیقه)</label>
                                    <input type="number"
                                           name="rules[{{ $d }}][buffer_after_minutes]"
                                           class="{{ $inputClass }}"
                                           min="0"
                                           placeholder="0"
                                           value="{{ $bufAfter }}">
                                </div>
                            </div>

                            {{-- بخش استراحت‌ها --}}
                            <div class="pt-4 border-t border-gray-100 dark:border-gray-700/60 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 text-xs font-bold text-gray-700 dark:text-gray-200">
                                        <span class="w-6 h-6 rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        </span>
                                        <span>زمان‌های استراحت (Break Times)</span>
                                    </div>

                                    <button type="button"
                                            @click="addBreak()"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/60 text-xs font-bold hover:bg-indigo-100 dark:hover:bg-indigo-900/50 transition-colors cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                        </svg>
                                        <span>افزودن استراحت</span>
                                    </button>
                                </div>

                                <div class="space-y-2.5" x-show="breaks.length > 0" x-cloak>
                                    <template x-for="(br, index) in breaks" :key="index">
                                        <div class="flex flex-col sm:flex-row sm:items-center gap-3 bg-gray-50/70 dark:bg-gray-900/40 p-3 rounded-xl border border-gray-200/70 dark:border-gray-700/60">
                                            <input type="hidden" :name="`rules[{{ $d }}][breaks][${index}][start_local]`" :value="br.start_local">
                                            <input type="hidden" :name="`rules[{{ $d }}][breaks][${index}][end_local]`" :value="br.end_local">

                                            <div class="flex-1 min-w-[140px]">
                                                <x-ui.time-picker x-model="br.start_local" placeholder="شروع..." />
                                            </div>

                                            <span class="text-xs font-bold text-gray-400 text-center">تا</span>

                                            <div class="flex-1 min-w-[140px]">
                                                <x-ui.time-picker x-model="br.end_local" placeholder="پایان..." />
                                            </div>

                                            <div class="shrink-0 flex items-center justify-end sm:justify-center">
                                                <x-ui.delete-button size="sm" @confirmed="removeBreak(index)" title="حذف بازه استراحت" />
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div x-show="breaks.length === 0"
                                     class="text-center py-4 text-xs font-medium text-gray-400 dark:text-gray-500 border border-dashed border-gray-200 dark:border-gray-700/70 rounded-xl bg-gray-50/40 dark:bg-gray-900/20">
                                    هنوز زمان استراحتی برای این روز تعریف نشده است.
                                </div>
                            </div>
                        </div>
                    </div>
                @endfor
            </div>

            <x-ui.submit-bar
                submit-label="ذخیره برنامه زمانی"
                :cancel-href="$indexUrl"
            />
        </form>
    </div>

    <script>
        function availabilityDay(initialBreaks, initialClosed) {
            return {
                isClosed: String(initialClosed ?? '0'),
                breaks: Array.isArray(initialBreaks) ? initialBreaks.map(b => ({
                    start_local: b.start_local || '',
                    end_local: b.end_local || '',
                })) : [],

                addBreak() {
                    this.breaks.push({ start_local: '', end_local: '' });
                    this.$nextTick(() => {
                        if (window.jalaliDatepicker) {
                            jalaliDatepicker.startWatch({ selector: '[data-jdp-only-time]', hasSecond: false });
                        }
                    });
                },

                removeBreak(index) {
                    this.breaks.splice(index, 1);
                },
            };
        }
    </script>
@endsection

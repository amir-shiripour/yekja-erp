@php
    $dayNames = [
        0 => 'شنبه', 1 => 'یکشنبه', 2 => 'دوشنبه',
        3 => 'سه‌شنبه', 4 => 'چهارشنبه', 5 => 'پنج‌شنبه', 6 => 'جمعه',
    ];
@endphp

<div class="space-y-6">
    <x-ui.alert variant="info" title="برنامه زمانی هفتگی پایه سیستم">
        این برنامه به عنوان الگوی سراسری روزهای کاری و ساعات استراحت استفاده می‌شود؛ مگر اینکه برای {{ $providerLabel }}
        یا {{ $serviceLabel }} خاصی برنامه اختصاصی ثبت شده باشد.
    </x-ui.alert>

    <div class="grid grid-cols-1 gap-5">
        @for($d = 0; $d <= 6; $d++)
            @php
                $r = $rules[$d] ?? null;
                $isClosed = (bool) old("rules.$d.is_closed", $r ? ($r->is_closed ?? false) : false);
                $startLocal = old("rules.$d.work_start_local", $r?->work_start_local ?? '09:00');
                $endLocal = old("rules.$d.work_end_local", $r?->work_end_local ?? '17:00');
                $dur = old("rules.$d.slot_duration_minutes", $r?->slot_duration_minutes);
                $capSlot = old("rules.$d.capacity_per_slot", $r?->capacity_per_slot);
                $capDay = old("rules.$d.capacity_per_day", $r?->capacity_per_day);
                $bufBefore = old("rules.$d.buffer_before_minutes", $r?->buffer_before_minutes);
                $bufAfter = old("rules.$d.buffer_after_minutes", $r?->buffer_after_minutes);
                $rawBreaks = old("rules.$d.breaks", $r?->breaks ?? []);
                $normalizedBreaks = [];
                if (is_array($rawBreaks)) {
                    foreach ($rawBreaks as $idx => $brk) {
                        $normalizedBreaks[] = [
                            '_id'         => 'brk_' . $d . '_' . $idx . '_' . substr(md5((string) json_encode($brk)), 0, 6),
                            'start_local' => (string) ($brk['start_local'] ?? ''),
                            'end_local'   => (string) ($brk['end_local'] ?? ''),
                        ];
                    }
                }
            @endphp

            <div x-data="{
                     closed: {{ $isClosed ? 'true' : 'false' }},
                     breaks: @js($normalizedBreaks),
                     addBreak() {
                         this.breaks.push({
                             _id: 'brk_' + Date.now() + '_' + Math.floor(Math.random() * 1000),
                             start_local: '13:00',
                             end_local: '14:00'
                         });
                     },
                     removeBreak(index) {
                         this.breaks.splice(index, 1);
                     }
                 }">
                <x-ui.accordion-card
                    :title="$dayNames[$d]"
                    :open="$d === 0 && !$isClosed"
                    :variant="$isClosed ? 'rose' : 'indigo'"
                    bodyClass="p-4 sm:p-6 space-y-6">
                    <x-slot:icon>
                        <span class="font-black text-sm tabular-nums">{{ $faNum($d + 1) }}</span>
                    </x-slot:icon>
                    <x-slot:badge>
                        <x-ui.badge x-show="!closed" variant="emerald" size="sm">روز کاری</x-ui.badge>
                        <x-ui.badge x-show="closed" x-cloak variant="rose" size="sm">تعطیل</x-ui.badge>
                    </x-slot:badge>
                    <x-slot:actions>
                        <span class="hidden sm:inline text-xs font-bold"
                              :class="closed ? 'text-rose-600 dark:text-rose-400' : 'text-gray-500 dark:text-gray-400'">
                            تعطیل کردن روز
                        </span>
                        <input type="hidden" name="rules[{{ $d }}][is_closed]" value="0">
                        <x-ui.toggle name="rules[{{ $d }}][is_closed]" value="1" x-model="closed" color="rose"/>
                    </x-slot:actions>

                    <div x-show="closed" x-cloak>
                        <x-ui.alert variant="warning" title="روز تعطیل">
                            این روز در برنامه هفتگی به عنوان تعطیل ثبت شده است. برای ویرایش ساعات کاری، تیک «تعطیل کردن
                            روز» را غیرفعال کنید.
                        </x-ui.alert>
                    </div>

                    {{-- بدنه تنظیمات روز --}}
                    <div x-show="!closed" x-transition class="space-y-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <x-ui.time-picker
                                name="rules[{{ $d }}][work_start_local]"
                                label="ساعت شروع کار"
                                :value="$startLocal"
                                placeholder="۰۹:۰۰"
                            />

                            <x-ui.time-picker
                                name="rules[{{ $d }}][work_end_local]"
                                label="ساعت پایان کار"
                                :value="$endLocal"
                                placeholder="۱۷:۰۰"
                            />

                            <div>
                                <label class="{{ $labelClass }}">مدت اسلات (دقیقه)</label>
                                <input type="number"
                                       name="rules[{{ $d }}][slot_duration_minutes]"
                                       min="5"
                                       class="{{ $inputClass }} text-center dir-ltr tabular-nums"
                                       value="{{ $dur }}"
                                       placeholder="پیش‌فرض">
                            </div>

                            <div>
                                <label class="{{ $labelClass }}">ظرفیت هر اسلات</label>
                                <input type="number"
                                       name="rules[{{ $d }}][capacity_per_slot]"
                                       min="1"
                                       class="{{ $inputClass }} text-center dir-ltr tabular-nums"
                                       value="{{ $capSlot }}"
                                       placeholder="پیش‌فرض">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="{{ $labelClass }}">ظرفیت کل روز</label>
                                <input type="number"
                                       name="rules[{{ $d }}][capacity_per_day]"
                                       min="1"
                                       class="{{ $inputClass }} text-center dir-ltr tabular-nums"
                                       value="{{ $capDay }}"
                                       placeholder="نامحدود / پیش‌فرض">
                            </div>

                            <div>
                                <label class="{{ $labelClass }}">استراحت قبل نوبت (دقیقه)</label>
                                <input type="number"
                                       name="rules[{{ $d }}][buffer_before_minutes]"
                                       min="0"
                                       class="{{ $inputClass }} text-center dir-ltr tabular-nums"
                                       value="{{ $bufBefore }}"
                                       placeholder="۰">
                            </div>

                            <div>
                                <label class="{{ $labelClass }}">استراحت بعد نوبت (دقیقه)</label>
                                <input type="number"
                                       name="rules[{{ $d }}][buffer_after_minutes]"
                                       min="0"
                                       class="{{ $inputClass }} text-center dir-ltr tabular-nums"
                                       value="{{ $bufAfter }}"
                                       placeholder="۰">
                            </div>
                        </div>

                        <div class="pt-4 border-t border-gray-100 dark:border-gray-700/60 space-y-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5">
                                    <h4 class="text-xs font-black text-gray-800 dark:text-gray-100">بازه‌های استراحت و
                                        تنفس</h4>
                                    <x-ui.badge variant="neutral" size="sm"
                                                x-text="breaks.length + ' بازه'"></x-ui.badge>
                                </div>

                                <x-ui.action-button type="button" @click="addBreak()" variant="indigo" size="sm"
                                                    label="افزودن بازه">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                    </svg>
                                </x-ui.action-button>
                            </div>

                            <template x-if="breaks.length === 0">
                                <p class="text-xs text-gray-400 dark:text-gray-500 py-3 px-4 rounded-xl border border-dashed border-gray-200 dark:border-gray-700 text-center">
                                    بازه استراحتی برای این روز ثبت نشده است.
                                </p>
                            </template>

                            <div x-show="breaks.length > 0"
                                 class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                                <template x-for="(brk, bIdx) in breaks" :key="brk._id">
                                    <div
                                        class="p-3 rounded-2xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/80 dark:border-gray-700/60 shadow-2xs space-y-2">
                                        <input type="hidden"
                                               :name="'rules[{{ $d }}][breaks][' + bIdx + '][start_local]'"
                                               :value="brk.start_local">
                                        <input type="hidden" :name="'rules[{{ $d }}][breaks][' + bIdx + '][end_local]'"
                                               :value="brk.end_local">

                                        <div class="flex items-center justify-between gap-2">
                                        <span
                                            class="text-[11px] font-black text-indigo-600 dark:text-indigo-400 tabular-nums"
                                            x-text="'بازه استراحت #' + (bIdx + 1)"></span>
                                            <x-ui.delete-button size="sm" @confirmed="removeBreak(bIdx)"/>
                                        </div>

                                        <div class="grid grid-cols-2 gap-2">
                                            <x-ui.time-picker
                                                label="از ساعت"
                                                x-model="brk.start_local"
                                                placeholder="۰۰:۰۰"
                                                :clearable="false"
                                            />
                                            <x-ui.time-picker
                                                label="تا ساعت"
                                                x-model="brk.end_local"
                                                placeholder="۰۰:۰۰"
                                                :clearable="false"
                                            />
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </x-ui.accordion-card>
            </div>
        @endfor
    </div>
</div>

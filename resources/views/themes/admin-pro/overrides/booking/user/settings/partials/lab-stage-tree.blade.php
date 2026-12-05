@php
    $depth = $depth ?? 0;
    $maxDepth = $maxDepth ?? 3;
    $stagesExpr = $stagesExpr ?? 'category.stages';
    $depthStyles = [
        0 => 'border-gray-200/90 dark:border-gray-700 bg-white dark:bg-gray-800/90',
        1 => 'border-indigo-200/80 dark:border-indigo-500/30 bg-indigo-50/30 dark:bg-indigo-950/20',
        2 => 'border-sky-200/80 dark:border-sky-500/30 bg-sky-50/30 dark:bg-sky-950/20',
        3 => 'border-amber-200/80 dark:border-amber-500/30 bg-amber-50/30 dark:bg-amber-950/20',
    ];
    $cardTone = $depthStyles[$depth] ?? $depthStyles[0];

    $unitOptions = [
        'days'  => 'روز بعد',
        'hours' => 'ساعت بعد',
    ];
    $stageTypeOptions = [
        'standard'  => 'مرحله عادی',
        'selection' => 'انتخاب‌گر',
        'decision'  => 'تصمیم‌گیری (انشعاب)',
    ];
    $outcomeEffectOptions = [
        'finish' => 'اتمام کار (Finish)',
        'skip'   => 'عدم نیاز / رد کردن (Skip)',
    ];
    if ($depth < $maxDepth) {
        $outcomeEffectOptions['spawn_stages'] = 'باز شدن زیرمراحل';
    }
    $outcomeEffectOptions['loop_to_stage'] = 'حلقه به مرحله قبلی (Loop)';
@endphp

<div class="space-y-3"
     x-init="$nextTick(() => initStageSortable($el, () => ({{ $stagesExpr }} || [])))">
    <template x-for="(stage, sIndex) in ({{ $stagesExpr }} || [])" :key="stage.key || ('d{{ $depth }}_' + sIndex)">
        <div data-sortable-item
             class="rounded-2xl border {{ $cardTone }} p-3.5 sm:p-4 space-y-3 shadow-2xs transition-all hover:border-indigo-300 dark:hover:border-indigo-500/50">
            <div class="flex flex-col xl:flex-row xl:items-center gap-3">
                <div class="flex items-center gap-2 flex-1 min-w-0">
                    <span
                        class="stage-drag-handle cursor-grab active:cursor-grabbing p-1.5 rounded-lg text-gray-400 hover:text-indigo-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors shrink-0"
                        title="کشیدن برای مرتب‌سازی">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 8h16M4 16h16"/>
                        </svg>
                    </span>

                    <span
                        class="w-6 h-6 rounded-lg bg-indigo-50 dark:bg-indigo-500/20 text-indigo-700 dark:text-indigo-300 text-[11px] font-black flex items-center justify-center shrink-0 tabular-nums"
                        x-text="sIndex + 1"></span>

                    <input type="text" x-model="stage.title"
                           class="flex-1 min-w-0 h-9 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900 px-3 text-xs font-bold text-gray-900 dark:text-gray-100 focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-800 focus:ring-2 focus:ring-indigo-500/15 outline-hidden"
                           placeholder="عنوان مرحله..." required>
                </div>

                <div class="grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center gap-2 shrink-0">
                    <div class="col-span-2 sm:w-auto flex items-center gap-2">
                        <input type="number" x-model.number="stage.offset" min="0" max="365"
                               class="w-14 h-9 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900 px-2 text-xs font-bold text-center text-gray-900 dark:text-gray-100 focus:border-indigo-500 outline-hidden tabular-nums shrink-0"
                               title="فاصله زمانی" required>
                        <div class="flex-1 sm:w-auto min-w-[7rem]">
                            <x-ui.select
                                :options="$unitOptions"
                                x-model="stage.unit"
                                :searchable="false"
                                :clearable="false"
                                size="sm"
                            />
                        </div>
                    </div>

                    <div class="col-span-2 sm:w-auto xl:w-36 min-w-[9rem]">
                        <x-ui.select
                            :options="$stageTypeOptions"
                            x-model="stage.stage_type"
                            @change="onStageTypeChanged(stage)"
                            :searchable="false"
                            :clearable="false"
                            size="sm"
                        />
                    </div>

                    <label x-show="stage.stage_type !== 'decision'"
                           class="inline-flex items-center justify-center gap-1 cursor-pointer select-none h-9 px-3 rounded-xl border text-[11px] font-bold transition-colors"
                           :class="stage.is_optional ? 'bg-sky-50 border-sky-300 text-sky-700 dark:bg-sky-950/40 dark:border-sky-700/60 dark:text-sky-300' : 'bg-gray-50 border-gray-200 text-gray-600 dark:bg-gray-900 dark:border-gray-700 dark:text-gray-300'">
                        <input type="checkbox" x-model="stage.is_optional" class="sr-only">
                        <span x-text="stage.is_optional ? '✓ اختیاری' : 'اختیاری؟'"></span>
                    </label>

                    <label x-show="stage.stage_type !== 'decision'"
                           class="inline-flex items-center justify-center gap-1 cursor-pointer select-none h-9 px-3 rounded-xl border text-[11px] font-bold transition-colors"
                           :class="stage.is_receive ? 'bg-emerald-50 border-emerald-300 text-emerald-700 dark:bg-emerald-950/40 dark:border-emerald-700/60 dark:text-emerald-300' : 'bg-gray-50 border-gray-200 text-gray-600 dark:bg-gray-900 dark:border-gray-700 dark:text-gray-300'">
                        <input type="checkbox" x-model="stage.is_receive" class="sr-only">
                        <span x-text="stage.is_receive ? '✓ دریافت نهایی' : 'پایان کار؟'"></span>
                    </label>

                    <div class="col-span-2 sm:w-auto flex items-center justify-between sm:justify-start gap-2">
                        <button type="button"
                                x-show="stage.stage_type === 'selection' || stage.stage_type === 'decision'"
                                @click="toggleStageDetails(stage)"
                                class="inline-flex items-center justify-center gap-1.5 h-9 px-3 rounded-xl text-[11px] font-bold transition-colors cursor-pointer"
                                :class="isStageDetailsOpen(stage)
                                    ? 'bg-indigo-600 text-white'
                                    : (stage.stage_type === 'decision'
                                        ? 'bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-700/60'
                                        : 'bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30')">
                            <span x-text="getStageSummaryBadge(stage)"></span>
                            <svg class="w-3 h-3 transition-transform duration-150 shrink-0"
                                 :class="isStageDetailsOpen(stage) ? 'rotate-180' : ''" fill="none"
                                 stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div class="flex items-center gap-1 mr-auto xl:mr-0">
                            <x-ui.delete-button size="sm" @confirmed="removeStageFromList({{ $stagesExpr }}, sIndex)"/>
                        </div>
                    </div>
                </div>
            </div>

            <div x-show="stage.stage_type === 'selection' && isStageDetailsOpen(stage)" x-transition
                 class="p-3 sm:p-4 rounded-xl bg-gray-50/80 dark:bg-gray-900/60 border-r-2 border-indigo-500 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                        <span class="font-bold text-indigo-700 dark:text-indigo-300 shrink-0">منبع گزینه‌ها:</span>
                        <x-ui.segmented-button
                            model="stage.options_source"
                            :options="[
                                'custom'   => 'گزینه‌های دلخواه',
                                'partners' => 'لیست مراکز همکار / میلینگ',
                            ]"
                            size="xs"
                        />
                    </div>

                    <label
                        class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-gray-200/80 dark:border-gray-700/60 bg-white dark:bg-gray-800 cursor-pointer shrink-0">
                        <span
                            class="text-[11px] font-bold text-gray-700 dark:text-gray-300">تغییر خودکار مقصد سفارش</span>
                        <x-ui.toggle x-model="stage.sync_order_partner" size="sm" color="indigo"/>
                    </label>
                </div>

                <div x-show="stage.options_source === 'partners'"
                     class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-600 dark:text-gray-300 bg-white dark:bg-gray-800 px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700">
                    <span>مراکز فعال: <strong class="text-indigo-600 dark:text-indigo-400"
                                              x-text="(partners || []).map(p => p.name).join('، ') || 'مرکزی تعریف نشده'"></strong></span>
                    <button type="button" @click="labSubTab = 'partners'"
                            class="text-indigo-600 dark:text-indigo-400 font-bold hover:underline shrink-0 cursor-pointer">
                        مدیریت مراکز ←
                    </button>
                </div>

                <div x-show="stage.options_source !== 'partners'" class="space-y-2">
                    <div class="grid grid-cols-1 sm:flex sm:flex-wrap sm:items-center gap-2">
                        <template x-for="(opt, oIdx) in (stage.options || [])" :key="opt.key || oIdx">
                            <div
                                class="flex items-center justify-between gap-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-3 py-1.5">
                                <input type="text" x-model="opt.label" placeholder="عنوان گزینه"
                                       class="flex-1 sm:w-36 border-0 bg-transparent p-0 text-xs font-medium text-gray-900 dark:text-gray-100 focus:ring-0 outline-hidden min-w-0">
                                <x-ui.delete-button size="sm" @confirmed="stage.options.splice(oIdx, 1)"/>
                            </div>
                        </template>
                        <x-ui.action-button type="button" @click="addSelectionOption(stage)" variant="indigo" size="sm"
                                            label="+ گزینه جدید"/>
                    </div>
                </div>
            </div>

            <div x-show="stage.stage_type === 'decision' && isStageDetailsOpen(stage)" x-transition
                 class="p-3 sm:p-4 rounded-xl bg-gray-50/80 dark:bg-gray-900/60 border-r-2 border-amber-500 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span
                        class="text-[11px] font-bold text-amber-700 dark:text-amber-300">مسیرهای تصمیم‌گیری این مرحله:</span>
                    <x-ui.action-button type="button" @click="addDecisionOutcome(stage)" variant="amber" size="sm"
                                        label="+ افزودن مسیر"/>
                </div>

                <div class="space-y-2">
                    <template x-for="(outcome, outIdx) in (stage.outcomes || [])" :key="outcome.key || outIdx">
                        <div
                            class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-3 space-y-2">
                            <div class="grid grid-cols-12 gap-2 items-center">
                                <input type="text" x-model="outcome.label"
                                       placeholder="عنوان مسیر (مثلاً: تحویل نهایی یا اصلاحیه)"
                                       class="col-span-10 sm:col-span-5 sm:order-1 h-9 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 px-3 text-xs font-bold text-gray-900 dark:text-gray-100 outline-hidden min-w-0">

                                <div class="col-span-2 sm:col-span-2 sm:order-3 flex justify-end shrink-0">
                                    <x-ui.delete-button size="sm" @confirmed="stage.outcomes.splice(outIdx, 1)"/>
                                </div>

                                <div
                                    class="col-span-12 sm:col-span-5 sm:order-2 flex flex-col sm:flex-row sm:items-center gap-2">
                                    <div class="flex-1 min-w-0">
                                        <x-ui.select
                                            :options="$outcomeEffectOptions"
                                            x-model="outcome.effect"
                                            @change="onOutcomeEffectChanged(outcome)"
                                            :searchable="false"
                                            :clearable="false"
                                            size="sm"
                                        />
                                    </div>

                                    @if($depth < $maxDepth)
                                        <button type="button"
                                                x-show="outcome.effect === 'spawn_stages'"
                                                @click="toggleOutcomeDetails(outcome)"
                                                class="h-9 px-3 rounded-xl text-[11px] font-bold transition-colors shrink-0 cursor-pointer w-full sm:w-auto text-center"
                                                :class="isOutcomeDetailsOpen(outcome)
                                                    ? 'bg-indigo-600 text-white'
                                                    : 'bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30'">
                                            <span
                                                x-text="isOutcomeDetailsOpen(outcome) ? 'بستن زیرمراحل' : ('زیرمراحل (' + (outcome.stages ? outcome.stages.length : 0) + ')')"></span>
                                        </button>
                                    @endif
                                </div>
                            </div>

                            <div x-show="outcome.effect === 'loop_to_stage'"
                                 class="flex flex-col sm:flex-row sm:items-center gap-2 pr-2 border-r-2 border-indigo-400">
                                <span class="text-[11px] font-bold text-indigo-700 dark:text-indigo-300 shrink-0">مبدا حلقه:</span>
                                <select x-model="outcome.target_stage_key"
                                        class="w-full sm:flex-1 h-9 rounded-xl border border-indigo-200 dark:border-indigo-700 bg-gray-50 dark:bg-gray-900 px-3 text-xs text-gray-900 dark:text-gray-100">
                                    <option value="">انتخاب مرحله تصمیم‌گیری مبدا...</option>
                                    <template x-for="target in getLoopTargetCandidates(category, cIndex)"
                                              :key="target.key">
                                        <option :value="target.key" x-text="target.label"></option>
                                    </template>
                                </select>
                            </div>

                            @if($depth < $maxDepth)
                                <div x-show="outcome.effect === 'spawn_stages' && isOutcomeDetailsOpen(outcome)"
                                     x-transition
                                     class="pr-3 border-r-2 border-indigo-400/80 space-y-2.5 pt-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-bold text-indigo-700 dark:text-indigo-300"
                                              x-text="'مراحل مسیر «' + (outcome.label || 'جدید') + '»:'"></span>
                                        <x-ui.action-button type="button" @click="addChildStage(outcome)"
                                                            variant="emerald" size="sm" label="+ افزودن زیرمرحله"/>
                                    </div>

                                    @include('booking::user.settings.partials.lab-stage-tree', [
                                        'stagesExpr' => 'outcome.stages',
                                        'depth' => $depth + 1,
                                        'maxDepth' => $maxDepth,
                                    ])

                                    <div x-show="!outcome.stages || outcome.stages.length === 0"
                                         class="p-3 rounded-xl border border-dashed border-gray-300 dark:border-gray-700 text-center text-[11px] text-gray-400">
                                        هنوز زیرمرحله‌ای تعریف نشده است.
                                    </div>
                                </div>
                            @endif
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </template>
</div>

@props([
    'steps' => [],
    'model' => 'step',
    'maxUnlockedExpr' => null,
    'onStepClick' => null,
    'dynamic' => false,
    'stepsExpr' => 'stepLabels',
    'limit' => 4,
])

@php
    $normalizedSteps = collect($steps)
        ->take($limit)
        ->values()
        ->map(function ($item, $idx) {
            if (is_string($item)) {
                return [
                    'index' => $idx + 1,
                    'key' => (string) ($idx + 1),
                    'label' => $item,
                    'short' => $item,
                ];
            }

            return [
                'index' => $idx + 1,
                'key' => (string) ($item['key'] ?? ($idx + 1)),
                'label' => (string) ($item['label'] ?? ('مرحله ' . ($idx + 1))),
                'short' => (string) ($item['short'] ?? ($item['label'] ?? ('مرحله ' . ($idx + 1)))),
            ];
        })
        ->all();

    $faDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $enDigits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $maxExpr = $maxUnlockedExpr ?: '99';

    // Server-state mode: items carry their own `state` (done|current|skipped|locked|pending),
    // optional `sub`, `disabled` and `attributes` (e.g. ['wire:click' => 'openX']) instead of an Alpine model.
    $serverSteps = collect($steps)
        ->filter(fn ($item) => is_array($item) && isset($item['state']))
        ->take($limit)
        ->values()
        ->all();
@endphp

<nav aria-label="مراحل انجام کار" {{ $attributes->merge(['class' => 'w-full py-2 sm:py-3']) }}>
    @if($dynamic)
        <div class="max-w-4xl mx-auto flex items-start justify-between px-1 sm:px-4 overflow-x-auto pb-1" dir="rtl">
            <template x-for="(_st, _idx) in ({{ $stepsExpr }})" :key="_st.num">
                <div class="contents">
                    <button
                        type="button"
                        @click="{{ $onStepClick ? "{$onStepClick}(_st.num)" : "if (_st.num <= ({$maxExpr})) { {$model} = _st.num; }" }}"
                        :disabled="_st.num > ({{ $maxExpr }})"
                        class="group flex flex-col items-center shrink-0 focus:outline-none transition-opacity"
                        :class="_st.num <= ({{ $maxExpr }}) ? 'cursor-pointer' : 'cursor-not-allowed opacity-70'"
                    >
                        <div
                            class="w-8 h-8 sm:w-9 sm:h-9 rounded-full flex items-center justify-center text-xs sm:text-sm font-black transition-all duration-200 tabular-nums"
                            :class="{
                                'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-white': {{ $model }} > _st.num,
                                'border-2 border-emerald-500 text-emerald-600 bg-white dark:bg-transparent dark:text-emerald-400': {{ $model }} === _st.num,
                                'border border-gray-300 dark:border-gray-700 text-gray-400 dark:text-gray-500 bg-white dark:bg-gray-900/40': {{ $model }} < _st.num
                            }"
                        >
                            <svg x-show="{{ $model }} > _st.num" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                 stroke="currentColor" stroke-width="2.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span x-show="{{ $model }} <= _st.num"
                                  x-text="String(_st.num).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d])"></span>
                        </div>

                        <span
                            class="mt-2 text-[11px] sm:text-xs whitespace-nowrap transition-colors duration-200"
                            :class="{
                                'font-bold text-gray-800 dark:text-gray-200': {{ $model }} > _st.num,
                                'font-black text-gray-900 dark:text-white': {{ $model }} === _st.num,
                                'font-medium text-gray-400 dark:text-gray-500': {{ $model }} < _st.num
                            }"
                            x-text="_st.title"
                        ></span>
                    </button>

                    <div
                        x-show="_idx < ({{ $stepsExpr }}).length - 1"
                        class="flex-1 min-w-[16px] h-0.5 mt-4 mx-1.5 sm:mx-2 rounded-full transition-colors duration-200"
                        :class="{{ $model }} > _st.num ? 'bg-emerald-600 dark:bg-emerald-500' : 'bg-gray-200 dark:bg-gray-700'"
                        aria-hidden="true"
                    ></div>
                </div>
            </template>
        </div>
    @elseif(count($serverSteps))
        <div @class(['max-w-4xl mx-auto flex items-start justify-between px-1 sm:px-4', 'overflow-x-auto pb-1' => count($serverSteps) > 4]) dir="rtl">
            @foreach($serverSteps as $i => $st)
                @php
                    $state = $st['state'];
                    $stepFa = str_replace($enDigits, $faDigits, (string) ($i + 1));
                    $label = (string) ($st['label'] ?? ('مرحله ' . $stepFa));
                    $short = (string) ($st['short'] ?? $label);
                    $isDisabled = !empty($st['disabled']);
                    $circle = match ($state) {
                        'done' => 'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-white',
                        'current' => 'border-2 border-emerald-500 text-emerald-600 bg-white dark:bg-transparent dark:text-emerald-400',
                        'locked' => 'bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400',
                        'skipped' => 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400',
                        default => 'border border-gray-300 dark:border-gray-700 text-gray-400 dark:text-gray-500 bg-white dark:bg-gray-900/40',
                    };
                    $text = match ($state) {
                        'done' => 'font-bold text-gray-800 dark:text-gray-200',
                        'current' => 'font-black text-gray-900 dark:text-white',
                        'locked' => 'font-bold text-amber-700 dark:text-amber-400',
                        default => 'font-medium text-gray-400 dark:text-gray-500',
                    };
                    $btnAttrs = new \Illuminate\View\ComponentAttributeBag($st['attributes'] ?? []);
                @endphp

                <button
                    type="button"
                    @if($isDisabled) disabled @endif
                    @if($state === 'current') aria-current="step" @endif
                    {{ $btnAttrs->class(['group flex flex-col items-center shrink-0 min-w-0 focus:outline-none transition-opacity', 'cursor-not-allowed opacity-70' => $isDisabled, 'cursor-pointer' => !$isDisabled]) }}
                >
                    <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-full flex items-center justify-center text-xs sm:text-sm font-black transition-all duration-200 tabular-nums {{ $circle }}">
                        @if($state === 'done')
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        @elseif($state === 'locked')
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        @elseif($state === 'skipped')
                            <span class="text-[9px] leading-none">{{ $st['mark'] ?? 'رد شد' }}</span>
                        @else
                            <span>{{ $stepFa }}</span>
                        @endif
                    </div>

                    <span class="mt-2 text-xs sm:text-sm text-center transition-colors duration-200 {{ $text }}" title="{{ $label }}">
                        <span class="hidden sm:inline">{{ $label }}</span>
                        <span class="sm:hidden whitespace-nowrap">{{ $short }}</span>
                    </span>
                    @if(!empty($st['sub']))
                        <span class="hidden sm:block mt-0.5 text-[11px] text-center {{ $state === 'done' ? 'font-bold text-emerald-600 dark:text-emerald-400' : 'text-gray-400 dark:text-gray-500' }}">{{ $st['sub'] }}</span>
                    @endif
                </button>

                @if($i < count($serverSteps) - 1)
                    <div
                        @class(['flex-1 min-w-[16px] h-0.5 mt-4 mx-1.5 sm:mx-2 rounded-full transition-colors duration-200', 'bg-emerald-600 dark:bg-emerald-500' => $state === 'done', 'bg-gray-200 dark:bg-gray-700' => $state !== 'done'])
                        aria-hidden="true"
                    ></div>
                @endif
            @endforeach
        </div>
    @else
        <div class="max-w-2xl mx-auto flex items-start justify-between px-1 sm:px-4" dir="rtl">
            @foreach($normalizedSteps as $i => $st)
                @php
                    $stepNum = $st['index'];
                    $stepFa = str_replace($enDigits, $faDigits, (string) $stepNum);
                    $isLast = $i === count($normalizedSteps) - 1;
                    $clickAction = $onStepClick
                        ? "{$onStepClick}({$stepNum})"
                        : "if ({$stepNum} <= ({$maxExpr})) { {$model} = {$stepNum}; }";
                @endphp

                <button
                    type="button"
                    @click="{{ $clickAction }}"
                    :disabled="{{ $stepNum }} > ({{ $maxExpr }})"
                    class="group flex flex-col items-center shrink-0 focus:outline-none transition-opacity"
                    :class="{{ $stepNum }} <= ({{ $maxExpr }}) ? 'cursor-pointer' : 'cursor-not-allowed opacity-70'"
                >
                    <div
                        class="w-8 h-8 sm:w-9 sm:h-9 rounded-full flex items-center justify-center text-xs sm:text-sm font-black transition-all duration-200 tabular-nums"
                        :class="{
                        'bg-emerald-600 text-white dark:bg-emerald-500 dark:text-white': {{ $model }} > {{ $stepNum }},
                        'border-2 border-emerald-500 text-emerald-600 bg-white dark:bg-transparent dark:text-emerald-400': {{ $model }} === {{ $stepNum }},
                        'border border-gray-300 dark:border-gray-700 text-gray-400 dark:text-gray-500 bg-white dark:bg-gray-900/40': {{ $model }} < {{ $stepNum }}
                    }"
                    >
                        <svg x-show="{{ $model }} > {{ $stepNum }}" x-cloak class="w-4 h-4" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span x-show="{{ $model }} <= {{ $stepNum }}">{{ $stepFa }}</span>
                    </div>

                    <span
                        class="mt-2 text-xs sm:text-sm whitespace-nowrap transition-colors duration-200"
                        :class="{
                        'font-bold text-gray-800 dark:text-gray-200': {{ $model }} > {{ $stepNum }},
                        'font-black text-gray-900 dark:text-white': {{ $model }} === {{ $stepNum }},
                        'font-medium text-gray-400 dark:text-gray-500': {{ $model }} < {{ $stepNum }}
                    }"
                    >
                    <span class="hidden sm:inline">{{ $st['label'] }}</span>
                    <span class="sm:hidden">{{ $st['short'] }}</span>
                </span>
                </button>

                @if(!$isLast)
                    <div
                        class="flex-1 h-0.5 mt-4 mx-2 rounded-full transition-colors duration-200"
                        :class="{{ $model }} > {{ $stepNum }} ? 'bg-emerald-600 dark:bg-emerald-500' : 'bg-gray-200 dark:bg-gray-700'"
                        aria-hidden="true"
                    ></div>
                @endif
            @endforeach
        </div>
    @endif
</nav>

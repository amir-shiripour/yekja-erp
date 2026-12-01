@props([
    'tabs' => [],
    'activeVar' => 'activeTab',
    'selectFn' => null,
    'primaryCount' => 2,
    'moreLabel' => 'سایر بخش‌ها',
])

@php
    $normalizedTabs = [];
    foreach ($tabs as $t) {
        if (!is_array($t) || empty($t['key'])) {
            continue;
        }
        $normalizedTabs[] = [
            'key'   => (string) $t['key'],
            'label' => (string) ($t['label'] ?? $t['key']),
            'short' => (string) ($t['short'] ?? $t['label'] ?? $t['key']),
            'badge' => $t['badge'] ?? null,
            'icon'  => $t['icon'] ?? null,
        ];
    }

    $primaryTabs = array_slice($normalizedTabs, 0, max(1, (int) $primaryCount));
    $secondaryTabs = array_slice($normalizedTabs, max(1, (int) $primaryCount));

    $secondaryMeta = [];
    foreach ($secondaryTabs as $st) {
        $secondaryMeta[$st['key']] = [
            'label' => $st['label'],
            'short' => $st['short'],
            'badge' => $st['badge'] !== null ? (string) $st['badge'] : '',
        ];
    }

    $clickExpr = function (string $key) use ($selectFn, $activeVar): string {
        $safeKey = addslashes($key);
        return $selectFn ? "{$selectFn}('{$safeKey}')" : "{$activeVar} = '{$safeKey}'";
    };
@endphp

@if(!empty($normalizedTabs))
    {{-- Desktop Horizontal Tab Bar --}}
    <div role="tablist" aria-label="تب‌های پرونده"
         class="hidden md:flex items-center gap-1.5 p-2.5 sm:p-3 bg-gray-50/70 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/50 rounded-t-2xl flex-wrap">
        @foreach($normalizedTabs as $tab)
            <button type="button"
                    role="tab"
                    :aria-selected="{{ $activeVar }} === '{{ $tab['key'] }}' ? 'true' : 'false'"
                    @click="{{ $clickExpr($tab['key']) }}"
                    :class="{{ $activeVar }} === '{{ $tab['key'] }}' ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/25' : 'text-gray-600 dark:text-gray-300 hover:bg-white dark:hover:bg-gray-800'"
                    class="inline-flex items-center gap-1.5 px-3 xl:px-3.5 py-2 rounded-xl text-xs font-bold transition-all whitespace-nowrap shrink-0 cursor-pointer">
                @if(!empty($tab['icon']))
                    {!! $tab['icon'] !!}
                @endif
                <span>{{ $tab['label'] }}</span>
                @if($tab['badge'] !== null && $tab['badge'] !== '')
                    <span :class="{{ $activeVar }} === '{{ $tab['key'] }}' ? 'bg-white/20 text-white' : 'bg-gray-200/80 dark:bg-gray-700 text-gray-600 dark:text-gray-300'"
                          class="inline-flex items-center justify-center min-w-5 h-4.5 px-1.5 rounded-full text-[10px] font-black tabular-nums">
                        {{ $tab['badge'] }}
                    </span>
                @endif
            </button>
        @endforeach
    </div>

    {{-- Mobile Hybrid Segmented Pill + Dropdown (Matching Reseller Pricing Period Tabs) --}}
    <div class="md:hidden p-2.5 bg-gray-50/70 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/50 rounded-t-2xl"
         x-data="{
             moreTabsOpen: false,
             secondaryKeys: {{ json_encode(array_column($secondaryTabs, 'key')) }},
             secondaryMeta: {{ json_encode($secondaryMeta, JSON_UNESCAPED_UNICODE) }}
         }">
        <div role="tablist" aria-label="تب‌های پرونده"
             class="inline-flex items-center p-1 bg-gray-100 dark:bg-gray-800/80 border border-gray-200/80 dark:border-gray-700/60 rounded-2xl shadow-xs gap-1 w-full justify-center">
            @foreach($primaryTabs as $pTab)
                <button type="button"
                        role="tab"
                        :aria-selected="{{ $activeVar }} === '{{ $pTab['key'] }}' ? 'true' : 'false'"
                        @click="{{ $clickExpr($pTab['key']) }}; moreTabsOpen = false"
                        :class="{{ $activeVar }} === '{{ $pTab['key'] }}'
                            ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-300 shadow-sm font-black'
                            : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 font-bold'"
                        class="relative flex-1 px-2.5 py-2 rounded-xl text-xs transition-all flex items-center justify-center gap-1 cursor-pointer min-h-[40px] select-none min-w-0">
                    <span class="truncate">{{ $pTab['short'] }}</span>
                    @if($pTab['badge'] !== null && $pTab['badge'] !== '')
                        <span class="px-1.5 py-0.5 rounded-full text-[9px] font-black whitespace-nowrap shrink-0 tabular-nums"
                              :class="{{ $activeVar }} === '{{ $pTab['key'] }}'
                                  ? 'bg-indigo-600 text-white'
                                  : 'bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300'">
                            {{ $pTab['badge'] }}
                        </span>
                    @endif
                </button>
            @endforeach

            @if(!empty($secondaryTabs))
                <div class="relative flex-1 min-w-0" @click.outside="moreTabsOpen = false">
                    <button type="button"
                            @click="moreTabsOpen = !moreTabsOpen"
                            :class="secondaryKeys.includes({{ $activeVar }})
                                ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-300 shadow-sm font-black'
                                : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 font-bold'"
                            class="w-full relative px-2.5 py-2 rounded-xl text-xs transition-all flex items-center justify-center gap-1 cursor-pointer min-h-[40px] select-none">
                        <span class="truncate"
                              x-text="secondaryMeta[{{ $activeVar }}] ? secondaryMeta[{{ $activeVar }}].short : '{{ $moreLabel }}'">
                            {{ $moreLabel }}
                        </span>

                        <template x-if="secondaryMeta[{{ $activeVar }}] && secondaryMeta[{{ $activeVar }}].badge !== ''">
                            <span class="px-1.5 py-0.5 rounded-full text-[9px] font-black bg-indigo-600 text-white shadow-xs whitespace-nowrap shrink-0 tabular-nums"
                                  x-text="secondaryMeta[{{ $activeVar }}].badge"></span>
                        </template>

                        <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-200"
                             :class="moreTabsOpen ? 'rotate-180 text-indigo-600 dark:text-indigo-300' : 'text-gray-400'"
                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="moreTabsOpen"
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                         x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                         class="absolute end-0 top-full mt-2 w-56 rounded-2xl bg-white dark:bg-gray-800 border border-gray-200/90 dark:border-gray-700 shadow-xl p-1.5 z-40 space-y-0.5">
                        <div class="px-2.5 py-1.5 text-[10.5px] font-bold text-gray-400 border-b border-gray-100 dark:border-gray-700/60 mb-1">
                            انتخاب بخش:
                        </div>
                        @foreach($secondaryTabs as $sTab)
                            <button type="button"
                                    @click="{{ $clickExpr($sTab['key']) }}; moreTabsOpen = false"
                                    :class="{{ $activeVar }} === '{{ $sTab['key'] }}'
                                        ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold'
                                        : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700/50 font-medium'"
                                    class="w-full flex items-center justify-between px-2.5 py-2 rounded-xl text-xs transition-colors cursor-pointer text-right gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    @if(!empty($sTab['icon']))
                                        <span class="shrink-0 opacity-80">{!! $sTab['icon'] !!}</span>
                                    @endif
                                    <span class="truncate">{{ $sTab['label'] }}</span>
                                    @if($sTab['badge'] !== null && $sTab['badge'] !== '')
                                        <span class="px-1.5 py-0.5 rounded-full text-[9px] font-black bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 tabular-nums shrink-0">
                                            {{ $sTab['badge'] }}
                                        </span>
                                    @endif
                                </div>
                                <template x-if="{{ $activeVar }} === '{{ $sTab['key'] }}'">
                                    <svg class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400 shrink-0"
                                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </template>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
@endif

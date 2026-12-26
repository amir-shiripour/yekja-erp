@props([
    'paginator' => null,
    'itemLabel' => 'مورد ثبت‌شده',
    'fragment' => null,
    'perPageOptions' => [10, 15, 25, 50, 100],
    'compactWhenSinglePage' => true,
    'storageKey' => null,
    'scrollTarget' => null,
    'alpine' => false,
    'totalExpr' => '0',
    'pageVar' => 'currentPage',
    'perPageVar' => 'perPage',
    'totalPagesExpr' => '1',
    'alpinePerPageOptions' => [5, 10, 15, 25],
])

@php
    $faNum = function ($str) {
        $en = ['0','1','2','3','4','5','6','7','8','9'];
        $fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        return str_replace($en, $fa, (string) $str);
    };

    $fragClean = $fragment ? ltrim((string) $fragment, '#') : null;
    $fragSuffix = $fragClean ? '#' . $fragClean : '';
@endphp

@if($alpine)
    @php
        $alpineSizes = collect($alpinePerPageOptions)->map(fn ($v) => (int) $v)->filter(fn ($v) => $v > 0)->unique()->sort()->values();
        if ($alpineSizes->isEmpty()) {
            $alpineSizes = collect([5, 10, 15, 25]);
        }
        $minAlpineSize = (int) $alpineSizes->min();
    @endphp
    <div x-show="({{ $totalExpr }}) > 0"
         x-cloak
         x-data="{
             perPageOpen: false,
             jumpOpen: false,
             jumpInput: '',
             sizes: {{ json_encode($alpineSizes->all()) }},
             storageKey: @js($storageKey),
             scrollTarget: @js($scrollTarget),
             init() {
                 if (this.storageKey) {
                     try {
                         const saved = parseInt(localStorage.getItem(this.storageKey), 10);
                         if (saved && this.sizes.includes(saved)) {
                             {{ $perPageVar }} = saved;
                         }
                     } catch (e) {}
                 }
             },
             toFa(val) {
                 return String(val ?? '').replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
             },
             toEnDigits(val) {
                 return String(val ?? '')
                     .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
                     .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
             },
             isCompactSingle() {
                 return {{ $compactWhenSinglePage ? 'true' : 'false' }}
                     && ({{ $totalPagesExpr }}) <= 1
                     && ({{ $totalExpr }}) <= {{ $minAlpineSize }};
             },
             availableSizes() {
                 const total = Number({{ $totalExpr }}) || 0;
                 const cur = Number({{ $perPageVar }}) || {{ $minAlpineSize }};
                 const out = [];
                 let pushedCeiling = false;
                 for (const s of this.sizes) {
                     if (s < total) {
                         out.push(s);
                     } else if (!pushedCeiling) {
                         out.push(s);
                         pushedCeiling = true;
                     }
                 }
                 if (out.length === 0) out.push(this.sizes[0]);
                 if (!out.includes(cur)) out.push(cur);
                 return out.sort((a, b) => a - b);
             },
             setPerPage(size) {
                 {{ $perPageVar }} = size;
                 {{ $pageVar }} = 1;
                 this.perPageOpen = false;
                 if (this.storageKey) {
                     try { localStorage.setItem(this.storageKey, String(size)); } catch (e) {}
                 }
             },
             goTo(p) {
                 const maxP = Math.max(1, Number({{ $totalPagesExpr }}) || 1);
                 const nextP = Math.min(Math.max(1, parseInt(p, 10) || 1), maxP);
                 if (nextP === {{ $pageVar }}) return;
                 {{ $pageVar }} = nextP;
                 this.jumpOpen = false;
                 this.$nextTick(() => {
                     const el = this.scrollTarget ? document.querySelector(this.scrollTarget) : this.$el.closest('.rounded-2xl');
                     if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                 });
             },
             submitJump() {
                 const parsed = parseInt(this.toEnDigits(this.jumpInput).trim(), 10);
                 if (!isNaN(parsed)) {
                     this.goTo(parsed);
                     this.jumpInput = '';
                 }
             },
             windowPages() {
                 const cur = Number({{ $pageVar }}) || 1;
                 const last = Math.max(1, Number({{ $totalPagesExpr }}) || 1);
                 if (last <= 7) {
                     return Array.from({ length: last }, (_, i) => i + 1);
                 }
                 const pages = [1];
                 let start = Math.max(2, cur - 1);
                 let end = Math.min(last - 1, cur + 1);
                 if (start <= 3) {
                     start = 2;
                     end = Math.max(end, 4);
                 }
                 if (end >= last - 2) {
                     end = last - 1;
                     start = Math.min(start, last - 3);
                 }
                 if (start > 2) pages.push('...');
                 for (let i = start; i <= end; i++) pages.push(i);
                 if (end < last - 1) pages.push('...');
                 pages.push(last);
                 return pages;
             }
         }">

        {{-- Single-page Compact Summary --}}
        <div x-show="isCompactSingle()"
             class="flex items-center justify-between gap-2 px-4 py-3 border-t border-gray-100 dark:border-gray-700/60 bg-gray-50/40 dark:bg-gray-800/40 rounded-b-2xl text-xs text-gray-500 dark:text-gray-400">
            <div class="flex items-center gap-1.5 min-w-0 truncate">
                <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 shrink-0"></span>
                <span class="truncate">
                    نمایش همه
                    <span class="font-black text-indigo-600 dark:text-indigo-400 tabular-nums" x-text="toFa({{ $totalExpr }})"></span>
                    {{ $itemLabel }}
                </span>
            </div>
            <span class="text-[11px] font-bold text-gray-400 dark:text-gray-500 shrink-0">صفحه ۱ از ۱</span>
        </div>

        {{-- Full Pagination Bar --}}
        <div x-show="!isCompactSingle()"
             class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center justify-between gap-3 px-3.5 py-3 sm:px-5 sm:py-4 border-t border-gray-100 dark:border-gray-700/60 bg-gray-50/40 dark:bg-gray-800/40 rounded-b-2xl">

            {{-- Row 1 (Mobile locked left/right) & Info+PerPage (Desktop) --}}
            <div class="flex items-center justify-between sm:justify-start gap-2 sm:gap-3 w-full sm:w-auto text-xs text-gray-500 dark:text-gray-400">
                <div class="min-w-0 truncate">
                    <span class="hidden sm:inline">نمایش</span>
                    <span class="font-black text-gray-900 dark:text-white tabular-nums"
                          x-text="toFa((({{ $pageVar }} - 1) * {{ $perPageVar }}) + 1)"></span>
                    <span>تا</span>
                    <span class="font-black text-gray-900 dark:text-white tabular-nums"
                          x-text="toFa(Math.min({{ $pageVar }} * {{ $perPageVar }}, {{ $totalExpr }}))"></span>
                    <span class="sm:hidden">از</span>
                    <span class="hidden sm:inline">از مجموع</span>
                    <span class="font-black text-indigo-600 dark:text-indigo-400 tabular-nums"
                          x-text="toFa({{ $totalExpr }})"></span>
                    <span>{{ $itemLabel }}</span>
                </div>

                <span class="text-gray-300 dark:text-gray-600 hidden sm:inline">•</span>

                {{-- Custom Compact Per-Page Selector --}}
                <div class="relative shrink-0" @click.outside="perPageOpen = false">
                    <button type="button"
                            @click="perPageOpen = !perPageOpen"
                            aria-label="تعداد در هر صفحه"
                            class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-[11px] font-bold text-gray-700 dark:text-gray-200 hover:border-indigo-300 dark:hover:border-indigo-500/40 shadow-2xs transition-colors cursor-pointer whitespace-nowrap">
                        <span class="font-black text-indigo-600 dark:text-indigo-400 tabular-nums" x-text="toFa({{ $perPageVar }})"></span>
                        <span class="text-gray-400 dark:text-gray-500">/ صفحه</span>
                        <svg class="w-3 h-3 text-gray-400 transition-transform" :class="perPageOpen ? 'rotate-180 text-indigo-600' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="perPageOpen"
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         class="absolute end-0 bottom-full mb-1.5 w-28 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-lg p-1 z-40">
                        <template x-for="sz in availableSizes()" :key="'alp-sz-' + sz">
                            <button type="button"
                                    @click="setPerPage(sz)"
                                    :class="Number({{ $perPageVar }}) === sz
                                        ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-black'
                                        : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50 font-bold'"
                                    class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[11px] transition-colors cursor-pointer">
                                <span class="tabular-nums" x-text="toFa(sz) + ' مورد'"></span>
                                <svg x-show="Number({{ $perPageVar }}) === sz" class="w-3 h-3 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Desktop Navigation --}}
            <nav role="navigation"
                 aria-label="Pagination Navigation"
                 tabindex="0"
                 @keydown.arrow-right.prevent="goTo({{ $pageVar }} - 1)"
                 @keydown.arrow-left.prevent="goTo({{ $pageVar }} + 1)"
                 class="hidden sm:inline-flex flex-wrap items-center gap-1.5 outline-hidden">
                {{-- First Page (when last > 5) --}}
                <template x-if="({{ $totalPagesExpr }}) > 5">
                    <button type="button"
                            @click="goTo(1)"
                            :disabled="{{ $pageVar }} <= 1"
                            title="صفحه اول"
                            :class="{{ $pageVar }} <= 1 ? 'bg-gray-100 dark:bg-gray-800/50 text-gray-300 dark:text-gray-600 cursor-not-allowed' : 'bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-indigo-50 hover:text-indigo-600 cursor-pointer'"
                            class="inline-flex items-center justify-center w-8 h-8 rounded-xl transition-all shadow-2xs select-none">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M6 5l7 7-7 7"/>
                        </svg>
                    </button>
                </template>

                {{-- Previous --}}
                <button type="button"
                        @click="goTo({{ $pageVar }} - 1)"
                        :disabled="{{ $pageVar }} <= 1"
                        title="صفحه قبل"
                        :class="{{ $pageVar }} <= 1 ? 'bg-gray-100 dark:bg-gray-800/50 text-gray-300 dark:text-gray-600 cursor-not-allowed' : 'bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-indigo-50 hover:border-indigo-200 hover:text-indigo-600 cursor-pointer active:scale-95'"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-xl transition-all shadow-2xs select-none">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>

                {{-- Windowed Pages --}}
                <template x-for="(p, idx) in windowPages()" :key="'alp-p-' + idx + '-' + p">
                    <div class="contents">
                        <template x-if="p === '...'">
                            <span class="inline-flex items-center justify-center w-7 h-8 text-xs font-black text-gray-400 select-none">...</span>
                        </template>
                        <template x-if="p !== '...'">
                            <button type="button"
                                    @click="goTo(p)"
                                    :class="p === {{ $pageVar }}
                                        ? 'bg-gradient-to-r from-indigo-600 to-indigo-700 text-white font-black shadow-sm shadow-indigo-500/25'
                                        : 'bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 text-gray-700 dark:text-gray-300 font-bold hover:bg-indigo-50 hover:border-indigo-200 hover:text-indigo-600 dark:hover:bg-gray-700 cursor-pointer active:scale-95'"
                                    class="inline-flex items-center justify-center min-w-8 h-8 px-2 rounded-xl text-xs transition-all shadow-2xs select-none tabular-nums"
                                    x-text="toFa(p)"></button>
                        </template>
                    </div>
                </template>

                {{-- Next --}}
                <button type="button"
                        @click="goTo({{ $pageVar }} + 1)"
                        :disabled="{{ $pageVar }} >= ({{ $totalPagesExpr }})"
                        title="صفحه بعد"
                        :class="{{ $pageVar }} >= ({{ $totalPagesExpr }}) ? 'bg-gray-100 dark:bg-gray-800/50 text-gray-300 dark:text-gray-600 cursor-not-allowed' : 'bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-indigo-50 hover:border-indigo-200 hover:text-indigo-600 cursor-pointer active:scale-95'"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-xl transition-all shadow-2xs select-none">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>

                {{-- Last Page (when last > 5) --}}
                <template x-if="({{ $totalPagesExpr }}) > 5">
                    <button type="button"
                            @click="goTo({{ $totalPagesExpr }})"
                            :disabled="{{ $pageVar }} >= ({{ $totalPagesExpr }})"
                            title="صفحه آخر"
                            :class="{{ $pageVar }} >= ({{ $totalPagesExpr }}) ? 'bg-gray-100 dark:bg-gray-800/50 text-gray-300 dark:text-gray-600 cursor-not-allowed' : 'bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-indigo-50 hover:text-indigo-600 cursor-pointer'"
                            class="inline-flex items-center justify-center w-8 h-8 rounded-xl transition-all shadow-2xs select-none">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7M18 19l-7-7 7-7"/>
                        </svg>
                    </button>
                </template>

                {{-- Quick Jump Popover (when last > 7) --}}
                <template x-if="({{ $totalPagesExpr }}) > 7">
                    <div class="relative" @click.outside="jumpOpen = false">
                        <button type="button"
                                @click="jumpOpen = !jumpOpen; if (jumpOpen) $nextTick(() => $refs.alpJumpInput?.focus())"
                                title="برو به صفحه..."
                                class="inline-flex items-center gap-1 h-8 px-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 text-[11px] font-bold text-gray-600 dark:text-gray-300 hover:border-indigo-300 hover:text-indigo-600 transition-colors cursor-pointer">
                            <span>پرش</span>
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5m0 0l5-5m-5 5h12"/>
                            </svg>
                        </button>
                        <div x-show="jumpOpen"
                             x-cloak
                             class="absolute end-0 bottom-full mb-1.5 w-44 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-lg p-2.5 z-40 space-y-2">
                            <label class="block text-[10.5px] font-bold text-gray-500 dark:text-gray-400">شماره صفحه (تا <span x-text="toFa({{ $totalPagesExpr }})"></span>):</label>
                            <div class="flex items-center gap-1.5">
                                <input x-ref="alpJumpInput"
                                       type="text"
                                       inputmode="numeric"
                                       x-model="jumpInput"
                                       @keydown.enter.prevent="submitJump()"
                                       placeholder="مثلاً ۵"
                                       class="w-full h-8 px-2.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-xs font-bold text-gray-900 dark:text-white text-center outline-hidden focus:border-indigo-500">
                                <button type="button"
                                        @click="submitJump()"
                                        class="h-8 px-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold cursor-pointer shrink-0">برو</button>
                            </div>
                        </div>
                    </div>
                </template>
            </nav>

            {{-- Mobile Row 2: Compact Navigation --}}
            <div x-show="({{ $totalPagesExpr }}) > 1"
                 class="sm:hidden flex items-center justify-center gap-2 w-full pt-2 border-t border-gray-100 dark:border-gray-700/50">
                <button type="button"
                        @click="goTo({{ $pageVar }} - 1)"
                        :disabled="{{ $pageVar }} <= 1"
                        :class="{{ $pageVar }} <= 1 ? 'opacity-40 cursor-not-allowed' : 'hover:border-indigo-300 hover:text-indigo-600 cursor-pointer active:scale-95'"
                        class="inline-flex items-center gap-1 h-8 px-3 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-[11px] font-bold text-gray-700 dark:text-gray-200 shadow-2xs transition-all">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                    <span>قبلی</span>
                </button>

                <div class="relative flex-1 min-w-0" @click.outside="jumpOpen = false">
                    <button type="button"
                            @click="jumpOpen = !jumpOpen"
                            class="w-full inline-flex items-center justify-center gap-1 h-8 px-3 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200/70 dark:border-indigo-800/50 text-[11px] font-black text-indigo-700 dark:text-indigo-300 tabular-nums cursor-pointer">
                        <span>صفحه</span>
                        <span x-text="toFa({{ $pageVar }})"></span>
                        <span>از</span>
                        <span x-text="toFa({{ $totalPagesExpr }})"></span>
                        <svg class="w-3 h-3 opacity-70" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="jumpOpen"
                         x-cloak
                         class="absolute left-1/2 -translate-x-1/2 bottom-full mb-1.5 w-44 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-lg p-2.5 z-40 space-y-2">
                        <label class="block text-[10.5px] font-bold text-gray-500 dark:text-gray-400">برو به صفحه:</label>
                        <div class="flex items-center gap-1.5">
                            <input type="text"
                                   inputmode="numeric"
                                   x-model="jumpInput"
                                   @keydown.enter.prevent="submitJump()"
                                   placeholder="شماره صفحه"
                                   class="w-full h-8 px-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-xs font-bold text-gray-900 dark:text-white text-center outline-hidden focus:border-indigo-500">
                            <button type="button"
                                    @click="submitJump()"
                                    class="h-8 px-2.5 rounded-lg bg-indigo-600 text-white text-[11px] font-bold cursor-pointer shrink-0">برو</button>
                        </div>
                    </div>
                </div>

                <button type="button"
                        @click="goTo({{ $pageVar }} + 1)"
                        :disabled="{{ $pageVar }} >= ({{ $totalPagesExpr }})"
                        :class="{{ $pageVar }} >= ({{ $totalPagesExpr }}) ? 'opacity-40 cursor-not-allowed' : 'hover:border-indigo-300 hover:text-indigo-600 cursor-pointer active:scale-95'"
                        class="inline-flex items-center gap-1 h-8 px-3 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-[11px] font-bold text-gray-700 dark:text-gray-200 shadow-2xs transition-all">
                    <span>بعدی</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>
@elseif(isset($paginator) && $paginator instanceof \Illuminate\Pagination\AbstractPaginator && $paginator->total() > 0)
    @php
        $totalItems = (int) $paginator->total();
        $currentPerPage = (int) $paginator->perPage();
        $currentPage = (int) $paginator->currentPage();
        $lastPage = method_exists($paginator, 'lastPage') ? max(1, (int) $paginator->lastPage()) : ($paginator->hasMorePages() ? $currentPage + 1 : $currentPage);
        $pageName = $paginator->getPageName();

        $linksPaginator = $paginator->appends(request()->query());
        if ($fragClean) {
            $linksPaginator = $linksPaginator->fragment($fragClean);
        }

        // Smart perPageOptions filtering
        $rawOptions = collect($perPageOptions)->map(fn ($v) => (int) $v)->filter(fn ($v) => $v > 0)->unique()->sort()->values();
        $minPerPage = (int) ($rawOptions->min() ?? 10);

        $smartOptions = collect();
        $includedCeiling = false;
        foreach ($rawOptions as $opt) {
            if ($opt < $totalItems) {
                $smartOptions->push($opt);
            } elseif (!$includedCeiling) {
                $smartOptions->push($opt);
                $includedCeiling = true;
            }
        }
        if ($smartOptions->isEmpty() && $rawOptions->isNotEmpty()) {
            $smartOptions->push($rawOptions->first());
        }
        if ($currentPerPage > 0 && !$smartOptions->contains($currentPerPage)) {
            $smartOptions->push($currentPerPage);
            $smartOptions = $smartOptions->sort()->values();
        }

        $perPageUrls = [];
        foreach ($smartOptions as $sz) {
            $perPageUrls[(string) $sz] = request()->fullUrlWithQuery(['per_page' => $sz, $pageName => 1]) . $fragSuffix;
        }

        $isCompactSinglePage = $compactWhenSinglePage && !$paginator->hasPages() && $totalItems <= $minPerPage;

        // Windowed page links (1 ... 4 [5] 6 ... last)
        $windowPages = [];
        if ($lastPage <= 7) {
            $windowPages = range(1, $lastPage);
        } else {
            $windowPages[] = 1;
            $start = max(2, $currentPage - 1);
            $end = min($lastPage - 1, $currentPage + 1);
            if ($start <= 3) {
                $start = 2;
                $end = max($end, 4);
            }
            if ($end >= $lastPage - 2) {
                $end = $lastPage - 1;
                $start = min($start, $lastPage - 3);
            }
            if ($start > 2) {
                $windowPages[] = '...';
            }
            for ($p = $start; $p <= $end; $p++) {
                $windowPages[] = $p;
            }
            if ($end < $lastPage - 1) {
                $windowPages[] = '...';
            }
            $windowPages[] = $lastPage;
        }

        $jumpUrlTemplate = $linksPaginator->url(999999);
        $prevUrl = $paginator->onFirstPage() ? null : $linksPaginator->previousPageUrl();
        $nextUrl = $paginator->hasMorePages() ? $linksPaginator->nextPageUrl() : null;
        $firstUrl = $paginator->onFirstPage() ? null : $linksPaginator->url(1);
        $lastUrl = ($currentPage >= $lastPage) ? null : $linksPaginator->url($lastPage);
    @endphp

    @if($isCompactSinglePage)
        <div class="flex items-center justify-between gap-2 px-4 py-3 border-t border-gray-100 dark:border-gray-700/60 bg-gray-50/40 dark:bg-gray-800/40 rounded-b-2xl text-xs text-gray-500 dark:text-gray-400">
            <div class="flex items-center gap-1.5 min-w-0 truncate">
                <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 shrink-0"></span>
                <span class="truncate">
                    نمایش همه
                    <span class="font-black text-indigo-600 dark:text-indigo-400 tabular-nums">{{ $faNum($totalItems) }}</span>
                    {{ $itemLabel }}
                </span>
            </div>
            <span class="text-[11px] font-bold text-gray-400 dark:text-gray-500 shrink-0">صفحه ۱ از ۱</span>
        </div>
    @else
        <div x-data="{
                 perPageOpen: false,
                 jumpOpen: false,
                 jumpInput: '',
                 navigating: false,
                 perPageUrls: {{ json_encode($perPageUrls) }},
                 storageKey: @js($storageKey),
                 currentPerPage: {{ $currentPerPage }},
                 currentPage: {{ $currentPage }},
                 lastPage: {{ $lastPage }},
                 init() {
                     if (this.storageKey) {
                         try {
                             const params = new URLSearchParams(window.location.search);
                             const saved = localStorage.getItem(this.storageKey);
                             if (!params.has('per_page') && saved && saved !== String(this.currentPerPage) && this.perPageUrls[saved]) {
                                 window.location.replace(this.perPageUrls[saved]);
                             }
                         } catch (e) {}
                     }
                 },
                 toEnDigits(val) {
                     return String(val ?? '')
                         .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
                         .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
                 },
                 goToUrl(url) {
                     if (!url || this.navigating) return;
                     this.navigating = true;
                     window.location.href = url;
                 },
                 selectPerPage(sz) {
                     const url = this.perPageUrls[String(sz)];
                     if (!url) return;
                     if (this.storageKey) {
                         try { localStorage.setItem(this.storageKey, String(sz)); } catch (e) {}
                     }
                     this.perPageOpen = false;
                     this.goToUrl(url);
                 },
                 submitJump() {
                     const parsed = parseInt(this.toEnDigits(this.jumpInput).trim(), 10);
                     if (!isNaN(parsed)) {
                         const clamped = Math.min(Math.max(1, parsed), this.lastPage);
                         if (clamped !== this.currentPage) {
                             this.goToUrl(@js($jumpUrlTemplate).replace('999999', String(clamped)));
                         } else {
                             this.jumpOpen = false;
                         }
                     }
                 }
             }"
             :class="navigating ? 'opacity-75 pointer-events-none' : ''"
             class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center justify-between gap-3 px-3.5 py-3 sm:px-5 sm:py-4 border-t border-gray-100 dark:border-gray-700/60 bg-gray-50/40 dark:bg-gray-800/40 rounded-b-2xl transition-opacity">

            {{-- Row 1: Summary + Custom Per-Page Dropdown --}}
            <div class="flex items-center justify-between sm:justify-start gap-2 sm:gap-3 w-full sm:w-auto text-xs text-gray-500 dark:text-gray-400">
                <div class="min-w-0 truncate">
                    <span class="hidden sm:inline">نمایش</span>
                    <span class="font-black text-gray-900 dark:text-white tabular-nums">{{ $faNum($paginator->firstItem() ?? 0) }}</span>
                    <span>تا</span>
                    <span class="font-black text-gray-900 dark:text-white tabular-nums">{{ $faNum($paginator->lastItem() ?? 0) }}</span>
                    <span class="sm:hidden">از</span>
                    <span class="hidden sm:inline">از مجموع</span>
                    <span class="font-black text-indigo-600 dark:text-indigo-400 tabular-nums">{{ $faNum($totalItems) }}</span>
                    <span>{{ $itemLabel }}</span>
                </div>

                @if($smartOptions->count() > 1)
                    <span class="text-gray-300 dark:text-gray-600 hidden sm:inline">•</span>

                    <div class="relative shrink-0" @click.outside="perPageOpen = false">
                        <button type="button"
                                @click="perPageOpen = !perPageOpen"
                                aria-label="تعداد در هر صفحه"
                                class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-[11px] font-bold text-gray-700 dark:text-gray-200 hover:border-indigo-300 dark:hover:border-indigo-500/40 shadow-2xs transition-colors cursor-pointer whitespace-nowrap">
                            <span class="font-black text-indigo-600 dark:text-indigo-400 tabular-nums">{{ $faNum($currentPerPage) }}</span>
                            <span class="text-gray-400 dark:text-gray-500">/ صفحه</span>
                            <svg class="w-3 h-3 text-gray-400 transition-transform" :class="perPageOpen ? 'rotate-180 text-indigo-600' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="perPageOpen"
                             x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             class="absolute end-0 bottom-full mb-1.5 w-28 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-lg p-1 z-40">
                            @foreach($smartOptions as $sz)
                                <button type="button"
                                        @click="selectPerPage({{ $sz }})"
                                        class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[11px] transition-colors cursor-pointer {{ $currentPerPage === $sz ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-black' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50 font-bold' }}">
                                    <span class="tabular-nums">{{ $faNum($sz) }} مورد</span>
                                    @if($currentPerPage === $sz)
                                        <svg class="w-3 h-3 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Desktop Navigation (when multiple pages exist) --}}
            @if($paginator->hasPages())
                <nav role="navigation"
                     aria-label="Pagination Navigation"
                     tabindex="0"
                     @if($prevUrl) @keydown.arrow-right.prevent="goToUrl('{{ $prevUrl }}')" @endif
                     @if($nextUrl) @keydown.arrow-left.prevent="goToUrl('{{ $nextUrl }}')" @endif
                     class="hidden sm:inline-flex flex-wrap items-center gap-1.5 outline-hidden">
                    {{-- Loading Indicator --}}
                    <span x-show="navigating" x-cloak class="inline-flex items-center justify-center w-6 h-6 text-indigo-600 dark:text-indigo-400">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>

                    @if($lastPage > 5)
                        @if($firstUrl)
                            <a href="{{ $firstUrl }}"
                               @click.prevent="goToUrl('{{ $firstUrl }}')"
                               title="صفحه اول"
                               class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-indigo-50 hover:text-indigo-600 transition-all shadow-2xs active:scale-95">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M6 5l7 7-7 7"/>
                                </svg>
                            </a>
                        @else
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-gray-100 dark:bg-gray-800/50 text-gray-300 dark:text-gray-600 cursor-not-allowed select-none">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M6 5l7 7-7 7"/>
                                </svg>
                            </span>
                        @endif
                    @endif

                    @if($prevUrl)
                        <a href="{{ $prevUrl }}" rel="prev"
                           @click.prevent="goToUrl('{{ $prevUrl }}')"
                           title="صفحه قبل"
                           class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-indigo-50 dark:hover:bg-gray-700 hover:border-indigo-200 hover:text-indigo-600 transition-all shadow-2xs active:scale-95">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    @else
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-gray-100 dark:bg-gray-800/50 text-gray-300 dark:text-gray-600 cursor-not-allowed select-none">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                        </span>
                    @endif

                    @foreach($windowPages as $p)
                        @if($p === '...')
                            <span class="inline-flex items-center justify-center w-7 h-8 text-xs font-black text-gray-400 select-none">...</span>
                        @elseif((int) $p === $currentPage)
                            <span class="inline-flex items-center justify-center min-w-8 h-8 px-2 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 text-white font-black text-xs shadow-sm shadow-indigo-500/25 select-none tabular-nums">
                                {{ $faNum($p) }}
                            </span>
                        @else
                            @php $pageUrl = $linksPaginator->url((int) $p); @endphp
                            <a href="{{ $pageUrl }}"
                               @click.prevent="goToUrl('{{ $pageUrl }}')"
                               class="inline-flex items-center justify-center min-w-8 h-8 px-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 text-gray-700 dark:text-gray-300 font-bold text-xs hover:bg-indigo-50 hover:border-indigo-200 hover:text-indigo-600 dark:hover:bg-gray-700 transition-all shadow-2xs active:scale-95 tabular-nums">
                                {{ $faNum($p) }}
                            </a>
                        @endif
                    @endforeach

                    @if($nextUrl)
                        <a href="{{ $nextUrl }}" rel="next"
                           @click.prevent="goToUrl('{{ $nextUrl }}')"
                           title="صفحه بعد"
                           class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-indigo-50 dark:hover:bg-gray-700 hover:border-indigo-200 hover:text-indigo-600 transition-all shadow-2xs active:scale-95">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </a>
                    @else
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-gray-100 dark:bg-gray-800/50 text-gray-300 dark:text-gray-600 cursor-not-allowed select-none">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </span>
                    @endif

                    @if($lastPage > 5)
                        @if($lastUrl)
                            <a href="{{ $lastUrl }}"
                               @click.prevent="goToUrl('{{ $lastUrl }}')"
                               title="صفحه آخر"
                               class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-indigo-50 hover:text-indigo-600 transition-all shadow-2xs active:scale-95">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7M18 19l-7-7 7-7"/>
                                </svg>
                            </a>
                        @else
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-gray-100 dark:bg-gray-800/50 text-gray-300 dark:text-gray-600 cursor-not-allowed select-none">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7M18 19l-7-7 7-7"/>
                                </svg>
                            </span>
                        @endif
                    @endif

                    @if($lastPage > 7)
                        <div class="relative" @click.outside="jumpOpen = false">
                            <button type="button"
                                    @click="jumpOpen = !jumpOpen; if (jumpOpen) $nextTick(() => $refs.srvJumpInput?.focus())"
                                    title="برو به صفحه..."
                                    class="inline-flex items-center gap-1 h-8 px-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 text-[11px] font-bold text-gray-600 dark:text-gray-300 hover:border-indigo-300 hover:text-indigo-600 transition-colors cursor-pointer">
                                <span>پرش</span>
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5m0 0l5-5m-5 5h12"/>
                                </svg>
                            </button>
                            <div x-show="jumpOpen"
                                 x-cloak
                                 class="absolute end-0 bottom-full mb-1.5 w-44 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-lg p-2.5 z-40 space-y-2">
                                <label class="block text-[10.5px] font-bold text-gray-500 dark:text-gray-400">شماره صفحه (تا {{ $faNum($lastPage) }}):</label>
                                <div class="flex items-center gap-1.5">
                                    <input x-ref="srvJumpInput"
                                           type="text"
                                           inputmode="numeric"
                                           x-model="jumpInput"
                                           @keydown.enter.prevent="submitJump()"
                                           placeholder="مثلاً ۵"
                                           class="w-full h-8 px-2.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-xs font-bold text-gray-900 dark:text-white text-center outline-hidden focus:border-indigo-500">
                                    <button type="button"
                                            @click="submitJump()"
                                            class="h-8 px-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold cursor-pointer shrink-0">برو</button>
                                </div>
                            </div>
                        </div>
                    @endif
                </nav>

                {{-- Mobile Row 2: Compact Prev / Page Indicator + Quick-Jump / Next --}}
                <div class="sm:hidden flex items-center justify-center gap-2 w-full pt-2 border-t border-gray-100 dark:border-gray-700/50">
                    @if($prevUrl)
                        <a href="{{ $prevUrl }}"
                           @click.prevent="goToUrl('{{ $prevUrl }}')"
                           class="inline-flex items-center gap-1 h-8 px-3 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-[11px] font-bold text-gray-700 dark:text-gray-200 hover:border-indigo-300 hover:text-indigo-600 shadow-2xs transition-all active:scale-95">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                            <span>قبلی</span>
                        </a>
                    @else
                        <span class="inline-flex items-center gap-1 h-8 px-3 rounded-xl bg-gray-100 dark:bg-gray-800/50 border border-gray-200/50 dark:border-gray-700/40 text-[11px] font-bold text-gray-400 opacity-50 cursor-not-allowed select-none">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                            <span>قبلی</span>
                        </span>
                    @endif

                    <div class="relative flex-1 min-w-0" @click.outside="jumpOpen = false">
                        <button type="button"
                                @click="jumpOpen = !jumpOpen"
                                class="w-full inline-flex items-center justify-center gap-1 h-8 px-3 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200/70 dark:border-indigo-800/50 text-[11px] font-black text-indigo-700 dark:text-indigo-300 tabular-nums cursor-pointer">
                            <span>صفحه {{ $faNum($currentPage) }} از {{ $faNum($lastPage) }}</span>
                            <svg class="w-3 h-3 opacity-70" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="jumpOpen"
                             x-cloak
                             class="absolute left-1/2 -translate-x-1/2 bottom-full mb-1.5 w-44 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-lg p-2.5 z-40 space-y-2">
                            <label class="block text-[10.5px] font-bold text-gray-500 dark:text-gray-400">برو به صفحه (تا {{ $faNum($lastPage) }}):</label>
                            <div class="flex items-center gap-1.5">
                                <input type="text"
                                       inputmode="numeric"
                                       x-model="jumpInput"
                                       @keydown.enter.prevent="submitJump()"
                                       placeholder="مثلاً ۲"
                                       class="w-full h-8 px-2 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-xs font-bold text-gray-900 dark:text-white text-center outline-hidden focus:border-indigo-500">
                                <button type="button"
                                        @click="submitJump()"
                                        class="h-8 px-2.5 rounded-lg bg-indigo-600 text-white text-[11px] font-bold cursor-pointer shrink-0">برو</button>
                            </div>
                        </div>
                    </div>

                    @if($nextUrl)
                        <a href="{{ $nextUrl }}"
                           @click.prevent="goToUrl('{{ $nextUrl }}')"
                           class="inline-flex items-center gap-1 h-8 px-3 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-[11px] font-bold text-gray-700 dark:text-gray-200 hover:border-indigo-300 hover:text-indigo-600 shadow-2xs transition-all active:scale-95">
                            <span>بعدی</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </a>
                    @else
                        <span class="inline-flex items-center gap-1 h-8 px-3 rounded-xl bg-gray-100 dark:bg-gray-800/50 border border-gray-200/50 dark:border-gray-700/40 text-[11px] font-bold text-gray-400 opacity-50 cursor-not-allowed select-none">
                            <span>بعدی</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </span>
                    @endif
                </div>
            @endif
        </div>
    @endif
@endif

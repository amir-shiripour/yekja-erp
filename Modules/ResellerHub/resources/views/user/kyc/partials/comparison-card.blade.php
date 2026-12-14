@php
    $typeMeta = [
        'changed' => ['label' => 'تغییر کرده', 'variant' => 'amber'],
        'added'   => ['label' => 'جدید', 'variant' => 'emerald'],
        'removed' => ['label' => 'حذف شده', 'variant' => 'rose'],
        'same'    => ['label' => 'بدون تغییر', 'variant' => 'slate'],
    ];
    $summary = $comparison['summary'];
    $previous = $comparison['previous'];
@endphp

<section x-data="{ onlyChanges: true }"
         class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-6 space-y-4">
    <div class="flex items-center gap-3 pb-3 border-b border-gray-100 dark:border-gray-700/60 flex-wrap">
        <span
            class="flex items-center justify-center w-9 h-9 rounded-xl bg-violet-50 dark:bg-violet-950/60 text-violet-600 dark:text-violet-400 shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
            </svg>
        </span>
        <div class="min-w-0">
            <h2 class="text-sm font-black text-gray-900 dark:text-white">مقایسه با درخواست قبلی</h2>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">دقیقاً مشخص کنید کدام اطلاعات نسبت به ارسال
                پیشین تغییر کرده است.</p>
        </div>
        <div class="mr-auto flex items-center gap-2 flex-wrap">
            @if($summary['changed'] > 0)
                <x-ui.badge variant="amber">{{ $faNum($summary['changed']) }} تغییر کرده</x-ui.badge>
            @endif
            @if($summary['added'] > 0)
                <x-ui.badge variant="emerald">{{ $faNum($summary['added']) }} جدید</x-ui.badge>
            @endif
            @if($summary['removed'] > 0)
                <x-ui.badge variant="rose">{{ $faNum($summary['removed']) }} حذف شده</x-ui.badge>
            @endif
            @if($summary['documents'] > 0)
                <x-ui.badge variant="sky">{{ $faNum($summary['documents']) }} مدرک تغییر کرده</x-ui.badge>
            @endif
        </div>
    </div>

    @if($comparisonHistory->isEmpty())
        <div
            class="p-4 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60 text-xs text-gray-500 dark:text-gray-400">
            این نخستین درخواست احراز هویت این سامانه است؛ درخواست قبلی برای مقایسه وجود ندارد.
        </div>
    @else
        {{-- Comparison target selector + context of the older application --}}
        <div
            class="rounded-xl border border-gray-100 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40 p-3.5 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block mb-1">مقایسه با:</span>
                    @if($previous)
                        <div class="flex items-center gap-2 flex-wrap text-xs">
                            <a href="{{ $previous['url'] }}"
                               class="font-black text-indigo-600 dark:text-indigo-400 hover:underline">درخواست
                                #{{ $faNum($previous['id']) }}</a>
                            <x-ui.badge
                                :variant="$previous['status'] === 'rejected' ? 'rose' : ($previous['status'] === 'approved' ? 'emerald' : ($previous['status'] === 'revoked' ? 'slate' : 'amber'))">
                                {{ $previous['status_label'] }}
                            </x-ui.badge>
                            @if((int) $previous['tier'] !== (int) $submission->tier)
                                <x-ui.badge variant="sky">مرحله {{ $faNum($previous['tier']) }}</x-ui.badge>
                            @endif
                            <span
                                class="text-gray-500 dark:text-gray-400">{{ $formatJalali($previous['created_at'], 'Y/m/d H:i') }}</span>
                        </div>
                    @endif
                </div>
                <form method="GET" action="{{ request()->url() }}" class="shrink-0 flex items-center gap-2">
                    <label for="kyc-compare-with" class="sr-only">انتخاب درخواست قبلی</label>
                    <select id="kyc-compare-with" name="compare_with" onchange="this.form.submit()"
                            class="max-w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2 text-xs font-bold text-gray-700 dark:text-gray-200 focus:outline-none focus:border-indigo-400 focus:ring-4 focus:ring-indigo-500/10 transition">
                        <option value="" @selected(empty($selectedPreviousId))>پیشین متناسب (پیشفرض)</option>
                        @foreach($comparisonHistory as $older)
                            <option value="{{ $older->id }}" @selected((int) $selectedPreviousId === (int) $older->id)>
                                #{{ $faNum($older->id) }} — {{ $older->statusEnum()->label() }}
                                — {{ $formatJalali($older->created_at, 'Y/m/d') }}
                            </option>
                        @endforeach
                    </select>
                    <noscript>
                        <button type="submit" class="rounded-xl bg-indigo-600 text-white px-3 py-2 text-xs font-bold">
                            اعمال
                        </button>
                    </noscript>
                </form>
            </div>

            @if($previous && $previous['rejection_reason'])
                <div
                    class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300 text-xs font-bold">
                    دلیل رد درخواست قبلی: {{ $previous['rejection_reason'] }}
                </div>
            @endif
        </div>

        @if(!$comparison['hasChanges'])
            <div
                class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-300 text-xs font-bold">
                اطلاعات و مدارک این درخواست کاملاً مشابه درخواست قبلی است.
            </div>
        @else
            <div class="flex items-center justify-between gap-3 flex-wrap">
                <p class="text-[11px] text-gray-500 dark:text-gray-400">
                    مقدار سمت راست، اطلاعات درخواست قبلی و مقدار سمت چپ، اطلاعات ارسال فعلی است.
                </p>
                <label
                    class="inline-flex items-center gap-2 text-[11px] font-bold text-gray-600 dark:text-gray-300 cursor-pointer select-none">
                    <input type="checkbox" x-model="onlyChanges" checked
                           class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 h-4 w-4">
                    نمایش فقط موارد تغییر کرده
                </label>
            </div>
        @endif

        {{-- Text fields --}}
        @if(!empty($comparison['fields']))
            <div class="space-y-2">
                @foreach($comparison['fields'] as $row)
                    <div x-show="!onlyChanges || '{{ $row['type'] }}' !== 'same'"
                         @if($row['type'] === 'same') x-cloak style="display: none;" @endif
                         class="rounded-xl border border-gray-100 dark:border-gray-700/60 overflow-hidden">
                        <div
                            class="px-3.5 py-2.5 bg-gray-50/80 dark:bg-gray-900/50 flex items-center justify-between gap-2 flex-wrap border-b border-gray-100 dark:border-gray-700/60">
                            <span class="text-xs font-black text-gray-800 dark:text-gray-100">{{ $row['label'] }}</span>
                            <x-ui.badge
                                :variant="$typeMeta[$row['type']]['variant']">{{ $typeMeta[$row['type']]['label'] }}</x-ui.badge>
                        </div>
                        <div
                            class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x rtl:sm:divide-x-reverse divide-gray-100 dark:divide-gray-700/60">
                            <div class="p-3.5 bg-rose-50/30 dark:bg-rose-950/10 min-w-0">
                                <span class="text-[10px] font-bold text-rose-600/80 dark:text-rose-400/80 block mb-1">درخواست قبلی</span>
                                <span class="text-xs font-bold text-gray-700 dark:text-gray-300 break-words"
                                      dir="auto">{{ $row['old'] ?? '—' }}</span>
                            </div>
                            <div class="p-3.5 bg-emerald-50/30 dark:bg-emerald-950/10 min-w-0">
                                <span
                                    class="text-[10px] font-bold text-emerald-600/80 dark:text-emerald-400/80 block mb-1">درخواست فعلی</span>
                                <span class="text-xs font-black text-gray-900 dark:text-white break-words"
                                      dir="auto">{{ $row['new'] ?? '—' }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Documents --}}
        @if(!empty($comparison['documents']))
            <div class="pt-2 space-y-2">
                <h3 class="text-[11px] font-black text-gray-700 dark:text-gray-300">مدارک پیوست‌شده</h3>
                @foreach($comparison['documents'] as $doc)
                    <div
                        class="rounded-xl border border-gray-100 dark:border-gray-700/60 p-3.5 flex items-center justify-between gap-3 flex-wrap">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="text-xs font-black text-gray-800 dark:text-gray-100">{{ $doc['label'] }}</span>
                            <x-ui.badge
                                :variant="$typeMeta[$doc['type']]['variant']">{{ $typeMeta[$doc['type']]['label'] }}</x-ui.badge>
                        </div>
                        <div class="flex items-center gap-3 flex-wrap text-[11px]">
                            @foreach(['old' => 'قبل', 'new' => 'الان'] as $side => $sideLabel)
                                @if($doc[$side])
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-gray-400">{{ $sideLabel }}:</span>
                                        @if($doc[$side]['url'])
                                            <a href="{{ $doc[$side]['url'] }}" target="_blank" rel="noopener noreferrer"
                                               class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline max-w-[180px] truncate"
                                               title="{{ $doc[$side]['name'] }}">{{ $doc[$side]['name'] }}</a>
                                        @else
                                            <span class="font-bold text-gray-500">{{ $doc[$side]['name'] }}</span>
                                        @endif
                                        <span class="text-gray-400">{{ $faNum($doc[$side]['size']) }}</span>
                                    </div>
                                @else
                                    <div><span class="text-gray-400">{{ $sideLabel }}:</span> <span
                                            class="font-bold text-gray-400">—</span></div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</section>

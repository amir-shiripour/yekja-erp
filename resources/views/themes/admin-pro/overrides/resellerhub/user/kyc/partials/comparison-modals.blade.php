{{-- «مقایسه درخواست‌ها» modals: keep them before the preview modal, which opens on top. --}}
@php
    $typeMeta = [
        'changed' => ['label' => 'تغییر کرده', 'variant' => 'amber'],
        'added'   => ['label' => 'جدید', 'variant' => 'emerald'],
        'removed' => ['label' => 'حذف شده', 'variant' => 'rose'],
        'same'    => ['label' => 'بدون تغییر', 'variant' => 'slate'],
    ];
    // x-ui.clamp lets text that is a pixel too long go without its chevron, although it already ends in «…»: measured exactly here
    $exactClamp = 'new ResizeObserver(() => {
        const range = document.createRange();
        range.selectNodeContents($refs.text);
        if (!expanded && range.getBoundingClientRect().width > $refs.text.getBoundingClientRect().width + 0.05) clipped = true;
    }).observe($el)';
@endphp

@if($changedFields->isNotEmpty())
    <x-ui.modal show="compareFieldsOpen" close="compareFieldsOpen = false" max-width="max-w-4xl" role="dialog" aria-modal="true" aria-labelledby="kyc-compare-fields-title" x-on:keydown.escape.window="if (!previewOpen) compareFieldsOpen = false">
        <div class="flex items-start justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <h3 id="kyc-compare-fields-title" class="min-w-0 text-sm sm:text-base font-black text-gray-900 dark:text-white">مقایسه درخواست‌ها</h3>
            <button type="button" @click="compareFieldsOpen = false" aria-label="بستن" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors cursor-pointer shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['close'] }}"/></svg>
            </button>
        </div>
        <div role="table" aria-label="مقایسه اطلاعات" class="overflow-hidden text-xs">
            <div role="row" class="max-md:sr-only md:grid md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_minmax(0,2fr)_7rem] rounded-xl bg-gray-50/70 dark:bg-gray-900/40 font-bold text-gray-500 dark:text-gray-400 [&>*]:px-3.5 [&>*]:py-3">
                <span role="columnheader">فیلد</span>
                <span role="columnheader">درخواست قبلی</span>
                <span role="columnheader">درخواست فعلی</span>
                <span role="columnheader">وضعیت</span>
            </div>
            <div role="rowgroup" class="-mb-px">
                @foreach($changedFields as $row)
                    {{-- below md: name + status, then each value in its own gray box, side by side (a long one takes its own line) --}}
                    <div role="row" class="grid grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_minmax(0,2fr)_7rem] max-md:gap-2.5 max-md:py-3.5 border-b border-gray-100 dark:border-gray-700/50">
                        <span role="cell" class="min-w-0 md:px-3.5 md:py-3 leading-5 font-bold text-gray-900 dark:text-white"><x-ui.clamp :x-init="$exactClamp">{{ $labelFa[$row['label']] ?? $row['label'] }}</x-ui.clamp></span>
                        <div role="presentation" class="md:contents max-md:order-1 max-md:col-span-2 max-md:flex max-md:flex-wrap max-md:gap-2">
                            <div role="cell" class="md:min-w-0 max-md:grow max-md:min-w-[calc(50%-0.25rem)] max-md:max-w-full max-md:p-3 max-md:rounded-xl max-md:bg-gray-50 dark:max-md:bg-gray-900/40 md:px-3.5 md:py-3 font-medium text-gray-600 dark:text-gray-300">
                                <span aria-hidden="true" class="md:hidden block mb-1 text-[11px] text-gray-500 dark:text-gray-400">درخواست قبلی</span>
                                @include('resellerhub::user.kyc.partials.clamp-value', ['value' => $row['old']])
                            </div>
                            <div role="cell" class="md:min-w-0 max-md:grow max-md:min-w-[calc(50%-0.25rem)] max-md:max-w-full max-md:p-3 max-md:rounded-xl max-md:bg-gray-50 dark:max-md:bg-gray-900/40 md:px-3.5 md:py-3 font-bold text-gray-900 dark:text-white">
                                <span aria-hidden="true" class="md:hidden block mb-1 text-[11px] font-normal text-gray-500 dark:text-gray-400">درخواست فعلی</span>
                                @include('resellerhub::user.kyc.partials.clamp-value', ['value' => $row['new']])
                            </div>
                        </div>
                        <span role="cell" class="md:px-3.5 md:py-3"><x-ui.badge :variant="$typeMeta[$row['type']]['variant']" class="leading-normal!">{{ $typeMeta[$row['type']]['label'] }}</x-ui.badge></span>
                    </div>
                @endforeach
            </div>
        </div>
    </x-ui.modal>
@endif

@if($comparisonDocuments->isNotEmpty())
    <x-ui.modal show="compareDocumentsOpen" close="compareDocumentsOpen = false" max-width="max-w-4xl" role="dialog" aria-modal="true" aria-labelledby="kyc-compare-documents-title" x-on:keydown.escape.window="if (!previewOpen) compareDocumentsOpen = false">
        <div class="flex items-start justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <h3 id="kyc-compare-documents-title" class="min-w-0 text-sm sm:text-base font-black text-gray-900 dark:text-white">مقایسه درخواست‌ها</h3>
            <button type="button" @click="compareDocumentsOpen = false" aria-label="بستن" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors cursor-pointer shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['close'] }}"/></svg>
            </button>
        </div>
        <div role="table" aria-label="مقایسه مدارک" class="text-xs">
            <div role="row" class="max-md:sr-only md:grid md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_minmax(0,2fr)_7rem] rounded-xl bg-gray-50/70 dark:bg-gray-900/40 font-bold text-gray-500 dark:text-gray-400 [&>*]:px-3.5 [&>*]:py-3">
                <span role="columnheader">مدرک</span>
                <span role="columnheader">درخواست قبلی</span>
                <span role="columnheader">درخواست فعلی</span>
                <span role="columnheader">وضعیت</span>
            </div>
            <div role="rowgroup" class="max-md:space-y-3">
                @foreach($comparisonDocuments as $doc)
                    {{-- below md: a gray card with old → new stacked as white boxes --}}
                    <div role="row" class="grid grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_minmax(0,2fr)_7rem] items-center max-md:rounded-xl max-md:bg-gray-50 dark:max-md:bg-gray-900/40 md:not-last:border-b border-gray-100 dark:border-gray-700/50">
                        <span role="cell" class="min-w-0 px-3.5 py-3 font-bold text-gray-900 dark:text-white"><x-ui.clamp :x-init="$exactClamp">{{ $labelFa[$doc['label']] ?? $doc['label'] }}</x-ui.clamp></span>
                        @foreach(['old' => 'درخواست قبلی', 'new' => 'درخواست فعلی'] as $side => $sideLabel)
                            @php
                                $file = $doc[$side];
                                $fileType = $docType($file['mime'] ?? '');
                            @endphp
                            <div role="cell" class="relative min-w-0 px-3.5 py-3 max-md:order-1 max-md:col-span-2 max-md:mx-2 max-md:rounded-lg max-md:bg-white dark:max-md:bg-gray-800 {{ $side === 'old' ? 'max-md:mb-1.5' : 'max-md:mb-2' }}">
                                @if($side === 'new')
                                    <span class="md:hidden absolute -top-[3px] start-1/2 translate-x-1/2 -translate-y-1/2 size-7 flex items-center justify-center rounded-full bg-indigo-100 dark:bg-indigo-900 text-indigo-600 dark:text-indigo-300">
                                        <svg class="w-3.5 h-3.5 -rotate-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m0 0l6-6m-6 6l6 6"/></svg>
                                    </span>
                                @endif
                                <span aria-hidden="true" class="md:hidden block mb-2 text-[11px] text-gray-500 dark:text-gray-400">{{ $sideLabel }}</span>
                                @if(!$file)
                                    <span class="text-gray-400">—</span>
                                @else
                                    {{-- images and videos open the preview modal, other files a new tab --}}
                                    <a href="{{ $file['url'] }}" target="_blank" rel="noopener noreferrer" aria-haspopup="{{ $fileType === 'file' ? 'false' : 'dialog' }}"
                                       data-url="{{ $file['url'] }}" data-title="{{ $labelFa[$doc['label']] ?? $doc['label'] }}" data-name="{{ $file['name'] }}" data-type="{{ $fileType }}"
                                       @click="if ($el.dataset.type !== 'file') { $event.preventDefault(); openPreview($el.dataset) }"
                                       title="{{ $file['name'] }}" class="group w-full flex items-center gap-3 text-start rounded-lg focus-visible:outline-2 focus-visible:outline-indigo-500 cursor-pointer">
                                        @include('resellerhub::user.kyc.partials.doc-thumb', ['thumbUrl' => $file['url'], 'thumbType' => $fileType])
                                        <span class="flex-1 min-w-0">
                                            {{-- ltr so a clipped name keeps its beginning --}}
                                            <span dir="ltr" class="block truncate text-end text-xs font-bold text-indigo-600 dark:text-indigo-400 group-hover:underline">{{ $file['name'] }}</span>
                                            <span class="block mt-1 text-[11px] text-gray-500 dark:text-gray-400"><bdi>{{ $faNum($file['size']) }}</bdi></span>
                                        </span>
                                    </a>
                                @endif
                            </div>
                        @endforeach
                        <span role="cell" class="px-3.5 py-3"><x-ui.badge :variant="$typeMeta[$doc['type']]['variant']" class="leading-normal!">{{ $typeMeta[$doc['type']]['label'] }}</x-ui.badge></span>
                    </div>
                @endforeach
            </div>
        </div>
    </x-ui.modal>
@endif

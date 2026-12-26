{{-- thumbnail + title + type badge + file name; expects $itemUrl, $itemTitle, $itemName, $itemType (image | video | file), $itemClass --}}
{{-- images and videos open the preview modal, other files a new tab --}}
<a href="{{ $itemUrl }}" target="_blank" rel="noopener noreferrer" aria-haspopup="{{ $itemType === 'file' ? 'false' : 'dialog' }}"
   data-url="{{ $itemUrl }}" data-title="{{ $itemTitle }}" data-name="{{ $itemName }}" data-type="{{ $itemType }}"
   @click="if ($el.dataset.type !== 'file') { $event.preventDefault(); openPreview($el.dataset) }"
   class="group p-3.5 min-w-0 flex items-center gap-3 text-start rounded-xl focus-visible:outline-2 focus-visible:outline-indigo-500 cursor-pointer {{ $itemClass }}">
    @include('resellerhub::user.kyc.partials.doc-thumb', ['thumbUrl' => $itemUrl, 'thumbType' => $itemType])
    <span class="flex-1 min-w-0">
        <span class="flex flex-wrap items-center gap-2">
            <span class="min-w-0 text-xs font-bold text-gray-900 dark:text-white break-words">{{ $itemTitle }}</span>
            <x-ui.badge variant="gray" class="text-[10px]!">{{ ['image' => 'تصویر', 'video' => 'ویدیو', 'file' => 'فایل'][$itemType] }}</x-ui.badge>
        </span>
        <span class="block mt-1.5 text-[11px] text-gray-500 dark:text-gray-400 break-all"><bdi>{{ $itemName }}</bdi></span>
    </span>
</a>

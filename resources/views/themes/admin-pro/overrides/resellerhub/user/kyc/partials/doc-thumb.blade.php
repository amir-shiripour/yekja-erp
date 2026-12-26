{{-- document thumbnail; expects $thumbUrl, $thumbType (image | video | file) and the page's $icon map --}}
{{-- the icon sits under the media, so a missing file falls back to it --}}
<span class="relative size-10 sm:size-10 shrink-0 flex items-center justify-center overflow-hidden rounded-lg border border-gray-200/80 dark:border-gray-700 bg-gray-100 dark:bg-gray-800 text-gray-400">
    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon[$thumbType] }}"/></svg>
    @if($thumbType === 'video')
        {{-- #t makes the browser paint the first frame --}}
        <video src="{{ $thumbUrl }}#t=0.1" preload="metadata" muted playsinline tabindex="-1" aria-hidden="true" onerror="this.nextElementSibling.remove(); this.remove()" class="absolute inset-0 size-full object-cover pointer-events-none"></video>
        <span class="absolute inset-0 flex items-center justify-center bg-gray-900/30 text-white transition-opacity group-hover:opacity-0"><svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.14v13.72a1 1 0 001.54.84l10.5-6.86a1 1 0 000-1.68L9.54 4.3A1 1 0 008 5.14z"/></svg></span>
    @elseif($thumbType === 'image')
        <img src="{{ $thumbUrl }}" alt="" loading="lazy" onerror="this.remove()" class="absolute inset-0 size-full object-cover">
    @endif
    {{-- shown while the enclosing `group` link is hovered --}}
    <span class="absolute inset-0 flex items-center justify-center bg-gray-900/60 text-white opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100 transition-opacity"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['open'] }}"/></svg></span>
</span>

@props([
    'id' => null,
    'title' => 'فیلتر و جستجو',
    'searchModel' => null,
    'searchPlaceholder' => 'جستجو...',
    'searchColClass' => 'flex-1 min-w-0',
    'gridClass' => 'flex flex-col sm:flex-row items-stretch sm:items-center gap-3',
    'showApplyButton' => false,
])

@php
    // the submit button comes from each page's slot; styling it here keeps every filter bar the same light button
    $gridClass .= ' [&_button[type=submit]]:bg-indigo-50! [&_button[type=submit]]:hover:bg-indigo-100! [&_button[type=submit]]:text-indigo-700! [&_button[type=submit]]:shadow-none!'
        . ' dark:[&_button[type=submit]]:bg-indigo-950/50! dark:[&_button[type=submit]]:hover:bg-indigo-950/80! dark:[&_button[type=submit]]:text-indigo-300!';
@endphp

@if($id)
    <div x-data="{
             mobileOpen: false,
             sheetVisible: false,
             isDragging: false,
             closeTimer: null,
             startY: null,
             dragY: 0,
             filterId: @js($id),
             open() {
                 if (this.closeTimer) {
                     clearTimeout(this.closeTimer);
                     this.closeTimer = null;
                 }
                 this.mobileOpen = true;
                 this.isDragging = false;
                 this.dragY = 0;
                 if (window.innerWidth < 640) {
                     document.body.classList.add('overflow-hidden');
                 }
                 requestAnimationFrame(() => requestAnimationFrame(() => {
                     this.sheetVisible = true;
                 }));
             },
             close() {
                 this.isDragging = false;
                 this.sheetVisible = false;
                 document.body.classList.remove('overflow-hidden');
                 if (this.closeTimer) clearTimeout(this.closeTimer);
                 this.closeTimer = setTimeout(() => {
                     if (!this.sheetVisible) {
                         this.mobileOpen = false;
                         this.dragY = 0;
                         this.startY = null;
                     }
                     this.closeTimer = null;
                 }, 260);
             },
             onTouchStart(e) {
                 this.startY = e.touches[0].clientY;
                 this.dragY = 0;
                 this.isDragging = false;
             },
             onTouchMove(e) {
                 if (this.startY === null) return;
                 const dy = e.touches[0].clientY - this.startY;
                 if (dy > 0) {
                     this.isDragging = true;
                     this.dragY = dy;
                 }
             },
             onTouchEnd() {
                 this.isDragging = false;
                 if (this.dragY > 80) {
                     this.close();
                 } else {
                     this.dragY = 0;
                     this.startY = null;
                 }
             }
         }"
         @ui-filter-open.window="if ($event.detail?.id === filterId) open()"
         @keydown.escape.window="if (mobileOpen) close()"
         :class="mobileOpen
             ? 'fixed inset-0 z-[90] flex flex-col justify-end sm:static sm:inset-auto sm:z-20 sm:block'
             : 'hidden sm:block sm:relative sm:z-20'"
         {{ $attributes }}>

        {{-- Mobile Backdrop --}}
        <div x-show="mobileOpen"
             x-cloak
             @click="close()"
             :style="isDragging && dragY > 0 ? ('opacity: ' + Math.max(0, 1 - dragY / 320)) : ''"
             :class="sheetVisible ? 'opacity-100' : 'opacity-0'"
             class="sm:hidden fixed inset-0 bg-gray-950/50 backdrop-blur-[2px] transition-opacity duration-300 ease-out"></div>

        {{-- Bottom Sheet Container on Mobile / Inline Filter Card on Desktop --}}
        <div data-filter-sheet
             :style="isDragging && dragY > 0 ? ('transform: translateY(' + dragY + 'px); transition: none;') : ''"
             :class="sheetVisible ? 'translate-y-0 opacity-100' : 'translate-y-full opacity-95 sm:translate-y-0 sm:opacity-100'"
             class="relative w-full max-h-[85dvh] sm:max-h-none flex flex-col sm:block rounded-t-3xl sm:rounded-2xl bg-white dark:bg-gray-800 sm:bg-gray-50/70 sm:dark:bg-gray-900/40 border-t sm:border border-gray-200/90 dark:border-gray-700/60 shadow-2xl sm:shadow-none pb-[env(safe-area-inset-bottom)] sm:pb-0 will-change-transform transition-[transform,opacity] duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] sm:transition-none">

            {{-- Mobile Drag Handle & Header --}}
            <div @touchstart="onTouchStart($event)"
                 @touchmove="onTouchMove($event)"
                 @touchend="onTouchEnd()"
                 class="sm:hidden pt-2.5 pb-3 px-4 border-b border-gray-100 dark:border-gray-700/60 shrink-0 select-none touch-none">
                <div class="w-10 h-1 rounded-full bg-gray-300 dark:bg-gray-600 mx-auto mb-3"></div>
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                            </svg>
                        </span>
                        <span class="text-xs font-black text-gray-900 dark:text-white">{{ $title }}</span>
                    </div>
                    <button type="button" @click="close()" aria-label="بستن"
                            class="w-7 h-7 rounded-lg bg-gray-100 dark:bg-gray-700/60 text-gray-500 dark:text-gray-300 flex items-center justify-center cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Filter Inputs Body --}}
            <div class="p-4 sm:p-4 overflow-y-auto sm:overflow-visible flex-1 space-y-3 sm:space-y-0">
                <div class="{{ $gridClass }}">
                    @if($searchModel)
                        <div class="{{ $searchColClass }}">
                            <div class="relative">
                                <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-gray-400">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                </span>
                                <input type="text"
                                       x-model="{{ $searchModel }}"
                                       placeholder="{{ $searchPlaceholder }}"
                                       class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 pr-10 pl-8 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all">
                                <button type="button"
                                        x-show="{{ $searchModel }} && String({{ $searchModel }}).length > 0"
                                        x-cloak
                                        @click="{{ $searchModel }} = ''; window.toast?.info('جستجو پاک شد.');"
                                        title="پاک کردن جستجو"
                                        class="absolute inset-y-0 left-0 pl-2.5 flex items-center text-gray-400 hover:text-rose-500 transition-colors cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    @endif

                    {{ $slot }}
                </div>

                @if($showApplyButton)
                    <div class="sm:hidden pt-3 border-t border-gray-100 dark:border-gray-700/50">
                        <button type="button"
                                @click="close()"
                                class="w-full h-[42px] inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-all cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>مشاهده نتایج</span>
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>
@else
    <div {{ $attributes->merge(['class' => 'bg-gray-50/70 dark:bg-gray-900/40 p-3.5 sm:p-4 rounded-2xl border border-gray-100 dark:border-gray-700/50 relative z-20']) }}>
        <div class="{{ $gridClass }}">
            @if($searchModel)
                <div class="{{ $searchColClass }}">
                    <div class="relative">
                        <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-gray-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <input type="text"
                               x-model="{{ $searchModel }}"
                               placeholder="{{ $searchPlaceholder }}"
                               class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 pr-10 pl-8 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all">
                        <button type="button"
                                x-show="{{ $searchModel }} && String({{ $searchModel }}).length > 0"
                                x-cloak
                                @click="{{ $searchModel }} = ''; window.toast?.info('جستجو پاک شد.');"
                                title="پاک کردن جستجو"
                                class="absolute inset-y-0 left-0 pl-2.5 flex items-center text-gray-400 hover:text-rose-500 transition-colors cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>
            @endif

            {{ $slot }}
        </div>
    </div>
@endif

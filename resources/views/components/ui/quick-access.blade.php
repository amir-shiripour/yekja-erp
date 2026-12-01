@props([
    'label' => 'دسترسی سریع',
    'groups' => [],
    'items' => [],
    'align' => 'end',
])

@php
    $normalizedGroups = collect($groups);
    if ($normalizedGroups->isEmpty() && !empty($items)) {
        $normalizedGroups = collect([['title' => null, 'items' => $items]]);
    }

    $normalizedGroups = $normalizedGroups
        ->map(function ($group) {
            $groupItems = collect($group['items'] ?? [])->filter(fn ($item) => !empty($item['label']) && !empty($item['href']))->values();
            return [
                'title' => $group['title'] ?? null,
                'items' => $groupItems,
            ];
        })
        ->filter(fn ($group) => $group['items']->isNotEmpty())
        ->values();

    $variantStyles = [
        'indigo'  => [
            'icon'   => 'bg-indigo-50 text-indigo-600 border-indigo-100 dark:bg-indigo-950/60 dark:text-indigo-400 dark:border-indigo-800/50',
            'active' => 'bg-indigo-50/90 text-indigo-700 border-indigo-200/80 dark:bg-indigo-950/50 dark:text-indigo-300 dark:border-indigo-800/60',
            'badge'  => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-300',
        ],
        'rose'    => [
            'icon'   => 'bg-rose-50 text-rose-600 border-rose-100 dark:bg-rose-950/60 dark:text-rose-400 dark:border-rose-800/50',
            'active' => 'bg-rose-50/90 text-rose-700 border-rose-200/80 dark:bg-rose-950/50 dark:text-rose-300 dark:border-rose-800/60',
            'badge'  => 'bg-rose-100 text-rose-700 dark:bg-rose-900/60 dark:text-rose-300',
        ],
        'emerald' => [
            'icon'   => 'bg-emerald-50 text-emerald-600 border-emerald-100 dark:bg-emerald-950/60 dark:text-emerald-400 dark:border-emerald-800/50',
            'active' => 'bg-emerald-50/90 text-emerald-700 border-emerald-200/80 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60',
            'badge'  => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300',
        ],
        'amber'   => [
            'icon'   => 'bg-amber-50 text-amber-600 border-amber-100 dark:bg-amber-950/60 dark:text-amber-400 dark:border-amber-800/50',
            'active' => 'bg-amber-50/90 text-amber-700 border-amber-200/80 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60',
            'badge'  => 'bg-amber-100 text-amber-700 dark:bg-amber-900/60 dark:text-amber-300',
        ],
        'sky'     => [
            'icon'   => 'bg-sky-50 text-sky-600 border-sky-100 dark:bg-sky-950/60 dark:text-sky-400 dark:border-sky-800/50',
            'active' => 'bg-sky-50/90 text-sky-700 border-sky-200/80 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800/60',
            'badge'  => 'bg-sky-100 text-sky-700 dark:bg-sky-900/60 dark:text-sky-300',
        ],
        'purple'  => [
            'icon'   => 'bg-purple-50 text-purple-600 border-purple-100 dark:bg-purple-950/60 dark:text-purple-400 dark:border-purple-800/50',
            'active' => 'bg-purple-50/90 text-purple-700 border-purple-200/80 dark:bg-purple-950/50 dark:text-purple-300 dark:border-purple-800/60',
            'badge'  => 'bg-purple-100 text-purple-700 dark:bg-purple-900/60 dark:text-purple-300',
        ],
        'slate'   => [
            'icon'   => 'bg-gray-100 text-gray-600 border-gray-200 dark:bg-gray-700/60 dark:text-gray-300 dark:border-gray-600/50',
            'active' => 'bg-gray-100/90 text-gray-800 border-gray-300 dark:bg-gray-700/60 dark:text-gray-100 dark:border-gray-600',
            'badge'  => 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-200',
        ],
    ];
@endphp

@if($normalizedGroups->isNotEmpty())
    <div x-data="{
             open: false,
             isDragging: false,
             startY: null,
             dragY: 0,
             init() {
                 this.$watch('open', (val) => {
                     if (window.innerWidth < 640) {
                         document.body.classList.toggle('overflow-hidden', val);
                     } else {
                         document.body.classList.remove('overflow-hidden');
                     }
                     if (!val) {
                         this.isDragging = false;
                         this.dragY = 0;
                         this.startY = null;
                     }
                 });
             },
             close() {
                 this.open = false;
                 this.isDragging = false;
                 this.dragY = 0;
                 this.startY = null;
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
         @click.outside="if (window.innerWidth >= 640) close()"
         @keydown.escape.window="close()"
         {{ $attributes->merge(['class' => 'relative inline-block']) }}>

        <button type="button"
                @click="open = !open"
                :aria-expanded="open ? 'true' : 'false'"
                title="{{ $label }}"
                aria-label="{{ $label }}"
                :class="open ? 'border-indigo-400 dark:border-indigo-500 text-indigo-600 dark:text-indigo-400 ring-4 ring-indigo-500/10' : 'border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:border-indigo-300 dark:hover:border-indigo-600 hover:text-indigo-600 dark:hover:text-indigo-400'"
                class="relative w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border text-xs sm:text-sm font-bold shadow-2xs transition-all cursor-pointer inline-flex items-center justify-center gap-2 whitespace-nowrap select-none">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
            </svg>
            <span class="hidden sm:inline">{{ $label }}</span>
            <svg class="w-3.5 h-3.5 hidden sm:inline shrink-0 transition-transform duration-200"
                 :class="open ? 'rotate-180 text-indigo-600 dark:text-indigo-400' : 'text-gray-400'"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>

        {{-- Mobile Backdrop --}}
        <div x-show="open"
             x-cloak
             @click="close()"
             :style="isDragging && dragY > 0 ? ('opacity: ' + Math.max(0, 1 - dragY / 320)) : ''"
             x-transition:enter="transition-opacity ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="sm:hidden fixed inset-0 z-[89] bg-gray-950/50 backdrop-blur-[2px]"></div>

        {{-- Mobile Bottom Sheet (2026 Swipe-to-Dismiss) / Desktop Anchored Dropdown --}}
        <div x-show="open"
             x-cloak
             :style="isDragging && dragY > 0 ? ('transform: translateY(' + dragY + 'px); transition: none;') : ''"
             x-transition:enter="transition-all duration-300 ease-[cubic-bezier(0.32,0.72,0,1)]"
             x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-1 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition-all duration-200 ease-[cubic-bezier(0.32,0,0.67,0)]"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-1 sm:scale-95"
             class="fixed inset-x-0 bottom-0 z-[90] flex flex-col max-h-[85dvh] rounded-t-3xl bg-white dark:bg-gray-800 border-t sm:border border-gray-200/90 dark:border-gray-700 shadow-2xl pb-[env(safe-area-inset-bottom)] sm:pb-2 will-change-transform sm:inset-x-auto sm:bottom-auto sm:absolute {{ $align === 'start' ? 'sm:start-0' : 'sm:end-0' }} sm:top-full sm:mt-2 sm:w-80 sm:rounded-2xl sm:max-h-[75vh] sm:z-50">

            {{-- Mobile Drag Handle & Sheet Header --}}
            <div @touchstart="onTouchStart($event)"
                 @touchmove="onTouchMove($event)"
                 @touchend="onTouchEnd()"
                 class="sm:hidden pt-2.5 pb-3 px-4 border-b border-gray-100 dark:border-gray-700/60 shrink-0 select-none touch-none">
                <div class="w-10 h-1 rounded-full bg-gray-300 dark:bg-gray-600 mx-auto mb-3"></div>
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                            </svg>
                        </span>
                        <span class="text-xs font-black text-gray-900 dark:text-white">{{ $label }}</span>
                    </div>
                    <button type="button" @click="close()" aria-label="بستن"
                            class="w-7 h-7 rounded-lg bg-gray-100 dark:bg-gray-700/60 text-gray-500 dark:text-gray-300 flex items-center justify-center cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Scrollable Groups --}}
            <div class="p-2.5 sm:p-2 space-y-2 overflow-y-auto flex-1">
                @foreach($normalizedGroups as $gIdx => $group)
                    @if($gIdx > 0)
                        <div class="border-t border-gray-100 dark:border-gray-700/60 my-1"></div>
                    @endif
                    <div class="space-y-1">
                        @if(!empty($group['title']))
                            <div class="px-2.5 pt-1.5 pb-1 text-[10.5px] font-black text-gray-400 dark:text-gray-500">
                                {{ $group['title'] }}
                            </div>
                        @endif

                        @foreach($group['items'] as $item)
                            @php
                                $variant = $item['variant'] ?? 'indigo';
                                $vStyle = $variantStyles[$variant] ?? $variantStyles['indigo'];
                                $isActive = !empty($item['active']);
                            @endphp
                            <a href="{{ $item['href'] }}"
                               @click="close()"
                               class="group flex items-center justify-between gap-2.5 px-2.5 py-2.5 sm:py-2 rounded-xl border transition-all {{ $isActive ? $vStyle['active'] : 'border-transparent hover:bg-gray-50 dark:hover:bg-gray-700/40 text-gray-700 dark:text-gray-200' }}">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-8 h-8 rounded-xl border flex items-center justify-center shrink-0 transition-transform group-hover:scale-105 {{ $vStyle['icon'] }}">
                                        @if(!empty($item['icon']))
                                            {!! $item['icon'] !!}
                                        @else
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                            </svg>
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-xs font-bold truncate {{ $isActive ? '' : 'text-gray-800 dark:text-gray-100' }}">
                                                {{ $item['label'] }}
                                            </span>
                                            @if(isset($item['badge']) && $item['badge'] !== '' && $item['badge'] !== null)
                                                <span class="px-1.5 py-0.5 rounded-full text-[9.5px] font-black tabular-nums shrink-0 {{ $vStyle['badge'] }}">
                                                    {{ $item['badge'] }}
                                                </span>
                                            @endif
                                        </div>
                                        @if(!empty($item['description']))
                                            <p class="text-[10.5px] text-gray-400 dark:text-gray-500 truncate mt-0.5">
                                                {{ $item['description'] }}
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                <svg class="w-3.5 h-3.5 rtl:rotate-180 text-gray-300 dark:text-gray-600 group-hover:text-indigo-500 shrink-0 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif

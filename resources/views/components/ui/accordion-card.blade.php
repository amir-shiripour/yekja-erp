@props([
    'title' => '',
    'subtitle' => null,
    'open' => false,
    'variant' => 'indigo', // indigo | emerald | amber | rose | sky | teal | purple | neutral
    'bodyClass' => 'p-4 sm:p-6',
    'headerClass' => '',
    'mobileSubtitle' => false,
    'wrapTitle' => false,
    'tone' => null, // null => default palette | 'portal' => uses portal CSS variables
])

@php
    $isPortal = $tone === 'portal';
    $iconTone = $isPortal
        ? 'text-(--portal-tint-ink)'
        : match ($variant) {
            'emerald', 'success' => 'text-emerald-600 dark:text-emerald-400',
            'amber', 'warning'   => 'text-amber-600 dark:text-amber-400',
            'rose', 'danger'     => 'text-rose-600 dark:text-rose-400',
            'sky', 'blue'        => 'text-sky-600 dark:text-sky-400',
            'teal'               => 'text-teal-600 dark:text-teal-400',
            'purple'             => 'text-purple-600 dark:text-purple-400',
            'neutral'            => 'text-gray-600 dark:text-gray-300',
            default              => 'text-indigo-600 dark:text-indigo-400',
        };
    $toggleHover = $isPortal
        ? 'hover:text-(--portal-tint-ink) hover:bg-(--portal-tint) hover:border-transparent'
        : 'hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:border-indigo-200 dark:hover:border-indigo-700/60';
    $toggleRotated = $isPortal ? 'text-(--portal-tint-ink)' : 'text-indigo-600 dark:text-indigo-400';
@endphp

<div x-data="{
         accordionOpen: @js((bool) $open),
         accordionSettled: @js((bool) $open),
         toggleAccordion() {
             this.accordionOpen = !this.accordionOpen;
             this.accordionSettled = window.matchMedia('(prefers-reduced-motion: reduce)').matches && this.accordionOpen;
         }
     }"
     {{ $attributes->merge([
         'class' => 'bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs transition-all duration-200',
     ]) }}>
    {{-- هدر بخش با قابلیت باز و بسته شدن آکاردئونی --}}
    <div @click="toggleAccordion()"
         :class="accordionOpen ? 'border-gray-100! dark:border-gray-700/60! rounded-t-2xl' : 'rounded-2xl'"
         class="px-4 sm:px-6 py-4 flex items-center justify-between gap-3 cursor-pointer select-none transition-[background-color,border-color,border-radius] duration-300 border-b border-transparent hover:bg-gray-50/70 dark:hover:bg-gray-700/20 {{ $headerClass }}">
        <div class="flex items-center gap-3 min-w-0 flex-1">
            @isset($icon)
                <div class="flex items-center justify-center shrink-0 {{ $iconTone }}">
                    {{ $icon }}
                </div>
            @endisset

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2 min-w-0">
                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white {{ $wrapTitle ? 'whitespace-normal line-clamp-2' : 'truncate' }}">
                        @isset($heading)
                            {{ $heading }}
                        @else
                            {{ $title }}
                        @endisset
                    </h2>
                    @isset($badge)
                        <div class="shrink-0" @click.stop>
                            {{ $badge }}
                        </div>
                    @endisset
                </div>

                @if($subtitle)
                    <p class="{{ $mobileSubtitle ? 'block' : 'hidden sm:block' }} text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                        {{ $subtitle }}
                    </p>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            @isset($actions)
                <div class="flex items-center gap-2 shrink-0" @click.stop>
                    {{ $actions }}
                </div>
            @endisset

            <button type="button"
                    @click.stop="toggleAccordion()"
                    :aria-expanded="accordionOpen"
                    :title="accordionOpen ? 'بستن بخش' : 'باز کردن بخش'"
                    aria-label="تغییر وضعیت نمایش {{ $title }}"
                    class="w-8 h-8 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50 text-gray-500 dark:text-gray-400 {{ $toggleHover }} flex items-center justify-center transition-all duration-200 cursor-pointer shrink-0">
                <svg class="w-4 h-4 transition-transform duration-300 ease-out"
                     :class="accordionOpen ? 'rotate-180 {{ $toggleRotated }}' : ''"
                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
        </div>
    </div>

    {{-- محتوای بخش: انیمیشن ارتفاع با grid-rows؛ overflow فقط حین انیمیشن/بسته hidden است تا دراپ‌داون‌ها بریده نشوند --}}
    <div class="grid transition-[grid-template-rows] duration-300 ease-out motion-reduce:transition-none"
         :class="accordionOpen ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
         @transitionend.self="accordionSettled = accordionOpen">
        <div class="min-h-0"
             :class="accordionSettled ? 'overflow-visible' : 'overflow-hidden'"
             x-bind:inert="!accordionOpen">
            <div class="{{ $bodyClass }} transition-opacity duration-300 ease-out motion-reduce:transition-none"
                 :class="accordionOpen ? 'opacity-100' : 'opacity-0'">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>

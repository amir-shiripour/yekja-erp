{{--
    (i) info icon: tooltip on hover/focus from md up, small bottom-sheet modal on tap below md.
    Use instead of description/helper lines under headings and field labels.

    <x-ui.info-tip text="Static text" title="Optional modal title"/>
    <x-ui.info-tip text-expr="step.description" title-expr="step.title"/>   (Alpine expressions)
    The desktop tooltip teleports to <body> and uses fixed positioning by
    default, so it escapes overflow-clipped ancestors (cards, tables,
    accordions). Pass :float="false" only if a usage genuinely needs the
    old in-place absolute tooltip.
--}}
@props([
    'text' => null,
    'textExpr' => null,
    'title' => null,
    'titleExpr' => null,
    'label' => 'توضیحات',
    'float' => true,
])

<span x-data="{
        tipOpen: false,
        tipHover: false,
        tipStyle: '',
        showTip() {
            this.tipHover = true;
            this.$nextTick(() => {
                const tip = this.$refs.tipFloat;
                const btn = this.$refs.tipBtn;
                if (!tip || !btn) return;
                const r = btn.getBoundingClientRect();
                const w = tip.offsetWidth, h = tip.offsetHeight;
                let top = r.top - h - 8;
                if (top < 8) top = r.bottom + 8;
                let left = r.left + r.width / 2 - w / 2;
                left = Math.max(8, Math.min(left, window.innerWidth - w - 8));
                this.tipStyle = 'top:' + top + 'px;left:' + left + 'px';
            });
        },
        hideTip() { this.tipHover = false; },
    }"
    @if($float) @mouseenter="showTip" @mouseleave="hideTip" @focusin="showTip" @focusout="hideTip" @scroll.window="tipHover = false" @endif
    {{ $attributes->merge(['class' => 'relative inline-flex align-middle group/tip']) }}>
    <button type="button" x-ref="tipBtn"
            @click.stop="if (window.innerWidth < 768) tipOpen = true"
            class="inline-flex items-center justify-center w-4 h-4 rounded-full text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40 cursor-pointer"
            aria-label="{{ $label }}">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
    </button>

    @if($float)
        <template x-teleport="body">
            <span x-ref="tipFloat" role="tooltip" x-show="tipHover" x-cloak
                  class="max-md:hidden pointer-events-none fixed w-max max-w-60 px-2.5 py-1.5 rounded-lg bg-gray-900 dark:bg-gray-700 text-white text-[11px] leading-5 font-medium text-start whitespace-normal shadow-lg z-[9999]"
                  :style="tipStyle"
                  @if($textExpr) x-text="{{ $textExpr }}" @endif>{{ $textExpr ? '' : $text }}</span>
        </template>
    @else
        {{-- start-aligned so it grows away from the label (RTL: leftwards) and never past the right edge --}}
        <span role="tooltip"
              class="max-md:hidden pointer-events-none absolute bottom-full -start-2 mb-1.5 w-max max-w-60 px-2.5 py-1.5 rounded-lg bg-gray-900 dark:bg-gray-700 text-white text-[11px] leading-5 font-medium text-start whitespace-normal shadow-lg z-30 opacity-0 invisible transition-opacity md:group-hover/tip:opacity-100 md:group-hover/tip:visible md:group-focus-within/tip:opacity-100 md:group-focus-within/tip:visible"
              @if($textExpr) x-text="{{ $textExpr }}" @endif>{{ $textExpr ? '' : $text }}</span>
    @endif

    <template x-teleport="body">
        <x-ui.modal show="tipOpen" close="tipOpen = false" max-width="max-w-sm">
            <div class="space-y-3" dir="rtl">
                <div class="flex items-center justify-between gap-3">
                    <h4 class="text-sm font-black text-gray-900 dark:text-white"
                        @if($titleExpr) x-text="{{ $titleExpr }}" @endif>{{ $titleExpr ? '' : ($title ?? $label) }}</h4>
                    <x-ui.action-button title="بستن" @click="tipOpen = false">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </x-ui.action-button>
                </div>
                <p class="text-xs leading-6 text-gray-600 dark:text-gray-300"
                   @if($textExpr) x-text="{{ $textExpr }}" @endif>{{ $textExpr ? '' : $text }}</p>
            </div>
        </x-ui.modal>
    </template>
</span>

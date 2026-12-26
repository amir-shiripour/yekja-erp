{{--
    Text on one line; when it doesn't fit, a chevron appears and a click anywhere on the element unfolds the rest.
    Links inside the slot keep working (give them @click.stop). Needs a parent that limits the width
    (flex child: min-w-0; table cell: w-full max-w-0).

    <x-ui.clamp>{{ $reason }}</x-ui.clamp>
    <x-ui.clamp expr="item.description" text-class="leading-5" />   (Alpine value)
--}}
@props([
    'expr' => null,       // Alpine expression → x-text
    'dir' => null,        // direction of the text only
    'textClass' => '',
    'chevronClass' => 'text-gray-400 hover:text-gray-600 dark:hover:text-gray-200',
])

<span x-data="{
        expanded: false, clipped: false,
        init() {
            const text = this.$refs.text;
            // measured only while it is on one line; also fires when a hidden parent (modal) opens or the text changes
            const observer = new ResizeObserver(() => {
                if (text.classList.contains('truncate')) this.clipped = text.scrollWidth > text.clientWidth + 1;
            });
            observer.observe(this.$root);
            observer.observe(text);
        },
        clip(on) {
            this.$refs.text.classList.toggle('truncate', on);
            this.$refs.text.classList.toggle('whitespace-pre-line', !on);
        },
        toggle() {
            // leave text selection (copying a value) alone
            if (!this.clipped || String(window.getSelection())) return;
            const text = this.$refs.text, from = text.offsetHeight;
            text.getAnimations().forEach((a) => a.cancel());
            this.expanded = !this.expanded;
            this.clip(!this.expanded);
            const to = text.offsetHeight;
            this.clip(false);
            const duration = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 300;
            text.animate([{ height: from + 'px' }, { height: to + 'px' }], { duration, easing: 'ease-out' })
                .onfinish = () => this.clip(!this.expanded);
        },
      }"
      @click="toggle()" :class="clipped ? 'cursor-pointer' : ''"
      {{ $attributes->class('flex items-start gap-1.5 min-w-0') }}>
    <span x-ref="text" @if($dir) dir="{{ $dir }}" @endif @if($expr) x-text="{{ $expr }}" @endif class="block min-w-0 overflow-hidden wrap-anywhere truncate {{ $textClass }}">{!! trim($slot) !!}</span>
    {{-- no handler of its own: the click bubbles to the root --}}
    <button type="button" x-show="clipped" x-cloak :aria-expanded="expanded" aria-label="نمایش متن کامل"
            class="relative shrink-0 size-5 flex items-center justify-center rounded-md focus-visible:outline-2 focus-visible:outline-indigo-500 transition-colors cursor-pointer {{ $chevronClass }}">
        <svg class="w-3.5 h-3.5 transition-transform duration-300" :class="expanded ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
    </button>
</span>

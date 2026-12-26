{{-- The project's own jalaliDatepicker (partials/jalali-date-picker, data-jdp-only-date), dressed like HeroUI's DatePicker.
     No new library: only the input and the picker popup are restyled. --}}
@props(['name', 'id' => null, 'value' => null, 'placeholder' => null])
<div class="relative">
    <input data-jdp-only-date type="text" name="{{ $name }}" @if($id) id="{{ $id }}" @endif value="{{ $value }}" dir="ltr" autocomplete="off"
           @if($placeholder) placeholder="{{ $placeholder }}" @endif
           {{ $attributes->merge(['class' => 'h-12 w-full rounded-2xl border-0 bg-gray-100 pl-11 pr-4 text-sm font-medium tabular-nums text-gray-900 outline-none placeholder:text-gray-400 focus:ring-2 focus:ring-(--portal-primary) dark:bg-gray-800 dark:text-gray-100 dark:placeholder:text-gray-500']) }}>
    <svg class="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
</div>
@once
    <style>
        /* HeroUI DatePicker look for the existing jalaliDatepicker popup.
           NOTE: .jdp-month/.jdp-year/.jdp-time are wrapper DIVs with their own `background:#fff`
           in library CSS — style the wrappers and keep inner select/input transparent. */
        body jdp-container { border: 0 !important; border-radius: 24px !important; padding: 10px !important; background: #fff !important;
            box-shadow: 0 20px 40px -12px rgb(0 0 0 / .25), 0 0 1px rgb(0 0 0 / .1) !important; font-family: inherit; color: #111827 !important; }
        body jdp-container .jdp-months, body jdp-container .jdp-years { color: #111827 !important; fill: currentColor; }
        body jdp-container :is(.jdp-month, .jdp-year, .jdp-time) {
            background: oklch(96.7% .003 264.5) !important; border: 0 !important; border-radius: 9999px !important; color: #111827 !important; overflow: hidden; }
        body jdp-container :is(.jdp-month, .jdp-year, .jdp-time) :is(select, input) {
            background: transparent !important; border: 0 !important; border-radius: 9999px !important; color: inherit !important; font-weight: 500; padding-block: 4px; }
        body jdp-container .jdp-icon-plus, body jdp-container .jdp-icon-minus {
            border: 0 !important; border-radius: 9999px !important; background: oklch(96.7% .003 264.5) !important; color: #374151 !important; }
        body jdp-container .jdp-icon-plus svg, body jdp-container .jdp-icon-minus svg { fill: currentColor !important; }
        body jdp-container .jdp-day-name { background: transparent !important; color: #6b7280 !important; font-size: 12px; font-weight: 500; }
        body jdp-container .jdp-day { background-color: transparent; border: 0 !important; border-radius: 9999px !important; color: #111827 !important; font-weight: 500; transition: background-color .15s; }
        body jdp-container .jdp-day.not-in-month { color: #9ca3af !important; }
        body jdp-container .jdp-day:not(.disabled-day):hover { background: oklch(96.7% .003 264.5) !important; color: #111827 !important; transform: none; }
        body jdp-container .jdp-day.today { background: var(--portal-tint) !important; color: var(--portal-tint-ink) !important; }
        body jdp-container .jdp-day.selected, body jdp-container .jdp-day.selected:hover { background: var(--portal-primary) !important; color: var(--portal-on-primary) !important; }
        body jdp-container .jdp-footer .jdp-btn-today, body jdp-container .jdp-footer .jdp-btn-empty, body jdp-container .jdp-footer .jdp-btn-close {
            border: 0 !important; border-radius: 9999px !important; background: oklch(96.7% .003 264.5) !important; color: #1f2937 !important; font-weight: 500; padding: 6px 14px !important; box-shadow: none !important; }

        /* dark: same shapes, dark surfaces (kept last so light rules never override them) */
        :root.dark body jdp-container { background: var(--color-gray-900) !important; color: #f4f4f5 !important; box-shadow: 0 20px 40px -12px rgb(0 0 0 / .6), 0 0 0 1px rgb(255 255 255 / .08) !important; }
        :root.dark body jdp-container .jdp-months, :root.dark body jdp-container .jdp-years { color: #f4f4f5 !important; fill: currentColor; }
        :root.dark body jdp-container :is(.jdp-month, .jdp-year, .jdp-time) {
            background: rgb(255 255 255 / .09) !important; color: #f4f4f5 !important; border: 0 !important; border-radius: 9999px !important; }
        :root.dark body jdp-container :is(.jdp-month, .jdp-year, .jdp-time) :is(select, input) { background: transparent !important; color: #f4f4f5 !important; }
        :root.dark body jdp-container :is(.jdp-month, .jdp-year, .jdp-time) option { background-color: #18181b; color: #f4f4f5; }
        :root.dark body jdp-container .jdp-icon-plus, :root.dark body jdp-container .jdp-icon-minus {
            background: rgb(255 255 255 / .09) !important; color: #f4f4f5 !important; }
        :root.dark body jdp-container .jdp-icon-plus svg, :root.dark body jdp-container .jdp-icon-minus svg { fill: currentColor !important; }
        :root.dark body jdp-container .jdp-day { color: #e4e4e7 !important; background-color: transparent; }
        :root.dark body jdp-container .jdp-day.not-in-month { color: #52525b !important; }
        :root.dark body jdp-container .jdp-day:not(.disabled-day):hover { background: rgb(255 255 255 / .1) !important; color: #fff !important; }
        :root.dark body jdp-container .jdp-day.today { background: var(--portal-tint) !important; color: var(--portal-tint-ink) !important; }
        :root.dark body jdp-container .jdp-day.selected, :root.dark body jdp-container .jdp-day.selected:hover { background: var(--portal-primary) !important; color: var(--portal-on-primary) !important; }
        :root.dark body jdp-container .jdp-day-name { background: transparent !important; color: #a1a1aa !important; }
        :root.dark body jdp-container .jdp-footer :is(.jdp-btn-today, .jdp-btn-empty, .jdp-btn-close) { background: rgb(255 255 255 / .09) !important; color: #f4f4f5 !important; box-shadow: none !important; }
    </style>
@endonce

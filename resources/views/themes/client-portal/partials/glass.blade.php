{{-- Liquid glass for the phone bar, after "Apple Liquid glass switcher" by Den Dionigi (https://codepen.io/DenDionigi/pen/JodwNzX):
     a lens map bends what is behind the pill (feImage → feDisplacementMap, stretched over the element), and layered inset
     shadows draw the rim. The map is our own: a rounded-pill refraction map (neutral centre, pulls inward near the rim).
     Chromium bends through backdrop-filter:url(); Safari and Firefox keep the blur + saturate. --}}
<svg class="absolute size-0" aria-hidden="true" focusable="false">
    <filter id="portal-glass" primitiveUnits="objectBoundingBox">
        <feImage result="map" x="0" y="0" width="100%" height="100%" preserveAspectRatio="none" href="data:image/png;base64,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"/>
        <feGaussianBlur in="SourceGraphic" stdDeviation="0.02" result="blur"/>
        <feDisplacementMap in="blur" in2="map" scale="0.5" xChannelSelector="R" yChannelSelector="G"/>
    </filter>
</svg>
<style>
    /* phone only (the desktop column is plain white). Values from the pen's light theme: glass #bbbbbc, light #fff, dark #000, reflex 1 */
    @media (max-width: 1023.98px) {
    .portal-glass {
        background-color: color-mix(in srgb, #fff 90%, transparent);
        backdrop-filter: blur(8px) url(#portal-glass) saturate(150%);
        -webkit-backdrop-filter: blur(8px) saturate(150%);
        box-shadow:
            inset 0 0 0 1px rgb(255 255 255 / .1),
            inset 1.8px 3px 0 -2px rgb(255 255 255 / .9),
            inset -2px -2px 0 -2px rgb(255 255 255 / .8),
            inset -3px -8px 1px -6px rgb(255 255 255 / .6),
            inset -.3px -1px 4px 0 rgb(0 0 0 / .12),
            inset -1.5px 2.5px 0 -2px rgb(0 0 0 / .2),
            inset 0 3px 4px -2px rgb(0 0 0 / .2),
            inset 2px -6.5px 1px -4px rgb(0 0 0 / .1),
            0 1px 5px 0 rgb(0 0 0 / .1),
            0 6px 16px 0 rgb(0 0 0 / .08);
    }
    .portal-glass-pill {
        background-color: color-mix(in srgb, #e3e1e1 86%, transparent);
        box-shadow:
            inset 0 0 0 1px rgb(255 255 255 / .1),
            inset 2px 1px 0 -1px rgb(255 255 255 / .9),
            inset -1.5px -1px 0 -1px rgb(255 255 255 / .8),
            inset -2px -6px 1px -5px rgb(255 255 255 / .6),
            inset -1px 2px 3px -1px rgb(0 0 0 / .2),
            inset 0 -4px 1px -2px rgb(0 0 0 / .1),
            0 3px 6px 0 rgb(0 0 0 / .08);
    }
    /* dark pages: the same glass in the pen's dark theme (dark tint, softer white rims) */
    :root.dark .portal-glass {
        background-color: color-mix(in srgb, var(--color-gray-900) 85%, transparent);
        box-shadow:
            inset 0 0 0 1px rgb(255 255 255 / .06),
            inset 1.8px 3px 0 -2px rgb(255 255 255 / .25),
            inset -2px -2px 0 -2px rgb(255 255 255 / .2),
            inset -3px -8px 1px -6px rgb(255 255 255 / .12),
            inset -.3px -1px 4px 0 rgb(0 0 0 / .4),
            0 1px 5px 0 rgb(0 0 0 / .4),
            0 6px 16px 0 rgb(0 0 0 / .3);
    }
    :root.dark .portal-glass-pill {
        background-color: color-mix(in srgb, var(--color-gray-700) 86%, transparent);
        box-shadow:
            inset 0 0 0 1px rgb(255 255 255 / .06),
            inset 2px 1px 0 -1px rgb(255 255 255 / .25),
            inset -1px 2px 3px -1px rgb(0 0 0 / .4),
            0 3px 6px 0 rgb(0 0 0 / .3);
    }
    }
    @media (prefers-reduced-transparency: reduce) {
        .portal-glass { background-color: #fff; backdrop-filter: none; -webkit-backdrop-filter: none; }
        :root.dark .portal-glass { background-color: var(--color-gray-900); }
    }
</style>

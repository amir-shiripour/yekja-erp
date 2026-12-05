{{-- Copy → check morph (uiarc icon-morph): the back sheet slides off, the front sheet shrinks away, the check draws in 60ms later.
     on = Alpine expression that is true while "copied". State goes through :style only, so no classes fight each other.
     Reduced motion: instant swap. --}}
@props(['on'])
<svg {{ $attributes->class('size-3.5 shrink-0 overflow-visible') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    <path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"
          class="transition-[transform,opacity] duration-300 ease-[cubic-bezier(.22,1,.36,1)] motion-reduce:transition-none"
          :style="({{ $on }}) ? 'transform: translate(4px, 4px); opacity: 0' : 'transform: none; opacity: 1'"/>
    <rect x="8" y="8" width="14" height="14" rx="2"
          class="origin-center transition-[transform,opacity] duration-300 ease-[cubic-bezier(.22,1,.36,1)] [transform-box:fill-box] motion-reduce:transition-none"
          :style="({{ $on }}) ? 'transform: scale(.7); opacity: 0' : 'transform: none; opacity: 1'"/>
    <path d="M5 12.5 L9.5 17 L19 7.5" pathLength="1" stroke-dasharray="1"
          class="text-emerald-600 transition-[stroke-dashoffset,opacity] duration-300 ease-[cubic-bezier(.22,1,.36,1)] motion-reduce:transition-none"
          :style="({{ $on }}) ? 'stroke-dashoffset: 0; opacity: 1; transition-delay: 60ms' : 'stroke-dashoffset: 1; opacity: 0; transition-delay: 0ms'"
          style="stroke-dashoffset: 1; opacity: 0"/>
</svg>

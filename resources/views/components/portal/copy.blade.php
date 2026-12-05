{{-- Tiny icon-only copy button: the copy icon morphs into a check (uiarc icon-morph, see copy-icon), no text.
     A «کپی شد» toast (x-portal.toast, in the shell) confirms it, also for screen readers. --}}
@props(['text' => '', 'label' => 'کپی', 'tone' => 'light'])
@php
    $toneClass = $tone === 'dark' ? 'bg-white/15 text-white hover:bg-white/25' : 'bg-gray-100 text-gray-500 hover:bg-gray-200 hover:text-gray-800 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-white/15 dark:hover:text-gray-100';
@endphp
<button type="button" x-data="{ done: false, copy(t) {
            const v = String(t).replace(/\s+/g, '');
            const ok = () => { this.done = true; this.$dispatch('portal-toast', 'کپی شد'); setTimeout(() => this.done = false, 1400); };
            if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(v).then(ok); return; }
            const a = document.createElement('textarea'); a.value = v; a.style.position = 'fixed'; a.style.opacity = '0';
            document.body.appendChild(a); a.select(); try { document.execCommand('copy'); ok(); } catch (e) {} a.remove();
        } }"
        @click.stop="copy(@js((string) $text))" aria-label="{{ $label }}" title="{{ $label }}"
        {{ $attributes->class("relative grid size-6 shrink-0 place-items-center rounded-full transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary) $toneClass") }}>
    <x-portal.copy-icon on="done" />
</button>

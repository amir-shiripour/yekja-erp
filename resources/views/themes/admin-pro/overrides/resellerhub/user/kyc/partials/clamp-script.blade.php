{{-- one-line text that unfolds on click: x-data="kycClamp" on the clickable box, data-clamp (+ truncate) on the text, clamp-chevron inside --}}
<script>
    window.kycClamp = () => ({
        expanded: false,
        clipped: false,
        init() {
            const text = this.text();
            // measured only while it is on one line; also fires when a hidden parent (modal) opens
            new ResizeObserver(() => {
                if (text.classList.contains('truncate')) this.clipped = text.scrollWidth > text.clientWidth + 1;
            }).observe(this.$root);
        },
        text() {
            return this.$root.querySelector('[data-clamp]');
        },
        clip(on) {
            this.text().classList.toggle('truncate', on);
            this.text().classList.toggle('whitespace-pre-line', !on);
        },
        toggle() {
            // leave text selection (copying a value) alone
            if (!this.clipped || String(window.getSelection())) return;
            const text = this.text(), from = text.offsetHeight;
            text.getAnimations().forEach((a) => a.cancel());
            this.expanded = !this.expanded;
            this.clip(!this.expanded);
            const to = text.offsetHeight;
            this.clip(false);
            const duration = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 300;
            text.animate([{ height: from + 'px' }, { height: to + 'px' }], { duration, easing: 'ease-out' })
                .onfinish = () => this.clip(!this.expanded);
        },
    });
</script>

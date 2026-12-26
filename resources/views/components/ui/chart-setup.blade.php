{{--
    Shared Chart.js helpers for RTL Persian pages. Include once per page: <x-ui.chart-setup />
    Then, before creating charts: ykChart.applyDefaults(fontFamily)
    Tooltip: options.plugins.tooltip = ykChart.tooltip(isDark, { callbacks: { label: c => … } })

    Why the aligns look backwards: with rtl:true Chart.js mirrors title/footer alignment ('left' renders on the right)
    but only mirrors the BODY's x position, not its textAlign, so the body needs 'right' to sit next to its colour box.
--}}
@once
    <script>
        window.ykChart = {
            fa(n) {
                return String(n ?? '').replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
            },
            money(n, unit) {
                return this.fa(Number(n || 0).toLocaleString('en-US')) + (unit ? ' ' + unit : '');
            },
            // long labels (package / feature names) wrap into lines of ~max chars so the tooltip stays inside narrow cards
            wrapTitle(label, max = 26) {
                const lines = [];
                String(label ?? '').split(/\s+/).forEach(w => {
                    const last = lines.length - 1;
                    if (last >= 0 && (lines[last] + ' ' + w).length <= max) lines[last] += ' ' + w; else lines.push(w);
                });
                return lines;
            },
            tooltip(isDark, extra = {}) {
                return Object.assign({
                    rtl: true,
                    textDirection: 'rtl',
                    titleAlign: 'left',
                    bodyAlign: 'right',
                    footerAlign: 'left',
                    backgroundColor: isDark ? 'rgba(17, 24, 39, 0.96)' : 'rgba(255, 255, 255, 0.98)',
                    titleColor: isDark ? '#f9fafb' : '#111827',
                    bodyColor: isDark ? '#d1d5db' : '#374151',
                    borderColor: isDark ? 'rgba(255, 255, 255, 0.08)' : '#e5e7eb',
                    borderWidth: 1,
                    padding: 12,
                    cornerRadius: 12,
                    boxPadding: 4,
                }, extra);
            },
            applyDefaults(fontFamily) {
                if (!window.Chart) return;
                if (fontFamily) window.Chart.defaults.font.family = fontFamily;
                const t = window.Chart.defaults.plugins && window.Chart.defaults.plugins.tooltip;
                if (t) Object.assign(t, { rtl: true, textDirection: 'rtl', titleAlign: 'left', bodyAlign: 'right', footerAlign: 'left' });
            },
        };
    </script>
@endonce

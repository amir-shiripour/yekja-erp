{{-- admin-pro: no second toast UI. The layout's x-ui.toast already listens to `toast`/`notify`;
     this only keeps the module's old JS entry points working by forwarding them to window.toast. --}}
<script>
    (() => {
        const types = ['success', 'error', 'danger', 'info', 'warning'];
        // module code calls both showToast(msg, type) and showToast(type, msg)
        const show = (a, b) => {
            let [msg, type] = (types.includes(a) && b !== undefined) ? [b, a] : [a, b || 'success'];
            if (!types.includes(type)) type = 'info';
            if (type === 'danger') type = 'error';
            window.toast?.[type]?.(String(msg ?? ''));
        };
        window._rhToastComponent = { showToast: (msg, type = 'success') => show(msg, type) };
        window.showToast = show;
        // the layout's x-ui.toast reassigns window.showToast during Alpine init; keep the module's version
        document.addEventListener('alpine:initialized', () => { window.showToast = show; });
    })();
</script>

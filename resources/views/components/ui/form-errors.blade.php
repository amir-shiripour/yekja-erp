@props([
    'livewire' => false,
    'methods' => [],
    'message' => 'لطفا موارد مشخص‌شده را تکمیل نمایید',
])

{{--
    x-ui.form-errors: failed submit = error toast + smooth scroll to the first invalid field + focus it.
    Invalid fields or error lines carry the data-invalid attribute.

    Livewire (inside the component view):
        x-ui.form-errors with the livewire flag and :methods="['nextStep','submit']"
        Hooks Livewire commits of this component; empty methods = any commit.
        Only data-invalid elements count here.

    Plain forms / Alpine (anywhere on the page, once is enough):
        x-ui.form-errors
        Defines window.ykFormErrors.show(root = document, message). It falls back to :invalid and empty required fields.
        Runs on page load when the server rendered data-invalid fields (validation redirect back).
        Forms marked data-form-errors use the toast instead of the browser's native required bubble.
--}}

@php
    $core = <<<'JS'
(function () {
    if (window.ykFormErrors) return;
    const FIELD = 'input:not([type=hidden]):not([type=file]), select, textarea, button';
    const api = window.ykFormErrors = {
        message: 'لطفا موارد مشخص‌شده را تکمیل نمایید',
        find(root, onlyMarked) {
            let bad = root.querySelector('[data-invalid]');
            if (bad || onlyMarked) return bad;
            bad = root.querySelector(':invalid');
            if (bad) return bad;
            return [...root.querySelectorAll('[required]')].find(e => e.type !== 'hidden' && e.offsetParent !== null && !String(e.value || '').trim()) || null;
        },
        show(root = document, message, onlyMarked = false) {
            const bad = api.find(root || document, onlyMarked);
            if (!bad) return false;
            window.toast?.error(message || api.message);
            const field = bad.matches(FIELD) ? bad : (bad.querySelector(FIELD) || bad);
            bad.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(() => field.focus?.({ preventScroll: true }), 350);
            return true;
        },
    };
    // native required failure: same toast + scroll, once per burst of invalid events
    let busy = false;
    document.addEventListener('invalid', e => {
        const form = e.target.form;
        if (!form || !form.matches('[data-form-errors]')) return;
        e.preventDefault();
        if (busy) return;
        busy = true;
        setTimeout(() => { busy = false; api.show(form); }, 0);
    }, true);
    // server-rendered errors (validation redirect back)
    const auto = () => setTimeout(() => api.find(document, true) && api.show(document, null, true), 300);
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', auto) : auto();
})();
JS;
@endphp

@if ($livewire)
    @script
    <script>
        {!! $core !!}
        window.ykFormErrors.message = @js($message);
        Livewire.hook('commit', ({ component, commit, succeed }) => {
            const methods = @js(array_values($methods));
            if (component.id !== $wire.$id) return;
            if (methods.length && !commit.calls.some(c => methods.includes(c.method))) return;
            succeed(() => setTimeout(() => window.ykFormErrors.show($wire.$el, @js($message), true), 60));
        });
    </script>
    @endscript
@else
    @once
        <script>
            {!! $core !!}
            window.ykFormErrors.message = @js($message);
        </script>
    @endonce
@endif

{{-- Shared client-side mirror of App\Support\MobileNumber (single canonical rule: /^09\d{9}$/ on normalized input). --}}
@once
    <script>
        window.IrMobile = window.IrMobile || (() => {
            const LOCAL_PATTERN = /^09\d{9}$/;
            const fa = '۰۱۲۳۴۵۶۷۸۹';
            const ar = '٠١٢٣٤٥٦٧٨٩';

            function toEnglish(value) {
                return String(value ?? '')
                    .replace(/[۰-۹]/g, d => String(fa.indexOf(d)))
                    .replace(/[٠-٩]/g, d => String(ar.indexOf(d)));
            }

            function normalize(value) {
                let s = toEnglish(value).trim().replace(/[\s\-()]+/g, '');
                if (s.startsWith('+')) s = s.slice(1);
                if (s.startsWith('00')) s = s.slice(2);
                if (s.length === 12 && s.startsWith('98')) return '0' + s.slice(2);
                if (s.length === 10 && s.startsWith('9')) return '0' + s;
                return s;
            }

            function isValid(value) {
                return LOCAL_PATTERN.test(normalize(value));
            }

            function looksLikePhone(value) {
                const s = toEnglish(value).trim();
                return s !== '' && /^[+0-9\s\-()]+$/.test(s);
            }

            return { toEnglish, normalize, isValid, looksLikePhone };
        })();
    </script>
@endonce

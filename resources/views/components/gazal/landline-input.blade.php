{{--
    Iranian landline number: 0 + a 2-digit province code + 8 digits, shown as 021-1234-5678 (Persian, Arabic and Latin digits).
    Refuses mobile numbers and codes no province has. A pasted +98 / 0098 becomes 0, and a missing first 0 is added.
    Its value (wire:model / x-model / name) is the 11 plain digits; empty until the number is complete and valid.

    <x-gazal.landline-input id="office-phone" wire:model="phone"/>
    <x-gazal.landline-input id="office-phone" name="phone" value="02112345678" :required="true"/>
--}}
@props([
    'id' => null,
    'name' => null,
    'value' => '',
    'required' => false,
    'placeholder' => '021-1234-5678',
])

<div class="{{ $attributes->get('class') }}"
     x-data="{
        number: @js((string) $value), digits: '', left: false,
        // one code per province: https://en.wikipedia.org/wiki/Telephone_numbers_in_Iran
        codes: ['11','13','17','21','23','24','25','26','28','31','34','35','38','41','44','45','51','54','56','58','61','66','71','74','76','77','81','83','84','86','87'],
        init() {
            this.digits = this.clean(this.number);
            this.$watch('number', v => { if ((v || '') !== this.value) this.digits = this.clean(v); });
            this.$watch('value', v => this.number = v);
        },
        get badCode() {
            const code = this.digits.slice(1, 3);
            return !!code && !this.codes.some(c => c.startsWith(code));
        },
        get value() { return this.digits.length === 11 && !this.badCode ? this.digits : ''; },
        get problem() {
            if (this.digits.startsWith('09')) return 'شماره موبایل پذیرفته نیست. تلفن ثابت را وارد کنید.';
            if (this.badCode) return 'کد استان معتبر نیست.';
            return this.digits && !this.value ? 'شماره را کامل با کد استان وارد کنید.' : '';
        },
        // an unfinished number is only a mistake after leaving the field
        get error() { return this.badCode || this.left ? this.problem : ''; },
        latin(text) {
            return String(text || '').replace(/[۰-۹]/g, c => c.charCodeAt(0) - 1776).replace(/[٠-٩]/g, c => c.charCodeAt(0) - 1632);
        },
        clean(text) {
            const d = this.latin(text).replace(/[^\d+]/g, '').replace(/^(\+98|0098)0?/, '0').replace(/\D/g, '');
            return (d && d[0] !== '0' ? '0' + d : d).slice(0, 11);
        },
        mask(d) { return [d.slice(0, 3), d.slice(3, 7), d.slice(7)].filter(Boolean).join('-'); },
        type(e) {
            const el = e.target, removing = (e.inputType || '').startsWith('delete');
            const raw = this.latin(el.value), all = raw.replace(/\D/g, '');
            const before = raw.slice(0, el.selectionStart).replace(/\D/g, '').length;
            const d = removing ? all : this.clean(raw);
            this.left = false;
            this.digits = d;
            el.value = this.mask(d);
            const n = before === all.length ? d.length : Math.min(before, d.length), at = n + (n > 3) + (n > 7);
            if (document.activeElement === el) el.setSelectionRange(at, at);
        }
     }"
     x-modelable="number"
     {{ $attributes->whereDoesntStartWith('class') }}>
    <div wire:ignore>
        @if($name)
            <input type="hidden" name="{{ $name }}" :value="number">
        @endif
        <div dir="ltr" class="flex h-11 items-center gap-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3.5 transition-colors focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-500 focus-within:bg-white dark:focus-within:bg-gray-900"
             :class="error ? 'border-rose-400!' : (value && 'border-emerald-400! dark:border-emerald-600!')">
            <svg class="size-4 shrink-0 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
            <span class="h-4 w-px bg-gray-200 dark:bg-gray-700"></span>
            <input type="tel" @if($id) id="{{ $id }}" @endif @required($required) inputmode="numeric" autocomplete="tel-national" placeholder="{{ $placeholder }}"
                   :value="mask(digits)" @input="type($event)" @blur="left = true" x-effect="$el.setCustomValidity(problem)" :aria-invalid="!!error"
                   class="h-full min-w-0 flex-1 bg-transparent text-left text-xs font-bold tabular-nums tracking-wider text-gray-900 dark:text-gray-100 outline-none placeholder:font-normal placeholder:text-gray-400">
            <span x-show="value" x-cloak class="flex items-center justify-center size-5 rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400 shrink-0">
                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </span>
        </div>
        <p x-show="error" x-cloak x-text="error" class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5"></p>
    </div>
</div>

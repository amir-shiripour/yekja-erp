{{--
    Birth date (any other date uses x-ui.date-input). Jalali, typed by hand, never after today: 14000123 becomes 1400/01/23 (Persian, Arabic and Latin digits, nothing else).
    The calendar icon opens the project's own picker (partials/jalali-date-picker). Shows a Jalali date, but its value
    (wire:model / x-model / name) is the Gregorian Y-m-d that type="date" gives; empty until the date is complete and allowed.

    <x-gazal.birth-date id="birth" wire:model="birth"/>
    <x-gazal.birth-date id="birth" name="birth" value="1990-05-01" :required="true"/>
--}}
@props([
    'id' => null,
    'name' => null,
    'value' => '',
    'required' => false,
])

<div class="{{ $attributes->get('class') }}"
     x-data="{
        iso: @js((string) $value), text: '', left: false,
        init() {
            this.text = this.fromIso(this.iso);
            this.$watch('iso', v => { if ((v || '') !== this.value) this.text = this.fromIso(v); });
            this.$watch('value', v => this.iso = v);
        },
        get digits() { return this.text.replace(/\D/g, ''); },
        get value() {
            const iso = this.toIso(this.digits);
            return iso <= this.today() ? iso : '';
        },
        get error() {
            const d = this.digits, late = 'تاریخ نمی‌تواند بعد از امروز باشد.', wrong = 'این تاریخ معتبر نیست.';
            if (!d) return '';
            if (d.length >= 4 && d.slice(0, 4) > this.jalali(new Date(this.today())).slice(0, 4)) return late;
            if (d.length >= 6 && (d.slice(4, 6) > '12' || d.slice(4, 6) === '00')) return wrong;
            if (d.length < 8) return this.left ? 'تاریخ را کامل وارد کنید.' : '';
            return this.value ? '' : (this.toIso(d) ? late : wrong);
        },
        today() { return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Tehran', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date()); },
        jalali(date) {
            const p = Object.fromEntries(new Intl.DateTimeFormat('en-US-u-ca-persian-nu-latn', { timeZone: 'UTC', year: 'numeric', month: '2-digit', day: '2-digit' })
                .formatToParts(date).map(x => [x.type, x.value]));
            return p.year + '/' + p.month + '/' + p.day;
        },
        fromIso(iso) {
            const m = String(iso || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
            return m ? this.jalali(new Date(Date.UTC(m[1], m[2] - 1, m[3]))) : '';
        },
        toIso(d) {
            if (d.length !== 8 || d < '12') return '';
            const [y, mo, day] = [d.slice(0, 4), d.slice(4, 6), d.slice(6)].map(Number);
            // Nowruz falls on 19 to 22 March: count from 18 March, then take the day that reads back as the typed one
            const n = (mo <= 7 ? (mo - 1) * 31 : 186 + (mo - 7) * 30) + day;
            for (let i = 0; i < 6; i++) {
                const date = new Date(Date.UTC(y + 621, 2, 18 + n + i));
                if (this.jalali(date) === this.mask(d)) return date.toISOString().slice(0, 10);
            }
            return '';
        },
        mask(d) {
            const all = d.padEnd(8, '-');
            return d ? all.slice(0, 4) + '/' + all.slice(4, 6) + '/' + all.slice(6) : '';
        },
        // digit by digit: a month over 12 or a day over 31 is not taken, 5 as the first digit of a month becomes 05
        build(digits) {
            let out = '';
            for (const c of digits) {
                const i = out.length, two = out.slice(-1) + c;
                if (i > 7) break;
                if ((i === 4 && c > '1') || (i === 6 && c > '3')) out += '0' + c;
                else if ((i === 5 && (two > '12' || two === '00')) || (i === 7 && (two > '31' || two === '00'))) continue;
                else out += c;
            }
            return out;
        },
        type(e) {
            const el = e.target, removing = (e.inputType || '').startsWith('delete');
            const raw = el.value.replace(/[۰-۹]/g, c => c.charCodeAt(0) - 1776).replace(/[٠-٩]/g, c => c.charCodeAt(0) - 1632);
            const before = raw.slice(0, el.selectionStart).replace(/\D/g, '').length;
            let d = raw.replace(/\D/g, '');
            const atEnd = before === d.length;
            if (!removing) {
                const parts = raw.trim().match(/^(\d{4})\D(\d{1,2})\D(\d{1,2})$/);
                if (parts) d = parts[1] + parts[2].padStart(2, '0') + parts[3].padStart(2, '0');
                // a slash after a one-digit month
                else if (atEnd && d.length === 5 && d[4] !== '0' && /[\/.-]/.test(e.data || '')) d = d.slice(0, 4) + '0' + d[4];
                d = this.build(d);
            }
            this.left = false;
            this.text = el.value = this.mask(d);
            const n = atEnd ? d.length : Math.min(before, d.length), at = n + (n > 4) + (n > 6);
            if (document.activeElement === el) el.setSelectionRange(at, at);
        },
        calendar() {
            const picker = window.jalaliDatepicker, input = this.$refs.picker;
            if (!picker) return;
            if (picker.isShow && picker.input === input) return picker.hide();
            picker.updateOptions({ maxDate: 'attr' });
            input.value = this.value ? this.text : '';
            picker.show(input);
        },
        pick(text) {
            this.text = this.mask(this.build(String(text).replace(/\D/g, '')));
            this.$nextTick(() => this.$refs.field.dispatchEvent(new Event('change', { bubbles: true })));
        }
     }"
     x-modelable="iso"
     {{ $attributes->whereDoesntStartWith('class') }}>
    <div wire:ignore>
        <div class="relative">
            @if($name)
                <input type="hidden" name="{{ $name }}" :value="iso">
            @endif
            {{-- the picker works on this one: it sits behind the field, so the calendar opens right under it --}}
            <input type="text" x-ref="picker" readonly tabindex="-1" aria-hidden="true" data-jdp-only-date data-jdp-max-date="today"
                   @input.stop @change.stop="pick($event.target.value)" class="absolute inset-0 size-full opacity-0 pointer-events-none">
            <input type="text" x-ref="field" @if($id) id="{{ $id }}" @endif @required($required) dir="ltr" inputmode="numeric" autocomplete="off" placeholder="----/--/--"
                   :value="text" @input="type($event)" @blur="left = true"
                   x-effect="$el.setCustomValidity(digits && !value ? (error || 'تاریخ را کامل وارد کنید.') : '')"
                   :aria-invalid="!!error" :class="error && 'border-rose-400!'"
                   class="relative w-full h-11 pl-4 pr-11 bg-gray-50/70 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700 rounded-xl text-xs font-bold tabular-nums [font-variant-ligatures:none] placeholder:tracking-widest text-left text-gray-900 dark:text-gray-100 placeholder:font-normal placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all">
            {{-- .stop: the picker closes itself on any click outside it --}}
            <button type="button" @click.stop="calendar()" aria-label="باز کردن تقویم" title="باز کردن تقویم"
                    class="absolute inset-y-0 right-0 w-11 flex items-center justify-center rounded-xl text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-indigo-500 transition-colors cursor-pointer">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </button>
        </div>
        <p x-show="error" x-cloak x-text="error" class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5"></p>
    </div>
</div>

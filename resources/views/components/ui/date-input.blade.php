{{--
    Jalali date field on the project's own picker (partials/jalali-date-picker). Shows a Jalali date,
    but its value (wire:model / x-model / name) is the Gregorian Y-m-d that type="date" gives.

    <x-ui.date-input id="birth" wire:model="birth"/>
    <x-ui.date-input id="birth" name="birth" value="2026-12-27"/>
--}}
@props([
    'id' => null,
    'name' => null,
    'value' => '',
    'placeholder' => 'انتخاب تاریخ',
])

<div class="relative {{ $attributes->get('class') }}"
     x-data="{
        iso: @js((string) $value),
        jalali(date) {
            const p = Object.fromEntries(new Intl.DateTimeFormat('en-US-u-ca-persian-nu-latn', { timeZone: 'UTC', year: 'numeric', month: '2-digit', day: '2-digit' })
                .formatToParts(date).map(x => [x.type, x.value]));
            return p.year + '/' + p.month + '/' + p.day;
        },
        get shown() {
            const m = String(this.iso || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
            return m ? this.jalali(new Date(Date.UTC(m[1], m[2] - 1, m[3]))) : '';
        },
        pick(text) {
            const m = String(text).replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).match(/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/);
            if (!m) { this.iso = ''; return; }
            const [y, mo, d] = m.slice(1).map(Number);
            const want = y + '/' + String(mo).padStart(2, '0') + '/' + String(d).padStart(2, '0');
            // Nowruz falls on 19 to 22 March: count from 18 March, then take the day that reads back as the picked one
            const day = (mo <= 7 ? (mo - 1) * 31 : 186 + (mo - 7) * 30) + d;
            for (let i = 0; i < 6; i++) {
                const date = new Date(Date.UTC(y + 621, 2, 18 + day + i));
                if (this.jalali(date) === want) { this.iso = date.toISOString().slice(0, 10); return; }
            }
            this.iso = '';
        }
     }"
     x-modelable="iso"
     {{ $attributes->whereDoesntStartWith('class') }}>
    @if($name)
        <input type="hidden" name="{{ $name }}" :value="iso">
    @endif
    {{-- .stop: the picker's own events must not reach the model as text --}}
    <input type="text" @if($id) id="{{ $id }}" @endif readonly dir="ltr" autocomplete="off" data-jdp-only-date
           :value="shown" @input.stop="pick($event.target.value)" @change.stop="pick($event.target.value)" placeholder="{{ $placeholder }}"
           class="w-full h-11 pl-10 pr-4 bg-gray-50/70 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700 rounded-xl text-xs font-bold tabular-nums text-right text-gray-900 dark:text-gray-100 placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all cursor-pointer">
    <svg class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
</div>

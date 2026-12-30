{{--
    Number field that also takes Persian and Arabic digits (type="number" refuses them). The value is always in Latin digits.
    Digits, one decimal point and a leading minus; anything else is dropped. Same look as x-ui.input.

    <x-gazal.number-input id="count" wire:model="count"/>
--}}
{{-- capture: the digits are changed before wire:model / x-model on the field reads them --}}
<div x-data="{
        clean(text) {
            const plain = text.replace(/[۰-۹]/g, c => c.charCodeAt(0) - 1776).replace(/[٠-٩]/g, c => c.charCodeAt(0) - 1632).replace(/[٫\/]/g, '.').replace(/[^\d.-]/g, '');
            const [whole, ...rest] = plain.replace(/(?!^)-/g, '').split('.');
            return whole + (rest.length ? '.' + rest.join('') : '');
        }
     }"
     x-on:input.capture="
        const el = $event.target, value = clean(el.value);
        if (value !== el.value) {
            const at = clean(el.value.slice(0, el.selectionStart)).length;
            el.value = value;
            el.setSelectionRange(at, at);
        }
     ">
    <x-ui.input type="text" inputmode="decimal" autocomplete="off" :ltr="true" :attributes="$attributes"/>
</div>

{{-- Payment method list + gateway picker, shared by booking-pay-sheet and invoice-pay-sheet (same clientPaymentModal() state:
     method, subItem, currentSubItems, selectMethod()). Needs $availablePaymentMethods.
     Methods: one compact radio row each. Gateways: a segment for up to 3, wrapping radio chips for 4 or more (long names never get cut). --}}
@php
    $methodIcons = [
        'online' => 'M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9',
        'transfer' => 'M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z',
        'pos' => 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z',
        'installment' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'cod' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
    ];
//    $methodHints = ['online' => 'اتصال فوری به درگاه شاپرک', 'transfer' => 'کارت به کارت یا انتقال شبا و ثبت رسید', 'pos' => 'پرداخت حضوری از طریق کارتخوان', 'installment' => 'تسویه به صورت اقساطی'];
@endphp
<div class="space-y-2" role="radiogroup" aria-labelledby="pay-method-label">
    @foreach($availablePaymentMethods as $mId => $mLabel)
        <button type="button" role="radio" @click="selectMethod('{{ $mId }}')" :aria-checked="(method === '{{ $mId }}').toString()"
                class="flex w-full items-center gap-3 rounded-2xl p-2.5 pe-3.5 text-start transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary)"
                :class="method === '{{ $mId }}' ? 'bg-(--portal-tint) text-(--portal-tint-ink) ring-2 ring-inset ring-(--portal-primary)' : 'bg-gray-50 text-gray-700 hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'">
            <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-white shadow-(--portal-shadow) dark:bg-gray-700">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $methodIcons[$mId] ?? $methodIcons['cod'] }}"/></svg>
            </span>
            <span class="min-w-0 flex-1 flex flex-col gap-2">
                <span class="block text-sm font-normal text-gray-900 dark:text-gray-100">{{ $mLabel }}</span>
{{--                <span class="block truncate text-xs text-gray-500 dark:text-gray-400">{{ $methodHints[$mId] ?? 'پرداخت به صورت نقدی' }}</span>--}}
            </span>
            <span class="grid size-5 shrink-0 place-items-center rounded-full transition-colors" aria-hidden="true"
                  :class="method === '{{ $mId }}' ? 'bg-(--portal-primary) text-(--portal-on-primary)' : 'bg-white ring-2 ring-inset ring-gray-300 dark:bg-transparent dark:ring-gray-500'">
                <svg x-show="method === '{{ $mId }}'" class="size-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </span>
        </button>
    @endforeach
</div>
<div x-show="method === 'online' && currentSubItems.length > 0" class="space-y-2.5">
    {{-- one gateway: nothing to choose, so no label; it shows checked with a box that can't be unchecked --}}
    <p x-show="currentSubItems.length > 1" id="pay-gateway-label" class="text-xs font-medium text-gray-700 dark:text-gray-300">درگاه پرداخت مورد نظر را انتخاب کنید:</p>
    <template x-if="currentSubItems.length === 1">
        <p class="inline-flex h-9 items-center gap-2 rounded-full bg-gray-100 ps-2 pe-3.5 text-xs font-medium text-gray-900 dark:bg-gray-800 dark:text-gray-100">
            <span class="grid size-5 place-items-center rounded-md bg-(--portal-primary) text-(--portal-on-primary)" role="checkbox" aria-checked="true" aria-disabled="true" :aria-label="currentSubItems[0].label">
                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </span>
            <span x-text="currentSubItems[0].label"></span>
        </p>
    </template>
    {{-- 2–3 gateways: segment, every option as wide as its own text (never cut or wrapped); scrolls sideways if it ever gets too wide --}}
    <x-portal.segment x-show="currentSubItems.length > 1 && currentSubItems.length <= 3" class="max-w-full">
        <template x-for="item in currentSubItems" :key="item.id">
            <button type="button" role="tab" @click="subItem = item.id" :aria-selected="(subItem === item.id).toString()"
                    class="flex-none whitespace-nowrap rounded-full px-3.5 py-2 text-xs font-medium transition-all duration-200 focus-visible:ring-2 focus-visible:ring-(--portal-primary)"
                    :class="subItem === item.id ? 'bg-white text-gray-900 shadow-(--portal-shadow) dark:bg-gray-700 dark:text-white' : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-100'"
                    x-text="item.label"></button>
        </template>
    </x-portal.segment>
    {{-- 4 or more: chips that wrap to a new line --}}
    <div x-show="currentSubItems.length > 3" class="flex flex-wrap gap-2" role="radiogroup" aria-labelledby="pay-gateway-label">
        <template x-for="item in currentSubItems" :key="item.id">
            <button type="button" role="radio" @click="subItem = item.id" :aria-checked="(subItem === item.id).toString()"
                    class="inline-flex h-9 items-center gap-1.5 whitespace-nowrap rounded-full px-3.5 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary)"
                    :class="subItem === item.id ? 'bg-(--portal-primary) text-(--portal-on-primary)' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'">
                <svg x-show="subItem === item.id" class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <span x-text="item.label"></span>
            </button>
        </template>
    </div>
</div>

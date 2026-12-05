{{-- Card-to-card step, shared by both pay sheets: title row with the bank picker on the end side (x-portal.dropdown; nothing when there is
     one account, the bank name is on the card), then the card graphic of the chosen account. Needs $bankAccounts; uses activeBankIndex / selectBank(). --}}
@php
    $bankNames = collect($bankAccounts)->values()->map(fn ($a) => $a['bank_name'] ?? 'بانک')->all();
@endphp
<div class="flex items-center justify-between gap-3">
    <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">انتخاب کارت / حساب مقصد</p>
    @if(count($bankAccounts) > 1)
        <x-portal.dropdown width="w-48" trigger-label="انتخاب بانک"
                           trigger-class="inline-flex h-9 items-center gap-1.5 rounded-full bg-gray-100 px-3.5 text-xs font-medium text-gray-900 transition-colors hover:bg-gray-200 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700">
            <x-slot:trigger>
                <span x-text="{{ \Illuminate\Support\Js::from($bankNames) }}[activeBankIndex] || ''">{{ $bankNames[0] ?? '' }}</span>
                <svg class="size-3.5 shrink-0 text-gray-500 transition-transform duration-200" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </x-slot:trigger>
            @foreach($bankAccounts as $index => $acc)
                @php $accId = $acc['id'] ?? ($acc['bank_name'] ?? ('acc_' . $index)); @endphp
                <x-portal.dropdown-item selected="activeBankIndex === {{ $index }}" x-on:click="selectBank({{ $index }}, '{{ $accId }}')">{{ $acc['bank_name'] ?? 'بانک' }}</x-portal.dropdown-item>
            @endforeach
        </x-portal.dropdown>
    @endif
</div>
@foreach($bankAccounts as $index => $acc)
    @php
        $ownerName = $acc['owner_name'] ?? ($acc['owner'] ?? ($acc['name'] ?? ''));
        $bankName = $acc['bank_name'] ?? 'بانک';
        $cardNumber = !empty($acc['card_number']) ? preg_replace('/[^0-9]/', '', $acc['card_number']) : '';
        $accountNumber = !empty($acc['account_number']) ? trim($acc['account_number']) : '';
        $ibanNumber = !empty($acc['iban']) ? trim($acc['iban']) : '';
    @endphp
    <x-portal.holo-card x-show="activeBankIndex === {{ $index }}" :bank="$bankName" :owner="$ownerName"
                        :card="$cardNumber" :account="$accountNumber" :iban="$ibanNumber" />
@endforeach

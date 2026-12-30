@php
    $summaryLabels = [
        'checkbox' => 'تأیید مطالعه مفاد',
        'hand_signature' => 'امضای دستی',
        'otp' => 'تأیید پیامکی OTP',
    ];
    $summaryVariants = [
        'checkbox' => 'emerald',
        'hand_signature' => 'indigo',
        'otp' => 'amber',
    ];

    $summarySteps = [];
    foreach ($stepsOrder ?? [] as $stepKey) {
        $meta = $stepCardsMeta[$stepKey] ?? null;
        if (! $meta) {
            continue;
        }
        if ($meta['enabled_val'] || $meta['required_val']) {
            $summarySteps[] = [
                'key' => $stepKey,
                'required' => (bool) $meta['required_val'],
            ];
        }
    }

    // ContractSigningService forces checkbox to be required when no method is required.
    if ($summarySteps === []) {
        $summarySteps[] = ['key' => 'checkbox', 'required' => true];
    }
@endphp

<x-ui.card
    title="خلاصه امضای پیش‌فرض سامانه"
    tip="این ترتیب و روش‌ها برای همه قالب‌هایی اعمال می‌شود که حالت امضای آن‌ها «پیش‌فرض سامانه» است."
    icon-tone="amber"
    body-class="p-4"
>
    <div class="flex flex-wrap items-center gap-1.5">
        @foreach($summarySteps as $step)
            <x-ui.badge :variant="$summaryVariants[$step['key']] ?? 'slate'">
                مرحله {{ $loop->iteration }}: {{ $summaryLabels[$step['key']] ?? $step['key'] }}
                ({{ $step['required'] ? 'اجباری' : 'اختیاری' }})
            </x-ui.badge>
            @if(! $loop->last)
                <span class="text-gray-400 dark:text-gray-500">←</span>
            @endif
        @endforeach
    </div>
</x-ui.card>

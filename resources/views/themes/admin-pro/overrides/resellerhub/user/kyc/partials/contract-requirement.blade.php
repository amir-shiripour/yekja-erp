@if(!empty($requiredContract))
    @php
        $contractStatus = [
            'draft' => ['label' => 'پیش‌نویس', 'variant' => 'gray'],
            'active' => ['label' => 'در انتظار امضا', 'variant' => 'amber'],
            'pending_signature' => ['label' => 'در انتظار امضا', 'variant' => 'amber'],
            'signed' => ['label' => 'امضا شده', 'variant' => 'emerald'],
            'cancelled' => ['label' => 'لغو شده', 'variant' => 'rose'],
        ][$requiredContract->status] ?? ['label' => $requiredContract->status, 'variant' => 'gray'];
        $contractSigned = $requiredContract->status === 'signed';
        $tile = 'min-w-0 p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/50';
    @endphp
    <x-ui.card title="قرارداد الزامی این مرحله" icon-tone="sky" body-class="p-4 sm:p-6"
               tip="پیش از تایید این درخواست، قرارداد باید توسط کاربر امضا شود.">
        <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg></x-slot:icon>
        <x-slot:actions><x-ui.badge :variant="$contractStatus['variant']" dot>{{ $contractStatus['label'] }}</x-ui.badge></x-slot:actions>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <div class="{{ $tile }}">
                <span class="block text-[11px] text-gray-500 dark:text-gray-400">شماره قرارداد</span>
                <span class="mt-1.5 block text-sm font-bold text-gray-900 dark:text-white break-words">{{ $requiredContract->contract_number }}</span>
            </div>
            <div class="{{ $tile }}">
                <span class="block text-[11px] text-gray-500 dark:text-gray-400">عنوان</span>
                <span class="mt-1.5 block text-sm font-bold text-gray-900 dark:text-white break-words">{{ $requiredContract->title }}</span>
            </div>
            @if($requiredContract->signed_at)
                <div class="{{ $tile }}">
                    <span class="block text-[11px] text-gray-500 dark:text-gray-400">تاریخ امضا</span>
                    <span class="mt-1.5 block text-sm font-bold text-gray-900 dark:text-white tabular-nums">{{ $formatJalali($requiredContract->signed_at, 'Y/m/d H:i') }}</span>
                </div>
            @endif
        </div>

        <x-slot:footer>
            <p class="{{ $contractSigned ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                {{ $contractSigned ? 'قرارداد امضا شده و شرط این مرحله برآورده است.' : 'تایید این مرحله تا زمان امضای قرارداد مسدود است.' }}
            </p>
            @if(\Illuminate\Support\Facades\Route::has('user.contracts.show'))
                <x-ui.link-button :href="route('user.contracts.show', $requiredContract->id)" target="_blank" rel="noopener noreferrer" class="max-sm:w-full max-sm:justify-center">مشاهده قرارداد</x-ui.link-button>
            @endif
        </x-slot:footer>
    </x-ui.card>
@endif

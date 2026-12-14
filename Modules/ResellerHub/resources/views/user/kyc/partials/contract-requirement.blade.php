@if(!empty($requiredContract))
    @php
        $contractStatus = [
            'draft' => ['label' => 'پیش‌نویس', 'variant' => 'slate'],
            'active' => ['label' => 'در انتظار امضا', 'variant' => 'amber'],
            'pending_signature' => ['label' => 'در انتظار امضا', 'variant' => 'amber'],
            'signed' => ['label' => 'امضا شده', 'variant' => 'emerald'],
            'cancelled' => ['label' => 'لغو شده', 'variant' => 'rose'],
        ][$requiredContract->status] ?? ['label' => $requiredContract->status, 'variant' => 'slate'];
    @endphp
    <section
        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-6 space-y-4">
        <div class="flex items-center gap-3 pb-3 border-b border-gray-100 dark:border-gray-700/60 flex-wrap">
            <span
                class="flex items-center justify-center w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </span>
            <div class="min-w-0">
                <h2 class="text-sm font-black text-gray-900 dark:text-white">قرارداد الزامی این مرحله</h2>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">پیش از تایید این درخواست، قرارداد باید
                    توسط کاربر امضا شود.</p>
            </div>
            <div class="mr-auto">
                <x-ui.badge :variant="$contractStatus['variant']" dot>{{ $contractStatus['label'] }}</x-ui.badge>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
            <div class="p-3.5 rounded-xl bg-sky-50/60 dark:bg-sky-950/20">
                <span class="block text-[11px] font-bold text-sky-700/80 dark:text-sky-300/80 mb-1">شماره قرارداد</span>
                <span class="font-black text-gray-900 dark:text-white">{{ $requiredContract->contract_number }}</span>
            </div>
            <div class="p-3.5 rounded-xl bg-sky-50/60 dark:bg-sky-950/20">
                <span class="block text-[11px] font-bold text-sky-700/80 dark:text-sky-300/80 mb-1">عنوان</span>
                <span class="font-bold text-gray-900 dark:text-white break-words">{{ $requiredContract->title }}</span>
            </div>
            @if($requiredContract->signed_at)
                <div class="p-3.5 rounded-xl bg-emerald-50/60 dark:bg-emerald-950/20">
                    <span class="block text-[11px] font-bold text-emerald-700/80 dark:text-emerald-300/80 mb-1">تاریخ امضا</span>
                    <span
                        class="font-bold text-gray-900 dark:text-white">{{ $formatJalali($requiredContract->signed_at, 'Y/m/d H:i') }}</span>
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            @if($requiredContract->status !== 'signed')
                <p class="text-xs font-bold text-amber-700 dark:text-amber-300">
                    تایید این مرحله تا زمان امضای قرارداد مسدود است.
                </p>
            @else
                <p class="text-xs font-bold text-emerald-700 dark:text-emerald-300">
                    قرارداد امضا شده و شرط این مرحله برآورده است.
                </p>
            @endif
            @if(\Illuminate\Support\Facades\Route::has('user.contracts.show'))
                <a href="{{ route('user.contracts.show', $requiredContract->id) }}" target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center justify-center h-10 px-4 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-black transition-colors">
                    مشاهده قرارداد
                </a>
            @endif
        </div>
    </section>
@endif

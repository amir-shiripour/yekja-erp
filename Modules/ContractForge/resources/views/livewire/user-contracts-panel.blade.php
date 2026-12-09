@php
    $toFa = static function ($value): string {
        return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], (string) $value);
    };
@endphp

<div class="space-y-6">
    @if($successMessage)
        <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز" :dismissible="true">
            {{ $successMessage }}
        </x-ui.alert>
    @endif

    @if($errorMessage && ! $showContractModal)
        <x-ui.alert variant="error" title="خطا" :dismissible="true">
            {{ $errorMessage }}
        </x-ui.alert>
    @endif

    {{-- Header Summary --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 sm:p-5 rounded-2xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
        <div class="space-y-1">
            <h2 class="text-base font-black text-gray-900 dark:text-white flex items-center gap-2">
                <span>قراردادهای من</span>
                @if($pendingCount > 0)
                    <x-ui.badge variant="amber" size="sm" :dot="true">
                        {{ $toFa($pendingCount) }} در انتظار امضا
                    </x-ui.badge>
                @endif
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                مشاهده، چاپ، دریافت PDF و تأیید الکترونیکی قراردادهای صادرشده برای حساب کاربری شما
            </p>
        </div>
        <div class="text-xs font-bold text-gray-500 dark:text-gray-400 tabular-nums">
            مجموع: <span class="text-gray-900 dark:text-white">{{ $toFa($contracts->count()) }}</span> قرارداد
        </div>
    </div>

    @if($contracts->isEmpty())
        <x-ui.empty-state
            title="هنوز قراردادی برای شما ثبت نشده است"
            description="پس از صدور قرارداد جدید توسط سیستم یا مدیریت، در این بخش قابل مشاهده و امضا خواهد بود."
        />
    @else
        <div class="grid grid-cols-1 gap-4">
            @foreach($contracts as $contract)
                @php
                    $isSignable = in_array($contract->status, ['active', 'pending_signature'], true);
                    $statusBadge = match($contract->status) {
                        'signed' => ['label' => 'امضا شده', 'variant' => 'emerald'],
                        'pending_signature' => ['label' => 'در انتظار امضا', 'variant' => 'amber'],
                        'active' => ['label' => 'فعال (آماده امضا)', 'variant' => 'indigo'],
                        default => ['label' => $contract->status, 'variant' => 'slate'],
                    };
                    $createdFa = $contract->created_at
                        ? $toFa(\Morilog\Jalali\Jalalian::fromDateTime($contract->created_at)->format('Y/m/d H:i'))
                        : '—';
                    $signedFa = $contract->signed_at
                        ? $toFa(\Morilog\Jalali\Jalalian::fromDateTime($contract->signed_at)->format('Y/m/d H:i'))
                        : null;
                @endphp

                <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/60 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-black text-gray-900 dark:text-white tabular-nums">
                                {{ $toFa($contract->contract_number) }}
                            </span>
                            <x-ui.badge :variant="$statusBadge['variant']" size="sm" :dot="true">
                                {{ $statusBadge['label'] }}
                            </x-ui.badge>
                        </div>
                        <p class="text-xs font-semibold text-gray-700 dark:text-gray-200 truncate">
                            {{ $contract->title ?: ($contract->template->name ?? 'قرارداد') }}
                        </p>
                        <div class="flex flex-wrap items-center gap-3 text-[11px] text-gray-500 dark:text-gray-400 tabular-nums">
                            <span>صدور: {{ $createdFa }}</span>
                            @if($signedFa)
                                <span class="text-emerald-600 dark:text-emerald-400 font-semibold">امضا: {{ $signedFa }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <x-ui.action-button
                            type="button"
                            wire:click="openContract({{ $contract->id }})"
                            :variant="$isSignable ? 'indigo' : 'neutral'"
                            size="md"
                            :label="$isSignable ? 'مطالعه و امضا' : 'مشاهده متن'"
                        >
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </x-ui.action-button>

                        <x-ui.action-button
                            :href="route('user.contracts.print', $contract->id)"
                            target="_blank"
                            variant="neutral"
                            size="md"
                            title="چاپ قرارداد"
                        >
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                            </svg>
                        </x-ui.action-button>

                        <x-ui.action-button
                            :href="route('user.contracts.pdf', $contract->id)"
                            target="_blank"
                            variant="rose"
                            size="md"
                            title="دانلود PDF"
                        >
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                        </x-ui.action-button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Contract Preview & Sign Modal --}}
    @if($showContractModal && $viewingContract)
        @php
            $canSignModal = in_array($viewingContract->status, ['active', 'pending_signature'], true);
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-xs">
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-2xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
                {{-- Modal Header --}}
                <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-gray-100 dark:border-gray-700/70">
                    <div class="min-w-0">
                        <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate">
                            قرارداد شماره {{ $toFa($viewingContract->contract_number) }}
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate mt-0.5">
                            {{ $viewingContract->title ?: ($viewingContract->template->name ?? '') }}
                        </p>
                    </div>
                    <x-ui.action-button type="button" wire:click="closeContractModal" variant="neutral" size="sm" title="بستن">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </x-ui.action-button>
                </div>

                {{-- Modal Body --}}
                <div class="p-4 sm:p-6 overflow-y-auto flex-1 bg-gray-50/60 dark:bg-gray-900/40">
                    @if($errorMessage)
                        <div class="mb-4">
                            <x-ui.alert variant="error" title="خطا" :dismissible="false">
                                {{ $errorMessage }}
                            </x-ui.alert>
                        </div>
                    @endif

                    <div class="bg-white text-gray-900 rounded-xl border border-gray-200 p-4 sm:p-8 shadow-2xs overflow-x-auto">
                        {!! $viewingContract->rendered_body ?? '' !!}
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-700/70 bg-white dark:bg-gray-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    @if($canSignModal)
                        <x-ui.checkbox
                            wire:model.live="agreeTerms"
                            label="کلیه مفاد و پیوست‌های این قرارداد را مطالعه کرده و می‌پذیرم."
                            color="emerald"
                        />
                        <div class="flex items-center gap-2 shrink-0">
                            <x-ui.action-button type="button" wire:click="closeContractModal" variant="neutral" size="md" label="انصراف">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </x-ui.action-button>
                            <button
                                type="button"
                                wire:click="signContract"
                                wire:loading.attr="disabled"
                                class="h-9 inline-flex items-center justify-center gap-1.5 px-4 rounded-full bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs font-bold shadow-xs transition-all cursor-pointer"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>تأیید و امضای الکترونیکی</span>
                            </button>
                        </div>
                    @else
                        <div class="text-xs font-bold text-emerald-600 dark:text-emerald-400">
                            این قرارداد قبلاً تأیید و امضا شده است.
                        </div>
                        <x-ui.action-button type="button" wire:click="closeContractModal" variant="neutral" size="md" label="بستن">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </x-ui.action-button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>

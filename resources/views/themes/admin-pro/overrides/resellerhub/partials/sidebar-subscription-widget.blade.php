@if(isset($currentTenant) && $currentTenant && $currentTenant->reseller_id)
    @php
        try {
            $currentPkg = $currentTenant->package;
            // the customer's own package and its plan date decide, not the dates of old orders
            $hasActivePlan = $currentPkg && !$currentTenant->isExpired() && !$currentTenant->isPendingPayment() && !$currentTenant->isSuspended();
            $pkgName = $hasActivePlan ? $currentPkg->name : ($currentPkg?->name ?? 'بدون پکیج');
            $upgradeUrl = route('profile.show', ['active_tab' => 'package_upgrade']);
            $buttonLabel = $hasActivePlan ? 'ارتقای پکیج' : 'انتخاب و فعال‌سازی پکیج';
        } catch (Throwable $e) {
            $hasActivePlan = false;
            $pkgName = 'بدون پکیج';
            $upgradeUrl = '#';
            $buttonLabel = 'پکیج';
        }

        // identity check level, moved here from the pill at the top of the sidebar
        $kycLevel = (int) ($currentTenant->kyc_level ?? 0);
        $kycLabel = app(\Modules\ResellerHub\App\Services\Kyc\KycGateService::class)->currentTierLabel($currentTenant);
        $kycUrl = \Illuminate\Support\Facades\Route::has('tenant.kyc.index') ? route('tenant.kyc.index') : url('/user/kyc');
    @endphp

    {{-- Expanded view --}}
    <div x-show="!sidebarCollapsed"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="p-3 shrink-0 border-t border-gray-100 dark:border-gray-800/80">
        <div @class([
            'p-3.5 space-y-3 rounded-2xl border',
            'bg-indigo-50/60 dark:bg-indigo-950/40 border-indigo-100 dark:border-indigo-800/60' => $hasActivePlan,
            'bg-amber-50/60 dark:bg-amber-950/30 border-amber-200/80 dark:border-amber-800/60' => !$hasActivePlan,
        ])>
            <div class="flex items-start gap-1.5 text-[11px] font-bold text-gray-700 dark:text-gray-300">
                @if($hasActivePlan)
                    <svg class="w-3.5 h-3.5 mt-0.5 shrink-0 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span class="shrink-0 leading-[18px]">پکیج:</span>
                    <x-ui.clamp class="flex-1" text-class="leading-[18px]" :title="$pkgName">{{ $pkgName }}</x-ui.clamp>
                @else
                    <svg class="w-3.5 h-3.5 mt-0.5 shrink-0 text-rose-600 dark:text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span class="leading-[18px]">فاقد پکیج فعال</span>
                @endif
            </div>

            <div class="flex items-start justify-between gap-2 pt-3 border-t border-gray-200/70 dark:border-gray-700/60 text-[11px] font-bold">
                <span class="flex items-start gap-1.5 min-w-0">
                    <svg @class(['w-3.5 h-3.5 mt-0.5 shrink-0', 'text-emerald-600 dark:text-emerald-400' => $kycLevel > 0, 'text-amber-600 dark:text-amber-400' => $kycLevel <= 0]) fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                    <span class="min-w-0 leading-[18px] line-clamp-2 wrap-anywhere text-gray-700 dark:text-gray-300" title="{{ $kycLabel }}">{{ $kycLabel }}</span>
                </span>
                <x-ui.link-button :href="$kycUrl" tone="gray" :arrow="false" class="px-2! py-0.5! rounded-lg! text-[10px]! font-medium! text-gray-500! dark:text-gray-400! bg-gray-500/10! hover:bg-gray-500/20!">{{ $kycLevel > 0 ? 'مدیریت' : 'احراز هویت' }}</x-ui.link-button>
            </div>

            <x-ui.link-button :href="$upgradeUrl" variant="solid" :arrow="false" class="w-full h-9 justify-center">
                <span class="inline-flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.3" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    {{ $buttonLabel }}
                </span>
            </x-ui.link-button>
        </div>
    </div>

    {{-- Collapsed view (icon button with tooltip) --}}
    <div x-show="sidebarCollapsed"
         class="p-2.5 shrink-0 border-t border-gray-100 dark:border-gray-800/80 flex items-center justify-center">
        <a href="{{ $upgradeUrl }}"
           class="w-10 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 shadow-indigo-600/20 hover:shadow-indigo-600/35 active:scale-95 text-white flex items-center justify-center shadow-md hover:scale-105 transition-all duration-300"
           title="{{ $buttonLabel }} ({{ $hasActivePlan ? $pkgName : 'فاقد پکیج' }})">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.3"
                      d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
            </svg>
        </a>
    </div>
@endif

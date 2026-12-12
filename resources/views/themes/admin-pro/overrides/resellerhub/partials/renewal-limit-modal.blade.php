@php
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    $initialRenewalLimit = session('renewal_limit_payload');
@endphp

{{-- x-data stays on a plain div: Blade does not compile @js() inside component-tag attributes --}}
<div x-data="resellerRenewalLimitModalHandler(@js($initialRenewalLimit))"
     @keydown.escape.window="closeModal()"
     @open-renewal-limit-modal.window="openModal($event.detail)">
<x-ui.modal show="isOpen" close="closeModal()" max-width="max-w-lg" z-index="z-[9999]"
            aria-labelledby="renewal-limit-modal-title" role="dialog" aria-modal="true" dir="rtl">

    <div class="flex items-start justify-between gap-3">
        <div class="flex items-start gap-3 min-w-0">
            <span class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </span>
            <div class="space-y-1">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 animate-pulse"></span>
                    <span>سقف تمدید دوره‌های آتی</span>
                </div>
                <h3 id="renewal-limit-modal-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                    اشتراک شما در حال حاضر فعال و معتبر است
                </h3>
            </div>
        </div>
        <button type="button" @click="closeModal()" title="بستن" aria-label="بستن"
                class="w-8 h-8 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

        {{-- Explanatory Message Box --}}
        <div
            class="p-4 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/20 space-y-2">
            <div class="flex flex-wrap items-center gap-2 text-indigo-900 dark:text-indigo-200 font-bold text-xs">
                <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24"
                     stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>امکان تمدید زودهنگام بیشتر وجود ندارد</span>
            </div>
            <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed"
               x-text="payload?.message || 'طبق تنظیمات سامانه، امکان تمدید متوالی برای دوره‌های آتی بیشتر از سقف مجاز وجود ندارد. اشتراک شما همچنان دارای اعتبار معتبر است.'">
            </p>
        </div>

        {{-- Subscription Information Card --}}
        <div
            class="rounded-xl p-4 bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60 space-y-2.5 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-1.5 pb-2 border-b border-gray-200/60 dark:border-gray-700/60">
                <span class="text-gray-500 dark:text-gray-400 font-medium">سازمان / سامانه:</span>
                <strong class="font-bold text-gray-900 dark:text-white"
                        x-text="payload?.tenant_name || 'سامانه ابری'"></strong>
            </div>

            <template x-if="payload?.package_name">
                <div
                    class="flex flex-wrap items-center justify-between gap-1.5 pb-2 border-b border-gray-200/60 dark:border-gray-700/60">
                    <span class="text-gray-500 dark:text-gray-400 font-medium">پلن اشتراکی فعال:</span>
                    <span class="font-bold text-indigo-600 dark:text-indigo-400"
                          x-text="payload.package_name"></span>
                </div>
            </template>

            <template x-if="payload?.expires_at_jalali">
                <div
                    class="flex flex-wrap items-center justify-between gap-1.5 pb-2 border-b border-gray-200/60 dark:border-gray-700/60">
                    <span class="text-gray-500 dark:text-gray-400 font-medium">اعتبار فعلی تا تاریخ:</span>
                    <span class="font-black text-emerald-600 dark:text-emerald-400 dir-ltr text-xs tabular-nums"
                          x-text="payload.expires_at_jalali"></span>
                </div>
            </template>

            <div class="flex flex-wrap items-center justify-between gap-1.5">
                <span class="text-gray-500 dark:text-gray-400 font-medium">سقف مجاز تمدید پیشاپیش:</span>
                <span
                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-xs font-bold bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-200"
                    x-text="payload?.max_cycles_label || (faNum(payload?.max_cycles || 1) + ' دوره آتی')"></span>
            </div>
        </div>

        {{-- Footer Action Buttons --}}
        <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
            @if(Route::has('tenant.subscription'))
                <a href="{{ route('tenant.subscription') }}"
                   class="inline-flex items-center justify-center w-full sm:w-auto h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer">
                    مشاهده جزئیات اشتراک
                </a>
            @elseif(Route::has('profile.show'))
                <a href="{{ route('profile.show', ['active_tab' => 'subscription']) }}"
                   class="inline-flex items-center justify-center w-full sm:w-auto h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer">
                    مشاهده جزئیات اشتراک
                </a>
            @else
                <span></span>
            @endif

            <button type="button"
                    @click="closeModal()"
                    class="w-full sm:w-auto h-11 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer">
                متوجه شدم
            </button>
        </div>
</x-ui.modal>
</div>

<script>
    function resellerRenewalLimitModalHandler(initialPayload = null) {
        return {
            isOpen: false,
            payload: initialPayload || null,

            init() {
                if (this.payload) {
                    this.openModal(this.payload);
                }
            },

            openModal(data) {
                this.payload = data || {};
                this.isOpen = true;
            },

            closeModal() {
                this.isOpen = false;
            },

            faNum(str) {
                if (window.faNum) return window.faNum(str);
                return (str !== null && str !== undefined)
                    ? String(str).replace(/\d/g, d => String.fromCharCode(d.charCodeAt(0) + 1728))
                    : '';
            }
        };
    }

    window.openRenewalLimitModal = function (payload) {
        window.dispatchEvent(new CustomEvent('open-renewal-limit-modal', {detail: payload}));
    };
</script>

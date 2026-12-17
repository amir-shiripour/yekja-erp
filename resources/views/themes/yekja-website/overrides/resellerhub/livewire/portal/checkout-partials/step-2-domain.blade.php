{{-- Ported from the CRM tenant wizard (admin-pro create-wizard/step-1-identity) and bound to the checkout's Livewire state. Subdomain only: custom domain is not offered here. --}}
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-0 space-y-5 sm:space-y-0">
    <div class="flex flex-wrap items-center justify-between gap-1 sm:px-6 sm:py-4 sm:border-b border-gray-100 dark:border-gray-700/50">
        <div class="flex items-start gap-3 min-w-0">
            <div class="text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                </svg>
            </div>
            <div class="flex items-center gap-1.5 flex-wrap min-w-0">
                <h3 class="text-sm font-black text-gray-900 dark:text-white">آدرس و دامنه دسترسی به سامانه <span class="text-red-500">*</span></h3>
                <x-ui.info-tip title="آدرس ورود" text="سامانه بدون نیاز به تنظیمات DNS، بلافاصله آماده استفاده خواهد بود."/>
            </div>
        </div>
    </div>

<div class="sm:p-6">
        <div class="space-y-4">
            <div>
                <div class="flex items-center gap-1.5 mb-2">
                    <x-resellerhub::label class="!mb-0">شناسه و مسیر اختصاصی سامانه <span class="text-red-500 font-bold">*</span></x-resellerhub::label>
                    <x-ui.info-tip title="شناسه و مسیر اختصاصی" text="این آدرس مستقیم ورود شما و همکارانتان به سامانه است."/>
                </div>
                <div dir="ltr" @class([
                    'flex items-center rounded-xl bg-gray-50/80 dark:bg-gray-900/60 border focus-within:ring-4 focus-within:ring-indigo-500/15 focus-within:border-indigo-500 transition overflow-hidden',
                    'border-emerald-500 ring-1 ring-emerald-500/30' => $domainSuccess && !$domainError,
                    'border-red-500 ring-1 ring-red-500/30' => $domainError,
                    'border-gray-200 dark:border-gray-700' => !$domainError && !$domainSuccess,
                ])>
                    <span dir="ltr" class="px-4 py-3 text-xs sm:text-sm text-gray-500 dark:text-gray-400 select-none bg-gray-100/80 dark:bg-gray-800 border-r border-gray-200 dark:border-gray-700 font-medium whitespace-nowrap shrink-0 flex items-center">
                        <bdi dir="ltr">{{ $baseDomain }}/</bdi>
                    </span>
                    <input type="text" wire:model.live.debounce.400ms="subdomain" placeholder="company"
                           aria-invalid="{{ $domainError ? 'true' : 'false' }}"
                           class="flex-1 min-w-0 px-4 py-3 bg-transparent border-0 text-xs sm:text-sm text-left focus:ring-0 text-gray-900 dark:text-white placeholder-gray-400">
                    <span id="checkout-subdomain-url" class="hidden">{{ $urlScheme }}{{ $baseDomain }}/{{ $subdomain }}</span>
                    @if($subdomain)
                        <div class="pe-2 shrink-0">
                            <x-ui.copy-button target-id="checkout-subdomain-url" icon-only/>
                        </div>
                    @endif
                </div>

                <div class="mt-2 text-xs flex items-center gap-1.5">
                    <span wire:loading.flex wire:target="subdomain" class="text-gray-400 items-center gap-1">
                        <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        در حال بررسی آزاد بودن شناسه آدرس...
                    </span>
                    <span wire:loading.remove wire:target="subdomain">
                        @if($domainError)
                            <span class="text-red-500 flex items-center gap-1.5 font-bold">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                {{ $domainError }}
                            </span>
                        @elseif($domainSuccess)
                            <span class="text-emerald-600 dark:text-emerald-400 flex items-center gap-1 font-bold">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                {{ $domainSuccess }}
                            </span>
                        @else
                            <span class="text-gray-400">حروف کوچک انگلیسی، اعداد و خط تیره مجاز است (مثال: <span class="text-indigo-500 font-bold">company</span>)</span>
                        @endif
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

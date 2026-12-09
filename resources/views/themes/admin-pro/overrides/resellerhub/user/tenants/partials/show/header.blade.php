@php
    $isSuperAdmin = $isSuperAdmin ?? (auth()->user() && method_exists(auth()->user(), 'hasRole') && auth()->user()->hasRole('super-admin'));
@endphp
{{-- Header (admin-pro hero box): title on its own row on mobile, icon-only buttons below --}}
<header
    class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-6">
        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
            <span
                class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0 text-sm sm:text-lg font-black">
                {{ mb_substr($tenant->name ?: $tenant->subdomain, 0, 1) }}
            </span>
            <div class="min-w-0">
                <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                    {{ $tenant->name }}
                </h1>
            </div>
        </div>

        <div class="flex items-center justify-start sm:justify-end gap-2 shrink-0 flex-wrap">
            {{-- Back to list --}}
            <a href="{{ route('reseller.dashboard') }}"
               title="بازگشت به لیست" aria-label="بازگشت به لیست"
               class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors whitespace-nowrap">
                <svg class="w-4 h-4 rtl:rotate-180 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span class="hidden sm:inline">بازگشت به لیست</span>
            </a>

            {{-- Edit --}}
            <a href="{{ route('reseller.tenants.edit', $tenant->id) }}"
               title="ویرایش سامانه" aria-label="ویرایش سامانه"
               class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/40 dark:hover:bg-amber-900/50 border border-amber-200/80 dark:border-amber-800/60 text-amber-700 dark:text-amber-300 text-xs sm:text-sm font-bold transition-colors whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                <span class="hidden sm:inline">ویرایش سامانه</span>
            </a>

            @if($isSuperAdmin)
                {{-- SQL Dump --}}
                <a href="{{ route('reseller.tenants.export-sql', $tenant->id) }}"
                   title="استخراج دیتابیس اختصاصی این سامانه" aria-label="دانلود SQL Dump"
                   class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 border border-emerald-200/80 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 text-xs sm:text-sm font-bold transition-colors whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span class="hidden sm:inline">دانلود SQL Dump</span>
                </a>
            @endif

            {{-- Hard delete --}}
            <button type="button"
                    @click="openTenantDeleteModal({
                        id: {{ $tenant->id }},
                        name: '{{ addslashes($tenant->name ?: $tenant->subdomain) }}',
                        subdomain: '{{ addslashes($displayUrl) }}',
                        delete_url: '{{ route('reseller.tenants.destroy', $tenant->id) }}'
                    })"
                    title="{{ __('resellerhub::messages.tenants.delete_tooltip') }}"
                    aria-label="{{ __('resellerhub::messages.tenants.delete_action') }}"
                    class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 border border-rose-200/80 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 text-xs sm:text-sm font-bold transition-colors cursor-pointer whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                <span class="hidden sm:inline">{{ __('resellerhub::messages.tenants.delete_action') }}</span>
            </button>

            {{-- Primary: login to tenant (or waiting-for-payment notice) --}}
            <template x-if="status === 'pending_payment'">
                <span title="ورود به سامانه پس از پرداخت و تسویه فاکتور امکان‌پذیر خواهد بود"
                      class="inline-flex items-center justify-center gap-1.5 h-9 sm:h-auto px-3 sm:px-4 sm:py-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200/80 dark:border-amber-800/60 text-amber-700 dark:text-amber-300 text-xs sm:text-sm font-bold whitespace-nowrap">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    <span>در انتظار تسویه</span>
                </span>
            </template>
            <template x-if="status !== 'pending_payment'">
                <form method="POST" action="{{ route('reseller.tenants.login-as', $tenant->id) }}" target="_blank" class="m-0">
                    @csrf
                    <button type="submit"
                            title="ورود به سامانه" aria-label="ورود به سامانه"
                            class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs shadow-indigo-600/20 transition-all active:scale-95 cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                        </svg>
                        <span class="hidden sm:inline">ورود به سامانه</span>
                    </button>
                </form>
            </template>
        </div>
    </div>
</header>

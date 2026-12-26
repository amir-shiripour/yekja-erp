@php
    $isSuperAdmin = $isSuperAdmin ?? (auth()->user() && method_exists(auth()->user(), 'hasRole') && auth()->user()->hasRole('super-admin'));
@endphp
{{-- Header (admin-pro hero box): labelled buttons on desktop, one kebab menu on mobile --}}
<header
    class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all">
    <div class="flex flex-wrap max-sm:flex-nowrap items-center justify-between gap-3 sm:gap-x-6">
        <div class="flex items-center gap-2 sm:gap-3 min-w-0 grow basis-64">
            <x-ui.back-button :href="route('reseller.tenants.index')" label="بازگشت به لیست" />

            <div class="min-w-0 flex-1">
                <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                    {{ $tenant->name }}
                </h1>
            </div>
        </div>

        @php
            // hero buttons (desktop); on mobile every action lives in the kebab below
            $heroBtn = $lbIcon . ' py-2';
            $heroDeleteClick = "openTenantDeleteModal({ id: " . $tenant->id . ", name: '" . addslashes($tenant->name ?: $tenant->subdomain) . "', subdomain: '" . addslashes($displayUrl) . "', delete_url: '" . route('reseller.tenants.destroy', $tenant->id) . "' })";
        @endphp
        <x-ui.kebab-menu class="sm:hidden" label="عملیات سامانه" width="w-56">
            <x-portal.dropdown-item icon="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"
                                    x-show="status !== 'pending_payment'"
                                    x-on:click="document.getElementById('tenant-login-form')?.requestSubmit()">ورود به سامانه</x-portal.dropdown-item>
            <x-portal.dropdown-item icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" x-show="status === 'pending_payment'" disabled
                                    class="opacity-60 cursor-default">در انتظار تسویه</x-portal.dropdown-item>
            <x-portal.dropdown-item icon="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                    :href="route('reseller.tenants.edit', $tenant->id)">ویرایش سامانه</x-portal.dropdown-item>
            @if($isSuperAdmin)
                <x-portal.dropdown-item icon="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"
                                        :href="route('reseller.tenants.export-sql', $tenant->id)">دانلود SQL Dump</x-portal.dropdown-item>
            @endif
            <x-portal.dropdown-item icon="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                    :danger="true" :x-on:click="$heroDeleteClick">{{ __('resellerhub::messages.tenants.delete_action') }}</x-portal.dropdown-item>
        </x-ui.kebab-menu>
        <div class="max-sm:hidden flex items-center justify-end gap-2 flex-wrap ms-auto">
            <x-ui.link-button :href="route('reseller.tenants.edit', $tenant->id)" tone="amber" :arrow="false" :class="$heroBtn"
                              title="ویرایش سامانه" aria-label="ویرایش سامانه">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span>ویرایش سامانه</span>
            </x-ui.link-button>

            @if($isSuperAdmin)
                <x-ui.link-button :href="route('reseller.tenants.export-sql', $tenant->id)" tone="emerald" :arrow="false" :class="$heroBtn"
                                  title="استخراج دیتابیس اختصاصی این سامانه" aria-label="دانلود SQL Dump">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>دانلود SQL Dump</span>
                </x-ui.link-button>
            @endif

            <x-ui.link-button tone="rose" :arrow="false" :class="$heroBtn"
                              :x-on:click="$heroDeleteClick"
                              :title="__('resellerhub::messages.tenants.delete_tooltip')"
                              :aria-label="__('resellerhub::messages.tenants.delete_action')">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                <span>{{ __('resellerhub::messages.tenants.delete_action') }}</span>
            </x-ui.link-button>

            {{-- Primary: login to tenant (or waiting-for-payment notice) --}}
            <template x-if="status === 'pending_payment'">
                <x-ui.badge variant="amber" dot size="md" title="ورود به سامانه پس از پرداخت و تسویه فاکتور امکان‌پذیر خواهد بود">در انتظار تسویه</x-ui.badge>
            </template>
            <template x-if="status !== 'pending_payment'">
                <form id="tenant-login-form" method="POST" action="{{ route('reseller.tenants.login-as', $tenant->id) }}" target="_blank" class="m-0">
                    @csrf
                    <x-ui.link-button variant="solid" :arrow="false" :class="$heroBtn"
                                      x-on:click="$el.closest('form').requestSubmit()" data-prevent-double-click
                                      title="ورود به سامانه" aria-label="ورود به سامانه">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        <span>ورود به سامانه</span>
                    </x-ui.link-button>
                </form>
            </template>

        </div>
    </div>
</header>

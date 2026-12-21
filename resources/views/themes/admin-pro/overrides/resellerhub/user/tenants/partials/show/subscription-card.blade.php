<x-ui.card title="مشخصات فنی و اشتراک" class="h-full" body-class="p-4 sm:p-6 flex-1">
    <div class="space-y-4 text-xs sm:text-sm">
        <div class="flex justify-between items-center gap-3">
            <span class="text-gray-500 dark:text-gray-400 shrink-0 whitespace-nowrap">آدرس اختصاصی (مسیر):</span>
            <div class="inline-flex items-center gap-1.5 min-w-0 flex-row-reverse">
                <a href="//{{ $displayUrl }}" target="_blank" rel="noopener noreferrer"
                   class="text-indigo-600 dark:text-indigo-400 font-bold dir-ltr hover:underline truncate"
                   title="{{ $displayUrl }}">{{ $displayUrl }}</a>
                <x-ui.copy-button :text="$displayUrl" :class="$copyPlain . ' shrink-0'" />
            </div>
        </div>

        {{-- Custom Domain Section --}}
        <div x-show="!customDomain" class="flex justify-between items-center gap-3">
            <span class="text-gray-500 dark:text-gray-400 shrink-0 whitespace-nowrap">دامنه اختصاصی:</span>
            <x-ui.link-button :arrow="false" :class="$lbIcon" x-on:click="openDomainModal()">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>افزودن دامنه اختصاصی</span>
            </x-ui.link-button>
        </div>

        <div x-show="customDomain"
             class="p-4 rounded-2xl bg-indigo-50/60 dark:bg-indigo-950/20 space-y-3">
            <div class="flex flex-wrap max-sm:flex-nowrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="text-indigo-600 dark:text-indigo-400 shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <span class="text-xs text-gray-400 font-bold block">دامنه اختصاصی متصل شده:</span>
                        <div class="flex items-center gap-2 mt-0.5">
                            <a :href="'https://' + customDomain" target="_blank" rel="noopener noreferrer"
                               class="text-sm font-black text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300 dir-ltr truncate flex items-center gap-1">
                                <span id="tenant-custom-domain-text" x-text="customDomain"></span>
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                            <x-ui.copy-button target-id="tenant-custom-domain-text" :class="$copyPlain . ' shrink-0'" />
                        </div>
                    </div>
                </div>

                <x-ui.kebab-menu class="sm:hidden" size="sm" label="عملیات دامنه" width="w-56">
                    <x-portal.dropdown-item icon="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"
                                            x-on:click="openDomainModal()">ویرایش / تغییر دامنه</x-portal.dropdown-item>
                    <x-portal.dropdown-item icon="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                            :danger="true" x-on:click="domainRemoving = true">قطع اتصال و حذف دامنه</x-portal.dropdown-item>
                </x-ui.kebab-menu>
                <div class="max-sm:hidden flex items-center gap-2 ms-auto">
                <x-ui.link-button tone="amber" :arrow="false" :class="$lbIcon" x-on:click="openDomainModal()">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                    </svg>
                    <span>ویرایش / تغییر دامنه</span>
                </x-ui.link-button>
                <x-ui.delete-button x-on:confirmed="removeCustomDomain()" title="قطع اتصال و حذف دامنه اختصاصی" />
                </div>
            </div>
            <div
                class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-indigo-100 dark:border-indigo-900/40 text-xs">
                <div class="flex items-center gap-2 mb-2">
                    <span class="text-gray-400 font-bold">وضعیت اتصال DNS:</span>
                    <template x-if="dnsChecking">
                        <span class="text-gray-400 flex items-center gap-1 font-bold">
                            <svg class="w-3.5 h-3.5 animate-spin text-indigo-500" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            در حال استعلام DNS...
                        </span>
                    </template>
                    <template x-if="!dnsChecking && dnsStatus === 'verified'">
                        <x-ui.badge variant="emerald" dot>متصل و تایید شده</x-ui.badge>
                    </template>
                    <template x-if="!dnsChecking && dnsStatus === 'pending'">
                        <x-ui.badge variant="amber" dot x-bind:title="dnsMessage">در انتظار انتشار DNS</x-ui.badge>
                    </template>
                    <template
                        x-if="!dnsChecking && (dnsStatus === 'unresolved' || dnsStatus === 'error' || dnsStatus === 'unavailable')">
                        <x-ui.badge variant="rose" dot x-bind:title="dnsMessage">عدم اتصال به سرور</x-ui.badge>
                    </template>
                </div>

                <div class="flex items-center gap-2 max-sm:w-full [&>*]:max-sm:flex-1 [&>*]:max-sm:justify-center [&>*>span]:max-sm:justify-center">
                    <x-ui.link-button :arrow="false" :class="$lbIcon" x-on:click="checkDns()" x-bind:disabled="dnsChecking"
                                      title="بررسی مجدد اتصال رکورد DNS">
                        <svg class="w-3 h-3 shrink-0" :class="dnsChecking ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>بررسی مجدد</span>
                    </x-ui.link-button>
                    <x-ui.link-button tone="gray" :arrow="false" class="bg-gray-200/80! hover:bg-gray-300/80! dark:bg-gray-700! dark:hover:bg-gray-600!" x-on:click="dnsModalOpen = true">راهنمای DNS</x-ui.link-button>
                </div>
            </div>
        </div>

        <div class="flex justify-between items-center gap-3">
            <span class="text-gray-500 dark:text-gray-400 shrink-0 whitespace-nowrap">برندینگ و تم سامانه:</span>
            @if($isCustomBranding)
                <span class="font-bold text-purple-600 dark:text-purple-400 flex items-center gap-1.5 text-xs text-end min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0 shadow-2xs"
                          style="background-color: {{ $brandPrimaryColor }};"></span>
                    وایت‌ لیبل اختصاصی ({{ $brandTitle ?: $tenant->name }})
                </span>
            @else
                <span class="font-medium text-gray-700 dark:text-gray-300 text-xs">برندینگ پیش‌ فرض نماینده</span>
            @endif
        </div>

        <div class="flex justify-between items-center gap-3">
            <span class="text-gray-500 dark:text-gray-400 shrink-0 whitespace-nowrap">تاریخ ساخت:</span>
            <span>{{ $tenant->created_at ? reseller_format_jalali($tenant->created_at, 'Y/m/d - H:i') : '—' }}</span>
        </div>

        <div class="flex justify-between items-center gap-3">
            <span class="text-gray-500 dark:text-gray-400 shrink-0 whitespace-nowrap">تاریخ انقضای اشتراک:</span>
            @if($tenant->package && !$tenant->package->getPriceTypeEnum()->hasRenewal())
                <span class="font-bold text-xs {{ $tenant->package->getPriceTypeEnum()->textClass() }}">
                    {{ $tenant->package->getPriceTypeEnum()->licenseBadgeLabel() }}
                </span>
            @else
                <span class="font-bold text-amber-600 dark:text-amber-400" x-text="faNum(expiresAt)"></span>
            @endif
        </div>
    </div>
    @if($tenant->isPendingPayment() || !$tenant->package || $tenant->package->getPriceTypeEnum()->hasRenewal())
    <x-slot:footer>
        @if($tenant->isPendingPayment())
            <div
                class="w-full h-10 px-5 bg-amber-50/70 dark:bg-amber-950/30 text-amber-800 dark:text-amber-300 text-xs font-bold rounded-xl flex items-center justify-center gap-2">
                <span>سامانه در انتظار پرداخت و تسویه فاکتور است</span>
            </div>
        @else
            <x-ui.link-button variant="solid" :arrow="false" x-on:click="openRenewModal()"
                              :class="$lbIcon . ' w-full h-10 justify-center'">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>تمدید سفارش</span>
            </x-ui.link-button>
        @endif
    </x-slot:footer>
    @endif
</x-ui.card>

@php
    $mode = $mode ?? 'package';
    $currencyLabel = $currencyLabel ?? 'تومان';
    // keeps the minus sign attached to the left of the number inside RTL text
    $signedMoney = '[&>.tabular-nums]:inline-block [&>.tabular-nums]:[direction:ltr]';
    $itemTypeBadges = [
        "item.item_type === 'package'" => ['indigo', 'پکیج اصلی'],
        "item.item_type === 'setup_fee'" => ['amber', 'راه‌اندازی'],
        "!['package', 'setup_fee'].includes(item.item_type)" => ['emerald', 'ماژول'],
    ];
@endphp

<div @keydown.escape.window="if (typeof quickSubModalOpen !== 'undefined' && quickSubModalOpen) { quickSubModalOpen = false; } else { closeQuickProvision(); }">
<x-ui.modal show="quickProvisionModalOpen"
            close="if (typeof quickSubModalOpen === 'undefined' || !quickSubModalOpen) closeQuickProvision()"
            max-width="max-w-3xl" role="dialog" aria-modal="true" aria-labelledby="quick-provision-modal-title">
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="text-indigo-600 dark:text-indigo-400 shrink-0">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"/>
                </svg>
            </span>
            <div class="flex items-center gap-2 flex-wrap min-w-0">
                @if($mode === 'subaccount')
                    <h3 id="quick-provision-modal-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                        ساخت سریع سامانه برای این کاربر
                    </h3>
                @else
                    <h3 id="quick-provision-modal-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                        راه‌اندازی سریع سامانه با این پکیج
                    </h3>
                    <x-ui.badge variant="indigo" class="max-w-full [&>span]:truncate" x-bind:title="selectedPackage?.name"><span x-text="selectedPackage?.name"></span></x-ui.badge>
                @endif
            </div>
        </div>
        <button type="button" @click="closeQuickProvision()" :disabled="submitting" aria-label="بستن"
                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors cursor-pointer shrink-0 disabled:opacity-40">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <div class="space-y-6 pt-4 border-t border-gray-100 dark:border-gray-700/60"
         x-effect="if (generalError) $nextTick(() => setTimeout(() => window.ykFormErrors?.show($el, null, true) || $el.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50))">
            <template x-if="generalError">
                <div
                    class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/50 text-rose-700 dark:text-rose-300 text-xs sm:text-sm space-y-1">
                    <div class="font-bold flex items-center gap-2">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span x-text="generalError"></span>
                    </div>
                    <template x-if="Object.keys(formErrors).length > 0">
                        <ul class="list-disc list-inside space-y-0.5 ms-4 text-xs">
                            <template x-for="(errList, field) in formErrors" :key="field">
                                <li x-text="errList[0]"></li>
                            </template>
                        </ul>
                    </template>
                </div>
            </template>
            <template x-if="createdTenant">
                <div class="flex flex-col gap-4 mb-0!">
                    <div class="flex items-center gap-2 p-2 md:p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-300">
                        <svg class="size-4 md:size-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <h4 class="text-sm font-black">تبریک! سامانه با موفقیت راه‌اندازی شد</h4>
                    </div>

                    {{-- Login address: label on the right, address on the left with the copy button on its right --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-x-6 gap-y-2 p-4 rounded-2xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/50">
                        <span class="shrink-0 text-[11px] font-bold text-gray-500 dark:text-gray-400">آدرس اختصاصی ورود به سامانه</span>
                        <div class="min-w-0 flex items-center justify-end gap-2">
                            <x-ui.copy-button target-id="quick-provision-url" class="shrink-0" />
                            <a id="quick-provision-url" :href="createdTenant.sso_login_url || createdTenant.url" target="_blank" dir="ltr"
                               class="min-w-0 text-xs sm:text-sm font-bold text-indigo-600 dark:text-indigo-400 hover:underline break-all text-left"
                               x-text="createdTenant.direct_url || createdTenant.url"></a>
                        </div>
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-4">
                        @foreach ([
                            'سامانه' => 'createdTenant.name',
                            'خریدار سامانه' => "(typeof selectedSubAccount !== 'undefined' && selectedSubAccount ? selectedSubAccount.name : '') || createdTenant.sub_account_name || '—'",
                            'مدت اعتبار اشتراک' => 'durationLabel',
                        ] as $label => $expr)
                            <div class="min-w-0 flex sm:flex-col items-baseline sm:items-stretch max-sm:justify-between gap-x-4 gap-y-1.5 px-4 py-3 rounded-2xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/50">
                                <dt class="shrink-0 text-[11px] font-bold text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                                <dd class="min-w-0 text-xs font-black text-gray-900 dark:text-white break-words max-sm:text-end" x-text="{{ $expr }}"></dd>
                            </div>
                        @endforeach
                    </dl>

                    {{-- Invoice and order (either can be missing) --}}
                    <template x-if="createdInvoice || createdOrder">
                        <div class="grid grid-cols-1 gap-4" :class="createdInvoice && createdOrder ? 'sm:grid-cols-2' : ''">
                            <template x-if="createdInvoice">
                                <div class="min-w-0 flex flex-col gap-6 p-4 rounded-2xl border border-gray-200 dark:border-gray-700">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="flex items-center gap-1.5 text-xs font-black text-gray-900 dark:text-white">
                                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            فاکتور صادر شده
                                        </span>
                                        <x-ui.badge variant="emerald" class="text-[10px]!" x-show="createdInvoice.status === 'paid'"><span x-text="createdInvoice.status_label || 'پرداخت شده'"></span></x-ui.badge>
                                        <x-ui.badge variant="amber" class="text-[10px]!" x-show="createdInvoice.status !== 'paid'"><span x-text="createdInvoice.status_label || 'در انتظار پرداخت'"></span></x-ui.badge>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 text-xs">
                                        <span class="text-gray-500 dark:text-gray-400">شماره فاکتور</span>
                                        <span class="min-w-0 font-bold text-gray-900 dark:text-white break-all" dir="ltr" x-text="createdInvoice.invoice_number"></span>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 text-xs">
                                        <span class="text-gray-500 dark:text-gray-400">مبلغ کل</span>
                                        <x-ui.money class="font-black text-gray-900 dark:text-white" expr="createdInvoice.total || createdInvoice.total_amount" :currency="$currencyLabel" />
                                    </div>
                                    <div class="mt-auto pt-1 flex items-center gap-2">
                                        <x-ui.link-button tone="emerald" :arrow="false" href="#" x-bind:href="createdInvoice.show_url" target="_blank" class="flex-1 justify-center py-2!">مشاهده فاکتور</x-ui.link-button>
                                        <x-ui.link-button tone="gray" :arrow="false" href="#" x-bind:href="createdInvoice.print_url" target="_blank" class="py-2!">چاپ</x-ui.link-button>
                                    </div>
                                </div>
                            </template>

                            <template x-if="createdOrder">
                                <div class="min-w-0 flex flex-col gap-6 p-4 rounded-2xl border border-gray-200 dark:border-gray-700">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="flex items-center gap-1.5 text-xs font-black text-gray-900 dark:text-white">
                                            <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                            سفارش ثبت شده
                                        </span>
                                        <x-ui.badge variant="indigo" class="text-[10px]!">فعال و تحویل‌شده</x-ui.badge>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 text-xs">
                                        <span class="text-gray-500 dark:text-gray-400">شماره سفارش</span>
                                        <span class="min-w-0 font-bold text-gray-900 dark:text-white break-all" dir="ltr" x-text="createdOrder.order_number"></span>
                                    </div>
                                    <div class="mt-auto pt-1 flex">
                                        <x-ui.link-button tone="indigo" :arrow="false" href="#" x-bind:href="createdOrder.show_url" target="_blank" class="flex-1 justify-center py-2!">مشاهده جزئیات سفارش</x-ui.link-button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- Next actions --}}
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2 pt-4 border-t border-gray-100 dark:border-gray-700/60 sm:[&>*]:flex-1 [&>*]:justify-center [&>*]:py-2.5!">
                        <x-ui.link-button variant="solid" :arrow="false" href="#" x-bind:href="createdTenant.sso_login_url || createdTenant.url" target="_blank">ورود مستقیم به پنل جدید</x-ui.link-button>
                        {{-- redirect_url points to the invoice when there is one, so link the tenant itself --}}
                        <x-ui.link-button tone="gray" :arrow="false" href="#" x-show="createdTenant.id" :data-base="route('reseller.tenants.index')" x-bind:href="$el.dataset.base + '/' + createdTenant.id">مشاهده در مدیریت سامانه‌ها</x-ui.link-button>
                    </div>
                </div>
            </template>
            <template
                x-if="!createdTenant">
                <form @submit.prevent="submitQuickProvision()" data-form-errors class="space-y-6 [&_input]:text-xs! [&_textarea]:text-xs! [&_input]:placeholder:text-[11px]! [&_textarea]:placeholder:text-[11px]!">

                    @if($mode === 'subaccount')
                        <div class="space-y-3">
                            <div class="flex items-center gap-2">
                                <span
                                    class="w-6 h-6 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-black text-xs flex items-center justify-center">۱</span>
                                <h4 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">
                                    کاربر سامانه
                                </h4>
                            </div>

                            <div
                                class="p-3.5 rounded-2xl bg-indigo-50/50 dark:bg-indigo-950/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span
                                        class="w-10 h-10 rounded-2xl bg-indigo-600 text-white font-black flex items-center justify-center shrink-0 text-sm shadow-xs">
                                        {{ isset($subAccount) ? mb_substr($subAccount->name, 0, 1, 'UTF-8') : 'U' }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="font-black text-gray-900 dark:text-white truncate">
                                            {{ $subAccount->name ?? '' }}
                                            @if(!empty($subAccount->company_name))
                                                <span class="text-gray-500 dark:text-gray-400 font-normal ms-1">({{ $subAccount->company_name }})</span>
                                            @endif
                                        </div>
                                        <div
                                            class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 flex items-center gap-3 flex-wrap">
                                            @if(!empty($subAccount->mobile))
                                                <span>شماره همراه: <strong class="text-gray-800 dark:text-gray-200">{{ reseller_fa_num($subAccount->mobile) }}</strong></span>
                                            @endif
                                            @if(!empty($subAccount->email))
                                                <span class="truncate">ایمیل: <span
                                                        dir="ltr" class="inline-block">{{ $subAccount->email }}</span></span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <x-ui.badge variant="indigo" class="self-start sm:self-auto shrink-0">
                                    کاربر ثبت‌ شده
                                </x-ui.badge>
                            </div>
                        </div>

                        {{-- SECTION 2: Select Software Package --}}
                        <div class="space-y-3 pt-3 border-t border-gray-100 dark:border-gray-700/60">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="w-6 h-6 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-black text-xs flex items-center justify-center">۲</span>
                                    <h4 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">
                                        انتخاب پکیج نرم‌افزاری <span class="text-rose-500">*</span>
                                    </h4>
                                </div>
                                <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400"
                                      x-text="selectedPackage ? selectedPackage.name : 'انتخاب نشده'"></span>
                            </div>

                            <div
                                class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-52 overflow-y-auto scrollbar-thin p-1">
                                <template x-for="pkg in packagesList" :key="pkg.id">
                                    <div @click="selectPackage(pkg)"
                                         class="p-3 rounded-xl border border-gray-100 dark:border-gray-700/50 transition-colors cursor-pointer flex items-center gap-3 select-none"
                                         :class="selectedPackage?.id === pkg.id
                                            ? 'bg-indigo-50 dark:bg-indigo-950/40'
                                            : 'bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700/40'">

                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center justify-between gap-1">
                                                <span class="font-black text-xs text-gray-900 dark:text-white"
                                                      x-text="pkg.name"></span>
                                                <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400"
                                                      x-text="faNum(pkg.modules_count || pkg.modules?.length || 0) + ' ماژول'"></span>
                                            </div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                                                <template x-if="pkg.price_type === 'one_time'">
                                                    <span><span x-text="formatPrice(pkg.one_time_price)"></span> {{ $currencyLabel }} یک‌باره</span>
                                                </template>
                                                <template x-if="pkg.price_type === 'free'">
                                                    <span class="text-emerald-600 font-bold">رایگان</span>
                                                </template>
                                                <template x-if="!pkg.price_type || pkg.price_type === 'subscription'">
                                                    <span><span x-text="formatPrice(pkg.yearly_price)"></span> {{ $currencyLabel }} سالانه</span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    @else
                        {{-- SECTION 1: Buyer (Sub-Account) Selection in Package Mode --}}
                        <div class="space-y-3">
                            <div
                                class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="w-6 h-6 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-black text-xs flex items-center justify-center">۱</span>
                                        <h4 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">
                                            انتخاب کاربر سامانه <span class="text-rose-500">*</span>
                                        </h4>
                                    </div>
                                </div>
                                <button type="button" @click="openQuickSubModal()"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 dark:hover:bg-indigo-900/60 text-indigo-600 dark:text-indigo-400 text-xs font-bold transition cursor-pointer shrink-0 ms-auto">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                              d="M12 4v16m8-8H4"/>
                                    </svg>
                                    <span>ایجاد کاربر جدید</span>
                                </button>
                            </div>

                            {{-- انتخاب کاربر: بارگذاری صفحه‌ای از سرور با اسکرول + جستجو — مثل ساخت سامانه --}}
                            <div class="rounded-xl" :data-invalid="formErrors.sub_account_id ? '' : null" :class="formErrors.sub_account_id ? 'ring-2 ring-rose-500/30' : ''">
                                <x-ui.remote-select
                                    :url="route('reseller.sub-accounts.search')"
                                    placeholder="انتخاب یا جستجوی حساب کاربری..."
                                    search-placeholder="نام یا موبایل کاربر را تایپ کنید (حداقل ۲ حرف)..."
                                    empty-text="کاربری یافت نشد"
                                    selected-expr="(selectedSubAccount ? { ...selectedSubAccount, label: '' } : null)"
                                    class="[&_ul]:scrollbar-thin [&>button>span]:text-xs! [&>button>span.text-gray-400]:text-[11px]!"
                                    @keydown.escape.stop=""
                                    @option-selected="$event.detail && $event.detail.raw ? selectSubAccount($event.detail.raw) : clearSubAccount()"
                                />
                            </div>
                            <p x-show="formErrors.sub_account_id"
                               x-text="(formErrors.sub_account_id && formErrors.sub_account_id[0]) || ''"
                               class="text-rose-500 text-xs mt-1 font-bold ms-1"></p>

                            {{-- Selected Buyer Info Card --}}
                            <template x-if="selectedSubAccount">
                                <div
                                    class="p-3 rounded-2xl bg-indigo-50/50 dark:bg-indigo-950/20 flex items-start sm:items-center justify-between gap-3 text-xs">
                                    <div class="flex items-start sm:items-center gap-2.5 min-w-0">
                                        <span
                                            class="w-8 h-8 rounded-xl bg-indigo-600 text-white font-black flex items-center justify-center shrink-0 text-xs shadow-xs"
                                            x-text="selectedSubAccount.name ? selectedSubAccount.name.charAt(0) : 'U'"></span>
                                        <div class="min-w-0">
                                            <div class="font-bold text-gray-900 dark:text-white truncate"
                                                 x-text="selectedSubAccount.name + (selectedSubAccount.company_name ? ' (' + selectedSubAccount.company_name + ')' : '')"></div>
                                            <div
                                                class="text-xs text-gray-500 dark:text-gray-400 mt-2 flex items-center gap-x-3 gap-y-1 flex-wrap">
                                                <template x-if="selectedSubAccount.mobile">
                                                    <span>شماره همراه: <strong class="text-gray-800 dark:text-gray-200"
                                                                               x-text="faNum(selectedSubAccount.mobile)"></strong></span>
                                                </template>
                                                <template x-if="selectedSubAccount.email">
                                                    <span class="min-w-0 wrap-anywhere">ایمیل: <bdi dir="ltr" x-text="selectedSubAccount.email"></bdi></span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                    <span class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors cursor-pointer shrink-0" @click="clearSubAccount()">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="size-4">
                                          <path d="M5.28 4.22a.75.75 0 0 0-1.06 1.06L6.94 8l-2.72 2.72a.75.75 0 1 0 1.06 1.06L8 9.06l2.72 2.72a.75.75 0 1 0 1.06-1.06L9.06 8l2.72-2.72a.75.75 0 0 0-1.06-1.06L8 6.94 5.28 4.22Z" />
                                        </svg>
                                    </span>
                                </div>
                            </template>
                        </div>
                    @endif

                    {{-- SECTION: Organization Name & Subdomain --}}
                    <div class="space-y-3 pt-3 border-t border-gray-100 dark:border-gray-700/60">
                        <div class="flex items-center gap-2">
                            <span
                                class="w-6 h-6 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-black text-xs flex items-center justify-center">
                                {{ $mode === 'subaccount' ? '۳' : '۲' }}
                            </span>
                            <h4 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">نام و نشانی
                                سامانه</h4>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <x-ui.field-label tip-title="نام کسب‌وکار یا سازمان" tip="در صورت خالی ماندن، نام خریدار یا نام شرکت وی استفاده می‌شود.">نام کسب‌وکار یا سازمان</x-ui.field-label>
                                <x-resellerhub::input type="text" x-model="form.name" @input="autoSuggestSubdomain()"
                                                      placeholder="مثلاً: کلینیک تخصصی دکتر کاظمی" class="!h-11 !py-0 !px-3.5"/>
                                <p x-show="formErrors.name" :data-invalid="formErrors.name ? '' : null" x-text="(formErrors.name && formErrors.name[0]) || ''"
                                   class="text-rose-500 text-xs mt-1 font-bold ms-1"></p>
                            </div>

                            <div>
                                <x-ui.field-label :required="true">شناسه و مسیر اختصاصی سامانه</x-ui.field-label>
                                <div dir="ltr"
                                     class="relative flex items-stretch rounded-xl bg-gray-50/70 dark:bg-gray-900/50 border overflow-hidden transition-all focus-within:ring-4 focus-within:ring-indigo-500/15 focus-within:border-indigo-500"
                                     :class="subdomainStatus === 'available' ? 'border-emerald-400 dark:border-emerald-600' : (subdomainStatus === 'unavailable' ? 'border-rose-400 dark:border-rose-600' : 'border-gray-200 dark:border-gray-700')">
                                    <span
                                        class="px-3 flex items-center bg-gray-100 dark:bg-gray-800 border-r border-gray-200 dark:border-gray-700 text-xs font-black text-gray-500 dark:text-gray-400 whitespace-nowrap select-none dir-ltr"
                                        x-text="(typeof cleanBaseDomain === 'function' ? cleanBaseDomain() : (baseDomain || (typeof window !== 'undefined' ? window.location.hostname : '')).replace(/:\d+$/, '')) + '/'"></span>
                                    <input type="text" x-model="form.subdomain" @input="onSubdomainInput()" required
                                           placeholder="kazemi-clinic" dir="ltr"
                                           class="flex-1 min-w-0 h-11 bg-transparent px-3.5 text-xs font-medium text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none text-left border-0">
                                </div>
                                <div class="flex items-center gap-1.5 mt-1 ms-1 text-[11px] min-h-[16px]">
                                    <template x-if="subdomainChecking">
                                        <span class="text-gray-400 flex items-center gap-1">
                                            <svg class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                                        stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor"
                                                      d="M4 12a8 8 0 018-8v8H4z"></path>
                                            </svg>
                                            <span>بررسی دسترسی...</span>
                                        </span>
                                    </template>
                                    <template x-if="!subdomainChecking && subdomainStatus === 'available'">
                                        <span
                                            class="text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                 viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                                      d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span x-text="subdomainMsg"></span>
                                        </span>
                                    </template>
                                    <template x-if="!subdomainChecking && subdomainStatus === 'unavailable'">
                                        <span
                                            class="text-rose-600 dark:text-rose-400 font-bold flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                 viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                      d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                            <span x-text="subdomainMsg"></span>
                                        </span>
                                    </template>
                                    <template x-if="subdomainStatus === 'idle'">
                                        <span class="text-gray-400">فقط حروف انگلیسی، اعداد و خط تیره (-)</span>
                                    </template>
                                </div>
                                <p x-show="formErrors.subdomain" :data-invalid="formErrors.subdomain ? '' : null"
                                   x-text="(formErrors.subdomain && formErrors.subdomain[0]) || ''"
                                   class="text-rose-500 text-xs mt-1 font-bold ms-1"></p>
                            </div>
                        </div>
                    </div>

                    {{-- SECTION: Duration & Cycle Selection --}}
                    <div class="space-y-3 pt-3 border-t border-gray-100 dark:border-gray-700/60">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span
                                    class="w-6 h-6 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-black text-xs flex items-center justify-center">
                                    {{ $mode === 'subaccount' ? '۴' : '۳' }}
                                </span>
                                <h4 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">دوره و مدت
                                    اعتبار اولیه سامانه</h4>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mt-6">
                            <template x-for="opt in durationOptions" :key="opt.value">
                                <button type="button" @click="selectPackageDuration(opt.value)"
                                        :aria-pressed="String(form.expires_in_months) === String(opt.value)"
                                        class="relative p-3 rounded-xl border border-gray-100 dark:border-gray-700/50 transition-colors cursor-pointer flex flex-col justify-between gap-3 select-none"
                                        :class="String(form.expires_in_months) === String(opt.value)
                                            ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-950 dark:text-white font-black'
                                            : 'bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700/40 text-gray-700 dark:text-gray-300 font-bold'">
                                    <span x-show="String(form.expires_in_months) === String(opt.value)" aria-hidden="true"
                                          class="absolute -top-1 -right-1 size-3.5 rounded-full bg-indigo-600 text-white flex items-center justify-center">
                                        <svg class="size-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </span>
                                    <span class="text-xs text-start" x-text="opt.label"></span>
                                    <span class="text-sm text-end"
                                          :class="String(form.expires_in_months) === String(opt.value) ? 'text-indigo-600 dark:text-indigo-300 font-black' : 'text-gray-400 font-bold'"><x-ui.money expr="getPackagePriceForDuration(opt.value)" :currency="$currencyLabel" class="whitespace-normal!" /></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- SECTION: Package Pricing & Modules Summary --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-stretch">
                        <div
                            class="p-3.5 rounded-2xl bg-white dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700/60 shadow-2xs space-y-2 flex flex-col justify-between">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-2 min-h-6">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <svg class="w-4 h-4 shrink-0 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span class="text-xs font-black text-gray-900 dark:text-white">تعرفه این پکیج</span>
                                    </div>
                                    <x-ui.badge variant="indigo" class="shrink-0"><span x-text="durationLabel"></span></x-ui.badge>
                                </div>

                                <div class="pt-2 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs">
                                    <span class="text-gray-500 dark:text-gray-400">قیمت پکیج:</span>
                                    <span class="font-bold text-gray-900 dark:text-white"><x-ui.money expr="getPackagePriceForDuration()" :currency="$currencyLabel" /></span>
                                </div>

                                <div
                                    class="pt-2 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs"
                                    x-show="getPackageSetupFee() > 0">
                                        <span
                                            class="text-gray-500 dark:text-gray-400">هزینه راه‌اندازی (یک‌باره):</span>
                                    <span class="font-bold text-amber-600 dark:text-amber-400"><x-ui.money expr="getPackageSetupFee()" :currency="$currencyLabel" /></span>
                                </div>

                                <div
                                    class="pt-2 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs"
                                    x-show="getActivePackageDiscount() > 0">
                                    <span class="text-rose-600 dark:text-rose-400 font-bold">تخفیف پکیج:</span>
                                    <span class="font-bold text-rose-600 dark:text-rose-400"><x-ui.money expr="-getActivePackageDiscount()" :currency="$currencyLabel" :class="$signedMoney" /></span>
                                </div>
                            </div>

                            <div
                                class="pt-2 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between text-xs mt-auto">
                                <span class="font-black text-gray-800 dark:text-gray-200">مجموع اشتراک:</span>
                                <span class="font-black text-emerald-600 dark:text-emerald-400 text-sm"><x-ui.money expr="getPackageTotalAmount()" :currency="$currencyLabel" /></span>
                            </div>
                        </div>

                        <div
                            class="p-3.5 rounded-2xl bg-white dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700/60 shadow-2xs flex flex-col justify-between">
                            <div class="flex items-center justify-between gap-2 min-h-6 pb-2 border-b border-gray-100 dark:border-gray-700/60 box-content">
                                <div class="flex items-center gap-2 min-w-0">
                                    <svg class="w-4 h-4 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                                    </svg>
                                    <span class="text-xs font-black text-gray-900 dark:text-white">ماژول‌های فعال این صنف</span>
                                </div>
                                <span class="shrink-0 text-xs text-gray-500 dark:text-gray-400"
                                      x-text="faNum((selectedPackage?.modules || []).length) + ' ماژول پیش‌فرض'"></span>
                            </div>

                            <div
                                class="flex-1 mt-2.5 overflow-y-auto max-h-28 scrollbar-thin flex flex-wrap content-start gap-1.5 p-0.5">
                                <template x-for="slug in (selectedPackage?.modules || [])" :key="slug">
                                    <span
                                        class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-xs font-bold bg-gray-50 dark:bg-gray-900/70 text-gray-700 dark:text-gray-200 border border-gray-200/80 dark:border-gray-700 shadow-2xs">
                                        <svg class="w-2.5 h-2.5 text-emerald-500 shrink-0" fill="none"
                                             stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                                  d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span x-text="getModuleTitle(slug)"></span>
                                    </span>
                                </template>
                                <template x-if="!(selectedPackage?.modules || []).length">
                                        <span
                                            class="text-xs text-gray-400 py-2">ماژولی برای این پکیج ثبت نشده است.</span>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- SECTION: Invoice Integration --}}
                    <div class="pt-4 border-t border-gray-100 dark:border-gray-700/60 space-y-4">
                        <div
                            class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-gray-50 dark:bg-gray-900/40">
                            <div class="flex items-center gap-3">
                                <h4 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">صدور
                                    فاکتور
                                    برای این سامانه</h4>
                            </div>
                            <x-ui.toggle color="emerald" x-model="form.issue_invoice" aria-label="صدور فاکتور برای این سامانه" />
                        </div>

                        {{-- Expanded Invoice Controls --}}
                        <div x-show="form.issue_invoice" x-transition class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="flex flex-col gap-1.5">
                                    {{-- وضعیت شماره‌گذاری فقط از تنظیمات نماینده خوانده می‌شود و اینجا قابل تغییر نیست --}}
                                    <div class="min-h-8 flex items-center [&>div]:mb-0!">
                                    <x-ui.field-label :required="true" tip-title-expr="'شماره فاکتور'"
                                                      tip-expr="invoiceNumberAuto ? 'طبق تنظیمات فاکتور نماینده، شماره فاکتور خودکار تولید می‌شود.' : 'طبق تنظیمات فاکتور نماینده، شماره فاکتور دستی وارد می‌شود.'">شماره فاکتور</x-ui.field-label>
                                    </div>
                                    <x-resellerhub::input class="mt-auto text-start font-medium tabular-nums transition-all !h-11 !py-0 !px-3.5"
                                                          type="text" dir="ltr"
                                                          x-bind:class="invoiceNumberAuto ? 'bg-gray-100/80 border-gray-300/50 text-gray-500 cursor-not-allowed dark:bg-gray-800/50 dark:border-gray-700 dark:text-gray-400' : ''"
                                                          placeholder="INV-14050001"
                                                          x-model="invoiceNumberAuto ? invoiceNumberPreview : invoiceNumberOverride"
                                                          x-bind:readonly="invoiceNumberAuto"/>
                                </div>

                                <div class="flex flex-col gap-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1.5">
                                        <x-ui.field-label class="mb-0! min-w-0 flex-1">نرخ مالیات بر ارزش افزوده (کل فاکتور)</x-ui.field-label>
                                        <button type="button" @click="toggleTaxRateLock()"
                                                x-bind:title="taxRateLocked ? 'قفل روی پیش‌فرض تنظیمات' : 'ویرایش دستی نرخ'"
                                                x-bind:aria-label="taxRateLocked ? 'قفل روی پیش‌فرض تنظیمات' : 'ویرایش دستی نرخ'"
                                                x-bind:aria-pressed="taxRateLocked"
                                                class="group/lock inline-flex shrink-0 items-center justify-center w-8 h-8 rounded-lg transition-colors cursor-pointer"
                                                :class="taxRateLocked
                                                    ? 'bg-indigo-50 text-indigo-600 hover:bg-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-400'
                                                    : 'bg-gray-100 text-gray-500 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400'">
                                            {{-- Animated lock: shackle lifts and swings open when unlocked --}}
                                            <svg class="w-4 h-4 overflow-visible" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M8 11V7a4 4 0 0 1 8 0v4"
                                                      class="transition-transform duration-300 ease-[cubic-bezier(0.34,1.56,0.64,1)] [transform-box:view-box] origin-[8px_11px]"
                                                      :class="taxRateLocked ? '' : '-translate-y-[2.5px] -rotate-[28deg]'"/>
                                                <rect x="5" y="11" width="14" height="10" rx="2.5"/>
                                                <path d="M12 15.5v2" class="transition-opacity duration-200"
                                                      :class="taxRateLocked ? 'opacity-100' : 'opacity-40'"/>
                                            </svg>
                                        </button>
                                    </div>
                                    <div class="relative mt-auto">
                                        <x-resellerhub::input
                                            class="text-center font-black tabular-nums transition-all !h-11 !py-0 !px-3.5"
                                            type="number" min="0" max="100" step="0.5"
                                            x-model="invoiceTaxRate"
                                            x-bind:readonly="taxRateLocked"
                                            x-bind:class="taxRateLocked ? 'bg-gray-100/80 border-gray-300/50 text-gray-500 cursor-not-allowed dark:bg-gray-800/50 dark:border-gray-700 dark:text-gray-400' : ''"
                                            placeholder="10"/>
                                        <span
                                            class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-400">درصد (٪)</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Invoice Items Table --}}
                            <div class="space-y-2 mb-8">
                                <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 mb-3 mt-8">
                                    <x-ui.field-label class="mb-0! min-w-0 flex-1">اقلام و ردیف‌های صورتحساب مالی</x-ui.field-label>
                                    <span class="shrink-0 whitespace-nowrap text-xs font-bold text-gray-400"
                                          x-text="faNum((invoiceItems || []).length) + ' ردیف مالی'"></span>
                                </div>

                                {{-- Mobile: stacked cards --}}
                                <div class="sm:hidden space-y-2">
                                    <template x-for="(item, idx) in (invoiceItems || [])" :key="idx">
                                        <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/50 p-3.5 space-y-3.5 text-xs">
                                            <div class="flex items-start gap-2 font-bold text-gray-900 dark:text-white">
                                                <span class="mt-1.5 w-2 h-2 shrink-0 rounded-full"
                                                      :class="item.item_type === 'package' ? 'bg-indigo-600' : (item.item_type === 'setup_fee' ? 'bg-amber-500' : 'bg-emerald-500')"></span>
                                                <x-ui.clamp expr="item.description || item.title" class="flex-1" text-class="leading-5" />
                                                @foreach($itemTypeBadges as $typeExpr => [$typeVariant, $typeLabel])
                                                    <x-ui.badge :variant="$typeVariant" class="shrink-0" x-show="{{ $typeExpr }}">{{ $typeLabel }}</x-ui.badge>
                                                @endforeach
                                            </div>
                                            <div class="flex items-center justify-between gap-3 text-gray-500 dark:text-gray-400">
                                                <span class="shrink-0">مدت / تعداد</span>
                                                <span class="tabular-nums text-gray-700 dark:text-gray-300"
                                                      x-text="item.duration_months > 0 ? (getDurationLabel ? getDurationLabel(item.duration_months) : faNum(item.duration_months) + ' ماهه') : (faNum(item.quantity || 1) + ' عدد')"></span>
                                            </div>
                                            <div class="flex items-center justify-between gap-3 text-gray-500 dark:text-gray-400">
                                                <span class="shrink-0">مبلغ واحد ({{ $currencyLabel }})</span>
                                                <span class="font-black tabular-nums text-end"
                                                      :class="item.unit_price > 0 ? 'text-gray-900 dark:text-white' : 'text-emerald-600 dark:text-emerald-400'"
                                                      x-text="item.unit_price > 0 ? formatPrice(item.unit_price) : 'رایگان / شامل در پکیج'"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div
                                    class="hidden sm:block overflow-x-auto scrollbar-thin rounded-2xl border border-gray-200 dark:border-gray-700">
                                    <table class="w-full text-xs text-start">
                                        <thead
                                            class="bg-gray-50 dark:bg-gray-900/60 text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                                        <tr>
                                            <th scope="col" class="px-4 py-2.5 text-start font-bold">شرح ردیف</th>
                                            <th scope="col" class="px-4 py-2.5 whitespace-nowrap text-center font-bold">نوع قلم</th>
                                            <th scope="col" class="px-4 py-2.5 whitespace-nowrap text-center font-bold">مدت / تعداد</th>
                                            <th scope="col" class="px-4 py-2.5 whitespace-nowrap text-center font-bold">مبلغ واحد
                                                ({{ $currencyLabel }})
                                            </th>
                                        </tr>
                                        </thead>
                                        <tbody
                                            class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-800/50">
                                        <template
                                            x-for="(item, idx) in (invoiceItems || [])"
                                            :key="idx">
                                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition-colors">
                                                <td class="w-full max-w-0 px-4 py-3 font-bold text-gray-900 dark:text-white">
                                                    <div class="flex items-start gap-2">
                                                        <span class="mt-1.5 w-2 h-2 shrink-0 rounded-full"
                                                              :class="item.item_type === 'package' ? 'bg-indigo-600' : (item.item_type === 'setup_fee' ? 'bg-amber-500' : 'bg-emerald-500')"></span>
                                                        <x-ui.clamp expr="item.description || item.title" text-class="leading-5" />
                                                    </div>
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap text-center">
                                                    @foreach($itemTypeBadges as $typeExpr => [$typeVariant, $typeLabel])
                                                        <x-ui.badge :variant="$typeVariant" class="shrink-0" x-show="{{ $typeExpr }}">{{ $typeLabel }}</x-ui.badge>
                                                    @endforeach
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap text-center tabular-nums text-gray-600 dark:text-gray-300">
                                                    <span
                                                        x-text="item.duration_months > 0 ? (getDurationLabel ? getDurationLabel(item.duration_months) : faNum(item.duration_months) + ' ماهه') : (faNum(item.quantity || 1) + ' عدد')"></span>
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap text-center font-black tabular-nums"
                                                    :class="item.unit_price > 0 ? 'text-gray-900 dark:text-white' : 'text-emerald-600 dark:text-emerald-400'"
                                                    x-text="item.unit_price > 0 ? formatPrice(item.unit_price) : 'رایگان / شامل در پکیج'"></td>
                                            </tr>
                                        </template>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            {{-- Invoice Terms & Notes --}}
                            <div class="space-y-1.5">
                                {{-- شرایط فاکتور فقط از تنظیمات نماینده خوانده می‌شود --}}
                                <x-ui.field-label tip-title="شرایط و قوانین فاکتور" tip="این متن از تنظیمات فاکتور نماینده خوانده می‌شود و اینجا قابل تغییر نیست.">شرایط و قوانین فاکتور</x-ui.field-label>
                                <x-resellerhub::textarea class="!text-xs leading-5 resize-y transition-all !bg-gray-100/80 !border-gray-300/50 !text-gray-500 cursor-not-allowed dark:!bg-gray-800/50 dark:!border-gray-700 dark:!text-gray-400"
                                                         x-model="invoiceTerms" rows="2"
                                                         readonly
                                                         placeholder="شرایط، قوانین و یادداشت فاکتور..."></x-resellerhub::textarea>
                            </div>

                            {{-- Financial Summary Card --}}
                            <div
                                class="p-4 rounded-2xl bg-white dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 space-y-2.5 text-xs shadow-2xs">
                                <div class="flex items-center justify-between text-gray-500 dark:text-gray-400">
                                    <span>جمع اقلام فاکتور:</span>
                                    <span class="font-black text-gray-800 dark:text-gray-200 tabular-nums"><x-ui.money expr="getInvoiceSubtotal()" :currency="$currencyLabel" /></span>
                                </div>

                                <div class="flex items-center justify-between text-gray-500 dark:text-gray-400">
                                    <span>مالیات بر ارزش افزوده (<span
                                            x-text="faNum(parseFloat(invoiceTaxRate || 0)) + '٪'"></span>):</span>
                                    <span class="font-black text-amber-600 dark:text-amber-400 tabular-nums"><x-ui.money expr="getInvoiceTax()" :currency="$currencyLabel" /></span>
                                </div>

                                <div
                                    class="flex items-start justify-between gap-3 pt-2.5 border-t border-gray-100 dark:border-gray-700/60">
                                    <span class="shrink-0 leading-11 text-rose-600 dark:text-rose-400 font-bold">تخفیف کل فاکتور:</span>
                                    <x-ui.price-input x-model="invoiceDiscountAmount" :currency="$currencyLabel" :fa-digits="true" placeholder="۰"
                                                      max-expr="getInvoiceSubtotal() + getInvoiceTax()" class="w-56 min-w-0" />
                                </div>

                                <template x-if="getActivePackageDiscount() > 0">
                                    <div
                                        class="flex items-center justify-between text-indigo-600 dark:text-indigo-400 pt-1">
                                        <span class="font-bold">تخفیف اختصاصی پکیج:</span>
                                        <span class="font-black tabular-nums"><x-ui.money expr="-getActivePackageDiscount()" :currency="$currencyLabel" :class="$signedMoney" /></span>
                                    </div>
                                </template>

                                <div
                                    class="pt-3 border-t-2 border-dashed border-gray-200 dark:border-gray-700 flex items-center justify-between text-sm">
                                    <span
                                        class="font-black text-gray-900 dark:text-white">مبلغ نهایی قابل پرداخت:</span>
                                    <span
                                        class="font-black text-emerald-600 dark:text-emerald-400 text-base sm:text-lg tabular-nums"><x-ui.money expr="getInvoiceTotal()" :currency="$currencyLabel" /></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Form Footer --}}
                    <div
                        class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
                        <button type="button" @click="closeQuickProvision()" :disabled="submitting"
                                class="w-full sm:w-auto h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer disabled:opacity-40">
                            انصراف
                        </button>

                        <button type="submit"
                                :disabled="submitting || subdomainStatus === 'unavailable' || subdomainChecking {{ $mode === 'subaccount' ? '|| !selectedPackage' : '' }}"
                                class="w-full sm:w-auto h-11 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white text-sm font-bold shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-2">
                            <template x-if="submitting">
                                <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                            stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                            </template>
                            <template x-if="!submitting">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                          d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"
                                          clip-rule="evenodd"/>
                                </svg>
                            </template>
                            <span>راه‌اندازی فوری</span>
                            <span class="opacity-90 text-sm font-normal"
                                  >(<x-ui.money expr="form.issue_invoice ? getInvoiceTotal() : getPackageTotalAmount()" :currency="$currencyLabel" />)</span>
                        </button>
                    </div>
                </form>
            </template>
    </div>
</x-ui.modal>

<x-ui.form-errors />
@if($mode === 'package')
        @include('resellerhub::partials.quick-subaccount-modal')
    @endif
</div>

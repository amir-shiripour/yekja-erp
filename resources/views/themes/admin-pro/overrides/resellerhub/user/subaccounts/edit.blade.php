@extends('layouts.user')

@section('title', 'ویرایش کاربر زیرمجموعه: ' . $subAccount->name)

@php
    $lbIcon = '[&>span]:inline-flex [&>span]:items-center [&>span]:justify-center [&>span]:gap-1.5';
    $fieldClass = 'bg-gray-50/70 dark:bg-gray-900/60 text-gray-900 dark:text-gray-100 placeholder:text-xs placeholder:font-normal placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition';
    $icon = [
        'edit' => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
        'user' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        'quota' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
        'shield' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
        'tenant' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
    ];

    // Only the account's own limits are field values. A limit inherited from the package is a placeholder,
    // otherwise saving the form would copy it onto the account.
    $ownLimits = array_filter($subAccount->limits ?? [], fn ($v) => $v !== null && $v !== '');
    if (!isset($ownLimits['invoices']) && !is_null($subAccount->max_invoices)) {
        $ownLimits['invoices'] = $subAccount->max_invoices;
    }
    $quotaFields = ['invoices' => __('حداکثر تعداد فاکتور مجاز')];
    foreach ($availableModules ?? [] as $mod) {
        if (!in_array($mod->slug, ['invoices', 'resellerhub', 'settings', 'admin', 'core'], true)) {
            $quotaFields[$mod->slug] = __('سقف ماژول') . ' ' . $mod->title;
        }
    }
@endphp

@section('content')
    <div x-data="subAccountEditor()" class="max-w-screen-2xl mx-auto space-y-6 sm:space-y-8 relative max-sm:[&_h2]:text-base!">
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-6">
            <div class="flex items-center gap-2 min-w-0">
                <x-ui.back-button :href="route('reseller.sub-accounts.show', $subAccount->id)" :guard="true" label="بازگشت به جزئیات کاربر" />
                <svg class="w-5 h-5 sm:w-6 sm:h-6 shrink-0 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['edit'] }}"/></svg>
                <h1 class="min-w-0 text-base sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight">
                    <x-ui.clamp chevron-class="sm:mt-1.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">{{ __('ویرایش کاربر زیرمجموعه') }}: {{ $subAccount->name }}</x-ui.clamp>
                </h1>
            </div>
        </header>

        <x-ui.leave-confirm />

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-5 sm:gap-6 items-start [&>*]:min-w-0">
            <form data-leave-guard data-form-errors x-ref="form" @submit.prevent="submitForm()"
                  action="{{ route('reseller.sub-accounts.update', $subAccount->id) }}" method="POST"
                  class="xl:col-span-2 space-y-5 sm:space-y-6">
                @csrf
                @method('PUT')

                {{-- Identity --}}
                <x-ui.card :title="__('مشخصات هویتی کاربر زیرمجموعه')" body-class="p-4 sm:p-6 flex-1">
                    <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['user'] }}"/></svg></x-slot:icon>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 sm:gap-6 [&>*]:min-w-0">
                        <div :data-invalid="errors.name ? '' : null" @input="delete errors.name">
                            <x-ui.field-label for="sub_name" :required="true">{{ __('نام و نام خانوادگی') }}</x-ui.field-label>
                            <input type="text" id="sub_name" name="name" value="{{ old('name', $subAccount->name) }}" required minlength="2" maxlength="255"
                                   placeholder="{{ __('مثلاً: دکتر علی محمدی') }}" :aria-invalid="!!errors.name"
                                   :class="errors.name ? 'border-red-400! dark:border-red-500/70!' : 'border-gray-200 dark:border-gray-700'"
                                   class="w-full h-11 px-4 rounded-xl border user-invalid:border-red-400! {{ $fieldClass }} text-sm">
                            <p x-show="errors.name" x-cloak x-text="errors.name?.[0]" class="text-xs text-red-500 mt-1.5"></p>
                        </div>
                        <div :data-invalid="errors.mobile ? '' : null" @input="delete errors.mobile">
                            <x-ui.field-label for="sub_mobile" :required="true">{{ __('شماره تلفن همراه') }}</x-ui.field-label>
                            <x-ui.phone-input id="sub_mobile" name="mobile" :value="$subAccount->mobile" :required="true" :hint="false" class="[&_input]:text-sm! [&_input]:font-normal! in-data-invalid:[&_.h-11]:border-red-400!" />
                            <p x-show="errors.mobile" x-cloak x-text="errors.mobile?.[0]" class="text-xs text-red-500 mt-1.5"></p>
                        </div>
                        <div class="md:col-span-2" :data-invalid="errors.company_name ? '' : null" @input="delete errors.company_name">
                            <x-ui.field-label for="sub_company">{{ __('نام کلینیک، مرکز یا نام تجاری') }} <span class="font-normal text-gray-400">({{ __('اختیاری') }})</span></x-ui.field-label>
                            <input type="text" id="sub_company" name="company_name" value="{{ old('company_name', $subAccount->company_name) }}" maxlength="255"
                                   placeholder="{{ __('مثلاً: کلینیک تخصصی دندانپزشکی رازی') }}" :aria-invalid="!!errors.company_name"
                                   :class="errors.company_name ? 'border-red-400! dark:border-red-500/70!' : 'border-gray-200 dark:border-gray-700'"
                                   class="w-full h-11 px-4 rounded-xl border {{ $fieldClass }} text-sm">
                            <p x-show="errors.company_name" x-cloak x-text="errors.company_name?.[0]" class="text-xs text-red-500 mt-1.5"></p>
                        </div>
                    </div>
                </x-ui.card>

                {{-- Quotas --}}
                <x-ui.card :title="__('سقف مصرف ماژول‌ها (اختیاری)')" tip-title="سقف مصرف ماژول‌ها" body-class="p-4 sm:p-6 flex-1"
                           tip="حداکثر تعداد رکورد یا سقف استفادهٔ مجاز این کاربر زیرمجموعه از هر ماژول را تعیین کنید. خالی گذاشتن فیلد به معنی نامحدود است و کمترین مقدار ۱ است.">
                    <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['quota'] }}"/></svg></x-slot:icon>
                    {{-- stored limits of modules that are not listed now: posted back, or saving would erase them --}}
                    @foreach(array_diff_key($ownLimits, $quotaFields) as $slug => $limit)
                        <input type="hidden" name="limits[{{ $slug }}]" value="{{ $limit }}">
                    @endforeach
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 [&>*]:min-w-0">
                        @foreach($quotaFields as $slug => $label)
                            @php
                                $own = $ownLimits[$slug] ?? null;
                                $inherited = is_null($own) ? $subAccount->getLimit($slug) : null;
                            @endphp
                            <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-gray-50/70 dark:bg-gray-900/40">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <label for="limit_{{ $slug }}" class="min-w-0 text-xs font-bold leading-5 text-gray-700 dark:text-gray-300 wrap-anywhere">{{ $label }}</label>
                                    @if($slug === 'invoices')
                                        <x-ui.info-tip :title="$label" :text="__('سقف صدور فاکتور توسط یا برای این کاربر زیرمجموعه')" />
                                    @endif
                                </div>
                                <input type="number" inputmode="numeric" id="limit_{{ $slug }}" name="limits[{{ $slug }}]"
                                       min="{{ (string) $own === '0' ? 0 : 1 }}" max="2147483647" value="{{ old('limits.' . $slug, $own) }}"
                                       placeholder="{{ $inherited > 0 ? reseller_fa_num(number_format($inherited)) . ' (پکیج)' : __('نامحدود') }}"
                                       class="w-32 shrink-0 h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 user-invalid:border-red-400! {{ $fieldClass }} bg-white! dark:bg-gray-800! [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none text-center text-xs font-bold tabular-nums">
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>

                {{-- System credentials (read-only) --}}
                <x-ui.card :title="__('اطلاعات دسترسی سیستمی (مدیریت خودکار)')" body-class="p-4 sm:p-6 flex-1">
                    <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['shield'] }}"/></svg></x-slot:icon>
                    <x-slot:actions><x-ui.badge :variant="$subAccount->isActive() ? 'emerald' : 'rose'" class="ms-auto">{{ $subAccount->status_label }}</x-ui.badge></x-slot:actions>
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs [&>div]:min-w-0 [&>div]:p-3.5 [&>div]:rounded-xl [&>div]:bg-gray-50/70 dark:[&>div]:bg-gray-900/40 [&_dt]:text-gray-500 dark:[&_dt]:text-gray-400 [&_dd]:mt-1.5 [&_dd]:font-bold [&_dd]:text-gray-900 dark:[&_dd]:text-white">
                        <div>
                            <dt>{{ __('شناسه یکتای کاربری / ایمیل سیستمی') }}</dt>
                            <dd><x-ui.clamp dir="ltr" text-class="leading-5 select-all">{{ $subAccount->email ?: '—' }}</x-ui.clamp></dd>
                        </div>
                        <div>
                            <dt>{{ __('رمز عبور') }}</dt>
                            <dd class="leading-5">•••••••• (محفوظ در سامانه)</dd>
                        </div>
                    </dl>
                </x-ui.card>

                {{-- Actions --}}
                <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3">
                    <x-ui.link-button tone="gray" :arrow="false" :href="route('reseller.sub-accounts.show', $subAccount->id)" :class="$lbIcon . ' h-10 px-5! font-black! w-full sm:w-auto justify-center'"
                                      x-on:click.prevent="$dispatch('confirm-leave', { url: $el.href })">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>{{ __('انصراف') }}</span>
                    </x-ui.link-button>
                    <button type="submit" :disabled="submitting"
                            class="h-10 inline-flex items-center justify-center gap-2 px-5 rounded-xl text-xs font-black transition-colors cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap w-full sm:w-auto shrink-0 bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs">
                        <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        <svg x-show="!submitting" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span x-text="submitting ? 'در حال ذخیره...' : 'ذخیره تغییرات'">ذخیره تغییرات</span>
                    </button>
                </div>
            </form>

            {{-- Connected systems: the controller sends 5, the rest is on the account page. The tooltip opens rightwards (page edge on the left) --}}
            <x-ui.card :title="__('سامانه‌های متصل')" body-class="p-4 sm:p-6 flex-1" header-class="[&_[role=tooltip]]:start-auto! [&_[role=tooltip]]:-end-2!" :tip-title="__('قابلیت اتصال چند سامانه')"
                       :tip="__('یک کاربر زیرمجموعه می‌تواند چندین سامانه مستقل تحت مالکیت خود داشته باشد. تمامی فاکتورها و لایسنس‌های این سامانه‌ها در پنل اختصاصی تجمیع می‌گردند.')">
                <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['tenant'] }}"/></svg></x-slot:icon>
                <x-slot:actions><x-ui.badge class="ms-auto">{{ reseller_fa_num(number_format($tenantsCount)) }} {{ __('سامانه') }}</x-ui.badge></x-slot:actions>
                @if($tenantsCount > 0)
                    <div class="grid grid-cols-1 md:max-xl:grid-cols-2 gap-2.5 [&>*]:min-w-0">
                        @foreach($recentTenants as $t)
                            <div class="p-3 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="text-xs font-bold leading-5 text-gray-900 dark:text-white wrap-anywhere">{{ $t->name ?: $t->subdomain }}</div>
                                    <span dir="ltr" class="mt-0.5 block text-end text-[11px] text-gray-500 dark:text-gray-400 break-all">{{ $t->subdomain }}</span>
                                </div>
                                <x-ui.link-button :href="route('reseller.tenants.show', $t->id)" x-on:click.prevent="$dispatch('confirm-leave', { url: $el.href })">{{ __('مشاهده') }}</x-ui.link-button>
                            </div>
                        @endforeach
                    </div>
                    @if($tenantsCount > $recentTenants->count())
                        <x-ui.link-button tone="gray" :href="route('reseller.sub-accounts.show', $subAccount->id) . '#tenants'" class="mt-3 w-full justify-center py-2!"
                                          x-on:click.prevent="$dispatch('confirm-leave', { url: $el.href })">مشاهده همه ({{ reseller_fa_num(number_format($tenantsCount)) }})</x-ui.link-button>
                    @endif
                @else
                    <x-ui.empty-state class="py-8!" title="فاقد سامانه متصل" :description="__('هنوز هیچ سامانه‌ای به این حساب متصل نشده است. می‌توانید در بخش ساخت سامانه جدید، این کاربر را انتخاب فرمایید.')" />
                @endif
            </x-ui.card>
        </div>
    </div>

    <script>
        function subAccountEditor() {
            return {
                submitting: false,
                errors: {},
                async submitForm() {
                    if (this.submitting) return;
                    this.errors = {};
                    this.submitting = true;
                    let saved = false;

                    try {
                        // the whole form is sent: without `limits` the controller clears every quota
                        const res = await fetch(this.$refs.form.action, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: new FormData(this.$refs.form),
                        });
                        const data = await res.json();

                        if (res.ok && data.success) {
                            saved = true; // stays locked until the page changes
                            window.toast?.success(data.message);
                            // not data.redirect_url: that is the list, this page returns to the account
                            setTimeout(() => { window.location.href = @json(route('reseller.sub-accounts.show', $subAccount->id)); }, 700);
                        } else if (res.status === 422 && data.errors) {
                            this.errors = data.errors;
                            this.$nextTick(() => {
                                if (!window.ykFormErrors.show(this.$refs.form, null, true)) window.toast?.error(Object.values(data.errors)[0][0]);
                            });
                        } else {
                            window.toast?.error(data.message || 'خطا در بروزرسانی اطلاعات.');
                        }
                    } catch (e) {
                        window.toast?.error('خطای ارتباط با سرور. لطفاً دوباره تلاش کنید.');
                    } finally {
                        this.submitting = saved;
                    }
                },
            };
        }
    </script>

    <x-ui.form-errors />
    @include('resellerhub::partials.prevent-double-submit')
@endsection

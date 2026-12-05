@extends('layouts.user')

@php
    $faNum = function ($str) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string) $str);
    };

    $clientLabel = config('clients.labels.singular', 'مشتری');
    $providerLabel = config('booking.labels.provider', 'ارائه‌دهنده');

    $statusBadgeMap = [
        \Modules\Booking\Entities\Appointment::STATUS_DRAFT => 'secondary',
        \Modules\Booking\Entities\Appointment::STATUS_PENDING => 'amber',
        \Modules\Booking\Entities\Appointment::STATUS_PENDING_PAYMENT => 'amber',
        \Modules\Booking\Entities\Appointment::STATUS_CONFIRMED => 'emerald',
        \Modules\Booking\Entities\Appointment::STATUS_IN_PROGRESS => 'indigo',
        \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_ADMIN => 'rose',
        \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_CLIENT => 'rose',
        \Modules\Booking\Entities\Appointment::STATUS_NO_SHOW => 'secondary',
        \Modules\Booking\Entities\Appointment::STATUS_DONE => 'sky',
        \Modules\Booking\Entities\Appointment::STATUS_RESCHEDULED => 'purple',
    ];
    $aptBadgeVariant = $statusBadgeMap[$appointment->status] ?? 'secondary';

    $inputClass = 'w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3.5 text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all disabled:opacity-60 disabled:cursor-not-allowed';
@endphp

@section('title', 'جزئیات نوبت #' . $faNum($appointment->id))

@section('content')
    @includeIf('partials.jalali-date-picker')

    <style>
        .tooth-path {
            cursor: pointer;
            transition: fill .14s ease, stroke .14s ease;
            stroke-width: 1.5px;
            vector-effect: non-scaling-stroke;
        }
        .tooth-selected {
            fill: #3b82f6 !important;
            stroke: #2563eb !important;
            stroke-width: 2.5px !important;
        }
        .dark .tooth-selected {
            fill: #1d4ed8 !important;
            stroke: #3b82f6 !important;
        }
        .tooth-unselected {
            fill: #ffffff !important;
            stroke: #cbd5e1;
        }
        .dark .tooth-unselected {
            fill: #334155 !important;
            stroke: #475569;
        }
    </style>

    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8" dir="rtl">

        {{-- مسیر راهنما و هدر صفحه --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs space-y-3 sm:space-y-4">

            <div class="flex flex-row items-center justify-between gap-2 sm:gap-4">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                                جزئیات نوبت #{{ $faNum($appointment->id) }}
                            </h1>
                            <x-ui.badge :variant="$aptBadgeVariant" :dot="true" size="xs">{{ $statusMeta['label'] }}</x-ui.badge>
                        </div>
                        <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">
                            مشاهده اطلاعات کامل، وضعیت پرداخت‌ها، فرم‌های تکمیلی و سوابق نوبت
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0">
                    <a href="{{ route('user.booking.appointments.index') }}"
                       title="بازگشت به لیست"
                       aria-label="بازگشت به لیست"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span class="hidden sm:inline">بازگشت</span>
                    </a>

                    @if($appointment->client_id)
                        <a href="{{ route('user.booking.appointments.create', ['client_id' => $appointment->client_id]) }}"
                           title="نوبت بعدی"
                           aria-label="نوبت بعدی"
                           class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-all active:scale-95 whitespace-nowrap shrink-0">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span class="hidden sm:inline">نوبت بعدی</span>
                        </a>
                    @endif

                    @can('booking.appointments.edit')
                        <a href="{{ route('user.booking.appointments.edit', $appointment) }}"
                           title="ویرایش نوبت"
                           aria-label="ویرایش نوبت"
                           class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-all active:scale-95 whitespace-nowrap shrink-0">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            <span class="hidden sm:inline">ویرایش</span>
                        </a>
                    @endcan
                </div>
            </div>
        </header>

        {{-- هشدارها --}}
        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز" :dismissible="true">{{ session('success') }}</x-ui.alert>
        @endif
        @if(session('error'))
            <x-ui.alert variant="danger" title="بروز خطا" :dismissible="true">{{ session('error') }}</x-ui.alert>
        @endif

        @if(!empty($appointment->cancel_reason) || in_array($appointment->status, [\Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_ADMIN, \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_CLIENT]))
            <x-ui.alert variant="danger" title="علت لغو نوبت">
                {{ $appointment->cancel_reason ?: 'دلیلی ثبت نشده است.' }}
            </x-ui.alert>
        @endif

        {{-- کارت ۱: اطلاعات اصلی نوبت --}}
        <x-ui.accordion-card
            title="اطلاعات اصلی نوبت"
            subtitle="مشخصات سرویس، ارائه‌دهنده، زمان‌بندی و یادداشت‌های ثبت‌شده"
            variant="indigo"
            :open="true"
        >
            <x-slot:icon>
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </x-slot:icon>

            <div class="space-y-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                    <div class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60">
                        <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block mb-1">سرویس</span>
                        <span class="text-sm font-black text-gray-900 dark:text-white">{{ optional($appointment->service)->name ?? '—' }}</span>
                    </div>

                    <div class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60">
                        <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block mb-1">{{ $providerLabel }}</span>
                        <span class="text-sm font-black text-gray-900 dark:text-white">{{ optional($appointment->provider)->name ?? '—' }}</span>
                    </div>

                    <div class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60">
                        <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block mb-1">{{ $clientLabel }}</span>
                        <span class="text-sm font-black text-gray-900 dark:text-white">{{ optional($appointment->client)->full_name ?? '—' }}</span>
                    </div>

                    <div class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60">
                        <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block mb-1">وضعیت فعلی</span>
                        <x-ui.badge :variant="$aptBadgeVariant" :dot="true">{{ $statusMeta['label'] }}</x-ui.badge>
                    </div>

                    <div class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60">
                        <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block mb-1">تاریخ (شمسی)</span>
                        <span class="text-sm font-black text-gray-900 dark:text-white tabular-nums">{{ $faNum($dateJalali) }}</span>
                    </div>

                    <div class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60">
                        <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block mb-1">بازه زمانی</span>
                        <span class="text-sm font-black text-indigo-600 dark:text-indigo-400 tabular-nums inline-block" dir="ltr">{{ $faNum($startTime) }} - {{ $faNum($endTime) }}</span>
                    </div>

                    @if($settings->allow_appointment_entry_exit_times)
                        <div class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60">
                            <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block mb-1">زمان ورود</span>
                            <span class="text-sm font-black text-emerald-600 dark:text-emerald-400 tabular-nums">{{ $faNum($entryValue) }}</span>
                        </div>

                        <div class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60">
                            <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block mb-1">زمان خروج</span>
                            <span class="text-sm font-black text-rose-600 dark:text-rose-400 tabular-nums">{{ $faNum($exitValue) }}</span>
                        </div>
                    @endif
                </div>

                <div class="p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60">
                    <span class="text-xs font-bold text-gray-500 dark:text-gray-400 block mb-1.5">یادداشت ثبت‌شده</span>
                    <p class="text-xs sm:text-sm text-gray-700 dark:text-gray-300 leading-relaxed whitespace-pre-line">
                        {{ $appointment->notes ?: 'یادداشتی برای این نوبت ثبت نشده است.' }}
                    </p>
                </div>
            </div>
        </x-ui.accordion-card>

        {{-- کارت ۲: مدیریت و اطلاعات پرداخت --}}
        @if($servicePaymentMode !== \Modules\Booking\Entities\BookingService::PAYMENT_MODE_NONE || $payments->isNotEmpty())
            <div x-data="{
                 showCreateModal: false,
                 showEditModal: false,
                 isReadOnly: false,
                 createSubmitting: false,
                 editSubmitting: false,
                 currencyUnit: '{{ $currencyUnit }}',
                 createType: '{{ array_key_first($availablePaymentMethods) }}',
                 createSubItemLabel: '',
                 editType: 'manual',
                 editSubItemLabel: '',
                 createAmountDisplay: '{{ number_format($suggestedAmount) }}',
                 editAmountDisplay: '',
                 subItems: {{ json_encode($paymentSubItems) }},
                 editData: { id: '', amount: '', type: 'manual', status: 'PAID', gateway_ref: '', notes: '', paid_at_jalali: '{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}' },
                 init() {
                     this.$watch('showCreateModal', val => {
                         if (val) this.createSubmitting = false;
                         document.body.classList.toggle('overflow-hidden', val || this.showEditModal);
                     });
                     this.$watch('showEditModal', val => {
                         if (val) this.editSubmitting = false;
                         document.body.classList.toggle('overflow-hidden', val || this.showCreateModal);
                     });
                 },
                 getPaymentMeta(payment) {
                     let meta = {};
                     if (payment.meta && typeof payment.meta === 'object') {
                         meta = { ...payment.meta };
                     }
                     if (payment.notes) {
                         if (!meta.sub_item) {
                             const itemMatch = payment.notes.match(/آیتم:\s*([^\-|]+)/);
                             if (itemMatch) meta.sub_item = itemMatch[1].trim();
                         }
                         if (!meta.payer_name) {
                             const payerMatch = payment.notes.match(/واریزکننده:\s*([^\-|]+)/);
                             if (payerMatch) meta.payer_name = payerMatch[1].trim();
                         }
                         if (!meta.tracking_code) {
                             const trackingMatch = payment.notes.match(/کد پیگیری:\s*([^\-|]+)/);
                             if (trackingMatch) meta.tracking_code = trackingMatch[1].trim();
                         }
                         if (!meta.payment_date) {
                             const dateMatch = payment.notes.match(/تاریخ فیش:\s*([^\-|]+)/);
                             if (dateMatch) meta.payment_date = dateMatch[1].trim();
                         }
                         if (!meta.receipt_url) {
                             const receiptMatch = payment.notes.match(/رسید:\s*(https?:\/\/[^\s\-|]+)/);
                             if (receiptMatch) meta.receipt_url = receiptMatch[1].trim();
                         }
                     }
                     return meta;
                 },
                 openEdit(payment) {
                     const rawAmt = Math.round(parseFloat(payment.amount) || 0);
                     const displayAmt = (this.currencyUnit === 'IRT') ? Math.round(rawAmt / 10) : rawAmt;
                     const meta = this.getPaymentMeta(payment);

                     let rawType = (payment.type || '').toLowerCase().trim();
                     let pType = rawType;
                     if (['booking', 'gateway', 'online_gateway'].includes(rawType)) {
                         pType = 'online';
                     } else if (['bank_transfer', 'card', 'sheba', 'bank'].includes(rawType)) {
                         pType = 'transfer';
                     } else if (['cash', 'in_person'].includes(rawType)) {
                         pType = 'cod';
                     } else if (['cheque', 'installments'].includes(rawType)) {
                         pType = 'installment';
                     }
                     if (!pType) pType = 'manual';

                     let rawSubItem = meta.sub_item || meta.sub_item_label || '';
                     if (!rawSubItem && payment.notes) {
                         const pipeParts = payment.notes.split('|');
                         if (pipeParts.length > 0 && pipeParts[0].trim()) {
                             rawSubItem = pipeParts[0].trim();
                         }
                     }

                     let foundCategory = pType;
                     let foundItem = null;

                     if (this.subItems[pType] && Array.isArray(this.subItems[pType])) {
                         if (rawSubItem) {
                             foundItem = this.subItems[pType].find(i =>
                                 String(i.id).toLowerCase() === String(rawSubItem).toLowerCase() ||
                                 String(i.label).toLowerCase() === String(rawSubItem).toLowerCase() ||
                                 String(i.label).includes(String(rawSubItem)) ||
                                 String(rawSubItem).includes(String(i.label)) ||
                                 (i.id && String(rawSubItem).includes(String(i.id)))
                             );
                         }
                         if (!foundItem && this.subItems[pType].length === 1) {
                             foundItem = this.subItems[pType][0];
                         }
                     }

                     if (!foundItem && rawSubItem) {
                         for (const [cat, list] of Object.entries(this.subItems)) {
                             if (Array.isArray(list)) {
                                 const match = list.find(i =>
                                     String(i.id).toLowerCase() === String(rawSubItem).toLowerCase() ||
                                     String(i.label).toLowerCase() === String(rawSubItem).toLowerCase() ||
                                     String(i.label).includes(String(rawSubItem)) ||
                                     String(rawSubItem).includes(String(i.label)) ||
                                     (i.id && String(rawSubItem).includes(String(i.id)))
                                 );
                                 if (match) {
                                     foundItem = match;
                                     foundCategory = cat;
                                     break;
                                 }
                             }
                         }
                     }

                     if (!foundItem && rawSubItem && String(rawSubItem).startsWith('bank_')) {
                         foundCategory = 'transfer';
                         if (this.subItems['transfer'] && this.subItems['transfer'].length > 0) {
                             foundItem = this.subItems['transfer'].find(i => String(i.id) === String(rawSubItem)) || this.subItems['transfer'][0];
                         }
                     } else if (!foundItem && rawSubItem && String(rawSubItem).startsWith('pos_')) {
                         foundCategory = 'pos';
                         if (this.subItems['pos'] && this.subItems['pos'].length > 0) {
                             foundItem = this.subItems['pos'].find(i => String(i.id) === String(rawSubItem)) || this.subItems['pos'][0];
                         }
                     }

                     if (!foundItem && this.subItems[foundCategory] && Array.isArray(this.subItems[foundCategory]) && this.subItems[foundCategory].length > 0 && !rawSubItem) {
                         foundItem = this.subItems[foundCategory][0];
                     }

                     let matchedLabel = foundItem ? foundItem.label : (meta.sub_item_label || rawSubItem);

                     this.editType = foundCategory;
                     this.editSubItemLabel = matchedLabel || '';
                     if (matchedLabel) meta.display_label = matchedLabel;

                     let cleanNotes = payment.notes || '';
                     if (cleanNotes.includes('آیتم:') || cleanNotes.includes('واریزکننده:') || cleanNotes.includes('کد پیگیری:')) {
                         cleanNotes = cleanNotes.replace(/آیتم:\s*[^\|]+(\s*\|\s*)?/g, '')
                             .replace(/واریزکننده:\s*[^\|]+(\s*\|\s*)?/g, '')
                             .replace(/کد پیگیری:\s*[^\|]+(\s*\|\s*)?/g, '')
                             .replace(/تاریخ فیش:\s*[^\|]+(\s*\|\s*)?/g, '')
                             .replace(/رسید:\s*https?:\/\/[^\s\|]+(\s*\|\s*)?/g, '')
                             .replace(/^[\s\|]+|[\s\|]+$/g, '').trim();
                     } else if (matchedLabel && cleanNotes.startsWith(matchedLabel)) {
                         cleanNotes = cleanNotes.substring(matchedLabel.length).replace(/^[\s\|]+/, '').trim();
                     } else if (rawSubItem && cleanNotes.startsWith(rawSubItem)) {
                         cleanNotes = cleanNotes.substring(rawSubItem.length).replace(/^[\s\|]+/, '').trim();
                     }

                     this.editData = {
                         id: payment.id,
                         amount: displayAmt,
                         type: foundCategory,
                         status: payment.status === 'PENDING' ? 'PAID' : payment.status,
                         gateway_ref: payment.gateway_ref || meta.tracking_code || '',
                         notes: cleanNotes,
                         meta: meta,
                         paid_at_jalali: '{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}'
                     };
                     this.isReadOnly = (payment.status === 'PAID');
                     this.editSubmitting = false;
                     this.editAmountDisplay = this.formatNumber(displayAmt);
                     this.showEditModal = true;

                     this.$nextTick(() => {
                         this.editType = foundCategory;
                         this.editSubItemLabel = matchedLabel || '';
                     });
                 },
                 formatNumber(val) {
                     if (val === null || val === undefined || val === '') return '';
                     const clean = String(val).replace(/,/g, '').trim();
                     if (clean === '') return '';
                     const num = Math.round(parseFloat(clean));
                     if (isNaN(num)) return '';
                     return String(num).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                 },
                 unformatNumber(val) {
                     if (val === null || val === undefined || val === '') return '';
                     const clean = String(val).replace(/,/g, '').trim();
                     if (clean === '') return '';
                     const num = Math.round(parseFloat(clean));
                     return isNaN(num) ? '' : String(num);
                 }
            }">
                <x-ui.accordion-card
                    title="اطلاعات و وضعیت پرداخت"
                    subtitle="مدیریت تراکنش‌ها، رسیدها و سیاست پرداخت سرویس"
                    variant="emerald"
                    :open="true"
                    bodyClass="p-0"
                >
                    <x-slot:icon>
                        <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </x-slot:icon>

                    <x-slot:badge>
                        @if($servicePaymentMode === \Modules\Booking\Entities\BookingService::PAYMENT_MODE_REQUIRED)
                            <x-ui.badge variant="amber" size="xs">سیاست: پرداخت الزامی</x-ui.badge>
                        @elseif($servicePaymentMode === \Modules\Booking\Entities\BookingService::PAYMENT_MODE_OPTIONAL)
                            <x-ui.badge variant="sky" size="xs">سیاست: پرداخت اختیاری</x-ui.badge>
                        @else
                            <x-ui.badge variant="secondary" size="xs">بدون پرداخت</x-ui.badge>
                        @endif
                    </x-slot:badge>

                    <x-slot:actions>
                        @can('booking.payments.manage')
                            @if($servicePaymentMode !== \Modules\Booking\Entities\BookingService::PAYMENT_MODE_NONE)
                                <button type="button"
                                        @click="showCreateModal = true"
                                        class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-all active:scale-95 cursor-pointer">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                    <span class="hidden sm:inline">ثبت پرداخت جدید</span>
                                </button>
                            @endif
                        @endcan
                    </x-slot:actions>

                    @if($servicePaymentMode === \Modules\Booking\Entities\BookingService::PAYMENT_MODE_REQUIRED && $appointment->status === \Modules\Booking\Entities\Appointment::STATUS_PENDING_PAYMENT && !$hasPaidPayment)
                        <div class="p-4 sm:p-5 border-b border-gray-100 dark:border-gray-700/50">
                            <x-ui.alert variant="warning" title="نیاز به ثبت پرداخت">
                                این نوبت به علت عدم پرداخت در وضعیت «در انتظار پرداخت» است. با ثبت پرداخت تاییدشده (پرداخت شده)، وضعیت نوبت خودکار به «تایید شده» تغییر خواهد کرد.
                            </x-ui.alert>
                        </div>
                    @endif

                    @if($payments->isNotEmpty())
                        {{-- جدول دسکتاپ پرداخت‌ها --}}
                        <div class="hidden md:block overflow-x-auto">
                            <table class="min-w-full whitespace-nowrap text-sm text-right">
                                <thead class="bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/60">
                                    <tr>
                                        <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">مبلغ (ریال)</th>
                                        <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">روش پرداخت</th>
                                        <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">وضعیت</th>
                                        <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">کد پیگیری</th>
                                        <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">تاریخ پرداخت</th>
                                        <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">توضیحات</th>
                                        @can('booking.payments.manage')
                                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 text-left">عملیات</th>
                                        @endcan
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                                    @foreach($payments as $payment)
                                        @php
                                            $pStatusMeta = $paymentStatusMap[$payment->status] ?? ['label' => $payment->status, 'class' => 'bg-gray-100 text-gray-700'];
                                            $pModeLabel = $availablePaymentMethods[$payment->type] ?? ($payment->type === 'manual' ? 'ثبت دستی (ادمین)' : ($payment->type === 'booking' ? 'درگاه آنلاین' : $payment->type));
                                            $pBadgeVariant = match($payment->status) {
                                                \Modules\Booking\Entities\BookingPayment::STATUS_PAID => 'emerald',
                                                \Modules\Booking\Entities\BookingPayment::STATUS_PENDING => 'amber',
                                                \Modules\Booking\Entities\BookingPayment::STATUS_FAILED, \Modules\Booking\Entities\BookingPayment::STATUS_CANCELLED => 'rose',
                                                \Modules\Booking\Entities\BookingPayment::STATUS_REFUNDED => 'sky',
                                                default => 'secondary',
                                            };
                                        @endphp
                                        <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-900/30 transition-colors">
                                            <td class="px-5 py-4 font-black text-gray-900 dark:text-white tabular-nums">{{ $faNum(number_format($payment->amount)) }}</td>
                                            <td class="px-5 py-4"><x-ui.badge variant="secondary" size="xs">{{ $pModeLabel }}</x-ui.badge></td>
                                            <td class="px-5 py-4"><x-ui.badge :variant="$pBadgeVariant" :dot="true">{{ $pStatusMeta['label'] }}</x-ui.badge></td>
                                            <td class="px-5 py-4 text-xs text-gray-500 dark:text-gray-400 tabular-nums">{{ $payment->gateway_ref ?: '—' }}</td>
                                            <td class="px-5 py-4 text-xs font-bold text-gray-700 dark:text-gray-300 tabular-nums" dir="ltr">
                                                {{ $payment->paid_at ? $faNum(\Morilog\Jalali\Jalalian::fromDateTime($payment->paid_at)->format('Y/m/d H:i')) : '—' }}
                                            </td>
                                            <td class="px-5 py-4 text-xs text-gray-600 dark:text-gray-300 max-w-xs truncate">
                                                @if(!empty($payment->meta['sub_item']))
                                                    <span class="font-bold block text-gray-800 dark:text-gray-200">{{ $payment->meta['sub_item'] }}</span>
                                                @endif
                                                @if(!empty($payment->notes))
                                                    <span class="text-gray-500 block truncate">{{ $payment->notes }}</span>
                                                @elseif(empty($payment->meta['sub_item']))
                                                    —
                                                @endif
                                            </td>
                                            @can('booking.payments.manage')
                                                <td class="px-5 py-4 text-left">
                                                    <div class="flex items-center justify-end gap-1.5">
                                                        <button type="button"
                                                                @click="openEdit({{ json_encode($payment) }})"
                                                                title="{{ $payment->status === \Modules\Booking\Entities\BookingPayment::STATUS_PAID ? 'مشاهده جزئیات و رسید' : 'بررسی و ویرایش' }}"
                                                                class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 hover:bg-indigo-100 border border-indigo-200/70 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800/50 flex items-center justify-center transition-colors cursor-pointer">
                                                            @if($payment->status === \Modules\Booking\Entities\BookingPayment::STATUS_PAID)
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                            @else
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                            @endif
                                                        </button>

                                                        @if($payment->status !== \Modules\Booking\Entities\BookingPayment::STATUS_CANCELLED)
                                                            <form method="POST" action="{{ route('user.booking.appointments.payments.destroy', [$appointment, $payment]) }}" class="inline-flex">
                                                                @csrf
                                                                @method('DELETE')
                                                                <x-ui.delete-button size="sm" />
                                                            </form>
                                                        @endif
                                                    </div>
                                                </td>
                                            @endcan
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- کارت‌های موبایل پرداخت‌ها --}}
                        <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/50">
                            @foreach($payments as $payment)
                                @php
                                    $pStatusMeta = $paymentStatusMap[$payment->status] ?? ['label' => $payment->status, 'class' => 'bg-gray-100 text-gray-700'];
                                    $pModeLabel = $availablePaymentMethods[$payment->type] ?? ($payment->type === 'manual' ? 'ثبت دستی' : $payment->type);
                                    $pBadgeVariant = match($payment->status) {
                                        \Modules\Booking\Entities\BookingPayment::STATUS_PAID => 'emerald',
                                        \Modules\Booking\Entities\BookingPayment::STATUS_PENDING => 'amber',
                                        \Modules\Booking\Entities\BookingPayment::STATUS_FAILED, \Modules\Booking\Entities\BookingPayment::STATUS_CANCELLED => 'rose',
                                        \Modules\Booking\Entities\BookingPayment::STATUS_REFUNDED => 'sky',
                                        default => 'secondary',
                                    };
                                @endphp
                                <div class="p-4 space-y-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-sm font-black text-gray-900 dark:text-white tabular-nums">{{ $faNum(number_format($payment->amount)) }} ریال</span>
                                        <x-ui.badge :variant="$pBadgeVariant" :dot="true" size="xs">{{ $pStatusMeta['label'] }}</x-ui.badge>
                                    </div>
                                    <div class="flex items-center justify-between text-xs text-gray-500">
                                        <span>{{ $pModeLabel }}</span>
                                        <span class="tabular-nums" dir="ltr">{{ $payment->paid_at ? $faNum(\Morilog\Jalali\Jalalian::fromDateTime($payment->paid_at)->format('Y/m/d H:i')) : '—' }}</span>
                                    </div>
                                    @can('booking.payments.manage')
                                        <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-gray-100 dark:border-gray-700/50">
                                            <button type="button" @click="openEdit({{ json_encode($payment) }})"
                                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-950/40 dark:text-indigo-300 text-xs font-bold">
                                                {{ $payment->status === \Modules\Booking\Entities\BookingPayment::STATUS_PAID ? 'مشاهده رسید' : 'ویرایش' }}
                                            </button>
                                            @if($payment->status !== \Modules\Booking\Entities\BookingPayment::STATUS_CANCELLED)
                                                <form method="POST" action="{{ route('user.booking.appointments.payments.destroy', [$appointment, $payment]) }}" class="inline-flex">
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-ui.delete-button size="sm" />
                                                </form>
                                            @endif
                                        </div>
                                    @endcan
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-6">
                            <x-ui.empty-state title="هنوز پرداختی ثبت نشده است" description="در صورت دریافت وجه یا فیش واریزی، از دکمه «ثبت پرداخت جدید» استفاده کنید." />
                        </div>
                    @endif
                </x-ui.accordion-card>

                {{-- Modal ثبت پرداخت جدید (Bottom Sheet در موبایل) --}}
                <div x-show="showCreateModal"
                     x-cloak
                     class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
                     @keydown.escape.window="showCreateModal = false">
                    <div @click.outside="showCreateModal = false"
                         class="bg-white dark:bg-gray-800 rounded-t-3xl sm:rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto p-5 sm:p-6 shadow-2xl border border-gray-100 dark:border-gray-700 relative">
                        <div class="flex items-center justify-between pb-4 mb-4 border-b border-gray-100 dark:border-gray-700">
                            <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white flex items-center gap-2">
                                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                ثبت پرداخت جدید برای نوبت #{{ $faNum($appointment->id) }}
                            </h3>
                            <button type="button" @click="showCreateModal = false" class="w-8 h-8 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500 flex items-center justify-center cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <form method="POST" action="{{ route('user.booking.appointments.payments.store', $appointment) }}"
                              class="space-y-4"
                              @submit="if(createSubmitting) { $event.preventDefault(); return false; } const amt = parseFloat(unformatNumber(createAmountDisplay)); if(isNaN(amt) || amt <= 0) { window.toast?.error('لطفاً مبلغ معتبری وارد کنید.', 'خطا'); $event.preventDefault(); return false; } createSubmitting = true;">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">مبلغ (به {{ $currencyLabel }}) *</label>
                                    <input type="text"
                                           x-model="createAmountDisplay"
                                           @input="createAmountDisplay = formatNumber($event.target.value)"
                                           required
                                           placeholder="مثلاً ۱,۰۰۰,۰۰۰"
                                           class="{{ $inputClass }} tabular-nums">
                                    <input type="hidden" name="amount" :value="unformatNumber(createAmountDisplay)">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">روش پرداخت *</label>
                                    <select name="type" x-model="createType" required class="{{ $inputClass }}">
                                        @foreach($availablePaymentMethods as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <template x-if="subItems[createType] && subItems[createType].length > 0">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">گزینه / حساب پرداخت *</label>
                                    <select x-model="createSubItemLabel" class="{{ $inputClass }}">
                                        <option value="">-- انتخاب کنید --</option>
                                        <template x-for="item in subItems[createType]" :key="item.id">
                                            <option :value="item.label" x-text="item.label"></option>
                                        </template>
                                    </select>
                                    <input type="hidden" name="sub_item_label" :value="createSubItemLabel">
                                </div>
                            </template>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">وضعیت پرداخت *</label>
                                    <select name="status" required class="{{ $inputClass }}">
                                        <option value="PAID" selected>پرداخت شده (تایید شده)</option>
                                        <option value="PENDING">در انتظار پرداخت</option>
                                        <option value="FAILED">ناموفق</option>
                                        <option value="REFUNDED">استرداد شده</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">تاریخ پرداخت *</label>
                                    <input type="text"
                                           name="paid_at_jalali"
                                           data-jdp
                                           data-jdp-only-date
                                           value="{{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}"
                                           required
                                           class="{{ $inputClass }} dir-ltr text-center">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">کد پیگیری / شناسه مرجع</label>
                                <input type="text" name="gateway_ref" placeholder="مثلاً: 12345678" class="{{ $inputClass }}">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">توضیحات و یادداشت ادمین</label>
                                <textarea name="notes" rows="2" placeholder="یادداشت اختیاری..."
                                          class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3.5 py-2.5 text-sm font-medium text-gray-900 dark:text-white focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all"></textarea>
                            </div>

                            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-gray-100 dark:border-gray-700">
                                <button type="button" @click="showCreateModal = false"
                                        class="px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200 text-xs font-bold hover:bg-gray-200 transition cursor-pointer">
                                    انصراف
                                </button>
                                <button type="submit"
                                        :disabled="createSubmitting"
                                        :class="{ 'opacity-60 cursor-not-allowed': createSubmitting }"
                                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 shadow-xs transition cursor-pointer">
                                    <span x-text="createSubmitting ? 'در حال ثبت...' : 'ثبت پرداخت'">ثبت پرداخت</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Modal ویرایش / مشاهده پرداخت (Bottom Sheet در موبایل) --}}
                <div x-show="showEditModal"
                     x-cloak
                     class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
                     @keydown.escape.window="showEditModal = false">
                    <div @click.outside="showEditModal = false"
                         class="bg-white dark:bg-gray-800 rounded-t-3xl sm:rounded-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto p-5 sm:p-6 shadow-2xl border border-gray-100 dark:border-gray-700 relative">
                        <div class="flex items-center justify-between pb-4 mb-4 border-b border-gray-100 dark:border-gray-700">
                            <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white flex items-center gap-2">
                                <span x-text="isReadOnly ? 'مشاهده جزئیات و رسید پرداخت (تایید شده)' : 'بررسی و تایید پرداخت'"></span>
                            </h3>
                            <button type="button" @click="showEditModal = false" class="w-8 h-8 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500 flex items-center justify-center cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <template x-if="isReadOnly">
                            <div class="mb-4">
                                <x-ui.alert variant="warning">
                                    این پرداخت قبلاً تایید و نهایی شده است و مشخصات آن قفل می‌باشد.
                                </x-ui.alert>
                            </div>
                        </template>

                        <form method="POST" :action="`{{ url('/user/booking/appointments/' . $appointment->id . '/payments') }}/${editData.id}`"
                              class="space-y-4"
                              @submit="if(isReadOnly) { $event.preventDefault(); return false; } if(editSubmitting) { $event.preventDefault(); return false; } const amt = parseFloat(unformatNumber(editAmountDisplay)); if(isNaN(amt) || amt <= 0) { window.toast?.error('لطفاً مبلغ معتبری وارد کنید.', 'خطا'); $event.preventDefault(); return false; } editSubmitting = true;">
                            @csrf
                            @method('PATCH')

                            <template x-if="editData.meta && (editData.meta.payer_name || editData.meta.tracking_code || editData.meta.receipt_url || editData.meta.sub_item)">
                                <div class="bg-indigo-50/70 dark:bg-indigo-950/40 p-4 rounded-2xl border border-indigo-100 dark:border-indigo-900/50 space-y-2.5">
                                    <span class="text-xs font-bold text-indigo-900 dark:text-indigo-200 block">مشخصات پرداخت و فیش ارسالی کاربر</span>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                        <template x-if="editData.meta.payer_name">
                                            <div class="bg-white/80 dark:bg-gray-800/80 p-2.5 rounded-xl border border-indigo-100/60 dark:border-gray-700">
                                                <span class="text-gray-500 block mb-0.5">واریزکننده:</span>
                                                <span class="font-bold text-gray-900 dark:text-gray-100" x-text="editData.meta.payer_name + (editData.meta.payer_mobile ? ' (' + editData.meta.payer_mobile + ')' : '')"></span>
                                            </div>
                                        </template>
                                        <template x-if="editData.meta.tracking_code">
                                            <div class="bg-white/80 dark:bg-gray-800/80 p-2.5 rounded-xl border border-indigo-100/60 dark:border-gray-700">
                                                <span class="text-gray-500 block mb-0.5">کد پیگیری:</span>
                                                <span class="font-bold text-gray-900 dark:text-gray-100" x-text="editData.meta.tracking_code"></span>
                                            </div>
                                        </template>
                                        <template x-if="editData.meta.payment_date">
                                            <div class="bg-white/80 dark:bg-gray-800/80 p-2.5 rounded-xl border border-indigo-100/60 dark:border-gray-700">
                                                <span class="text-gray-500 block mb-0.5">تاریخ فیش:</span>
                                                <span class="font-bold text-gray-900 dark:text-gray-100" x-text="editData.meta.payment_date"></span>
                                            </div>
                                        </template>
                                        <template x-if="editSubItemLabel || editData.meta.sub_item_label || editData.meta.sub_item">
                                            <div class="bg-white/80 dark:bg-gray-800/80 p-2.5 rounded-xl border border-indigo-100/60 dark:border-gray-700">
                                                <span class="text-gray-500 block mb-0.5">حساب / گزینه انتخابی:</span>
                                                <span class="font-bold text-gray-900 dark:text-gray-100" x-text="editSubItemLabel || editData.meta.display_label || editData.meta.sub_item_label || editData.meta.sub_item"></span>
                                            </div>
                                        </template>
                                    </div>
                                    <template x-if="editData.meta.receipt_url">
                                        <a :href="editData.meta.receipt_url" target="_blank"
                                           class="inline-flex items-center justify-center gap-1.5 w-full px-3 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition shadow-xs">
                                            مشاهده و دریافت فایل رسید پرداخت
                                        </a>
                                    </template>
                                </div>
                            </template>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">مبلغ (به {{ $currencyLabel }}) *</label>
                                    <input type="text"
                                           x-model="editAmountDisplay"
                                           @input="editAmountDisplay = formatNumber($event.target.value)"
                                           :disabled="isReadOnly"
                                           required
                                           class="{{ $inputClass }} tabular-nums">
                                    <input type="hidden" name="amount" :value="unformatNumber(editAmountDisplay)">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">روش پرداخت *</label>
                                    <select name="type" x-model="editType" :disabled="isReadOnly" required class="{{ $inputClass }}">
                                        @foreach($availablePaymentMethods as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <template x-if="subItems[editType] && subItems[editType].length > 0">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">گزینه / حساب پرداخت *</label>
                                    <select x-model="editSubItemLabel" :disabled="isReadOnly" required class="{{ $inputClass }}">
                                        <option value="">-- انتخاب کنید --</option>
                                        <template x-for="item in subItems[editType]" :key="item.id">
                                            <option :value="item.label" :selected="editSubItemLabel === item.label" x-text="item.label"></option>
                                        </template>
                                    </select>
                                    <input type="hidden" name="sub_item_label" :value="editSubItemLabel">
                                </div>
                            </template>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">وضعیت پرداخت *</label>
                                    <select name="status" x-model="editData.status" :disabled="isReadOnly" required class="{{ $inputClass }}">
                                        <option value="PAID">پرداخت شده</option>
                                        <option value="PENDING">در انتظار پرداخت</option>
                                        <option value="FAILED">ناموفق</option>
                                        <option value="REFUNDED">استرداد شده</option>
                                        <option value="CANCELLED">لغو شده</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">تاریخ پرداخت *</label>
                                    <input type="text"
                                           name="paid_at_jalali"
                                           x-model="editData.paid_at_jalali"
                                           :disabled="isReadOnly"
                                           data-jdp
                                           data-jdp-only-date
                                           required
                                           class="{{ $inputClass }} dir-ltr text-center">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">کد پیگیری / شناسه مرجع</label>
                                <input type="text" name="gateway_ref" x-model="editData.gateway_ref" :disabled="isReadOnly" class="{{ $inputClass }}">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">توضیحات و یادداشت ادمین</label>
                                <textarea name="notes" x-model="editData.notes" rows="2" :disabled="isReadOnly"
                                          class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3.5 py-2.5 text-sm font-medium text-gray-900 dark:text-white focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all disabled:opacity-60 disabled:cursor-not-allowed"></textarea>
                            </div>

                            <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-gray-100 dark:border-gray-700">
                                <button type="button" @click="showEditModal = false"
                                        class="px-4 py-2.5 rounded-xl bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200 text-xs font-bold hover:bg-gray-200 transition cursor-pointer">
                                    <span x-text="isReadOnly ? 'بستن' : 'انصراف'"></span>
                                </button>
                                <button type="submit"
                                        x-show="!isReadOnly"
                                        :disabled="editSubmitting"
                                        :class="{ 'opacity-60 cursor-not-allowed': editSubmitting }"
                                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700 shadow-xs transition cursor-pointer">
                                    <span x-text="editSubmitting ? 'در حال ذخیره...' : 'ذخیره تغییرات'"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        {{-- کارت ۳: فرم اطلاعات تکمیلی نوبت --}}
        <x-ui.accordion-card
            title="فرم اطلاعات تکمیلی نوبت"
            subtitle="پاسخ‌های ثبت‌شده در فرم اختصاصی سرویس و نقشه دندانی"
            variant="sky"
            :open="true"
        >
            <x-slot:icon>
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </x-slot:icon>

            @if(!empty($formResponses) || !empty($legacyResponses))
                @if(!empty($formResponses))
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        @foreach($formResponses as $response)
                            @php
                                $value = $response['value'];
                                $isToothNumber = isset($response['type']) && $response['type'] === 'tooth_number';

                                $parsedTeeth = [];
                                if ($isToothNumber) {
                                    if (is_array($value)) {
                                        $parsedTeeth = array_values(array_filter(array_map('intval', $value)));
                                    } elseif (is_string($value) && trim($value) !== '') {
                                        $decoded = json_decode($value, true);
                                        if (is_array($decoded)) {
                                            $parsedTeeth = array_values(array_filter(array_map('intval', $decoded)));
                                        } else {
                                            $parsedTeeth = array_values(array_filter(array_map('intval', preg_split('/[\s,،]+/', $value))));
                                        }
                                    } elseif (is_numeric($value)) {
                                        $parsedTeeth = [(int) $value];
                                    }
                                }
                            @endphp

                            <div class="flex flex-col gap-1.5 {{ $isToothNumber ? 'col-span-1 md:col-span-2' : '' }}">
                                <span class="text-xs font-bold text-gray-500 dark:text-gray-400">{{ $response['label'] }}</span>

                                @if($isToothNumber)
                                    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 shadow-xs overflow-hidden mt-1"
                                         x-data="{
                                             selected: @js($parsedTeeth),
                                             isReadOnly: true,
                                             getToothLabel(id) {
                                                 const mapping = {
                                                     1:  { num: 7, pos: 'UR' }, 2:  { num: 6, pos: 'UR' }, 3:  { num: 5, pos: 'UR' }, 4:  { num: 4, pos: 'UR' },
                                                     5:  { num: 3, pos: 'UR' }, 6:  { num: 2, pos: 'UR' }, 7:  { num: 1, pos: 'UR' },
                                                     8:  { num: 1, pos: 'UL' }, 9:  { num: 2, pos: 'UL' }, 10: { num: 3, pos: 'UL' }, 11: { num: 4, pos: 'UL' },
                                                     12: { num: 5, pos: 'UL' }, 13: { num: 6, pos: 'UL' }, 14: { num: 7, pos: 'UL' },
                                                     15: { num: 7, pos: 'LR' }, 16: { num: 6, pos: 'LR' }, 17: { num: 5, pos: 'LR' }, 18: { num: 4, pos: 'LR' },
                                                     19: { num: 3, pos: 'LR' }, 20: { num: 2, pos: 'LR' }, 21: { num: 1, pos: 'LR' },
                                                     22: { num: 1, pos: 'LL' }, 23: { num: 2, pos: 'LL' }, 24: { num: 3, pos: 'LL' }, 25: { num: 4, pos: 'LL' },
                                                     26: { num: 5, pos: 'LL' }, 27: { num: 6, pos: 'LL' }, 28: { num: 7, pos: 'LL' }
                                                 };
                                                 return mapping[id] ?? { num: id, pos: 'UR' };
                                             },
                                             getQuadrantClasses(id) {
                                                 const tooth = this.getToothLabel(id);
                                                 switch(tooth.pos) {
                                                     case 'UR': return '!border-l-4 !border-b-4 !border-cyan-600 dark:!border-cyan-600';
                                                     case 'UL': return '!border-r-4 !border-b-4 !border-cyan-600 dark:!border-cyan-600';
                                                     case 'LR': return '!border-l-4 !border-t-4 !border-cyan-600 dark:!border-cyan-600';
                                                     case 'LL': return '!border-r-4 !border-t-4 !border-cyan-600 dark:!border-cyan-600';
                                                     default:   return '';
                                                 }
                                             },
                                             getQuadrantTeeth(teethArray, pos) {
                                                 return (teethArray || []).map(Number).filter(t => this.getToothLabel(t).pos === pos).sort((a,b) => a - b);
                                             },
                                             toggle(id) {},
                                             is(id) {
                                                 return this.selected.map(Number).includes(Number(id)) ? 'tooth-path tooth-selected' : 'tooth-path tooth-unselected';
                                             }
                                         }">
                                        <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40">
                                            <span class="font-bold text-gray-800 dark:text-gray-100 text-xs sm:text-sm">نقشه دندانی (مشاهده نوبت)</span>
                                            <x-ui.badge variant="indigo" size="xs"><span x-text="selected.length">0</span> دندان</x-ui.badge>
                                        </div>
                                        <div class="px-4 pt-5 pb-2 relative">
                                            <div class="flex justify-center select-none dental-chart-wrapper mx-auto mb-4">
                                                <x-booking::dental-chart/>
                                            </div>
                                        </div>
                                        <div class="px-5 py-3.5 flex items-center gap-3 border-t border-gray-100 dark:border-gray-700/50 bg-gray-50/60 dark:bg-gray-900/20">
                                            <template x-if="selected.length > 0">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-xs text-gray-400 font-bold shrink-0">دندان‌های انتخابی:</span>
                                                    <div class="inline-grid grid-cols-2 select-none">
                                                        <div class="border-l-2 border-b-2 border-slate-300 dark:border-slate-700 pb-1 pl-2 flex items-center justify-end gap-1 min-w-[36px] min-h-[36px]">
                                                            <template x-for="t in getQuadrantTeeth(selected, 'UR')" :key="t">
                                                                <div class="inline-flex items-center justify-center w-8 h-8 m-0.5 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-sm font-black border-0 border-solid rounded-none pointer-events-none"
                                                                     :class="[getQuadrantClasses(t)]" x-text="getToothLabel(t).num"></div>
                                                            </template>
                                                        </div>
                                                        <div class="border-b-2 border-slate-300 dark:border-slate-700 pb-1 pr-2 flex items-center justify-start gap-1 min-w-[36px] min-h-[36px]">
                                                            <template x-for="t in getQuadrantTeeth(selected, 'UL')" :key="t">
                                                                <div class="inline-flex items-center justify-center w-8 h-8 m-0.5 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-sm font-black border-0 border-solid rounded-none pointer-events-none"
                                                                     :class="[getQuadrantClasses(t)]" x-text="getToothLabel(t).num"></div>
                                                            </template>
                                                        </div>
                                                        <div class="border-l-2 border-slate-300 dark:border-slate-700 pt-1 pl-2 flex items-center justify-end gap-1 min-w-[36px] min-h-[36px]">
                                                            <template x-for="t in getQuadrantTeeth(selected, 'LR')" :key="t">
                                                                <div class="inline-flex items-center justify-center w-8 h-8 m-0.5 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-sm font-black border-0 border-solid rounded-none pointer-events-none"
                                                                     :class="[getQuadrantClasses(t)]" x-text="getToothLabel(t).num"></div>
                                                            </template>
                                                        </div>
                                                        <div class="pt-1 pr-2 flex items-center justify-start gap-1 min-w-[36px] min-h-[36px]">
                                                            <template x-for="t in getQuadrantTeeth(selected, 'LL')" :key="t">
                                                                <div class="inline-flex items-center justify-center w-8 h-8 m-0.5 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-sm font-black border-0 border-solid rounded-none pointer-events-none"
                                                                     :class="[getQuadrantClasses(t)]" x-text="getToothLabel(t).num"></div>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                            <template x-if="selected.length === 0">
                                                <span class="text-xs text-gray-400">هیچ دندانی انتخاب نشده است</span>
                                            </template>
                                        </div>
                                    </div>
                                @else
                                    <div class="text-sm text-gray-900 dark:text-gray-100 font-bold p-3.5 bg-gray-50/70 dark:bg-gray-900/40 rounded-xl border border-gray-100 dark:border-gray-700/60">
                                        @if(is_array($value))
                                            {{ implode('، ', array_filter(array_map('strval', $value))) ?: '—' }}
                                        @else
                                            {{ $value !== null && $value !== '' ? $value : '—' }}
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                @if(!empty($legacyResponses))
                    <div class="mt-6 border-t border-gray-100 dark:border-gray-700/60 pt-5">
                        <h3 class="text-xs font-bold text-gray-500 dark:text-gray-400 mb-3">اطلاعات قدیمی (نسخه قبل)</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($legacyResponses as $response)
                                @php $val = $response['value']; @endphp
                                <div class="flex flex-col gap-1">
                                    <span class="text-xs text-gray-400 font-medium">{{ $response['label'] }}</span>
                                    <div class="text-sm text-gray-900 dark:text-gray-100 font-bold p-3 bg-gray-50/70 dark:bg-gray-900/40 rounded-xl border border-gray-100 dark:border-gray-700/60">
                                        @if(is_array($val))
                                            {{ implode('، ', array_filter(array_map('strval', $val))) ?: '—' }}
                                        @else
                                            {{ $val !== null && $val !== '' ? $val : '—' }}
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @else
                <x-ui.empty-state title="فرمی برای این نوبت ثبت نشده است" description="سرویس انتخاب‌شده فاقد فرم تکمیلی است یا پاسخی ثبت نشده است." />
            @endif
        </x-ui.accordion-card>

    </div>
@endsection

@once
    @push('styles')
        <style>
            .custom-quill-wrapper .ql-toolbar.ql-snow {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 0.375rem 0.5rem;
                padding: 0.625rem 0.75rem;
                border: 0;
                border-bottom: 1px solid #e5e7eb;
                border-top-left-radius: 0.75rem;
                border-top-right-radius: 0.75rem;
                background-color: #f9fafb;
                direction: ltr;
                text-align: left;
                font-family: inherit;
            }

            .dark .custom-quill-wrapper .ql-toolbar.ql-snow {
                border-bottom-color: #374151;
                background-color: #1f2937;
            }

            .custom-quill-wrapper .ql-toolbar.ql-snow .ql-formats {
                display: inline-flex;
                align-items: center;
                gap: 0.125rem;
                margin: 0 !important;
                padding-right: 0.5rem;
                border-right: 1px solid #e5e7eb;
            }

            .dark .custom-quill-wrapper .ql-toolbar.ql-snow .ql-formats {
                border-right-color: #374151;
            }

            .custom-quill-wrapper .ql-toolbar.ql-snow .ql-formats:last-child {
                padding-right: 0;
                border-right: 0;
            }

            .custom-quill-wrapper .ql-toolbar.ql-snow button {
                float: none !important;
                display: inline-flex !important;
                align-items: center;
                justify-content: center;
                width: 2rem !important;
                height: 2rem !important;
                padding: 0.35rem !important;
                border-radius: 0.5rem;
                transition: background-color 0.15s ease, color 0.15s ease;
            }

            .custom-quill-wrapper .ql-toolbar.ql-snow button:hover,
            .custom-quill-wrapper .ql-toolbar.ql-snow button.ql-active {
                background-color: rgba(79, 70, 229, 0.1);
                color: #4f46e5;
            }

            .custom-quill-wrapper .ql-toolbar.ql-snow .ql-picker {
                float: none !important;
                height: 2rem;
                display: inline-flex;
                align-items: center;
            }

            .custom-quill-wrapper .ql-toolbar.ql-snow .ql-picker-label {
                display: inline-flex;
                align-items: center;
                gap: 0.25rem;
                height: 2rem;
                padding: 0 0.5rem;
                border-radius: 0.5rem;
            }

            .dark .custom-quill-wrapper .ql-toolbar.ql-snow .ql-stroke {
                stroke: #d1d5db;
            }

            .dark .custom-quill-wrapper .ql-toolbar.ql-snow .ql-fill {
                fill: #d1d5db;
            }

            .dark .custom-quill-wrapper .ql-toolbar.ql-snow .ql-picker-label {
                color: #d1d5db;
            }

            .dark .custom-quill-wrapper .ql-toolbar.ql-snow .ql-picker-options {
                background-color: #1f2937;
                border-color: #374151;
                color: #e5e7eb;
                border-radius: 0.75rem;
            }

            .custom-quill-wrapper .ql-toolbar.ql-snow button:hover .ql-stroke,
            .custom-quill-wrapper .ql-toolbar.ql-snow button.ql-active .ql-stroke {
                stroke: #4f46e5;
            }

            .custom-quill-wrapper .ql-toolbar.ql-snow button:hover .ql-fill,
            .custom-quill-wrapper .ql-toolbar.ql-snow button.ql-active .ql-fill {
                fill: #4f46e5;
            }

            .custom-quill-wrapper .ql-container.ql-snow {
                border: 0;
                border-bottom-left-radius: 0.75rem;
                border-bottom-right-radius: 0.75rem;
                min-height: 180px;
                font-family: inherit;
                font-size: 0.9rem;
                direction: rtl;
                text-align: right;
            }

            .dark .custom-quill-wrapper .ql-container.ql-snow {
                background-color: #111827;
                color: #f3f4f6;
            }

            .custom-quill-wrapper .ql-editor {
                min-height: 180px;
                padding: 1rem 1.25rem;
                line-height: 1.8;
            }

            .custom-quill-wrapper .ql-editor.ql-blank::before {
                right: 1.25rem;
                left: auto;
                font-style: normal;
                color: #9ca3af;
            }
        </style>
    @endpush
@endonce

@php
    $serviceLabel = config('booking.labels.service', 'سرویس');
    $servicesLabel = config('booking.labels.services', 'سرویس‌ها');
    $providerLabel = config('booking.labels.provider', 'ارائه‌دهنده');
    $providersLabel = config('booking.labels.providers', 'ارائه‌دهندگان');
    $settings = $settings ?? \Modules\Booking\Entities\BookingSetting::current();
    $dentalChartEnabled = (bool) ($settings->cure_dental_chart_enabled ?? true);

    /** @var \Modules\Booking\Entities\BookingService $service */
    $isAdminUser = (bool) ($isAdminUser ?? false);
    $isProvider = (bool) ($isProvider ?? false);
    $editingPublicAsProvider = (bool) ($editingPublicAsProvider ?? false);

    /** @var \Modules\Booking\Entities\BookingServiceProvider|null $serviceProvider */
    $serviceProvider = $serviceProvider ?? null;

    $priceOverrideActive = $editingPublicAsProvider
        && $serviceProvider
        && $serviceProvider->override_price_mode === \Modules\Booking\Entities\BookingServiceProvider::OVERRIDE_MODE_OVERRIDE;

    $effectiveBasePrice = old('base_price');
    if ($effectiveBasePrice === null) {
        $effectiveBasePrice = ($priceOverrideActive && $serviceProvider->override_base_price !== null)
            ? $serviceProvider->override_base_price
            : ($service->base_price ?? 0);
    }

    $effectiveDiscountPrice = old('discount_price');
    if ($effectiveDiscountPrice === null) {
        $effectiveDiscountPrice = ($priceOverrideActive)
            ? ($serviceProvider->override_discount_price ?? null)
            : ($service->discount_price ?? null);
    }

    if ($editingPublicAsProvider && $serviceProvider) {
        $discountFromCarbon = $serviceProvider->override_discount_from ?? null;
        $discountToCarbon = $serviceProvider->override_discount_to ?? null;
    } else {
        $discountFromCarbon = $service->discount_from ?? null;
        $discountToCarbon = $service->discount_to ?? null;
    }

    $discountFromValue = old('discount_from');
    $discountToValue = old('discount_to');

    if (!$discountFromValue && $discountFromCarbon) {
        $discountFromValue = class_exists(\Morilog\Jalali\Jalalian::class)
            ? \Morilog\Jalali\Jalalian::fromCarbon($discountFromCarbon)->format('Y/m/d H:i')
            : $discountFromCarbon->format('Y-m-d H:i');
    }

    if (!$discountToValue && $discountToCarbon) {
        $discountToValue = class_exists(\Morilog\Jalali\Jalalian::class)
            ? \Morilog\Jalali\Jalalian::fromCarbon($discountToCarbon)->format('Y/m/d H:i')
            : $discountToCarbon->format('Y-m-d H:i');
    }

    $effectiveCategoryIds = old('category_ids');
    if ($effectiveCategoryIds === null) {
        if ($editingPublicAsProvider && $serviceProvider && $serviceProvider->override_category_id !== null) {
            $effectiveCategoryIds = [$serviceProvider->override_category_id];
        } else {
            $effectiveCategoryIds = (isset($service) && $service->exists) ? $service->categories->pluck('id')->toArray() : [];
            if (empty($effectiveCategoryIds) && !empty($service->category_id)) {
                $effectiveCategoryIds = [$service->category_id];
            }
        }
    }
    $effectiveCategoryIds = array_map('strval', (array) $effectiveCategoryIds);

    $providers = $providers ?? collect();
    $initialProviderIds = $effectiveProviderIds ?? [];
    $effectiveProviderIds = old('provider_ids', $initialProviderIds);
    if (!is_array($effectiveProviderIds)) {
        $effectiveProviderIds = [];
    }
    $effectiveProviderIds = array_map('strval', array_map('intval', $effectiveProviderIds));

    $effectiveFormId = old('appointment_form_id');
    if ($effectiveFormId === null) {
        $effectiveFormId = ($editingPublicAsProvider && $serviceProvider && $serviceProvider->override_appointment_form_id !== null)
            ? $serviceProvider->override_appointment_form_id
            : ($service->appointment_form_id ?? null);
    }

    $effectiveOnlineMode = old('online_booking_mode');
    if ($effectiveOnlineMode === null) {
        $effectiveOnlineMode = ($editingPublicAsProvider && $serviceProvider && $serviceProvider->override_online_booking_mode)
            ? $serviceProvider->override_online_booking_mode
            : ($service->online_booking_mode ?? \Modules\Booking\Entities\BookingService::ONLINE_MODE_INHERIT);
    }

    $effectiveAutoConfirm = old('auto_confirm_online_booking');
    if ($effectiveAutoConfirm === null) {
        $effectiveAutoConfirm = ($editingPublicAsProvider && $serviceProvider && $serviceProvider->override_auto_confirm !== null)
            ? $serviceProvider->override_auto_confirm
            : ($service->auto_confirm_online_booking ?? false);
    }

    $effectivePaymentMode = old('payment_mode');
    if ($effectivePaymentMode === null) {
        $effectivePaymentMode = ($editingPublicAsProvider && $serviceProvider && $serviceProvider->override_payment_mode)
            ? $serviceProvider->override_payment_mode
            : ($service->payment_mode ?? \Modules\Booking\Entities\BookingService::PAYMENT_MODE_NONE);
    }

    $effectivePaymentAmountType = old('payment_amount_type');
    if ($effectivePaymentAmountType === null) {
        $effectivePaymentAmountType = ($editingPublicAsProvider && $serviceProvider)
            ? ($serviceProvider->override_payment_amount_type ?? null)
            : ($service->payment_amount_type ?? 'FULL');
    }

    $effectivePaymentAmountValue = old('payment_amount_value');
    if ($effectivePaymentAmountValue === null) {
        $effectivePaymentAmountValue = ($editingPublicAsProvider && $serviceProvider)
            ? ($serviceProvider->override_payment_amount_value ?? null)
            : ($service->payment_amount_value ?? null);
    }

    $effectiveColor = old('color', $service->color ?? '#4f46e5') ?: '#4f46e5';

    $currencyMap = ['IRR' => 'ریال', 'IRT' => 'تومان'];
    $currencyLabel = $currencyMap[$settings->currency_unit] ?? $settings->currency_unit;

    $inputClass = 'w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3.5 text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all';
    $labelClass = 'block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5';
    $errorClass = 'text-xs font-semibold text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1';

    $statusOptions = [
        ['value' => 'ACTIVE', 'label' => 'فعال'],
        ['value' => 'INACTIVE', 'label' => 'غیرفعال'],
    ];

    $categoryOptions = collect($categories ?? [])->map(fn ($cat) => [
        'value' => (string) $cat->id,
        'label' => $cat->name,
    ])->values()->all();

    $formOptions = collect([['value' => '', 'label' => 'بدون فرم اختصاصی']])
        ->merge(collect($forms ?? [])->map(fn ($f) => ['value' => (string) $f->id, 'label' => $f->name]))
        ->values()
        ->all();

    $providerOptions = collect($providers)->map(fn ($p) => [
        'value' => (string) $p->id,
        'label' => $p->name,
        'subtitle' => $p->email ?? null,
    ])->values()->all();

    $basePriceModeOptions = [
        ['value' => 'per_unit', 'label' => 'به ازای هر واحد / دندان (ضرب در تعداد)'],
        ['value' => 'fixed', 'label' => 'مبلغ ثابت برای کل خدمت (بدون ضرب در تعداد)'],
    ];

    $onlineModeOptions = [
        ['value' => 'INHERIT', 'label' => 'مطابق تنظیمات کلی (INHERIT)'],
        ['value' => 'FORCE_ON', 'label' => 'اجباری فعال (فقط آنلاین)'],
        ['value' => 'FORCE_OFF', 'label' => 'غیرفعال برای رزرو آنلاین'],
    ];

    $paymentModeOptions = [
        ['value' => 'NONE', 'label' => 'بدون پرداخت آنلاین'],
        ['value' => 'OPTIONAL', 'label' => 'اختیاری (مشتری می‌تواند پرداخت کند)'],
        ['value' => 'REQUIRED', 'label' => 'الزامی قبل از تایید نوبت'],
    ];

    $paymentAmountTypeOptions = [
        ['value' => '', 'label' => '— انتخاب کنید —'],
        ['value' => 'FULL', 'label' => 'کل مبلغ سرویس'],
        ['value' => 'DEPOSIT', 'label' => 'بیعانه (درصدی)'],
        ['value' => 'FIXED_AMOUNT', 'label' => 'مبلغ ثابت (' . $currencyLabel . ')'],
    ];
@endphp

<div class="space-y-6">

    {{-- کارت ۱: اطلاعات اصلی --}}
    <div
        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-5 sm:p-6 space-y-5">
        <div class="flex items-center gap-2.5 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <span
                class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                </svg>
            </span>
            <div>
                <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">اطلاعات
                    پایه {{ $serviceLabel }}</h2>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">نام، وضعیت، دسته‌بندی‌ها، فرم
                    و {{ $providersLabel }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @if(!$editingPublicAsProvider)
                <div>
                    <label class="{{ $labelClass }}">نام {{ $serviceLabel }} <span
                            class="text-rose-500">*</span></label>
                    <input type="text"
                           name="name"
                           class="{{ $inputClass }}"
                           value="{{ old('name', $service->name ?? '') }}"
                           required
                           placeholder="مثال: مشاوره تخصصی">
                    @error('name')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                </div>

                <div>
                    <x-ui.select
                        name="status"
                        label="وضعیت {{ $serviceLabel }}"
                        :options="$statusOptions"
                        :value="(string) old('status', $service->status ?? \Modules\Booking\Entities\BookingService::STATUS_ACTIVE)"
                        :searchable="false"
                        :clearable="false"
                        :required="true"
                    />
                    @error('status')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="{{ $labelClass }}">ترتیب نمایش</label>
                    <input type="number"
                           name="sort_order"
                           class="{{ $inputClass }}"
                           value="{{ old('sort_order', $service->sort_order ?? 0) }}"
                           min="0"
                           placeholder="0">
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1.5">
                        اولویت نمایش در لیست و دسته‌بندی‌ها (اعداد کوچکتر زودتر نمایش داده می‌شوند).
                    </p>
                    @error('sort_order')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                </div>
            @endif

            <div>
                <x-ui.searchable-select
                    name="category_ids[]"
                    label="دسته‌های {{ $serviceLabel }} (انتخاب چندگانه)"
                    :options="$categoryOptions"
                    :value="$effectiveCategoryIds"
                    :multiple="true"
                    placeholder="انتخاب دسته‌بندی‌ها..."
                    searchPlaceholder="جستجوی دسته‌بندی..."
                />
                @error('category_ids')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            </div>

            <div>
                <x-ui.select
                    name="appointment_form_id"
                    label="فرم اختصاصی {{ $serviceLabel }}"
                    :options="$formOptions"
                    :value="(string) ($effectiveFormId ?? '')"
                    placeholder="بدون فرم اختصاصی"
                    searchPlaceholder="جستجوی فرم..."
                    :clearable="false"
                />
                @error('appointment_form_id')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            </div>

            @if($isAdminUser)
                <div>
                    <x-ui.searchable-select
                        name="provider_ids[]"
                        label="{{ $providersLabel }} {{ $serviceLabel }}"
                        :options="$providerOptions"
                        :value="$effectiveProviderIds"
                        :multiple="true"
                        color="emerald"
                        placeholder="انتخاب {{ $providersLabel }}..."
                        searchPlaceholder="جستجوی {{ $providerLabel }}..."
                    />
                    @error('provider_ids')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                </div>
            @endif

            <div>
                <x-ui.color-picker
                    name="color"
                    label="رنگ اختصاصی {{ $serviceLabel }}"
                    :value="$effectiveColor"
                />
                @error('color')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            </div>

            {{-- توضیحات --}}
            <div class="col-span-1 md:col-span-2">
                <label class="{{ $labelClass }}">توضیحات {{ $serviceLabel }} (اختیاری)</label>
                <div
                    wire:ignore
                    x-data="{
                        content: @js(old('description', $service->description ?? '')),
                        initQuill() {
                            if (typeof Quill === 'undefined') {
                                setTimeout(() => this.initQuill(), 200);
                                return;
                            }
                            let quill = new Quill(this.$refs.editor, {
                                theme: 'snow',
                                placeholder: 'توضیحات مربوط به این سرویس را در صورت تمایل وارد کنید...',
                                modules: {
                                    toolbar: [
                                        [{ 'header': [1, 2, 3, false] }],
                                        ['bold', 'italic', 'underline', 'strike'],
                                        [{ 'color': [] }, { 'background': [] }],
                                        [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                                        [{ 'align': [] }, { 'direction': 'rtl' }],
                                        ['link'],
                                        ['clean']
                                    ]
                                }
                            });
                            quill.on('text-change', () => {
                                this.content = quill.root.innerHTML;
                                if (this.$refs.hiddenInput) {
                                    this.$refs.hiddenInput.value = this.content;
                                }
                            });
                            if (this.content) {
                                quill.root.innerHTML = this.content;
                            }
                        }
                    }"
                    x-init="initQuill()"
                    class="custom-quill-wrapper border border-gray-200 dark:border-gray-700 rounded-xl bg-white dark:bg-gray-900/50 transition-all focus-within:ring-4 focus-within:ring-indigo-500/10 focus-within:border-indigo-500"
                >
                    <input type="hidden" name="description" x-ref="hiddenInput" :value="content">
                    <div x-ref="editor" class="focus:outline-none min-h-[180px]"></div>
                </div>
                @error('description')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    {{-- کارت ۲: قیمت‌گذاری و تخفیف --}}
    <div
        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-5 sm:p-6 space-y-5">
        <div class="flex items-center gap-2.5 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <span
                class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </span>
            <div>
                <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">قیمت‌گذاری و تخفیف</h2>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">تعرفه پایه، نحوه اعمال در طرح درمان و بازه تخفیف
                    شمسی</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <x-ui.price-input
                    name="base_price"
                    label="قیمت پایه ({{ $currencyLabel }})"
                    :value="$effectiveBasePrice"
                    :currency="$currencyLabel"
                />
                @error('base_price')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            </div>

            @if($dentalChartEnabled)
                <div>
                    <x-ui.select
                        name="base_price_mode"
                        label="نوع اعمال قیمت پایه در طرح درمان"
                        :options="$basePriceModeOptions"
                        :value="(string) old('base_price_mode', $service->base_price_mode ?? 'per_unit')"
                        :searchable="false"
                        :clearable="false"
                    />
                    @error('base_price_mode')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                </div>
            @endif

            <div>
                <x-ui.price-input
                    name="discount_price"
                    label="قیمت تخفیفی (اختیاری)"
                    :value="$effectiveDiscountPrice ?? ''"
                    :currency="$currencyLabel"
                />
                @error('discount_price')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            </div>

            <div class="hidden md:block"></div>

            <div>
                <label class="{{ $labelClass }}">شروع تخفیف</label>
                <div class="relative">
                    <input type="text"
                           name="discount_from"
                           class="{{ $inputClass }} text-left dir-ltr pl-10"
                           data-jdp
                           data-jdp-time="true"
                           value="{{ $discountFromValue }}"
                           placeholder="1405/01/01 08:00">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1.5">تاریخ و ساعت به صورت شمسی</p>
                @error('discount_from')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="{{ $labelClass }}">پایان تخفیف</label>
                <div class="relative">
                    <input type="text"
                           name="discount_to"
                           class="{{ $inputClass }} text-left dir-ltr pl-10"
                           data-jdp
                           data-jdp-time="true"
                           value="{{ $discountToValue }}"
                           placeholder="1405/01/30 23:59">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1.5">در صورت خالی بودن، بدون محدودیت پایان
                    است</p>
                @error('discount_to')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    {{-- کارت ۳: رزرو آنلاین و سیاست پرداخت --}}
    <div x-data="{ paymentMode: @js((string) $effectivePaymentMode) }"
         @payment_mode-changed="paymentMode = $event.detail"
         class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-5 sm:p-6 space-y-5">
        <div class="flex items-center gap-2.5 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <span
                class="w-8 h-8 rounded-lg bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/>
                </svg>
            </span>
            <div>
                <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">رزرو آنلاین و پرداخت</h2>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">تنظیمات دسترسی آنلاین، تایید خودکار و بیعانه یا
                    پرداخت کامل</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <x-ui.select
                    name="online_booking_mode"
                    label="وضعیت رزرو آنلاین"
                    :options="$onlineModeOptions"
                    :value="(string) $effectiveOnlineMode"
                    :searchable="false"
                    :clearable="false"
                    :required="true"
                />
                @error('online_booking_mode')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            </div>

            <div>
                <x-ui.select
                    name="payment_mode"
                    label="سیاست پرداخت آنلاین"
                    :options="$paymentModeOptions"
                    :value="(string) $effectivePaymentMode"
                    :searchable="false"
                    :clearable="false"
                    :required="true"
                />
                @error('payment_mode')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            </div>

            <div
                class="flex items-center justify-between gap-4 p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                <div>
                    <p class="text-xs font-bold text-gray-800 dark:text-gray-100">تایید خودکار رزروهای آنلاین</p>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">نوبت‌های آنلاین بدون نیاز به تایید
                        دستی ثبت می‌شوند.</p>
                </div>
                <x-ui.toggle name="auto_confirm_online_booking" :checked="(bool) $effectiveAutoConfirm"/>
            </div>

            <div
                class="flex items-center justify-between gap-4 p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                <div>
                    <p class="text-xs font-bold text-gray-800 dark:text-gray-100">شارژ کیف پول سیستمی پس از پرداخت</p>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">مبلغ پرداختی مستقیماً به کیف پول
                        مراجع واریز می‌شود.</p>
                </div>
                <x-ui.toggle name="credit_client_wallet"
                             :checked="(bool) old('credit_client_wallet', $service->credit_client_wallet ?? false)"/>
            </div>

            <div x-show="paymentMode !== 'NONE'" x-cloak class="transition-all">
                <x-ui.select
                    name="payment_amount_type"
                    label="نوع مبلغ پرداخت"
                    :options="$paymentAmountTypeOptions"
                    :value="(string) ($effectivePaymentAmountType ?? '')"
                    :searchable="false"
                    :clearable="false"
                />
                @error('payment_amount_type')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            </div>

            <template x-if="paymentMode !== 'NONE'">
                <div class="transition-all">
                    <x-ui.price-input
                        name="payment_amount_value"
                        label="مقدار پرداخت"
                        :value="$effectivePaymentAmountValue"
                        :currency="$currencyLabel"
                        :show-words="true"
                        placeholder="مثال: 20 برای درصد یا مبلغ ثابت"
                    />
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1.5">
                        برای بیعانه درصد (مثلاً 20) و برای مبلغ ثابت، قیمت ({{ $currencyLabel }}) را وارد کنید.
                    </p>
                    @error('payment_amount_value')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                </div>
            </template>
        </div>
    </div>

    {{-- کارت ۴: تنظیمات پیشرفته --}}
    <div
        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-5 sm:p-6 space-y-5">
        <div class="flex items-center gap-2.5 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <span
                class="w-8 h-8 rounded-lg bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </span>
            <div>
                <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">تنظیمات پیشرفته</h2>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">سفارشی‌سازی ساعات ثبت، الزام چارت دندان و
                    دسترسی {{ $providerLabel }}</p>
            </div>
        </div>

        <div class="space-y-3">
            @if(!($editingPublicAsProvider ?? false))
                <div
                    class="flex items-center justify-between gap-4 p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                    <div>
                        <p class="text-xs font-bold text-gray-800 dark:text-gray-100">فعال‌سازی زمان‌بندی سفارشی برای
                            ثبت دستی ساعت شروع/پایان</p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">در صورت فعال بودن، در مرحله
                            انتخاب اسلات می‌توانید ساعت شروع و پایان را دستی وارد کنید.</p>
                        @error('custom_schedule_enabled')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                    </div>
                    <x-ui.toggle name="custom_schedule_enabled"
                                 :checked="(bool) old('custom_schedule_enabled', $service->custom_schedule_enabled ?? false)"/>
                </div>

                @if($dentalChartEnabled)
                    <div
                        class="flex items-center justify-between gap-4 p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                        <div>
                            <p class="text-xs font-bold text-gray-800 dark:text-gray-100">الزام به انتخاب دندان روی چارت
                                در طرح درمان</p>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">برای خدمات عمومی (مثل ویزیت،
                                OPG یا بیهوشی) این گزینه را غیرفعال کنید تا بدون انتخاب دندان به طرح درمان اضافه
                                شود.</p>
                        </div>
                        <div class="shrink-0">
                            <input type="hidden" name="requires_tooth_selection" value="0">
                            <x-ui.toggle name="requires_tooth_selection"
                                         :checked="(bool) old('requires_tooth_selection', $service->requires_tooth_selection ?? true)"/>
                        </div>
                    </div>
                @endif
            @endif

            @if($isAdminUser)
                <div
                    class="flex items-center justify-between gap-4 p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                    <div>
                        <p class="text-xs font-bold text-gray-800 dark:text-gray-100">اجازه شخصی‌سازی قیمت و وضعیت
                            توسط {{ $providerLabel }}</p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">امکان تغییر قیمت یا وضعیت سرویس
                            عمومی برای هر {{ $providerLabel }} به صورت مجزا.</p>
                    </div>
                    <x-ui.toggle name="provider_can_customize"
                                 :checked="(bool) old('provider_can_customize', $service->provider_can_customize ?? false)"/>
                </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.jalaliDatepicker && typeof window.jalaliDatepicker.startWatch === 'function') {
                window.jalaliDatepicker.startWatch();
            }

            function formatPrice(input) {
                if (!input) return;
                let value = input.value.replace(/,/g, '').replace(/[^0-9]/g, '');
                input.value = value ? parseInt(value, 10).toLocaleString('en-US') : '';
            }

            const priceInputs = document.querySelectorAll('.price-format');
            priceInputs.forEach(input => {
                formatPrice(input);
                input.addEventListener('input', () => formatPrice(input));
            });

            const form = document.querySelector('form[action*="services"]');
            if (form) {
                form.addEventListener('submit', function () {
                    priceInputs.forEach(input => {
                        if (input) input.value = input.value.replace(/,/g, '');
                    });
                });
            }
        });
    </script>
@endpush

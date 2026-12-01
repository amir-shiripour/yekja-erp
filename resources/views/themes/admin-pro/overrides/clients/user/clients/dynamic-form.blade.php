{{-- Admin Pro Override: clients::user.clients.dynamic-form --}}
@php
    $baseInputClass = "w-full rounded-xl border border-gray-200 bg-gray-50/70 px-4 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all duration-200 dark:border-gray-700 dark:bg-gray-800/70 dark:text-gray-100 dark:focus:bg-gray-900";
    $labelClass = "block text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5";
    $labelSingular = config('clients.labels.singular', 'مشتری');
    $labelPlural = config('clients.labels.plural', 'مشتریان');

    $isBookingActive = \Modules\Clients\Entities\ClientForm::isBookingModuleActive();
    $isQueueEnabled = $isBookingActive
        && class_exists(\Modules\Booking\Entities\BookingSetting::class)
        && \Modules\Booking\Entities\BookingSetting::isQueueEnabled();

    $fields = array_values(array_filter($schema['fields'] ?? [], function ($f) use ($isBookingActive, $isQueueEnabled) {
        if (($f['type'] ?? null) === 'booking_waitlist' || ($f['id'] ?? null) === 'booking_waitlist') {
            return $isBookingActive && $isQueueEnabled;
        }
        return true;
    }));

    $grouped = collect($fields)->groupBy(fn ($f) => $f['group'] ?? '');
@endphp

<div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8">
    {{-- Page Header (Matched to Admin Pro Redesigns) --}}
    <header class="space-y-2.5 sm:space-y-3">
        <x-ui.breadcrumb :items="[
            ['label' => $labelPlural, 'href' => route('user.clients.index')],
            ['label' => $client?->id ? 'ویرایش پرونده' : 'ثبت پرونده جدید'],
        ]" />

        <div class="flex items-center justify-between gap-2.5 sm:gap-6">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                    <svg class="w-5 h-5 sm:w-5.5 sm:h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        @if($client?->id)
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        @else
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                        @endif
                    </svg>
                </span>
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                        {{ $client?->id ? 'ویرایش پرونده ' . $client->full_name : 'ثبت پرونده جدید' }}
                    </h1>
                    <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                        {{ $client?->id
                            ? 'ویرایش اطلاعات ' . $labelSingular
                            : 'اطلاعات ' . $labelSingular . ' را با دقت وارد کنید' }}
                    </p>
                </div>
            </div>

            <a href="{{ route('user.clients.index') }}"
               class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors shrink-0">
                <svg class="w-4 h-4 rtl:rotate-180 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>بازگشت</span>
            </a>
        </div>
    </header>

    @if (session('success'))
        <x-ui.alert type="success">{{ session('success') }}</x-ui.alert>
    @endif

    <div class="space-y-6">
        @if(empty($fields))
            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-xs p-6">
                <x-ui.empty-state
                    title="هنوز ساختار فرمی برای این ماژول تعریف نشده است"
                    description="از بخش تنظیمات » فرم‌ساز برای تعریف فیلدها استفاده کنید."
                />
            </div>
        @else
            @foreach($grouped as $groupName => $groupFields)
                <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-xs p-5 sm:p-6 space-y-5">
                    <div class="flex items-center gap-2.5 pb-3 border-b border-gray-100 dark:border-gray-800">
                        <span class="flex items-center justify-center w-6 h-6 rounded-lg bg-indigo-50 text-indigo-600 text-xs font-bold dark:bg-indigo-950/60 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-900/50">
                            {{ $loop->iteration }}
                        </span>
                        <h2 class="text-sm sm:text-base font-bold text-gray-900 dark:text-white">
                            {{ $groupName !== '' ? $groupName : 'اطلاعات فرم' }}
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-5 items-start">
                        @foreach($groupFields as $i => $field)
                            @php
                                $fid = $field['id'] ?? "f{$loop->index}";
                                $width = $field['width'] ?? 'full';
                                $widthClass = match ($width) {
                                    '1/2' => 'md:col-span-1 lg:col-span-3',
                                    '1/3' => 'md:col-span-1 lg:col-span-2',
                                    default => 'md:col-span-2 lg:col-span-6',
                                };
                            @endphp

                            <div wire:key="df-{{ $fid }}" class="col-span-1 {{ $widthClass }}">
                                <label class="{{ $labelClass }}">
                                    {{ $field['label'] ?? $fid }}
                                    @if(($field['required'] ?? false))
                                        <span class="text-rose-500">*</span>
                                    @elseif($this->isFieldConditionallyRequired($fid))
                                        <span class="text-amber-500" title="این فیلد به صورت شرطی الزامی است">*</span>
                                    @endif
                                </label>

                                @include('clients::user.clients._dynamic-field', [
                                    'field' => $field,
                                    'fid' => $fid,
                                ])
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        @endif

        {{-- Sticky Footer Actions --}}
        <x-ui.submit-bar
            :cancel-href="route('user.clients.index')"
            cancel-label="انصراف و بازگشت"
            wire-click="save"
            wire-target="save"
            submit-label="ذخیره تغییرات"
            loading-label="در حال پردازش..."
        />
    </div>

    {{-- One-time Password Created Modal --}}
    <div x-data="{ open: false, username: '', password: '' }"
         x-on:client-password-created.window="open = true; username = $event.detail.username; password = $event.detail.password;">
        <template x-if="open">
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
                <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl max-w-md w-full border border-gray-200 dark:border-gray-800 overflow-hidden">
                    <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between bg-gray-50/50 dark:bg-gray-900/50">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">اطلاعات ورود کاربر</h3>
                        <button @click="open = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="px-5 py-4 space-y-3 text-sm">
                        <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                            این اطلاعات فقط یک‌بار نمایش داده می‌شود. لطفاً برای ارسال به کاربر کپی کنید.
                        </p>

                        <div class="flex items-center justify-between bg-gray-50 dark:bg-gray-800/70 rounded-xl px-3.5 py-2.5 border border-gray-100 dark:border-gray-800">
                            <span class="text-xs text-gray-500 dark:text-gray-400">نام کاربری</span>
                            <span class="font-mono text-xs font-semibold text-gray-900 dark:text-gray-100" x-text="username"></span>
                        </div>

                        <div class="flex items-center justify-between bg-gray-50 dark:bg-gray-800/70 rounded-xl px-3.5 py-2.5 border border-gray-100 dark:border-gray-800">
                            <span class="text-xs text-gray-500 dark:text-gray-400">رمز عبور</span>
                            <span class="font-mono text-xs font-semibold text-rose-600 dark:text-rose-400" x-text="password"></span>
                        </div>

                        <button type="button"
                                @click="
                                    const text = 'user: ' + username + ' | pass: ' + password;
                                    if (navigator && navigator.clipboard && navigator.clipboard.writeText) {
                                        navigator.clipboard.writeText(text);
                                    } else {
                                        const el = document.createElement('textarea');
                                        el.value = text;
                                        document.body.appendChild(el);
                                        el.select();
                                        document.execCommand('copy');
                                        document.body.removeChild(el);
                                    }
                                "
                                class="w-full mt-1 inline-flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-gray-900 text-white text-xs font-medium hover:bg-gray-800 dark:bg-gray-700 dark:hover:bg-gray-600 transition-colors">
                            کپی نام کاربری و رمز
                        </button>
                    </div>

                    <div class="px-5 py-3.5 border-t border-gray-100 dark:border-gray-800 flex justify-between gap-2 bg-gray-50/40 dark:bg-gray-900/40">
                        <button type="button" @click="open = false"
                                class="px-4 py-2 rounded-xl text-xs font-medium border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            متوجه شدم
                        </button>
                        <button type="button" @click="window.location='{{ route('user.clients.index') }}'"
                                class="px-4 py-2 rounded-xl text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 transition-colors">
                            رفتن به لیست {{ $labelPlural }}
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>

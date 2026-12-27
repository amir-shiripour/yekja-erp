@php
    $toFa = static function ($value): string {
        return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], (string) $value);
    };

    $statusConfig = match($contract->status) {
        'signed' => ['label' => 'امضا شده', 'variant' => 'emerald'],
        'active' => ['label' => 'فعال', 'variant' => 'indigo'],
        'pending_signature' => ['label' => 'در انتظار امضا', 'variant' => 'amber'],
        'cancelled' => ['label' => 'لغو شده', 'variant' => 'rose'],
        default => ['label' => 'پیش‌نویس', 'variant' => 'slate'],
    };

    $rawEntity = strtolower(class_basename($contract->contractable_type ?? $contract->entity_type ?? ''));
    $entityTypeLabel = match($rawEntity) {
        'treatmentplan', 'treatment_plan' => 'طرح درمان',
        'technician', 'fieldservicetechnician', 'field_service_technician', 'technician_onboarding' => 'تکنسین خدمات میدانی',
        'client' => 'مراجع / مشتری',
        'user' => 'کاربر سیستم',
        'appointment' => 'نوبت',
        'order' => 'سفارش',
        'invoice' => 'فاکتور',
        'project' => 'پروژه',
        'lead' => 'سرنخ فروش',
        '' => '—',
        default => 'موجودیت سیستمی',
    };
@endphp

<div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8">
        {{-- Header & Actions --}}
        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all space-y-4">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight tabular-nums">
                                قرارداد شماره {{ $toFa($contract->contract_number) }}
                            </h1>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                            قالب: <span
                                class="font-bold text-gray-700 dark:text-gray-300">{{ $contract->template->name ?? '—' }}</span>
                        </p>
                    </div>
                </div>

                <div id="contract-show-actions"
                     class="flex items-center gap-1.5 sm:gap-2 overflow-x-auto no-scrollbar shrink-0">
                    <x-ui.action-button :href="route('user.contracts.index')" variant="neutral" size="md"
                                        label="بازگشت به لیست" :responsive="true">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                    </x-ui.action-button>

                    <x-ui.action-button :href="route('user.contracts.print', $contract->id)" target="_blank"
                                        variant="neutral" size="md" label="چاپ" :responsive="true">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                        </svg>
                    </x-ui.action-button>

                    <x-ui.action-button :href="route('user.contracts.pdf', $contract->id)" target="_blank"
                                        variant="rose" size="md" label="دانلود PDF" :responsive="true">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                    </x-ui.action-button>


                    @if(in_array($contract->status, ['active', 'pending_signature'], true))
                        <x-ui.action-button :href="route('profile.show', ['active_tab' => 'contracts', 'sign_contract' => $contract->id])"
                                            variant="indigo" size="md" label="مطالعه و امضا" :responsive="true">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                            </svg>
                        </x-ui.action-button>

                        @include('contractforge::user.contracts.partials.cancel-modal', ['contract' => $contract])
                    @endif
                </div>
            </div>
        </header>

        {{-- Alerts --}}
        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز" :dismissible="true">
                {{ session('success') }}
            </x-ui.alert>
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" title="بروز خطا" :dismissible="true">
                {{ session('error') }}
            </x-ui.alert>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 items-start">
            {{-- Document Preview --}}
            <div
                class="lg:col-span-3 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-8">
                <div
                    class="bg-white text-gray-900 rounded-xl border border-gray-200/80 p-4 sm:p-8 max-w-4xl mx-auto overflow-x-auto">
                    {!! $contract->rendered_body ?? $contract->rendered_html ?? '' !!}
                </div>
            </div>

            {{-- Metadata Sidebar --}}
            <div class="space-y-4 lg:sticky lg:top-20">
                <x-ui.accordion-card title="مشخصات سند">
                    <div class="space-y-3.5 text-sm">
                        <div
                            class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-gray-700/60">
                            <span class="text-xs text-gray-500 dark:text-gray-400">شماره سند</span>
                            <span
                                class="font-bold text-gray-900 dark:text-gray-100 tabular-nums">{{ $toFa($contract->contract_number) }}</span>
                        </div>
                        <div
                            class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-gray-700/60">
                            <span class="text-xs text-gray-500 dark:text-gray-400">وضعیت</span>
                            <x-ui.badge :variant="$statusConfig['variant']" size="sm"
                                        :dot="true">{{ $statusConfig['label'] }}</x-ui.badge>
                        </div>
                        <div
                            class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-gray-700/60">
                            <span class="text-xs text-gray-500 dark:text-gray-400">تاریخ صدور</span>
                            <span
                                class="text-xs font-semibold text-gray-800 dark:text-gray-200 tabular-nums">{{ $contract->created_at ? $toFa(\Morilog\Jalali\Jalalian::fromDateTime($contract->created_at)->format('Y/m/d H:i')) : '—' }}</span>
                        </div>
                        @if($contract->signed_at)
                            <div
                                class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-gray-700/60">
                                <span class="text-xs text-gray-500 dark:text-gray-400">تاریخ امضا</span>
                                <span
                                    class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 tabular-nums">{{ $toFa(\Morilog\Jalali\Jalalian::fromDateTime($contract->signed_at)->format('Y/m/d H:i')) }}</span>
                            </div>
                        @endif
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-gray-500 dark:text-gray-400">موجودیت مرتبط</span>
                            <span class="text-xs font-semibold text-gray-800 dark:text-gray-200">
                                {{ $entityTypeLabel }} @if(($contract->contractable_id ?? $contract->entity_id) !== null)
                                    #{{ $toFa($contract->contractable_id ?? $contract->entity_id) }}
                                @endif
                            </span>
                        </div>
                    </div>
                </x-ui.accordion-card>

                @php
                    $sigMeta = is_array($contract->meta) ? $contract->meta : [];
                    $hasSigInfo = $contract->status === 'signed' || (!empty($signatureLogs) && $signatureLogs->isNotEmpty());
                @endphp
                @if($hasSigInfo)
                    <x-ui.accordion-card title="گواهی و لاگ امضای الکترونیکی" :open="false">
                        <div class="space-y-4 text-xs">
                            @if(!empty($sigMeta['signature_path']))
                                <div
                                    class="p-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white text-center">
                                    <img src="{{ route('user.contracts.signature_image', $contract->id) }}"
                                         alt="امضای دیجیتال" class="max-h-24 mx-auto object-contain">
                                </div>
                            @endif

                            @if($contract->status === 'signed')
                                <div class="space-y-2 pb-3 border-b border-gray-100 dark:border-gray-700/60">
                                    @if(!empty($sigMeta['document_hash']))
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-gray-500 dark:text-gray-400">اثرانگشت سند</span>
                                            <span dir="ltr"
                                                  class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400">{{ strtoupper(substr($sigMeta['document_hash'], 0, 12)) }}</span>
                                        </div>
                                    @endif
                                    @if(!empty($sigMeta['otp_phone_masked']))
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-gray-500 dark:text-gray-400">تأیید پیامکی OTP</span>
                                            <span dir="ltr"
                                                  class="font-bold text-emerald-600 dark:text-emerald-400">{{ $sigMeta['otp_phone_masked'] }}</span>
                                        </div>
                                    @endif
                                    @if(!empty($sigMeta['signed_ip']))
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-gray-500 dark:text-gray-400">آی‌پی امضاکننده</span>
                                            <span dir="ltr"
                                                  class="text-gray-700 dark:text-gray-300">{{ $sigMeta['signed_ip'] }}</span>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if(!empty($signatureLogs) && $signatureLogs->isNotEmpty())
                                <div class="space-y-2 max-h-72 overflow-y-auto pe-1 pb-2">
                                    <div class="font-bold text-gray-700 dark:text-gray-200">خط زمانی لاگ
                                        ({{ $toFa($signatureLogs->count()) }})
                                    </div>
                                    @foreach($signatureLogs as $log)
                                        @php
                                            $logVariant = $log->status === 'success' ? 'emerald' : ($log->status === 'blocked' ? 'amber' : 'rose');
                                            $logStatusLabel = match ($log->status) {
                                                'success' => 'موفق',
                                                'blocked' => 'مسدود',
                                                'failed', 'error' => 'ناموفق',
                                                'warning' => 'هشدار',
                                                'pending' => 'در انتظار',
                                                'expired' => 'منقضی',
                                                default => 'نامشخص',
                                            };
                                            $logTime = $log->created_at ? $toFa(\Morilog\Jalali\Jalalian::fromDateTime($log->created_at)->format('Y/m/d H:i:s')) : '—';
                                        @endphp
                                        <div
                                            class="p-2.5 rounded-xl bg-gray-50/80 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60 space-y-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <span
                                                    class="font-bold text-gray-800 dark:text-gray-100">{{ $log->eventLabel() }}</span>
                                                <x-ui.badge :variant="$logVariant"
                                                            size="sm">{{ $logStatusLabel }}</x-ui.badge>
                                            </div>
                                            <div
                                                class="flex items-center justify-between text-[10.5px] text-gray-400 tabular-nums">
                                                <span>{{ $logTime }}</span>
                                                <span dir="ltr">{{ $log->ip_address ?: '—' }}</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </x-ui.accordion-card>
                @endif
            </div>
        </div>
    </div>

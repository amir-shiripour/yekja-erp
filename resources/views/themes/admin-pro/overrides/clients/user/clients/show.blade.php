@php
    use Modules\Clients\Entities\Client;
    use Modules\Tasks\Entities\Task;
    use Modules\Workflows\Entities\Workflow;
    use Morilog\Jalali\Jalalian;
    use Carbon\Carbon;
    use Modules\Services\App\Http\Models\Status;

    $title = 'نمایش ' . config('clients.labels.singular');

    /** @var Client $client */
    $statusObj   = optional($client->status);
    $statusLabel = $statusObj->label ?? 'بدون وضعیت';
    $statusKey   = $statusObj->key   ?? null;

    $statusBadgeClasses = match ($statusKey) {
        'new'        => 'bg-blue-50 text-blue-700 border-blue-100 dark:bg-blue-900/30 dark:text-blue-200 dark:border-blue-800',
        'active'     => 'bg-emerald-50 text-emerald-700 border-emerald-100 dark:bg-emerald-900/30 dark:text-emerald-200 dark:border-emerald-800',
        'pending'    => 'bg-amber-50 text-amber-700 border-amber-100 dark:bg-amber-900/30 dark:text-amber-200 dark:border-amber-800',
        'cancelled'  => 'bg-red-50 text-red-700 border-red-100 dark:bg-red-900/30 dark:text-red-200 dark:border-red-800',
        'blacklist'  => 'bg-gray-800 text-gray-100 border-gray-900 dark:bg-black dark:text-gray-100 dark:border-gray-900',
        default      => 'bg-gray-100 text-gray-600 border-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:border-gray-600',
    };

    $clientCallsModule   = \App\Models\Module::where('slug', 'clientcalls')->first();
    $followUpsModule     = \App\Models\Module::where('slug', 'followups')->first();
    $bookingModule       = $bookingModule ?? \App\Models\Module::where('slug', 'booking')->first();
    $workflowsModule     = $workflowsModule ?? \App\Models\Module::where('slug', 'workflows')->first();
    $servicesModule      = \App\Models\Module::where('slug', 'services')->first();
    $walletModule        = $walletModule ?? \App\Models\Module::where('slug', 'wallet')->first();

    $isDirectAdminActive = \Modules\Services\App\Http\Models\Order::isDirectAdminActive();
    $isDomainManagerActive = \Modules\Services\App\Http\Models\Order::isDomainManagerActive();

    $showServicesTab     = $servicesModule && $servicesModule->installed && $servicesModule->active;
    $showWalletTab       = ($walletModule && $walletModule->installed && $walletModule->active)
                        || (\Nwidart\Modules\Facades\Module::has('Wallet') && \Nwidart\Modules\Facades\Module::isEnabled('Wallet'));

    $currency      = $currency ?? (class_exists(\Modules\Settings\Entities\Setting::class) ? (\Modules\Settings\Entities\Setting::where('key', 'currency')->value('value') ?? 'toman') : 'toman');
    $currencyLabel = $currency === 'rial' ? 'ریال' : 'تومان';

    $clientWallet        = $clientWallet ?? null;
    $clientWalletBalance = $clientWallet ? (float)$clientWallet->balance : 0;
    $walletCurrencyLabel = ($clientWallet && ($clientWallet->currency === 'rial' || $clientWallet->currency === 'IRR')) ? 'ریال' : $currencyLabel;

    $showWorkflowTab     = $workflowsModule && $workflowsModule->installed && $workflowsModule->active
                        && class_exists(Workflow::class)
                        && \Illuminate\Support\Facades\Schema::hasTable('workflows')
                        && isset($availableWorkflows)
                        && $availableWorkflows->isNotEmpty();

    $clientDomainsCount  = ($isDomainManagerActive && \Illuminate\Support\Facades\Schema::hasColumn('domain_records', 'client_id'))
                        ? \Modules\DomainManager\Entities\DomainRecord::where('client_id', $client->id)->count()
                        : 0;

    $clientAccountsCount = ($isDirectAdminActive && \Illuminate\Support\Facades\Schema::hasColumn('da_accounts', 'client_id'))
                        ? \Modules\DirectAdmin\Entities\DaAccount::where('client_id', $client->id)->count()
                        : 0;

    $hasDomains          = $clientDomainsCount > 0;
    $hasAccounts         = $clientAccountsCount > 0;

    $showDomainTab       = $isDomainManagerActive && $hasDomains;
    $showDirectAdminTab  = $isDirectAdminActive && $hasAccounts;

    $statusMap = [
        'planned' => ['label' => 'برنامه‌ریزی شده', 'class' => 'bg-blue-50 text-blue-700 border-blue-100 dark:bg-blue-900/40 dark:text-blue-200 dark:border-blue-700'],
        'done'    => ['label' => 'انجام شده', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-100 dark:bg-emerald-900/40 dark:text-emerald-200 dark:border-emerald-700'],
        'failed'  => ['label' => 'ناموفق', 'class' => 'bg-red-50 text-red-700 border-red-100 dark:bg-red-900/40 dark:text-red-200 dark:border-red-700'],
        'canceled'=> ['label' => 'لغو شده', 'class' => 'bg-gray-100 text-gray-600 border-gray-200 dark:bg-gray-700/60 dark:text-gray-200 dark:border-gray-600'],
    ];

    $faNum = function($str) {
        if (is_null($str)) return '';
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace(range(0, 9), $persian, (string)$str);
    };

    $toJalali = function ($date) {
        if (!$date) return null;
        try {
            if ($date instanceof \Carbon\Carbon && $date->year < 1900) {
                return new Jalalian($date->year, $date->month, $date->day, $date->hour, $date->minute, $date->second);
            }
            if ($date instanceof \Carbon\Carbon) return Jalalian::fromCarbon($date);
            return Jalalian::fromDateTime($date);
        } catch (Exception $e) { return null; }
    };

    $billingCycleLabels = [
        'monthly'     => 'ماهانه',
        'quarterly'   => 'فصلی',
        'semi_annual' => 'شش ماهه',
        'annual'      => 'سالانه',
    ];

    $clientOrders = $clientOrders ?? collect([]);
    $clientInvoices = $clientInvoices ?? collect([]);

    $allStatuses = ($showServicesTab && class_exists(Status::class)) ? Status::whereIn('type', ['payment', 'invoice'])->get()->keyBy('name') : collect();
    $orderStatuses = $orderStatuses ?? (($showServicesTab && class_exists(Status::class)) ? Status::where('type', 'order')->orderBy('sort_order')->get() : collect([]));
    $clientOrderStats = $clientOrderStats ?? ['count' => 0, 'active' => 0, 'total' => 0, 'renewal_total' => 0];
    $clientInvoiceStats = $clientInvoiceStats ?? ['count' => 0, 'total' => 0, 'paid' => 0, 'due' => 0];
    $clientAccountingStats = $clientAccountingStats ?? ['documents_count' => 0, 'transactions_count' => 0, 'total_turnover' => 0, 'system_docs_count' => 0, 'manual_docs_count' => 0];
    $clientAppointmentStats = $clientAppointmentStats ?? ['total' => isset($clientAppointments) ? ($clientAppointments instanceof \Illuminate\Pagination\AbstractPaginator ? $clientAppointments->total() : $clientAppointments->count()) : 0];
    $clientLabStats = $clientLabStats ?? ['total' => isset($clientLabOrders) ? ($clientLabOrders instanceof \Illuminate\Pagination\AbstractPaginator ? $clientLabOrders->total() : $clientLabOrders->count()) : 0];
    $statCardClass = "rounded-2xl border p-4 sm:p-5 flex items-center gap-3.5 overflow-hidden transition-all shadow-xs";

    $profileTabs = [
        [
            'key' => 'general',
            'label' => 'اطلاعات عمومی',
            'short' => 'اطلاعات عمومی',
            'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>',
        ],
    ];
    if ($bookingModule && $bookingModule->installed && $bookingModule->active) {
        $profileTabs[] = [
            'key' => 'appointments',
            'label' => 'نوبت‌ها',
            'short' => 'نوبت‌ها',
            'badge' => $faNum($clientAppointmentStats['total'] ?? 0),
            'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>',
        ];
        $profileTabs[] = [
            'key' => 'laboratory',
            'label' => 'سفارشات لابراتوار',
            'short' => 'لابراتوار',
            'badge' => $faNum($clientLabStats['total'] ?? 0),
            'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>',
        ];
    }
    if ($showWorkflowTab) {
        $profileTabs[] = [
            'key' => 'workflows',
            'label' => 'سفر ' . config('clients.labels.singular'),
            'short' => 'سفر ' . config('clients.labels.singular'),
            'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>',
        ];
    }
    if ($showServicesTab) {
        $profileTabs[] = [
            'key' => 'orders',
            'label' => 'سفارشات و سرویس‌ها',
            'short' => 'سفارشات',
            'badge' => $faNum($clientOrderStats['count'] ?? ($clientOrders instanceof \Illuminate\Pagination\AbstractPaginator ? $clientOrders->total() : $clientOrders->count())),
            'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>',
        ];
        $profileTabs[] = [
            'key' => 'invoices',
            'label' => 'فاکتورها',
            'short' => 'فاکتورها',
            'badge' => $faNum($clientInvoiceStats['count'] ?? ($clientInvoices instanceof \Illuminate\Pagination\AbstractPaginator ? $clientInvoices->total() : $clientInvoices->count())),
            'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
        ];
    }
    if (isset($accountingModule) && $accountingModule && $accountingModule->installed && $accountingModule->active) {
        $profileTabs[] = [
            'key' => 'transactions',
            'label' => 'تراکنش‌های مالی',
            'short' => 'تراکنش‌ها',
            'badge' => $faNum($clientAccountingStats['documents_count'] ?? (isset($accountingDocuments) ? ($accountingDocuments instanceof \Illuminate\Pagination\AbstractPaginator ? $accountingDocuments->total() : $accountingDocuments->count()) : 0)),
            'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        ];
    }
    if ($showDomainTab) {
        $profileTabs[] = [
            'key' => 'domains',
            'label' => 'دامنه‌ها',
            'short' => 'دامنه‌ها',
            'badge' => $faNum($clientDomainsCount),
            'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>',
        ];
    }
    if ($showDirectAdminTab) {
        $profileTabs[] = [
            'key' => 'directadmin',
            'label' => 'هاستینگ',
            'short' => 'هاستینگ',
            'badge' => $faNum($clientAccountsCount),
            'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2"/></svg>',
        ];
    }
    if ($showWalletTab) {
        $profileTabs[] = [
            'key' => 'wallet',
            'label' => 'کیف پول',
            'short' => 'کیف پول',
            'badge' => $faNum($clientWalletTransactionsCount ?? 0),
            'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>',
        ];
    }

    $orderStatusOptions = ['' => 'همه وضعیت‌ها'];
    foreach (($orderStatuses ?? []) as $st) {
        $orderStatusOptions[$st->name] = $st->name;
    }
    $invoiceStatusOptions = [
        '' => 'همه وضعیت‌ها',
        'پرداخت شده' => 'پرداخت شده',
        'در انتظار پرداخت' => 'در انتظار پرداخت',
        'معوقه' => 'معوقه',
        'لغو شده' => 'لغو شده',
    ];
    $docSourceOptions = [
        '' => 'همه مبدأها',
        'services' => 'فاکتور سرویس و خدمات',
        'booking' => 'نوبت‌دهی',
        'market' => 'فروشگاه',
        'manual' => 'ثبت دستی / متفرقه',
    ];
    $workflowSelectOptions = [];
    foreach (($availableWorkflows ?? []) as $wf) {
        $workflowSelectOptions[(string) $wf->id] = $wf->name;
    }
@endphp

@extends('layouts.user')
@section('title', $title)

@section('content')
    <div class="w-full max-w-[1600px] mx-auto px-3 sm:px-5 lg:px-6 xl:px-8 py-4 sm:py-6 space-y-4 sm:space-y-6 pb-28 md:pb-8" x-data="{
        activeTab: 'general',
        showWorkflowTab: {{ $showWorkflowTab ? 'true' : 'false' }},
        init() {
            const hash = window.location.hash.substring(1);
            const urlParams = new URLSearchParams(window.location.search);
            let defaultTab = 'general';
            if (urlParams.has('appointments_page')) defaultTab = 'appointments';
            else if (urlParams.has('lab_page')) defaultTab = 'laboratory';
            else if (urlParams.has('orders_page')) defaultTab = 'orders';
            else if (urlParams.has('invoices_page')) defaultTab = 'invoices';
            else if (urlParams.has('domains_page')) defaultTab = 'domains';
            else if (urlParams.has('hosting_page') || urlParams.has('directadmin_page')) defaultTab = 'directadmin';
            else if (urlParams.has('transactions_page')) defaultTab = 'transactions';
            else if (urlParams.has('wallet_page')) defaultTab = 'wallet';

            const validTabs = ['general','appointments','laboratory','orders','invoices','domains','directadmin','transactions','wallet'];
            if (this.showWorkflowTab) validTabs.push('workflows');
            if (validTabs.includes(hash)) {
                this.activeTab = hash;
            } else if (defaultTab !== 'general') {
                this.activeTab = defaultTab;
            }
        },
        setTab(tab) {
            this.activeTab = tab;
            history.replaceState(null, '', '#' + tab);
        }
    }" x-init="init()" x-cloak>
        {{-- Global Confirm Dialog Bridge (for in-app Alert + Toast confirmations instead of browser confirm) --}}
        <div x-data="{
                confirmOpen: false,
                confirmTitle: 'تایید عملیات',
                confirmMessage: '',
                confirmVariant: 'warning',
                resolver: null,
                init() {
                    window.uiConfirm = (opts) => this.openConfirm(opts);
                },
                openConfirm(opts) {
                    this.confirmTitle = opts?.title || 'تایید عملیات';
                    this.confirmMessage = opts?.message || 'آیا از انجام این عملیات اطمینان دارید؟';
                    this.confirmVariant = opts?.variant || 'warning';
                    this.confirmOpen = true;
                    return new Promise((resolve) => { this.resolver = resolve; });
                },
                closeConfirm(result) {
                    this.confirmOpen = false;
                    if (this.resolver) {
                        this.resolver(result);
                        this.resolver = null;
                    }
                }
             }"
             @keydown.escape.window="if (confirmOpen) closeConfirm(false)"
             x-show="confirmOpen"
             x-cloak
             class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-gray-950/60 backdrop-blur-xs">
            <div @click.outside="closeConfirm(false)"
                 class="w-full max-w-md bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/60 shadow-2xl p-5 sm:p-6 space-y-4">
                <template x-if="confirmOpen && (confirmVariant === 'error' || confirmVariant === 'danger')">
                    <x-ui.alert variant="error" title="تایید عملیات">
                        <span x-text="confirmMessage"></span>
                    </x-ui.alert>
                </template>
                <template x-if="confirmOpen && (confirmVariant !== 'error' && confirmVariant !== 'danger')">
                    <x-ui.alert variant="warning" title="تایید عملیات">
                        <span x-text="confirmMessage"></span>
                    </x-ui.alert>
                </template>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button"
                            @click="closeConfirm(false)"
                            class="h-9 px-4 rounded-xl text-xs font-bold border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                        انصراف
                    </button>
                    <button type="button"
                            @click="closeConfirm(true)"
                            :class="confirmVariant === 'error' || confirmVariant === 'danger' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-indigo-600 hover:bg-indigo-700'"
                            class="h-9 px-5 rounded-xl text-xs font-bold text-white shadow-xs transition-all active:scale-95 cursor-pointer">
                        تایید و ادامه
                    </button>
                </div>
            </div>
        </div>
        {{-- Header Card (Admin Pro) --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-3.5 sm:p-5 lg:p-6 shadow-xs transition-all space-y-4">
            <x-ui.breadcrumb :items="[
                ['label' => config('clients.labels.plural', 'مشتریان'), 'href' => route('user.clients.index')],
                ['label' => $client->full_name],
            ]" />

            <div class="flex flex-row items-center justify-between gap-2 sm:gap-4">
                <div class="flex items-center gap-2.5 sm:gap-3.5 min-w-0">
                    @php
                        $profilePhotoVal = null;
                        $schemaFieldsList = isset($activeForm) && isset($activeForm->schema['fields']) ? $activeForm->schema['fields'] : [];
                        foreach ($schemaFieldsList as $sf) {
                            if (($sf['type'] ?? '') === 'profile-photo' && !empty($client->meta[$sf['id'] ?? ''])) {
                                $profilePhotoVal = $client->meta[$sf['id']];
                                if (is_array($profilePhotoVal)) $profilePhotoVal = $profilePhotoVal[0] ?? null;
                                break;
                            }
                        }
                    @endphp
                    @if($profilePhotoVal && Storage::disk('public')->exists($profilePhotoVal))
                        <img src="{{ Storage::disk('public')->url($profilePhotoVal) }}" alt="{{ $client->full_name }}"
                             class="h-10 w-10 sm:h-14 sm:w-14 shrink-0 rounded-xl sm:rounded-2xl object-cover ring-2 ring-indigo-100 dark:ring-indigo-900/50 shadow-xs">
                    @else
                        <div class="flex h-10 w-10 sm:h-14 sm:w-14 shrink-0 items-center justify-center rounded-xl sm:rounded-2xl bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 text-base sm:text-xl font-black">
                            {{ mb_substr($client->full_name, 0, 1) }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-xl font-black text-gray-900 dark:text-white truncate">{{ $client->full_name }}</h1>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0 flex-wrap">
                    <a href="{{ route('user.clients.index') }}"
                       title="بازگشت"
                       aria-label="بازگشت"
                       class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto p-0 sm:px-3 sm:py-2 rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 rtl:rotate-180 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span class="hidden sm:inline">بازگشت</span>
                    </a>
                    @can('clients.edit')
                        <a href="{{ route('user.clients.edit', $client) }}"
                           title="ویرایش"
                           aria-label="ویرایش"
                           class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs shadow-indigo-600/20 transition-all active:scale-95 whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            <span class="hidden sm:inline">ویرایش</span>
                        </a>
                        <a href="{{ route('user.clients.portal-login', $client) }}" target="_blank"
                           title="ورود به پنل {{config('clients.labels.singular')}}"
                           aria-label="ورود به پنل {{config('clients.labels.singular')}}"
                           class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/80 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 text-xs font-bold transition-colors whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            <span class="hidden sm:inline truncate">ورود به پنل {{config('clients.labels.singular')}}</span>
                        </a>
                    @endcan
                    @if($clientCallsModule && $clientCallsModule->installed && $clientCallsModule->active)
                        @can('client-calls.view')
                            <a href="{{ route('user.clients.calls.index', $client) }}"
                               title="تماس‌ها"
                               aria-label="تماس‌ها"
                               class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2 rounded-xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200/80 dark:border-sky-800/60 text-sky-700 dark:text-sky-300 hover:bg-sky-100 dark:hover:bg-sky-900/50 text-xs font-bold transition-colors whitespace-nowrap">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                                <span class="hidden sm:inline">تماس‌ها</span>
                            </a>
                        @endcan
                    @endif
                    @if($followUpsModule && $followUpsModule->installed && $followUpsModule->active)
                        @can('followups.create')
                            <a href="{{ route('user.followups.create', ['related_type' => Task::RELATED_TYPE_CLIENT, 'related_id' => $client->id]) }}"
                               title="پیگیری جدید"
                               aria-label="پیگیری جدید"
                               class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200/80 dark:border-amber-800/60 text-amber-700 dark:text-amber-300 hover:bg-amber-100 dark:hover:bg-amber-900/50 text-xs font-bold transition-colors whitespace-nowrap">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                </svg>
                                <span class="hidden sm:inline">پیگیری جدید</span>
                            </a>
                        @endcan
                    @endif
                    @if(isset($isBookingQueueEnabled) && $isBookingQueueEnabled)
                        <button type="button"
                                @click="$dispatch('open-waitlist-modal', { clientId: {{ $client->id }} })"
                                title="صف انتظار"
                                aria-label="صف انتظار"
                                class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-xs transition-all cursor-pointer whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span class="hidden sm:inline">صف انتظار</span>
                        </button>
                    @endif
                </div>
            </div>
        </header>

        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-visible">
            {{-- Responsive Tabs Component (Desktop pill bar + Mobile Reseller Pricing Hybrid) --}}
            <x-ui.responsive-tabs
                :tabs="$profileTabs"
                active-var="activeTab"
                select-fn="setTab"
                :primary-count="2"
                more-label="سایر بخش‌ها"
            />

            {{-- ================= General Tab (Full-Width Contact & Supplementary Info) ================= --}}
            <div x-show="activeTab === 'general'" x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="p-3.5 sm:p-5 lg:p-6 space-y-5 sm:space-y-6">

                @php
                    $schemaFields     = isset($activeForm) && isset($activeForm->schema['fields']) ? $activeForm->schema['fields'] : [];
                    $systemFieldIds   = ['full_name','phone','email','national_code','case_number','notes','status_id','password'];
                    $customMetaFields = collect($schemaFields)->filter(function($f) use ($client, $systemFieldIds) {
                        $fid = $f['id'] ?? null;
                        if (!$fid || in_array($fid, $systemFieldIds, true)) return false;
                        return isset($client->meta[$fid]) && $client->meta[$fid] !== '' && $client->meta[$fid] !== [];
                    });
                @endphp

                {{-- Full-width Combined Contact & Supplementary Information Section --}}
                <section class="w-full rounded-2xl bg-gray-50/40 dark:bg-gray-900/20 border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-gray-700/50">
                        <div class="flex items-center gap-2.5">
                            <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-sm font-black text-gray-900 dark:text-white">اطلاعات تماس و تکمیلی پرونده</h3>
                            </div>
                        </div>
                        @if($customMetaFields->isNotEmpty())
                            <x-ui.badge variant="indigo" size="xs">{{ $faNum($customMetaFields->count()) }} فیلد تکمیلی</x-ui.badge>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-3 sm:gap-3.5">
                        {{-- Email --}}
                        <div class="p-3.5 sm:p-4 rounded-2xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/50 shadow-2xs flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-100 dark:border-indigo-800/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <div class="text-[11px] font-bold text-gray-400 dark:text-gray-500 mb-0.5">ایمیل</div>
                                    <div class="text-xs sm:text-sm font-bold text-gray-900 dark:text-gray-100 dir-ltr text-right truncate">
                                        {{ $client->email ?: '—' }}
                                    </div>
                                </div>
                            </div>
                            @if($client->email)
                                <x-ui.copy-button :text="$client->email" size="sm" :iconOnly="true" class="shrink-0" />
                            @endif
                        </div>

                        {{-- Phone (Persian digits) --}}
                        <div class="p-3.5 sm:p-4 rounded-2xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/50 shadow-2xs flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-100 dark:border-emerald-800/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <div class="text-[11px] font-bold text-gray-400 dark:text-gray-500 mb-0.5">تلفن تماس</div>
                                    <div class="text-xs sm:text-sm font-bold text-gray-900 dark:text-gray-100 tabular-nums truncate">
                                        {{ $client->phone ? $faNum($client->phone) : '—' }}
                                    </div>
                                </div>
                            </div>
                            @if($client->phone)
                                <x-ui.copy-button :text="$client->phone" size="sm" :iconOnly="true" class="shrink-0" />
                            @endif
                        </div>

                        @if($client->national_code)
                            {{-- National Code (Persian digits) --}}
                            <div class="p-3.5 sm:p-4 rounded-2xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/50 shadow-2xs flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-950/60 border border-sky-100 dark:border-sky-800/50 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0c0 .884-.5 2-2 2h4c-1.5 0-2-1.116-2-2z"/>
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-[11px] font-bold text-gray-400 dark:text-gray-500 mb-0.5">کد ملی</div>
                                        <div class="text-xs sm:text-sm font-bold text-gray-900 dark:text-gray-100 tabular-nums truncate">
                                            {{ $faNum($client->national_code) }}
                                        </div>
                                    </div>
                                </div>
                                <x-ui.copy-button :text="$client->national_code" size="sm" :iconOnly="true" class="shrink-0" />
                            </div>
                        @endif

                        @if($client->case_number)
                            {{-- Case Number (Persian digits) --}}
                            <div class="p-3.5 sm:p-4 rounded-2xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/50 shadow-2xs flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/60 border border-amber-100 dark:border-amber-800/50 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-[11px] font-bold text-gray-400 dark:text-gray-500 mb-0.5">شماره پرونده</div>
                                        <div class="text-xs sm:text-sm font-bold text-gray-900 dark:text-gray-100 tabular-nums truncate">
                                            {{ $faNum($client->case_number) }}
                                        </div>
                                    </div>
                                </div>
                                <x-ui.copy-button :text="$client->case_number" size="sm" :iconOnly="true" class="shrink-0" />
                            </div>
                        @endif

                        {{-- Combined Custom Supplementary Fields --}}
                        @foreach($customMetaFields as $fieldDef)
                            @php
                                $k = $fieldDef['id']; $v = $client->meta[$k];
                                $fieldLabel = $fieldDef['label'] ?? $k;
                                $fieldType  = $fieldDef['type'] ?? 'text';
                                $options    = [];
                                $optsJson   = $fieldDef['options_json'] ?? '';
                                if (is_string($optsJson) && trim($optsJson) !== '') {
                                    $decodedOpts = json_decode($optsJson, true);
                                    if (is_array($decodedOpts)) { $options = $decodedOpts; }
                                    else {
                                        $lines = array_filter(array_map('trim', explode("\n", $optsJson)));
                                        foreach ($lines as $line) {
                                            if (str_contains($line, ':')) { [$okey, $oval] = array_map('trim', explode(':', $line, 2)); $options[$okey] = $oval; }
                                            else { $options[$line] = $line; }
                                        }
                                    }
                                }
                                $getDisplayVal = function($val) use ($options, $faNum, $fieldType) {
                                    $valStr = (string)$val;
                                    if (isset($options[$valStr])) return $options[$valStr];
                                    $flipped = array_flip($options);
                                    if (isset($flipped[$valStr])) return $valStr;
                                    return $fieldType === 'email' ? $val : $faNum($val);
                                };
                                $isCopyableScalar = !is_array($v) && !is_bool($v) && !in_array($fieldType, ['file', 'profile-photo', 'select-province-city', 'select-user-by-role'], true) && !(is_string($v) && str_starts_with($v, '['));
                            @endphp
                            <div class="p-3.5 sm:p-4 rounded-2xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/50 shadow-2xs flex items-center justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="text-[11px] font-bold text-gray-400 dark:text-gray-500 mb-0.5">{{ $fieldLabel }}</div>
                                    <div class="text-xs sm:text-sm font-bold text-gray-900 dark:text-gray-100 break-words">
                                        @if($fieldType === 'file' || $fieldType === 'profile-photo')
                                            @php
                                                $files = [];
                                                if (is_array($v)) { $files = $v; } else {
                                                    $decoded = json_decode($v, true);
                                                    if (is_array($decoded)) { $files = $decoded; } elseif (!empty($v)) { $files = [$v]; }
                                                }
                                            @endphp
                                            @if(empty($files))
                                                <span class="text-gray-400">—</span>
                                            @else
                                                <div class="flex flex-wrap gap-1.5 mt-1">
                                                    @foreach($files as $file)
                                                        @php
                                                            $fileUrl  = Storage::disk('public')->url($file);
                                                            $fileName = basename($file);
                                                            $isImg    = in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg','jpeg','png','gif','webp','svg']);
                                                        @endphp
                                                        <a href="{{ $fileUrl }}" target="_blank"
                                                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-gray-50 border border-gray-200 text-xs font-medium text-gray-700 hover:text-indigo-600 hover:border-indigo-300 transition-colors dark:bg-gray-900 dark:border-gray-600 dark:text-gray-300">
                                                            <span class="truncate max-w-[120px] dir-ltr text-left">{{ $fileName }}</span>
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @endif
                                        @elseif($fieldType === 'select-province-city' && is_string($v))
                                            @php $decoded = json_decode($v, true); @endphp
                                            {{ is_array($decoded) ? ($decoded['province'] ?? '') . ' - ' . ($decoded['city'] ?? '') : $faNum($v) }}
                                        @elseif($fieldType === 'select-user-by-role')
                                            @php
                                                $userIds = [];
                                                if (is_array($v)) { $userIds = $v; }
                                                elseif (is_string($v) && str_starts_with(trim($v), '[') && str_ends_with(trim($v), ']')) {
                                                    $decoded = json_decode($v, true);
                                                    $userIds = is_array($decoded) ? $decoded : [$v];
                                                } elseif (!empty($v)) { $userIds = [$v]; }
                                                $userIds = array_filter((array)$userIds);
                                                $userNames = !empty($userIds) ? \App\Models\User::whereIn('id', $userIds)->pluck('name')->toArray() : [];
                                            @endphp
                                            @if(!empty($userNames))
                                                <div class="flex flex-wrap gap-1 mt-0.5">
                                                    @foreach($userNames as $uName)
                                                        <x-ui.badge variant="secondary" size="xs">{{ $uName }}</x-ui.badge>
                                                    @endforeach
                                                </div>
                                            @else
                                                {{ $getDisplayVal($v) ?: '—' }}
                                            @endif
                                        @elseif(is_array($v))
                                            <div class="flex flex-wrap gap-1 mt-0.5">
                                                @foreach($v as $item)
                                                    <x-ui.badge variant="secondary" size="xs">{{ is_string($item) ? $getDisplayVal($item) : json_encode($item, JSON_UNESCAPED_UNICODE) }}</x-ui.badge>
                                                @endforeach
                                            </div>
                                        @elseif(is_bool($v))
                                            <x-ui.badge :variant="$v ? 'emerald' : 'rose'" size="xs">{{ $v ? 'بله' : 'خیر' }}</x-ui.badge>
                                        @else
                                            @if(is_string($v) && str_starts_with($v, '[') && str_ends_with($v, ']'))
                                                @php $decodedArr = json_decode($v, true); @endphp
                                                @if(is_array($decodedArr))
                                                    <div class="flex flex-wrap gap-1 mt-0.5">
                                                        @foreach($decodedArr as $item)
                                                            <x-ui.badge variant="secondary" size="xs">{{ $getDisplayVal($item) }}</x-ui.badge>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    {{ $getDisplayVal($v) ?: '—' }}
                                                @endif
                                            @else
                                                {{ $getDisplayVal($v) ?: '—' }}
                                            @endif
                                        @endif
                                    </div>
                                </div>
                                @if($isCopyableScalar && !empty($v))
                                    <x-ui.copy-button :text="(string)$v" size="sm" :iconOnly="true" class="shrink-0" />
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- Full-Width Active Waitlists --}}
                @if(isset($isBookingQueueEnabled) && $isBookingQueueEnabled && isset($clientWaitlists) && $clientWaitlists->isNotEmpty())
                    <section class="w-full space-y-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-800/50 shrink-0">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </span>
                                <h3 class="text-sm font-black text-gray-900 dark:text-white">صف‌های انتظار فعال این {{ config('clients.labels.singular', 'مراجع') }}</h3>
                            </div>
                            <x-ui.badge variant="amber" size="sm">{{ $faNum($clientWaitlists->count()) }} صف فعال</x-ui.badge>
                        </div>
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5">
                            @foreach($clientWaitlists as $cw)
                                @php
                                    $rank = $cw->queue_rank ?? $cw->position ?? 1;
                                    $prefDate = $cw->preferred_date ? $toJalali($cw->preferred_date) : null;
                                    $prefDateStr = $prefDate instanceof \Morilog\Jalali\Jalalian ? $prefDate->format('Y/m/d') : ($cw->preferred_date ? substr((string)$cw->preferred_date, 0, 10) : 'اولین وقت خالی');
                                @endphp
                                <div class="p-4 rounded-2xl bg-amber-50/40 dark:bg-amber-950/20 border border-amber-200/80 dark:border-amber-800/50 space-y-3">
                                    <div class="flex items-center justify-between flex-wrap gap-2">
                                        <div class="flex items-center gap-2">
                                            @if($rank == 1)
                                                <x-ui.badge variant="emerald" :dot="true" size="sm">نفر اول در صف (نوبت بعدی)</x-ui.badge>
                                            @else
                                                <x-ui.badge variant="amber" size="sm">موقعیت در صف: نفر {{ $faNum($rank) }}</x-ui.badge>
                                            @endif
                                            <x-ui.badge :variant="$cw->status === 'notified' ? 'sky' : ($cw->status === 'in_progress' ? 'purple' : 'secondary')" size="sm">
                                                {{ $cw->status_label ?? 'در انتظار' }}
                                            </x-ui.badge>
                                        </div>

                                        <div class="flex items-center gap-1.5">
                                            @if(Route::has('user.booking.appointments.create'))
                                                <x-ui.action-button :href="route('user.booking.appointments.create', ['waitlist_id' => $cw->id, 'client_id' => $client->id])" variant="indigo" label="ثبت نوبت">
                                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                                </x-ui.action-button>
                                            @endif
                                            @if(Route::has('user.booking.waitlist.index'))
                                                <x-ui.action-button :href="route('user.booking.waitlist.index')" variant="neutral" title="مشاهده در لیست صف">
                                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                </x-ui.action-button>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs text-gray-700 dark:text-gray-300 pt-2.5 border-t border-amber-200/50 dark:border-amber-800/40">
                                        <div><span class="text-gray-500">سرویس:</span> <strong class="text-gray-900 dark:text-white">{{ $cw->service?->name ?? 'صف عمومی' }}</strong></div>
                                        <div><span class="text-gray-500">{{ config('booking.labels.provider', 'ارائه‌دهنده') }}:</span> <strong class="text-gray-900 dark:text-white">{{ $cw->provider?->name ?? 'عمومی / هر ارائه‌دهنده' }}</strong></div>
                                        <div><span class="text-gray-500">تاریخ درخواستی:</span> <strong class="text-gray-900 dark:text-white">{{ $faNum($prefDateStr) }}</strong></div>
                                    </div>

                                    @if($cw->notes)
                                        <div class="text-xs text-gray-600 dark:text-gray-300 bg-white/80 dark:bg-gray-900/40 p-2.5 rounded-xl border border-amber-100 dark:border-amber-900/30">
                                            <span class="font-bold text-gray-700 dark:text-gray-200">یادداشت:</span> {{ $cw->notes }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Notes --}}
                @if($client->notes)
                    <section class="w-full space-y-3">
                        <div class="flex items-center gap-2.5">
                            <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-800/50 shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </span>
                            <h3 class="text-sm font-black text-gray-900 dark:text-white">یادداشت‌های پرونده</h3>
                        </div>
                        <div class="p-4 rounded-2xl bg-amber-50/50 border border-amber-200/60 text-amber-950 dark:bg-amber-950/20 dark:border-amber-900/40 dark:text-amber-100 text-xs sm:text-sm leading-relaxed whitespace-pre-wrap">{{ $client->notes }}</div>
                    </section>
                @endif

                {{-- Full-width Activity Summary Row (Calls & Follow-ups) --}}
                @php
                    $showCallsCard = ($clientCallsModule && $clientCallsModule->installed && $clientCallsModule->active) && auth()->user()?->can('client-calls.view');
                    $showFollowUpsCard = ($followUpsModule && $followUpsModule->installed && $followUpsModule->active) && auth()->user()?->can('followups.view');
                    $activityCardCount = ($showCallsCard ? 1 : 0) + ($showFollowUpsCard ? 1 : 0);
                @endphp

                @if($activityCardCount > 0)
                    <div class="grid grid-cols-1 {{ $activityCardCount === 2 ? 'lg:grid-cols-2' : '' }} gap-6">
                        {{-- Quick calls --}}
                        @if($showCallsCard)
                            @php
                                $callsQuick = $client->calls->sortByDesc('call_date')->take(3);
                            @endphp
                            <div x-data="{ open: true }"
                                 class="bg-gray-50/70 dark:bg-gray-900/40 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-5 space-y-4">
                                <div class="flex items-center justify-between cursor-pointer" @click="open = !open">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-800/50 shrink-0">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                            </svg>
                                        </span>
                                        <h3 class="text-sm font-black text-gray-900 dark:text-white">تاریخچه سریع تماس‌ها</h3>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <x-ui.badge variant="secondary" size="xs">{{ $faNum($callsQuick->count()) }} مورد اخیر</x-ui.badge>
                                        <svg class="w-4 h-4 text-gray-400 transition-transform" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </div>
                                </div>
                                <div x-show="open" x-collapse class="space-y-3">
                                    @forelse($callsQuick as $call)
                                        @php
                                            $statusKey   = $call->status ?? 'unknown';
                                            $statusInfo  = $statusMap[$statusKey] ?? ['label' => 'نامشخص', 'class' => ''];
                                            $callVariant = $statusKey === 'done' ? 'emerald' : ($statusKey === 'failed' ? 'rose' : ($statusKey === 'planned' ? 'sky' : 'secondary'));
                                            $dateText    = $call->call_date ? Jalalian::fromCarbon($call->call_date)->format('Y/m/d') : '—';
                                            $timeText    = $call->call_time ? \Carbon\Carbon::parse($call->call_time)->format('H:i') : '—';
                                        @endphp
                                        <div class="p-3.5 sm:p-4 rounded-xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/50 space-y-2">
                                            <div class="flex items-center justify-between gap-2">
                                                <x-ui.badge :variant="$callVariant" size="xs">{{ $statusInfo['label'] }}</x-ui.badge>
                                                <span class="text-xs text-gray-500 dark:text-gray-400 tabular-nums">{{ $faNum($dateText) }} - {{ $faNum($timeText) }}</span>
                                            </div>
                                            @if($call->reason)
                                                <div class="text-xs sm:text-sm text-gray-800 dark:text-gray-200"><span class="font-bold">علت:</span> {{ $call->reason }}</div>
                                            @endif
                                            @if($call->result)
                                                <div class="text-xs text-gray-500 dark:text-gray-400 line-clamp-2"><span class="font-bold">نتیجه:</span> {{ $call->result }}</div>
                                            @endif
                                        </div>
                                    @empty
                                        <x-ui.empty-state
                                            title="هیچ تماسی ثبت نشده است"
                                            description="هنوز سابقه تماسی برای این پرونده در سیستم ثبت نشده است."
                                            class="py-8 rounded-2xl">
                                            <x-slot:icon>
                                                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                                </svg>
                                            </x-slot:icon>
                                        </x-ui.empty-state>
                                    @endforelse
                                </div>
                            </div>
                        @endif

                        {{-- Quick follow-ups --}}
                        @if($showFollowUpsCard)
                            @php
                                $followUpsQuick      = $client->followUps->take(3);
                                $taskStatusOptions   = Task::statusOptions();
                                $taskPriorityOptions = Task::priorityOptions();
                            @endphp
                            <div x-data="{ openFU: true }"
                                 class="bg-gray-50/70 dark:bg-gray-900/40 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-5 space-y-4">
                                <div class="flex items-center justify-between cursor-pointer" @click="openFU = !openFU">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-800/50 shrink-0">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                            </svg>
                                        </span>
                                        <h3 class="text-sm font-black text-gray-900 dark:text-white">تاریخچه سریع پیگیری‌ها</h3>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <x-ui.badge variant="secondary" size="xs">{{ $faNum($followUpsQuick->count()) }} مورد اخیر</x-ui.badge>
                                        <svg class="w-4 h-4 text-gray-400 transition-transform" :class="{ 'rotate-180': openFU }" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </div>
                                </div>
                                <div x-show="openFU" x-collapse class="space-y-3">
                                    @forelse($followUpsQuick as $fu)
                                        @php
                                            $statusLabel   = $taskStatusOptions[$fu->status] ?? $fu->status;
                                            $priorityLabel = $taskPriorityOptions[$fu->priority] ?? $fu->priority;
                                            $dueText       = $fu->due_at ? Jalalian::fromCarbon($fu->due_at)->format('Y/m/d') : '—';
                                            $fuPrioVariant = ($fu->priority === Task::PRIORITY_HIGH || $fu->priority === Task::PRIORITY_CRITICAL) ? 'rose' : ($fu->priority === Task::PRIORITY_MEDIUM ? 'amber' : 'secondary');
                                        @endphp
                                        <div class="p-3.5 sm:p-4 rounded-xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/50 space-y-2">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <x-ui.badge :variant="$fu->status === Task::STATUS_DONE ? 'emerald' : 'amber'" size="xs">{{ $statusLabel }}</x-ui.badge>
                                                    <x-ui.badge :variant="$fuPrioVariant" size="xs">{{ $priorityLabel }}</x-ui.badge>
                                                </div>
                                                <span class="text-xs text-gray-500 dark:text-gray-400 tabular-nums shrink-0">{{ $faNum($dueText) }}</span>
                                            </div>
                                            <div class="text-xs sm:text-sm font-bold text-gray-900 dark:text-gray-100 truncate">{{ $fu->title }}</div>
                                            @if($fu->description)
                                                <div class="text-xs text-gray-500 dark:text-gray-400 line-clamp-2">{{ $fu->description }}</div>
                                            @endif
                                        </div>
                                    @empty
                                        <x-ui.empty-state
                                            title="هیچ پیگیری‌ای ثبت نشده است"
                                            description="هنوز سابقه پیگیری برای این پرونده ثبت نشده است."
                                            class="py-8 rounded-2xl">
                                            <x-slot:icon>
                                                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                                </svg>
                                            </x-slot:icon>
                                        </x-ui.empty-state>
                                    @endforelse
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            @if($bookingModule && $bookingModule->installed && $bookingModule->active)
                {{-- ================= Appointments Tab (نوبت‌ها) ================= --}}
                <div x-show="activeTab === 'appointments'" x-cloak x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                    @include('booking::partials.client-appointments-tab', [
                        'client' => $client,
                        'clientAppointments' => $clientAppointments ?? collect([]),
                        'clientAppointmentStats' => $clientAppointmentStats ?? null,
                        'bookingAppointmentStatuses' => $bookingAppointmentStatuses ?? [],
                        'faNum' => $faNum
                    ])
                </div>

                {{-- ================= Laboratory Tab (سفارشات لابراتوار) ================= --}}
                <div x-show="activeTab === 'laboratory'" x-cloak x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                    @include('booking::partials.client-laboratory-tab', [
                        'client' => $client,
                        'clientLabOrders' => $clientLabOrders ?? collect([]),
                        'clientLabStats' => $clientLabStats ?? null,
                        'faNum' => $faNum
                    ])
                </div>
            @endif

            @if($showWorkflowTab)
            {{-- ================= Workflows Tab (سفر بیمار/کلاینت) ================= --}}
            <div x-show="activeTab === 'workflows'" x-cloak x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="p-3.5 sm:p-5 lg:p-6">
                <script>
                    function clientWorkflowApp(clientId, availableWorkflows) {
                        return {
                            clientId: clientId,
                            availableWorkflows: availableWorkflows,
                            instances: [],
                            loading: true,
                            actionLoading: false,
                            selectedWorkflowId: '',
                            showHistory: {},
                            wfSearch: '',
                            wfStatus: '',
                            wfPage: 1,
                            wfPerPage: 5,

                            async init() {
                                await this.fetchInstances();
                            },

                            get filteredInstances() {
                                const q = (this.wfSearch || '').trim().toLowerCase();
                                return (this.instances || []).filter(inst => {
                                    const matchQ = !q || (inst.workflow_name || '').toLowerCase().includes(q) || (inst.current_node_name || '').toLowerCase().includes(q);
                                    const matchS = !this.wfStatus || inst.status === this.wfStatus;
                                    return matchQ && matchS;
                                });
                            },

                            get paginatedInstances() {
                                const start = (this.wfPage - 1) * this.wfPerPage;
                                return this.filteredInstances.slice(start, start + this.wfPerPage);
                            },

                            async fetchInstances() {
                                this.loading = true;
                                try {
                                    const res = await fetch(`/user/workflows/instances?related_type=CLIENT&related_id=${this.clientId}`);
                                    if (res.ok) {
                                        const data = await res.json();
                                        if (data.success) {
                                            this.instances = data.instances;
                                            if (this.wfPage > Math.max(1, Math.ceil(this.filteredInstances.length / this.wfPerPage))) {
                                                this.wfPage = 1;
                                            }
                                        }
                                    }
                                } catch(e) {
                                    console.error(e);
                                    window.toast?.error('خطا در دریافت لیست گردش‌کارها');
                                } finally {
                                    this.loading = false;
                                }
                            },

                            async startWorkflow() {
                                if (!this.selectedWorkflowId) {
                                    window.toast?.warning('لطفاً ابتدا یک گردش‌کار را انتخاب کنید.');
                                    return;
                                }
                                this.actionLoading = true;
                                try {
                                    const res = await fetch('/user/workflows/instances/start', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                                            'X-Requested-With': 'XMLHttpRequest'
                                        },
                                        body: JSON.stringify({
                                            workflow_id: this.selectedWorkflowId,
                                            related_type: 'CLIENT',
                                            related_id: this.clientId
                                        })
                                    });
                                    const data = await res.json();
                                    if (res.ok && data.success) {
                                        this.selectedWorkflowId = '';
                                        window.toast?.success('فرآیند گردش‌کار با موفقیت شروع شد.');
                                        await this.fetchInstances();
                                    } else {
                                        window.toast?.error(data?.message || 'امکان شروع گردش‌کار وجود ندارد.');
                                    }
                                } catch(e) {
                                    console.error(e);
                                    window.toast?.error('خطای ارتباط در شروع گردش‌کار.');
                                } finally {
                                    this.actionLoading = false;
                                }
                            },

                            async advance(id) {
                                this.actionLoading = true;
                                try {
                                    const res = await fetch(`/user/workflows/instances/${id}/advance`, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                                            'X-Requested-With': 'XMLHttpRequest'
                                        }
                                    });
                                    const data = await res.json();
                                    if (res.ok && data.success) {
                                        window.toast?.success('فرآیند به گام بعدی منتقل شد.');
                                        await this.fetchInstances();
                                    } else {
                                        window.toast?.error(data?.message || 'خطا در انتقال به گام بعدی.');
                                    }
                                } catch(e) {
                                    console.error(e);
                                    window.toast?.error('خطای ارتباط با سرور.');
                                } finally {
                                    this.actionLoading = false;
                                }
                            },

                            async advanceWithChoice(id, varName, value) {
                                this.actionLoading = true;
                                try {
                                    const payload = {};
                                    payload[varName] = value;
                                    const res = await fetch(`/user/workflows/instances/${id}/advance`, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                                            'X-Requested-With': 'XMLHttpRequest'
                                        },
                                        body: JSON.stringify(payload)
                                    });
                                    const data = await res.json();
                                    if (res.ok && data.success) {
                                        window.toast?.success('انتخاب شرط ثبت و فرآیند هدایت شد.');
                                        await this.fetchInstances();
                                    } else {
                                        window.toast?.error(data?.message || 'خطا در ثبت تصمیم شرط.');
                                    }
                                } catch(e) {
                                    console.error(e);
                                    window.toast?.error('خطای ارتباط با سرور.');
                                } finally {
                                    this.actionLoading = false;
                                }
                            },

                            async goBack(id) {
                                const confirmed = await window.uiConfirm({
                                    title: 'بازگشت به گام قبلی',
                                    message: 'آیا از بازگشت این گردش‌کار به مرحله قبل اطمینان دارید؟',
                                    variant: 'warning'
                                });
                                if (!confirmed) return;
                                this.actionLoading = true;
                                try {
                                    const res = await fetch(`/user/workflows/instances/${id}/go-back`, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                                            'X-Requested-With': 'XMLHttpRequest'
                                        }
                                    });
                                    const data = await res.json();
                                    if (res.ok && data.success) {
                                        window.toast?.info('فرآیند به گام قبلی بازگشت.');
                                        await this.fetchInstances();
                                    } else {
                                        window.toast?.error(data?.message || 'خطا در بازگشت به گام قبل.');
                                    }
                                } catch(e) {
                                    console.error(e);
                                    window.toast?.error('خطای ارتباط با سرور.');
                                } finally {
                                    this.actionLoading = false;
                                }
                            },

                            async cancel(id) {
                                const confirmed = await window.uiConfirm({
                                    title: 'لغو گردش‌کار',
                                    message: 'آیا از لغو کردن این گردش‌کار اطمینان دارید؟',
                                    variant: 'danger'
                                });
                                if (!confirmed) return;
                                this.actionLoading = true;
                                try {
                                    const res = await fetch(`/user/workflows/instances/${id}/cancel`, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                                            'X-Requested-With': 'XMLHttpRequest'
                                        }
                                    });
                                    const data = await res.json();
                                    if (res.ok && data.success) {
                                        window.toast?.warning('گردش‌کار لغو شد.');
                                        await this.fetchInstances();
                                    } else {
                                        window.toast?.error(data?.message || 'خطا در لغو گردش‌کار.');
                                    }
                                } catch(e) {
                                    console.error(e);
                                    window.toast?.error('خطای ارتباط با سرور.');
                                } finally {
                                    this.actionLoading = false;
                                }
                            },

                            async restart(id) {
                                const confirmed = await window.uiConfirm({
                                    title: 'شروع مجدد فرآیند',
                                    message: 'آیا از شروع مجدد این گردش‌کار اطمینان دارید؟',
                                    variant: 'warning'
                                });
                                if (!confirmed) return;
                                this.actionLoading = true;
                                try {
                                    const res = await fetch(`/user/workflows/instances/${id}/restart`, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                                            'X-Requested-With': 'XMLHttpRequest'
                                        }
                                    });
                                    const data = await res.json();
                                    if (res.ok && data.success) {
                                        window.toast?.success('گردش‌کار با موفقیت از نو آغاز شد.');
                                        await this.fetchInstances();
                                    } else {
                                        window.toast?.error(data?.message || 'خطا در شروع مجدد گردش‌کار.');
                                    }
                                } catch(e) {
                                    console.error(e);
                                    window.toast?.error('خطای ارتباط با سرور.');
                                } finally {
                                    this.actionLoading = false;
                                }
                            },

                            async toggleTaskStatus(taskId) {
                                this.actionLoading = true;
                                try {
                                    const res = await fetch(`/user/workflows/tasks/${taskId}/toggle`, {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                                            'X-Requested-With': 'XMLHttpRequest'
                                        }
                                    });
                                    const data = await res.json();
                                    if (res.ok && data.success) {
                                        window.toast?.success('وضعیت وظیفه به‌روزرسانی شد.');
                                        await this.fetchInstances();
                                    } else {
                                        window.toast?.error(data?.message || 'خطا در تغییر وضعیت وظیفه.');
                                    }
                                } catch(e) {
                                    console.error(e);
                                    window.toast?.error('خطای ارتباط با سرور.');
                                } finally {
                                    this.actionLoading = false;
                                }
                            },

                            toggleHistory(id) {
                                this.showHistory[id] = !this.showHistory[id];
                            },

                            getStatusLabel(status) {
                                if (status === 'ACTIVE') return 'در حال اجرا';
                                if (status === 'COMPLETED') return 'تکمیل شده';
                                if (status === 'CANCELED') return 'لغو شده';
                                return status;
                            },

                            getNodeTypeLabel(type) {
                                if (type === 'START') return 'شروع';
                                if (type === 'END') return 'پایان';
                                if (type === 'ACTION') return 'اقدام / وظیفه';
                                if (type === 'CONDITION') return 'بررسی شرط';
                                if (type === 'SUB_WORKFLOW') return 'زیر فرآیند';
                                return type;
                            },

                            getConditionVar(inst) {
                                const expr = inst.current_node_expression || '';
                                if (expr.includes('=')) {
                                    return expr.split('=')[0].trim();
                                }
                                return 'condition_result';
                            },

                            getNodeName(inst, nodeId) {
                                const node = (inst.nodes || []).find(n => String(n.id) === String(nodeId));
                                if (node) return node.name;
                                const currentNode = inst.currentNode;
                                if (currentNode && String(currentNode.id) === String(nodeId)) {
                                    return currentNode.name;
                                }
                                return 'شناسه ' + nodeId;
                            },

                            getConditionOptions(inst) {
                                const currentNode = inst.currentNode;
                                if (!currentNode || currentNode.type !== 'CONDITION') return [];
                                const edges = (inst.edges || []).filter(e => String(e.source_node_id) === String(currentNode.id));
                                if (edges.length === 0) {
                                    return [
                                        { label: 'بله / تایید', value: 1 },
                                        { label: 'خیر / رد', value: 0 }
                                    ];
                                }
                                return edges.map(e => {
                                    const label = e.condition || 'انتخاب';
                                    let value = 1;
                                    const norm = label.trim().toLowerCase();
                                    if (norm === 'خیر' || norm === 'no' || norm === 'false' || norm === '0' || norm === 'رد') {
                                        value = 0;
                                    }
                                    return { label: label, value: value };
                                });
                            },

                            isCurrentNodeAutoAdvance(inst) {
                                const currentNode = (inst.nodes || []).find(n => String(n.id) === String(inst.current_node_id));
                                if (currentNode && currentNode.config) {
                                    const nodeAuto = currentNode.config.auto_advance !== false && currentNode.config.auto_advance !== 'false' && currentNode.config.auto_advance !== 0 && currentNode.config.auto_advance !== '0';
                                    if (!nodeAuto) return false;
                                }
                                const currentTasks = (inst.tasks || []).filter(t => String(t.workflow_node_id) === String(inst.current_node_id));
                                if (currentTasks.some(t => t.auto_advance === false || t.auto_advance === 'false' || t.auto_advance === 0 || t.auto_advance === '0')) {
                                    return false;
                                }
                                return true;
                            },

                            hasPendingTasks(inst) {
                                const currentTasks = (inst.tasks || []).filter(t => String(t.workflow_node_id) === String(inst.current_node_id));
                                return currentTasks.some(t => t.status !== 'DONE');
                            },

                            getStepperPath(inst) {
                                const path = [];
                                const visitedIds = new Set();

                                const chronologicalLogs = [...(inst.logs || [])].reverse();
                                chronologicalLogs.forEach(log => {
                                    if (log.to_node_id && log.to_node_id !== inst.current_node_id && !visitedIds.has(log.to_node_id)) {
                                        const node = (inst.nodes || []).find(n => String(n.id) === String(log.to_node_id));
                                        if (node && node.type !== 'START' && node.type !== 'END') {
                                            path.push({
                                                id: node.id,
                                                name: node.name,
                                                type: node.type,
                                                status: 'completed',
                                                date: this.formatDate(log.run_at),
                                                user: log.user_name
                                            });
                                            visitedIds.add(node.id);
                                        }
                                    }
                                });

                                if (inst.current_node_id) {
                                    const currNode = (inst.nodes || []).find(n => String(n.id) === String(inst.current_node_id));
                                    if (currNode && currNode.type !== 'START' && currNode.type !== 'END') {
                                        path.push({
                                            id: currNode.id,
                                            name: currNode.name,
                                            type: currNode.type,
                                            status: 'active'
                                        });
                                        visitedIds.add(currNode.id);
                                    }
                                }

                                if (inst.current_node_id && inst.status === 'ACTIVE') {
                                    const nextEdges = (inst.edges || []).filter(e => String(e.source_node_id) === String(inst.current_node_id));
                                    nextEdges.forEach(edge => {
                                        const targetNode = (inst.nodes || []).find(n => String(n.id) === String(edge.target_node_id));
                                        if (targetNode && !visitedIds.has(targetNode.id)) {
                                            path.push({
                                                id: targetNode.id,
                                                name: targetNode.name,
                                                type: targetNode.type,
                                                status: 'next',
                                                condition: edge.condition
                                            });
                                        }
                                    });
                                }

                                return path;
                            },

                            formatDate(isoString) {
                                if (!isoString) return '—';
                                try {
                                    const d = new Date(isoString);
                                    return d.toLocaleDateString('fa-IR') + ' ' + d.toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' });
                                } catch(e) {
                                    return isoString;
                                }
                            }
                        };
                    }
                </script>

                <div x-data="clientWorkflowApp({{ $client->id }}, @js($availableWorkflows))"
                     @workflow_id-changed="selectedWorkflowId = ($event.detail === '__all__' ? '' : $event.detail)"
                     @wf_status_filter-changed="wfStatus = ($event.detail === '__all__' ? '' : $event.detail); wfPage = 1"
                     class="space-y-6">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 dark:border-gray-700/50 pb-4">
                        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                            <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                </svg>
                            </span>
                            <h3 class="text-sm sm:text-lg font-black text-gray-900 dark:text-white truncate">
                                {{ 'وضعیت و مسیر گردش‌کارها (' . 'سفر ' . config('clients.labels.singular') . ')' }}
                            </h3>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <x-ui.filter-trigger target="client-workflows-filter" size="sm" x-bind:class="(wfSearch || wfStatus) ? 'border-indigo-400 text-indigo-600 bg-indigo-50/70 dark:bg-indigo-950/50 dark:border-indigo-700 dark:text-indigo-400' : ''" />
                            <x-ui.badge variant="secondary" size="xs" x-text="String(instances.length).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]) + ' فرآیند متصل'"></x-ui.badge>
                        </div>
                    </div>

                    <!-- شروع گردش‌کار جدید -->
                    <div class="p-4 rounded-2xl bg-indigo-50/40 dark:bg-indigo-950/20 border border-indigo-100 dark:border-indigo-800/50 flex flex-col sm:flex-row gap-3 items-stretch sm:items-end justify-between relative z-30">
                        <div class="flex-1 max-w-md">
                            <div class="text-xs font-bold text-indigo-700 dark:text-indigo-300 mb-1.5">راه‌اندازی گردش‌کار جدید برای این {{ config('clients.labels.singular') }}:</div>
                            <x-ui.select
                                name="workflow_id"
                                :options="$workflowSelectOptions"
                                placeholder="انتخاب گردش‌کار..."
                                :searchable="true"
                                :clearable="true"
                                color="indigo"
                            />
                        </div>
                        <button type="button" @click="startWorkflow()" :disabled="!selectedWorkflowId || actionLoading" class="h-[42px] w-full sm:w-auto px-4 bg-indigo-600 hover:bg-indigo-700 text-white disabled:opacity-50 rounded-xl text-xs font-bold shadow-xs shadow-indigo-600/20 transition-all inline-flex items-center justify-center gap-1.5 shrink-0 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>شروع فرآیند</span>
                        </button>
                    </div>

                    {{-- Filter Bar --}}
                    <x-ui.filter-bar id="client-workflows-filter" title="فیلتر گردش‌کارها" :show-apply-button="true" search-model="wfSearch" search-placeholder="جستجوی نام فرآیند یا مرحله جاری...">
                        <div class="w-full sm:w-56 md:w-64 shrink-0">
                            <x-ui.select
                                name="wf_status_filter"
                                :options="['' => 'همه وضعیت‌ها', 'ACTIVE' => 'در حال اجرا', 'COMPLETED' => 'تکمیل شده', 'CANCELED' => 'لغو شده']"
                                value=""
                                placeholder="همه وضعیت‌ها"
                                :searchable="false"
                                :clearable="false"
                            />
                        </div>
                    </x-ui.filter-bar>

                    <!-- لیست فرآیندهای بیمار/کلاینت -->
                    <div class="space-y-4">
                        <template x-if="loading">
                            <div class="flex flex-col items-center justify-center py-8 gap-3">
                                <svg class="animate-spin h-6 w-6 text-indigo-500" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span class="text-xs text-gray-400 dark:text-gray-500">در حال دریافت وضعیت فرآیندها...</span>
                            </div>
                        </template>

                        <template x-if="!loading && filteredInstances.length === 0">
                            <x-ui.empty-state
                                title="هیچ گردش‌کاری یافت نشد"
                                description="برای شروع، یکی از فرآیندهای تعریف‌شده را انتخاب و دکمه «شروع فرآیند» را بزنید."
                                class="border border-dashed border-gray-200 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30"
                            />
                        </template>

                        <template x-if="!loading && filteredInstances.length > 0">
                            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                                <div class="p-4 sm:p-5 space-y-5">
                                <template x-for="inst in paginatedInstances" :key="inst.id">
                                    <div class="border border-gray-200 dark:border-gray-700/60 rounded-2xl overflow-hidden bg-white dark:bg-gray-800 shadow-sm">
                                        <!-- هدر فرآیند -->
                                        <div class="p-4 bg-gray-50 dark:bg-gray-950/40 flex items-center justify-between border-b border-gray-100 dark:border-gray-700/50">
                                            <div>
                                                <span class="text-xs font-extrabold text-gray-800 dark:text-gray-200" x-text="inst.workflow_name"></span>
                                                <span class="mr-2 inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold tracking-wider"
                                                      :class="{
                                                          'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400': inst.status === 'ACTIVE',
                                                          'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400': inst.status === 'COMPLETED',
                                                          'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400': inst.status === 'CANCELED'
                                                      }" x-text="getStatusLabel(inst.status)"></span>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <button @click="toggleHistory(inst.id)" class="text-xs text-gray-500 hover:text-indigo-600 flex items-center gap-1 dark:text-gray-400 font-bold">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                    <span>تاریخچه مراحل</span>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- بدنه فرآیند -->
                                        <div class="p-5 space-y-5">
                                            <!-- بصری‌سازی مسیر فرآیند (Visual Stepper) -->
                                            <div class="relative w-full overflow-x-auto py-2 px-1 scrollbar-thin" x-show="inst.status === 'ACTIVE'">
                                                <div class="flex items-center min-w-[600px] justify-between relative py-2">
                                                    <!-- خط زمینه هادی -->
                                                    <div class="absolute top-1/2 left-0 right-0 h-0.5 bg-gray-200 dark:bg-gray-700 -translate-y-1/2 z-0"></div>

                                                    <template x-for="(step, sIdx) in getStepperPath(inst)" :key="step.id">
                                                        <div class="flex flex-col items-center relative z-10 px-3 bg-white dark:bg-gray-800">
                                                            <!-- دایره نماد وضعیت -->
                                                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-black transition-all duration-300 border-2"
                                                                 :class="{
                                                                     'bg-emerald-50 border-emerald-500 text-emerald-600 dark:bg-emerald-950/30 dark:border-emerald-500': step.status === 'completed',
                                                                     'bg-indigo-600 border-indigo-600 text-white shadow-sm shadow-indigo-100 dark:shadow-none': step.status === 'active',
                                                                     'bg-white border-gray-300 text-gray-400 dark:bg-gray-800 dark:border-gray-600': step.status === 'next'
                                                                 }">
                                                                <template x-if="step.status === 'completed'">
                                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                                    </svg>
                                                                </template>
                                                                <template x-if="step.status === 'active'">
                                                                    <span class="w-2.5 h-2.5 rounded-full bg-white"></span>
                                                                </template>
                                                                <template x-if="step.status === 'next'">
                                                                    <span x-text="sIdx + 1"></span>
                                                                </template>
                                                            </div>

                                                            <!-- عنوان گام -->
                                                            <span class="text-[10px] font-extrabold mt-2 text-center max-w-[120px]"
                                                                  :class="{
                                                                      'text-emerald-600 dark:text-emerald-400': step.status === 'completed',
                                                                      'text-indigo-600 dark:text-indigo-400 font-black': step.status === 'active',
                                                                      'text-gray-500 dark:text-gray-400': step.status === 'next'
                                                                  }" x-text="step.name"></span>

                                                            <!-- اطلاعات تاریخ تکمیل -->
                                                            <template x-if="step.status === 'completed'">
                                                                <span class="text-[8px] text-gray-400 dark:text-gray-500 mt-0.5" x-text="step.date"></span>
                                                            </template>
                                                            <!-- برچسب شرط -->
                                                            <template x-if="step.status === 'next' && step.condition">
                                                                <span class="text-[8px] px-1 bg-gray-100 dark:bg-gray-700 text-gray-500 rounded mt-0.5" x-text="'شرط: ' + step.condition"></span>
                                                            </template>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>

                                            <!-- گام جاری: اطلاعات تفصیلی و کارهای مربوطه -->
                                            <div class="space-y-4">
                                                <!-- ۱. گام شرطی (CONDITION) -->
                                                <template x-if="inst.status === 'ACTIVE' && inst.current_node_type === 'CONDITION'">
                                                    <div class="p-4 bg-amber-50/50 dark:bg-amber-950/10 border border-amber-100 dark:border-amber-900/30 rounded-2xl space-y-4">
                                                        <div class="flex items-center gap-2">
                                                            <div class="w-8 h-8 rounded-full bg-amber-100 dark:bg-amber-950 flex items-center justify-center text-amber-600 dark:text-amber-400">
                                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                                </svg>
                                                            </div>
                                                            <div>
                                                                <div class="text-[10px] font-bold text-gray-500 dark:text-gray-400">بررسی و تصمیم‌گیری شرط</div>
                                                                <div class="text-xs font-black text-gray-800 dark:text-gray-100" x-text="'شرط جاری: ' + inst.current_node_name"></div>
                                                            </div>
                                                        </div>

                                                        <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                                                            مسیر فرآیند در انتظار پاسخ شما به این شرط است. لطفاً یکی از گزینه‌های معتبر زیر را انتخاب کنید تا فرآیند طبق مسیر متناظر هدایت شود:
                                                        </p>

                                                        <div class="flex flex-wrap gap-2 pt-1">
                                                            <template x-for="opt in getConditionOptions(inst)" :key="opt.label">
                                                                <button @click="advanceWithChoice(inst.id, getConditionVar(inst), opt.value)"
                                                                        :disabled="actionLoading"
                                                                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 border shadow-sm"
                                                                        :class="opt.value === 1
                                                                            ? 'bg-emerald-600 hover:bg-emerald-700 border-emerald-600 text-white shadow-emerald-100 dark:shadow-none'
                                                                            : 'bg-rose-600 hover:bg-rose-700 border-rose-600 text-white shadow-rose-100 dark:shadow-none'">
                                                                    <span x-text="opt.label"></span>
                                                                </button>
                                                            </template>
                                                        </div>

                                                        <!-- نمایش شرط فنی به صورت جمع‌شونده -->
                                                        <div x-data="{ open: false }" class="border-t border-gray-100 dark:border-gray-800/80 pt-2.5">
                                                            <button @click="open = !open" class="text-[10px] text-gray-400 hover:text-gray-500 dark:hover:text-gray-300 flex items-center gap-1">
                                                                <svg class="w-3.5 h-3.5 transition-transform" :class="open ? 'rotate-90' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                                                </svg>
                                                                مشاهده جزئیات فنی شرط
                                                            </button>
                                                            <div x-show="open" x-collapse class="mt-2 text-[10px] bg-white dark:bg-gray-800 p-2.5 rounded-lg text-gray-500 dark:text-gray-400 border dark:border-gray-700 dir-ltr text-left">
                                                                Expression: <span x-text="inst.current_node_expression"></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </template>

                                                <!-- ۲. گام اقدام (ACTION یا START) -->
                                                <template x-if="inst.status === 'ACTIVE' && inst.current_node_type !== 'CONDITION'">
                                                    <div class="bg-indigo-50/30 dark:bg-indigo-950/5 border border-indigo-100/50 dark:border-indigo-900/30 rounded-2xl p-4 space-y-4">
                                                        <div class="flex items-center justify-between border-b border-indigo-100/40 dark:border-indigo-900/20 pb-3">
                                                            <div class="flex items-center gap-2">
                                                                <div class="w-8 h-8 rounded-full bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                                                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2H9a2 2 0 00-2 2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                                    </svg>
                                                                </div>
                                                                <div>
                                                                    <div class="text-[10px] font-bold text-gray-500 dark:text-gray-400">اقدام جاری فرآیند</div>
                                                                    <div class="text-xs font-black text-gray-850 dark:text-gray-150" x-text="inst.current_node_name"></div>
                                                                </div>
                                                            </div>
                                                            <span class="text-[10px] px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-600 dark:bg-indigo-900/40 dark:text-indigo-400 font-bold" x-text="getNodeTypeLabel(inst.current_node_type)"></span>
                                                        </div>

                                                        <!-- لیست وظایف مربوط به این گام -->
                                                        <div class="space-y-3">
                                                            <div class="text-[11px] font-bold text-gray-500 dark:text-gray-400 flex items-center gap-1">
                                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                                </svg>
                                                                وظایف و کارهای مورد نیاز این مرحله:
                                                            </div>

                                                            <!-- اگر فاقد تسک باشد -->
                                                            <template x-if="inst.tasks.filter(t => String(t.workflow_node_id) === String(inst.current_node_id)).length === 0">
                                                                <div class="text-xs text-gray-400 dark:text-gray-500 italic p-3 bg-gray-50 dark:bg-gray-900/20 rounded-xl border dark:border-gray-800">
                                                                    این گام فاقد کار دستی است. جهت هدایت به مرحله بعد، روی دکمه «تایید و رفتن به گام بعد» کلیک کنید.
                                                                </div>
                                                            </template>

                                                            <!-- لیست تسک‌های جاری با امکان کلیک و چک‌باکس مستقیم -->
                                                            <template x-if="inst.tasks.filter(t => String(t.workflow_node_id) === String(inst.current_node_id)).length > 0">
                                                                <div class="grid grid-cols-1 gap-2">
                                                                    <template x-for="task in inst.tasks.filter(t => String(t.workflow_node_id) === String(inst.current_node_id))" :key="task.id">
                                                                        <div class="flex items-center justify-between p-3 bg-white dark:bg-gray-800/80 border border-gray-100 dark:border-gray-700/60 rounded-xl hover:shadow-sm transition-all duration-200">
                                                                            <div class="flex items-center gap-3">
                                                                                <input type="checkbox"
                                                                                       :checked="task.status === 'DONE'"
                                                                                       @change="toggleTaskStatus(task.id)"
                                                                                       :disabled="actionLoading"
                                                                                       class="w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500 cursor-pointer disabled:opacity-50">
                                                                                <span :class="task.status === 'DONE' ? 'line-through text-gray-400 dark:text-gray-500 font-normal' : 'text-gray-700 dark:text-gray-200 font-semibold'" class="text-xs" x-text="task.title"></span>
                                                                            </div>
                                                                            <div class="flex items-center gap-2">
                                                                                <span class="text-[10px] px-2 py-0.5 rounded bg-gray-50 dark:bg-gray-700 text-gray-500 dark:text-gray-300 font-medium" x-text="task.assignee_name"></span>
                                                                                <span class="text-[9px] font-extrabold"
                                                                                      :class="task.status === 'DONE' ? 'text-emerald-500' : 'text-amber-500'"
                                                                                      x-text="task.status === 'DONE' ? 'انجام شد' : 'در صف انجام'"></span>
                                                                            </div>
                                                                        </div>
                                                                    </template>
                                                                </div>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>

                                            <!-- عملیات کنترل و ناوبری فرآیند -->
                                            <div class="flex flex-wrap gap-2 pt-3 border-t border-gray-100 dark:border-gray-800/80">
                                                <!-- دکمه هدایت دستی به گام بعد -->
                                                <template x-if="inst.status === 'ACTIVE' && inst.current_node_type !== 'CONDITION' && !isCurrentNodeAutoAdvance(inst)">
                                                    <button @click="advance(inst.id)" :disabled="actionLoading"
                                                            class="px-4 py-2 rounded-xl text-xs font-black transition-all flex items-center gap-1.5 shadow-sm"
                                                            :class="hasPendingTasks(inst)
                                                                ? 'bg-white border border-amber-300 text-amber-700 hover:bg-amber-50 dark:bg-amber-950/20 dark:border-amber-900 dark:text-amber-400 dark:hover:bg-amber-900/30'
                                                                : 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-indigo-150 dark:shadow-none'">
                                                        <template x-if="hasPendingTasks(inst)">
                                                            <svg class="w-4 h-4 text-amber-500 animate-bounce" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                                            </svg>
                                                        </template>
                                                        <span x-text="hasPendingTasks(inst) ? 'تایید و عبور (با وجود کارهای ناقص)' : 'تایید و رفتن به گام بعد'"></span>
                                                    </button>
                                                </template>

                                                <template x-if="inst.status === 'ACTIVE'">
                                                    <button @click="goBack(inst.id)" :disabled="actionLoading" class="px-3 py-2 bg-white border border-gray-250 text-gray-700 hover:bg-gray-50 rounded-xl text-xs font-bold transition-all dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">
                                                        بازگشت به گام قبلی
                                                    </button>
                                                </template>

                                                <template x-if="inst.status === 'ACTIVE'">
                                                    <button @click="cancel(inst.id)" :disabled="actionLoading" class="px-3 py-2 bg-red-50 text-red-700 hover:bg-red-100 border border-red-100 dark:bg-red-950/20 dark:text-red-400 dark:border-red-900/30 rounded-xl text-xs font-bold transition-all mr-auto">
                                                        لغو این گردش‌کار
                                                    </button>
                                                </template>

                                                <template x-if="inst.status !== 'ACTIVE'">
                                                    <button @click="restart(inst.id)" :disabled="actionLoading" class="px-3 py-2 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border border-indigo-100 dark:bg-indigo-950/20 dark:text-indigo-400 dark:border-indigo-900/30 rounded-xl text-xs font-black transition-all">
                                                        شروع مجدد فرآیند درمان
                                                    </button>
                                                </template>
                                            </div>

                                            <!-- تاریخچه مراحل طی شده به صورت خط زمانی مدرن -->
                                            <div x-show="showHistory[inst.id]" x-collapse class="p-4 bg-gray-50 dark:bg-gray-900/40 rounded-2xl border border-gray-100 dark:border-gray-800/80 mt-4 space-y-3">
                                                <div class="text-xs font-bold text-gray-500 dark:text-gray-400 pb-2 border-b border-gray-150 dark:border-gray-800/80 flex items-center gap-1.5">
                                                    <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                    تاریخچه مراحل طی شده:
                                                </div>
                                                <div class="space-y-4 relative pr-4 border-r-2 border-indigo-100 dark:border-indigo-900/40 mr-1 mt-2">
                                                    <template x-for="log in inst.logs" :key="log.id">
                                                        <div class="relative">
                                                            <!-- دایره خط زمانی -->
                                                            <div class="absolute -right-[22px] top-1 w-3.5 h-3.5 rounded-full bg-white dark:bg-gray-800 border-2 border-indigo-500 flex items-center justify-center z-10">
                                                                <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                                            </div>
                                                            <div class="text-xs font-bold text-gray-800 dark:text-gray-200">
                                                                انتقال به گام: <span class="text-indigo-650 dark:text-indigo-400 font-extrabold" x-text="log.to_node_id ? getNodeName(inst, log.to_node_id) : 'پایان'"></span>
                                                                <template x-if="log.from_node_id">
                                                                    <span class="text-[10px] text-gray-400 font-normal" x-text="' (از ' + getNodeName(inst, log.from_node_id) + ')'"></span>
                                                                </template>
                                                            </div>
                                                            <div class="text-[10px] text-gray-400 dark:text-gray-500 mt-1 flex items-center gap-3">
                                                                <span class="flex items-center gap-1">
                                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                                                    </svg>
                                                                    <span class="font-semibold text-gray-600 dark:text-gray-400" x-text="log.user_name || 'سیستم'"></span>
                                                                </span>
                                                                <span>•</span>
                                                                <span class="flex items-center gap-1">
                                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                                    </svg>
                                                                    <span x-text="formatDate(log.run_at)"></span>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                </div>
                                <x-ui.pagination
                                    :alpine="true"
                                    total-expr="filteredInstances.length"
                                    page-var="wfPage"
                                    per-page-var="wfPerPage"
                                    total-pages-expr="Math.max(1, Math.ceil(filteredInstances.length / wfPerPage))"
                                    item-label="فرآیند متصل"
                                />
                            </div>
                        </template>
                    </div>
                </div>
            </div>
            @endif

            @if($showServicesTab)
            {{-- ================= Orders & Services tab ================= --}}
            <div x-show="activeTab === 'orders'" x-cloak
                 x-data="{ orderSearch: '', orderStatus: '' }"
                 @order_status-changed="orderStatus = ($event.detail === '__all__' ? '' : $event.detail)"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="p-3.5 sm:p-5 lg:p-6 space-y-5 sm:space-y-6">

                {{-- Orders Summary Strip --}}
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <x-ui.kpi-card label="تعداد کل سفارشات" :value="$faNum(number_format($clientOrderStats['count']))" unit="سفارش">
                        <x-slot:icon>
                            <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                        </x-slot:icon>
                    </x-ui.kpi-card>

                    <x-ui.kpi-card label="سرویس‌های فعال" :value="$faNum(number_format($clientOrderStats['active']))" unit="سرویس" variant="emerald">
                        <x-slot:icon>
                            <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </x-slot:icon>
                    </x-ui.kpi-card>

                    <x-ui.kpi-card label="ارزش کل سفارشات" :value="$faNum(number_format($clientOrderStats['total']))" :unit="$currencyLabel" variant="indigo">
                        <x-slot:icon>
                            <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </x-slot:icon>
                    </x-ui.kpi-card>

                    <x-ui.kpi-card label="تمدیدهای دوره‌ای" :value="$faNum(number_format($clientOrderStats['renewal_total']))" :unit="$currencyLabel" variant="amber">
                        <x-slot:icon>
                            <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                        </x-slot:icon>
                    </x-ui.kpi-card>
                </div>

                {{-- Mobile Filter Trigger Bar --}}
                <div class="sm:hidden flex items-center justify-between gap-2">
                    <span class="text-xs font-extrabold text-gray-700 dark:text-gray-200">فهرست سفارشات و سرویس‌ها</span>
                    <x-ui.filter-trigger target="client-orders-filter" size="sm" x-bind:class="(orderSearch || orderStatus) ? 'border-indigo-400 text-indigo-600 bg-indigo-50/70 dark:bg-indigo-950/50 dark:border-indigo-700 dark:text-indigo-400' : ''" />
                </div>

                {{-- Unified Filter Bar --}}
                <x-ui.filter-bar id="client-orders-filter" title="فیلتر سفارشات و سرویس‌ها" :show-apply-button="true" search-model="orderSearch" search-placeholder="جستجوی نام سرویس، شماره سفارش یا فاکتور...">
                    <div class="w-full sm:w-56 md:w-64 shrink-0">
                        <x-ui.select
                            name="order_status"
                            :options="$orderStatusOptions"
                            value=""
                            placeholder="همه وضعیت‌ها"
                            :searchable="false"
                            :clearable="false"
                        />
                    </div>
                </x-ui.filter-bar>

                @if($clientOrders->isNotEmpty())
                    @php
                        $preparedOrders = $clientOrders->map(function ($order) use ($billingCycleLabels, $showDirectAdminTab, $showDomainTab) {
                            $invoice = $order->invoice;
                            $issueDate = $invoice ? $invoice->issue_date : $order->issue_date;
                            $statusColor = $order->status?->color ?? '#6b7280';
                            $statusName = $order->status?->name ?? 'نامشخص';

                            $renewalDate = $order->renewal_date ? Carbon::parse($order->renewal_date) : null;
                            if (!$renewalDate && $order->billing_cycle && $issueDate) {
                                $renewalDate = clone Carbon::parse($issueDate);
                                switch ($order->billing_cycle) {
                                    case 'monthly':     $renewalDate->addMonth(); break;
                                    case 'quarterly':   $renewalDate->addMonths(3); break;
                                    case 'semi_annual': $renewalDate->addMonths(6); break;
                                    case 'annual':      $renewalDate->addYear(); break;
                                }
                            }

                            $invoiceItem = null;
                            if ($invoice) {
                                if ($order->service_id) {
                                    $invoiceItem = $invoice->items->where('service_id', $order->service_id)->first();
                                } else {
                                    $invoiceItem = $invoice->items->where('custom_service_name', $order->notes)->first()
                                        ?? $invoice->items->where('description', $order->notes)->first();
                                }
                            }

                            if ($invoice) {
                                if ($invoice->items->count() === 1) {
                                    $finalServicePrice = $invoice->total;
                                } elseif ($invoiceItem) {
                                    $rowBaseWithTax = $invoiceItem->total + ($invoiceItem->tax_amount ?? 0);
                                    if (($invoice->tax_percent ?? 0) > 0 && ($invoiceItem->tax_amount ?? 0) == 0) {
                                        $rowBaseWithTax += $rowBaseWithTax * ($invoice->tax_percent / 100);
                                    }
                                    if (($invoice->extra_discount_value ?? 0) > 0 && $invoice->subtotal > 0) {
                                        $extraDiscShare = $invoice->extra_discount_value * ($rowBaseWithTax / $invoice->subtotal);
                                        $rowBaseWithTax = max(0, $rowBaseWithTax - $extraDiscShare);
                                    }
                                    $finalServicePrice = (int) round($rowBaseWithTax);
                                } else {
                                    $finalServicePrice = $invoice->total;
                                }
                            } else {
                                $finalServicePrice = $order->total_amount ?? 0;
                            }

                            $isRenewalManual = ($order->renewal_price_type ?? 'auto') === 'manual';
                            $calculatedRenewalPrice = $isRenewalManual
                                ? ($order->renewal_price ?? 0)
                                : (($order->service && $order->billing_cycle && isset($order->service->renewal_prices[$order->billing_cycle]))
                                    ? $order->service->renewal_prices[$order->billing_cycle]
                                    : ($order->renewal_price ?? 0));

                            $catSlug = $order->service?->category?->slug;
                            $isHostingOrder = $showDirectAdminTab && (($catSlug === 'hosting') || !empty($order->hostingAccount));
                            $isDomainOrder = $showDomainTab && (($catSlug === 'domain') || !empty($order->domainRecord));

                            $searchableText = strtolower(($order->service?->name ?? $order->notes ?? 'سرویس') . ' ' . $order->order_number . ' ' . ($order->invoice?->invoice_number ?? '') . ' ' . $statusName . ' ' . ($isHostingOrder ? (($order->hostingAccount?->username ?? '') . ' ' . ($order->hostingAccount?->domain ?? '')) : '') . ' ' . ($isDomainOrder ? ($order->domainRecord?->domain_name ?? '') : ''));

                            return [
                                'order' => $order,
                                'invoice' => $invoice,
                                'issueDate' => $issueDate,
                                'renewalDate' => $renewalDate,
                                'statusColor' => $statusColor,
                                'statusName' => $statusName,
                                'finalServicePrice' => $finalServicePrice,
                                'isRenewalManual' => $isRenewalManual,
                                'calculatedRenewalPrice' => $calculatedRenewalPrice,
                                'cycleLabel' => $billingCycleLabels[$order->billing_cycle] ?? 'نامشخص',
                                'isHostingOrder' => $isHostingOrder,
                                'isDomainOrder' => $isDomainOrder,
                                'searchableText' => $searchableText,
                                'title' => $order->service?->name ?? $order->notes ?? 'ردیف دستی',
                            ];
                        });
                    @endphp
                    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                        {{-- Desktop Table --}}
                        <div class="hidden md:block overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700/50 text-right text-xs">
                                <thead class="bg-gray-50/80 dark:bg-gray-900/50">
                                <tr>
                                    <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-right">سرویس</th>
                                    <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-center">شماره فاکتور</th>
                                    <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-center">دوره و مبلغ تمدید</th>
                                    <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-center">مبلغ نهایی سرویس</th>
                                    <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-center">تاریخ صدور</th>
                                    <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-center">تاریخ تمدید</th>
                                    <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-center">وضعیت</th>
                                    <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-left pl-4">عملیات</th>
                                </tr>
                                </thead>

                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                                @foreach($preparedOrders as $row)
                                    @php $order = $row['order']; $invoice = $row['invoice']; @endphp
                                    <tr class="group bg-white dark:bg-gray-800 hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition-colors"
                                        data-search="{{ $row['searchableText'] }}" data-status="{{ $row['statusName'] }}"
                                        x-show="(!orderSearch || $el.dataset.search.includes(orderSearch.toLowerCase())) && (!orderStatus || $el.dataset.status === orderStatus)">

                                        {{-- سرویس --}}
                                        <td class="px-3.5 xl:px-4 py-3 align-middle text-xs">
                                            <div class="flex items-center gap-2.5">
                                                <div class="flex-shrink-0 w-8 h-8 rounded-xl {{ $row['isHostingOrder'] ? 'bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-800/50' : 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50' }} flex items-center justify-center font-black text-xs">
                                                    @if($row['isHostingOrder'])
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2"/>
                                                        </svg>
                                                    @elseif($row['isDomainOrder'])
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                                                        </svg>
                                                    @else
                                                        {{ mb_substr($order->service?->name ?? 'د', 0, 1) }}
                                                    @endif
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span class="font-bold text-gray-900 dark:text-white text-xs truncate max-w-[200px] xl:max-w-[260px]">
                                                            {{ $row['title'] }}
                                                        </span>
                                                        @if($row['isHostingOrder'])
                                                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300 border border-sky-200/60 dark:border-sky-500/20 shrink-0">هاستینگ</span>
                                                        @elseif($row['isDomainOrder'])
                                                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300 border border-indigo-200/60 dark:border-indigo-500/20 shrink-0">دامنه</span>
                                                        @endif
                                                    </div>

                                                    @if($showDirectAdminTab && $order->hostingAccount)
                                                        <div class="mt-0.5 flex items-center gap-1 text-[10.5px] font-bold text-sky-600 dark:text-sky-400">
                                                            <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2"/>
                                                            </svg>
                                                            @if(Route::has('user.directadmin.accounts.show'))
                                                                <a href="{{ route('user.directadmin.accounts.show', $order->hostingAccount->username) }}" class="hover:underline dir-ltr truncate max-w-[160px]">
                                                                    {{ $order->hostingAccount->username }} ({{ $order->hostingAccount->domain }})
                                                                </a>
                                                            @else
                                                                <span class="dir-ltr truncate max-w-[160px]">
                                                                    {{ $order->hostingAccount->username }} ({{ $order->hostingAccount->domain }})
                                                                </span>
                                                            @endif
                                                        </div>
                                                    @elseif($showDomainTab && $order->domainRecord)
                                                        <div class="mt-0.5 flex items-center gap-1 text-[10.5px] font-bold text-indigo-600 dark:text-indigo-400">
                                                            <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                                                            </svg>
                                                            @if(Route::has('user.domainmanager.domains.show'))
                                                                <a href="{{ route('user.domainmanager.domains.show', $order->domainRecord->domain_name) }}" class="hover:underline dir-ltr truncate max-w-[160px]">
                                                                    {{ $order->domainRecord->domain_name }}
                                                                </a>
                                                            @else
                                                                <span class="dir-ltr truncate max-w-[160px]">
                                                                    {{ $order->domainRecord->domain_name }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                    @endif

                                                    <div class="text-[10.5px] font-bold text-gray-400 mt-0.5 tabular-nums">{{ $faNum($order->order_number) }}</div>
                                                </div>
                                            </div>
                                        </td>

                                        {{-- شماره فاکتور --}}
                                        <td class="px-3.5 xl:px-4 py-3 text-center align-middle text-xs whitespace-nowrap">
                                            @if($invoice)
                                                <a href="{{ route('services.invoices.show', $invoice) }}" onclick="event.stopPropagation()" class="inline-flex items-center gap-1 bg-gray-100 hover:bg-indigo-100 dark:bg-gray-700/50 dark:hover:bg-indigo-500/20 text-xs font-bold text-gray-600 hover:text-indigo-700 dark:text-gray-300 dark:hover:text-indigo-300 px-2.5 py-1 rounded-lg tabular-nums transition-colors">
                                                    <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                    {{ $faNum($invoice->invoice_number) }}
                                                </a>
                                            @else
                                                <span class="text-xs font-bold text-gray-400">بدون فاکتور</span>
                                            @endif
                                        </td>

                                        {{-- دوره و مبلغ تمدید --}}
                                        <td class="px-3.5 xl:px-4 py-3 align-middle text-center text-xs whitespace-nowrap">
                                            @if($order->billing_cycle && $row['calculatedRenewalPrice'] > 0)
                                                <div>
                                                    <span class="font-black text-gray-900 dark:text-gray-100 text-xs tabular-nums">{{ $faNum(number_format($row['calculatedRenewalPrice'])) }}</span>
                                                    <span class="text-[10.5px] text-gray-500">{{ $currencyLabel }}</span>
                                                </div>
                                                <div class="mt-0.5 flex items-center justify-center gap-1">
                                                    <span class="inline-block text-[10px] font-bold text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-500/20 px-2 py-0.5 rounded-md">
                                                        {{ $row['cycleLabel'] }}
                                                    </span>
                                                    <span class="text-[10px] {{ $row['isRenewalManual'] ? 'text-amber-500' : 'text-indigo-500' }}">
                                                        {{ $row['isRenewalManual'] ? '(دستی)' : '(خودکار)' }}
                                                    </span>
                                                </div>
                                            @else
                                                <span class="text-[11px] font-bold text-gray-400 bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded-md">بدون تمدید</span>
                                            @endif
                                        </td>

                                        {{-- مبلغ نهایی سرویس --}}
                                        <td class="px-3.5 xl:px-4 py-3 text-center align-middle text-xs whitespace-nowrap">
                                            <span class="font-black text-gray-900 dark:text-gray-100 text-xs tabular-nums">{{ $faNum(number_format($row['finalServicePrice'])) }}</span>
                                            <span class="text-[10px] font-medium text-gray-400 block mt-0.5">{{ $currencyLabel }}</span>
                                        </td>

                                        {{-- تاریخ صدور --}}
                                        <td class="px-3.5 xl:px-4 py-3 text-center align-middle whitespace-nowrap">
                                            <span class="font-bold text-gray-700 dark:text-gray-300 text-xs tabular-nums">
                                                {{ $row['issueDate'] ? $faNum($toJalali($row['issueDate'])->format('Y/m/d')) : '—' }}
                                            </span>
                                        </td>

                                        {{-- تاریخ تمدید --}}
                                        <td class="px-3.5 xl:px-4 py-3 align-middle text-center whitespace-nowrap">
                                            @if($row['renewalDate'])
                                                <span class="font-bold text-gray-700 dark:text-gray-300 text-xs tabular-nums">
                                                    {{ $faNum($toJalali($row['renewalDate'])->format('Y/m/d')) }}
                                                </span>
                                            @else
                                                <span class="text-xs text-gray-400 font-bold">—</span>
                                            @endif
                                        </td>

                                        {{-- وضعیت --}}
                                        <td class="px-3.5 xl:px-4 py-3 align-middle text-center whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-xl text-[11px] font-bold border"
                                                  style="background: {{ $row['statusColor'] }}15; color: {{ $row['statusColor'] }}; border-color: {{ $row['statusColor'] }}35">
                                                <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background: {{ $row['statusColor'] }}"></span>
                                                {{ $row['statusName'] }}
                                            </span>
                                        </td>

                                        {{-- عملیات --}}
                                        <td class="px-3.5 xl:px-4 py-3 align-middle text-left pl-4 whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <x-ui.copy-button :text="$order->order_number" size="sm" :iconOnly="true" />
                                                <x-ui.action-button :href="route('services.orders.show', ['order' => $order, 'from' => 'client'])" variant="indigo" title="جزئیات سفارش">
                                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                </x-ui.action-button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Mobile Cards View (Orders) --}}
                        <div class="md:hidden p-3 sm:p-4 space-y-3 bg-gray-50/70 dark:bg-gray-900/40">
                            @foreach($preparedOrders as $row)
                                @php $order = $row['order']; $invoice = $row['invoice']; @endphp
                                <div data-search="{{ $row['searchableText'] }}" data-status="{{ $row['statusName'] }}"
                                     x-show="(!orderSearch || $el.dataset.search.includes(orderSearch.toLowerCase())) && (!orderStatus || $el.dataset.status === orderStatus)"
                                     class="bg-white dark:bg-gray-800 rounded-2xl p-3.5 sm:p-4 border border-gray-200/80 dark:border-gray-700/60 shadow-xs space-y-3">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-bold text-xs text-gray-900 dark:text-white">{{ $row['title'] }}</span>
                                                @if($row['isHostingOrder'])
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300">هاستینگ</span>
                                                @elseif($row['isDomainOrder'])
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">دامنه</span>
                                                @endif
                                            </div>
                                            <span class="text-[11px] text-gray-400 tabular-nums mt-0.5 block">کد سفارش: {{ $faNum($order->order_number) }}</span>
                                        </div>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-xl text-[10.5px] font-bold border shrink-0"
                                              style="background: {{ $row['statusColor'] }}15; color: {{ $row['statusColor'] }}; border-color: {{ $row['statusColor'] }}35">
                                            <span class="w-1.5 h-1.5 rounded-full" style="background: {{ $row['statusColor'] }}"></span>
                                            {{ $row['statusName'] }}
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-2 gap-2 text-[11px] bg-gray-50/80 dark:bg-gray-900/40 rounded-xl p-2.5 border border-gray-100 dark:border-gray-700/40">
                                        <div>
                                            <span class="text-gray-400 block">مبلغ نهایی:</span>
                                            <span class="font-black text-gray-900 dark:text-white tabular-nums">{{ $faNum(number_format($row['finalServicePrice'])) }} {{ $currencyLabel }}</span>
                                        </div>
                                        <div>
                                            <span class="text-gray-400 block">فاکتور:</span>
                                            @if($invoice)
                                                <a href="{{ route('services.invoices.show', $invoice) }}" class="font-bold text-indigo-600 dark:text-indigo-400 tabular-nums">{{ $faNum($invoice->invoice_number) }}</a>
                                            @else
                                                <span class="font-bold text-gray-400">بدون فاکتور</span>
                                            @endif
                                        </div>
                                        <div>
                                            <span class="text-gray-400 block">تاریخ صدور / تمدید:</span>
                                            <span class="font-bold text-gray-700 dark:text-gray-200 tabular-nums">
                                                {{ $row['issueDate'] ? $faNum($toJalali($row['issueDate'])->format('Y/m/d')) : '—' }}
                                                /
                                                {{ $row['renewalDate'] ? $faNum($toJalali($row['renewalDate'])->format('Y/m/d')) : '—' }}
                                            </span>
                                        </div>
                                        <div>
                                            <span class="text-gray-400 block">تمدید:</span>
                                            @if($order->billing_cycle && $row['calculatedRenewalPrice'] > 0)
                                                <span class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">{{ $faNum(number_format($row['calculatedRenewalPrice'])) }} {{ $currencyLabel }} ({{ $row['cycleLabel'] }})</span>
                                            @else
                                                <span class="font-bold text-gray-400">بدون تمدید</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-end gap-1.5 pt-2.5 border-t border-gray-100 dark:border-gray-700/50">
                                        <x-ui.copy-button :text="$order->order_number" size="sm" :iconOnly="true" />
                                        <x-ui.action-button :href="route('services.orders.show', ['order' => $order, 'from' => 'client'])" variant="indigo" title="جزئیات سفارش">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </x-ui.action-button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <x-ui.pagination :paginator="$clientOrders" item-label="سفارش ثبت‌شده" fragment="orders" />
                    </div>
                @else
                    <x-ui.empty-state
                        title="سفارشی ثبت نشده"
                        description="این {{ config('clients.labels.singular') }} هنوز هیچ سفارش یا سرویس فعالی ندارد."
                        class="border border-dashed border-gray-200 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30"
                    />
                @endif
            </div>
            @endif

            @if($showServicesTab)
            {{-- ================= Invoices Tab ================= --}}
            <div x-show="activeTab === 'invoices'" x-cloak
                 x-data="{
                     invoiceSearch: '',
                     invoiceStatus: '',
                     selectedInvoices: [],
                     submitMerge() {
                         if (this.selectedInvoices.length < 2) {
                             window.toast?.warning('لطفاً حداقل دو فاکتور را برای ادغام انتخاب کنید.');
                             return;
                         }
                         window.toast?.info('در حال انتقال به صفحه ادغام فاکتورها...');
                         window.location.href = '{{ Route::has('services.invoices.create') ? route('services.invoices.create', ['type' => 'invoice']) : '#' }}&customer_id={{ $client->id }}&merge_invoices=' + this.selectedInvoices.join(',');
                     }
                 }"
                 @invoice_status-changed="invoiceStatus = ($event.detail === '__all__' ? '' : $event.detail)"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="p-3.5 sm:p-5 lg:p-6 space-y-5 sm:space-y-6">

                {{-- Invoices Summary Strip --}}
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <x-ui.kpi-card label="تعداد فاکتور" :value="$faNum(number_format($clientInvoiceStats['count']))" unit="فاکتور">
                        <x-slot:icon>
                            <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </x-slot:icon>
                    </x-ui.kpi-card>

                    <x-ui.kpi-card label="جمع کل مبالغ" :value="$faNum(number_format($clientInvoiceStats['total']))" :unit="$currencyLabel" variant="blue">
                        <x-slot:icon>
                            <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </x-slot:icon>
                    </x-ui.kpi-card>

                    <x-ui.kpi-card label="پرداخت‌شده" :value="$faNum(number_format($clientInvoiceStats['paid']))" :unit="$currencyLabel" variant="emerald">
                        <x-slot:icon>
                            <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </x-slot:icon>
                    </x-ui.kpi-card>

                    <x-ui.kpi-card label="مانده دریافتی" :value="$faNum(number_format($clientInvoiceStats['due']))" :unit="$currencyLabel" variant="amber">
                        <x-slot:icon>
                            <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </x-slot:icon>
                    </x-ui.kpi-card>
                </div>

                {{-- Mobile Filter Trigger Bar --}}
                <div class="sm:hidden flex items-center justify-between gap-2">
                    <span class="text-xs font-extrabold text-gray-700 dark:text-gray-200">فهرست فاکتورها و ادغام</span>
                    <x-ui.filter-trigger target="client-invoices-filter" size="sm" x-bind:class="(invoiceSearch || invoiceStatus) ? 'border-indigo-400 text-indigo-600 bg-indigo-50/70 dark:bg-indigo-950/50 dark:border-indigo-700 dark:text-indigo-400' : ''" />
                </div>

                {{-- Unified Filter Bar --}}
                <x-ui.filter-bar id="client-invoices-filter" title="فیلتر فاکتورها" :show-apply-button="true" search-model="invoiceSearch" search-placeholder="جستجوی شماره فاکتور...">
                    <div class="w-full sm:w-52 shrink-0">
                        <x-ui.select
                            name="invoice_status"
                            :options="$invoiceStatusOptions"
                            value=""
                            placeholder="همه وضعیت‌ها"
                            :searchable="false"
                            :clearable="false"
                        />
                    </div>
                    <div class="w-full sm:w-auto shrink-0">
                        <button type="button"
                                @click="submitMerge()"
                                :disabled="selectedInvoices.length < 2"
                                :class="selectedInvoices.length < 2 ? 'bg-gray-200 text-gray-400 cursor-not-allowed dark:bg-gray-700 dark:text-gray-500' : 'bg-indigo-600 text-white hover:bg-indigo-700 shadow-xs cursor-pointer'"
                                class="w-full h-[42px] justify-center inline-flex items-center gap-2 px-4 rounded-xl text-xs font-bold transition-all">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                            <span>ادغام فاکتورها</span>
                            <span x-show="selectedInvoices.length > 0" class="bg-white/20 px-2 py-0.5 rounded-full text-[10px]" x-text="String(selectedInvoices.length).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d])"></span>
                        </button>
                    </div>
                </x-ui.filter-bar>

                @if($clientInvoices->isNotEmpty())
                    @php
                        $preparedInvoices = $clientInvoices->map(function ($invoice) use ($allStatuses, $toJalali) {
                            $remaining = $invoice->remainingAmount();
                            $isCanceled = str_contains($invoice->status?->name ?? '', 'لغو');
                            $isMerged = str_contains($invoice->status?->name ?? '', 'ادغام');

                            if ($isMerged) {
                                $statusName = $invoice->status?->name ?? 'ادغام شده';
                            } elseif ($remaining <= 0 && !$isCanceled) {
                                $statusName = 'پرداخت شده';
                            } else {
                                $hasOverduePayment = false;
                                if (!$isCanceled) {
                                    foreach ($invoice->payments as $payment) {
                                        if ($invoice->due_date && $payment->paid_at) {
                                            $pObj = $toJalali($payment->paid_at);
                                            $dObj = $toJalali($invoice->due_date);
                                            $pStr = $pObj instanceof \Morilog\Jalali\Jalalian ? $pObj->format('Y-m-d') : substr((string) $pObj, 0, 10);
                                            $dStr = $dObj instanceof \Morilog\Jalali\Jalalian ? $dObj->format('Y-m-d') : substr((string) $dObj, 0, 10);
                                            if ($pStr > $dStr) {
                                                $hasOverduePayment = true;
                                                break;
                                            }
                                        }
                                    }
                                }
                                $statusName = $hasOverduePayment ? 'معوقه' : ($invoice->status?->name ?? '—');
                            }

                            $statusColor = $allStatuses[$statusName]->color ?? '#6b7280';
                            $canSelectForMerge = $invoice->invoice_number && !$isCanceled && !str_contains($statusName, 'ادغام') && $statusName !== 'پرداخت شده' && empty($invoice->meta['is_merged_invoice']);

                            return [
                                'invoice' => $invoice,
                                'remaining' => $remaining,
                                'isCanceled' => $isCanceled,
                                'isMerged' => $isMerged,
                                'statusName' => $statusName,
                                'statusColor' => $statusColor,
                                'canSelectForMerge' => $canSelectForMerge,
                                'searchableText' => strtolower($invoice->invoice_number . ' ' . $statusName),
                            ];
                        });
                    @endphp
                    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                        {{-- Desktop Table --}}
                        <div class="hidden md:block overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700/50 text-right text-xs">
                                <thead class="bg-gray-50/80 dark:bg-gray-900/50">
                                <tr>
                                    <th class="px-3 py-3 w-10 text-center"></th>
                                    <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-right">شماره فاکتور</th>
                                    <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-center">مبلغ کل</th>
                                    <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-center">وضعیت پرداخت</th>
                                    <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-center">تاریخ صدور</th>
                                    <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-center">تاریخ سررسید</th>
                                    <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-center">وضعیت فاکتور</th>
                                    <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-left pl-4">عملیات</th>
                                </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                                @foreach($preparedInvoices as $row)
                                    @php $invoice = $row['invoice']; @endphp
                                    <tr class="group hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition-colors"
                                        data-search="{{ $row['searchableText'] }}" data-status="{{ $row['statusName'] }}"
                                        x-show="(!invoiceSearch || $el.dataset.search.includes(invoiceSearch.toLowerCase())) && (!invoiceStatus || $el.dataset.status === invoiceStatus)">
                                        <td class="px-3 py-3 text-center">
                                            @if($row['canSelectForMerge'])
                                                <input type="checkbox" value="{{ $invoice->id }}" x-model="selectedInvoices" class="w-4 h-4 text-indigo-600 bg-gray-100 border-gray-300 rounded focus:ring-indigo-500 dark:focus:ring-indigo-600 dark:ring-offset-gray-800 focus:ring-2 dark:bg-gray-700 dark:border-gray-600 cursor-pointer">
                                            @else
                                                <input type="checkbox" disabled class="w-4 h-4 text-gray-300 bg-gray-50 border-gray-200 rounded cursor-not-allowed opacity-50 dark:bg-gray-800 dark:border-gray-700">
                                            @endif
                                        </td>
                                        <td class="px-3.5 xl:px-4 py-3 text-xs whitespace-nowrap">
                                            <a href="{{ route('services.invoices.show', $invoice) }}" class="font-bold text-indigo-600 dark:text-indigo-400 text-xs tabular-nums hover:underline">
                                                {{ $faNum($invoice->invoice_number) }}
                                            </a>
                                            @if(!empty($invoice->meta['is_merged_invoice']))
                                                <span class="block mt-1 w-max inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-600 border border-purple-100 dark:bg-purple-500/10 dark:text-purple-400 dark:border-purple-500/20">حاصل ادغام</span>
                                            @endif
                                        </td>
                                        <td class="px-3.5 xl:px-4 py-3 text-center text-xs whitespace-nowrap">
                                            <span class="font-black text-gray-900 dark:text-gray-100 text-xs tabular-nums">{{ $faNum(number_format($invoice->total)) }}</span>
                                            <span class="text-[10px] font-medium text-gray-400 block mt-0.5">{{ $currencyLabel }}</span>
                                        </td>
                                        <td class="px-3.5 xl:px-4 py-3 text-center text-xs whitespace-nowrap">
                                            @if($row['isCanceled'])
                                                <span class="font-bold text-rose-500 dark:text-rose-400 text-xs">لغو شده</span>
                                            @elseif($row['isMerged'])
                                                <span class="font-bold text-purple-600 dark:text-purple-400 text-xs">ادغام شده</span>
                                                <span class="block text-[10px] font-bold text-purple-500 mt-0.5">مبلغ منتقل شد</span>
                                            @elseif($row['remaining'] <= 0)
                                                <span class="font-black text-emerald-600 dark:text-emerald-400 text-xs tabular-nums">{{ $faNum(number_format($invoice->paid_amount)) }} <span class="text-[10px] font-medium">{{ $currencyLabel }}</span></span>
                                                <span class="block text-[10px] font-bold text-emerald-500 mt-0.5">تسویه کامل</span>
                                            @elseif($invoice->paid_amount > 0)
                                                <span class="font-bold text-blue-600 dark:text-blue-400 text-xs tabular-nums">پرداختی: {{ $faNum(number_format($invoice->paid_amount)) }} <span class="text-[10px] font-medium">{{ $currencyLabel }}</span></span>
                                                <span class="block text-[10px] font-bold text-amber-600 dark:text-amber-400 mt-0.5 tabular-nums">مانده: {{ $faNum(number_format($row['remaining'])) }} <span class="text-[10px] font-medium">{{ $currencyLabel }}</span></span>
                                            @else
                                                <span class="font-black text-gray-400 dark:text-gray-500 text-xs tabular-nums">۰</span>
                                                <span class="block text-[10px] font-bold text-gray-400 mt-0.5">پرداخت نشده</span>
                                            @endif
                                        </td>
                                        <td class="px-3.5 xl:px-4 py-3 text-center text-xs font-medium text-gray-600 dark:text-gray-300 dir-ltr whitespace-nowrap tabular-nums">
                                            {{ $faNum($toJalali($invoice->issue_date)->format('Y/m/d')) }}
                                        </td>
                                        <td class="px-3.5 xl:px-4 py-3 text-center text-xs font-medium text-gray-600 dark:text-gray-300 dir-ltr whitespace-nowrap tabular-nums">
                                            {{ $invoice->due_date ? $faNum($toJalali($invoice->due_date)->format('Y/m/d')) : '—' }}
                                        </td>
                                        <td class="px-3.5 xl:px-4 py-3 text-center whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-xl text-[11px] font-bold border" style="background: {{ $row['statusColor'] }}15; color: {{ $row['statusColor'] }}; border-color: {{ $row['statusColor'] }}35">
                                                <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background: {{ $row['statusColor'] }}"></span>
                                                {{ $row['statusName'] }}
                                            </span>
                                        </td>
                                        <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap text-left pl-4">
                                            <div class="flex items-center justify-end gap-1.5">
                                                @if($row['remaining'] > 0 && !$row['isCanceled'])
                                                    <x-ui.action-button :href="route('services.invoices.payment', $invoice)" variant="emerald" title="ثبت پرداخت" toast-message="در حال هدایت به صفحه پرداخت فاکتور..." toast-type="info">
                                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                                    </x-ui.action-button>
                                                @endif
                                                <x-ui.action-button :href="route('services.invoices.show', ['invoice' => $invoice, 'from' => 'client'])" variant="indigo" title="مشاهده فاکتور">
                                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                </x-ui.action-button>
                                                <x-ui.action-button :href="route('services.invoices.print', $invoice)" variant="sky" title="دانلود PDF" toast-message="در حال آماده‌سازی نسخه چاپی فاکتور..." toast-type="success">
                                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                                </x-ui.action-button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Mobile Cards View (Invoices) --}}
                        <div class="md:hidden p-3 sm:p-4 space-y-3 bg-gray-50/70 dark:bg-gray-900/40">
                            @foreach($preparedInvoices as $row)
                                @php $invoice = $row['invoice']; @endphp
                                <div data-search="{{ $row['searchableText'] }}" data-status="{{ $row['statusName'] }}"
                                     x-show="(!invoiceSearch || $el.dataset.search.includes(invoiceSearch.toLowerCase())) && (!invoiceStatus || $el.dataset.status === invoiceStatus)"
                                     class="bg-white dark:bg-gray-800 rounded-2xl p-3.5 sm:p-4 border border-gray-200/80 dark:border-gray-700/60 shadow-xs space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            @if($row['canSelectForMerge'])
                                                <input type="checkbox" value="{{ $invoice->id }}" x-model="selectedInvoices" class="w-4 h-4 text-indigo-600 bg-gray-100 border-gray-300 rounded cursor-pointer shrink-0">
                                            @endif
                                            <a href="{{ route('services.invoices.show', $invoice) }}" class="font-black text-xs text-indigo-600 dark:text-indigo-400 tabular-nums hover:underline truncate">
                                                {{ $faNum($invoice->invoice_number) }}
                                            </a>
                                            @if(!empty($invoice->meta['is_merged_invoice']))
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-600 dark:bg-purple-500/10 dark:text-purple-400">حاصل ادغام</span>
                                            @endif
                                        </div>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-xl text-[10.5px] font-bold border shrink-0"
                                              style="background: {{ $row['statusColor'] }}15; color: {{ $row['statusColor'] }}; border-color: {{ $row['statusColor'] }}35">
                                            <span class="w-1.5 h-1.5 rounded-full" style="background: {{ $row['statusColor'] }}"></span>
                                            {{ $row['statusName'] }}
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-2 gap-2 text-[11px] bg-gray-50/80 dark:bg-gray-900/40 rounded-xl p-2.5 border border-gray-100 dark:border-gray-700/40">
                                        <div>
                                            <span class="text-gray-400 block">مبلغ کل:</span>
                                            <span class="font-black text-gray-900 dark:text-white tabular-nums">{{ $faNum(number_format($invoice->total)) }} {{ $currencyLabel }}</span>
                                        </div>
                                        <div>
                                            <span class="text-gray-400 block">وضعیت پرداخت:</span>
                                            @if($row['isCanceled'])
                                                <span class="font-bold text-rose-500">لغو شده</span>
                                            @elseif($row['isMerged'])
                                                <span class="font-bold text-purple-600">ادغام شده</span>
                                            @elseif($row['remaining'] <= 0)
                                                <span class="font-bold text-emerald-600 tabular-nums">تسویه ({{ $faNum(number_format($invoice->paid_amount)) }})</span>
                                            @elseif($invoice->paid_amount > 0)
                                                <span class="font-bold text-amber-600 tabular-nums">مانده: {{ $faNum(number_format($row['remaining'])) }} {{ $currencyLabel }}</span>
                                            @else
                                                <span class="font-bold text-gray-500">پرداخت نشده</span>
                                            @endif
                                        </div>
                                        <div>
                                            <span class="text-gray-400 block">تاریخ صدور:</span>
                                            <span class="font-bold text-gray-700 dark:text-gray-200 tabular-nums">{{ $faNum($toJalali($invoice->issue_date)->format('Y/m/d')) }}</span>
                                        </div>
                                        <div>
                                            <span class="text-gray-400 block">تاریخ سررسید:</span>
                                            <span class="font-bold text-gray-700 dark:text-gray-200 tabular-nums">{{ $invoice->due_date ? $faNum($toJalali($invoice->due_date)->format('Y/m/d')) : '—' }}</span>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-end gap-1.5 pt-2.5 border-t border-gray-100 dark:border-gray-700/50">
                                        @if($row['remaining'] > 0 && !$row['isCanceled'])
                                            <x-ui.action-button :href="route('services.invoices.payment', $invoice)" variant="emerald" title="ثبت پرداخت" toast-message="در حال هدایت به صفحه پرداخت فاکتور..." toast-type="info">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                            </x-ui.action-button>
                                        @endif
                                        <x-ui.action-button :href="route('services.invoices.show', ['invoice' => $invoice, 'from' => 'client'])" variant="indigo" title="مشاهده فاکتور">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </x-ui.action-button>
                                        <x-ui.action-button :href="route('services.invoices.print', $invoice)" variant="sky" title="دانلود PDF" toast-message="در حال آماده‌سازی نسخه چاپی فاکتور..." toast-type="success">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        </x-ui.action-button>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <x-ui.pagination :paginator="$clientInvoices" item-label="فاکتور ثبت‌شده" fragment="invoices" />
                    </div>
                @else
                    <x-ui.empty-state
                        title="فاکتوری ثبت نشده"
                        description="این {{ config('clients.labels.singular') }} هنوز هیچ فاکتوری ندارد."
                        class="border border-dashed border-gray-200 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30"
                    />
                @endif
            </div>
            @endif

            @if($showDomainTab && view()->exists('domainmanager::partials.client-domains-tab'))
                {{-- ================= Domains Tab (DomainManager Module) ================= --}}
                <div x-show="activeTab === 'domains'" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                    @include('domainmanager::partials.client-domains-tab', ['client' => $client])
                </div>
            @endif

            @if($showDirectAdminTab && view()->exists('directadmin::partials.client-hosting-tab'))
                {{-- ================= Hosting Tab (DirectAdmin Module) ================= --}}
                <div x-show="activeTab === 'directadmin'" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                    @include('directadmin::partials.client-hosting-tab', ['client' => $client])
                </div>
            @endif
            @if(isset($accountingModule) && $accountingModule && $accountingModule->installed && $accountingModule->active)
                {{-- ================= Accounting Transactions Tab ================= --}}
                <div x-show="activeTab === 'transactions'" x-cloak
                     x-data="{ docSearch: '', docSource: '' }"
                     @tx_source-changed="docSource = ($event.detail === '__all__' ? '' : $event.detail)"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="p-3.5 sm:p-5 lg:p-6 space-y-5 sm:space-y-6">

                    {{-- Accounting Transactions Summary Strip --}}
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                        <x-ui.kpi-card label="تعداد اسناد مالی" :value="$faNum(number_format($clientAccountingStats['documents_count']))" unit="سند">
                            <x-slot:icon>
                                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </x-slot:icon>
                        </x-ui.kpi-card>

                        <x-ui.kpi-card label="حجم گردش مالی" :value="$faNum(number_format($clientAccountingStats['total_turnover']))" :unit="\Modules\Accounting\App\Services\CurrencyService::getBaseCurrency()" variant="blue">
                            <x-slot:icon>
                                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </x-slot:icon>
                        </x-ui.kpi-card>

                        <x-ui.kpi-card label="اسناد خودکار و متصل" :value="$faNum(number_format($clientAccountingStats['system_docs_count']))" unit="سند" variant="emerald">
                            <x-slot:icon>
                                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                            </x-slot:icon>
                        </x-ui.kpi-card>

                        <x-ui.kpi-card label="اسناد دستی و متفرقه" :value="$faNum(number_format($clientAccountingStats['manual_docs_count']))" unit="سند" variant="amber">
                            <x-slot:icon>
                                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </x-slot:icon>
                        </x-ui.kpi-card>
                    </div>

                    {{-- Mobile Filter Trigger Bar --}}
                    <div class="sm:hidden flex items-center justify-between gap-2">
                        <span class="text-xs font-extrabold text-gray-700 dark:text-gray-200">اسناد و تراکنش‌های مالی</span>
                        <x-ui.filter-trigger target="client-transactions-filter" size="sm" x-bind:class="(docSearch || docSource) ? 'border-indigo-400 text-indigo-600 bg-indigo-50/70 dark:bg-indigo-950/50 dark:border-indigo-700 dark:text-indigo-400' : ''" />
                    </div>

                    {{-- Unified Filter Bar --}}
                    <x-ui.filter-bar id="client-transactions-filter" title="فیلتر اسناد مالی" :show-apply-button="true" search-model="docSearch" search-placeholder="جستجوی شماره سند، شرح یا کد مرجع...">
                        <div class="w-full sm:w-56 md:w-64 shrink-0">
                            <x-ui.select
                                name="tx_source"
                                :options="$docSourceOptions"
                                value=""
                                placeholder="همه مبدأها"
                                :searchable="false"
                                :clearable="false"
                            />
                        </div>
                    </x-ui.filter-bar>

                    @if(isset($accountingDocuments) && $accountingDocuments->count() > 0)
                        @php
                            $baseAccountingCurrency = \Modules\Accounting\App\Services\CurrencyService::getBaseCurrency();
                            $preparedDocs = $accountingDocuments->map(function ($document) {
                                $moduleKey = $document->sourceDocument?->module ?? 'manual';
                                $snapshot = $document->sourceDocument?->snapshot_data ?? [];
                                $refNum = $snapshot['invoice_number'] ?? $snapshot['order_id'] ?? $snapshot['appointment_id'] ?? null;

                                $moduleName = 'ثبت دستی / متفرقه';
                                $moduleColor = '#6b7280';
                                if ($document->sourceDocument) {
                                    $moduleName = match ($document->sourceDocument->module) {
                                        'services' => 'فاکتور سرویس و خدمات',
                                        'booking' => 'نوبت‌دهی',
                                        'market' => 'فروشگاه',
                                        default => 'نامشخص',
                                    };
                                    $moduleColor = match ($document->sourceDocument->module) {
                                        'services' => '#10b981',
                                        'booking' => '#a855f7',
                                        'market' => '#f59e0b',
                                        default => '#6b7280',
                                    };
                                }

                                return [
                                    'document' => $document,
                                    'moduleKey' => $moduleKey,
                                    'moduleName' => $moduleName,
                                    'moduleColor' => $moduleColor,
                                    'refNum' => $refNum,
                                    'amount' => $document->transactions->sum('debit'),
                                    'searchableText' => strtolower($document->document_number . ' ' . $document->description . ' ' . ($refNum ?? '')),
                                ];
                            });
                        @endphp
                        {{-- Table & Mobile Cards --}}
                        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                            <div class="hidden md:block overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700/50 text-right text-xs">
                                    <thead class="bg-gray-50/80 dark:bg-gray-900/50">
                                    <tr>
                                        <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-right">شماره سند</th>
                                        <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-right">شرح سند</th>
                                        <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-center">مبلغ (جمع کل)</th>
                                        <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-center">سیستم مبدأ</th>
                                        <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-center">تاریخ ثبت</th>
                                        <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap text-left pl-4">عملیات</th>
                                    </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                                    @foreach($preparedDocs as $row)
                                        @php $document = $row['document']; @endphp
                                        <tr data-search="{{ $row['searchableText'] }}"
                                            data-source="{{ $row['moduleKey'] }}"
                                            x-show="(!docSearch || $el.dataset.search.includes(docSearch.toLowerCase())) && (!docSource || $el.dataset.source === docSource)"
                                            class="group hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition-colors">
                                            <td class="px-3.5 xl:px-4 py-3 text-xs whitespace-nowrap">
                                                <a href="{{ route('admin.accounting.documents.show', $document->id) }}" class="font-bold text-indigo-600 dark:text-indigo-400 text-xs tabular-nums hover:underline block">
                                                    {{ $faNum($document->document_number) }}
                                                </a>
                                            </td>
                                            <td class="px-3.5 xl:px-4 py-3 max-w-xs text-xs">
                                                <div class="font-bold text-gray-900 dark:text-white text-xs truncate" title="{{ $document->description }}">
                                                    {{ $document->description }}
                                                </div>
                                            </td>
                                            <td class="px-3.5 xl:px-4 py-3 text-center text-xs whitespace-nowrap">
                                                <span class="font-black text-gray-900 dark:text-gray-100 text-xs tabular-nums">{{ $faNum(number_format($row['amount'])) }}</span>
                                                <span class="text-[10px] font-medium text-gray-400 block mt-0.5">{{ $baseAccountingCurrency }}</span>
                                            </td>
                                            <td class="px-3.5 xl:px-4 py-3 text-center text-xs whitespace-nowrap">
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-xl text-[11px] font-bold border"
                                                      style="background: {{ $row['moduleColor'] }}15; color: {{ $row['moduleColor'] }}; border-color: {{ $row['moduleColor'] }}35">
                                                    <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background: {{ $row['moduleColor'] }}"></span>
                                                    {{ $row['moduleName'] }}
                                                </span>
                                                @if($row['refNum'])
                                                    <span class="block text-[10px] font-bold text-gray-500 mt-0.5 tabular-nums">مرجع: {{ $faNum($row['refNum']) }}</span>
                                                @endif
                                            </td>
                                            <td class="px-3.5 xl:px-4 py-3 text-center text-xs font-medium text-gray-600 dark:text-gray-300 dir-ltr whitespace-nowrap tabular-nums">
                                                {{ $document->document_date ? $faNum(\Morilog\Jalali\Jalalian::fromCarbon(\Carbon\Carbon::parse($document->document_date))->format('Y/m/d')) : '-' }}
                                            </td>
                                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap text-left pl-4">
                                                <div class="flex items-center justify-end gap-1.5">
                                                    <x-ui.copy-button :text="$document->document_number" size="sm" :iconOnly="true" />
                                                    <x-ui.action-button :href="route('admin.accounting.documents.show', $document->id)" variant="indigo" title="مشاهده جزئیات کامل">
                                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                        </svg>
                                                    </x-ui.action-button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>

                            {{-- Mobile Cards View (Transactions) --}}
                            <div class="md:hidden p-3 sm:p-4 space-y-3 bg-gray-50/70 dark:bg-gray-900/40">
                                @foreach($preparedDocs as $row)
                                    @php $document = $row['document']; @endphp
                                    <div data-search="{{ $row['searchableText'] }}"
                                         data-source="{{ $row['moduleKey'] }}"
                                         x-show="(!docSearch || $el.dataset.search.includes(docSearch.toLowerCase())) && (!docSource || $el.dataset.source === docSource)"
                                         class="bg-white dark:bg-gray-800 rounded-2xl p-3.5 sm:p-4 border border-gray-200/80 dark:border-gray-700/60 shadow-xs space-y-3">
                                        <div class="flex items-center justify-between gap-2">
                                            <a href="{{ route('admin.accounting.documents.show', $document->id) }}" class="font-black text-xs text-indigo-600 dark:text-indigo-400 tabular-nums hover:underline">
                                                {{ $faNum($document->document_number) }}
                                            </a>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-xl text-[10.5px] font-bold border shrink-0"
                                                  style="background: {{ $row['moduleColor'] }}15; color: {{ $row['moduleColor'] }}; border-color: {{ $row['moduleColor'] }}35">
                                                <span class="w-1.5 h-1.5 rounded-full" style="background: {{ $row['moduleColor'] }}"></span>
                                                {{ $row['moduleName'] }}
                                            </span>
                                        </div>

                                        <div class="text-xs font-bold text-gray-900 dark:text-white line-clamp-2">{{ $document->description }}</div>

                                        <div class="grid grid-cols-2 gap-2 text-[11px] bg-gray-50/80 dark:bg-gray-900/40 rounded-xl p-2.5 border border-gray-100 dark:border-gray-700/40">
                                            <div>
                                                <span class="text-gray-400 block">مبلغ:</span>
                                                <span class="font-black text-gray-900 dark:text-white tabular-nums">{{ $faNum(number_format($row['amount'])) }} {{ $baseAccountingCurrency }}</span>
                                            </div>
                                            <div>
                                                <span class="text-gray-400 block">تاریخ ثبت:</span>
                                                <span class="font-bold text-gray-700 dark:text-gray-200 tabular-nums">
                                                    {{ $document->document_date ? $faNum(\Morilog\Jalali\Jalalian::fromCarbon(\Carbon\Carbon::parse($document->document_date))->format('Y/m/d')) : '-' }}
                                                </span>
                                            </div>
                                            @if($row['refNum'])
                                                <div class="col-span-2">
                                                    <span class="text-gray-400">مرجع:</span>
                                                    <span class="font-bold text-gray-700 dark:text-gray-200 tabular-nums">{{ $faNum($row['refNum']) }}</span>
                                                </div>
                                            @endif
                                        </div>

                                        <div class="flex items-center justify-end gap-1.5 pt-2.5 border-t border-gray-100 dark:border-gray-700/50">
                                            <x-ui.copy-button :text="$document->document_number" size="sm" :iconOnly="true" />
                                            <x-ui.action-button :href="route('admin.accounting.documents.show', $document->id)" variant="indigo" title="مشاهده جزئیات کامل">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                            </x-ui.action-button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <x-ui.pagination :paginator="$accountingDocuments" item-label="سند مالی" fragment="transactions" />
                        </div>
                    @else
                        <x-ui.empty-state
                            title="هیچ تراکنش مالی یافت نشد"
                            description="برای این {{ config('clients.labels.singular') }} هنوز هیچ تراکنشی در سیستم حسابداری ثبت نشده است."
                            class="border border-dashed border-gray-200 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30"
                        />
                    @endif
                </div>
            @endif

            @if($showWalletTab)
                {{-- ================= Wallet Tab (Wallet Module) ================= --}}
                <div x-show="activeTab === 'wallet'" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                    @include('wallet::partials.client-wallet-tab', [
                        'client' => $client,
                        'wallet' => $clientWallet ?? null,
                        'transactions' => $clientWalletTransactions ?? collect([]),
                        'currencyLabel' => $walletCurrencyLabel ?? 'تومان'
                    ])
                </div>
            @endif
        </div>
    </div>

    @if(isset($isBookingQueueEnabled) && $isBookingQueueEnabled)
        @livewire('booking.user.booking-waitlist-modal')
    @endif
@endsection

@php
    use Carbon\Carbon;use Illuminate\Pagination\AbstractPaginator;use Modules\Clients\Entities\Client;
    use Modules\Wallet\App\Models\Wallet;
    use Modules\Wallet\App\Services\WalletService;
    use Morilog\Jalali\Jalalian;

    /** @var Client $client */
    /** @var Wallet|null $wallet */
    $wallet = $wallet ?? null;
    if (!$wallet && class_exists(WalletService::class)) {
        try {
            $wallet = app(WalletService::class)->getOrCreateWallet($client);
        } catch (\Exception $e) {
            $wallet = null;
        }
    }

    $perPage = max(5, min(100, (int) request('per_page', 10)));
    if (!isset($transactions) || !($transactions instanceof AbstractPaginator)) {
        $transactions = $wallet
            ? $wallet->transactions()->latest()->paginate($perPage, ['*'], 'wallet_page')->withQueryString()->fragment('wallet')
            : collect([]);
    }

    $balance = $wallet ? (float)$wallet->balance : 0;
    $currencyLabel = 'ریال';

    $totalDeposits = $wallet ? $wallet->transactions()->whereIn('type', ['deposit', 'refund', 'bonus', 'commission'])->sum('amount') : 0;
    $totalWithdrawals = $wallet ? $wallet->transactions()->whereIn('type', ['withdraw', 'payment', 'fee', 'penalty'])->sum('amount') : 0;
    $txCount = $wallet ? $wallet->transactions()->count() : 0;

    $faNum = function($str) {
        if (is_null($str)) return '';
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace(range(0, 9), $persian, (string)$str);
    };

    $toJalali = function ($date) {
        if (!$date) return null;
        try {
            if ($date instanceof Carbon && $date->year < 1900) {
                return new Jalalian($date->year, $date->month, $date->day, $date->hour, $date->minute, $date->second);
            }
            if ($date instanceof Carbon) return Jalalian::fromCarbon($date);
            return Jalalian::fromDateTime($date);
        } catch (\Exception $e) { return null; }
    };

    $walletTypeOptions = [
        '' => 'همه تراکنش‌ها',
        'credit' => 'واریز و افزایش اعتبار (+)',
        'debit' => 'کسر و پرداخت (-)',
    ];
@endphp

<div class="p-3.5 sm:p-5 lg:p-6 space-y-5 sm:space-y-6"
     x-data="{
    walletSearch: '',
    walletTxType: '',
    showClientWalletModal: false,
    clientWalletMode: 'deposit',
    walletAmount: '',
    walletDescription: '',
    isSubmitting: false,
    currentBalance: {{ (float) $balance }},
    modalDragY: 0,
    modalStartY: null,
    modalDragging: false,
    clientQuickChips: [
        { label: '۱۰۰ هزار', value: 100000 },
        { label: '۵۰۰ هزار', value: 500000 },
        { label: '۱ میلیون', value: 1000000 },
        { label: '۵ میلیون', value: 5000000 },
        { label: '۱۰ میلیون', value: 10000000 }
    ],

    init() {
        this.$watch('showClientWalletModal', (val) => {
            document.body.classList.toggle('overflow-hidden', val);
            if (!val) {
                this.modalDragY = 0;
                this.modalStartY = null;
                this.modalDragging = false;
                this.isSubmitting = false;
            }
        });
    },

    get walletAmountNum() {
        const n = parseInt(String(this.walletAmount || '').replace(/\D/g, ''), 10);
        return isNaN(n) ? 0 : n;
    },

    get projectedBalance() {
        return this.clientWalletMode === 'deposit'
            ? this.currentBalance + this.walletAmountNum
            : this.currentBalance - this.walletAmountNum;
    },

    formatFa(num) {
        const absStr = String(Math.round(Math.abs(num))).replace(/\B(?=(\d{3})+(?!\d))/g, ',').replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
        return num < 0 ? ('-' + absStr) : absStr;
    },

    openWalletAction(mode) {
        this.clientWalletMode = mode;
        this.walletAmount = '';
        this.walletDescription = '';
        this.isSubmitting = false;
        this.modalDragY = 0;
        this.modalStartY = null;
        this.modalDragging = false;
        this.showClientWalletModal = true;
    },

    closeWalletModal() {
        this.modalDragging = false;
        this.showClientWalletModal = false;
    },

    onModalTouchStart(e) {
        this.modalStartY = e.touches[0].clientY;
        this.modalDragY = 0;
        this.modalDragging = false;
    },

    onModalTouchMove(e) {
        if (this.modalStartY === null) return;
        const dy = e.touches[0].clientY - this.modalStartY;
        if (dy > 0) {
            this.modalDragging = true;
            this.modalDragY = dy;
        }
    },

    onModalTouchEnd() {
        this.modalDragging = false;
        if (this.modalDragY > 80) {
            this.closeWalletModal();
        } else {
            this.modalDragY = 0;
            this.modalStartY = null;
        }
    },

    addAmount(val) {
        this.walletAmount = String(this.walletAmountNum + val);
    },

    setFullBalance() {
        this.walletAmount = String(Math.max(0, Math.floor(this.currentBalance)));
    },

    submitWalletForm(e) {
        const amt = this.walletAmountNum;
        if (!amt || amt <= 0) {
            e.preventDefault();
            window.toast?.warning('لطفاً مبلغ معتبر وارد نمایید.');
            return;
        }
        if (this.clientWalletMode === 'withdraw' && amt > this.currentBalance) {
            e.preventDefault();
            window.toast?.error('مبلغ درخواستی از موجودی فعلی کیف پول بیشتر است.');
            return;
        }
        this.isSubmitting = true;
        window.toast?.info(this.clientWalletMode === 'deposit' ? 'در حال ثبت واریز به کیف پول...' : 'در حال ثبت کسر موجودی...');
    }
}"
     @wallet_tx_type-changed="walletTxType = ($event.detail === '__all__' ? '' : $event.detail)">

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <x-ui.kpi-card label="موجودی کیف پول" :value="$faNum(number_format($balance))" :unit="$currencyLabel"
                       variant="emerald" class="col-span-2 lg:col-span-1">
            <x-slot:icon>
                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
            </x-slot:icon>
        </x-ui.kpi-card>

        <x-ui.kpi-card label="مجموع شارژ و واریزی‌ها" :value="$faNum(number_format($totalDeposits))"
                       :unit="$currencyLabel" variant="blue">
            <x-slot:icon>
                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                </svg>
            </x-slot:icon>
        </x-ui.kpi-card>

        <x-ui.kpi-card label="مجموع مصرف و برداشتی‌ها" :value="$faNum(number_format($totalWithdrawals))"
                       :unit="$currencyLabel" variant="rose">
            <x-slot:icon>
                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/>
                </svg>
            </x-slot:icon>
        </x-ui.kpi-card>

        <div
            class="col-span-2 lg:col-span-1 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-5 shadow-xs flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-gray-500 dark:text-gray-400 truncate">عملیات سریع کیف پول</span>
                <x-ui.badge variant="secondary" size="xs" class="shrink-0">{{ $faNum($txCount) }} تراکنش</x-ui.badge>
            </div>
            <div class="flex items-center gap-2">
                @can('wallet.deposit')
                    <button type="button" @click="openWalletAction('deposit')"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-2.5 xl:px-3 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs transition-all active:scale-95 cursor-pointer whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                        </svg>
                        <span>شارژ حساب</span>
                    </button>
                @endcan
                @can('wallet.withdraw')
                    <button type="button" @click="openWalletAction('withdraw')"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-2.5 xl:px-3 py-2 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white shadow-xs transition-all active:scale-95 cursor-pointer whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/>
                        </svg>
                        <span>کسر موجودی</span>
                    </button>
                @endcan
            </div>
        </div>
    </div>

    {{-- Unified Filter Bar --}}
    <x-ui.filter-bar id="client-wallet-filter" title="فیلتر تراکنش‌های کیف پول" :show-apply-button="true"
                     search-model="walletSearch" search-placeholder="جستجوی کد پیگیری یا شرح تراکنش...">
        <div class="w-full sm:w-56 md:w-64 shrink-0">
            <x-ui.select
                name="wallet_tx_type"
                :options="$walletTypeOptions"
                value=""
                placeholder="همه تراکنش‌ها"
                :searchable="false"
                :clearable="false"
            />
        </div>
    </x-ui.filter-bar>

    {{-- Transactions Section --}}
    <div
        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
        <div
            class="p-4 sm:p-5 border-b border-gray-100 dark:border-gray-700/50 flex items-center justify-between gap-2 sm:gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <span
                    class="flex items-center justify-center w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shrink-0">
                    <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <h3 class="text-sm font-black text-gray-900 dark:text-white truncate">ریز تراکنش‌های کیف پول</h3>
                </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                <x-ui.filter-trigger target="client-wallet-filter" size="sm"
                                     x-bind:class="(walletSearch || walletTxType) ? 'border-indigo-400 text-indigo-600 bg-indigo-50/70 dark:bg-indigo-950/50 dark:border-indigo-700 dark:text-indigo-400' : ''"/>
                @can('wallet.transactions.view')
                    <a href="{{ route('user.wallet.transactions.index', ['search' => $client->id]) }}"
                       title="مشاهده در بخش تراکنش‌ها"
                       aria-label="مشاهده در بخش تراکنش‌ها"
                       class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto p-0 sm:px-3 sm:py-2 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200/80 dark:border-indigo-800/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 text-xs font-bold transition-colors whitespace-nowrap shrink-0">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                        </svg>
                        <span class="hidden sm:inline">مشاهده در بخش تراکنش‌ها</span>
                    </a>
                @endcan
            </div>
        </div>

        @if($transactions->count() > 0)
            @php
                $preparedWalletTxs = $transactions->map(function ($tx) {
                    $isPositive = in_array($tx->type->value, ['deposit', 'refund', 'commission', 'bonus']);
                    $txKind = $isPositive ? 'credit' : 'debit';
                    $searchStr = strtolower(($tx->uuid ?? '') . ' ' . ($tx->description ?? '') . ' ' . $tx->type->label());
                    return compact('tx', 'isPositive', 'txKind', 'searchStr');
                });
            @endphp
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700/50 text-xs">
                    <thead class="bg-gray-50/80 dark:bg-gray-900/50">
                    <tr>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-right font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap">
                            کد پیگیری
                        </th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-center font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap">
                            نوع تراکنش
                        </th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-right font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap">
                            مبلغ ({{ $currencyLabel }})
                        </th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-right font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap">
                            مانده پس از تراکنش
                        </th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-right font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap">
                            توضیحات
                        </th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-right font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap">
                            تاریخ و زمان
                        </th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-left pl-4 font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap">
                            عملیات
                        </th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                    @foreach($preparedWalletTxs as $row)
                        @php $tx = $row['tx']; @endphp
                        <tr x-show="(!walletSearch || '{{ addslashes($row['searchStr']) }}'.includes(walletSearch.toLowerCase())) && (!walletTxType || '{{ $row['txKind'] }}' === walletTxType)"
                            class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap text-gray-500 dark:text-gray-400 tabular-nums font-bold">{{ $faNum(Str::limit($tx->uuid, 10)) }}</td>
                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap text-center">
                                <x-ui.badge :variant="$row['isPositive'] ? 'emerald' : 'rose'"
                                            size="xs">{{ $tx->type->label() }}</x-ui.badge>
                            </td>
                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap font-bold {{ $row['isPositive'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} tabular-nums">
                                {{ $row['isPositive'] ? '+' : '-' }}{{ $faNum(number_format((float) $tx->amount)) }}
                                <span class="text-[10px] font-normal text-gray-400 mr-0.5">{{ $currencyLabel }}</span>
                            </td>
                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap font-bold text-gray-800 dark:text-gray-200 tabular-nums">
                                {{ $faNum(number_format((float) $tx->balance_after)) }}
                                <span class="text-[10px] font-normal text-gray-400 mr-0.5">{{ $currencyLabel }}</span>
                            </td>
                            <td class="px-3.5 xl:px-4 py-3 text-gray-600 dark:text-gray-300 max-w-xs truncate"
                                title="{{ $tx->description }}">{{ $tx->description ?? '—' }}</td>
                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap text-gray-500 dark:text-gray-400 tabular-nums">{{ $tx->created_at ? $faNum($toJalali($tx->created_at)->format('Y/m/d H:i')) : '—' }}</td>
                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap text-left pl-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <x-ui.copy-button :text="$tx->uuid" size="sm" :iconOnly="true"/>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden p-3 sm:p-4 space-y-3 bg-gray-50/70 dark:bg-gray-900/40">
                @foreach($preparedWalletTxs as $row)
                    @php $tx = $row['tx']; @endphp
                    <div
                        x-show="(!walletSearch || '{{ addslashes($row['searchStr']) }}'.includes(walletSearch.toLowerCase())) && (!walletTxType || '{{ $row['txKind'] }}' === walletTxType)"
                        class="bg-white dark:bg-gray-800 rounded-2xl p-3.5 sm:p-4 border border-gray-200/80 dark:border-gray-700/60 shadow-xs space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <x-ui.badge :variant="$row['isPositive'] ? 'emerald' : 'rose'"
                                            size="xs">{{ $tx->type->label() }}</x-ui.badge>
                                <span
                                    class="text-[11px] font-bold text-gray-500 dark:text-gray-400 tabular-nums">{{ $faNum(Str::limit($tx->uuid, 10)) }}</span>
                            </div>
                            <span
                                class="font-black text-xs {{ $row['isPositive'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} tabular-nums">
                                {{ $row['isPositive'] ? '+' : '-' }}{{ $faNum(number_format((float) $tx->amount)) }} {{ $currencyLabel }}
                            </span>
                        </div>

                        @if($tx->description)
                            <div
                                class="text-xs text-gray-700 dark:text-gray-300 line-clamp-2">{{ $tx->description }}</div>
                        @endif

                        <div
                            class="flex items-center justify-between gap-2 text-[11px] bg-gray-50/80 dark:bg-gray-900/40 rounded-xl p-2.5 border border-gray-100 dark:border-gray-700/40">
                            <div>
                                <span class="text-gray-400">مانده:</span>
                                <span
                                    class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">{{ $faNum(number_format((float) $tx->balance_after)) }} {{ $currencyLabel }}</span>
                            </div>
                            <span
                                class="text-gray-500 dark:text-gray-400 tabular-nums">{{ $tx->created_at ? $faNum($toJalali($tx->created_at)->format('Y/m/d H:i')) : '—' }}</span>
                        </div>

                        <div
                            class="flex items-center justify-end pt-2.5 border-t border-gray-100 dark:border-gray-700/50">
                            <x-ui.copy-button :text="$tx->uuid" size="sm" :iconOnly="true"/>
                        </div>
                    </div>
                @endforeach
            </div>

            <x-ui.pagination :paginator="$transactions" item-label="تراکنش کیف پول" fragment="wallet"/>
        @else
            <div class="p-6">
                <x-ui.empty-state
                    title="تراکنشی ثبت نشده است"
                    description="تاکنون هیچ تراکنش مالی برای کیف پول این کلاینت ثبت نشده است."
                    class="border border-dashed border-gray-200 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30"
                >
                    @can('wallet.deposit')
                        <x-slot:action>
                            <button type="button" @click="openWalletAction('deposit')"
                                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-bold bg-indigo-600 text-white hover:bg-indigo-700 transition cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                </svg>
                                <span>اولین شارژ کیف پول</span>
                            </button>
                        </x-slot:action>
                    @endcan
                </x-ui.empty-state>
            </div>
        @endif
    </div>

    <div x-show="showClientWalletModal"
         x-cloak
         @keydown.escape.window="closeWalletModal()"
         class="fixed inset-0 z-[90] flex items-end sm:items-center justify-center p-0 sm:p-4">

        <div x-show="showClientWalletModal"
             x-transition:enter="transition-opacity ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             :style="modalDragging && modalDragY > 0 ? ('opacity: ' + Math.max(0, 1 - modalDragY / 320)) : ''"
             @click="closeWalletModal()"
             class="fixed inset-0 bg-gray-950/55 backdrop-blur-[2px]"></div>

        <div x-show="showClientWalletModal"
             x-transition:enter="transition-all duration-300 ease-[cubic-bezier(0.32,0.72,0,1)]"
             x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition-all duration-200 ease-[cubic-bezier(0.32,0,0.67,0)]"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
             :style="modalDragging && modalDragY > 0 ? ('transform: translateY(' + modalDragY + 'px); transition: none;') : ''"
             class="relative z-10 w-full sm:max-w-md max-h-[90dvh] flex flex-col rounded-t-3xl sm:rounded-3xl bg-white dark:bg-gray-800 border-t sm:border border-gray-200/90 dark:border-gray-700/60 shadow-2xl pb-[env(safe-area-inset-bottom)] sm:pb-0 will-change-transform overflow-hidden text-gray-900 dark:text-gray-100">

            <div @touchstart="onModalTouchStart($event)"
                 @touchmove="onModalTouchMove($event)"
                 @touchend="onModalTouchEnd()"
                 class="pt-2.5 sm:pt-5 pb-3.5 px-4 sm:px-5 border-b border-gray-100 dark:border-gray-700/60 shrink-0 select-none touch-none sm:touch-auto">
                <div class="sm:hidden w-10 h-1 rounded-full bg-gray-300 dark:bg-gray-600 mx-auto mb-3"></div>
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-2xl border flex items-center justify-center shrink-0"
                             :class="clientWalletMode === 'deposit'
                                 ? 'bg-emerald-50 text-emerald-600 border-emerald-100 dark:bg-emerald-950/60 dark:text-emerald-400 dark:border-emerald-800/50'
                                 : 'bg-rose-50 text-rose-600 border-rose-100 dark:bg-rose-950/60 dark:text-rose-400 dark:border-rose-800/50'">
                            <template x-if="clientWalletMode === 'deposit'">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                </svg>
                            </template>
                            <template x-if="clientWalletMode === 'withdraw'">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4"/>
                                </svg>
                            </template>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate"
                                x-text="clientWalletMode === 'deposit' ? 'شارژ کیف پول کلاینت' : 'کسر موجودی کیف پول کلاینت'"></h3>
                            <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                                مشتری: <strong
                                    class="text-gray-800 dark:text-gray-200">{{ $client->full_name }}</strong>
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="closeWalletModal()" aria-label="بستن"
                            class="w-8 h-8 rounded-xl bg-gray-100 dark:bg-gray-700/60 text-gray-500 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700 flex items-center justify-center transition-colors shrink-0 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            <form
                :action="clientWalletMode === 'deposit' ? '{{ route('user.wallet.deposit') }}' : '{{ route('user.wallet.withdraw') }}'"
                method="POST"
                @submit="submitWalletForm($event)"
                class="flex flex-col flex-1 min-h-0">
                @csrf
                <input type="hidden" name="holder_type" value="client">
                <input type="hidden" name="holder_id" value="{{ $client->id }}">

                <div class="p-4 sm:p-5 overflow-y-auto flex-1 space-y-4">
                    <div
                        class="rounded-2xl bg-gray-50/90 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/60 p-3 flex items-center justify-between gap-3">
                        <div class="space-y-0.5">
                            <span
                                class="block text-[10.5px] font-bold text-gray-400 dark:text-gray-500">موجودی فعلی</span>
                            <x-ui.price :amount="$balance" :currency="$currencyLabel"
                                        free-label="۰ {{ $currencyLabel }}" size="sm"/>
                        </div>

                        <div x-show="walletAmountNum > 0"
                             x-cloak
                             class="text-left space-y-0.5 border-r border-gray-200 dark:border-gray-700/60 pr-3">
                            <span class="block text-[10.5px] font-bold text-gray-400 dark:text-gray-500">مانده پس از عملیات</span>
                            <template x-if="clientWalletMode === 'withdraw' && walletAmountNum > currentBalance">
                                <span class="text-xs font-black text-rose-600 dark:text-rose-400">موجودی ناکافی</span>
                            </template>
                            <template x-if="!(clientWalletMode === 'withdraw' && walletAmountNum > currentBalance)">
                                <div class="inline-flex items-baseline gap-1 text-xs font-black"
                                     :class="clientWalletMode === 'deposit' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'">
                                    <span class="tabular-nums" dir="ltr" x-text="formatFa(projectedBalance)"></span>
                                    <span
                                        class="text-[10px] font-normal text-gray-500 dark:text-gray-400">{{ $currencyLabel }}</span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <x-ui.price-input
                            name="amount"
                            label="مبلغ ({{ $currencyLabel }}) *"
                            :currency="$currencyLabel"
                            placeholder="مثلاً: 500,000"
                            x-model="walletAmount"
                        />

                        <div x-show="clientWalletMode === 'withdraw' && walletAmountNum > currentBalance"
                             x-cloak
                             class="flex items-center gap-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400 pr-1">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.64l-7.5-13a1 1 0 00-1.72 0z"/>
                            </svg>
                            <span>مبلغ درخواستی از موجودی فعلی کیف پول بیشتر است.</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                            <template x-for="chip in clientQuickChips" :key="chip.value">
                                <button type="button"
                                        @click="addAmount(chip.value)"
                                        class="px-2.5 py-1 rounded-xl text-[10.5px] font-bold bg-gray-100 text-gray-700 hover:bg-indigo-50 hover:text-indigo-700 dark:bg-gray-700/60 dark:text-gray-300 dark:hover:bg-indigo-950/60 dark:hover:text-indigo-300 border border-transparent hover:border-indigo-200 dark:hover:border-indigo-800/50 transition cursor-pointer">
                                    <span x-text="'+ ' + chip.label"></span>
                                </button>
                            </template>
                            @if($balance > 0)
                                <button type="button"
                                        x-show="clientWalletMode === 'withdraw'"
                                        @click="setFullBalance()"
                                        class="px-2.5 py-1 rounded-xl text-[10.5px] font-bold bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-300 border border-rose-200/70 dark:border-rose-800/50 transition cursor-pointer">
                                    کل موجودی
                                </button>
                            @endif
                            <button type="button"
                                    x-show="walletAmountNum > 0"
                                    x-cloak
                                    @click="walletAmount = ''"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-[10.5px] font-bold bg-rose-50 text-rose-600 hover:bg-rose-100 hover:text-rose-700 dark:bg-rose-950/40 dark:text-rose-400 dark:hover:bg-rose-900/50 border border-rose-200/80 dark:border-rose-800/60 transition-all active:scale-95 cursor-pointer">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                                <span>پاک کردن</span>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">توضیحات و
                            بابت</label>
                        <input type="text"
                               name="description"
                               x-model="walletDescription"
                               :placeholder="clientWalletMode === 'deposit' ? 'بابت واریز وجه / شارژ حساب...' : 'بابت تسویه یا کسر دستی از اعتبار...'"
                               class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3.5 text-xs text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-hidden transition-all">
                    </div>
                </div>

                <div
                    class="px-4 sm:px-5 py-3.5 border-t border-gray-100 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30 flex items-center justify-end gap-2 shrink-0">
                    <button type="button" @click="closeWalletModal()"
                            class="h-9 sm:h-10 px-4 rounded-xl text-xs font-bold border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                        انصراف
                    </button>
                    <button type="submit"
                            :disabled="isSubmitting || !walletAmountNum || (clientWalletMode === 'withdraw' && walletAmountNum > currentBalance)"
                            class="h-9 sm:h-10 px-5 rounded-xl text-xs font-bold text-white shadow-xs transition-all active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer inline-flex items-center justify-center gap-1.5"
                            :class="clientWalletMode === 'deposit' ? 'bg-emerald-600 hover:bg-emerald-700 shadow-emerald-600/20' : 'bg-rose-600 hover:bg-rose-700 shadow-rose-600/20'">
                        <svg x-show="!isSubmitting" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <svg x-show="isSubmitting" x-cloak class="w-4 h-4 animate-spin shrink-0" fill="none"
                             viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor"
                                  d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span x-text="clientWalletMode === 'deposit' ? 'ثبت و واریز شارژ' : 'ثبت و کسر موجودی'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

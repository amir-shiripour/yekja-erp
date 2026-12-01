@php
    use Modules\DirectAdmin\Entities\DaAccount;

    $perPage = max(5, min(100, (int) request('per_page', 10)));
    $baseAccountsQuery = \Illuminate\Support\Facades\Schema::hasColumn('da_accounts', 'client_id')
        ? DaAccount::where('client_id', $client->id)
        : null;

    $totalAccountsCount     = $baseAccountsQuery ? (clone $baseAccountsQuery)->count() : 0;
    $activeAccountsCount    = $baseAccountsQuery ? (clone $baseAccountsQuery)->where('suspended', false)->count() : 0;
    $suspendedAccountsCount = $baseAccountsQuery ? (clone $baseAccountsQuery)->where('suspended', true)->count() : 0;
    $totalDiskUsage         = $baseAccountsQuery ? (clone $baseAccountsQuery)->sum('disk_usage_bytes') : 0;

    $clientAccounts = $baseAccountsQuery
        ? (clone $baseAccountsQuery)->with('server')->paginate($perPage, ['*'], 'hosting_page')->withQueryString()->fragment('directadmin')
        : collect();

    $faNum = function($str) {
        if (is_null($str)) return '';
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace(range(0, 9), $persian, (string)$str);
    };

    if (!function_exists('formatClientHostingBytes')) {
        function formatClientHostingBytes($bytes, $precision = 1) {
            if ($bytes == -1 || $bytes === 'unlimited' || strtolower((string)$bytes) === 'unlimited') return 'نامحدود';
            if ($bytes <= 0) return '۰ MB';
            $units = ['B', 'KB', 'MB', 'GB', 'TB'];
            $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
            $pow = min($pow, count($units) - 1);
            $val = $bytes / pow(1024, $pow);
            $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
            $formatted = str_replace(range(0, 9), $persian, (string)round($val, $precision));
            return $formatted . ' ' . $units[$pow];
        }
    }

    $hostingStatusOptions = [
        '' => 'همه وضعیت‌ها',
        'active' => 'فعال',
        'suspended' => 'معلق',
    ];
@endphp

<div class="p-3.5 sm:p-5 lg:p-6 space-y-5 sm:space-y-6"
     x-data="{ accountSearch: '', accountStatus: '' }"
     @hosting_status-changed="accountStatus = ($event.detail === '__all__' ? '' : $event.detail)">
    {{-- Header --}}
    <div class="flex flex-row items-center justify-between gap-2 sm:gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/50">
        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
            <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2"/>
                </svg>
            </span>
            <div class="min-w-0">
                <h3 class="text-sm sm:text-lg font-black text-gray-900 dark:text-white flex items-center gap-2 truncate">
                    <span class="truncate">اکانت‌های میزبانی و هاستینگ</span>
                    @if($totalAccountsCount > 0)
                        <x-ui.badge variant="indigo" size="xs">{{ $faNum($totalAccountsCount) }} اکانت</x-ui.badge>
                    @endif
                </h3>
                <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                    مدیریت حساب‌های میزبانی وب، سهمیه دیسک، وضعیت تعلیق و سرورهای متصل
                </p>
            </div>
        </div>

        <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0">
            <x-ui.filter-trigger target="client-hosting-filter" size="sm" x-bind:class="(accountSearch || accountStatus) ? 'border-indigo-400 text-indigo-600 bg-indigo-50/70 dark:bg-indigo-950/50 dark:border-indigo-700 dark:text-indigo-400' : ''" />
            @can('directadmin.accounts.create')
                <a href="{{ route('user.directadmin.accounts.create') }}"
                   title="ایجاد اکانت جدید"
                   aria-label="ایجاد اکانت جدید"
                   class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs shadow-indigo-600/20 transition-all active:scale-95 whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span class="hidden sm:inline">ایجاد اکانت جدید</span>
                </a>
            @endcan
            @can('directadmin.accounts.view')
                <a href="{{ route('user.directadmin.accounts.index') }}"
                   title="مدیریت کل اکانت‌ها"
                   aria-label="مدیریت کل اکانت‌ها"
                   class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto p-0 sm:px-3 sm:py-2 rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                    </svg>
                    <span class="hidden sm:inline">مدیریت کل اکانت‌ها</span>
                </a>
            @endcan
        </div>
    </div>

    @if($totalAccountsCount > 0)
        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4">
            <x-ui.kpi-card label="کل اکانت‌ها" :value="$faNum($totalAccountsCount)" unit="اکانت">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2"/></svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="اکانت‌های فعال" :value="$faNum($activeAccountsCount)" unit="اکانت" variant="emerald">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="فضای مصرفی دیسک" :value="formatClientHostingBytes($totalDiskUsage)" variant="purple" class="col-span-2 sm:col-span-1">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
                </x-slot:icon>
            </x-ui.kpi-card>
        </div>

        {{-- Unified Filter Bar --}}
        <x-ui.filter-bar id="client-hosting-filter" title="فیلتر اکانت‌های هاستینگ" :show-apply-button="true" search-model="accountSearch" search-placeholder="جستجوی نام کاربری، دامنه، پکیج یا سرور...">
            <div class="w-full sm:w-56 md:w-64 shrink-0">
                <x-ui.select
                    name="hosting_status"
                    :options="$hostingStatusOptions"
                    value=""
                    placeholder="همه وضعیت‌ها"
                    :searchable="false"
                    :clearable="false"
                />
            </div>
        </x-ui.filter-bar>

        {{-- Accounts Table & Mobile Cards --}}
        @php
            $preparedAccounts = $clientAccounts->map(function ($acc) {
                $accStatus = $acc->suspended ? 'suspended' : 'active';
                $diskUsed = $acc->disk_usage_bytes;
                $diskLimit = $acc->disk_limit_bytes;
                $diskUnlimited = ($diskLimit == -1 || $diskLimit === 'unlimited' || strtolower((string) $diskLimit) === 'unlimited');
                $diskPercent = (!$diskUnlimited && $diskLimit > 0) ? min(round(($diskUsed / $diskLimit) * 100, 1), 100) : 0;
                $serverName = $acc->server->name ?? '—';
                $searchKey = strtolower($acc->username . ' ' . $acc->domain . ' ' . $acc->package . ' ' . $serverName);

                return compact('acc', 'accStatus', 'diskUsed', 'diskLimit', 'diskUnlimited', 'diskPercent', 'serverName', 'searchKey');
            });
        @endphp
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700/50 text-right text-xs">
                    <thead class="bg-gray-50/80 dark:bg-gray-900/50 font-bold text-gray-500 dark:text-gray-400">
                    <tr>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-right whitespace-nowrap">کاربر و دامنه اصلی</th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-right whitespace-nowrap">سرور میزبانی</th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-center whitespace-nowrap">پکیج</th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-center whitespace-nowrap">مصرف دیسک</th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-center whitespace-nowrap">وضعیت</th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-left pl-4 whitespace-nowrap">عملیات</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                    @foreach($preparedAccounts as $row)
                        @php $acc = $row['acc']; @endphp
                        <tr x-show="(!accountSearch || '{{ addslashes($row['searchKey']) }}'.includes(accountSearch.toLowerCase())) && (!accountStatus || '{{ $row['accStatus'] }}' === accountStatus)"
                            class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-black text-xs shrink-0 border border-indigo-100 dark:border-indigo-800/50 uppercase">
                                        {{ mb_substr($acc->username, 0, 2) }}
                                    </span>
                                    <div class="min-w-0">
                                        <a href="{{ route('user.directadmin.accounts.show', $acc->username) }}"
                                           class="font-bold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 text-xs block"
                                           dir="ltr">
                                            {{ $acc->username }}
                                        </a>
                                        <div class="flex items-center gap-1 mt-0.5" dir="ltr">
                                            <span class="text-[11px] text-gray-500 dark:text-gray-400 truncate">{{ $acc->domain }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap font-bold text-gray-700 dark:text-gray-300">{{ $row['serverName'] }}</td>

                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap text-center">
                                <x-ui.badge variant="secondary" size="xs">{{ $acc->package ?? 'پیش‌فرض' }}</x-ui.badge>
                            </td>

                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap">
                                <div class="flex flex-col gap-1 w-36 xl:w-40 mx-auto">
                                    <div class="flex justify-between text-[11px] font-bold text-gray-600 dark:text-gray-400 tabular-nums">
                                        <span class="text-gray-900 dark:text-gray-200">{{ formatClientHostingBytes($row['diskUsed']) }}</span>
                                        <span>/ {{ $row['diskUnlimited'] ? 'نامحدود' : formatClientHostingBytes($row['diskLimit']) }}</span>
                                    </div>
                                    <x-ui.progress :value="$row['diskUnlimited'] ? 100 : $row['diskPercent']" :max="100" size="sm" :color="$row['diskUnlimited'] ? 'emerald' : ($row['diskPercent'] > 90 ? 'rose' : ($row['diskPercent'] > 70 ? 'amber' : 'emerald'))" :showPercent="false" />
                                </div>
                            </td>

                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap text-center">
                                @if($acc->suspended)
                                    <x-ui.badge variant="rose" :dot="true" size="xs">معلق</x-ui.badge>
                                @else
                                    <x-ui.badge variant="emerald" :dot="true" size="xs">فعال</x-ui.badge>
                                @endif
                            </td>

                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap text-left pl-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <x-ui.copy-button :text="$acc->username" size="sm" :iconOnly="true" />
                                    <x-ui.action-button :href="route('user.directadmin.accounts.show', $acc->username)" variant="indigo" title="مشاهده و مدیریت اکانت">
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

            {{-- Mobile Cards View (Hosting) --}}
            <div class="md:hidden p-3 sm:p-4 space-y-3 bg-gray-50/70 dark:bg-gray-900/40">
                @foreach($preparedAccounts as $row)
                    @php $acc = $row['acc']; @endphp
                    <div x-show="(!accountSearch || '{{ addslashes($row['searchKey']) }}'.includes(accountSearch.toLowerCase())) && (!accountStatus || '{{ $row['accStatus'] }}' === accountStatus)"
                         class="bg-white dark:bg-gray-800 rounded-2xl p-3.5 sm:p-4 border border-gray-200/80 dark:border-gray-700/60 shadow-xs space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('user.directadmin.accounts.show', $acc->username) }}" class="font-bold text-xs text-gray-900 dark:text-white hover:text-indigo-600 block dir-ltr text-right truncate">
                                    {{ $acc->username }}
                                </a>
                                <span class="text-[11px] text-gray-500 dir-ltr text-right block truncate">{{ $acc->domain }}</span>
                            </div>
                            @if($acc->suspended)
                                <x-ui.badge variant="rose" :dot="true" size="xs">معلق</x-ui.badge>
                            @else
                                <x-ui.badge variant="emerald" :dot="true" size="xs">فعال</x-ui.badge>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-[11px] bg-gray-50/80 dark:bg-gray-900/40 rounded-xl p-2.5 border border-gray-100 dark:border-gray-700/40">
                            <div>
                                <span class="text-gray-400 block">سرور:</span>
                                <span class="font-bold text-gray-800 dark:text-gray-200">{{ $row['serverName'] }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block">پکیج:</span>
                                <span class="font-bold text-gray-800 dark:text-gray-200">{{ $acc->package ?? 'پیش‌فرض' }}</span>
                            </div>
                            <div class="col-span-2 space-y-1 pt-0.5">
                                <div class="flex justify-between font-bold text-gray-600 dark:text-gray-400 tabular-nums">
                                    <span>مصرف دیسک: {{ formatClientHostingBytes($row['diskUsed']) }}</span>
                                    <span>از {{ $row['diskUnlimited'] ? 'نامحدود' : formatClientHostingBytes($row['diskLimit']) }}</span>
                                </div>
                                <x-ui.progress :value="$row['diskUnlimited'] ? 100 : $row['diskPercent']" :max="100" size="sm" :color="$row['diskUnlimited'] ? 'emerald' : ($row['diskPercent'] > 90 ? 'rose' : ($row['diskPercent'] > 70 ? 'amber' : 'emerald'))" :showPercent="false" />
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-1.5 pt-2.5 border-t border-gray-100 dark:border-gray-700/50">
                            <x-ui.copy-button :text="$acc->username" size="sm" :iconOnly="true" />
                            <x-ui.action-button :href="route('user.directadmin.accounts.show', $acc->username)" variant="indigo" title="مشاهده و مدیریت اکانت">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </x-ui.action-button>
                        </div>
                    </div>
                @endforeach
            </div>

            <x-ui.pagination :paginator="$clientAccounts" item-label="اکانت میزبانی" fragment="directadmin" />
        </div>
    @else
        <x-ui.empty-state
            title="هیچ اکانت هاستینگی برای این مشتری ثبت نشده است"
            description="جهت اتصال اکانت، از بخش مدیریت اکانت‌ها هاست را به این مشتری متصل کنید."
            class="border border-dashed border-gray-200 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30"
        >
            @can('directadmin.accounts.create')
                <x-slot:action>
                    <a href="{{ route('user.directadmin.accounts.create') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs shadow-indigo-600/20 transition-all active:scale-95">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>ایجاد اکانت جدید</span>
                    </a>
                </x-slot:action>
            @endcan
        </x-ui.empty-state>
    @endif
</div>

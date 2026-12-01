@php
    use Modules\DomainManager\Entities\DomainRecord;
    use Morilog\Jalali\Jalalian;
    use Carbon\Carbon;

    $perPage = max(5, min(100, (int) request('per_page', 10)));
    $baseDomainsQuery = \Illuminate\Support\Facades\Schema::hasColumn('domain_records', 'client_id')
        ? DomainRecord::where('client_id', $client->id)
        : null;

    $totalDomainsCount   = $baseDomainsQuery ? (clone $baseDomainsQuery)->count() : 0;
    $activeDomainsCount  = $baseDomainsQuery ? (clone $baseDomainsQuery)->where('status', 'active')->count() : 0;
    $expiredDomainsCount = $baseDomainsQuery ? (clone $baseDomainsQuery)->where('status', 'expired')->count() : 0;
    $pendingDomainsCount = $baseDomainsQuery ? (clone $baseDomainsQuery)->where('status', 'pending')->count() : 0;

    $clientDomains = $baseDomainsQuery
        ? (clone $baseDomainsQuery)->with('reseller')->paginate($perPage, ['*'], 'domains_page')->withQueryString()->fragment('domains')
        : collect();

    $faNum = function($str) {
        if (is_null($str)) return '';
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace(range(0, 9), $persian, (string)$str);
    };

    $domainStatusOptions = [
        '' => 'همه وضعیت‌ها',
        'active' => 'فعال',
        'expired' => 'منقضی شده',
        'pending' => 'در انتظار',
    ];
@endphp

<div class="p-3.5 sm:p-5 lg:p-6 space-y-5 sm:space-y-6"
     x-data="{ domainSearch: '', domainStatus: '' }"
     @domain_status-changed="domainStatus = ($event.detail === '__all__' ? '' : $event.detail)">
    {{-- Header --}}
    <div class="flex flex-row items-center justify-between gap-2 sm:gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/50">
        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
            <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="2" y1="12" x2="22" y2="12"></line>
                    <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                </svg>
            </span>
            <div class="min-w-0">
                <h3 class="text-sm sm:text-lg font-black text-gray-900 dark:text-white flex items-center gap-2 truncate">
                    <span class="truncate">دامنه‌های ثبت شده مشتری</span>
                    @if($totalDomainsCount > 0)
                        <x-ui.badge variant="indigo" size="xs">{{ $faNum($totalDomainsCount) }} دامنه</x-ui.badge>
                    @endif
                </h3>
                <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                    مدیریت و مشاهده دامنه‌های فعال، وضعیت انقضا، دی‌ان‌اس‌ها و کارگزار متصل
                </p>
            </div>
        </div>

        <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0">
            <x-ui.filter-trigger target="client-domains-filter" size="sm" x-bind:class="(domainSearch || domainStatus) ? 'border-indigo-400 text-indigo-600 bg-indigo-50/70 dark:bg-indigo-950/50 dark:border-indigo-700 dark:text-indigo-400' : ''" />
            @can('domainmanager.domains.register')
                <a href="{{ route('user.domainmanager.search.index') }}"
                   title="ثبت یا انتقال دامنه"
                   aria-label="ثبت یا انتقال دامنه"
                   class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs shadow-indigo-600/20 transition-all active:scale-95 whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span class="hidden sm:inline">ثبت یا انتقال دامنه</span>
                </a>
            @endcan
            @can('domainmanager.view')
                <a href="{{ route('user.domainmanager.domains.index') }}"
                   title="مدیریت کل دامنه‌ها"
                   aria-label="مدیریت کل دامنه‌ها"
                   class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto p-0 sm:px-3 sm:py-2 rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                    </svg>
                    <span class="hidden sm:inline">مدیریت کل دامنه‌ها</span>
                </a>
            @endcan
        </div>
    </div>

    @if($totalDomainsCount > 0)
        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-4">
            <x-ui.kpi-card label="کل دامنه‌ها" :value="$faNum($totalDomainsCount)" unit="دامنه">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line>
                        <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="دامنه‌های فعال" :value="$faNum($activeDomainsCount)" unit="دامنه" variant="emerald">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card
                :label="$expiredDomainsCount > 0 ? 'منقضی شده' : 'در انتظار / غیرفعال'"
                :value="$faNum($expiredDomainsCount > 0 ? $expiredDomainsCount : $pendingDomainsCount)"
                unit="دامنه"
                :variant="$expiredDomainsCount > 0 ? 'rose' : 'amber'"
                class="col-span-2 sm:col-span-1">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </x-slot:icon>
            </x-ui.kpi-card>
        </div>

        {{-- Unified Filter Bar --}}
        <x-ui.filter-bar id="client-domains-filter" title="فیلتر دامنه‌های مشتری" :show-apply-button="true" search-model="domainSearch" search-placeholder="جستجوی نام دامنه یا کارگزار...">
            <div class="w-full sm:w-56 md:w-64 shrink-0">
                <x-ui.select
                    name="domain_status"
                    :options="$domainStatusOptions"
                    value=""
                    placeholder="همه وضعیت‌ها"
                    :searchable="false"
                    :clearable="false"
                />
            </div>
        </x-ui.filter-bar>

        {{-- Domains Table & Mobile Cards --}}
        @php
            $preparedDomains = $clientDomains->map(function ($domain) {
                $st = strtolower($domain->status ?? '');
                $searchKey = strtolower($domain->domain_name) . ' ' . strtolower($domain->reseller->name ?? '');
                $jalaliExpiry = $domain->expiry_date ? Jalalian::fromCarbon($domain->expiry_date) : null;
                $diffDays = $jalaliExpiry ? Carbon::now()->diffInDays($domain->expiry_date, false) : null;

                return compact('domain', 'st', 'searchKey', 'jalaliExpiry', 'diffDays');
            });
        @endphp
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700/50 text-right text-xs">
                    <thead class="bg-gray-50/80 dark:bg-gray-900/50 font-bold text-gray-500 dark:text-gray-400">
                    <tr>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-right whitespace-nowrap">نام دامنه</th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-right whitespace-nowrap">کارگزار متصل</th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-center whitespace-nowrap">تاریخ انقضا</th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-center whitespace-nowrap">وضعیت</th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-left pl-4 whitespace-nowrap">عملیات</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                    @foreach($preparedDomains as $row)
                        @php $domain = $row['domain']; @endphp
                        <tr x-show="(!domainSearch || '{{ addslashes($row['searchKey']) }}'.includes(domainSearch.toLowerCase())) && (!domainStatus || '{{ $row['st'] }}' === domainStatus)"
                            class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 border border-indigo-100 dark:border-indigo-800/50">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line>
                                            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <a href="{{ route('user.domainmanager.domains.show', $domain->domain_name) }}"
                                               class="font-bold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 text-xs"
                                               dir="ltr">
                                                {{ $domain->domain_name }}
                                            </a>
                                        </div>
                                        @if($domain->privacy_protected)
                                            <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">مخفی‌سازی WHOIS فعال</span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap">
                                <span class="font-bold text-gray-700 dark:text-gray-300">{{ $domain->reseller->name ?? '—' }}</span>
                            </td>

                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap text-center">
                                @if($row['jalaliExpiry'])
                                    <span class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">{{ $faNum($row['jalaliExpiry']->format('Y/m/d')) }}</span>
                                    @if($row['diffDays'] < 0)
                                        <span class="block text-[10px] font-bold text-rose-500 mt-0.5">منقضی شده</span>
                                    @elseif($row['diffDays'] <= 30)
                                        <span class="block text-[10px] font-bold text-amber-500 mt-0.5">{{ $faNum($row['diffDays']) }} روز تا انقضا</span>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>

                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap text-center">
                                @if($row['st'] === 'active')
                                    <x-ui.badge variant="emerald" :dot="true" size="xs">فعال</x-ui.badge>
                                @elseif($row['st'] === 'expired')
                                    <x-ui.badge variant="rose" :dot="true" size="xs">منقضی شده</x-ui.badge>
                                @else
                                    <x-ui.badge variant="amber" :dot="true" size="xs">در انتظار</x-ui.badge>
                                @endif
                            </td>

                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap text-left pl-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <x-ui.copy-button :text="$domain->domain_name" size="sm" :iconOnly="true" />
                                    <x-ui.action-button :href="'http://' . $domain->domain_name" target="_blank" rel="noopener" variant="sky" title="مشاهده وب‌سایت">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                        </svg>
                                    </x-ui.action-button>
                                    <x-ui.action-button :href="route('user.domainmanager.domains.show', $domain->domain_name)" variant="indigo" title="مشاهده و مدیریت دامنه">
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

            {{-- Mobile Cards View (Domains) --}}
            <div class="md:hidden p-3 sm:p-4 space-y-3 bg-gray-50/70 dark:bg-gray-900/40">
                @foreach($preparedDomains as $row)
                    @php $domain = $row['domain']; @endphp
                    <div x-show="(!domainSearch || '{{ addslashes($row['searchKey']) }}'.includes(domainSearch.toLowerCase())) && (!domainStatus || '{{ $row['st'] }}' === domainStatus)"
                         class="bg-white dark:bg-gray-800 rounded-2xl p-3.5 sm:p-4 border border-gray-200/80 dark:border-gray-700/60 shadow-xs space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('user.domainmanager.domains.show', $domain->domain_name) }}"
                                   class="font-bold text-xs text-gray-900 dark:text-white hover:text-indigo-600 block dir-ltr text-right truncate">
                                    {{ $domain->domain_name }}
                                </a>
                                @if($domain->privacy_protected)
                                    <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">مخفی‌سازی WHOIS فعال</span>
                                @endif
                            </div>
                            @if($row['st'] === 'active')
                                <x-ui.badge variant="emerald" :dot="true" size="xs">فعال</x-ui.badge>
                            @elseif($row['st'] === 'expired')
                                <x-ui.badge variant="rose" :dot="true" size="xs">منقضی شده</x-ui.badge>
                            @else
                                <x-ui.badge variant="amber" :dot="true" size="xs">در انتظار</x-ui.badge>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-[11px] bg-gray-50/80 dark:bg-gray-900/40 rounded-xl p-2.5 border border-gray-100 dark:border-gray-700/40">
                            <div>
                                <span class="text-gray-400 block">کارگزار:</span>
                                <span class="font-bold text-gray-800 dark:text-gray-200">{{ $domain->reseller->name ?? '—' }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block">تاریخ انقضا:</span>
                                @if($row['jalaliExpiry'])
                                    <span class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">{{ $faNum($row['jalaliExpiry']->format('Y/m/d')) }}</span>
                                    @if($row['diffDays'] < 0)
                                        <span class="block text-[10px] font-bold text-rose-500">منقضی شده</span>
                                    @elseif($row['diffDays'] <= 30)
                                        <span class="block text-[10px] font-bold text-amber-500">{{ $faNum($row['diffDays']) }} روز تا انقضا</span>
                                    @endif
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-1.5 pt-2.5 border-t border-gray-100 dark:border-gray-700/50">
                            <x-ui.copy-button :text="$domain->domain_name" size="sm" :iconOnly="true" />
                            <x-ui.action-button :href="'http://' . $domain->domain_name" target="_blank" rel="noopener" variant="sky" title="مشاهده وب‌سایت">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </x-ui.action-button>
                            <x-ui.action-button :href="route('user.domainmanager.domains.show', $domain->domain_name)" variant="indigo" title="مشاهده و مدیریت دامنه">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </x-ui.action-button>
                        </div>
                    </div>
                @endforeach
            </div>

            <x-ui.pagination :paginator="$clientDomains" item-label="دامنه ثبت‌شده" fragment="domains" />
        </div>
    @else
        <x-ui.empty-state
            title="هیچ دامنه‌ای به این مشتری متصل نشده است"
            description="جهت اتصال دامنه، از صفحه مشخصات دامنه، مشتری مورد نظر را انتخاب و ذخیره کنید."
            class="border border-dashed border-gray-200 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30"
        >
            @can('domainmanager.domains.register')
                <x-slot:action>
                    <a href="{{ route('user.domainmanager.search.index') }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs shadow-indigo-600/20 transition-all active:scale-95">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>ثبت دامنه جدید</span>
                    </a>
                </x-slot:action>
            @endcan
        </x-ui.empty-state>
    @endif
</div>

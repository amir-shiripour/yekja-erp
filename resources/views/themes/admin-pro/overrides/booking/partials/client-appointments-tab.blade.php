@php
    use Illuminate\Pagination\AbstractPaginator;use Illuminate\Support\Collection;use Modules\Booking\Entities\Appointment;
    use Modules\Booking\Entities\BookingSetting;
    use Modules\Clients\Entities\Client;use Morilog\Jalali\Jalalian;

    /** @var Collection|AbstractPaginator|Appointment[] $clientAppointments */
    /** @var Client $client */
    $tz = config('booking.timezones.display_default', 'Asia/Tehran');
    $clientLabel = config('clients.labels.singular', 'مشتری');
    $providerLabel = config('booking.labels.provider', 'ارائه‌دهنده');

    $formatNum = $faNum ?? function ($str) {
        if (is_null($str)) return '';
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace(range(0, 9), $persian, (string) $str);
    };

    $rawDynamicStatuses = !empty($bookingAppointmentStatuses) && is_array($bookingAppointmentStatuses)
        ? $bookingAppointmentStatuses
        : (class_exists(BookingSetting::class) ? (BookingSetting::current()->appointment_statuses ?? []) : []);

    if (empty($rawDynamicStatuses) && class_exists(BookingSetting::class)) {
        $rawDynamicStatuses = BookingSetting::defaultAppointmentStatuses();
    }

    $dynamicStatusMap = [];
    $statusFilterOptions = ['' => 'همه وضعیت‌ها'];
    foreach ($rawDynamicStatuses as $stItem) {
        $stKey = strtoupper(trim((string) ($stItem['id'] ?? '')));
        if ($stKey === '') continue;
        $stName = (string) ($stItem['name'] ?? $stKey);
        $stColor = (string) ($stItem['color'] ?? '#6b7280');
        $dynamicStatusMap[$stKey] = [
            'id' => $stKey,
            'name' => $stName,
            'color' => $stColor,
        ];
        $statusFilterOptions[$stKey] = $stName;
    }

    $stats = $clientAppointmentStats ?? [
        'total' => $clientAppointments instanceof AbstractPaginator ? $clientAppointments->total() : $clientAppointments->count(),
        'confirmed' => $clientAppointments->whereIn('status', [Appointment::STATUS_CONFIRMED])->count(),
        'done' => $clientAppointments->whereIn('status', [Appointment::STATUS_DONE])->count(),
        'pending' => $clientAppointments->whereIn('status', [Appointment::STATUS_PENDING, Appointment::STATUS_PENDING_PAYMENT])->count(),
        'canceled' => $clientAppointments->whereIn('status', [Appointment::STATUS_CANCELED_BY_CLIENT, Appointment::STATUS_CANCELED_BY_ADMIN, Appointment::STATUS_NO_SHOW])->count(),
    ];

    $activeLabOrders = $client->laboratoryOrders ? $client->laboratoryOrders->whereNotIn('status', ['delivered', 'canceled']) : collect([]);
    $readyDeliveryOrders = $activeLabOrders->where('status', 'received');
@endphp

<div class="p-3.5 sm:p-5 lg:p-6 space-y-5 sm:space-y-6"
     x-data="{ appSearch: '', appStatus: '' }"
     @app_status-changed="appStatus = ($event.detail === '__all__' ? '' : $event.detail)">
    {{-- Header --}}
    <div
        class="flex flex-row items-center justify-between gap-2 sm:gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/50">
        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
            <span
                class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </span>
            <div class="min-w-0">
                <h2 class="text-sm sm:text-lg font-black text-gray-900 dark:text-white tracking-tight truncate">
                    سوابق و مدیریت نوبت‌های {{ $clientLabel }}
                </h2>
            </div>
        </div>

        <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0">
            <x-ui.filter-trigger target="client-appointments-filter" size="sm"
                                 x-bind:class="(appSearch || appStatus) ? 'border-indigo-400 text-indigo-600 bg-indigo-50/70 dark:bg-indigo-950/50 dark:border-indigo-700 dark:text-indigo-400' : ''"/>
            @if(isset($isBookingQueueEnabled) && $isBookingQueueEnabled)
                <button type="button"
                        @click="$dispatch('open-waitlist-modal', { clientId: {{ $client->id }} }); window.toast?.info('فرم افزودن به صف انتظار باز شد.');"
                        title="افزودن به صف انتظار"
                        aria-label="افزودن به صف انتظار"
                        class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto p-0 sm:px-3 sm:py-2 rounded-xl bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 dark:hover:bg-amber-900/50 text-amber-700 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/60 text-xs font-bold transition-colors whitespace-nowrap cursor-pointer">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="hidden sm:inline">افزودن به صف انتظار</span>
                </button>
            @endif

            <a href="{{ route('user.booking.appointments.index', ['q' => $client->id]) }}"
               title="لیست جامع نوبت‌ها"
               aria-label="لیست جامع نوبت‌ها"
               class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto p-0 sm:px-3 sm:py-2 rounded-xl bg-gray-50 dark:bg-gray-900/50 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-gray-700 text-xs font-bold transition-colors whitespace-nowrap">
                <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                     stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
                <span class="hidden sm:inline">لیست جامع نوبت‌ها</span>
            </a>

            <a href="{{ route('user.booking.schedule.index', ['client_id' => $client->id]) }}"
               title="ثبت نوبت در تقویم"
               aria-label="ثبت نوبت در تقویم"
               class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs shadow-indigo-600/20 transition-all active:scale-95 whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span class="hidden sm:inline">ثبت نوبت در تقویم</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3 sm:gap-3.5">
        <x-ui.kpi-card label="کل نوبت‌ها" :value="$formatNum($stats['total'] ?? 0)" unit="مورد">
            <x-slot:icon>
                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </x-slot:icon>
        </x-ui.kpi-card>

        <x-ui.kpi-card label="تایید شده / فعال" :value="$formatNum($stats['confirmed'] ?? 0)" variant="emerald">
            <x-slot:icon>
                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </x-slot:icon>
        </x-ui.kpi-card>

        <x-ui.kpi-card label="انجام شده" :value="$formatNum($stats['done'] ?? 0)" variant="blue">
            <x-slot:icon>
                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
            </x-slot:icon>
        </x-ui.kpi-card>

        <x-ui.kpi-card label="در انتظار تایید/پرداخت" :value="$formatNum($stats['pending'] ?? 0)" variant="amber">
            <x-slot:icon>
                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </x-slot:icon>
        </x-ui.kpi-card>

        <x-ui.kpi-card label="لغو شده / عدم حضور" :value="$formatNum($stats['canceled'] ?? 0)" variant="rose"
                       class="col-span-2 sm:col-span-1">
            <x-slot:icon>
                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </x-slot:icon>
        </x-ui.kpi-card>
    </div>

    @if($readyDeliveryOrders->isNotEmpty())
        <x-ui.alert variant="success" title="پروتز لابراتوار آماده تحویل است!">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 mt-1">
                <span>
                    سفارش(های) {{ $formatNum($readyDeliveryOrders->pluck('order_number')->implode('، ')) }} از لابراتوار تحویل مطب شده و آماده رزرو نوبت تست یا تحویل به {{ $clientLabel }} است.
                </span>
                <a href="{{ route('user.booking.schedule.index', ['client_id' => $client->id]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs shrink-0 transition-colors w-fit">
                    <span>رزرو نوبت در تقویم</span>
                </a>
            </div>
        </x-ui.alert>
    @elseif($activeLabOrders->isNotEmpty())
        <x-ui.alert variant="info" title="هماهنگی لابراتوار">
            <div class="flex items-center justify-between gap-3">
                <span>{{ $clientLabel }} دارای <strong>{{ $formatNum($activeLabOrders->count()) }} سفارش فعال در لابراتوار</strong> می‌باشد.</span>
                <button type="button" @click="setTab('laboratory')"
                        class="text-indigo-600 dark:text-indigo-400 font-bold hover:underline cursor-pointer shrink-0">
                    مشاهده سفارشات لابراتوار ←
                </button>
            </div>
        </x-ui.alert>
    @endif

    <x-ui.filter-bar id="client-appointments-filter" title="فیلتر نوبت‌های مشتری" :show-apply-button="true"
                     search-model="appSearch" search-placeholder="جستجوی سرویس، ارائه‌دهنده یا توضیحات...">
        <div class="w-full sm:w-56 md:w-64 shrink-0">
            <x-ui.select
                name="app_status"
                :options="$statusFilterOptions"
                value=""
                placeholder="همه وضعیت‌ها"
                :searchable="false"
                :clearable="false"
            />
        </div>
    </x-ui.filter-bar>

    @if($clientAppointments->isNotEmpty())
        <div
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full whitespace-nowrap text-xs text-right">
                    <thead class="bg-gray-50/80 dark:bg-gray-900/50 border-b border-gray-100 dark:border-gray-700/50">
                    <tr>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400"># شناسه
                        </th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400">سرویس
                            نوبت
                        </th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400">{{ $providerLabel }}</th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400">تاریخ
                            نوبت
                        </th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400">ساعت و
                            مدت
                        </th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400">وضعیت
                        </th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400">یادداشت /
                            توضیحات
                        </th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] font-bold text-gray-500 dark:text-gray-400 text-left pl-4">
                            عملیات
                        </th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                    @foreach($clientAppointments as $a)
                        @php
                            $startLocal = $a->start_at_utc ? $a->start_at_utc->copy()->timezone($tz) : null;
                            $endLocal = $a->end_at_utc ? $a->end_at_utc->copy()->timezone($tz) : null;

                            $dateJalali = $startLocal ? $formatNum(Jalalian::fromDateTime($startLocal)->format('Y/m/d')) : '-';
                            $dayName = $startLocal ? Jalalian::fromDateTime($startLocal)->format('%A') : '';
                            $startTime = $startLocal ? $formatNum($startLocal->format('H:i')) : '-';
                            $endTime = $endLocal ? $formatNum($endLocal->format('H:i')) : '-';
                            $durationMinutes = ($startLocal && $endLocal) ? $startLocal->diffInMinutes($endLocal) : null;

                            $normStatus = strtoupper(trim((string) $a->status));
                            $dynMeta = $dynamicStatusMap[$normStatus] ?? null;
                            $stLabel = $dynMeta['name'] ?? $a->status_label ?? ($a->status ?: 'نامشخص');
                            $stColor = $dynMeta['color'] ?? '#6b7280';

                            $searchStr = strtolower(($a->id) . ' ' . (optional($a->service)->name ?? '') . ' ' . (optional($a->provider)->name ?? '') . ' ' . $stLabel . ' ' . ($a->notes ?? '') . ' ' . ($a->cancel_reason ?? ''));
                        @endphp

                        <tr x-show="(!appSearch || '{{ addslashes($searchStr) }}'.includes(appSearch.toLowerCase())) && (!appStatus || '{{ $normStatus }}' === appStatus)"
                            class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-3.5 xl:px-4 py-3 text-gray-500 dark:text-gray-400 font-bold tabular-nums">
                                #{{ $formatNum($a->id) }}</td>
                            <td class="px-3.5 xl:px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full shrink-0"
                                          style="background-color: {{ $stColor }};"></span>
                                    <span
                                        class="font-bold text-gray-900 dark:text-white">{{ optional($a->service)->name ?: 'سرویس عمومی' }}</span>
                                </div>
                            </td>
                            <td class="px-3.5 xl:px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="w-6 h-6 rounded-full bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-[10px] font-black shrink-0">
                                        {{ mb_substr(optional($a->provider)->name ?: 'پ', 0, 1) }}
                                    </span>
                                    <span
                                        class="text-gray-700 dark:text-gray-300 font-medium">{{ optional($a->provider)->name ?: 'بدون تخصیص' }}</span>
                                </div>
                            </td>
                            <td class="px-3.5 xl:px-4 py-3">
                                <div class="flex flex-col">
                                    <span
                                        class="font-bold text-gray-900 dark:text-white tabular-nums">{{ $dateJalali }}</span>
                                    @if($dayName)
                                        <span class="text-[10px] text-gray-400">{{ $dayName }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3.5 xl:px-4 py-3">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">{{ $startTime }} تا {{ $endTime }}</span>
                                    @if($durationMinutes)
                                        <span
                                            class="text-[10px] text-gray-400">{{ $formatNum($durationMinutes) }} دقیقه</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3.5 xl:px-4 py-3">
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-xl text-[11px] font-bold border whitespace-nowrap"
                                    style="background-color: {{ $stColor }}15; color: {{ $stColor }}; border-color: {{ $stColor }}35;">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0"
                                          style="background-color: {{ $stColor }};"></span>
                                    <span>{{ $stLabel }}</span>
                                </span>
                            </td>
                            <td class="px-3.5 xl:px-4 py-3 max-w-[180px] truncate text-gray-500 dark:text-gray-400">
                                @if($a->cancel_reason)
                                    <span class="text-rose-600 dark:text-rose-400 text-[11px]"
                                          title="{{ $a->cancel_reason }}">علت لغو: {{ Str::limit($a->cancel_reason, 25) }}</span>
                                @elseif($a->notes)
                                    <span title="{{ $a->notes }}"
                                          class="text-[11px]">{{ Str::limit($a->notes, 30) }}</span>
                                @else
                                    <span class="text-gray-300 dark:text-gray-600">—</span>
                                @endif
                            </td>
                            <td class="px-3.5 xl:px-4 py-3 text-left pl-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <x-ui.action-button :href="route('user.booking.appointments.show', $a->id)"
                                                        variant="indigo" title="مشاهده جزئیات کامل نوبت">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </x-ui.action-button>
                                    <x-ui.action-button :href="route('user.booking.appointments.edit', $a->id)"
                                                        variant="amber" title="ویرایش نوبت">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </x-ui.action-button>
                                    @if($startLocal)
                                        <x-ui.action-button :href="route('user.booking.schedule.index')"
                                                            variant="emerald" title="مشاهده در تقویم کاری">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                        </x-ui.action-button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Cards --}}
            <div class="md:hidden p-3 sm:p-4 space-y-3 bg-gray-50/70 dark:bg-gray-900/40">
                @foreach($clientAppointments as $a)
                    @php
                        $startLocal = $a->start_at_utc ? $a->start_at_utc->copy()->timezone($tz) : null;
                        $endLocal = $a->end_at_utc ? $a->end_at_utc->copy()->timezone($tz) : null;
                        $dateJalali = $startLocal ? $formatNum(Jalalian::fromDateTime($startLocal)->format('Y/m/d')) : '-';
                        $startTime = $startLocal ? $formatNum($startLocal->format('H:i')) : '-';
                        $endTime = $endLocal ? $formatNum($endLocal->format('H:i')) : '-';
                        $normStatus = strtoupper(trim((string) $a->status));
                        $dynMeta = $dynamicStatusMap[$normStatus] ?? null;
                        $stLabel = $dynMeta['name'] ?? $a->status_label ?? ($a->status ?: 'نامشخص');
                        $stColor = $dynMeta['color'] ?? '#6b7280';
                        $searchStr = strtolower(($a->id) . ' ' . (optional($a->service)->name ?? '') . ' ' . (optional($a->provider)->name ?? '') . ' ' . $stLabel);
                    @endphp
                    <div
                        x-show="(!appSearch || '{{ addslashes($searchStr) }}'.includes(appSearch.toLowerCase())) && (!appStatus || '{{ $normStatus }}' === appStatus)"
                        class="bg-white dark:bg-gray-800 rounded-2xl p-3.5 sm:p-4 border border-gray-200/80 dark:border-gray-700/60 shadow-xs space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span
                                    class="text-xs font-black text-gray-900 dark:text-white block truncate">{{ optional($a->service)->name ?: 'سرویس عمومی' }}</span>
                                <span class="text-[11px] text-gray-500 dark:text-gray-400">{{ optional($a->provider)->name ?: 'بدون تخصیص' }} • #{{ $formatNum($a->id) }}</span>
                            </div>
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-xl text-[11px] font-bold border shrink-0"
                                style="background-color: {{ $stColor }}15; color: {{ $stColor }}; border-color: {{ $stColor }}35;">
                                <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $stColor }};"></span>
                                <span>{{ $stLabel }}</span>
                            </span>
                        </div>
                        <div
                            class="grid grid-cols-2 gap-2 text-[11px] bg-gray-50/80 dark:bg-gray-900/40 rounded-xl p-2.5 border border-gray-100 dark:border-gray-700/40">
                            <div>
                                <span class="text-gray-400 block">تاریخ نوبت:</span>
                                <span
                                    class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">{{ $dateJalali }}</span>
                            </div>
                            <div>
                                <span class="text-gray-400 block">بازه زمانی:</span>
                                <span class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">{{ $startTime }} تا {{ $endTime }}</span>
                            </div>
                        </div>
                        <div
                            class="flex items-center justify-end gap-1.5 pt-2.5 border-t border-gray-100 dark:border-gray-700/50">
                            <x-ui.action-button :href="route('user.booking.appointments.show', $a->id)" variant="indigo"
                                                title="مشاهده">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </x-ui.action-button>
                            <x-ui.action-button :href="route('user.booking.appointments.edit', $a->id)" variant="amber"
                                                title="ویرایش">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </x-ui.action-button>
                        </div>
                    </div>
                @endforeach
            </div>

            <x-ui.pagination :paginator="$clientAppointments" item-label="نوبت ثبت‌شده" fragment="appointments"/>
        </div>
    @else
        <x-ui.empty-state
            title="هنوز هیچ نوبتی برای این {{ $clientLabel }} ثبت نشده است"
            description="می‌توانید به راحتی از طریق تقویم کاری یا صف انتظار، اولین نوبت را برای این مراجع ثبت نمایید."
            class="border border-dashed border-gray-200 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30"
        >
            <x-slot:action>
                <div class="flex flex-wrap items-center justify-center gap-2.5">
                    <a href="{{ route('user.booking.schedule.index', ['client_id' => $client->id]) }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs shadow-indigo-600/20 transition-all active:scale-95">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>ثبت نوبت در تقویم</span>
                    </a>
                    @if(isset($isBookingQueueEnabled) && $isBookingQueueEnabled)
                        <button type="button"
                                @click="$dispatch('open-waitlist-modal', { clientId: {{ $client->id }} })"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 text-amber-700 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/60 text-xs font-bold transition-colors cursor-pointer">
                            <span>افزودن به صف انتظار</span>
                        </button>
                    @endif
                </div>
            </x-slot:action>
        </x-ui.empty-state>
    @endif
</div>

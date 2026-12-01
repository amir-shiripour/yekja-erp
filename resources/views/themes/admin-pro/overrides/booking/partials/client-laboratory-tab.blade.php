@php
    /** @var \Illuminate\Support\Collection|\Illuminate\Pagination\AbstractPaginator|\Modules\Booking\Entities\BookingLaboratoryOrder[] $clientLabOrders */
    /** @var \Modules\Clients\Entities\Client $client */
    use Morilog\Jalali\Jalalian;

    $formatNum = $faNum ?? function ($str) {
        if (is_null($str)) return '';
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace(range(0, 9), $persian, (string) $str);
    };

    $labStats = $clientLabStats ?? [
        'total' => $clientLabOrders instanceof \Illuminate\Pagination\AbstractPaginator ? $clientLabOrders->total() : $clientLabOrders->count(),
        'in_progress' => $clientLabOrders->whereIn('status', ['registered', 'sent_to_lab', 'in_progress', 'returned_to_lab', 'overdue'])->count(),
        'received' => $clientLabOrders->where('status', 'received')->count(),
        'delivered' => $clientLabOrders->where('status', 'delivered')->count(),
    ];

    $statusBadges = [
        'draft' => ['label' => 'پیش‌نویس', 'variant' => 'secondary'],
        'registered' => ['label' => 'ثبت شده', 'variant' => 'sky'],
        'sent_to_lab' => ['label' => 'ارسال به لابراتوار', 'variant' => 'amber'],
        'in_progress' => ['label' => 'در حال ساخت', 'variant' => 'indigo'],
        'overdue' => ['label' => 'دارای تاخیر', 'variant' => 'rose'],
        'received' => ['label' => 'دریافت شده از لابراتوار', 'variant' => 'emerald'],
        'delivered' => ['label' => 'تحویل به بیمار', 'variant' => 'emerald'],
        'returned_to_lab' => ['label' => 'مرجوع به لابراتوار', 'variant' => 'rose'],
        'canceled' => ['label' => 'لغو شده', 'variant' => 'secondary'],
    ];

    $labStatusFilterOptions = ['' => 'همه وضعیت‌ها'];
    foreach ($statusBadges as $sKey => $sMeta) {
        $labStatusFilterOptions[$sKey] = $sMeta['label'];
    }

    $overdueCount = $clientLabOrders->filter(fn ($o) => method_exists($o, 'isOverdue') ? $o->isOverdue() : ($o->status === 'overdue'))->count();
@endphp

<div class="p-3.5 sm:p-5 lg:p-6 space-y-5 sm:space-y-6"
     x-data="{ labSearch: '', labStatus: '' }"
     @lab_status-changed="labStatus = ($event.detail === '__all__' ? '' : $event.detail)">
    {{-- Header --}}
    <div class="flex flex-row items-center justify-between gap-2 sm:gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/50">
        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
            <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                </svg>
            </span>
            <div class="min-w-0">
                <h3 class="text-sm sm:text-lg font-black text-gray-900 dark:text-white flex items-center gap-2 truncate">
                    <span class="truncate">سفارشات و پروتزهای لابراتوار</span>
                    @if(($labStats['total'] ?? 0) > 0)
                        <x-ui.badge variant="indigo" size="xs">{{ $formatNum($labStats['total']) }} سفارش</x-ui.badge>
                    @endif
                </h3>
                <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                    مدیریت مراحل ساخت، تاریخ‌های تحویل و پیگیری هماهنگی لابراتوار این پرونده
                </p>
            </div>
        </div>

        <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0">
            <x-ui.filter-trigger target="client-lab-filter" size="sm" x-bind:class="(labSearch || labStatus) ? 'border-indigo-400 text-indigo-600 bg-indigo-50/70 dark:bg-indigo-950/50 dark:border-indigo-700 dark:text-indigo-400' : ''" />
            <a href="{{ route('user.booking.laboratory.daily-board') }}"
               title="کارتابل پیگیری روزانه"
               aria-label="کارتابل پیگیری روزانه"
               class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto p-0 sm:px-3 sm:py-2 text-xs font-bold text-gray-700 dark:text-gray-200 bg-gray-50 dark:bg-gray-900/50 hover:bg-gray-100 dark:hover:bg-gray-700 border border-gray-200 dark:border-gray-700 rounded-xl transition-colors whitespace-nowrap">
                <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <span class="hidden sm:inline">کارتابل پیگیری روزانه</span>
            </a>

            <a href="{{ route('user.booking.laboratory.index', ['client_id' => $client->id, 'action' => 'create']) }}"
               title="سفارش جدید"
               aria-label="سفارش جدید"
               class="inline-flex items-center justify-center gap-1.5 w-8 h-8 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs shadow-indigo-600/20 transition-all active:scale-95 whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <span class="hidden sm:inline">سفارش جدید</span>
            </a>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <x-ui.kpi-card label="کل سفارشات" :value="$formatNum($labStats['total'] ?? 0)" unit="سفارش">
            <x-slot:icon>
                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
            </x-slot:icon>
        </x-ui.kpi-card>

        <x-ui.kpi-card label="در حال ساخت و پیگیری" :value="$formatNum($labStats['in_progress'] ?? 0)" unit="سفارش" variant="indigo">
            <x-slot:icon>
                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </x-slot:icon>
        </x-ui.kpi-card>

        <x-ui.kpi-card label="دریافت شده (آماده تحویل)" :value="$formatNum($labStats['received'] ?? 0)" unit="سفارش" variant="emerald">
            <x-slot:icon>
                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </x-slot:icon>
        </x-ui.kpi-card>

        <x-ui.kpi-card label="تحویل شده به بیمار" :value="$formatNum($labStats['delivered'] ?? 0)" unit="سفارش" variant="teal">
            <x-slot:icon>
                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </x-slot:icon>
        </x-ui.kpi-card>
    </div>

    {{-- Alerts --}}
    @if($overdueCount > 0)
        <x-ui.alert variant="warning" title="هشدار تاخیر لابراتوار">
            <span>{{ $formatNum($overdueCount) }} سفارش لابراتوار از موعد تحویل مورد انتظار عبور کرده و نیازمند پیگیری فوری است.</span>
        </x-ui.alert>
    @endif

    {{-- Unified Filter Bar --}}
    <x-ui.filter-bar id="client-lab-filter" title="فیلتر سفارشات لابراتوار" :show-apply-button="true" search-model="labSearch" search-placeholder="جستجوی شماره سفارش، نوع پروتز، پزشک یا نام لابراتوار...">
        <div class="w-full sm:w-56 md:w-64 shrink-0">
            <x-ui.select
                name="lab_status"
                :options="$labStatusFilterOptions"
                value=""
                placeholder="همه وضعیت‌ها"
                :searchable="false"
                :clearable="false"
            />
        </div>
    </x-ui.filter-bar>

    {{-- Orders Table Card (Matching All Other Tabs) --}}
    @if($clientLabOrders->isNotEmpty())
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700/50 text-right text-xs">
                    <thead class="bg-gray-50/80 dark:bg-gray-900/50 font-bold text-gray-500 dark:text-gray-400">
                    <tr>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-right whitespace-nowrap">شماره سفارش و پروتز</th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-right whitespace-nowrap">پزشک و لابراتوار</th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-center whitespace-nowrap">دندان‌ها</th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-center whitespace-nowrap">ارسال / موعد تحویل</th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-center whitespace-nowrap">پیشرفت مراحل</th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-center whitespace-nowrap">وضعیت</th>
                        <th class="px-3.5 xl:px-4 py-3 text-[11px] text-left pl-4 whitespace-nowrap">عملیات</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                    @foreach($clientLabOrders as $order)
                        @php
                            $badge = $statusBadges[$order->status] ?? ['label' => $order->status, 'variant' => 'secondary'];
                            $stages = $order->stages ?? collect([]);
                            $completedStagesCount = $stages->where('is_completed', true)->count();
                            $totalStagesCount = $stages->count();
                            $progressPercent = $totalStagesCount > 0 ? round(($completedStagesCount / $totalStagesCount) * 100) : (($order->status === 'received' || $order->status === 'delivered') ? 100 : 0);
                            $expectedCarbon = $order->expected_delivery_at ?? $order->expected_delivery_date ?? null;
                            $sentCarbon = $order->sent_at ?? $order->order_date ?? null;
                            $expectedDate = $expectedCarbon ? Jalalian::fromDateTime($expectedCarbon)->format('Y/m/d') : 'تعیین نشده';
                            $sentDate = $sentCarbon ? Jalalian::fromDateTime($sentCarbon)->format('Y/m/d') : 'تعیین نشده';
                            $typeName = $order->category_label ?? optional($order->prosthesisType)->name ?? 'پروتز';
                            $labName = $order->lab_partner_name ?? optional($order->laboratory)->name ?? 'ثبت نشده';
                            $doctorName = $order->doctor->name ?? 'ثبت نشده';
                            $teethVal = $order->teeth_numbers ?? $order->tooth_numbers ?? null;
                            $teethText = $teethVal ? (is_array($teethVal) ? implode('، ', $teethVal) : $teethVal) : null;
                            $searchStr = strtolower($order->order_number . ' ' . $typeName . ' ' . $labName . ' ' . $doctorName . ' ' . ($teethText ?? ''));
                        @endphp
                        <tr x-show="(!labSearch || '{{ addslashes($searchStr) }}'.includes(labSearch.toLowerCase())) && (!labStatus || '{{ $order->status }}' === labStatus)"
                            class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-black text-xs shrink-0 border border-indigo-100 dark:border-indigo-800/50">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <a href="{{ route('user.booking.laboratory.daily-board', ['search' => $order->order_number]) }}"
                                           class="font-black text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 tabular-nums block">
                                            {{ $formatNum($order->order_number) }}
                                        </a>
                                        <span class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400">{{ $typeName }}</span>
                                    </div>
                                </div>
                            </td>

                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap">
                                <div class="font-bold text-gray-800 dark:text-gray-200">{{ $doctorName }}</div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">{{ $labName }}</div>
                            </td>

                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap text-center">
                                @if($teethText)
                                    <x-ui.badge variant="indigo" size="xs">{{ $formatNum($teethText) }}</x-ui.badge>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>

                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap text-center">
                                <div class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">{{ $formatNum($sentDate) }}</div>
                                <div class="text-[10px] text-gray-500 dark:text-gray-400 mt-0.5 tabular-nums">تحویل: {{ $formatNum($expectedDate) }}</div>
                            </td>

                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap">
                                @if($totalStagesCount > 0)
                                    <div class="flex flex-col gap-1 w-32 xl:w-36 mx-auto">
                                        <div class="flex justify-between text-[10px] font-bold text-gray-600 dark:text-gray-400 tabular-nums">
                                            <span>{{ $formatNum($completedStagesCount) }} از {{ $formatNum($totalStagesCount) }}</span>
                                            <span class="text-indigo-600 dark:text-indigo-400 font-black">{{ $formatNum($progressPercent) }}٪</span>
                                        </div>
                                        <x-ui.progress :value="$progressPercent" :max="100" size="sm" color="indigo" :showPercent="false" />
                                    </div>
                                @else
                                    <span class="text-center block text-gray-400">—</span>
                                @endif
                            </td>

                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap text-center">
                                <x-ui.badge :variant="$badge['variant']" :dot="true" size="xs">{{ $badge['label'] }}</x-ui.badge>
                            </td>

                            <td class="px-3.5 xl:px-4 py-3 whitespace-nowrap text-left pl-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <x-ui.copy-button :text="$order->order_number" size="sm" :iconOnly="true" />
                                    @if($order->status === 'received')
                                        <x-ui.action-button
                                            :href="route('user.booking.appointments.create', [
                                                'client_id' => $client->id,
                                                'doctor_id' => $order->doctor_id,
                                                'notes' => 'تحویل پروتز سفارش ' . $order->order_number . ' (' . $typeName . ')'
                                            ])"
                                            variant="emerald"
                                            title="رزرو نوبت تحویل">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                        </x-ui.action-button>
                                    @endif
                                    <x-ui.action-button :href="route('user.booking.laboratory.daily-board', ['search' => $order->order_number])" variant="indigo" title="مشاهده در کارتابل لابراتوار">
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

            {{-- Mobile Cards --}}
            <div class="md:hidden p-3 sm:p-4 space-y-3 bg-gray-50/70 dark:bg-gray-900/40">
                @foreach($clientLabOrders as $order)
                    @php
                        $badge = $statusBadges[$order->status] ?? ['label' => $order->status, 'variant' => 'secondary'];
                        $stages = $order->stages ?? collect([]);
                        $completedStagesCount = $stages->where('is_completed', true)->count();
                        $totalStagesCount = $stages->count();
                        $progressPercent = $totalStagesCount > 0 ? round(($completedStagesCount / $totalStagesCount) * 100) : (($order->status === 'received' || $order->status === 'delivered') ? 100 : 0);
                        $expectedCarbon = $order->expected_delivery_at ?? $order->expected_delivery_date ?? null;
                        $expectedDate = $expectedCarbon ? Jalalian::fromDateTime($expectedCarbon)->format('Y/m/d') : 'تعیین نشده';
                        $typeName = $order->category_label ?? optional($order->prosthesisType)->name ?? 'پروتز';
                        $labName = $order->lab_partner_name ?? optional($order->laboratory)->name ?? 'ثبت نشده';
                        $searchStr = strtolower($order->order_number . ' ' . $typeName . ' ' . $labName);
                    @endphp
                    <div x-show="(!labSearch || '{{ addslashes($searchStr) }}'.includes(labSearch.toLowerCase())) && (!labStatus || '{{ $order->status }}' === labStatus)"
                         class="bg-white dark:bg-gray-800 rounded-2xl p-3.5 sm:p-4 border border-gray-200/80 dark:border-gray-700/60 shadow-xs space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-xs font-black text-gray-900 dark:text-white block tabular-nums">{{ $formatNum($order->order_number) }}</span>
                                <span class="text-[11px] text-gray-500 dark:text-gray-400">{{ $typeName }} • {{ $labName }}</span>
                            </div>
                            <x-ui.badge :variant="$badge['variant']" :dot="true" size="xs">{{ $badge['label'] }}</x-ui.badge>
                        </div>
                        <div class="bg-gray-50/80 dark:bg-gray-900/40 rounded-xl p-2.5 border border-gray-100 dark:border-gray-700/40 space-y-2 text-[11px]">
                            @if($totalStagesCount > 0)
                                <x-ui.progress :value="$progressPercent" :max="100" size="sm" color="indigo" :showPercent="true" />
                            @endif
                            <div class="flex items-center justify-between text-gray-500 dark:text-gray-400">
                                <span>موعد تحویل:</span>
                                <strong class="text-gray-800 dark:text-gray-200 tabular-nums">{{ $formatNum($expectedDate) }}</strong>
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-1.5 pt-2.5 border-t border-gray-100 dark:border-gray-700/50">
                            <x-ui.copy-button :text="$order->order_number" size="sm" :iconOnly="true" />
                            @if($order->status === 'received')
                                <x-ui.action-button :href="route('user.booking.appointments.create', ['client_id' => $client->id, 'doctor_id' => $order->doctor_id, 'notes' => 'تحویل پروتز سفارش ' . $order->order_number])" variant="emerald" title="رزرو نوبت تحویل">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                </x-ui.action-button>
                            @endif
                            <x-ui.action-button :href="route('user.booking.laboratory.daily-board', ['search' => $order->order_number])" variant="indigo" title="مشاهده جزئیات">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </x-ui.action-button>
                        </div>
                    </div>
                @endforeach
            </div>

            <x-ui.pagination :paginator="$clientLabOrders" item-label="سفارش لابراتوار" fragment="laboratory" />
        </div>
    @else
        <x-ui.empty-state
            title="هیچ سفارش لابراتواری برای این پرونده یافت نشد"
            description="برای ثبت روکش، بریج، ایمپلنت یا پروتزهای متحرک این بیمار می‌توانید از دکمه زیر اقدام کنید."
            class="border border-dashed border-gray-200 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30"
        >
            <x-slot:action>
                <a href="{{ route('user.booking.laboratory.index', ['client_id' => $client->id, 'action' => 'create']) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2.5 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs shadow-indigo-600/20 transition-all active:scale-95">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>ثبت اولین سفارش لابراتوار</span>
                </a>
            </x-slot:action>
        </x-ui.empty-state>
    @endif
</div>

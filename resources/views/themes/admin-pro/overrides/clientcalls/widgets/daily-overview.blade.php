@php
    use Modules\ClientCalls\Entities\ClientCall;
    use Illuminate\Support\Facades\DB;

    $user = auth()->user();
    $today = now()->toDateString();

    $hasGlobalView = $user->hasRole('super-admin') || $user->can('client-calls.view.all');
    $widgetTitle = $hasGlobalView
        ? 'گزارش تماس‌های امروز ' . config('clients.labels.plural')
        : 'گزارش تماس‌های امروز من';

    if ($hasGlobalView) {
        $baseQuery = ClientCall::query()->whereDate('call_date', $today);
    } else {
        $baseQuery = ClientCall::query()
            ->whereDate('call_date', $today)
            ->where('user_id', $user->id);
    }

    $totalCallsCount = (clone $baseQuery)->count();
    $callsAnswered   = (clone $baseQuery)->where('status', 'done')->count();
    $callsUnanswered = (clone $baseQuery)->where('status', 'failed')->count();
    $callsPlanned    = (clone $baseQuery)->where('status', 'planned')->count();

    $totalUniqueClients = (clone $baseQuery)->distinct('client_id')->count('client_id');
    $clientsAnswered    = (clone $baseQuery)->where('status', 'done')->distinct('client_id')->count('client_id');

    $clientsUnanswered  = (clone $baseQuery)
        ->where('status', 'failed')
        ->whereNotIn('client_id', function ($query) use ($today, $user, $hasGlobalView) {
            $query->select('client_id')
                ->from('client_calls')
                ->whereDate('call_date', $today)
                ->where('status', 'done');

            if (!$hasGlobalView) {
                $query->where('user_id', $user->id);
            }
        })
        ->distinct('client_id')
        ->count('client_id');

    $successRate = $totalCallsCount > 0 ? round(($callsAnswered / $totalCallsCount) * 100) : 0;

    $topReason = (clone $baseQuery)
        ->select('reason', DB::raw('count(*) as qty'))
        ->groupBy('reason')
        ->orderByDesc('qty')
        ->first();
    $topReasonText = $topReason ? $topReason->reason : 'ثبت نشده';

    $totalCalls = $totalCallsCount ?: 1;
    $donePct = round(($callsAnswered / $totalCalls) * 100);
    $failedPct = round(($callsUnanswered / $totalCalls) * 100);
    $plannedPct = round(($callsPlanned / $totalCalls) * 100);
@endphp

<div id="client-calls-pulse-widget"
     class="flex flex-col h-full space-y-4"
     x-data="{ activeTab: 'calls' }">

    {{-- Header & Tabs --}}
    <div class="space-y-3 pb-3.5 border-b border-gray-100 dark:border-gray-800">
        <div class="flex items-center gap-2.5 min-w-0">
            <span
                class="flex items-center justify-center w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-800/50 shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                </svg>
            </span>
            <div class="min-w-0">
                <h2 class="text-sm font-black text-gray-900 dark:text-white tracking-tight truncate">
                    {{ $widgetTitle }}
                </h2>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                    تحلیل زنده خطوط ارتباطی و وضعیت پاسخ‌دهی {{ config('clients.labels.plural') }}
                </p>
            </div>
        </div>

        <x-ui.segmented-button
            model="activeTab"
            :fullWidth="true"
            size="sm"
            :options="[
                ['value' => 'calls', 'label' => 'تعداد تماس‌ها', 'badge' => $totalCallsCount],
                ['value' => 'clients', 'label' => 'پوشش ' . config('clients.labels.plural'), 'badge' => $totalUniqueClients],
            ]"
        />
    </div>

    {{-- Tab Contents --}}
    <div class="flex flex-col gap-4 flex-1 justify-between">
        <div x-show="activeTab === 'calls'" x-transition.opacity.duration.200ms class="grid grid-cols-3 gap-2.5">
            <div
                class="p-3 rounded-xl bg-gray-50/80 dark:bg-gray-800/40 border border-gray-200/70 dark:border-gray-800 text-center">
                <div class="text-[10px] font-bold text-gray-500 dark:text-gray-400 mb-1">کل تماس‌ها</div>
                <div class="text-lg font-black text-gray-900 dark:text-white">{{ $totalCallsCount }}</div>
            </div>
            <div
                class="p-3 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-200/60 dark:border-emerald-900/50 text-center">
                <div class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 mb-1">پاسخ داده شده</div>
                <div class="text-lg font-black text-emerald-600 dark:text-emerald-300">{{ $callsAnswered }}</div>
            </div>
            <div
                class="p-3 rounded-xl bg-rose-50/50 dark:bg-rose-950/20 border border-rose-200/60 dark:border-rose-900/50 text-center">
                <div class="text-[10px] font-bold text-rose-700 dark:text-rose-400 mb-1">پاسخ داده نشده</div>
                <div class="text-lg font-black text-rose-600 dark:text-rose-300">{{ $callsUnanswered }}</div>
            </div>
        </div>

        <div x-show="activeTab === 'clients'" x-cloak x-transition.opacity.duration.200ms
             class="grid grid-cols-3 gap-2.5">
            <div
                class="p-3 rounded-xl bg-gray-50/80 dark:bg-gray-800/40 border border-gray-200/70 dark:border-gray-800 text-center">
                <div
                    class="text-[10px] font-bold text-gray-500 dark:text-gray-400 mb-1">{{ config('clients.labels.plural') }}
                    درگیر
                </div>
                <div class="text-lg font-black text-gray-900 dark:text-white">{{ $totalUniqueClients }}</div>
            </div>
            <div
                class="p-3 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-200/60 dark:border-emerald-900/50 text-center">
                <div
                    class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 mb-1">{{ config('clients.labels.singular') }}
                    پاسخ‌داده
                </div>
                <div class="text-lg font-black text-emerald-600 dark:text-emerald-300">{{ $clientsAnswered }}</div>
            </div>
            <div
                class="p-3 rounded-xl bg-rose-50/50 dark:bg-rose-950/20 border border-rose-200/60 dark:border-rose-900/50 text-center">
                <div
                    class="text-[10px] font-bold text-rose-700 dark:text-rose-400 mb-1">{{ config('clients.labels.singular') }}
                    بی‌پاسخ
                </div>
                <div class="text-lg font-black text-rose-600 dark:text-rose-300">{{ $clientsUnanswered }}</div>
            </div>
        </div>

        {{-- Progress --}}
        <div>
            <div
                class="flex justify-between items-center text-[11px] font-bold text-gray-600 dark:text-gray-400 mb-1.5">
                <span>وضعیت کلی خطوط امروز</span>
                <span class="text-indigo-600 dark:text-indigo-400">نرخ پاسخ‌دهی: {{ $successRate }}%</span>
            </div>
            <div class="flex h-2 w-full bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                <div class="bg-emerald-500 transition-all duration-500" style="width: {{ $donePct }}%"></div>
                <div class="bg-rose-500 transition-all duration-500" style="width: {{ $failedPct }}%"></div>
                <div class="bg-amber-400 transition-all duration-500" style="width: {{ $plannedPct }}%"></div>
            </div>
        </div>

        {{-- Footer --}}
        <div
            class="pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2 text-[11px] text-gray-500 dark:text-gray-400">
            <div class="flex items-center gap-1.5 min-w-0">
                <span class="text-gray-400 shrink-0">تمرکز امروز:</span>
                <span class="font-bold text-gray-800 dark:text-gray-200 truncate" title="{{ $topReasonText }}">
                    {{ $topReasonText }}
                </span>
            </div>
            <x-ui.badge variant="emerald" :dot="true" size="xs">فعال</x-ui.badge>
        </div>
    </div>
</div>

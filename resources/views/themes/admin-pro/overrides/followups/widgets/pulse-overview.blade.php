@php
    use Modules\FollowUps\Entities\FollowUp;
    use Modules\Tasks\Entities\Task;
    use Morilog\Jalali\Jalalian;

    $user = auth()->user();
    $todayStart = now()->startOfDay();
    $todayEnd = now()->endOfDay();

    $hasGlobalView = $user->hasRole('super-admin') || $user->can('followups.view.all');
    $widgetTitle = $hasGlobalView ? 'نبض کل پیگیری‌ها' : 'نبض پیگیری‌های من';

    $baseQuery = FollowUp::query()->where('related_type', Task::RELATED_TYPE_CLIENT);

    if (!$hasGlobalView) {
        $baseQuery->where('assignee_id', $user->id);
    }

    $overdueCount = (clone $baseQuery)
        ->where('due_at', '<', $todayStart)
        ->whereNotIn('status', [Task::STATUS_DONE, Task::STATUS_CANCELED])
        ->count();

    $todayQuery = (clone $baseQuery)->whereBetween('due_at', [$todayStart, $todayEnd]);
    $todayTotal = (clone $todayQuery)->count();
    $todayCompleted = (clone $todayQuery)->where('status', Task::STATUS_DONE)->count();
    $todayPending = $todayTotal - $todayCompleted;

    $carbonToday = now();
    $weekDayIndex = ($carbonToday->dayOfWeek + 1) % 7;
    $saturdayGregorian = $carbonToday->copy()->subDays($weekDayIndex)->startOfDay();

    $upcomingLoad = [];
    for ($i = 0; $i < 7; $i++) {
        $currentDayLoop = $saturdayGregorian->copy()->addDays($i);

        $dayCount = (clone $baseQuery)
            ->whereBetween('due_at', [$currentDayLoop->copy()->startOfDay(), $currentDayLoop->copy()->endOfDay()])
            ->count();

        $jalaliInstance = Jalalian::fromCarbon($currentDayLoop);
        $fullDayName = $jalaliInstance->format('l');

        $upcomingLoad[] = [
            'count'      => $dayCount,
            'is_today'   => ($i === $weekDayIndex),
            'day_name'   => $fullDayName,
            'short_name' => str_replace(
                ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنج‌شنبه', 'جمعه'],
                ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'],
                $fullDayName
            )
        ];
    }

    $maxLoad = max(array_column($upcomingLoad, 'count')) ?: 1;
    $percentage = $todayTotal > 0 ? round(($todayCompleted / $todayTotal) * 100) : 0;
    $dasharray = 2 * pi() * 22;
    $dashoffset = $todayTotal > 0 ? ($dasharray * ((100 - $percentage) / 100)) : $dasharray;
@endphp

<div id="followups-pulse-widget" class="flex flex-col h-full space-y-4">
    {{-- Header --}}
    <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-gray-100 dark:border-gray-800">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
            </span>
            <div class="min-w-0">
                <h2 class="text-sm font-black text-gray-900 dark:text-white tracking-tight truncate">
                    {{ $widgetTitle }}
                </h2>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                    وضعیت کارهای امروز و ارتباط با {{ config('clients.labels.plural') }}
                </p>
            </div>
        </div>
    </div>

    {{-- Body --}}
    <div class="flex flex-col gap-3.5 flex-1 justify-between">
        @if($overdueCount > 0)
            <div class="flex items-center justify-between p-3 bg-rose-50/70 dark:bg-rose-950/25 border border-rose-200/70 dark:border-rose-900/50 rounded-xl">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>
                    <span class="text-xs font-bold text-rose-700 dark:text-rose-300">پیگیری‌های معوقه (گذشته)</span>
                </div>
                <x-ui.badge variant="rose" size="xs">{{ $overdueCount }} مورد</x-ui.badge>
            </div>
        @endif

        {{-- Today Progress --}}
        <div class="flex items-center gap-4 p-3.5 bg-gray-50/70 dark:bg-gray-800/40 rounded-xl border border-gray-200/70 dark:border-gray-800">
            <div class="flex-1">
                <div class="text-[11px] text-gray-500 dark:text-gray-400 font-bold mb-1">پیشرفت امروز شما</div>
                <div class="flex items-end gap-1.5">
                    <span class="text-2xl font-black text-gray-900 dark:text-white leading-none">{{ $todayCompleted }}</span>
                    <span class="text-xs font-bold text-gray-400 mb-0.5">/ {{ $todayTotal }}</span>
                </div>
            </div>

            <div class="w-14 h-16 relative flex items-center justify-center shrink-0">
                <svg class="w-full h-full transform -rotate-90">
                    <circle cx="28" cy="32" r="22" stroke="currentColor" stroke-width="5" fill="transparent" class="text-gray-200 dark:text-gray-700" />
                    <circle cx="28" cy="32" r="22" stroke="currentColor" stroke-width="5" fill="transparent" class="{{ $percentage == 100 && $todayTotal > 0 ? 'text-emerald-500' : 'text-indigo-500' }} transition-all duration-700" stroke-dasharray="{{ $dasharray }}" stroke-dashoffset="{{ $dashoffset }}" stroke-linecap="round" />
                </svg>
                <div class="absolute inset-0 flex items-center justify-center">
                    <span class="text-[10px] font-black text-gray-700 dark:text-gray-200">{{ $percentage }}%</span>
                </div>
            </div>
        </div>

        {{-- Weekly Bar Chart --}}
        <div>
            <div class="text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-2.5">تراکم کاری این هفته (شنبه تا جمعه)</div>

            <div class="flex items-end justify-between h-20 px-2 py-2 bg-gray-50/70 dark:bg-gray-800/40 rounded-xl border border-gray-200/70 dark:border-gray-800">
                @foreach($upcomingLoad as $data)
                    @php
                        $heightPct = ($data['count'] / $maxLoad) * 100;
                    @endphp
                    <div class="flex flex-col items-center gap-1 group cursor-pointer relative">
                        <span class="text-[9px] text-gray-500 dark:text-gray-400 opacity-0 group-hover:opacity-100 transition-opacity absolute -top-4 font-bold">{{ $data['count'] }}</span>

                        <div class="w-6 bg-gray-200/70 dark:bg-gray-700/60 rounded-t-md relative overflow-hidden h-11 {{ $data['is_today'] ? 'ring-2 ring-indigo-500/50 ring-offset-1 dark:ring-offset-gray-900' : '' }}">
                            <div class="absolute bottom-0 w-full rounded-t-md transition-all duration-500 {{ $data['is_today'] ? 'bg-indigo-600' : 'bg-indigo-400/70 dark:bg-indigo-500/50' }}" style="height: {{ max($heightPct, $data['count'] > 0 ? 15 : 0) }}%"></div>
                        </div>

                        <span class="text-[10px] font-bold {{ $data['is_today'] ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/60 px-1.5 rounded' : 'text-gray-500 dark:text-gray-400' }}" title="{{ $data['day_name'] }}">
                            {{ $data['short_name'] }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

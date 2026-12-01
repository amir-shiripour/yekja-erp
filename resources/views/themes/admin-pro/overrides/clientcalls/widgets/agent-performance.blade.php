@php
    use Modules\ClientCalls\Entities\ClientCall;
    use Illuminate\Support\Facades\DB;

    $user = auth()->user();
    $hasAccess = $user->hasRole('super-admin') || $user->can('client-calls.view.all');

    $performances = collect();
    $topAgentId = null;

    if ($hasAccess) {
        $today = now()->toDateString();

        $performances = ClientCall::query()
            ->whereDate('call_date', $today)
            ->select(
                'user_id',
                DB::raw("count(*) as total_calls"),
                DB::raw("SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) as success_calls"),
                DB::raw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_calls"),
                DB::raw("SUM(CASE WHEN status = 'planned' THEN 1 ELSE 0 END) as planned_calls")
            )
            ->groupBy('user_id')
            ->with('user:id,name,profile_photo_path')
            ->get()
            ->map(function($agent) {
                $agent->success_rate = $agent->total_calls > 0
                    ? round(($agent->success_calls / $agent->total_calls) * 100)
                    : 0;
                return $agent;
            })
            ->sortByDesc(function($agent) {
                return [$agent->success_rate, $agent->total_calls];
            })
            ->values();

        $firstAgent = $performances->first();
        if ($firstAgent && $firstAgent->success_calls > 0) {
            $topAgentId = $firstAgent->user_id;
        }
    }
@endphp

@if($hasAccess)
    <div id="crm-agent-performance-widget" class="flex flex-col h-full space-y-4">
        {{-- Header --}}
        <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center gap-2.5 min-w-0">
                <span
                    class="flex items-center justify-center w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shrink-0">
                    <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 002 2h2a2 2 0 002-2z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-sm font-black text-gray-900 dark:text-white tracking-tight truncate">
                        کارنامه عملکرد پرسنل امروز
                    </h2>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                        رتبه‌بندی تیم ارتباط با {{ config('clients.labels.plural') }} بر اساس بازدهی
                    </p>
                </div>
            </div>
        </div>

        {{-- Body --}}
        <div class="flex flex-col gap-3 flex-1 overflow-y-auto max-h-[340px] pr-0.5">
            @if($performances->isEmpty())
                <div class="py-6">
                    <x-ui.empty-state title="امروز تماسی ثبت نشده است"
                                      description="هنوز تماسی توسط پرسنل در تاریخ امروز ثبت نشده است."/>
                </div>
            @else
                @foreach($performances as $agent)
                    @php
                        $isTop = ($agent->user_id === $topAgentId);
                        $total = $agent->total_calls ?: 1;
                        $sPct = round(($agent->success_calls / $total) * 100);
                        $fPct = round(($agent->failed_calls / $total) * 100);
                        $pPct = max(0, 100 - ($sPct + $fPct));
                    @endphp
                    <div
                        class="flex flex-col gap-2.5 p-3.5 rounded-xl border transition-colors {{ $isTop ? 'border-amber-200/80 dark:border-amber-800/60 bg-amber-50/30 dark:bg-amber-950/15' : 'border-gray-200/70 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30' }}">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div
                                    class="w-8 h-8 rounded-full bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center text-xs font-black text-indigo-600 dark:text-indigo-400 shrink-0">
                                    {{ mb_substr($agent->user ? $agent->user->name : 'ک', 0, 1) }}
                                </div>
                                <span class="text-xs font-bold text-gray-900 dark:text-white truncate">
                                    {{ $agent->user ? $agent->user->name : 'کاربر نامشخص' }}
                                </span>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                @if($isTop)
                                    <x-ui.badge variant="amber" size="xs">بازدهی برتر</x-ui.badge>
                                @endif
                                <span class="text-xs font-mono font-black text-gray-800 dark:text-gray-200" dir="ltr">
                                    {{ $agent->success_rate }}%
                                </span>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex h-1.5 w-full bg-gray-200/70 dark:bg-gray-800 rounded-full overflow-hidden">
                                <div class="bg-emerald-500" style="width: {{ $sPct }}%"
                                     title="موفق: {{ $agent->success_calls }}"></div>
                                <div class="bg-rose-400" style="width: {{ $fPct }}%"
                                     title="ناموفق: {{ $agent->failed_calls }}"></div>
                                <div class="bg-gray-300 dark:bg-gray-600" style="width: {{ $pPct }}%"
                                     title="برنامه‌ریزی شده: {{ $agent->planned_calls }}"></div>
                            </div>
                            <div
                                class="flex items-center justify-between text-[10px] text-gray-500 dark:text-gray-400 font-medium">
                                <div class="flex items-center gap-3">
                                    <span>کل: <strong
                                            class="text-gray-800 dark:text-gray-200">{{ $agent->total_calls }}</strong></span>
                                    <span
                                        class="text-emerald-600 dark:text-emerald-400">موفق: <strong>{{ $agent->success_calls }}</strong></span>
                                </div>
                                <span>خروجی زنده</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
@endif

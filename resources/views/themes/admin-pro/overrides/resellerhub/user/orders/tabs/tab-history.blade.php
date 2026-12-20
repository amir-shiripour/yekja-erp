@php
    // module builds tailwind badge strings; map them onto x-ui.badge variants
    $evVariant = static function (?string $cls): string {
        if ($cls && preg_match('/\bbg-(indigo|emerald|rose|red|amber|yellow|orange|sky|cyan|blue|purple|violet|gray|slate)-/', $cls, $m)) {
            return match ($m[1]) {
                'red' => 'rose', 'yellow', 'orange' => 'amber', 'cyan', 'blue' => 'sky', 'violet' => 'purple', 'slate' => 'gray',
                default => $m[1],
            };
        }
        return 'gray';
    };
    $evIcon = [
        'online_purchase' => $icon['bag'],
        'online_payment' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
        'created' => $icon['plus'],
        'upgrade_invoice' => $icon['up'],
        'package_upgraded' => $icon['up'],
        'invoice' => $icon['doc'],
        'renewal_invoice' => $icon['doc'],
        'payment' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
        'provisioned' => $icon['check'],
        'provision_failed' => 'M6 18L18 6M6 6l12 12',
        'order_items_removed' => 'M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16',
        'order_items_added' => $icon['plus'],
    ];
@endphp
<div role="tabpanel" id="tabpanel-history" aria-labelledby="tab-history" x-show="activeTab === 'history'" x-cloak class="w-full">
    <section class="{{ $sectionCard }}">
        <div class="{{ $sectionHead }}">
            <h2 class="{{ $sectionTitle }}">
                <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['clock'] }}"/></svg>
                <span>تاریخچه کامل سفارش</span>
            </h2>
            <x-ui.badge variant="gray" size="md" class="shrink-0">{{ $faNum($sortedTimelineEvents->count()) }} رویداد ثبت‌شده</x-ui.badge>
        </div>

        <div class="p-4 sm:p-6">
            @if($sortedTimelineEvents->isNotEmpty())
                <ol class="space-y-0">
                    @foreach($sortedTimelineEvents as $event)
                        <li class="flex gap-3 sm:gap-4">
                            {{-- rail: round node + connector to the next event; the latest event is filled --}}
                            <div class="flex flex-col items-center shrink-0">
                                <span class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 {{ $loop->first ? 'bg-indigo-600 text-white ring-4 ring-indigo-100 dark:ring-indigo-500/20' : 'bg-gray-50 dark:bg-gray-900/60 text-gray-500 dark:text-gray-400 border border-gray-200 dark:border-gray-700' }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $evIcon[$event['type']] ?? $icon['note'] }}"/></svg>
                                </span>
                                @unless($loop->last)
                                    <span class="w-0.5 flex-1 my-2 rounded-full {{ $loop->first ? 'bg-indigo-300 dark:bg-indigo-500/50' : 'bg-gray-200 dark:bg-gray-700' }}" aria-hidden="true"></span>
                                @endunless
                            </div>

                            <div class="flex-1 min-w-0 space-y-2.5 {{ $loop->last ? '' : 'pb-8' }}">
                                <div class="flex items-center flex-wrap gap-x-1.5 gap-y-1 text-[11px] text-gray-400 pt-0.5">
                                    <span class="tabular-nums whitespace-nowrap">{{ $event['date'] ? reseller_format_jalali($event['date'], 'Y/m/d H:i') : '—' }}</span>
                                    @if(!empty($event['user']))
                                        <span class="text-gray-300 dark:text-gray-600">•</span>
                                        <span class="font-bold text-gray-500 dark:text-gray-400 truncate max-w-[180px]" title="{{ $event['user'] }}">{{ $event['user'] }}</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 flex-wrap min-w-0">
                                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white break-words">{{ $event['title'] }}</h3>
                                    @if(!empty($event['badge']))
                                        <x-ui.badge :variant="$evVariant($event['badge_class'] ?? null)" class="text-[10px]! px-2!">{{ $event['badge'] }}</x-ui.badge>
                                    @endif
                                </div>

                                @if(!empty($event['items_list']))
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($event['items_list'] as $itName)
                                            <x-ui.badge :variant="$event['type'] === 'order_items_removed' ? 'rose' : 'emerald'">{{ $itName }}</x-ui.badge>
                                        @endforeach
                                    </div>
                                @endif

                                @if(!empty(array_filter($event['details'] ?? [])))
                                    <dl class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-2 text-xs pt-1">
                                        @foreach($event['details'] as $k => $v)
                                            @if($v)
                                                @php $isLongDetail = mb_strlen((string)$v) > 35 || in_array($k, ['شرح عملیات', 'توضیحات', 'جزئیات', 'پیام سیستم']); @endphp
                                                <div class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 min-w-0 {{ $isLongDetail ? 'sm:col-span-2 xl:col-span-3' : '' }}">
                                                    <dt class="text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">{{ $k }}</dt>
                                                    <dd class="font-bold text-gray-800 dark:text-gray-200 {{ $isLongDetail ? 'break-words leading-relaxed' : 'truncate' }}" @unless($isLongDetail) title="{{ $v }}" @endunless>{{ $v }}</dd>
                                                </div>
                                            @endif
                                        @endforeach
                                    </dl>
                                @endif

                                @if(!empty($event['link']))
                                    <div class="flex justify-end">
                                        <x-ui.action-button :href="$event['link']" variant="indigo" :label="$event['link_text'] ?? 'مشاهده جزئیات'">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['eye'] }}"/></svg>
                                        </x-ui.action-button>
                                    </div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @else
                <x-ui.empty-state title="رویدادی ثبت نشده است" description="هنوز رویدادی برای این سفارش ثبت نشده است."/>
            @endif
        </div>
    </section>
</div>

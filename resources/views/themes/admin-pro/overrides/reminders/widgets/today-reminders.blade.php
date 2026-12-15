@php
    use Modules\Reminders\Entities\Reminder;

    $user = auth()->user();
    $now  = now();
    $endOfDay = $now->copy()->endOfDay();

    $reminders = Reminder::query()
        ->where('user_id', $user->id)
        ->open()
        ->where('remind_at', '<=', $endOfDay)
        ->with('task')
        ->get()
        ->sortByDesc(fn(Reminder $r) => $r->relatedPriorityWeight())
        ->values();

    $overdueReminders = $reminders->filter(fn($r) => $r->remind_at && $r->remind_at->isBefore($now->copy()->startOfDay()))->values();
    $upcomingReminders = $reminders->filter(fn($r) => !$r->remind_at || $r->remind_at->isBetween($now->copy()->startOfDay(), $endOfDay))->values();
@endphp

<div id="today-reminders-widget"
     class="flex flex-col h-full space-y-4"
     x-data="todayRemindersWidget()">

    {{-- Header --}}
    <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-gray-100 dark:border-gray-800">
        <div class="flex items-center gap-2.5 min-w-0">
            <span
                class="relative flex items-center justify-center w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-800/50 shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M8 7V3m8 4V3M5 21h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-6 4h3"/>
                </svg>
                @if($reminders->count() > 0)
                    <span
                        class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-rose-500 border-2 border-white dark:border-gray-900"></span>
                @endif
            </span>
            <div class="min-w-0">
                <h2 class="text-sm font-black text-gray-900 dark:text-white tracking-tight truncate">
                    یادآوری‌های امروز
                </h2>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                    @if($reminders->count() > 0)
                        {{ $reminders->count() }} یادآوری در انتظار بررسی
                    @else
                        روز آرامی در پیش دارید
                    @endif
                </p>
            </div>
        </div>

        <div class="flex items-center gap-1.5 shrink-0">
            <button type="button" @click="refreshWidget()"
                    class="p-2 text-gray-400 hover:text-emerald-600 hover:bg-emerald-50 rounded-xl transition-colors dark:hover:bg-emerald-950/40 dark:hover:text-emerald-400 cursor-pointer"
                    title="بروزرسانی">
                <svg class="w-4 h-4" :class="{'animate-spin': isRefreshing}" fill="none" viewBox="0 0 24 24"
                     stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
            </button>
            <a href="{{ route('user.reminders.index') }}"
               class="text-[11px] font-bold text-emerald-700 hover:text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/70 px-3 py-1.5 rounded-xl transition-colors dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 dark:hover:bg-emerald-900/50 whitespace-nowrap">
                همه یادآوری‌ها
            </a>
        </div>
    </div>

    {{-- Content --}}
    <div class="flex-1 overflow-hidden flex flex-col gap-3.5">
        @if($reminders->isNotEmpty())
            <x-ui.segmented-button
                model="activeTab"
                :fullWidth="true"
                size="sm"
                :options="[
                    ['value' => 'overdue', 'label' => 'گذشته', 'badge' => $overdueReminders->count() ?: null],
                    ['value' => 'upcoming', 'label' => 'امروز', 'badge' => $upcomingReminders->count() ?: null],
                ]"
            />
        @endif

        <div class="flex-1 overflow-y-auto pr-0.5 max-h-[668px]">
            @if($reminders->isEmpty())
                <div class="py-6">
                    <x-ui.empty-state title="همه کارهای امروز انجام شده!"
                                      description="می‌توانید استراحت کنید یا به سراغ کارهای فردا بروید."/>
                </div>
            @else
                <div x-show="activeTab === 'overdue'" x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0" class="space-y-3">
                    @forelse($overdueReminders as $reminder)
                        @include('reminders::widgets.partials._reminder_card', ['reminder' => $reminder, 'isOverdue' => true])
                    @empty
                        <div class="text-center py-8 text-xs text-gray-500 dark:text-gray-400">
                            یادآوری گذشته‌ای ندارید.
                        </div>
                    @endforelse
                </div>

                <div x-show="activeTab === 'upcoming'" x-cloak x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-2"
                     x-transition:enter-end="opacity-100 translate-y-0" class="space-y-3">
                    @forelse($upcomingReminders as $reminder)
                        @include('reminders::widgets.partials._reminder_card', ['reminder' => $reminder, 'isOverdue' => false])
                    @empty
                        <div class="text-center py-8 text-xs text-gray-500 dark:text-gray-400">
                            برای ادامه امروز یادآوری ندارید.
                        </div>
                    @endforelse
                </div>
            @endif
        </div>
    </div>

    {{-- Snooze History Modal --}}
    <div x-show="showHistoryModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        <div class="fixed inset-0 bg-gray-950/40 dark:bg-gray-950/60 backdrop-blur-sm"
             @click="showHistoryModal = false"></div>

        <div
            class="relative w-full max-w-md bg-white dark:bg-gray-900 rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-2xl p-6">
            <div class="flex justify-between items-center pb-4 border-b border-gray-100 dark:border-gray-800">
                <div class="flex items-center gap-2">
                    <span class="text-amber-500">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white">تاریخچه تعویق</h3>
                </div>
                <button type="button" @click="showHistoryModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors cursor-pointer">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div
                class="mt-3 text-xs text-gray-500 dark:text-gray-400 font-semibold truncate bg-gray-50 dark:bg-gray-800/60 p-2.5 rounded-xl border border-gray-100 dark:border-gray-800">
                مورد: <span class="text-gray-800 dark:text-gray-200" x-text="historyReminderTitle"></span>
            </div>

            <div class="mt-4 max-h-60 overflow-y-auto space-y-4 pr-1">
                <template x-if="isLoadingHistory">
                    <div class="flex justify-center items-center py-8">
                        <svg class="animate-spin h-5 w-5 text-indigo-600 dark:text-indigo-400" fill="none"
                             viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor"
                                  d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                    </div>
                </template>

                <template x-if="!isLoadingHistory && historyLogs.length === 0">
                    <div class="text-center py-6 text-xs text-gray-400 dark:text-gray-500">
                        تاریخچه‌ای برای این یادآوری وجود ندارد.
                    </div>
                </template>

                <template x-if="!isLoadingHistory && historyLogs.length > 0">
                    <div class="relative border-r-2 border-gray-100 dark:border-gray-800 mr-2 space-y-4">
                        <template x-for="(log, idx) in historyLogs" :key="log.id">
                            <div class="relative pr-6">
                                <div
                                    class="absolute -right-[6px] top-1.5 w-2.5 h-2.5 rounded-full bg-indigo-500 border-2 border-white dark:border-gray-900"></div>
                                <div class="space-y-1">
                                    <div class="flex justify-between items-center gap-2">
                                        <span class="text-[11px] font-bold text-gray-900 dark:text-white">
                                            تعویق #<span x-text="log.sequence"></span>
                                        </span>
                                        <span class="text-[10px] text-gray-400 dark:text-gray-500 font-mono"
                                              x-text="log.created_at"></span>
                                    </div>
                                    <div class="text-[10px] text-gray-500 dark:text-gray-400">
                                        توسط: <span class="font-semibold text-gray-700 dark:text-gray-300"
                                                    x-text="log.user_name"></span>
                                    </div>
                                    <div class="text-[10px] text-gray-500 dark:text-gray-400">
                                        زمان جدید: <span class="font-semibold text-gray-700 dark:text-gray-300"
                                                         x-text="log.snoozed_to"></span>
                                    </div>
                                    <template x-if="log.reason">
                                        <div
                                            class="text-[10px] text-gray-600 dark:text-gray-400 bg-gray-50 dark:bg-gray-800/50 p-2 rounded-lg border border-gray-100 dark:border-gray-800 mt-1.5"
                                            x-text="'دلیل: ' + log.reason"></div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-800 flex justify-end">
                <button type="button" @click="showHistoryModal = false"
                        class="px-4 py-2 text-xs font-bold rounded-xl text-gray-700 bg-gray-100 hover:bg-gray-200 dark:text-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                    بستن
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('todayRemindersWidget', () => ({
            activeTab: '{{ $overdueReminders->count() > 0 ? "overdue" : "upcoming" }}',
            isRefreshing: false,
            showHistoryModal: false,
            isLoadingHistory: false,
            historyLogs: [],
            historyReminderTitle: '',

            init() {
                // بازبینی زمان‌بندی‌شده هر ۵ دقیقه (فقط وقتی صفحه فعال است)
                this._refreshTimer = setInterval(() => {
                    if (!document.hidden) this.refreshWidget();
                }, 300000);

                this._onVisible = () => {
                    if (!document.hidden) this.refreshWidget();
                };
                document.addEventListener('visibilitychange', this._onVisible);

                // به‌روزرسانی آنی با WebSocket هنگام تغییر یادآوری‌ها
                if (window.Echo && {{ auth()->id() ?? 'null' }}) {
                    this._onReminderChanged = () => {
                        clearTimeout(this._reminderDebounce);
                        this._reminderDebounce = setTimeout(() => this.refreshWidget(), 200);
                    };
                    window.Echo.private(`App.Models.User.{{ auth()->id() }}`)
                        .listen('.reminder.changed', this._onReminderChanged);
                }
            },
            destroy() {
                if (this._refreshTimer) clearInterval(this._refreshTimer);
                if (this._reminderDebounce) clearTimeout(this._reminderDebounce);
                if (this._onVisible) document.removeEventListener('visibilitychange', this._onVisible);
                if (window.Echo && this._onReminderChanged) {
                    window.Echo.private(`App.Models.User.{{ auth()->id() }}`)
                        .stopListening('.reminder.changed', this._onReminderChanged);
                }
            },
            async refreshWidget() {
                if (this.isRefreshing) return;
                this.isRefreshing = true;
                try {
                    let res = await fetch(window.location.href, {
                        headers: {'X-Requested-With': 'XMLHttpRequest'}
                    });
                    let html = await res.text();
                    let parser = new DOMParser();
                    let doc = parser.parseFromString(html, 'text/html');
                    let newWidget = doc.querySelector('#today-reminders-widget');

                    if (newWidget) {
                        let currentTab = this.activeTab;
                        this.$root.innerHTML = newWidget.innerHTML;

                        let hasOverdue = doc.querySelectorAll('#today-reminders-widget [x-show="activeTab === \'overdue\'"] .reminder-card').length > 0;
                        if (currentTab === 'overdue' && !hasOverdue) {
                            this.activeTab = 'upcoming';
                        } else {
                            this.activeTab = currentTab;
                        }
                    }
                } catch (error) {
                    console.error("Failed to refresh reminders widget", error);
                } finally {
                    setTimeout(() => {
                        this.isRefreshing = false;
                    }, 500);
                }
            },
            async fetchHistory(url, title) {
                this.historyReminderTitle = title;
                this.historyLogs = [];
                this.isLoadingHistory = true;
                this.showHistoryModal = true;

                try {
                    let res = await fetch(url, {headers: {'Accept': 'application/json'}});
                    let data = await res.json();
                    if (data.success) {
                        this.historyLogs = data.logs;
                    }
                } catch (error) {
                    console.error("Failed to fetch snooze history", error);
                } finally {
                    this.isLoadingHistory = false;
                }
            },
            async sendAction(url, method, data = {}, el) {
                let card = el.closest('.reminder-card');
                if (card) {
                    card.style.opacity = '0.5';
                    card.style.pointerEvents = 'none';
                }

                try {
                    let res = await fetch(url, {
                        method: method,
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(data)
                    });

                    if (res.ok) {
                        if (card) {
                            card.style.display = 'none';
                        }
                        this.refreshWidget();
                    } else {
                        let errData = await res.json();
                        alert(errData.message || 'خطایی رخ داد. لطفا دوباره تلاش کنید.');
                        if (card) {
                            card.style.opacity = '1';
                            card.style.pointerEvents = 'auto';
                        }
                    }
                } catch (e) {
                    alert('خطایی در ارتباط با سرور رخ داد.');
                    if (card) {
                        card.style.opacity = '1';
                        card.style.pointerEvents = 'auto';
                    }
                }
            }
        }));
    });
</script>

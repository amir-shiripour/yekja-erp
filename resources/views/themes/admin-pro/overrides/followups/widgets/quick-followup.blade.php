@php
    use Morilog\Jalali\Jalalian;
    use Modules\Tasks\Entities\Task;
    use App\Models\User;
    use Illuminate\Support\Js;

    $todayJalali = Jalalian::fromCarbon(now())->format('Y/m/d');
    $statusOptions = Task::statusOptions();
    $priorityOptions = Task::priorityOptions();

    $inputClass = "w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800/70 px-3 py-2.5 text-xs font-medium text-gray-900 dark:text-white placeholder-gray-400 focus:border-amber-500 focus:bg-white dark:focus:bg-gray-900 focus:ring-2 focus:ring-amber-500/20 outline-hidden transition-all";
    $labelClass = "block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5";
    $currentUser = auth()->user();

    $canAssign = $currentUser && (
        $currentUser->can('tasks.assign') ||
        $currentUser->can('tasks.manage') ||
        $currentUser->hasRole('super-admin') ||
        $currentUser->can('followups.manage')
    );

    $assigneeUsers = $canAssign
        ? User::select('id', 'name', 'email')->orderBy('name')->get()
        : collect();

    $assigneeOptions = $assigneeUsers->map(function ($u) {
        return [
            'value' => (string) $u->id,
            'label' => $u->name . ($u->email ? ' (' . $u->email . ')' : ''),
        ];
    })->values()->all();

    $initialAssigneeId = optional($currentUser)->id;
@endphp

@includeIf('partials.jalali-date-picker')

<script>
    function singleSelect(config) {
        return {
            open: false,
            search: '',
            options: config.options || [],
            selectedValue: config.initialValue ? String(config.initialValue) : '',
            placeholder: config.placeholder || 'انتخاب کنید',

            init() {
                if (this.selectedValue && this.$refs.hidden) {
                    this.$refs.hidden.value = this.selectedValue;
                }
            },

            get selectedOption() {
                return this.options.find(o => String(o.value) === String(this.selectedValue)) || null;
            },

            get selectedLabel() {
                return this.selectedOption ? this.selectedOption.label : this.placeholder;
            },

            select(value) {
                this.selectedValue = String(value);
                if (this.$refs.hidden) {
                    this.$refs.hidden.value = this.selectedValue;
                }
                this.search = '';
                this.open = false;
            },

            filteredOptions() {
                const term = (this.search || '').toLowerCase();
                if (!term) return this.options;
                return this.options.filter(o => (o.label || '').toLowerCase().includes(term));
            }
        }
    }
</script>

<div x-data="quickFollowupWidget()" class="h-full space-y-4 text-sm text-gray-800 dark:text-gray-200">
    {{-- Header --}}
    <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-gray-100 dark:border-gray-800">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-800/50 shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M5 21h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-6 4h3" />
                </svg>
            </span>
            <div class="min-w-0">
                <h2 class="text-sm font-black text-gray-900 dark:text-white truncate">ثبت پیگیری سریع</h2>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 truncate">زمان‌بندی پیگیری جدید برای مخاطب</p>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('user.followups.quick-store') }}" class="space-y-3.5"
          @submit.prevent="handleSubmit($event)">
        @csrf

        {{-- Client Search --}}
        <div class="relative z-20">
            <label class="{{ $labelClass }}">مشتری <span class="text-rose-500">*</span></label>

            <div class="relative" x-show="!selectedClient">
                <input type="text" x-model="searchQuery" @input.debounce.400ms="searchClients"
                       placeholder="جستجوی نام، شماره تماس..." class="{{ $inputClass }} pr-9">
                <div class="absolute right-3 top-2.5 text-gray-400 pointer-events-none">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <template x-if="selectedClient">
                <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-emerald-50/70 border border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800/60">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xs font-black dark:bg-emerald-900/60 dark:text-emerald-300 shrink-0">
                            <span x-text="(selectedClient.full_name || selectedClient.username).charAt(0)"></span>
                        </div>
                        <div class="flex flex-col min-w-0">
                            <span class="text-xs font-bold text-emerald-900 dark:text-emerald-200 truncate"
                                  x-text="selectedClient.full_name || selectedClient.username"></span>
                            <span class="text-[10px] text-emerald-600 dark:text-emerald-400 dir-ltr text-right font-mono"
                                  x-text="selectedClient.phone"></span>
                        </div>
                    </div>
                    <button type="button" @click="clearSelected()"
                            class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-100 dark:text-emerald-400 dark:hover:bg-emerald-900/50 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </template>

            <div x-show="showResults" x-cloak x-transition @click.away="showResults = false"
                 class="absolute top-full left-0 right-0 mt-1 max-h-48 overflow-y-auto rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 shadow-xl z-50">
                <template x-if="loading">
                    <div class="p-4 text-center text-xs text-gray-500">در حال جستجو...</div>
                </template>
                <template x-if="!loading && Array.isArray(results) && results.length === 0">
                    <div class="p-3 text-center text-xs text-gray-500">موردی یافت نشد.</div>
                </template>
                <template x-for="(client, index) in (Array.isArray(results) ? results : [])" :key="client?.id || index">
                    <button type="button" @click="selectClient(client)"
                            class="w-full flex items-center justify-between px-3.5 py-2.5 text-right hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors border-b border-gray-100 dark:border-gray-800 last:border-0 cursor-pointer">
                        <span class="text-xs font-bold text-gray-900 dark:text-white" x-text="client.full_name || client.username"></span>
                        <span class="text-[10px] text-gray-500 dir-ltr font-mono" x-text="client.phone"></span>
                    </button>
                </template>
            </div>

            <input type="hidden" name="client_id" :value="selectedClient?.id">
            <p class="text-[10px] text-rose-500 mt-1 font-semibold" x-show="submitError && !selectedClient" x-cloak>
                لطفاً یک مشتری را انتخاب کنید.
            </p>
        </div>

        {{-- Title --}}
        <div>
            <label class="{{ $labelClass }}">عنوان پیگیری <span class="text-rose-500">*</span></label>
            <input type="text" name="title" placeholder="مثلاً: پیگیری ارسال پیش‌فاکتور" required class="{{ $inputClass }}">
        </div>

        {{-- Date, Time & Priority --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="{{ $labelClass }}">تاریخ و ساعت سررسید</label>
                <div class="flex gap-2">
                    <input type="text" name="due_at_view" data-jdp-only-date data-jdp-min-date="today" value="{{ $todayJalali }}"
                           class="{{ $inputClass }} text-center flex-1">
                    <input type="text" data-jdp-only-time placeholder="00:00" name="due_time"
                           value="{{ old('due_time') }}"
                           class="w-20 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800/70 px-2 py-2.5 text-xs font-medium text-gray-900 dark:text-white text-center focus:border-amber-500 focus:bg-white dark:focus:bg-gray-900 focus:ring-2 focus:ring-amber-500/20 outline-hidden transition-all">
                </div>
            </div>
            <div>
                <label class="{{ $labelClass }}">اولویت</label>
                <x-ui.select
                    name="priority"
                    :options="$priorityOptions"
                    :value="\Modules\Tasks\Entities\Task::PRIORITY_MEDIUM"
                    :searchable="false"
                    :clearable="false"
                    color="amber"
                    size="sm"
                />
            </div>
        </div>

        {{-- Assignee --}}
        <div>
            @if($canAssign && $assigneeUsers->isNotEmpty())
                <label class="{{ $labelClass }}">مسئول پیگیری</label>
                <x-ui.searchable-select
                    name="assignee_id"
                    :options="$assigneeOptions"
                    :value="(string) $initialAssigneeId"
                    placeholder="انتخاب مسئول..."
                    searchPlaceholder="جستجوی کاربر..."
                    :clearable="false"
                    color="amber"
                    size="sm"
                />
            @elseif($currentUser)
                <input type="hidden" name="assignee_id" value="{{ $currentUser->id }}">
                <div class="flex items-center gap-2 px-3 py-2 rounded-xl bg-sky-50/70 border border-sky-200/70 text-[11px] text-sky-800 dark:bg-sky-950/30 dark:border-sky-800/50 dark:text-sky-200">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>مسئول این پیگیری: <strong class="font-bold">{{ $currentUser->name }}</strong></span>
                </div>
            @endif
        </div>

        {{-- Status & Description --}}
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="{{ $labelClass }}">وضعیت</label>
                <x-ui.select
                    name="status"
                    :options="$statusOptions"
                    :value="\Modules\Tasks\Entities\Task::STATUS_TODO"
                    :searchable="false"
                    :clearable="false"
                    color="amber"
                    size="sm"
                />
            </div>
            <div>
                <label class="{{ $labelClass }}">توضیح کوتاه</label>
                <input type="text" name="description" placeholder="توضیح کوتاه..." class="{{ $inputClass }}">
            </div>
        </div>

        {{-- Submit --}}
        <div class="pt-1">
            <button type="submit" :disabled="submitting"
                    class="w-full flex items-center justify-center gap-2 rounded-xl bg-amber-500 hover:bg-amber-600 py-2.5 text-xs font-black text-white shadow-xs shadow-amber-500/25 transition-all active:scale-95 disabled:opacity-60 cursor-pointer">
                <span x-show="!submitting">ثبت پیگیری</span>
                <span x-show="submitting" x-cloak class="flex items-center gap-2">
                    <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span>در حال ثبت...</span>
                </span>
            </button>
        </div>
    </form>
</div>

<script>
    function quickFollowupWidget() {
        return {
            searchQuery: '',
            results: [],
            loading: false,
            showResults: false,
            selectedClient: null,
            submitError: false,
            submitting: false,

            async searchClients() {
                if (this.searchQuery.length < 2) {
                    this.results = [];
                    this.showResults = false;
                    return;
                }

                this.loading = true;
                this.showResults = true;

                try {
                    const response = await fetch(
                        `{{ route('user.clients.search') }}?q=${encodeURIComponent(this.searchQuery)}`, {
                            headers: { 'Accept': 'application/json' }
                        });

                    if (!response.ok) throw new Error('خطا در ارتباط');

                    const data = await response.json();
                    this.results = Array.isArray(data) ? data : (Array.isArray(data?.results) ? data.results : (Array.isArray(data?.data) ? data.data : []));
                } catch (e) {
                    console.error(e);
                    this.results = [];
                } finally {
                    this.loading = false;
                }
            },

            selectClient(client) {
                this.selectedClient = client;
                this.showResults = false;
                this.results = [];
                this.searchQuery = '';
            },

            clearSelected() {
                this.selectedClient = null;
            },

            notify(type, text) {
                window.dispatchEvent(new CustomEvent('notify', { detail: { type, text } }));
            },

            async handleSubmit(event) {
                this.submitError = false;

                if (!this.selectedClient) {
                    this.submitError = true;
                    this.notify('error', 'لطفاً یک مشتری را انتخاب کنید');
                    return;
                }

                this.submitting = true;
                const form = event.target;
                const formData = new FormData(form);
                formData.set('client_id', this.selectedClient.id);

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {})
                        },
                        body: formData
                    });

                    if (!response.ok) throw new Error('خطا در ثبت');

                    const data = await response.json();
                    this.notify('success', data.message || 'پیگیری با موفقیت ثبت شد');

                    const currentClient = this.selectedClient;
                    form.reset();
                    this.selectedClient = currentClient;

                    if (form.due_at_view) {
                        form.due_at_view.value = '{{ $todayJalali }}';
                    }
                } catch (e) {
                    this.notify('error', 'خطا در عملیات. مجدد تلاش کنید.');
                } finally {
                    this.submitting = false;
                }
            }
        };
    }
</script>

@php
    use Morilog\Jalali\Jalalian;
    $todayJalali = Jalalian::fromCarbon(now())->format('Y/m/d');
    $currentTime = now()->format('H:i');

    $statusMap = [
        'done' => 'موفق',
        'failed' => 'ناموفق',
    ];

    $inputClass = "w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800/70 px-3 py-2.5 text-xs font-medium text-gray-900 dark:text-white placeholder-gray-400 focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-900 focus:ring-2 focus:ring-indigo-500/20 outline-hidden transition-all";
    $labelClass = "block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5";
@endphp

@includeIf('partials.jalali-date-picker')

<div x-data="clientCallsQuickWidget()" class="relative h-full space-y-4 text-sm text-gray-800 dark:text-gray-200">
    {{-- Header --}}
    <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-gray-100 dark:border-gray-800">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                </svg>
            </span>
            <div class="min-w-0">
                <h2 class="text-sm font-black text-gray-900 dark:text-white truncate">ثبت تماس جدید</h2>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 truncate">ثبت سریع گزارش تماس با مخاطب</p>
            </div>
        </div>
    </div>

    {{-- Form --}}
    <form method="POST" action="{{ route('user.client-calls.quick-store') }}" class="space-y-3.5"
          @submit.prevent="handleSubmit($event)">
        @csrf

        {{-- Client Search --}}
        <div class="relative z-20">
            <label class="{{ $labelClass }}">مخاطب <span class="text-rose-500">*</span></label>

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
            <p class="text-[10px] text-rose-500 mt-1 font-semibold" x-show="submitError && !selectedClient" x-cloak>لطفاً یک مشتری را انتخاب کنید.</p>
        </div>

        {{-- Date & Time --}}
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="{{ $labelClass }}">تاریخ <span class="text-rose-500">*</span></label>
                <input type="text" name="call_date_jalali" data-jdp-only-date value="{{ $todayJalali }}" required
                       class="{{ $inputClass }} text-center">
            </div>
            <div>
                <label class="{{ $labelClass }}">ساعت <span class="text-rose-500">*</span></label>
                <input type="text" name="call_time" data-jdp-only-time value="{{ $currentTime }}" placeholder="14:30" required
                       class="{{ $inputClass }} text-center dir-ltr">
            </div>
        </div>

        {{-- Status & Reason --}}
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="{{ $labelClass }}">وضعیت <span class="text-rose-500">*</span></label>
                <x-ui.select
                    name="status"
                    :options="$statusMap"
                    value="done"
                    :searchable="false"
                    :clearable="false"
                    size="sm"
                />
            </div>
            <div>
                <label class="{{ $labelClass }}">موضوع <span class="text-rose-500">*</span></label>
                <input type="text" name="reason" placeholder="مثلاً: پیگیری فاکتور" required class="{{ $inputClass }}">
            </div>
        </div>

        {{-- Result --}}
        <div>
            <label class="{{ $labelClass }}">نتیجه تماس <span class="text-rose-500">*</span></label>
            <textarea name="result" rows="2" required class="{{ $inputClass }} resize-none"
                      placeholder="خلاصه مکالمه..."></textarea>
        </div>

        {{-- Submit --}}
        <div class="pt-1">
            <button type="submit" :disabled="submitting"
                    class="w-full flex items-center justify-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 py-2.5 text-xs font-black text-white shadow-xs shadow-indigo-600/20 transition-all active:scale-95 disabled:opacity-60 cursor-pointer">
                <span x-show="!submitting">ثبت تماس</span>
                <span x-show="submitting" x-cloak class="flex items-center gap-2">
                    <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span>در حال پردازش...</span>
                </span>
            </button>
        </div>
    </form>

    {{-- Followup Prompt --}}
    <div x-show="showFollowupPrompt" x-transition.opacity x-cloak class="absolute inset-x-0 bottom-0 px-1 pb-1 z-30">
        <div class="rounded-2xl border border-amber-200 bg-amber-50/95 shadow-xl dark:border-amber-800 dark:bg-amber-950/95 text-xs text-amber-900 dark:text-amber-50 p-3.5 space-y-2">
            <p class="font-bold">
                تماس برای <span x-text="followupClientLabel"></span> با موفقیت ثبت شد.
            </p>
            <p class="text-[11px] text-amber-800/80 dark:text-amber-200/80">
                اگر نیاز است بعداً پیگیری انجام شود، می‌توانید همین حالا پیگیری ثبت کنید.
            </p>
            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" @click="dismissFollowupPrompt()"
                        class="px-2.5 py-1.5 rounded-xl border border-amber-200 text-[11px] font-bold text-amber-800 bg-white/70 hover:bg-amber-100 dark:border-amber-700 dark:bg-amber-900/40 dark:text-amber-100 transition-colors cursor-pointer">
                    بعداً
                </button>
                <button type="button" @click="openFollowup()"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-[11px] font-bold shadow-xs transition-all cursor-pointer">
                    <span>ثبت پیگیری</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function clientCallsQuickWidget() {
        return {
            searchQuery: '',
            results: [],
            loading: false,
            showResults: false,
            selectedClient: null,
            submitError: false,
            submitting: false,
            showFollowupPrompt: false,
            followupUrl: null,
            followupClientLabel: '',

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

            openFollowup() {
                if (this.followupUrl) {
                    window.open(this.followupUrl, '_blank');
                }
                this.showFollowupPrompt = false;
            },

            dismissFollowupPrompt() {
                this.showFollowupPrompt = false;
            },

            async handleSubmit(event) {
                this.submitError = false;

                if (!this.selectedClient) {
                    this.submitError = true;
                    this.notify('error', 'لطفاً مشتری را انتخاب کنید');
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
                    this.notify('success', data.message || 'تماس با موفقیت ثبت شد');

                    if (data.followup_url) {
                        this.followupUrl = data.followup_url;
                        this.followupClientLabel = this.selectedClient?.full_name || this.selectedClient?.username || '';
                        this.showFollowupPrompt = true;
                    }

                    form.reset();
                    form.call_date_jalali.value = '{{ $todayJalali }}';
                    form.call_time.value = '{{ $currentTime }}';
                } catch (e) {
                    this.notify('error', 'خطا در عملیات. مجدد تلاش کنید.');
                } finally {
                    this.submitting = false;
                }
            }
        };
    }
</script>

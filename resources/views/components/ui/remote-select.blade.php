@props([
    'url',                                  // JSON endpoint: ?q=&page=&per_page= → { data: [...], has_more? }
    'perPage' => 10,
    'placeholder' => 'انتخاب کنید...',
    'searchPlaceholder' => 'جستجو (حداقل ۲ حرف)...',
    'emptyText' => 'موردی یافت نشد.',
    'selectedExpr' => 'null',               // Alpine expression → the selected row object (or null)
])

{{--
    Searchable select that loads its options from the server in pages:
    opening it loads the latest rows; scrolling near the end loads the next page;
    typing searches on the server (2+ letters, debounced). Picking a row fires
    `option-selected` with { value, label, raw }.
--}}
<div x-data="{
        open: false, q: '', items: [], page: 0, hasMore: true, loading: false, error: false, _ctrl: null,
        url: @js($url), perPage: {{ (int) $perPage }},
        label(r) { return r ? (r.label || ((r.name || '') + (r.company_name ? ' (' + r.company_name + ')' : ''))) : '' },
        sub(r) { return r ? (r.mobile || r.email || '') : '' },
        toggle() { this.open = !this.open; if (this.open) { if (!this.page) this.load(true); this.$nextTick(() => this.$refs.q.focus()); } },
        onSearch() { const t = this.q.trim(); if (t.length === 1) return; this.load(true); },
        onScroll(e) { const el = e.target; if (el.scrollTop + el.clientHeight >= el.scrollHeight - 40) this.load(false); },
        async load(reset) {
            if (reset) { this._ctrl?.abort(); this.items = []; this.page = 0; this.hasMore = true; this.loading = false; }
            if (this.loading || !this.hasMore) return;
            this.loading = true; this.error = false;
            const ctrl = this._ctrl = new AbortController();
            const params = new URLSearchParams({ q: this.q.trim(), page: this.page + 1, per_page: this.perPage });
            try {
                const res = await fetch(this.url + (this.url.includes('?') ? '&' : '?') + params, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin', signal: ctrl.signal,
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const json = await res.json();
                const rows = Array.isArray(json?.data) ? json.data : (Array.isArray(json) ? json : []);
                const seen = new Set(this.items.map(r => String(r.id ?? r.value)));
                const fresh = rows.filter(r => !seen.has(String(r.id ?? r.value)));
                this.items.push(...fresh);
                this.page++;
                // stop when the server says so, or when a page brings nothing new (endpoint without paging)
                this.hasMore = (json?.has_more ?? rows.length >= this.perPage) && fresh.length > 0;
            } catch (e) {
                if (e?.name !== 'AbortError') this.error = true;
            } finally {
                if (this._ctrl === ctrl) this.loading = false;
            }
        },
        pick(r) {
            this.open = false;
            this.$dispatch('option-selected', r ? { value: String(r.id ?? r.value), label: this.label(r), raw: r } : null);
        },
     }"
     @click.outside="open = false" @keydown.escape="open = false"
     {{ $attributes->merge(['class' => 'relative w-full']) }} :class="open && 'z-50'">

    <button type="button" @click="toggle()" :aria-expanded="open"
            class="w-full min-h-[38px] sm:min-h-[42px] px-3 sm:px-3.5 py-1.5 sm:py-2 text-xs sm:text-sm rounded-xl border border-gray-200/80 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700/60 flex items-center justify-between gap-2 cursor-pointer transition-all hover:border-indigo-400 text-start">
        <span class="truncate" :class="{{ $selectedExpr }} ? 'font-bold text-gray-900 dark:text-white' : 'text-gray-400'"
              x-text="{{ $selectedExpr }} ? label({{ $selectedExpr }}) : @js($placeholder)"></span>
        <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div x-show="open" x-cloak x-transition.opacity.duration.150ms
         class="absolute inset-x-0 top-full mt-2 rounded-2xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-xl overflow-hidden">
        <div class="p-2 border-b border-gray-100 dark:border-gray-700/50">
            <input x-ref="q" type="text" x-model="q" @input.debounce.350ms="onSearch()" placeholder="{{ $searchPlaceholder }}"
                   class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 px-3 py-2 text-xs text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
        </div>
        <ul class="max-h-64 overflow-y-auto p-1.5 space-y-0.5" @scroll.passive="onScroll($event)" role="listbox">
            <template x-for="r in items" :key="r.id ?? r.value">
                <li>
                    <button type="button" @click="pick(r)" role="option"
                            class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-start hover:bg-indigo-50 dark:hover:bg-indigo-950/40 cursor-pointer">
                        <span class="size-7 rounded-lg bg-indigo-100 text-indigo-600 dark:bg-indigo-900/50 dark:text-indigo-300 flex items-center justify-center text-xs font-bold shrink-0"
                              x-text="(label(r) || '•').charAt(0)"></span>
                        <span class="min-w-0">
                            <span class="block truncate text-xs font-bold text-gray-800 dark:text-gray-100" x-text="label(r)"></span>
                            <span class="block truncate text-[11px] text-gray-400 dir-ltr text-start" x-show="sub(r)" x-text="sub(r)"></span>
                        </span>
                    </button>
                </li>
            </template>
            <li x-show="loading" class="py-3 text-center text-xs text-gray-400">در حال بارگذاری...</li>
            <li x-show="error && !loading" class="py-3 text-center text-xs text-rose-500">خطا در دریافت اطلاعات.</li>
            <li x-show="!loading && !error && items.length === 0 && page > 0" class="py-3 text-center text-xs text-gray-400">{{ $emptyText }}</li>
        </ul>
    </div>
</div>

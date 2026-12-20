@if($addableModules->count() > 0)
    @php
        // Two views, one job each: "active" = what's on the order (remove only), "add" = what can still be added.
        $mgFeatIn = fn($m) => array_values(array_filter($m['features'] ?? [], fn($f) => !empty($f['already_in_order'])));
        $mgFeatOut = fn($m) => array_values(array_filter($m['features'] ?? [], fn($f) => empty($f['already_in_order'])));

        $mgActive = $addableModules
            ->filter(fn($m) => !empty($m['already_in_order']) || count($mgFeatIn($m)) > 0)
            ->map(fn($m) => [
                'slug' => $m['slug'],
                'title' => $m['title'],
                'description' => $m['description'] ?? '',
                'in_order' => !empty($m['already_in_order']),
                'features' => array_map(fn($f) => ['key' => $f['key'], 'title' => $f['title']], $mgFeatIn($m)),
            ])->values();

        $mgAdd = $addableModules
            ->filter(fn($m) => empty($m['already_in_order']) || count($mgFeatOut($m)) > 0)
            ->map(fn($m) => [
                'slug' => $m['slug'],
                'title' => $m['title'],
                'description' => $m['description'] ?? '',
                'already_in_order' => !empty($m['already_in_order']),
                'cycle_price' => (int) ($m['cycle_price'] ?? 0),
                'features' => array_map(fn($f) => ['key' => $f['key'], 'title' => $f['title'], 'cycle_price' => (int) ($f['cycle_price'] ?? 0), 'already_in_order' => false], $mgFeatOut($m)),
            ])->values();

        $mgTrash = 'M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16';
        $mgCube = 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4';
        $mgSpin = '<svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>';
        $mgCur = '<span class="text-[0.75em] font-medium opacity-75">' . e($currencyLabel) . '</span>';
    @endphp
    <script>
        function orderModulesTab(activeMods, addMods) {
            return {
                activeMods, addMods,
                view: activeMods.length ? 'active' : 'add',
                q: '',
                limit: 12,
                bulk: false,
                init() {
                    this.$watch('q', () => this.limit = 12);
                    this.$watch('view', () => { this.q = ''; this.limit = 12; this.bulk = false; });
                    this.$watch('bulk', on => { if (!on) this.clearRemovalSelection(); });
                },
                hit(m) {
                    const q = this.q.trim().toLowerCase();
                    if (!q) return true;
                    return [m.title, m.slug, ...m.features.map(f => f.title)].join(' ').toLowerCase().includes(q);
                },
                get list() { return (this.view === 'active' ? this.activeMods : this.addMods).filter(m => this.hit(m)); },
                get shown() { return this.list.slice(0, this.limit); },
                money(v) { return this.toFa(Number(v || 0).toLocaleString('en-US')); },
                // Selecting a module for removal already covers its features, so drop them from the selection.
                toggleModRemoval(m) {
                    this.toggleRemoveSelection('module', m.slug, m.title);
                    if (this.isSelectedForRemoval(m.slug)) {
                        const keys = m.features.map(f => f.key);
                        this.selectedForRemoval = this.selectedForRemoval.filter(i => !(i.type === 'feature' && keys.includes(i.slug)));
                    }
                },
            };
        }
    </script>
    @php
        $mgNoDesc = 'ماژول استاندارد توسعه امکانات سفارش';
        $mgAccCls = 'bg-transparent! border-0! shadow-none! rounded-none! [&>div:first-child_button]:w-6! [&>div:first-child_button]:h-6! [&>div:first-child_button]:rounded-lg!';
        $mgAccHead = 'px-0! py-1! border-0! hover:bg-transparent!';
        $mgPlus = 'inline-flex items-center justify-center w-8 h-8 rounded-full border transition-colors cursor-pointer shrink-0';
    @endphp
    <div role="tabpanel" id="tabpanel-add_items" aria-labelledby="tab-add_items" x-show="activeTab === 'add_items'"
         x-data="addItemsManager()" x-cloak>
        <div x-data="orderModulesTab(@js($mgActive), @js($mgAdd))" class="space-y-5">

            <header class="{{ $sectionCard }} px-4 sm:px-6 py-3.5 sm:py-4 flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
                <h2 class="{{ $sectionTitle }}">
                    <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['box'] }}"/></svg>
                    <span>مدیریت ماژول‌ها و قابلیت‌های سفارش</span>
                </h2>
                <div class="ms-auto flex items-center gap-1.5 text-xs font-bold text-indigo-600 dark:text-indigo-400">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['cal'] }}"/></svg>
                    <span>دوره {{ $order->billing_cycle_label ?: reseller_duration_label($order->billing_cycle) }}</span>
                </div>
            </header>

            {{-- Toolbar above the cards: view switch, then bulk mode (active) or search (add) --}}
            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                <x-ui.segmented-button model="view" :options="[
                    'active' => ['label' => 'ماژول‌های فعال', 'badge' => $faNum($mgActive->count())],
                    'add' => ['label' => 'افزودن ماژول', 'badge' => $faNum($mgAdd->count())],
                ]"/>

                <div class="flex items-center gap-2 sm:ms-auto min-w-0">
                    <label class="relative flex-1 sm:w-64 min-w-0" x-show="view === 'add' ? addMods.length > 6 : activeMods.length > 6">
                        <span class="sr-only">جستجوی ماژول</span>
                        <svg class="absolute top-1/2 -translate-y-1/2 start-3 w-4 h-4 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                        <input type="search" x-model.debounce.200ms="q" placeholder="جستجوی ماژول یا قابلیت…"
                               class="w-full ps-9 pe-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs text-gray-800 dark:text-gray-100 placeholder:text-[11px] placeholder:text-gray-400 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                    </label>
                    <div x-show="view === 'active' && activeMods.length > 0"
                         class="px-3 py-2 rounded-xl border bg-white dark:bg-gray-800 transition-colors shrink-0"
                         :class="bulk ? 'border-rose-200 dark:border-rose-800/60' : 'border-gray-200 dark:border-gray-700'">
                        <x-ui.checkbox color="rose" size="sm" label="انتخاب چندتایی" checked-expr="bulk" x-on:change="bulk = $event.target.checked"/>
                    </div>
                </div>
            </div>

            {{-- Bulk removal dock --}}
            <div x-show="selectedForRemoval.length > 0" x-cloak
                 x-transition:enter="transition cubic-bezier(0.16, 1, 0.3, 1) duration-300 transform"
                 x-transition:enter-start="opacity-0 translate-y-10 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-200 transform"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100" x-transition:leave-end="opacity-0 translate-y-10 scale-95"
                 class="fixed bottom-[4.5rem] md:bottom-1 left-1/2 -translate-x-1/2 z-40 w-[calc(100%-2rem)] max-w-xl" style="display: none;">
                <div class="bg-white/95 dark:bg-gray-900/95 backdrop-blur-xl rounded-2xl sm:rounded-3xl border border-gray-200/90 dark:border-gray-800 shadow-2xl shadow-rose-950/15 dark:shadow-black/70 ring-1 ring-rose-500/20 dark:ring-rose-500/30 p-3 sm:p-4 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2 min-w-0">
                        <button type="button" @click="clearRemovalSelection()" title="لغو انتخاب" aria-label="لغو انتخاب"
                                class="inline-flex items-center justify-center w-8 h-8 rounded-full text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors cursor-pointer shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                        <span class="font-black text-xs sm:text-sm text-gray-900 dark:text-white" x-text="'حذف ' + toFa(selectedForRemoval.length) + ' مورد'"></span>
                    </div>
                    <button type="button" @click="promptBulkRemove()"
                            class="inline-flex items-center gap-1.5 px-4 sm:px-5 py-2 sm:py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-xs transition cursor-pointer shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $mgTrash }}"/></svg>
                        <span class="sm:hidden">حذف</span>
                        <span class="max-sm:hidden">حذف موارد انتخاب‌شده</span>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- Module list --}}
                <div class="min-w-0 space-y-4" :class="view === 'add' ? 'lg:col-span-7 xl:col-span-8' : 'lg:col-span-12'">

                    @if($mgActive->isEmpty())
                        <x-ui.empty-state x-show="view === 'active'" title="هنوز ماژولی روی این سفارش فعال نیست" description="از بخش «افزودن ماژول» ماژول یا قابلیت اضافه کنید."/>
                    @endif
                    @if($mgAdd->isEmpty())
                        <x-ui.empty-state x-show="view === 'add'" x-cloak title="همه ماژول‌ها روی این سفارش فعال است" description="ماژول یا قابلیتی برای افزودن باقی نمانده است."/>
                    @endif
                    <div x-show="q.trim() !== '' && list.length === 0" x-cloak
                         class="py-10 px-6 text-center rounded-2xl border border-dashed border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-500 dark:text-gray-400">
                        نتیجه‌ای برای «<span x-text="q.trim()"></span>» پیدا نشد.
                    </div>

                    {{-- ACTIVE: one remove action per item; checkboxes only in bulk mode --}}
                    <ul x-show="view === 'active'" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3.5 sm:gap-4">
                        <template x-for="m in (view === 'active' ? shown : [])" :key="'a-' + m.slug">
                            <li class="rounded-2xl border p-4 flex flex-col gap-3 transition-colors min-w-0"
                                :class="isSelectedForRemoval(m.slug) ? 'border-rose-300 dark:border-rose-800/70 bg-rose-50/40 dark:bg-rose-950/15' : 'border-gray-200/80 dark:border-gray-700/80 bg-white dark:bg-gray-800'">
                                <div class="flex items-start gap-3">
                                    <template x-if="bulk && m.in_order">
                                        <span class="pt-0.5">
                                            <x-ui.checkbox color="rose" size="sm" checked-expr="isSelectedForRemoval(m.slug)" x-on:change="toggleModRemoval(m)" x-bind:aria-label="'انتخاب ' + m.title"/>
                                        </span>
                                    </template>
                                    <svg class="w-5 h-5 mt-0.5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $mgCube }}"/></svg>
                                    <div class="min-w-0 flex-1">
                                        <h4 class="font-black text-sm text-gray-900 dark:text-white break-words" x-text="m.title"></h4>
                                        <span class="block text-[11px] text-gray-400 dark:text-gray-500 truncate text-right mt-0.5" dir="ltr" x-text="m.slug"></span>
                                    </div>
                                    <template x-if="!bulk && m.in_order">
                                        <x-ui.action-button variant="rose" title="حذف این ماژول از سفارش" x-on:click="promptRemoveActiveItem('module', m.slug, m.title)">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $mgTrash }}"/></svg>
                                        </x-ui.action-button>
                                    </template>
                                    <template x-if="!m.in_order">
                                        <x-ui.badge variant="gray" class="shrink-0">فقط قابلیت</x-ui.badge>
                                    </template>
                                </div>

                                <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed line-clamp-2" x-text="m.description || @js($mgNoDesc)"></p>

                                <div x-show="m.features.length" class="mt-auto pt-2 border-t border-gray-100 dark:border-gray-700/60">
                                    <x-ui.accordion-card variant="neutral" :class="$mgAccCls" :header-class="$mgAccHead" body-class="pt-2">
                                        <x-slot:heading>
                                            <span class="text-[11px] font-bold text-gray-600 dark:text-gray-300" x-text="'قابلیت‌های فعال (' + toFa(m.features.length) + ')'"></span>
                                            <span x-show="isSelectedForRemoval(m.slug)" class="ms-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">· همراه ماژول حذف می‌شوند</span>
                                        </x-slot:heading>
                                        <ul class="space-y-1 max-h-52 overflow-y-auto scrollbar-thin pe-1">
                                            <template x-for="f in m.features" :key="f.key">
                                                <li class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs min-w-0"
                                                    :class="isSelectedForRemoval(m.slug) ? 'opacity-50 line-through' : (isSelectedForRemoval(f.key) ? 'bg-rose-50 dark:bg-rose-950/30 text-rose-800 dark:text-rose-300' : 'bg-gray-50 dark:bg-gray-900/40 text-gray-700 dark:text-gray-300')">
                                                    <template x-if="bulk && !isSelectedForRemoval(m.slug)">
                                                        <x-ui.checkbox color="rose" size="sm" checked-expr="isSelectedForRemoval(f.key)" x-on:change="toggleRemoveSelection('feature', f.key, f.title)" x-bind:aria-label="'انتخاب ' + f.title"/>
                                                    </template>
                                                    <template x-if="!bulk || isSelectedForRemoval(m.slug)">
                                                        <svg class="w-3.5 h-3.5 text-emerald-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                    </template>
                                                    <span class="flex-1 min-w-0 break-words font-bold" x-text="f.title"></span>
                                                    <button type="button" x-show="!bulk" @click="promptRemoveActiveItem('feature', f.key, f.title)" :title="'حذف قابلیت ' + f.title" :aria-label="'حذف قابلیت ' + f.title"
                                                            class="p-1 -m-1 rounded-md text-gray-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition cursor-pointer shrink-0">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                    </button>
                                                </li>
                                            </template>
                                        </ul>
                                    </x-ui.accordion-card>
                                </div>
                            </li>
                        </template>
                    </ul>

                    {{-- ADD: only items not on the order yet; + turns into ✓ when added to the cart --}}
                    <ul x-show="view === 'add'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                        <template x-for="m in (view === 'add' ? shown : [])" :key="'n-' + m.slug">
                            <li class="rounded-2xl border p-4 flex flex-col gap-3 transition-colors min-w-0"
                                :class="isSelected(m.slug) ? 'border-indigo-400 dark:border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/25' : 'border-gray-200/80 dark:border-gray-700/80 bg-white dark:bg-gray-800'">
                                <div class="flex items-start gap-3">
                                    <template x-if="!m.already_in_order">
                                        <button type="button" @click="toggleModule(m)" :aria-pressed="isSelected(m.slug).toString()"
                                                :aria-label="(isSelected(m.slug) ? 'برداشتن ' : 'افزودن ') + m.title" :title="isSelected(m.slug) ? 'برداشتن از سبد' : 'افزودن به سبد'"
                                                class="{{ $mgPlus }}"
                                                :class="isSelected(m.slug) ? 'bg-indigo-600 border-indigo-600 text-white hover:bg-indigo-700' : 'border-indigo-200 dark:border-indigo-800/60 text-indigo-600 dark:text-indigo-400 bg-white dark:bg-gray-800 hover:bg-indigo-50 dark:hover:bg-indigo-950/40'">
                                            <svg x-show="!isSelected(m.slug)" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5"/></svg>
                                            <svg x-show="isSelected(m.slug)" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        </button>
                                    </template>
                                    <template x-if="m.already_in_order">
                                        <svg class="w-5 h-5 mt-0.5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $mgCube }}"/></svg>
                                    </template>
                                    <div class="min-w-0 flex-1">
                                        <h4 class="font-black text-sm text-gray-900 dark:text-white break-words" x-text="m.title"></h4>
                                        <span class="block text-[11px] text-gray-400 dark:text-gray-500 truncate text-right mt-0.5" dir="ltr" x-text="m.slug"></span>
                                    </div>
                                    <div class="shrink-0 text-xs font-black text-gray-900 dark:text-white tabular-nums">
                                        <template x-if="m.already_in_order"><x-ui.badge variant="emerald" :dot="true">فعال در سفارش</x-ui.badge></template>
                                        <template x-if="!m.already_in_order && m.cycle_price > 0"><span><span x-text="money(m.cycle_price)"></span> {!! $mgCur !!}</span></template>
                                        <template x-if="!m.already_in_order && m.cycle_price <= 0"><x-ui.badge variant="indigo">رایگان</x-ui.badge></template>
                                    </div>
                                </div>

                                <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed line-clamp-2" x-text="m.description || @js($mgNoDesc)"></p>

                                <div x-show="m.features.length" class="mt-auto pt-2 border-t border-gray-100 dark:border-gray-700/60">
                                    <x-ui.accordion-card variant="neutral" :class="$mgAccCls" :header-class="$mgAccHead" body-class="pt-2">
                                        <x-slot:heading>
                                            <span class="text-[11px] font-bold text-gray-600 dark:text-gray-300" x-text="(m.already_in_order ? 'قابلیت‌های قابل افزودن' : 'قابلیت‌های اختیاری') + ' (' + toFa(m.features.length) + ')'"></span>
                                        </x-slot:heading>
                                        <ul class="space-y-1 max-h-52 overflow-y-auto scrollbar-thin pe-1">
                                            <template x-for="f in m.features" :key="f.key">
                                                <li class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs min-w-0"
                                                    :class="isSelected(f.key) ? 'bg-indigo-50 dark:bg-indigo-950/40' : 'bg-gray-50 dark:bg-gray-900/40'">
                                                    <button type="button" @click="toggleFeature(f, m.slug)" :aria-pressed="isSelected(f.key).toString()"
                                                            :aria-label="(isSelected(f.key) ? 'برداشتن ' : 'افزودن ') + f.title"
                                                            class="inline-flex items-center justify-center w-6 h-6 rounded-full border transition-colors cursor-pointer shrink-0"
                                                            :class="isSelected(f.key) ? 'bg-indigo-600 border-indigo-600 text-white' : 'border-indigo-200 dark:border-indigo-800/60 text-indigo-600 dark:text-indigo-400 bg-white dark:bg-gray-800 hover:bg-indigo-50'">
                                                        <svg x-show="!isSelected(f.key)" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5"/></svg>
                                                        <svg x-show="isSelected(f.key)" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                    </button>
                                                    <span class="flex-1 min-w-0 break-words font-bold text-gray-700 dark:text-gray-300" x-text="f.title"></span>
                                                    <span class="shrink-0 font-bold tabular-nums text-gray-700 dark:text-gray-300" x-show="f.cycle_price > 0"><span x-text="'+' + money(f.cycle_price)"></span> {!! $mgCur !!}</span>
                                                    <span class="shrink-0 text-[11px] text-gray-400" x-show="f.cycle_price <= 0">رایگان</span>
                                                </li>
                                            </template>
                                        </ul>
                                    </x-ui.accordion-card>
                                </div>
                            </li>
                        </template>
                    </ul>

                    <div x-show="list.length > limit" x-cloak class="flex justify-center">
                        <button type="button" @click="limit += 12"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700/60 text-xs font-bold text-gray-700 dark:text-gray-200 transition-colors cursor-pointer">
                            <span x-text="'نمایش بیشتر (' + toFa(list.length - limit) + ')'"></span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Cart: one panel for items, total, invoice choice and the single action --}}
                <aside id="add-items-summary-box" x-show="view === 'add'" x-cloak class="lg:col-span-5 xl:col-span-4 lg:sticky lg:top-6 min-w-0">
                    <section class="{{ $sectionCard }} overflow-hidden">
                        <div class="{{ $sectionHead }}">
                            <h3 class="{{ $sectionTitle }}">
                                <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['bag'] }}"/></svg>
                                <span>سبد افزودن</span>
                            </h3>
                            <x-ui.badge variant="indigo" class="shrink-0"><span x-text="toFa(selectedItems.length) + ' مورد'"></span></x-ui.badge>
                        </div>

                        <div class="p-4 sm:p-5 space-y-4">
                            <p x-show="selectedItems.length === 0"
                               class="py-6 px-4 rounded-xl border border-dashed border-gray-200 dark:border-gray-700 text-center text-xs font-bold text-gray-500 dark:text-gray-400">
                                هنوز موردی انتخاب نشده است.
                            </p>

                            <ul x-show="selectedItems.length > 0" class="space-y-1.5 max-h-64 overflow-y-auto scrollbar-thin pe-1">
                                <template x-for="item in selectedItems" :key="item.slug">
                                    <li class="flex items-center gap-2.5 p-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 text-xs min-w-0">
                                        <div class="min-w-0 flex-1">
                                            <span class="block font-bold text-gray-800 dark:text-gray-200 break-words" x-text="item.title"></span>
                                            <span class="block text-[11px] text-gray-400 mt-1" x-text="item.type === 'feature' ? 'قابلیت' : 'ماژول'"></span>
                                        </div>
                                        <span class="shrink-0 font-black tabular-nums text-gray-900 dark:text-white" x-show="item.price > 0"><span x-text="money(item.price)"></span> {!! $mgCur !!}</span>
                                        <span class="shrink-0 text-[11px] font-bold text-gray-400" x-show="!(item.price > 0)">رایگان</span>
                                        <button type="button" @click="removeItem(item.slug)" :aria-label="'برداشتن ' + item.title" title="برداشتن از سبد"
                                                class="p-1 rounded-lg text-gray-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition cursor-pointer shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </li>
                                </template>
                            </ul>

                            <div class="flex items-center justify-between gap-3 pt-3 border-t border-gray-100 dark:border-gray-700/60">
                                <span class="text-xs font-bold text-gray-600 dark:text-gray-300">جمع</span>
                                <span class="text-base sm:text-lg font-black tabular-nums text-gray-900 dark:text-white"><span x-text="formatTotal()"></span> {!! $mgCur !!}</span>
                            </div>

                            <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-gray-50 dark:bg-gray-900/40">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="text-xs font-bold text-gray-800 dark:text-gray-200">صدور فاکتور برای مشتری</span>
                                    <x-ui.info-tip title="صدور فاکتور برای مشتری"
                                                   text-expr="issueInvoice ? 'روشن: فاکتوری به مبلغ جمع برای مشتری صادر می‌شود تا آن را پرداخت کند.' : 'خاموش: اقلام همین حالا، بدون فاکتور و رایگان به سفارش افزوده می‌شوند.'"/>
                                </div>
                                <x-ui.toggle color="emerald" size="sm" x-model="issueInvoice" aria-label="صدور فاکتور برای مشتری"/>
                            </div>

                            <button type="button" @click="submitItems('{{ route('reseller.orders.add-items', $order->id) }}')"
                                    :disabled="!selectedItems.length || submitting"
                                    class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                                <span x-show="submitting" x-cloak>{!! $mgSpin !!}</span>
                                <span x-text="submitting ? (issueInvoice ? 'در حال صدور فاکتور…' : 'در حال افزودن…') : (issueInvoice ? 'صدور فاکتور' : 'افزودن رایگان به سفارش')"></span>
                                <span x-show="!submitting && issueInvoice && total > 0" class="tabular-nums">· <span x-text="formatTotal()"></span> {!! $mgCur !!}</span>
                            </button>
                        </div>
                    </section>
                </aside>
            </div>

            {{-- Mobile: compact bar while the cart is off-screen --}}
            <div x-show="view === 'add' && selectedItems.length > 0 && !summaryInView && !removeModalOpen" x-cloak
                 x-transition.opacity.duration.200ms
                 class="lg:hidden sticky bottom-24 z-30 rounded-2xl bg-white/95 dark:bg-gray-800/95 backdrop-blur-md border border-gray-200/80 dark:border-gray-700/60 p-3 shadow-lg shadow-gray-200/40 dark:shadow-black/20">
                <div class="flex items-center justify-between gap-2.5">
                    <button type="button" @click="document.querySelector('#add-items-summary-box')?.scrollIntoView({ behavior: 'smooth', block: 'center' })"
                            class="min-w-0 flex-1 text-start cursor-pointer">
                        <span class="block text-xs font-bold text-gray-800 dark:text-white" x-text="toFa(selectedItems.length) + ' مورد در سبد'"></span>
                        <span class="block text-sm font-black tabular-nums text-gray-900 dark:text-white mt-0.5"><span x-text="formatTotal()"></span> {!! $mgCur !!}</span>
                    </button>
                    <button type="button" @click="document.querySelector('#add-items-summary-box')?.scrollIntoView({ behavior: 'smooth', block: 'center' })"
                            class="inline-flex items-center gap-1 h-10 px-3.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer shrink-0">
                        <span>مشاهده سبد</span>
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                </div>
            </div>

            {{-- Confirm removal (single or bulk) --}}
            <x-ui.modal show="removeModalOpen" close="!removing && (removeModalOpen = false)">
                <div class="flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-gray-700">
                    <svg class="w-6 h-6 text-rose-600 dark:text-rose-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $mgTrash }}"/></svg>
                    <div class="min-w-0">
                        <h3 class="text-base font-black text-gray-900 dark:text-white break-words" x-text="itemsToRemove.length > 1 ? ('حذف ' + toFa(itemsToRemove.length) + ' مورد از سفارش') : ('حذف ' + (itemsToRemove[0]?.type === 'module' ? 'ماژول' : 'قابلیت') + ' ' + (itemsToRemove[0]?.title || ''))"></h3>
                    </div>
                </div>

                <ul x-show="itemsToRemove.length > 1" class="space-y-1.5 max-h-40 overflow-y-auto scrollbar-thin pe-1">
                    <template x-for="item in itemsToRemove" :key="item.slug">
                        <li class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 text-xs">
                            <span class="font-bold text-gray-800 dark:text-gray-200 min-w-0 break-words" x-text="item.title"></span>
                            <span class="text-[11px] text-gray-500 dark:text-gray-400 shrink-0" x-text="item.type === 'module' ? 'ماژول' : 'قابلیت'"></span>
                        </li>
                    </template>
                </ul>

                <ul class="p-3.5 rounded-xl bg-rose-50/60 dark:bg-rose-950/20 border border-rose-100 dark:border-rose-900/40 text-rose-800 dark:text-rose-300 text-xs leading-relaxed font-bold space-y-1.5 list-disc ps-5">
                    <li>دسترسی این موارد بلافاصله از سفارش و سامانه متصل به آن برداشته می‌شود.</li>
                    <li x-show="itemsToRemove.some(i => i.type === 'module')">قابلیت‌های ماژول‌های حذف‌شده هم برداشته می‌شوند.</li>
                    <li>مبلغی به مشتری بازگردانده یا به حساب او منظور نمی‌شود.</li>
                </ul>

                <div class="pt-1 flex items-center justify-end gap-2.5">
                    <button type="button" @click="removeModalOpen = false" :disabled="removing"
                            class="px-5 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs font-bold transition-colors cursor-pointer disabled:opacity-50">انصراف</button>
                    <button type="button" @click="confirmRemoveActiveItems('{{ route('reseller.orders.remove-item', $order->id) }}')" :disabled="removing"
                            class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-50 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer flex items-center gap-2">
                        <span x-show="removing" x-cloak>{!! $mgSpin !!}</span>
                        <span x-text="removing ? 'در حال حذف…' : 'حذف از سفارش'"></span>
                    </button>
                </div>
            </x-ui.modal>
        </div>
    </div>
@endif

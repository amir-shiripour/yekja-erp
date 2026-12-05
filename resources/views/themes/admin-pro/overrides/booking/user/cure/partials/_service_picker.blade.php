@if(!$isReadOnly)
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
        <div class="px-4 sm:px-6 pt-4 sm:pt-5 pb-3.5 border-b border-gray-100 dark:border-gray-700/60 space-y-3.5">
            <div class="flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white flex items-center gap-2 flex-wrap">
                            <span>انتخاب سرویس درمانی</span>
                            <span x-show="servicePlanCounts && Object.keys(servicePlanCounts).length > 0"
                                  class="text-[11px] text-indigo-600 dark:text-indigo-400 font-bold bg-indigo-50 dark:bg-indigo-950/40 px-2.5 py-0.5 rounded-full">
                                <span x-text="Object.keys(servicePlanCounts).length"></span> سرویس در طرح
                            </span>
                        </h2>
                        <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-0.5">ابتدا سرویس مورد نظر را انتخاب کرده و در صورت نیاز دندان‌ها و برندها را تنظیم کنید</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 flex-1 sm:flex-initial justify-end">
                    <div class="hidden sm:flex items-center gap-1.5">
                        <button type="button" @click="scrollServices('right')" title="اسکرول به راست"
                                class="w-9 h-9 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/50 text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-950/30 flex items-center justify-center transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </button>
                        <button type="button" @click="scrollServices('left')" title="اسکرول به چپ"
                                class="w-9 h-9 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/50 text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-950/30 flex items-center justify-center transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                    </div>
                    <div class="relative flex-1 sm:flex-initial sm:w-56">
                        <svg class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input x-model="serviceSearch" type="text" placeholder="جستجوی سرویس…"
                               class="w-full h-10 sm:h-11 pr-10 pl-3.5 text-xs sm:text-sm font-medium rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 text-gray-900 dark:text-white placeholder-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition-all"/>
                    </div>
                </div>
            </div>

            @if(count($categories ?? []) > 1)
                <div dir="rtl" class="flex flex-row justify-start gap-2 overflow-x-auto sc-thin pb-1" style="direction: rtl !important; touch-action: pan-x pan-y; -webkit-overflow-scrolling: touch; overscroll-behavior-x: contain;">
                    <button type="button" @click="setCategoryFilter(null)"
                            :class="filterCategory === null ? 'bg-indigo-600 text-white shadow-xs' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600'"
                            class="px-3.5 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap transition-all shrink-0 cursor-pointer">
                        همه دسته‌ها
                    </button>
                    @foreach($categories ?? [] as $cat)
                        <button type="button" @click="setCategoryFilter({{ $cat->id }})"
                                :class="filterCategory === {{ $cat->id }} ? 'bg-indigo-600 text-white shadow-xs' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600'"
                                class="px-3.5 py-1.5 rounded-xl text-xs font-bold whitespace-nowrap transition-all shrink-0 cursor-pointer">
                            {{ $cat->name }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div x-ref="serviceSlider"
             x-init="initServiceDrag($refs.serviceSlider)"
             dir="rtl"
             class="px-4 sm:px-6 py-4 flex flex-row justify-start items-stretch gap-3 overflow-x-auto sc-thin select-none cursor-grab active:cursor-grabbing"
             style="direction: rtl !important; text-align: right; touch-action: pan-x pan-y; -webkit-overflow-scrolling: touch; overscroll-behavior-x: contain;">
            <template x-for="service in filteredServices" :key="service.id">
                <div @click="selectService(service)"
                     :class="['svc-card flex flex-col justify-between', selectedService && selectedService.id === service.id ? 'svc-active' : '']">
                    <span x-show="servicePlanCounts[service.id]" class="svc-badge tabular-nums" x-text="servicePlanCounts[service.id]"></span>

                    <div>
                        <div class="flex items-start justify-between gap-2 mb-2.5">
                            <div :class="selectedService && selectedService.id === service.id ? 'bg-indigo-600' : (servicePlanCounts[service.id] ? 'bg-emerald-500' : 'bg-gray-200 dark:bg-gray-600')"
                                 class="w-6 h-6 rounded-full shrink-0 flex items-center justify-center transition-colors">
                                <svg x-show="selectedService && selectedService.id === service.id || servicePlanCounts[service.id]" class="w-3.5 h-3.5 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <div x-show="service.custom_prices?.tabs?.length > 0"
                                 class="flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200/70 dark:border-amber-700/40 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                <span class="text-[11px] text-amber-700 dark:text-amber-300 font-bold tabular-nums" x-text="(service.custom_prices?.tabs?.length || 0) + ' تب'"></span>
                            </div>
                        </div>

                        <p class="text-xs sm:text-sm font-black text-gray-800 dark:text-gray-100 leading-snug mb-1" x-text="service.name"></p>
                    </div>

                    <div class="mt-2 pt-2 border-t border-gray-200/60 dark:border-gray-700/60 flex items-center justify-between gap-1 text-[11px]">
                        <span class="text-gray-500 dark:text-gray-400 truncate" x-text="service.category_name || 'بدون دسته'"></span>
                        <span x-show="service.base_price > 0" class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums shrink-0" x-text="formatPrice(service.base_price)"></span>
                    </div>
                </div>
            </template>

            <template x-if="filteredServices.length === 0">
                <div class="flex-1 py-8 text-center text-xs sm:text-sm font-medium text-gray-400 dark:text-gray-500">
                    سرویسی با این فیلتر پیدا نشد
                </div>
            </template>
        </div>
    </div>
@endif

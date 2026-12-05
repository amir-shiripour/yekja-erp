{{-- Admin Pro Override: clients::user.clients.quick-widget --}}
@php
    $labelSingular = config('clients.labels.singular', 'مشتری');
    $labelPlural = config('clients.labels.plural', 'مشتریان');
    $quickFields = collect($schema['fields'] ?? [])->where('quick_create', true)->values();
    $formsSettingsUrl = (Route::has('user.settings.clients.forms') && auth()->user()?->can('clients.manage'))
        ? route('user.settings.clients.forms')
        : null;
@endphp

<div class="relative inline-block">
    <button x-data @click="$dispatch('client-quick-open')"
            type="button"
            title="ایجاد سریع {{ $labelSingular }}"
            aria-label="ایجاد سریع {{ $labelSingular }}"
            class="group inline-flex items-center justify-center gap-2 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 shadow-xs shadow-emerald-500/20 transition-all duration-200 text-xs sm:text-sm font-bold active:scale-95 cursor-pointer whitespace-nowrap">
        <svg class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110" fill="none" viewBox="0 0 24 24"
             stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
        </svg>
        <span class="hidden sm:inline">ایجاد سریع {{ $labelSingular }}</span>
    </button>

    {{-- Quick Create Modal (2026 Mobile Bottom-Sheet + Desktop Modal) --}}
    <div x-data="{
            open: false,
            modalDragging: false,
            modalDragY: 0,
            modalStartY: 0,
            openModal() {
                this.open = true;
                this.modalDragging = false;
                this.modalDragY = 0;
                document.body.style.overflow = 'hidden';
            },
            closeModal() {
                this.open = false;
                this.modalDragging = false;
                this.modalDragY = 0;
                document.body.style.overflow = '';
            },
            onModalTouchStart(e) {
                if (window.innerWidth >= 640) return;
                this.modalDragging = true;
                this.modalStartY = e.touches[0].clientY;
                this.modalDragY = 0;
            },
            onModalTouchMove(e) {
                if (!this.modalDragging) return;
                const dy = e.touches[0].clientY - this.modalStartY;
                this.modalDragY = dy > 0 ? dy : 0;
            },
            onModalTouchEnd() {
                if (!this.modalDragging) return;
                this.modalDragging = false;
                if (this.modalDragY > 110) {
                    this.closeModal();
                } else {
                    this.modalDragY = 0;
                }
            }
         }"
         x-on:client-quick-open.window="openModal()"
         x-on:client-quick-saved.window="closeModal(); window.toast?.success('پرونده «' + ($event.detail?.clientName || 'جدید') + '» با موفقیت ایجاد شد.', 'ایجاد سریع');"
         x-on:keydown.escape.window="if (open) closeModal()"
         x-show="open"
         x-cloak
         class="fixed inset-0 z-[90] flex items-end sm:items-center justify-center p-0 sm:p-4"
         aria-labelledby="quick-create-modal-title"
         role="dialog"
         aria-modal="true">

        <div x-show="open"
             x-transition:enter="transition-opacity ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             :style="modalDragging && modalDragY > 0 ? ('opacity: ' + Math.max(0, 1 - modalDragY / 320)) : ''"
             @click="closeModal()"
             class="fixed inset-0 bg-gray-950/55 backdrop-blur-[2px]"></div>

        <div x-show="open"
             x-transition:enter="transition-all duration-300 ease-[cubic-bezier(0.32,0.72,0,1)]"
             x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition-all duration-200 ease-[cubic-bezier(0.32,0,0.67,0)]"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
             :style="modalDragging && modalDragY > 0 ? ('transform: translateY(' + modalDragY + 'px); transition: none;') : ''"
             class="relative z-10 w-full sm:max-w-lg max-h-[90dvh] flex flex-col rounded-t-3xl sm:rounded-3xl bg-white dark:bg-gray-800 border-t sm:border border-gray-200/90 dark:border-gray-700/60 shadow-2xl pb-[env(safe-area-inset-bottom)] sm:pb-0 will-change-transform overflow-hidden text-right text-gray-900 dark:text-gray-100">

            <div @touchstart="onModalTouchStart($event)"
                 @touchmove="onModalTouchMove($event)"
                 @touchend="onModalTouchEnd()"
                 class="pt-2.5 sm:pt-5 pb-3.5 px-4 sm:px-5 border-b border-gray-100 dark:border-gray-700/60 shrink-0 select-none touch-none sm:touch-auto">
                <div class="sm:hidden w-10 h-1 rounded-full bg-gray-300 dark:bg-gray-600 mx-auto mb-3"></div>
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div
                            class="w-10 h-10 rounded-2xl border bg-emerald-50 text-emerald-600 border-emerald-100 dark:bg-emerald-950/60 dark:text-emerald-400 dark:border-emerald-800/50 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <h3 id="quick-create-modal-title"
                                class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate">
                                ایجاد سریع {{ $labelSingular }}
                            </h3>
                        </div>
                    </div>

                    <button type="button" @click="closeModal()" aria-label="بستن"
                            class="w-8 h-8 rounded-xl bg-gray-100 dark:bg-gray-700/60 text-gray-500 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700 flex items-center justify-center transition-colors shrink-0 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            <form wire:submit.prevent="saveQuick" class="flex flex-col flex-1 min-h-0">
                <div data-filter-sheet class="p-4 sm:p-5 overflow-y-auto flex-1 space-y-4">
                    @if($errors->any())
                        <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/50 p-3 text-xs text-rose-700 dark:text-rose-300 space-y-1">
                            @foreach($errors->all() as $err)
                                <div class="flex items-center gap-1.5 font-medium">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>{{ $err }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($quickFields->isEmpty())
                        <x-ui.empty-state
                            title="فیلدی برای ایجاد سریع تنظیم نشده است"
                            description="برای استفاده از ایجاد سریع، ابتدا فیلدهای مورد نظر را در فرم‌ساز فعال کنید."
                            :actionLabel="$formsSettingsUrl ? 'تنظیم در فرم‌ساز' : null"
                            :actionUrl="$formsSettingsUrl"
                            class="border border-dashed border-gray-200 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30"
                        />
                    @else
                        @foreach($quickFields as $i => $field)
                            @php $fid = $field['id'] ?? "qf{$i}"; @endphp
                            <div wire:key="qc-{{ $fid }}" class="space-y-1.5">
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                    {{ $field['label'] ?? $fid }}
                                    @if(($field['required'] ?? false))
                                        <span class="text-rose-500">*</span>
                                    @endif
                                </label>
                                @include('clients::user.clients._quick-field', ['field' => $field, 'fid' => $fid])
                            </div>
                        @endforeach
                    @endif
                </div>

                {{-- Footer --}}
                <div
                    class="px-4 sm:px-5 py-3.5 border-t border-gray-100 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30 flex items-center justify-end gap-2 shrink-0">
                    <button type="button"
                            @click="closeModal()"
                            class="h-9 sm:h-10 px-4 rounded-xl text-xs font-bold border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                        انصراف
                    </button>

                    <button type="submit"
                            wire:loading.attr="disabled"
                            wire:target="saveQuick"
                            @if($quickFields->isEmpty()) disabled @endif
                            class="h-9 sm:h-10 px-5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs shadow-emerald-600/20 transition-all active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer inline-flex items-center justify-center gap-1.5">
                        <svg wire:loading.remove wire:target="saveQuick" class="w-4 h-4 shrink-0" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <svg wire:loading wire:target="saveQuick" class="w-4 h-4 animate-spin shrink-0" fill="none"
                             viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor"
                                  d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span wire:loading.remove wire:target="saveQuick">ثبت و ذخیره سریع</span>
                        <span wire:loading wire:target="saveQuick">در حال ذخیره...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div x-data="{
            open: false,
            username: '',
            password: '',
            copied: false,
            copyCredentials() {
                const text = 'user: ' + this.username + ' | pass: ' + this.password;
                if (navigator && navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text);
                } else {
                    const el = document.createElement('textarea');
                    el.value = text;
                    document.body.appendChild(el);
                    el.select();
                    document.execCommand('copy');
                    document.body.removeChild(el);
                }
                this.copied = true;
                window.toast?.success('نام کاربری و رمز عبور کپی شد.', 'کپی اطلاعات');
                setTimeout(() => this.copied = false, 2000);
            }
         }"
         x-on:client-password-created.window="open = true; username = $event.detail.username; password = $event.detail.password; copied = false;"
         x-on:keydown.escape.window="if (open) open = false">
        <div x-show="open"
             x-cloak
             class="fixed inset-0 z-[95] flex items-end sm:items-center justify-center p-0 sm:p-4"
             role="dialog"
             aria-modal="true">

            <div x-show="open"
                 x-transition:enter="transition-opacity ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="open = false"
                 class="fixed inset-0 bg-gray-950/55 backdrop-blur-[2px]"></div>

            <div x-show="open"
                 x-transition:enter="transition-all duration-300 ease-[cubic-bezier(0.32,0.72,0,1)]"
                 x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="transition-all duration-200 ease-[cubic-bezier(0.32,0,0.67,0)]"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
                 class="relative z-10 w-full sm:max-w-md max-h-[90dvh] flex flex-col rounded-t-3xl sm:rounded-3xl bg-white dark:bg-gray-800 border-t sm:border border-gray-200/90 dark:border-gray-700/60 shadow-2xl pb-[env(safe-area-inset-bottom)] sm:pb-0 overflow-hidden text-right text-gray-900 dark:text-gray-100">

                <div
                    class="pt-2.5 sm:pt-5 pb-3.5 px-4 sm:px-5 border-b border-gray-100 dark:border-gray-700/60 shrink-0">
                    <div class="sm:hidden w-10 h-1 rounded-full bg-gray-300 dark:bg-gray-600 mx-auto mb-3"></div>
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div
                                class="w-10 h-10 rounded-2xl border bg-amber-50 text-amber-600 border-amber-100 dark:bg-amber-950/60 dark:text-amber-400 dark:border-amber-800/50 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate">
                                    اطلاعات ورود {{ $labelSingular }}
                                </h3>
                                <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                                    نمایش یک‌بارمصرف جهت ارسال به کاربر
                                </p>
                            </div>
                        </div>

                        <button type="button" @click="open = false" aria-label="بستن"
                                class="w-8 h-8 rounded-xl bg-gray-100 dark:bg-gray-700/60 text-gray-500 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700 flex items-center justify-center transition-colors shrink-0 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                 stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="p-4 sm:p-5 space-y-3 overflow-y-auto">
                    <div
                        class="rounded-2xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-100 dark:border-amber-800/40 p-3 text-xs text-amber-800 dark:text-amber-300 leading-relaxed font-medium">
                        این اطلاعات فقط یک‌بار نمایش داده می‌شود. لطفاً پیش از بستن پنجره آن را کپی کنید.
                    </div>

                    <div
                        class="flex items-center justify-between gap-2 bg-gray-50/90 dark:bg-gray-900/50 rounded-2xl px-3.5 py-2.5 border border-gray-100 dark:border-gray-700/60">
                        <span class="text-xs font-bold text-gray-500 dark:text-gray-400">نام کاربری</span>
                        <span class="font-mono text-xs font-black text-gray-900 dark:text-gray-100 dir-ltr"
                              x-text="username"></span>
                    </div>

                    <div
                        class="flex items-center justify-between gap-2 bg-gray-50/90 dark:bg-gray-900/50 rounded-2xl px-3.5 py-2.5 border border-gray-100 dark:border-gray-700/60">
                        <span class="text-xs font-bold text-gray-500 dark:text-gray-400">رمز عبور</span>
                        <span class="font-mono text-xs font-black text-rose-600 dark:text-rose-400 dir-ltr"
                              x-text="password"></span>
                    </div>

                    <button type="button"
                            @click="copyCredentials()"
                            class="w-full h-10 inline-flex items-center justify-center gap-2 px-4 rounded-xl text-xs font-bold transition-all active:scale-95 cursor-pointer"
                            :class="copied ? 'bg-emerald-600 text-white' : 'bg-gray-900 text-white hover:bg-gray-800 dark:bg-gray-700 dark:hover:bg-gray-600'">
                        <svg x-show="!copied" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                        </svg>
                        <svg x-show="copied" x-cloak class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span x-text="copied ? 'اطلاعات ورود کپی شد' : 'کپی نام کاربری و رمز عبور'"></span>
                    </button>
                </div>

                <div
                    class="px-4 sm:px-5 py-3.5 border-t border-gray-100 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30 flex items-center justify-end gap-2 shrink-0">
                    <button type="button" @click="open = false"
                            class="h-9 sm:h-10 px-4 rounded-xl text-xs font-bold border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                        متوجه شدم
                    </button>
                    <button type="button" @click="window.location='{{ route('user.clients.index') }}'"
                            class="h-9 sm:h-10 px-4 rounded-xl text-xs font-bold bg-indigo-600 text-white hover:bg-indigo-700 shadow-xs shadow-indigo-600/20 transition-all active:scale-95 cursor-pointer">
                        رفتن به لیست {{ $labelPlural }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

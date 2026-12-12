@php
    $cancelUrl = route('user.contracts.cancel', $contract->id);

    // Void/cancel icon taken from the Services (Invoice) module so the action
    // reads the same everywhere in the panel.
    $voidIconPath = 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636';
@endphp

<div x-data="contractCancelModal(@js($cancelUrl), @js($contract->title))" class="inline-flex shrink-0">
    <x-ui.action-button type="button" variant="rose" size="md" label="لغو قرارداد" :responsive="true" @click="openModal()">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $voidIconPath }}"/>
        </svg>
    </x-ui.action-button>

    <x-ui.modal show="open" close="closeModal()" max-width="max-w-md sm:max-w-lg" z-index="z-[99998]" panel-class="text-start">
        <form x-ref="cancelForm" :action="cancelUrl" method="POST" class="hidden">
            @csrf
        </form>

        <div class="flex items-start gap-4">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400 border border-rose-100 dark:border-rose-800/50">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <h2 class="text-sm sm:text-base font-black leading-snug text-gray-900 dark:text-white">لغو قرارداد</h2>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 leading-relaxed truncate" x-text="contractTitle"></p>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-rose-50/70 dark:bg-rose-950/25 border border-rose-200/80 dark:border-rose-900/40 text-xs text-rose-900 dark:text-rose-200 leading-relaxed font-medium">
            با لغو قرارداد، طرف قرارداد دیگر امکان امضای آن را ندارد و وضعیت قرارداد «لغو شده» ثبت می‌شود.
            تا چند ثانیه پس از نگه‌داشتن دکمه، امکان بازگردانی وجود دارد.
        </div>

        {{-- STAGE: IDLE (cancel + hold-to-confirm) --}}
        <template x-if="stage === 'idle'">
            <div class="pt-4 border-t border-gray-100 dark:border-gray-700 grid grid-cols-2 gap-3">
                <button type="button"
                        @click="closeModal()"
                        class="inline-flex h-11 w-full items-center justify-center rounded-xl bg-gray-100 dark:bg-gray-700 px-4 text-xs font-bold text-gray-700 dark:text-gray-200 transition-colors hover:bg-gray-200 dark:hover:bg-gray-600 active:scale-[0.98]">
                    انصراف
                </button>

                <button type="button"
                        @pointerdown="startHold($event)"
                        @pointermove="handlePointerMove($event)"
                        @pointerup="cancelHold()"
                        @pointercancel="cancelHold()"
                        @lostpointercapture="cancelHold()"
                        @contextmenu.prevent
                        class="relative isolate inline-flex h-11 touch-none select-none items-center justify-center overflow-hidden rounded-xl border border-rose-200 dark:border-rose-900/40 bg-rose-50 dark:bg-rose-950/30 px-4 text-xs font-bold text-rose-700 dark:text-rose-300 transition-all active:scale-[0.98]">
                    <span class="relative flex items-center justify-center gap-2">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $voidIconPath }}"/>
                        </svg>
                        <span x-text="isHolding ? holdingText() : 'برای لغو، نگه دارید'"></span>
                    </span>

                    <span aria-hidden="true"
                          class="absolute inset-0 flex items-center justify-center gap-2 bg-rose-600 px-4 text-xs font-bold text-white pointer-events-none"
                          :style="overlayClipStyle">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $voidIconPath }}"/>
                        </svg>
                        <span x-text="holdingText()"></span>
                    </span>
                </button>
            </div>
        </template>

        {{-- STAGE: UNDO (draining countdown, mirrors the sub-account delete modal) --}}
        <template x-if="stage === 'undo'">
            <div class="pt-4 border-t border-gray-100 dark:border-gray-700">
                <div class="flex h-12 items-center justify-between gap-3 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/35 p-2 px-3.5"
                     role="status">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-400">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <p class="truncate font-bold text-gray-800 dark:text-gray-200 text-xs" x-text="undoNoticeText()"></p>
                    </div>

                    <button type="button"
                            @click="triggerUndo()"
                            class="relative isolate flex h-9 min-w-[6rem] shrink-0 items-center justify-center overflow-hidden rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 text-xs font-bold text-gray-800 dark:text-gray-100 transition-transform duration-150 active:scale-[0.97] shadow-xs">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a5 5 0 0 1 5 5v2m0 0l-3-3m3 3l3-3"/>
                            </svg>
                            <span>بازگردانی</span>
                        </span>

                        <span aria-hidden="true"
                              class="absolute inset-0 flex items-center justify-center gap-1.5 bg-gray-900 px-3 text-xs font-bold text-white dark:bg-gray-100 dark:text-gray-900 pointer-events-none"
                              :style="undoClipStyle">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a5 5 0 0 1 5 5v2m0 0l-3-3m3 3l3-3"/>
                            </svg>
                            <span>بازگردانی</span>
                        </span>
                    </button>
                </div>
            </div>
        </template>

        {{-- STAGE: EXECUTING (server in progress) --}}
        <template x-if="stage === 'executing'">
            <div class="pt-4 border-t border-gray-100 dark:border-gray-700">
                <div class="flex h-11 items-center justify-center gap-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-xs font-bold text-gray-700 dark:text-gray-200">
                    <svg class="w-4 h-4 animate-spin text-rose-600" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>در حال لغو قرارداد...</span>
                </div>
            </div>
        </template>
    </x-ui.modal>
</div>

<script>
    function contractCancelModal(cancelUrl, contractTitle) {
        return {
            open: false,
            stage: 'idle', // 'idle' | 'undo' | 'executing'
            cancelUrl: cancelUrl,
            contractTitle: contractTitle,

            // Hold-to-confirm state
            holdProgress: 0,
            isHolding: false,
            holdDuration: 1600,
            holdStartTime: null,
            animFrame: null,

            // Global release safety net (fixes hold continuing on its own when press starts on inner icon/text)
            globalCancelBound: false,
            globalCancelHandler: null,

            // Undo countdown state
            undoDuration: 5000,
            undoStartTime: null,
            undoProgress: 100,
            undoAnimFrame: null,

            openModal() {
                this.resetAll();
                this.open = true;
            },

            resetAll() {
                this.stage = 'idle';
                this.isHolding = false;
                this.holdProgress = 0;
                this.undoProgress = 100;
                this.unbindGlobalCancel();

                if (this.animFrame) cancelAnimationFrame(this.animFrame);
                if (this.undoAnimFrame) cancelAnimationFrame(this.undoAnimFrame);

                this.animFrame = null;
                this.undoAnimFrame = null;
                this.holdStartTime = null;
                this.undoStartTime = null;
            },

            closeModal() {
                if (this.stage === 'executing') return;
                this.resetAll();
                this.open = false;
            },

            // --- HOLD TO CONFIRM ---
            startHold(event) {
                if (this.stage !== 'idle' || this.isHolding) return;
                this.isHolding = true;

                try {
                    if (event.pointerId !== undefined && event.currentTarget && event.currentTarget.setPointerCapture) {
                        event.currentTarget.setPointerCapture(event.pointerId);
                    }
                } catch (e) {
                }

                this.bindGlobalCancel();
                this.holdStartTime = Date.now();

                const loop = () => {
                    if (!this.isHolding) return;

                    const elapsed = Date.now() - this.holdStartTime;
                    this.holdProgress = Math.min(100, (elapsed / this.holdDuration) * 100);

                    if (this.holdProgress >= 100) {
                        this.isHolding = false;

                        if (navigator.vibrate) {
                            try {
                                navigator.vibrate([30, 50, 30]);
                            } catch (e) {
                            }
                        }

                        this.enterUndoStage();
                    } else {
                        this.animFrame = requestAnimationFrame(loop);
                    }
                };

                this.animFrame = requestAnimationFrame(loop);
            },

            cancelHold() {
                this.unbindGlobalCancel();

                if (this.stage !== 'idle') return;

                this.isHolding = false;

                if (this.animFrame) {
                    cancelAnimationFrame(this.animFrame);
                    this.animFrame = null;
                }

                this.holdProgress = 0;
            },

            bindGlobalCancel() {
                if (this.globalCancelBound) return;

                this.globalCancelHandler = () => this.cancelHold();
                window.addEventListener('pointerup', this.globalCancelHandler, true);
                window.addEventListener('pointercancel', this.globalCancelHandler, true);
                window.addEventListener('blur', this.globalCancelHandler);
                this.globalCancelBound = true;
            },

            unbindGlobalCancel() {
                if (!this.globalCancelBound) return;

                window.removeEventListener('pointerup', this.globalCancelHandler, true);
                window.removeEventListener('pointercancel', this.globalCancelHandler, true);
                window.removeEventListener('blur', this.globalCancelHandler);
                this.globalCancelBound = false;
            },

            handlePointerMove(event) {
                if (!this.isHolding) return;

                const rect = event.currentTarget.getBoundingClientRect();
                const pad = 10;

                if (event.clientX < rect.left - pad || event.clientX > rect.right + pad
                    || event.clientY < rect.top - pad || event.clientY > rect.bottom + pad) {
                    this.cancelHold();
                }
            },

            // --- UNDO STAGE ---
            enterUndoStage() {
                this.stage = 'undo';
                this.undoStartTime = Date.now();
                this.undoProgress = 100;

                const loopUndo = () => {
                    if (this.stage !== 'undo') return;

                    const elapsed = Date.now() - this.undoStartTime;
                    const remaining = Math.max(0, this.undoDuration - elapsed);
                    this.undoProgress = (remaining / this.undoDuration) * 100;

                    if (remaining <= 0) {
                        this.submitCancel();
                    } else {
                        this.undoAnimFrame = requestAnimationFrame(loopUndo);
                    }
                };

                this.undoAnimFrame = requestAnimationFrame(loopUndo);
            },

            triggerUndo() {
                this.resetAll();

                if (window.showToast) {
                    try {
                        window.showToast('لغو قرارداد بازگردانی شد.', 'info');
                    } catch (e) {
                    }
                }
            },

            submitCancel() {
                if (this.undoAnimFrame) {
                    cancelAnimationFrame(this.undoAnimFrame);
                    this.undoAnimFrame = null;
                }

                this.unbindGlobalCancel();
                this.stage = 'executing';

                if (this.$refs.cancelForm) {
                    this.$refs.cancelForm.submit();
                }
            },

            // --- COMPUTED STYLES & TEXTS ---
            get overlayClipStyle() {
                const insetStart = 100 - this.holdProgress;

                return `clip-path: inset(0 0 0 ${insetStart}%);`;
            },

            get undoClipStyle() {
                // Draining countdown from 100% to 0%
                return `clip-path: inset(0 0 0 ${100 - this.undoProgress}%);`;
            },

            toPersianDigits(num) {
                if (num === null || num === undefined) return '';

                return String(num).replace(/[0-9]/g, (w) => '۰۱۲۳۴۵۶۷۸۹'[+w]);
            },

            holdingText() {
                return 'در حال لغو... ' + this.toPersianDigits(Math.round(this.holdProgress)) + '٪';
            },

            undoNoticeText() {
                const secondsLeft = Math.max(1, Math.ceil((this.undoProgress / 100) * (this.undoDuration / 1000)));

                return 'لغو قرارداد تا ' + this.toPersianDigits(secondsLeft) + ' ثانیه دیگر ثبت می‌شود';
            },
        };
    }
</script>

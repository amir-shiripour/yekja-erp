<div x-data="tenantDeleteModalComponent()" @keydown.escape.window="closeModal()">
<x-ui.modal id="tenant-delete-modal"
            show="open"
            close="closeModal()"
            z-index="z-[99998]"
            panel-class="text-start"
            role="dialog"
            aria-modal="true"
            aria-labelledby="tenant-delete-title"
            aria-describedby="tenant-delete-description"
            dir="rtl"
            @keydown.tab="trapFocus($event)">

    {{-- HEADER: subtle icon + title + one-line description --}}
    <div class="flex items-start gap-3 pb-4 border-b border-gray-100 dark:border-gray-700">
        <div class="shrink-0 text-rose-600 dark:text-rose-400 mt-0.5" aria-hidden="true">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
            </svg>
        </div>
        <div class="min-w-0 flex-1 space-y-1">
            <h2 id="tenant-delete-title"
                class="text-sm sm:text-base font-black leading-snug text-gray-900 dark:text-white">
                {{ __('resellerhub::messages.tenants.delete_title') }}
            </h2>
            <p id="tenant-delete-description"
               class="text-xs leading-relaxed text-gray-500 dark:text-gray-400">
                {{ __('resellerhub::messages.tenants.delete_description') }}
            </p>
        </div>
    </div>

    {{-- Tenant Summary: minimal neutral card --}}
    <div>
        <dl class="space-y-2.5 text-xs">
            <div class="flex items-center justify-between gap-3">
                <dt class="shrink-0 font-bold text-gray-500 dark:text-gray-400">
                    {{ __('resellerhub::messages.tenants.system') }}
                </dt>
                <dd class="min-w-0 truncate font-black text-gray-800 dark:text-gray-200"
                    x-text="tenant?.name || ''"></dd>
            </div>
            <div class="flex items-center justify-between gap-3">
                <dt class="shrink-0 font-bold text-gray-500 dark:text-gray-400">
                    {{ __('resellerhub::messages.tenants.subdomain') }}
                </dt>
                <dd class="min-w-0">
                    <code dir="ltr"
                          class="block truncate rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-xs font-bold text-indigo-600 dark:border-gray-700 dark:bg-gray-800 dark:text-indigo-400"
                          x-text="tenant?.subdomain || ''"></code>
                </dd>
            </div>
        </dl>
    </div>

    {{-- Destructive Warning: slim, subtle bar --}}
    <div
        class="flex items-start gap-2.5 rounded-xl border border-rose-200/80 bg-rose-50/70 px-3.5 py-3 text-xs leading-relaxed font-medium text-rose-800 dark:border-rose-900/40 dark:bg-rose-950/25 dark:text-rose-200">
        <svg class="mt-0.5 h-4 w-4 shrink-0 text-rose-500 dark:text-rose-400"
             fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
        </svg>
        <p>{{ __('resellerhub::messages.tenants.delete_warning_body') }}</p>
    </div>

    {{-- ACTION AREA --}}
    <div class="space-y-3 pt-1 mb-0!">

        {{-- STAGE IDLE: Cancel + Hold-To-Confirm --}}
        <template x-if="stage === 'idle'">
            <div class="grid grid-cols-2 gap-3">
                {{-- Cancel Button --}}
                <button type="button"
                        id="btn-tenant-cancel"
                        @click="closeModal()"
                        class="inline-flex h-11 w-full cursor-pointer items-center justify-center rounded-xl bg-gray-100 dark:bg-gray-700 px-4 text-xs font-bold text-gray-700 dark:text-gray-200 outline-none transition-colors hover:bg-gray-200 dark:hover:bg-gray-600 active:scale-[0.98] focus-visible:ring-4 focus-visible:ring-gray-400/20">
                    {{ __('resellerhub::messages.common.cancel') }}
                </button>

                {{-- Hold-To-Confirm Button (dual-layer clip-path fill, right-to-left in RTL) --}}
                <button type="button"
                        id="btn-tenant-hold-delete"
                        @pointerdown="startHold($event)"
                        @pointermove="handlePointerMove($event)"
                        @pointerup="cancelHold()"
                        @pointercancel="cancelHold()"
                        @contextmenu.prevent
                        class="relative isolate inline-flex h-11 w-full touch-none cursor-pointer select-none items-center justify-center overflow-hidden rounded-xl border border-rose-200 bg-rose-50 px-4 text-xs font-bold text-rose-700 transition-colors outline-none focus-visible:ring-2 focus-visible:ring-rose-500/60 dark:border-rose-900/40 dark:bg-rose-950/30 dark:text-rose-300"
                        :class="{ 'border-rose-600 bg-rose-600 text-white dark:border-rose-600 dark:bg-rose-600 dark:text-white': isHolding && holdProgress >= 100 }">

                    {{-- Base Layer (visible text) --}}
                    <span class="relative flex items-center justify-center gap-2">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        <span x-text="holdingProgressText()"></span>
                    </span>

                    {{-- Fill Layer (revealed via dynamic clip-path from right in RTL) --}}
                    <span aria-hidden="true"
                          class="hold-progress-bar pointer-events-none absolute inset-0 flex items-center justify-center gap-2 bg-rose-600 px-4 text-xs font-bold text-white"
                          :style="overlayClipStyle">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        <span x-text="holdingProgressText()"></span>
                    </span>
                </button>
            </div>
        </template>

        {{-- Inline error message (no alert popups) --}}
        <p x-cloak
           x-show="errorMessage"
           role="alert"
           class="text-center text-xs leading-relaxed text-rose-600 dark:text-rose-400 sm:text-[13px]"
           x-text="errorMessage"></p>
    </div>
</x-ui.modal>

{{-- Undo / deleting notice: dark bottom toast after the hold completes (the modal is closed by then) --}}
<div x-show="stage !== 'idle'" x-cloak style="display: none;"
     x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4"
     x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0 translate-y-4"
     class="fixed z-[99999] bottom-24 md:bottom-6 inset-x-4 sm:inset-x-auto sm:left-1/2 sm:-translate-x-1/2 sm:w-[26rem]"
     dir="rtl" role="status" aria-live="polite">
    <div class="flex items-center justify-between gap-3 rounded-2xl bg-gray-900 dark:bg-gray-950 border border-gray-800 shadow-2xl px-3.5 py-2.5 text-white">
        <template x-if="stage === 'undo'">
            <div class="flex w-full items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-2.5">
                    <span class="shrink-0 text-emerald-400">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </span>
                    <p class="truncate font-bold text-xs" x-text="undoNoticeText()"></p>
                </div>
                <button type="button" id="btn-tenant-undo" @click="triggerUndo()"
                        class="relative isolate flex h-8.5 min-w-20 cursor-pointer items-center justify-center overflow-hidden rounded-xl bg-white/10 hover:bg-white/15 px-3 font-bold text-white text-xs outline-none transition-transform duration-150 active:scale-[0.97] shrink-0">
                    <span class="flex items-center gap-1.5"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a5 5 0 0 1 5 5v2m0 0l-3-3m3 3l3-3"/></svg><span>لغو</span></span>
                    {{-- draining countdown layer --}}
                    <span aria-hidden="true" class="absolute inset-0 flex items-center justify-center gap-1.5 bg-white text-gray-900 px-3 text-xs font-bold pointer-events-none" :style="undoClipStyle"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a5 5 0 0 1 5 5v2m0 0l-3-3m3 3l3-3"/></svg><span>لغو</span></span>
                </button>
            </div>
        </template>
        <template x-if="stage === 'executing'">
            <div class="flex w-full items-center gap-2.5 py-1.5 text-xs font-bold">
                <svg class="w-4 h-4 animate-spin text-rose-400" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                <span>{{ __('resellerhub::messages.tenants.deleting_in_progress') }}</span>
            </div>
        </template>
    </div>
</div>
</div>

<script>
    function tenantDeleteModalComponent() {
        return {
            open: false,
            stage: 'idle', // 'idle' | 'undo' | 'executing'
            tenant: null,
            holdProgress: 0,
            isHolding: false,
            holdDuration: 1600, // 1.6 seconds
            holdStartTime: null,
            animFrame: null,

            // Undo countdown state
            undoDuration: 5000, // 5 seconds
            undoStartTime: null,
            undoProgress: 100, // 100% -> 0%
            undoTimer: null,
            undoAnimFrame: null,

            // Inline error message (shown inside the modal)
            errorMessage: '',

            i18n: {
                holdText: @json(__('resellerhub::messages.tenants.hold_to_confirm')),
                undoNotice: @json(__('resellerhub::messages.tenants.undo_notice', ['seconds' => ':seconds'])),
                undoCancelled: @json(__('resellerhub::messages.tenants.undo_cancelled')),
                serverError: @json(__('resellerhub::messages.common.server_connection_error')),
                defaultError: @json(__('resellerhub::messages.common.error')),
            },

            init() {
                window.openTenantDeleteModal = (data) => {
                    this.tenant = data;
                    this.resetAll();
                    this.open = true;
                    // Move initial focus to the cancel button once the template renders.
                    setTimeout(() => {
                        document.getElementById('btn-tenant-cancel')?.focus();
                    }, 120);
                };
            },

            resetAll() {
                this.stage = 'idle';
                this.isHolding = false;
                this.holdProgress = 0;
                this.undoProgress = 100;
                this.errorMessage = '';
                if (this.animFrame) cancelAnimationFrame(this.animFrame);
                if (this.undoAnimFrame) cancelAnimationFrame(this.undoAnimFrame);
                if (this.undoTimer) clearTimeout(this.undoTimer);
                this.animFrame = null;
                this.undoAnimFrame = null;
                this.undoTimer = null;
            },

            closeModal() {
                // only the open modal closes; Esc while the undo toast runs must not cancel the delete silently
                if (!this.open || this.stage !== 'idle') return;
                this.resetAll();
                this.open = false;
            },

            // --- ACCESSIBILITY: keep Tab focus trapped inside the dialog ---
            trapFocus(event) {
                if (!this.open) return;
                const root = document.getElementById('tenant-delete-modal');
                if (!root) return;

                const focusable = Array.from(
                    root.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')
                ).filter((el) => !el.disabled && el.offsetParent !== null);

                if (!focusable.length) return;

                const first = focusable[0];
                const last = focusable[focusable.length - 1];

                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            },

            // --- HOLD TO CONFIRM LOGIC (unchanged behavior) ---
            startHold(event) {
                if (this.stage !== 'idle' || this.isHolding) return;
                this.errorMessage = '';
                this.isHolding = true;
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
                if (this.stage !== 'idle') return;
                this.isHolding = false;
                if (this.animFrame) {
                    cancelAnimationFrame(this.animFrame);
                    this.animFrame = null;
                }
                this.holdProgress = 0;
            },

            handlePointerMove(event) {
                if (!this.isHolding) return;
                const rect = event.currentTarget.getBoundingClientRect();
                const pad = 10;
                if (event.clientX < rect.left - pad || event.clientX > rect.right + pad ||
                    event.clientY < rect.top - pad || event.clientY > rect.bottom + pad) {
                    this.cancelHold();
                }
            },

            // --- UNDO STAGE LOGIC (unchanged behavior) ---
            enterUndoStage() {
                this.stage = 'undo';
                this.open = false;
                this.undoStartTime = Date.now();
                this.undoProgress = 100;

                const loopUndo = () => {
                    if (this.stage !== 'undo') return;
                    const elapsed = Date.now() - this.undoStartTime;
                    const remaining = Math.max(0, this.undoDuration - elapsed);
                    this.undoProgress = (remaining / this.undoDuration) * 100;

                    if (remaining <= 0) {
                        this.executeFinalDelete();
                    } else {
                        this.undoAnimFrame = requestAnimationFrame(loopUndo);
                    }
                };

                this.undoAnimFrame = requestAnimationFrame(loopUndo);
            },

            triggerUndo() {
                this.resetAll();
                this.open = false;
                if (window.showToast) {
                    window.showToast(this.i18n.undoCancelled, 'info');
                }
            },

            executeFinalDelete() {
                this.stage = 'executing';

                fetch(this.tenant.delete_url, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                    .then(async (res) => {
                        const data = await res.json().catch(() => ({}));
                        if (res.ok && data.success) {
                            this.resetAll();
                            if (window.showToast) {
                                window.showToast(data.message, 'success');
                            }
                            setTimeout(() => {
                                if (window.location.pathname.includes('/tenants/')) {
                                    window.location.href = '{{ route('reseller.tenants.index') }}';
                                } else {
                                    window.location.reload();
                                }
                            }, 500);
                        } else {
                            this.stage = 'idle';
                            this.holdProgress = 0;
                            this.errorMessage = data.message || this.i18n.defaultError;
                            this.open = true;
                        }
                    })
                    .catch(() => {
                        this.stage = 'idle';
                        this.holdProgress = 0;
                        this.errorMessage = this.i18n.serverError;
                        this.open = true;
                    });
            },

            // --- COMPUTED STYLES & TEXTS ---
            get overlayClipStyle() {
                const insetStart = 100 - this.holdProgress;
                return `clip-path: inset(0 0 0 ${insetStart}%);`;
            },

            get undoClipStyle() {
                return `clip-path: inset(0 0 0 ${100 - this.undoProgress}%);`;
            },

            toPersianDigits(num) {
                if (num === null || num === undefined) return '';
                return String(num).replace(/[0-9]/g, (w) => ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'][+w]);
            },

            holdingProgressText() {
                // Fixed label while holding (no percentage).
                return this.i18n.holdText;
            },

            undoNoticeText() {
                const secondsLeft = Math.ceil((this.undoProgress / 100) * (this.undoDuration / 1000));
                return this.i18n.undoNotice.replace(':seconds', this.toPersianDigits(secondsLeft));
            }
        };
    }
</script>

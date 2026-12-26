<div x-data="subAccountDeleteModalComponent()" @keydown.escape.window="closeModal()">
<x-ui.modal id="subaccount-delete-modal"
            show="open"
            close="closeModal()"
            z-index="z-[99998]"
            max-width="max-w-md sm:max-w-lg"
            panel-class="text-start"
            role="dialog"
            aria-modal="true"
            aria-labelledby="subaccount-delete-title"
            dir="rtl">

    {{-- HEADER: Icon + Title & Warning Badge --}}
    <div class="flex items-start gap-3 pb-4 border-b border-gray-100 dark:border-gray-700">
        <div class="shrink-0 text-rose-600 dark:text-rose-400 mt-0.5">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
            </svg>
        </div>
        <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between gap-3">
                <h2 id="subaccount-delete-title" class="text-sm sm:text-base font-black leading-snug text-gray-900 dark:text-white">
                    <template x-if="subAccount && subAccount.tenants_count > 0">
                        <span>{{ __('resellerhub::messages.subaccounts.delete_title_with_tenants') }}</span>
                    </template>
                    <template x-if="!subAccount || subAccount.tenants_count === 0">
                        <span>{{ __('resellerhub::messages.subaccounts.delete_title') }}</span>
                    </template>
                </h2>
            </div>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 leading-relaxed"
               x-text="subAccountLabel()"></p>
        </div>
    </div>

    {{-- CASE 1: CONNECTED TENANTS DETAILS --}}
    <template x-if="subAccount && subAccount.tenants_count > 0">
        <div class="space-y-3.5 pt-1">
            <div class="space-y-2">
                <span class="text-xs font-bold text-gray-700 dark:text-gray-300 block"
                      x-text="connectedTenantsTitle()"></span>
                <div
                    class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/35 divide-y divide-gray-100 dark:divide-gray-700/50 p-1.5 text-xs">
                    {{-- no inner scroll: the first 6, the rest unfolds --}}
                    <template x-for="(t, i) in (subAccount?.tenants || [])" :key="t.id">
                        <div x-show="i < 6 || showAllTenants" x-collapse
                            class="px-3 py-2 rounded-lg flex items-center justify-between gap-3 hover:bg-white dark:hover:bg-gray-700/60 transition-colors">
                            <span class="shrink-0 max-w-1/2 font-black text-gray-800 dark:text-gray-200 wrap-anywhere"
                                  x-text="t.name || t.subdomain"></span>
                            <span
                                class="font-mono text-xs text-gray-500 dark:text-gray-400 dir-ltr min-w-0 break-all bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded-md"
                                x-text="t.subdomain"></span>
                        </div>
                    </template>
                    <template x-if="(subAccount?.tenants || []).length > 6">
                        <button type="button" @click="showAllTenants = !showAllTenants" :aria-expanded="showAllTenants.toString()"
                                class="w-full inline-flex items-center justify-center gap-1.5 py-2 rounded-lg font-bold text-gray-600 dark:text-gray-300 hover:bg-white dark:hover:bg-gray-700/60 transition-colors cursor-pointer">
                            <span x-text="showAllTenants ? 'نمایش کمتر' : 'نمایش بیشتر (' + toPersianDigits(subAccount.tenants.length - 6) + ')'"></span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-300" :class="showAllTenants && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Cascade Hard-Delete Alert --}}
            <div
                class="p-4 rounded-xl bg-rose-50/70 dark:bg-rose-950/25 border border-rose-200/80 dark:border-rose-900/40 text-xs text-rose-900 dark:text-rose-200 leading-relaxed font-medium flex items-start gap-3">
                <svg class="w-5 h-5 shrink-0 text-rose-500 mt-0.5" fill="none" viewBox="0 0 24 24"
                     stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div class="leading-relaxed">
                    <span>{{ __('resellerhub::messages.subaccounts.delete_warning_body') }}</span>
                </div>
            </div>
        </div>
    </template>

    {{-- CASE 2: NO CONNECTED TENANTS --}}
    <template x-if="subAccount && subAccount.tenants_count === 0">
        <div class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed space-y-1.5">
            <p class="font-medium text-gray-900 dark:text-gray-100" x-html="withoutTenantsDesc()"></p>
            <p class="text-xs text-gray-500 dark:text-gray-400 leading-normal">{{ __('resellerhub::messages.subaccounts.delete_without_tenants_sub') }}</p>
        </div>
    </template>

    {{-- ACTION AREA: STAGE IDLE (CANCEL + HOLD TO CONFIRM BUTTONS) --}}
    <template x-if="stage === 'idle'">
        <div class="pt-1 mb-0! grid grid-cols-2 gap-3">
            {{-- Cancel Button --}}
            <button type="button"
                    id="btn-subaccount-cancel"
                    @click="closeModal()"
                    class="inline-flex h-11 w-full cursor-pointer items-center justify-center rounded-xl bg-gray-100 dark:bg-gray-700 px-4 text-xs font-bold text-gray-700 dark:text-gray-200 outline-none transition-colors hover:bg-gray-200 dark:hover:bg-gray-600 active:scale-[0.98] focus-visible:ring-4 focus-visible:ring-gray-400/20">
                {{ __('resellerhub::messages.common.cancel') }}
            </button>

            {{-- Hold-To-Confirm Button (dqnamo dual-layer clip-path) --}}
            <button type="button"
                    id="btn-subaccount-hold-delete"
                    @pointerdown="startHold($event)"
                    @pointermove="handlePointerMove($event)"
                    @pointerup="cancelHold()"
                    @pointercancel="cancelHold()"
                    @lostpointercapture="cancelHold()"
                    @contextmenu.prevent
                    class="relative isolate inline-flex h-11 touch-none cursor-pointer select-none items-center justify-center overflow-hidden rounded-xl border border-rose-200 dark:border-rose-900/40 bg-rose-50 dark:bg-rose-950/30 px-4 font-bold text-rose-700 dark:text-rose-300 text-xs outline-none transition-all active:scale-[0.98] focus-visible:ring-2 focus-visible:ring-rose-500 w-full"
                    :class="{ 'border-rose-600 bg-rose-600 text-white': isHolding && holdProgress >= 100 }">

                {{-- Base Layer (Visible Text) --}}
                <span class="relative flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span
                        x-text="isHolding ? holdingProgressText() : '{{ __('resellerhub::messages.subaccounts.hold_to_confirm') }}'"></span>
                </span>

                {{-- Fill Layer (revealed via dynamic clip-path from right in RTL) --}}
                <span aria-hidden="true"
                      class="absolute inset-0 flex items-center justify-center gap-2 bg-rose-600 px-4 text-white font-bold text-xs pointer-events-none hold-progress-bar"
                      :style="overlayClipStyle">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span x-text="holdingProgressText()"></span>
                </span>
            </button>
        </div>
    </template>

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
                <button type="button" id="btn-subaccount-undo" @click="triggerUndo()"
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
                <span>{{ __('resellerhub::messages.subaccounts.deleting_in_progress') }}</span>
            </div>
        </template>
    </div>
</div>
</div>

<script>
    function subAccountDeleteModalComponent() {
        return {
            open: false,
            stage: 'idle', // 'idle' | 'undo' | 'executing'
            subAccount: null,
            holdProgress: 0,
            isHolding: false,
            holdDuration: 1600, // 1.6 seconds (dqnamo style)
            showAllTenants: false,
            holdStartTime: null,
            animFrame: null,

            // Global release safety net (fixes hold continuing on its own when press starts on inner icon/text)
            globalCancelBound: false,
            globalCancelHandler: null,

            // Undo countdown state
            undoDuration: 5000, // 5 seconds
            undoStartTime: null,
            undoProgress: 100, // 100% -> 0%
            undoTimer: null,
            undoAnimFrame: null,

            i18n: {
                subAccountLabel: @json(__('resellerhub::messages.subaccounts.delete_subaccount_label', ['name' => ':name'])),
                recommendationBody: @json(__('resellerhub::messages.subaccounts.delete_recommendation_body', ['count' => ':count'])),
                connectedTenantsTitle: @json(__('resellerhub::messages.subaccounts.connected_tenants_list_title', ['count' => ':count'])),
                withoutTenantsDesc: @json(__('resellerhub::messages.subaccounts.delete_without_tenants_desc', ['name' => ':name'])),
                holdingProgress: @json(__('resellerhub::messages.subaccounts.holding_progress', ['percent' => ':percent'])),
                undoNotice: @json(__('resellerhub::messages.subaccounts.undo_notice', ['seconds' => ':seconds'])),
                serverError: @json(__('resellerhub::messages.common.server_connection_error')),
                defaultError: @json(__('resellerhub::messages.common.error')),
            },

            init() {
                window.openSubAccountDeleteModal = (data) => {
                    this.subAccount = data;
                    this.showAllTenants = false;
                    this.resetAll();
                    this.open = true;
                };
            },

            resetAll() {
                this.stage = 'idle';
                this.isHolding = false;
                this.holdProgress = 0;
                this.undoProgress = 100;
                this.unbindGlobalCancel();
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

            // --- HOLD TO CONFIRM LOGIC ---
            startHold(event) {
                if (this.stage !== 'idle' || this.isHolding) return;
                this.isHolding = true;

                // FIX (icon auto-fill bug): capture the pointer so pointerup/pointercancel are
                // ALWAYS delivered to the button itself — even when the press started on an
                // inner icon/text node. Without capture, the release event can get swallowed
                // and the progress would run to 100% on its own.
                try {
                    if (event.pointerId !== undefined && event.currentTarget && event.currentTarget.setPointerCapture) {
                        event.currentTarget.setPointerCapture(event.pointerId);
                    }
                } catch (e) {
                }

                // Global safety net: any pointer release anywhere (or window blur) cancels the hold.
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
                        // Transition to UNDO stage!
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

            // --- GLOBAL RELEASE SAFETY NET (prevents "stuck" hold when release events are lost) ---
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
                if (event.clientX < rect.left - pad || event.clientX > rect.right + pad ||
                    event.clientY < rect.top - pad || event.clientY > rect.bottom + pad) {
                    this.cancelHold();
                }
            },

            // --- UNDO STAGE LOGIC ---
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
                        // Undo expired -> execute real deletion!
                        this.executeFinalDelete();
                    } else {
                        this.undoAnimFrame = requestAnimationFrame(loopUndo);
                    }
                };

                this.undoAnimFrame = requestAnimationFrame(loopUndo);
            },

            triggerUndo() {
                // User clicked UNDO! Revert immediately back to idle!
                this.resetAll();
                if (window.showToast) {
                    window.showToast(@json(__('resellerhub::messages.subaccounts.undo_cancelled')), 'info');
                }
            },

            executeFinalDelete() {
                this.stage = 'executing';
                const cascade = (this.subAccount?.tenants_count > 0);

                fetch(this.subAccount.delete_url, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        force_delete_tenants: cascade ? 1 : 0,
                        cascade_tenants: cascade ? 1 : 0
                    })
                })
                    .then(async (res) => {
                        const data = await res.json().catch(() => ({}));
                        if (res.ok && data.success) {
                            this.resetAll();
                            if (window.showToast) {
                                window.showToast(data.message, 'success');
                            } else {
                                alert(data.message);
                            }
                            setTimeout(() => window.location.reload(), 500);
                        } else if (res.status === 409 && data.has_connected_tenants) {
                            this.subAccount.tenants_count = data.connected_tenants_count;
                            this.subAccount.tenants = data.connected_tenants;
                            this.stage = 'idle';
                            this.holdProgress = 0;
                            this.open = true;
                        } else {
                            this.stage = 'idle';
                            this.holdProgress = 0;
                            alert(data.message || this.i18n.defaultError);
                        }
                    })
                    .catch((err) => {
                        this.stage = 'idle';
                        this.holdProgress = 0;
                        alert(this.i18n.serverError + ' (' + err.message + ')');
                    });
            },

            // --- COMPUTED STYLES & TEXTS ---
            get overlayClipStyle() {
                // In RTL (Persian): fill from right to left
                const insetStart = 100 - this.holdProgress;
                return `clip-path: inset(0 0 0 ${insetStart}%);`;
            },

            get undoClipStyle() {
                // Draining countdown from 100% to 0%
                return `clip-path: inset(0 0 0 ${100 - this.undoProgress}%);`;
            },

            toPersianDigits(num) {
                if (num === null || num === undefined) return '';
                return String(num).replace(/[0-9]/g, (w) => ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'][+w]);
            },

            subAccountLabel() {
                const name = this.subAccount?.name || '';
                return this.i18n.subAccountLabel.replace(':name', name);
            },

            recommendationText() {
                const count = this.toPersianDigits(this.subAccount?.tenants_count || 0);
                return this.i18n.recommendationBody.replace(':count', '<strong class="text-rose-600 dark:text-rose-400 font-bold">' + count + '</strong>');
            },

            connectedTenantsTitle() {
                const count = this.toPersianDigits(this.subAccount?.tenants_count || (this.subAccount?.tenants ? this.subAccount.tenants.length : 0));
                return this.i18n.connectedTenantsTitle.replace(':count', count);
            },

            withoutTenantsDesc() {
                const name = this.subAccount?.name || '';
                return this.i18n.withoutTenantsDesc.replace(':name', name);
            },

            holdingProgressText() {
                const pct = this.toPersianDigits(Math.round(this.holdProgress));
                return this.i18n.holdingProgress.replace(':percent', pct);
            },

            undoNoticeText() {
                return 'در حال حذف ..';
            }
        };
    }
</script>

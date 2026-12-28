@once('reseller-notice-modal')
    @php
        $sessionError = session('error');
        $sessionWarning = session('warning');
        $sessionSuccess = session('success');
        $sessionInfo = session('info');
    @endphp

    <div x-data="resellerNoticeModalHandler({
        sessionError: @js($sessionError),
        sessionWarning: @js($sessionWarning),
        sessionSuccess: @js($sessionSuccess),
        sessionInfo: @js($sessionInfo)
     })"
         x-init="$watch('isOpen', v => document.documentElement.classList.toggle('overflow-hidden', v))"
         x-on:keydown.escape.window="closeModal()"
         x-on:open-reseller-notice-modal.window="openModal($event.detail)"
         class="contents">
    {{-- teleported: included inside tabs, it must also open while its own tab is hidden --}}
    <template x-teleport="body">
    <x-ui.modal show="isOpen" close="closeModal()" max-width="max-w-[420px]" z-index="z-[99999]"
                aria-labelledby="reseller-notice-modal-title" role="dialog" aria-modal="true" dir="rtl">

        {{-- title and icon are Alpine values, so they come in through the slots --}}
        <x-ui.modal-header close="closeModal()" class="[&>div]:gap-x-0">
            <x-slot:icon>
                <span class="block [&>svg]:w-5 [&>svg]:h-5"
                      :class="{
                          'text-rose-600 dark:text-rose-400': type === 'error',
                          'text-amber-600 dark:text-amber-400': type === 'warning',
                          'text-emerald-600 dark:text-emerald-400': type === 'success',
                          'text-indigo-600 dark:text-indigo-400': type === 'info'
                      }">
                            <template x-if="type === 'error'">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M12 9v3.75m0 3.75h.008M10.34 3.94l-8.4 14.55A1.75 1.75 0 003.46 21h17.08a1.75 1.75 0 001.52-2.51L13.66 3.94a1.75 1.75 0 00-3.32 0z"/>
                                </svg>
                            </template>
                            <template x-if="type === 'warning'">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M12 9v3.75m0 3.75h.008M10.34 3.94l-8.4 14.55A1.75 1.75 0 003.46 21h17.08a1.75 1.75 0 001.52-2.51L13.66 3.94a1.75 1.75 0 00-3.32 0z"/>
                                </svg>
                            </template>
                            <template x-if="type === 'success'">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </template>
                            <template x-if="type === 'info'">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
                                </svg>
                            </template>
                </span>
            </x-slot:icon>
            <h3 id="reseller-notice-modal-title"
                class="min-w-0 text-base font-black leading-6 text-gray-900 dark:text-white wrap-anywhere"
                x-text="title"></h3>
        </x-ui.modal-header>

        <p class="text-[13px] leading-6 text-gray-600 dark:text-gray-300 whitespace-pre-line wrap-anywhere"
           x-text="message"></p>

        {{-- Action Button --}}
        <button type="button"
                @click="closeModal()"
                class="w-full h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-[13px] font-bold transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40"
                x-text="confirmText">
        </button>
    </x-ui.modal>
    </template>
    </div>

    <script>
        function resellerNoticeModalHandler(initialData) {
            return {
                isOpen: false,
                title: '',
                message: '',
                type: 'error',
                confirmText: 'متوجه شدم',

                init() {
                    if (initialData?.sessionError) {
                        this.openModal({
                            title: 'توجه / خطا',
                            message: initialData.sessionError,
                            type: 'error'
                        });
                    } else if (initialData?.sessionWarning) {
                        this.openModal({
                            title: 'هشدار',
                            message: initialData.sessionWarning,
                            type: 'warning'
                        });
                    }
                },

                openModal(data) {
                    if (!data) return;
                    this.title = data.title || (data.type === 'success' ? 'عملیات موفق' : (data.type === 'warning' ? 'هشدار' : 'پیام سیستم'));
                    this.message = data.message || data.text || '';
                    this.type = data.type || 'error';
                    this.confirmText = data.confirmText || 'متوجه شدم';
                    this.isOpen = true;
                },

                closeModal() {
                    this.isOpen = false;
                }
            };
        }

        // Global unified modal helper replacing browser alert
        window.showResellerNotice = function (opts) {
            const payload = typeof opts === 'string' ? {message: opts, type: 'warning'} : opts;
            window.dispatchEvent(new CustomEvent('open-reseller-notice-modal', {detail: payload}));
        };

        // Safely override raw browser alert across ResellerHub views
        if (typeof window !== 'undefined') {
            window.alert = function (msg) {
                window.showResellerNotice({
                    title: 'پیام سیستم',
                    message: String(msg || ''),
                    type: 'warning'
                });
            };
        }
    </script>
@endonce

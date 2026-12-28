@php
    $cardClass = "bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm mb-6";
    $headerClass = "px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30 flex flex-wrap items-center justify-between gap-3 rounded-t-2xl";
    $titleClass = "text-sm sm:text-base font-black text-gray-900 dark:text-white flex items-center gap-2";
    $btnBase = "h-10 inline-flex items-center justify-center gap-2 px-5 rounded-xl text-xs font-black transition-all active:scale-95 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap";
    $btnPrimaryClass = "$btnBase bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm shadow-indigo-600/20";
    $footerClass = "px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30 flex flex-wrap items-center gap-3 rounded-b-2xl max-sm:flex-col max-sm:items-stretch";
@endphp

<div class="{{ $cardClass }}">
    {{-- هدر --}}
    <div class="{{ $headerClass }}">
        <div>
            <h2 class="{{ $titleClass }}">{{ __('نشست‌های فعال مرورگر') }}</h2>
            <p class="text-xs leading-6 text-gray-500 dark:text-gray-400 mt-2">
                نشست‌های فعال خود در دستگاه‌های دیگر را ببینید و در صورت نیاز از همه آن‌ها خارج شوید. اگر فکر می‌کنید حساب شما در خطر است، رمز عبور خود را هم تغییر دهید.
            </p>
        </div>
    </div>

    {{-- محتوا (only when there are sessions to list) --}}
    @if (count($this->sessions) > 0)
    <div class="p-6">
            <div class="space-y-3">
                <!-- Other Browser Sessions -->
                @foreach ($this->sessions as $session)
                    <div class="flex items-center gap-4 p-4 rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/50 transition-colors hover:bg-gray-100 dark:hover:bg-gray-800/50">
                        <div class="shrink-0">
                            @if ($session->agent->isDesktop())
                                <div class="p-3 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 text-cyan-600 dark:text-cyan-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0V12a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 12V5.25" />
                                    </svg>
                                </div>
                            @else
                                <div class="p-3 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 text-cyan-600 dark:text-cyan-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                                    </svg>
                                </div>
                            @endif
                        </div>

                        <div class="flex-1 min-w-0">
                            <div class="text-xs font-bold text-gray-800 dark:text-gray-200">
                                {{ $session->agent->platform() ? $session->agent->platform() : __('نامشخص') }} - {{ $session->agent->browser() ? $session->agent->browser() : __('نامشخص') }}
                            </div>

                            <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[11px] text-gray-500 dark:text-gray-400">
                                <span class="dir-ltr font-mono font-bold bg-white dark:bg-gray-800 px-2 py-0.5 rounded-lg border border-gray-200 dark:border-gray-700">{{ $session->ip_address }}</span>

                                @if ($session->is_current_device)
                                    <x-ui.badge variant="emerald" dot>{{ __('همین دستگاه') }}</x-ui.badge>
                                @else
                                    <span class="inline-flex items-center gap-1"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg> {{ __('آخرین فعالیت:') }} <span class="dir-ltr inline-block">{{ $session->last_active }}</span></span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

    </div>
    @endif

    {{-- فوتر --}}
    <div class="{{ $footerClass }}">
        <button type="button" wire:click="confirmLogout" wire:loading.attr="disabled" class="{{ $btnPrimaryClass }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
            {{ __('خروج از سایر نشست‌ها') }}
        </button>

        <x-action-message class="text-xs font-bold text-emerald-600 dark:text-emerald-400 max-sm:text-center" on="loggedOut">
            {{ __('انجام شد.') }}
        </x-action-message>
    </div>

    <!-- Log Out Other Devices Confirmation Modal -->
    <div x-data class="contents">
        <x-ui.modal show="$wire.confirmingLogout" close="$wire.set('confirmingLogout', false)" panel-class="text-start"
                    role="dialog" aria-modal="true" aria-labelledby="logout-sessions-title"
                    x-on:confirming-logout-other-browser-sessions.window="setTimeout(() => $el.querySelector('input')?.focus(), 250)">
            <h3 id="logout-sessions-title" class="text-sm font-black text-gray-900 dark:text-white">{{ __('خروج از سایر نشست‌های مرورگر') }}</h3>
            <p class="text-xs leading-6 text-gray-500 dark:text-gray-400">
                {{ __('لطفاً برای تأیید خروج از تمامی نشست‌های فعال خود در دستگاه‌های دیگر، رمز عبور خود را وارد کنید.') }}
            </p>

            <div>
                <x-ui.password-input :label="false" :placeholder="__('رمز عبور')" wire:model="password"
                                     wire:keydown.enter="logoutOtherBrowserSessions"/>
                <x-input-error for="password" class="mt-2 text-xs text-red-500 font-bold" />
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button type="button" wire:click="$set('confirmingLogout', false)" wire:loading.attr="disabled"
                        class="h-10 px-4 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs font-bold cursor-pointer">
                    {{ __('انصراف') }}
                </button>
                <button type="button" wire:click="logoutOtherBrowserSessions" wire:loading.attr="disabled"
                        class="h-10 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-xs font-black cursor-pointer">
                    {{ __('خروج از سایر نشست‌ها') }}
                </button>
            </div>
        </x-ui.modal>
    </div>
</div>

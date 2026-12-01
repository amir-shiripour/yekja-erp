{{-- Admin Pro Override: clients::widgets.client-quick-form --}}
@php
    $fields = collect($quickFields ?? ($schema['fields'] ?? []))
        ->where('quick_create', true)
        ->values();
    $labelPlural = config('clients.labels.plural', 'مشتریان');
@endphp

<div class="mt-3">
    @if($fields->isEmpty())
        <div class="text-center py-6 text-gray-500 dark:text-gray-400 text-xs sm:text-sm">
            هیچ فیلدی برای ایجاد سریع تنظیم نشده است.
        </div>
    @else
        <form wire:submit.prevent="saveQuick" class="space-y-4">
            <div class="grid grid-cols-1 gap-3.5">
                @foreach($fields as $i => $field)
                    @php($fid = $field['id'] ?? "qf{$i}")

                    <div wire:key="widget-qc-{{ $fid }}" class="space-y-1.5">
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300">
                            {{ $field['label'] ?? $fid }}
                            @if(($field['required'] ?? false))
                                <span class="text-rose-500">*</span>
                            @endif
                        </label>

                        @include('clients::user.clients._quick-field', [
                            'field' => $field,
                            'fid' => $fid,
                        ])
                    </div>
                @endforeach
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" wire:loading.attr="disabled" @if($fields->isEmpty()) disabled @endif
                        class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-xs hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors active:scale-95">
                    <span wire:loading.remove wire:target="saveQuick">ذخیره سریع</span>
                    <span wire:loading wire:target="saveQuick" class="flex items-center gap-1.5">
                        <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        در حال ذخیره...
                    </span>
                </button>
            </div>
        </form>
    @endif

    {{-- One-time Password Created Modal --}}
    <div x-data="{ open: false, username: '', password: '' }"
         x-on:client-password-created.window="open = true; username = $event.detail.username; password = $event.detail.password;">
        <template x-if="open">
            <div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
                <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl max-w-md w-full border border-gray-200 dark:border-gray-800 overflow-hidden">
                    <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between bg-gray-50/50 dark:bg-gray-900/50">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">اطلاعات ورود کاربر</h3>
                        <button @click="open = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="px-5 py-4 space-y-3 text-sm">
                        <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                            این اطلاعات فقط یک‌بار نمایش داده می‌شود. لطفاً برای ارسال به کاربر کپی کنید.
                        </p>

                        <div class="flex items-center justify-between bg-gray-50 dark:bg-gray-800/70 rounded-xl px-3.5 py-2.5 border border-gray-100 dark:border-gray-800">
                            <span class="text-xs text-gray-500 dark:text-gray-400">نام کاربری</span>
                            <span class="font-mono text-xs font-semibold text-gray-900 dark:text-gray-100" x-text="username"></span>
                        </div>

                        <div class="flex items-center justify-between bg-gray-50 dark:bg-gray-800/70 rounded-xl px-3.5 py-2.5 border border-gray-100 dark:border-gray-800">
                            <span class="text-xs text-gray-500 dark:text-gray-400">رمز عبور</span>
                            <span class="font-mono text-xs font-semibold text-rose-600 dark:text-rose-400" x-text="password"></span>
                        </div>

                        <button type="button"
                                @click="
                                    const text = 'user: ' + username + ' | pass: ' + password;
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
                                "
                                class="w-full mt-1 inline-flex items-center justify-center gap-2 px-3 py-2.5 rounded-xl bg-gray-900 text-white text-xs font-medium hover:bg-gray-800 dark:bg-gray-700 dark:hover:bg-gray-600 transition-colors">
                            کپی نام کاربری و رمز
                        </button>
                    </div>

                    <div class="px-5 py-3.5 border-t border-gray-100 dark:border-gray-800 flex justify-between gap-2 bg-gray-50/40 dark:bg-gray-900/40">
                        <button type="button" @click="open = false"
                                class="px-4 py-2 rounded-xl text-xs font-medium border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            متوجه شدم
                        </button>
                        <button type="button" @click="window.location='{{ route('user.clients.index') }}'"
                                class="px-4 py-2 rounded-xl text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 transition-colors">
                            رفتن به لیست {{ $labelPlural }}
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>

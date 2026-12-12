@if ($showBrandingModal)
    @php
        $brandInput = 'w-full h-11 px-3.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition';
    @endphp
    <x-ui.modal show="true" close="$wire.closeBrandingModal()" max-width="max-w-xl"
                role="dialog" aria-modal="true" aria-labelledby="branding-step-modal-title">
        {{-- Modal Header --}}
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-10 h-10 rounded-xl bg-violet-50 dark:bg-violet-950/60 text-violet-600 dark:text-violet-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <h3 id="branding-step-modal-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                        شخصی‌سازی برند و وایت‌لیبل (White-Label)
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        هویت بصری، عنوان و مشخصات ارتباطی برند اختصاصی خود را تنظیم کنید.
                    </p>
                </div>
            </div>
            <button type="button" wire:click="closeBrandingModal" aria-label="بستن"
                    class="w-8 h-8 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <form wire:submit="saveBranding" class="space-y-4 m-0 pt-4 border-t border-gray-100 dark:border-gray-700/60">
            <div class="space-y-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                        عنوان برند / نام نمایشی سامانه <span class="text-rose-500 font-extrabold">*</span>
                    </label>
                    <input
                        type="text"
                        wire:model="brandTitle"
                        placeholder="مثال: کلینیک تخصصی دکتر رحیمی"
                        class="{{ $brandInput }}"
                    />
                    @error('brandTitle')
                    <p class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                        رنگ سازمانی و تم اصلی <span class="text-rose-500 font-extrabold">*</span>
                    </label>
                    <div class="flex items-center gap-2.5">
                        <input
                            type="color"
                            wire:model.live="brandPrimaryColor"
                            class="w-12 h-11 p-1 rounded-xl border border-gray-200 dark:border-gray-700 cursor-pointer bg-white dark:bg-gray-800 shrink-0"
                        />
                        <input
                            type="text"
                            wire:model="brandPrimaryColor"
                            dir="ltr"
                            class="{{ $brandInput }} flex-1 min-w-0 font-mono"
                        />
                        <div class="w-11 h-11 rounded-xl shrink-0 shadow-inner"
                             style="background-color: {{ $brandPrimaryColor }}"></div>
                    </div>
                    @error('brandPrimaryColor')
                    <p class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Ready-made / default brand color presets --}}
                <div class="space-y-1.5 pt-1">
                    <span class="block text-xs font-bold text-gray-500 dark:text-gray-400">
                        پالت رنگ‌های آماده و پیش‌فرض
                    </span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach($colorPresets as $preset)
                            <button
                                type="button"
                                wire:key="brand-color-preset-{{ $loop->index }}"
                                wire:click="selectBrandPrimaryColor('{{ $preset['hex'] }}')"
                                title="{{ $preset['name'] }}"
                                class="flex items-center gap-1.5 p-2 rounded-xl border border-gray-100 dark:border-gray-700/60 transition-colors cursor-pointer text-start {{ strtolower((string) $brandPrimaryColor) === strtolower($preset['hex']) ? 'bg-indigo-50/70 dark:bg-indigo-950/30 text-indigo-700 dark:text-indigo-300' : 'bg-gray-50/70 dark:bg-gray-900/40 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700/60' }}"
                            >
                                <span class="w-4 h-4 rounded-full shrink-0 shadow-2xs"
                                      style="background-color: {{ $preset['hex'] }}"></span>
                                <span class="text-xs font-bold min-w-0 break-words">
                                    {{ $preset['name'] }}
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                            شماره تلفن پشتیبانی
                        </label>
                        <input
                            type="tel"
                            wire:model="supportPhone"
                            placeholder="۰۲۱-۸۸۸۸۸۸۸۸"
                            dir="ltr"
                            class="{{ $brandInput }} text-left"
                        />
                        <p class="text-xs text-gray-400 leading-relaxed">
                            ورود ارقام فارسی یا انگلیسی مجاز است؛ شماره به صورت فارسی نمایش داده می‌شود.
                        </p>
                        @error('supportPhone')
                        <p class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                            ایمیل پشتیبانی
                        </label>
                        <input
                            type="email"
                            wire:model="supportEmail"
                            placeholder="support@brand.ir"
                            dir="ltr"
                            class="{{ $brandInput }} font-mono"
                        />
                        @error('supportEmail')
                        <p class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                        متن کپی‌رایت فوتر
                    </label>
                    <input
                        type="text"
                        wire:model="brandFooterText"
                        placeholder="تمامی حقوق محفوظ است."
                        class="{{ $brandInput }}"
                    />
                    @error('brandFooterText')
                    <p class="text-xs text-rose-500 font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
                <button
                    type="button"
                    wire:click="closeBrandingModal"
                    class="w-full sm:w-auto h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer"
                >
                    انصراف
                </button>
                <button
                    type="submit"
                    class="w-full sm:w-auto h-11 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-2"
                >
                    <span>ذخیره وایت‌لیبل</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M5 13l4 4L19 7"/>
                    </svg>
                </button>
            </div>
        </form>
    </x-ui.modal>
@endif

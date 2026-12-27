    @php
        $brandInput = 'w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 px-3.5 text-xs text-gray-900 dark:text-white placeholder:text-[11px] placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition h-11';
        $brandBad = ' border-rose-400! dark:border-rose-500!';
    @endphp
    <x-ui.modal show="$wire.showBrandingModal" close="$wire.showBrandingModal = false" max-width="max-w-xl"
                role="dialog" aria-modal="true" aria-labelledby="branding-step-modal-title">
        <x-ui.modal-header id="branding-step-modal-title" title="برند و وایت‌لیبل" icon-tone="purple" close="$wire.showBrandingModal = false">
            <x-slot:icon>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>
            </x-slot:icon>
        </x-ui.modal-header>

        {{-- data-no-double-submit: Livewire disables the button itself while saving --}}
        <form wire:submit="saveBranding" class="space-y-4 m-0" data-form-errors data-no-double-submit>
            <div>
                <x-ui.field-label for="tour-brand-title" :required="true">عنوان برند / نام نمایشی سامانه</x-ui.field-label>
                <input type="text" id="tour-brand-title" wire:model="brandTitle" placeholder="مثال: کلینیک تخصصی دکتر رحیمی"
                       @error('brandTitle') data-invalid @enderror class="{{ $brandInput }} @error('brandTitle') {{ $brandBad }} @enderror"/>
                @error('brandTitle')
                <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            {{-- brandColor (not `color`: that name lives inside x-ui.color-picker) syncs with the next request, so picking is instant --}}
            <div x-data="{ brandColor: $wire.entangle('brandPrimaryColor') }" class="space-y-4">
                <div @error('brandPrimaryColor') data-invalid @enderror>
                    <x-ui.field-label :required="true">رنگ سازمانی و تم اصلی</x-ui.field-label>
                    <div wire:ignore>
                        <x-ui.color-picker x-model="brandColor" :value="$brandPrimaryColor" :swatches="collect($colorPresets)->pluck('hex')->all()"/>
                    </div>
                    @error('brandPrimaryColor')
                    <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Ready-made / default brand color presets --}}
                <div>
                    <span class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">پالت رنگ‌های آماده و پیش‌فرض</span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2" wire:ignore>
                        @foreach($colorPresets as $preset)
                            <button type="button" title="{{ $preset['name'] }}"
                                    @click="brandColor = '{{ $preset['hex'] }}'"
                                    :aria-pressed="(brandColor || '').toLowerCase() === '{{ strtolower($preset['hex']) }}'"
                                    :class="(brandColor || '').toLowerCase() === '{{ strtolower($preset['hex']) }}'
                                        ? 'border-indigo-300 dark:border-indigo-700 bg-indigo-50/70 dark:bg-indigo-950/30 text-indigo-700 dark:text-indigo-300'
                                        : 'border-gray-100 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700/60'"
                                    class="flex items-center gap-1.5 p-2 min-h-10 rounded-xl border transition-colors cursor-pointer text-start">
                                <span class="w-4 h-4 rounded-full shrink-0" style="background-color: {{ $preset['hex'] }}"></span>
                                <span class="text-xs font-bold min-w-0 break-words">{{ $preset['name'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-ui.field-label for="tour-brand-phone" tip-title="شماره تلفن پشتیبانی"
                                      tip="ورود ارقام فارسی یا انگلیسی مجاز است؛ شماره به صورت فارسی نمایش داده می‌شود.">شماره تلفن پشتیبانی</x-ui.field-label>
                    <input type="tel" id="tour-brand-phone" wire:model="supportPhone" placeholder="۰۲۱-۸۸۸۸۸۸۸۸" dir="ltr"
                           @error('supportPhone') data-invalid @enderror class="{{ $brandInput }} text-left @error('supportPhone') {{ $brandBad }} @enderror"/>
                    @error('supportPhone')
                    <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <x-ui.field-label for="tour-brand-email">ایمیل پشتیبانی</x-ui.field-label>
                    <input type="email" id="tour-brand-email" wire:model="supportEmail" placeholder="support@brand.ir" dir="ltr"
                           @error('supportEmail') data-invalid @enderror class="{{ $brandInput }} text-left @error('supportEmail') {{ $brandBad }} @enderror"/>
                    @error('supportEmail')
                    <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <x-ui.field-label for="tour-brand-footer">متن کپی‌رایت فوتر</x-ui.field-label>
                <input type="text" id="tour-brand-footer" wire:model="brandFooterText" placeholder="تمامی حقوق محفوظ است."
                       @error('brandFooterText') data-invalid @enderror class="{{ $brandInput }} @error('brandFooterText') {{ $brandBad }} @enderror"/>
                @error('brandFooterText')
                <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p>
                @enderror
            </div>

            {{-- Modal Footer --}}
            <div class="pt-4 flex justify-end border-t border-gray-100 dark:border-gray-700/60">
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

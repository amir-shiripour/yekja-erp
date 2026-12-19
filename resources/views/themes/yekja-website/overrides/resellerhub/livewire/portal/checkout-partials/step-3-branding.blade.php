{{-- Ported from the CRM tenant wizard white-label card (admin-pro create-wizard/step-1-identity) and bound to the checkout's Livewire state --}}
@php
    use Modules\ResellerHub\App\Helpers\ResellerHelper;

    $logoPreview = null;
    $faviconPreview = null;
    try { $logoPreview = $brandLogo && method_exists($brandLogo, 'temporaryUrl') ? $brandLogo->temporaryUrl() : null; } catch (Throwable $e) {}
    try { $faviconPreview = $brandFavicon && method_exists($brandFavicon, 'temporaryUrl') ? $brandFavicon->temporaryUrl() : null; } catch (Throwable $e) {}
    $logoShown = $logoPreview ?: ($defaultBrandLogo ? asset('storage/' . $defaultBrandLogo) : null);
    $faviconShown = $faviconPreview ?: ($defaultBrandFavicon ? asset('storage/' . $defaultBrandFavicon) : null);
    $displayTitle = $brandTitle ?: 'سامانه اختصاصی';
    $previewUrl = $urlScheme . $baseDomain . '/' . ($subdomain ?: 'crm');
    $wlFeeTotal = (int) ($whiteLabelFee['total'] ?? 0);
    $dropZone = 'flex items-center justify-center w-full px-4 py-2.5 border-2 border-dashed rounded-xl cursor-pointer transition-colors text-xs sm:text-sm text-gray-500 dark:text-gray-400 select-none';
@endphp
<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-0"
     x-data="{ whiteLabelType: @js($whiteLabelType), brandColor: $wire.entangle('brandPrimaryColor').live, dragLogo: false, dragFavicon: false }"
     x-init="$watch('whiteLabelType', v => $wire.setWhiteLabelType(v))">
    {{-- Section Header + Mode Switcher --}}
    <div class="flex flex-wrap items-center justify-between gap-3 sm:px-6 sm:py-4 border-gray-100 dark:border-gray-700/50 transition-[border-color]" :class="whiteLabelType === 'custom' ? 'sm:border-b' : ''">
        <div class="flex items-start gap-1 min-w-0">
            <div class="text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>
                </svg>
            </div>
            <div class="flex items-center gap-2 min-w-0 flex-wrap">
                <h3 class="text-sm font-black text-gray-900 dark:text-white">ظاهر سامانه</h3>
                <x-ui.info-tip title="ظاهر اختصاصی" text="مشخص کنید پورتال با برند پیش‌فرض راه‌اندازی شود یا دارای لوگو، نام تجاری و تم کاملاً اختصاصی شما باشد."/>
                @if($whiteLabelType === 'custom' && $wlFeeTotal > 0)
                    <x-ui.badge variant="emerald">+{{ $money($wlFeeTotal) }}</x-ui.badge>
                @endif
            </div>
        </div>

        <div class="shrink-0 w-full sm:w-auto" wire:ignore>
            <x-ui.segmented-button
                model="whiteLabelType"
                size="xs"
                :options="[
                    ['value' => 'default', 'label' => 'پیش‌فرض'],
                    ['value' => 'custom', 'label' => 'ظاهر اختصاصی'],
                ]"
            />
        </div>
    </div>

    <div x-show="whiteLabelType === 'custom'" x-collapse x-cloak wire:ignore.self>
        <div class="max-sm:pt-5 sm:p-6 space-y-6">
            {{-- Brand identity text fields --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <div class="flex items-center gap-1.5 mb-2">
                        <x-resellerhub::label class="!mb-0 !text-xs">عنوان برند یا نام تجاری اختصاصی سامانه</x-resellerhub::label>
                        <x-ui.info-tip title="عنوان برند" text="این عنوان در عنوان تب مرورگر، هدر پرتال و ایمیل‌های ارسالی درج می‌گردد."/>
                    </div>
                    <x-resellerhub::input class="placeholder:text-xs" type="text" wire:model.live.debounce.300ms="brandTitle" placeholder="مثال: سامانه اختصاصی کلینیک پارسا"/>
                    @error('brandTitle') <p data-invalid class="text-xs text-red-500 mt-1.5">{{ $message }}</p> @enderror
                </div>

                <div>
                    <x-resellerhub::label class="!text-xs">متن کپی‌رایت پاورقی (Footer Copyright)</x-resellerhub::label>
                    <x-resellerhub::input class="placeholder:text-xs" type="text" wire:model.live.debounce.300ms="brandFooterText"
                                          placeholder="{{ $brandTitle ? ('تمامی حقوق برای ' . $brandTitle . ' محفوظ است.') : 'مثال: تمامی حقوق این سامانه متعلق به کلینیک پارسا می‌باشد.' }}"/>
                    @error('brandFooterText') <p data-invalid class="text-xs text-red-500 mt-1.5">{{ $message }}</p> @enderror
                </div>

                <div>
                    <x-resellerhub::label class="!text-xs">تلفن پشتیبانی مشتریان (پاورقی / تیکت‌ها)</x-resellerhub::label>
                    <x-resellerhub::input class="text-left placeholder:text-right placeholder:text-xs" type="tel" wire:model.live.debounce.300ms="supportPhone" :placeholder="'مثال: ' . html_entity_decode('&#x2066;۰۲۱-۸۸۸۸۸۸۸۸&#x2069;')"/>
                    @error('supportPhone') <p data-invalid class="text-xs text-red-500 mt-1.5">{{ $message }}</p> @enderror
                </div>

                <div>
                    <x-resellerhub::label class="!text-xs">ایمیل پشتیبانی مشتریان</x-resellerhub::label>
                    <x-resellerhub::input class="text-left placeholder:text-xs" dir="ltr" type="email" wire:model.live.debounce.300ms="supportEmail" placeholder="مثال: support@myclinic.com"/>
                    @error('supportEmail') <p data-invalid class="text-xs text-red-500 mt-1.5">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Logo & favicon upload zones --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-2">
                @foreach([
                    ['key' => 'brandLogo', 'drag' => 'dragLogo', 'label' => 'لوگوی اختصاصی برند', 'tip' => 'حداکثر ۲ مگابایت • PNG، JPG یا SVG', 'accept' => 'image/*', 'file' => $brandLogo, 'shown' => $logoShown, 'isDefault' => !$logoPreview, 'remove' => 'removeBrandLogo', 'empty' => 'انتخاب یا رها کردن فایل لوگو...', 'imgClass' => 'max-w-full max-h-full', 'icon' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z'],
                    ['key' => 'brandFavicon', 'drag' => 'dragFavicon', 'label' => 'فاوآیکون تب مرورگر (Favicon)', 'tip' => 'فرمت ICO یا PNG • ابعاد استاندارد ۳۲×۳۲ پیکسل • حداکثر ۱ مگابایت', 'accept' => 'image/x-icon,image/png,image/svg+xml,image/webp,.ico', 'file' => $brandFavicon, 'shown' => $faviconShown, 'isDefault' => !$faviconPreview, 'remove' => 'removeBrandFavicon', 'empty' => 'انتخاب یا رها کردن فاوآیکون...', 'imgClass' => 'w-6 h-6', 'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'],
                ] as $up)
                    <div>
                        <div class="flex items-center gap-1.5 mb-2">
                            <label for="checkout-{{ $up['key'] }}" class="text-xs font-bold text-gray-700 dark:text-gray-200 ms-1">{{ $up['label'] }}</label>
                            <x-ui.info-tip :title="$up['label']" :text="$up['tip']"/>
                        </div>

                        <input type="file" id="checkout-{{ $up['key'] }}" wire:model="{{ $up['key'] }}" accept="{{ $up['accept'] }}" class="hidden">

                        <div class="flex items-center gap-3">
                            <div class="relative flex-1"
                                 @dragover.prevent="{{ $up['drag'] }} = true"
                                 @dragleave.prevent="{{ $up['drag'] }} = false"
                                 @drop.prevent="{{ $up['drag'] }} = false; $event.dataTransfer.files[0] && $wire.upload('{{ $up['key'] }}', $event.dataTransfer.files[0])">
                                <label for="checkout-{{ $up['key'] }}"
                                       :class="{{ $up['drag'] }} ? 'border-indigo-500 bg-indigo-50/80 dark:bg-indigo-950/50 ring-2 ring-indigo-500/20' : 'border-gray-300 dark:border-gray-600 hover:border-indigo-500 dark:hover:border-indigo-500 bg-white dark:bg-gray-800'"
                                       class="{{ $dropZone }}">
                                    <svg wire:loading.remove wire:target="{{ $up['key'] }}" class="w-5 h-5 me-2 text-gray-400 dark:text-gray-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $up['icon'] }}"/>
                                    </svg>
                                    <svg wire:loading wire:target="{{ $up['key'] }}" class="w-4 h-4 me-2 animate-spin text-indigo-500 shrink-0" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                    <span class="truncate" wire:loading.remove wire:target="{{ $up['key'] }}">
                                        {{ $up['file'] ? $up['file']->getClientOriginalName() . ' (' . number_format($up['file']->getSize() / 1024) . ' KB)' : $up['empty'] }}
                                    </span>
                                    <span class="truncate" wire:loading wire:target="{{ $up['key'] }}">در حال بارگذاری...</span>
                                </label>
                            </div>

                            <div class="relative group shrink-0">
                                <div class="w-12 h-12 rounded-xl border border-gray-200 dark:border-gray-700 p-1 bg-gray-50 dark:bg-gray-800/80 flex items-center justify-center overflow-hidden shadow-2xs">
                                    @if($up['shown'])
                                        <img src="{{ $up['shown'] }}" alt="پیش‌نمایش" class="{{ $up['imgClass'] }} object-contain {{ $up['isDefault'] ? 'opacity-40' : '' }}">
                                    @else
                                        <svg class="w-5 h-5 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="{{ $up['icon'] }}"/>
                                        </svg>
                                    @endif
                                </div>
                                @if($up['file'])
                                    <button type="button" wire:click="{{ $up['remove'] }}" title="حذف"
                                            class="absolute -top-1.5 -end-1.5 w-5 h-5 rounded-full bg-rose-500 hover:bg-rose-600 text-white flex items-center justify-center shadow-xs cursor-pointer transition-transform hover:scale-110">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                @endif
                            </div>
                        </div>
                        @error($up['key']) <p data-invalid class="text-xs text-red-500 mt-1.5">{{ $message }}</p> @enderror
                    </div>
                @endforeach
            </div>

            {{-- Colour palette & live mockup --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 pt-4 border-t border-gray-200/70 dark:border-gray-700/50">
                <div class="lg:col-span-5 space-y-4">
                    <div>
                        <div class="flex items-center gap-1.5 mb-2">
                            <span class="block text-xs font-bold text-gray-700 dark:text-gray-300">رنگ سازمانی و تم اصلی سامانه</span>
                            <x-ui.info-tip title="رنگ سازمانی" text="کد رنگ HEX را وارد کنید یا یکی از رنگ‌های استاندارد زیر را برگزینید."/>
                        </div>
                        <x-ui.color-picker x-model="brandColor" :value="$brandPrimaryColor"
                            :swatches="collect(ResellerHelper::whiteLabelColorPresets())->pluck('hex')->filter()->values()->all()"/>
                        @error('brandPrimaryColor') <p data-invalid class="text-xs text-red-500 mt-1.5">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-2 pt-2">
                        <span class="text-xs font-bold text-gray-400 block">پالت رنگ‌های محبوب و استاندارد</span>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach(ResellerHelper::whiteLabelColorPresets() as $preset)
                                <button type="button" @click="brandColor = @js($preset['hex'])"
                                        :class="(brandColor || '').toLowerCase() === @js(strtolower($preset['hex'])) ? 'ring-2 ring-indigo-500 dark:ring-indigo-400 border-transparent shadow-xs' : 'border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600'"
                                        class="flex items-center gap-2 p-2 rounded-xl border bg-white dark:bg-gray-800 text-right transition cursor-pointer group">
                                    <span class="w-4 h-4 rounded-full shrink-0 shadow-2xs transition-transform group-hover:scale-110" style="background-color: {{ $preset['hex'] }}"></span>
                                    <span class="text-xs font-bold text-gray-700 dark:text-gray-200 truncate">{{ $preset['name'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Live mockup --}}
                <div class="lg:col-span-7 min-w-0">
                    <div class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-white dark:bg-gray-900 shadow-xs overflow-hidden">
                        <div class="px-3.5 py-2.5 bg-gray-100/80 dark:bg-gray-800/80 border-b border-gray-200/70 dark:border-gray-700/60 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="w-2.5 h-2.5 rounded-full bg-rose-400 inline-block"></span>
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-400 inline-block"></span>
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 inline-block"></span>
                            </div>
                            <div class="flex-1 min-w-0 max-w-xs mx-auto bg-white dark:bg-gray-900/80 rounded-lg px-2.5 py-1 text-[11px] text-gray-500 dark:text-gray-400 text-center truncate border border-gray-200/80 dark:border-gray-700/60" dir="ltr">
                                @if($faviconShown)<img src="{{ $faviconShown }}" class="inline w-3 h-3 object-contain me-1 align-[-2px]" alt="">@endif{{ $previewUrl }}
                            </div>
                            <x-ui.badge size="sm">پیش‌نمایش</x-ui.badge>
                        </div>

                        <div class="bg-gray-50/70 dark:bg-gray-950/40 text-gray-800 dark:text-gray-200 p-3 sm:p-4 sm:min-h-[290px] flex flex-col sm:flex-row gap-3 text-xs">
                            <div class="w-full sm:w-44 bg-white dark:bg-gray-800 rounded-xl p-2.5 sm:p-3 border border-gray-200/80 dark:border-gray-700/80 space-y-2.5 sm:space-y-3 shrink-0 flex flex-col justify-between shadow-2xs">
                                <div class="space-y-2 sm:space-y-3">
                                    <div class="flex items-center justify-between sm:justify-start gap-2 pb-2 border-b border-gray-100 dark:border-gray-700">
                                        <div class="flex items-center gap-2 min-w-0">
                                            @if($logoShown)
                                                <img src="{{ $logoShown }}" class="w-6 h-6 object-contain rounded shrink-0" alt="">
                                            @else
                                                <span class="w-6 h-6 rounded flex items-center justify-center font-black text-white text-xs shrink-0" :style="'background-color: ' + brandColor">{{ mb_substr($displayTitle, 0, 1) }}</span>
                                            @endif
                                            <span class="font-black text-xs text-gray-900 dark:text-white truncate">{{ $displayTitle }}</span>
                                        </div>
                                        <span class="sm:hidden text-[10px] text-gray-400 shrink-0" dir="ltr">{{ $supportPhone ? reseller_fa_num($supportPhone) : '۰۲۱...' }}</span>
                                    </div>

                                    <div class="flex sm:flex-col items-center sm:items-stretch gap-1 overflow-x-auto pb-0.5 sm:pb-0 hide-scrollbar">
                                        <div class="px-2.5 py-1.5 rounded-lg font-bold text-[11px] sm:text-xs text-white flex items-center gap-1.5 sm:gap-2 shadow-2xs shrink-0" :style="'background-color: ' + brandColor">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                                            <span>پیشخوان</span>
                                        </div>
                                        @foreach(['پرونده‌ها' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z', 'نوبت‌دهی' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'گزارش‌ها' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'] as $navLabel => $navIcon)
                                            <div class="px-2.5 py-1.5 rounded-lg text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1.5 sm:gap-2 shrink-0">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $navIcon }}"/></svg>
                                                <span>{{ $navLabel }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="hidden sm:block p-2 rounded-lg bg-gray-50 dark:bg-gray-900/60 border border-gray-100 dark:border-gray-700 text-xs text-gray-400 truncate">
                                    پشتیبانی: <span class="text-gray-700 dark:text-gray-200 font-bold">{{ $supportPhone ? reseller_fa_num($supportPhone) : '۰۲۱...' }}</span>
                                </div>
                            </div>

                            <div class="flex flex-col flex-1 min-w-0 space-y-2.5 sm:space-y-3">
                                <div class="bg-white dark:bg-gray-800 rounded-xl p-2.5 border border-gray-200/80 dark:border-gray-700/80 flex items-center justify-between gap-2 shadow-2xs">
                                    <span class="font-black text-gray-900 dark:text-white text-xs truncate">{{ $displayTitle }}</span>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <span class="inline-flex items-center gap-1 text-[11px] sm:text-xs text-white px-2 sm:px-2.5 py-1 rounded-lg font-bold shadow-2xs" :style="'background-color: ' + brandColor">
                                            <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                            <span>ثبت نوبت</span>
                                        </span>
                                        <div class="w-6 h-6 rounded-full bg-gray-200 dark:bg-gray-700 shrink-0"></div>
                                    </div>
                                </div>

                                <div class="pb-32 md:pb-0 flex grow items-start gap-2">
                                    <div class="grow p-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/80 space-y-1 min-w-0">
                                        <span class="text-[11px] sm:text-xs text-gray-400 block truncate">بیماران امروز</span>
                                        <div class="flex items-center justify-between gap-1">
                                            <span class="font-bold text-gray-900 dark:text-white text-xs">۲۴ نفر</span>
                                            <span class="w-2 h-2 rounded-full shrink-0" :style="'background-color: ' + brandColor"></span>
                                        </div>
                                    </div>
                                    <div class="grow p-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/80 space-y-1 min-w-0">
                                        <span class="text-[11px] sm:text-xs text-gray-400 block truncate">گردش مالی روز</span>
                                        <div class="flex items-center justify-between gap-1">
                                            <span class="font-bold text-gray-900 dark:text-white text-xs">۸.۵ م</span>
                                            <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="pt-2 text-center text-[11px] sm:text-xs text-gray-400 border-t border-gray-200/60 dark:border-gray-800 truncate">
                                    {{ $brandFooterText ?: ('تمامی حقوق متعلق به ' . ($brandTitle ?: 'سامانه') . ' است.') }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@error('package')
    <div data-invalid class="rounded-xl bg-red-50 dark:bg-red-950/40 p-3 text-xs font-bold text-red-600 dark:text-red-400 border border-red-200/80 dark:border-red-800/60">{{ $message }}</div>
@enderror

{{-- Bottom nav (flat, CRM wizard style) --}}
<div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3">
    <button wire:click="nextStep" type="button" wire:loading.attr="disabled"
            class="yk-btn-gold h-11 inline-flex items-center justify-center gap-2 px-6 rounded-xl text-sm font-black transition-all active:scale-95 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap w-full sm:w-auto shrink-0">
        <span wire:loading.remove wire:target="nextStep">مرحله بعد: فاکتور و پرداخت</span>
        <svg wire:loading.remove wire:target="nextStep" class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
        <span wire:loading.flex wire:target="nextStep" class="items-center gap-2">
            <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
            در حال پردازش...
        </span>
    </button>
</div>

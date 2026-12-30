{{-- White label: the same section as the redesigned tenant form (admin-pro edit-wizard/step-1-identity) --}}
@php
    $brandSaved = $tenant->branding ?? [];
    $brandImage = fn (string $key) => !empty($brandSaved[$key]) ? asset('storage/' . $brandSaved[$key]) : null;
    $tourUrl = app(\App\Tenancy\TenantManager::class)->getTenantUrl($tenant);
    $brandUploads = [
        'logo' => ['label' => 'لوگوی اختصاصی برند', 'tip' => 'حداکثر ۲ مگابایت • PNG، JPG، SVG یا WebP', 'empty' => 'انتخاب یا رها کردن فایل لوگو...', 'remove' => 'حذف لوگو', 'accept' => 'image/png,image/jpeg,image/svg+xml,image/webp', 'img' => 'max-w-full max-h-full'],
        'favicon' => ['label' => 'فاوآیکون تب مرورگر (Favicon)', 'tip' => 'فرمت ICO یا PNG • ابعاد استاندارد ۳۲×۳۲ پیکسل • حداکثر ۱ مگابایت', 'empty' => 'انتخاب یا رها کردن فاوآیکون...', 'remove' => 'حذف فاوآیکون', 'accept' => 'image/x-icon,image/png,image/svg+xml,image/jpeg,.ico', 'img' => 'size-6'],
    ];
@endphp
{{-- brandColor (not `color`: that name lives inside x-ui.color-picker). data-no-double-submit: the bar disables the button itself while saving --}}
<form class="@@container flex flex-col gap-5 sm:gap-6 m-0" data-form-errors data-no-double-submit
      x-data="{
          title: $wire.entangle('brandTitle'), footerText: $wire.entangle('brandFooterText'),
          phone: $wire.entangle('supportPhone'), email: $wire.entangle('supportEmail'), brandColor: $wire.entangle('brandPrimaryColor'),
          previews: @js(['logo' => $brandImage('brand_logo'), 'favicon' => $brandImage('brand_favicon')]),
          files: { logo: null, favicon: null }, removed: { logo: false, favicon: false }, imageErrors: {}, dragging: null, saving: false,
          faNum(v) { return String(v || '').replace(/[0-9]/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]); },
          pick(kind, file) {
              if (!file) return;
              this.files[kind] = file; this.removed[kind] = false; delete this.imageErrors['brand_' + kind];
              const reader = new FileReader();
              reader.onload = e => { this.previews[kind] = e.target.result; };
              reader.readAsDataURL(file);
          },
          drop(kind) { this.files[kind] = null; this.previews[kind] = null; this.removed[kind] = true; delete this.imageErrors['brand_' + kind]; },
          {{-- the images go through the profile page's own endpoint; the step itself is finished by saveBranding() --}}
          async saveImages() {
              const kinds = ['logo', 'favicon'].filter(k => this.files[k] || this.removed[k]);
              if (!kinds.length) return true;
              const data = new FormData();
              Object.entries({ brand_title: this.title, brand_primary_color: this.brandColor, brand_footer_text: this.footerText, support_phone: this.phone, support_email: this.email })
                  .forEach(([k, v]) => data.append(k, v || ''));
              kinds.forEach(k => this.files[k] ? data.append('brand_' + k, this.files[k]) : data.append('remove_brand_' + k, '1'));
              const res = await fetch(@js(route('tenant.branding.update')), { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) }, body: data });
              const json = await res.json();
              if (res.ok && json.success) { kinds.forEach(k => { this.files[k] = null; this.removed[k] = false; }); return true; }
              this.imageErrors = json.errors || {};
              window.toast?.error(json.message || 'ذخیره تصاویر انجام نشد.');
              return false;
          },
          async save() {
              if (this.saving) return;
              this.saving = true;
              try {
                  if (await this.saveImages()) await this.$wire.saveBranding();
              } catch (e) {
                  window.toast?.error('ارتباط با سرور برقرار نشد. دوباره تلاش کنید.');
              }
              this.saving = false;
          }
      }"
      x-on:submit.prevent="save()">
    @include('resellerhub::livewire.dashboard.steps.header', ['submit' => true, 'saving' => 'saving', 'invalid' => 'Object.keys(imageErrors).length > 0',
        'state' => '[title, footerText, phone, email, brandColor, files.logo?.name, files.favicon?.name, removed]', 'filled' => "(title || '').trim() && brandColor"])

    <div class="grid grid-cols-1 sm:grid-cols-2 items-start gap-x-6 gap-y-5">
        <div>
            <x-ui.field-label for="tour-brand-title" :required="true" tip-title="عنوان برند" tip="این عنوان در عنوان تب مرورگر، هدر پرتال و ایمیل‌های ارسالی درج می‌گردد.">عنوان برند یا نام تجاری اختصاصی سامانه</x-ui.field-label>
            <div @error('brandTitle') data-invalid @enderror data-required>
            <x-ui.input id="tour-brand-title" x-model="title" required maxlength="100" placeholder="مثال: سامانه اختصاصی درمانگاه امید"/>
            @error('brandTitle')<p class="tour-error text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <x-ui.field-label for="tour-brand-footer">متن کپی‌رایت پاورقی (Footer Copyright)</x-ui.field-label>
            <div @error('brandFooterText') data-invalid @enderror>
            <x-ui.input id="tour-brand-footer" x-model="footerText" maxlength="250" x-bind:placeholder="title ? ('تمامی حقوق برای ' + title + ' محفوظ است.') : 'مثال: تمامی حقوق این سامانه متعلق به کلینیک پارسا می‌باشد.'"/>
            @error('brandFooterText')<p class="tour-error text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <x-ui.field-label for="tour-brand-phone">تلفن پشتیبانی مشتریان (پاورقی / تیکت‌ها)</x-ui.field-label>
            <div @error('supportPhone') data-invalid @enderror>
            <x-ui.input type="tel" id="tour-brand-phone" :ltr="true" x-model="phone" maxlength="25" placeholder="۰۲۱-۸۸۸۸۸۸۸۸"/>
            @error('supportPhone')<p class="tour-error text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <x-ui.field-label for="tour-brand-email">ایمیل پشتیبانی مشتریان</x-ui.field-label>
            <div @error('supportEmail') data-invalid @enderror>
            <x-ui.input type="email" id="tour-brand-email" :ltr="true" x-model="email" maxlength="100" placeholder="support@myclinic.com"/>
            @error('supportEmail')<p class="tour-error text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    {{-- the server takes images only from plans with white label --}}
    @if($tenant->allowsWhiteLabel())
        {{-- narrower tips: the favicon one sits at the page edge --}}
        <div class="grid grid-cols-1 @lg:grid-cols-2 gap-6 [&_[role=tooltip]]:max-w-40!" wire:ignore>
            @foreach($brandUploads as $kind => $up)
                <div class="min-w-0" :data-invalid="imageErrors.brand_{{ $kind }} ? '' : null">
                    <x-ui.field-label for="tour-brand-{{ $kind }}" :tip-title="$up['label']" :tip="$up['tip']">{{ $up['label'] }}</x-ui.field-label>
                    <div class="flex items-center gap-3">
                        <label for="tour-brand-{{ $kind }}" @dragover.prevent="dragging = '{{ $kind }}'" @dragleave.prevent="dragging = null"
                               @drop.prevent="dragging = null; pick('{{ $kind }}', $event.dataTransfer.files[0])"
                               :class="imageErrors.brand_{{ $kind }} ? 'border-rose-400' : (dragging === '{{ $kind }}' ? 'border-indigo-500 bg-indigo-50/80 dark:bg-indigo-950/50' : 'border-gray-300 dark:border-gray-600 hover:border-indigo-500')"
                               class="flex-1 min-w-0 min-h-12 flex items-center justify-center gap-2 px-4 py-2.5 border-2 border-dashed rounded-xl cursor-pointer transition-colors text-xs text-gray-500 dark:text-gray-400 focus-within:border-indigo-500">
                            <svg class="w-5 h-5 shrink-0 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span class="min-w-0 truncate" x-text="files.{{ $kind }} ? files.{{ $kind }}.name : '{{ $up['empty'] }}'"></span>
                            <input type="file" id="tour-brand-{{ $kind }}" accept="{{ $up['accept'] }}" class="sr-only" @change="pick('{{ $kind }}', $event.target.files[0]); $event.target.value = ''">
                        </label>
                        <div class="size-12 shrink-0 rounded-xl border border-gray-200 dark:border-gray-700 p-1 bg-gray-50 dark:bg-gray-800/80 flex items-center justify-center overflow-hidden">
                            <template x-if="previews.{{ $kind }}"><img :src="previews.{{ $kind }}" alt="{{ $up['label'] }}" class="{{ $up['img'] }} object-contain"></template>
                            <template x-if="!previews.{{ $kind }}"><svg class="w-5 h-5 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></template>
                        </div>
                    </div>
                    <p x-show="imageErrors.brand_{{ $kind }}" x-cloak x-text="imageErrors.brand_{{ $kind }}?.[0]" class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5"></p>
                    <x-ui.link-button tone="rose" :arrow="false" x-show="previews.{{ $kind }}" x-cloak x-on:click="drop('{{ $kind }}')" class="mt-2 max-sm:px-2.5! max-sm:py-1! max-sm:text-[11px]">{{ $up['remove'] }}</x-ui.link-button>
                </div>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 @3xl:grid-cols-12 gap-6 pt-6 border-t border-gray-200/70 dark:border-gray-700/50">
        <div class="@3xl:col-span-5 min-w-0 space-y-4">
            <div @error('brandPrimaryColor') data-invalid @enderror>
                <x-ui.field-label :required="true" tip-title="رنگ سازمانی" tip="کد رنگ HEX را وارد کنید یا یکی از رنگ‌های استاندارد زیر را برگزینید.">رنگ سازمانی و تم اصلی سامانه</x-ui.field-label>
                <div wire:ignore>
                    <x-ui.color-picker x-model="brandColor" :value="$brandPrimaryColor" :swatches="collect($colorPresets)->pluck('hex')->all()"/>
                </div>
                @error('brandPrimaryColor')<p class="tour-error text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p>@enderror
            </div>
            <div class="space-y-2" wire:ignore>
                <span class="block text-xs font-bold text-gray-500 dark:text-gray-400">پالت رنگ‌های محبوب و استاندارد</span>
                <div class="grid grid-cols-2 @lg:grid-cols-4 @3xl:grid-cols-2 gap-2">
                    @foreach($colorPresets as $preset)
                        <button type="button" @click="brandColor = '{{ $preset['hex'] }}'"
                                :aria-pressed="((brandColor || '').toLowerCase() === '{{ strtolower($preset['hex']) }}').toString()"
                                :class="(brandColor || '').toLowerCase() === '{{ strtolower($preset['hex']) }}' ? 'ring-2 ring-indigo-500 dark:ring-indigo-400 border-transparent shadow-xs' : 'border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600'"
                                class="min-w-0 min-h-10 flex items-center gap-2 p-2 rounded-xl border bg-white dark:bg-gray-800 text-start transition cursor-pointer">
                            <span class="size-4 rounded-full shrink-0 shadow-2xs" style="background-color: {{ $preset['hex'] }}"></span>
                            <span class="min-w-0 text-xs font-bold leading-5 text-gray-700 dark:text-gray-200 wrap-anywhere">{{ $preset['name'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
            {{-- live preview --}}
            <div class="@3xl:col-span-7 min-w-0" wire:ignore>
                <div
                    class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-white dark:bg-gray-900 shadow-xs overflow-hidden">
                    <div
                        class="px-3.5 py-2.5 bg-gray-100/80 dark:bg-gray-800/80 border-b border-gray-200/70 dark:border-gray-700/60 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-400 inline-block"></span>
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-400 inline-block"></span>
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 inline-block"></span>
                        </div>
                        <div
                            class="flex-1 min-w-0 max-w-xs mx-auto bg-white dark:bg-gray-900/80 rounded-lg px-2.5 py-1 text-[11px] font-mono text-gray-500 dark:text-gray-400 text-center truncate border border-gray-200/80 dark:border-gray-700/60 dir-ltr">
                            <template x-if="previews.favicon"><img :src="previews.favicon" class="inline w-3 h-3 object-contain me-1 align-[-2px]"></template><span>{{ $tourUrl }}</span>
                        </div>
                        <x-ui.badge variant="indigo" size="sm">پیش‌نمایش</x-ui.badge>
                    </div>

                    <div
                        class="bg-gray-50/70 dark:bg-gray-950/40 text-gray-800 dark:text-gray-200 p-3 sm:p-4 sm:min-h-[290px] flex flex-col sm:flex-row gap-3 text-xs">
                        {{-- Responsive Sidebar: Top bar on mobile, Left/Right rail on sm+ --}}
                        <div
                            class="w-full sm:w-44 bg-white dark:bg-gray-800 rounded-xl p-2.5 sm:p-3 border border-gray-200/80 dark:border-gray-700/80 space-y-2.5 sm:space-y-3 shrink-0 flex flex-col justify-between shadow-2xs">
                            <div class="space-y-2 sm:space-y-3">
                                <div
                                    class="flex items-center justify-between sm:justify-start gap-2 pb-2 border-b border-gray-100 dark:border-gray-700">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <template x-if="previews.logo">
                                            <img :src="previews.logo"
                                                 class="w-6 h-6 object-contain rounded shrink-0">
                                        </template>
                                        <template x-if="!previews.logo">
                                            <span
                                                class="w-6 h-6 rounded flex items-center justify-center font-black text-white text-xs shrink-0"
                                                :style="'background-color: ' + brandColor">
                                                <span x-text="(title || 'P').charAt(0)"></span>
                                            </span>
                                        </template>
                                        <span
                                            class="font-black text-xs text-gray-900 dark:text-white truncate"
                                            x-text="title || 'سامانه اختصاصی'"></span>
                                    </div>
                                    <span class="sm:hidden text-[10px] text-gray-400 shrink-0 dir-ltr"
                                          x-text="phone ? faNum(phone) : '۰۲۱...'"></span>
                                </div>

                                {{-- Horizontal pill nav on mobile, stacked vertical nav on sm+ --}}
                                <div class="flex sm:flex-col items-center sm:items-stretch gap-1 overflow-x-auto pb-0.5 sm:pb-0">
                                    <div
                                        class="px-2.5 py-1.5 rounded-lg font-bold text-[11px] sm:text-xs text-white flex items-center gap-1.5 sm:gap-2 shadow-2xs shrink-0"
                                        :style="'background-color: ' + brandColor">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor"
                                             viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  stroke-width="2"
                                                  d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                                        </svg>
                                        <span>پیشخوان</span>
                                    </div>
                                    <div
                                        class="px-2.5 py-1.5 rounded-lg text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1.5 sm:gap-2 shrink-0">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor"
                                             viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  stroke-width="2"
                                                  d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                        </svg>
                                        <span>پرونده‌ها</span>
                                    </div>
                                    <div
                                        class="px-2.5 py-1.5 rounded-lg text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1.5 sm:gap-2 shrink-0">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor"
                                             viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  stroke-width="2"
                                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <span>نوبت‌دهی</span>
                                    </div>
                                    <div
                                        class="px-2.5 py-1.5 rounded-lg text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1.5 sm:gap-2 shrink-0">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor"
                                             viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  stroke-width="2"
                                                  d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                                        </svg>
                                        <span>گزارش‌ها</span>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="hidden sm:block p-2 rounded-lg bg-gray-50 dark:bg-gray-900/60 border border-gray-100 dark:border-gray-700 text-xs text-gray-400 truncate">
                                پشتیبانی: <span class="text-gray-700 dark:text-gray-200 font-bold"
                                                x-text="phone ? faNum(phone) : '۰۲۱...'"></span>
                            </div>
                        </div>

                        <div class="flex flex-col flex-1 min-w-0 space-y-2.5 sm:space-y-3">
                            <div
                                class="bg-white dark:bg-gray-800 rounded-xl p-2.5 border border-gray-200/80 dark:border-gray-700/80 flex items-center justify-between gap-2 shadow-2xs">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="font-black text-gray-900 dark:text-white text-xs truncate"
                                          x-text="title || 'سامانه اختصاصی'"></span>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <span
                                        class="inline-flex items-center gap-1 text-[11px] sm:text-xs text-white px-2 sm:px-2.5 py-1 rounded-lg font-bold shadow-2xs"
                                        :style="'background-color: ' + brandColor">
                                        <svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  stroke-width="2.5" d="M12 4v16m8-8H4"/>
                                        </svg>
                                        <span>ثبت نوبت</span>
                                    </span>
                                    <div class="w-6 h-6 rounded-full bg-gray-200 dark:bg-gray-700 shrink-0"></div>
                                </div>
                            </div>

                            <div class="pb-32 md:pb-0 flex grow items-start gap-2">
                                <div
                                    class="grow p-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/80 space-y-1 min-w-0">
                                    <span class="text-[11px] sm:text-xs text-gray-400 block truncate">بیماران امروز</span>
                                    <div class="flex items-center justify-between gap-1">
                                        <span
                                            class="font-bold text-gray-900 dark:text-white text-xs">۲۴ نفر</span>
                                        <span class="w-2 h-2 rounded-full shrink-0"
                                              :style="'background-color: ' + brandColor"></span>
                                    </div>
                                </div>
                                <div
                                    class="grow p-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/80 space-y-1 min-w-0">
                                    <span class="text-[11px] sm:text-xs text-gray-400 block truncate">گردش مالی روز</span>
                                    <div class="flex items-center justify-between gap-1">
                                        <span
                                            class="font-bold text-gray-900 dark:text-white text-xs">۸.۵ م</span>
                                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                                    </div>
                                </div>
                            </div>
                            <div
                                class="pt-2 text-center text-[11px] sm:text-xs text-gray-400 border-t border-gray-200/60 dark:border-gray-800 truncate"
                                x-text="footerText || ('تمامی حقوق متعلق به ' + (title || 'سامانه') + ' است.')"></div>
                        </div>

                    </div>
                </div>
            </div>
    </div>

</form>

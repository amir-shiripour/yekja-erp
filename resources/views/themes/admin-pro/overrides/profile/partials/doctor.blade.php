<div class="space-y-6">
    @php
        $jsonPath = resource_path('data/iran-provinces-cities.json');
        $provincesData = file_exists($jsonPath) ? json_decode(file_get_contents($jsonPath), true) : [];
        $provinceOptions = array_combine(array_keys($provincesData), array_keys($provincesData));

        $btnPrimary = 'inline-flex items-center justify-center gap-2 h-11 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed';
        $btnLight = 'inline-flex items-center justify-center gap-1 h-11 px-4 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-900/40 dark:hover:bg-indigo-900/70 text-indigo-700 dark:text-indigo-300 text-xs font-bold transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed';
    @endphp

    {{-- Visibility hint --}}
    <x-ui.alert>هر بخشی که چک‌باکس «نمایش عمومی» آن فعال باشد، در صفحه پروفایل عمومی شما نمایش داده می‌شود.</x-ui.alert>

    <form method="POST"
          action="{{ route('user.doctor-profile.about.update') }}"
          id="doctor-about-form"
          data-form-errors
          @submit="addSpecialty(); addEducation();"
          @input="check()" @change="check()"
          x-effect="[province, city, specialties.length, educations.length]; check()"
          x-data="{
              ...dirtyForm(@js(old('medical_system_number') !== null), ['visibility_about_me']),
              province: '{{ old('province', $profile->province ?? '') }}',
              city: '{{ old('city', $profile->city ?? '') }}',
              provincesData: @js($provincesData),
              cities: [],
              specialties: @js(
                  old('specialty') !== null
                      ? (is_array(old('specialty')) ? old('specialty') : (json_decode(old('specialty'), true) ?: (old('specialty') ? [old('specialty')] : [])))
                      : ($profile->specialties_list ?? [])
              ),
              newSpecialty: '',
              educations: @js(
                  old('education') !== null
                      ? (is_array(old('education')) ? old('education') : (json_decode(old('education'), true) ?: (old('education') ? [old('education')] : [])))
                      : ($profile->education_list ?? [])
              ),
              newEducation: '',
              addSpecialty() {
                  const val = this.newSpecialty.trim();
                  if (val && !this.specialties.includes(val)) {
                      this.specialties.push(val);
                  }
                  this.newSpecialty = '';
              },
              removeSpecialty(index) {
                  this.specialties.splice(index, 1);
              },
              addEducation() {
                  const val = this.newEducation.trim();
                  if (val && !this.educations.includes(val)) {
                      this.educations.push(val);
                  }
                  this.newEducation = '';
              },
              removeEducation(index) {
                  this.educations.splice(index, 1);
              },
              init() {
                  if (this.province && this.provincesData[this.province]) {
                      this.cities = this.provincesData[this.province];
                  }
                  this.$watch('province', (val) => {
                      this.cities = (val && this.provincesData[val]) ? this.provincesData[val] : [];
                      if (val && this.cities && !this.cities.includes(this.city)) {
                          this.city = '';
                      }
                  });
              }
          }"
    >
        @csrf

        <x-ui.card title="اطلاعات ارائه‌دهنده / پزشک" body-class="p-5 sm:p-6 space-y-12 sm:space-y-8">
            <x-slot:icon><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg></x-slot:icon>

            {{-- SECTION 1: Professional details --}}
            <div class="space-y-4">
                <h3 class="flex items-center gap-2 text-sm font-black text-gray-900 dark:text-white"><span class="size-2 rounded-full bg-indigo-500 shrink-0" aria-hidden="true"></span>مشخصات تخصصی و سوابق</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="min-w-0">
                        <x-ui.field-label for="dp-medical_system_number">شماره نظام پزشکی</x-ui.field-label>
                        <x-ui.input id="dp-medical_system_number" name="medical_system_number" :value="old('medical_system_number', $profile->medical_system_number)" placeholder="مثال: ۱۲۳۴۵۶"/>
                        @error('medical_system_number')<p data-invalid class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div class="min-w-0">
                        <x-ui.field-label for="dp-experience">سابقه کار و تجربه</x-ui.field-label>
                        <div class="relative">
                            <x-ui.input type="number" id="dp-experience" name="experience" min="0" max="80" class="pl-24" :value="old('experience', $profile->experience_years ?? $profile->experience)" placeholder="مثال: ۱۰"/>
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-500 dark:text-gray-400">سال سابقه</span>
                        </div>
                        @error('experience')<p data-invalid class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2 min-w-0">
                        <x-ui.field-label for="dp-specialty" tip="چند انتخابی / با فشردن Enter یا دکمه افزودن اضافه کنید" tip-title="تخصص و حیطه فعالیت">تخصص و حیطه فعالیت</x-ui.field-label>
                        <input type="hidden" name="specialty" :value="JSON.stringify(specialties)">
                        <div class="flex items-center gap-2">
                            <x-ui.input id="dp-specialty" class="min-w-0 flex-1" x-model="newSpecialty" x-on:keydown.enter.prevent="addSpecialty()" x-on:keydown.comma.prevent="addSpecialty()" placeholder="عنوان تخصص را بنویسید (مثال: جراحی فک و صورت، ایمپلنتولوژیست)..."/>
                            <button type="button" @click="addSpecialty()" :disabled="!newSpecialty.trim()" aria-label="افزودن تخصص" class="{{ $btnLight }} shrink-0 max-sm:w-11 max-sm:px-0">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                <span class="max-sm:hidden">افزودن</span>
                            </button>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-2" x-show="specialties.length > 0">
                            <template x-for="(item, index) in specialties" :key="index">
                                <x-ui.badge size="md" class="max-w-full whitespace-normal!">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="min-w-0 wrap-anywhere" x-text="item"></span>
                                        <button type="button" @click="removeSpecialty(index)" class="shrink-0 rounded p-0.5 text-indigo-400 hover:text-red-500 cursor-pointer" title="حذف" aria-label="حذف"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                                    </span>
                                </x-ui.badge>
                            </template>
                        </div>
                        @error('specialty')<p data-invalid class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2 min-w-0">
                        <x-ui.field-label for="dp-education" tip="چند انتخابی / با فشردن Enter یا دکمه افزودن اضافه کنید" tip-title="تحصیلات و مدارک علمی">تحصیلات و مدارک علمی</x-ui.field-label>
                        <input type="hidden" name="education" :value="JSON.stringify(educations)">
                        <div class="flex items-center gap-2">
                            <x-ui.input id="dp-education" class="min-w-0 flex-1" x-model="newEducation" x-on:keydown.enter.prevent="addEducation()" x-on:keydown.comma.prevent="addEducation()" placeholder="مدرک تحصیلی یا گواهی علمی را بنویسید (مثال: بورد تخصصی، فلوشیپ لیزر از آلمان)..."/>
                            <button type="button" @click="addEducation()" :disabled="!newEducation.trim()" aria-label="افزودن مدرک" class="{{ $btnLight }} shrink-0 max-sm:w-11 max-sm:px-0">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                <span class="max-sm:hidden">افزودن</span>
                            </button>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-2" x-show="educations.length > 0">
                            <template x-for="(item, index) in educations" :key="index">
                                <x-ui.badge size="md" class="max-w-full whitespace-normal!">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="min-w-0 wrap-anywhere" x-text="item"></span>
                                        <button type="button" @click="removeEducation(index)" class="shrink-0 rounded p-0.5 text-indigo-400 hover:text-red-500 cursor-pointer" title="حذف" aria-label="حذف"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                                    </span>
                                </x-ui.badge>
                            </template>
                        </div>
                        @error('education')<p data-invalid class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- SECTION 2: Clinic & Location details --}}
            <div class="space-y-4">
                <h3 class="flex items-center gap-2 text-sm font-black text-gray-900 dark:text-white"><span class="size-2 rounded-full bg-indigo-500 shrink-0" aria-hidden="true"></span>اطلاعات کلینیک / مطب و موقعیت مکانی</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2 min-w-0">
                        <x-ui.field-label for="dp-clinic_name">نام کلینیک / مطب / مرکز درمانی</x-ui.field-label>
                        <x-ui.input id="dp-clinic_name" name="clinic_name" :value="old('clinic_name', $profile->clinic_name)" placeholder="مثال: کلینیک تخصصی مهر"/>
                        @error('clinic_name')<p data-invalid class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div class="min-w-0">
                        <x-ui.field-label>استان</x-ui.field-label>
                        <x-ui.searchable-select name="province" x-model="province" size="lg" :options="$provinceOptions" :value="old('province', $profile->province ?? '')"
                                     placeholder="انتخاب استان..." search-placeholder="جستجوی استان..."/>
                        @error('province')<p data-invalid class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    {{-- cities of the chosen province; locked until there is one --}}
                    <div class="min-w-0">
                        <x-ui.field-label>شهر</x-ui.field-label>
                        <div :inert="!province" :class="!province && 'opacity-60'">
                            <x-ui.searchable-select name="city" x-model="city" size="lg" dynamic-options="cities" x-init="placeholder = province ? placeholder : 'ابتدا استان را انتخاب کنید'; $watch('province', v => placeholder = v ? 'انتخاب شهر...' : 'ابتدا استان را انتخاب کنید')" :value="old('city', $profile->city ?? '')"
                                         placeholder="انتخاب شهر..." search-placeholder="جستجوی شهر..." empty-text="شهری یافت نشد"/>
                        </div>
                        @error('city')<p data-invalid class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2 min-w-0">
                        <x-ui.field-label for="dp-clinic_address">نشانی دقیق کلینیک / مطب</x-ui.field-label>
                        <x-ui.input id="dp-clinic_address" name="clinic_address" :value="old('clinic_address', $profile->clinic_address)" placeholder="مثال: خیابان شریعتی، بالاتر از میرداماد، پلاک ۱۰۰، طبقه ۲"/>
                        @error('clinic_address')<p data-invalid class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            {{-- SECTION 3: About / Bio --}}
            <div class="space-y-4">
                <h3 class="flex items-center gap-2 text-sm font-black text-gray-900 dark:text-white"><span class="size-2 rounded-full bg-indigo-500 shrink-0" aria-hidden="true"></span>درباره پزشک / بیوگرافی</h3>
                <div>
                    <x-ui.field-label for="dp-about_me">توضیحات و بیوگرافی معرفی</x-ui.field-label>
                    <x-ui.textarea id="dp-about_me" name="about_me" rows="4" placeholder="توضیحاتی در مورد سوابق، حوزه‌های درمانی، دوره‌های تخصصی و خدمات...">{{ old('about_me', $profile->about_me) }}</x-ui.textarea>
                    @error('about_me')<p data-invalid class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror

                    <div class="mt-3 flex items-center justify-between gap-3 rounded-xl bg-gray-100/80 dark:bg-gray-900/40 px-4 py-3">
                        <span class="min-w-0 text-xs font-bold leading-5 text-gray-700 dark:text-gray-300">نمایش بیوگرافی در صفحه عمومی پروفایل</span>
                        <x-ui.toggle size="sm" name="visibility_about_me" :checked="$profile->isVisible('about_me')" onchange="toggleVisibility('about_me', this)" aria-label="نمایش بیوگرافی در صفحه عمومی پروفایل"/>
                    </div>
                </div>
            </div>

            <div class="border-t border-gray-100 dark:border-gray-700/40 pt-4 flex justify-end">
                    <button type="submit" :disabled="!dirty && !newSpecialty.trim() && !newEducation.trim()" class="{{ $btnPrimary }} w-full sm:w-auto">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>ذخیره اطلاعات</span>
                    </button>
                </div>
        </x-ui.card>
    </form>

    @php
        $stats = $profile->stats;
    @endphp

    {{-- CARD: Doctor Stats & Trust Badges --}}
    <form method="POST"
          action="{{ route('user.doctor-profile.update.stats') }}"
          data-form-errors
          @input="check()" @change="check()"
          x-effect="[mode, visStats, visRating, visSatisfaction, visBookings, visEndorsements]; check()"
          x-data="{
              ...dirtyForm(@js(old('mode') !== null)),
              mode: '{{ old('mode', $stats['mode'] ?? 'manual') }}',
              visStats: {{ $profile->isVisible('stats') ? 'true' : 'false' }},
              visRating: {{ $profile->isVisible('rating') ? 'true' : 'false' }},
              visSatisfaction: {{ $profile->isVisible('satisfaction') ? 'true' : 'false' }},
              visBookings: {{ $profile->isVisible('successful_bookings') ? 'true' : 'false' }},
              visEndorsements: {{ $profile->isVisible('endorsements') ? 'true' : 'false' }},
          }">
        @csrf

        <x-ui.card title="آمار، امتیاز و اعتبارسنجی ارائه‌دهنده" icon-tone="amber" body-class="p-5 sm:p-6 space-y-6">
            <x-slot:icon><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg></x-slot:icon>
            <x-slot:actions>
                <div class="ms-auto flex items-center gap-2">
                    <span class="text-xs font-bold text-gray-500 dark:text-gray-400">نمایش کل بخش:</span>
                    <x-ui.toggle size="sm" name="visibility_stats" x-model="visStats" aria-label="نمایش کل بخش"/>
                </div>
            </x-slot:actions>

            {{-- MODE SELECTOR --}}
            <div>
                <x-ui.field-label>منبع و روش محاسبه آمار:</x-ui.field-label>
                @php $modeOptions = ['manual' => 'تنظیم دستی (Manual)', 'auto' => 'محاسبه خودکار و هوشمند (Auto)']; @endphp
                {{-- the hidden segment still carries the "mode" field on phones --}}
                <div class="max-sm:hidden"><x-ui.segmented-button name="mode" model="mode" :options="$modeOptions"/></div>
                <div class="sm:hidden"><x-ui.select x-model="mode" :options="$modeOptions" :value="old('mode', $stats['mode'] ?? 'manual')" :searchable="false" :clearable="false"/></div>
                <x-ui.alert class="mt-3">
                    <span x-show="mode !== 'auto'">در حالت دستی، مقادیر و آمار به صورت دلخواه توسط پزشک وارد می‌شوند.</span>
                    <span x-show="mode === 'auto'" x-cloak>در حالت خودکار، مقادیر مستقیماً بر اساس سوابق نوبت‌دهی و بازخوردهای ثبت‌شده محاسبه خواهند شد و مقادیر زیر به عنوان پشتیبان (Fallback) در نظر گرفته می‌شوند.</span>
                </x-ui.alert>
            </div>

            {{-- 4 STAT ITEMS: switch off = fields locked. readonly, not disabled: the server resets values it doesn't receive --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="flex min-w-0 flex-col gap-6 rounded-xl bg-gray-100/80 dark:bg-gray-900/40 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="min-w-0 text-xs font-bold leading-5 text-gray-800 dark:text-gray-200">امتیاز و تعداد نظرات</h4>
                            <x-ui.toggle size="sm" name="visibility_rating" x-model="visRating" aria-label="نمایش عمومی: امتیاز و تعداد نظرات"/>
                        </div>
                        <div class="mt-auto grid grid-cols-2 gap-3">
                            <div class="flex min-w-0 flex-col justify-end">
                                <x-ui.field-label for="dp-rating">امتیاز (از ۵)</x-ui.field-label>
                                <x-ui.input type="number" id="dp-rating" x-bind:readonly="!visRating" x-bind:tabindex="visRating ? null : -1" name="rating" step="0.1" min="1" max="5" :value="old('rating', $stats['rating'] ?? 4.8)" class="read-only:opacity-50 read-only:cursor-not-allowed"/>
                                @error('rating')<p data-invalid class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            </div>
                            <div class="flex min-w-0 flex-col justify-end">
                                <x-ui.field-label for="dp-reviews_count">تعداد نظرات</x-ui.field-label>
                                <x-ui.input type="number" id="dp-reviews_count" x-bind:readonly="!visRating" x-bind:tabindex="visRating ? null : -1" name="reviews_count" min="0" :value="old('reviews_count', $stats['reviews_count'] ?? 0)" class="read-only:opacity-50 read-only:cursor-not-allowed"/>
                                @error('reviews_count')<p data-invalid class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="flex min-w-0 flex-col gap-6 rounded-xl bg-gray-100/80 dark:bg-gray-900/40 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="min-w-0 text-xs font-bold leading-5 text-gray-800 dark:text-gray-200">درصد رضایت / پیشنهاد کاربران</h4>
                            <x-ui.toggle size="sm" name="visibility_satisfaction" x-model="visSatisfaction" aria-label="نمایش عمومی: درصد رضایت / پیشنهاد کاربران"/>
                        </div>
                        <div class="mt-auto grid grid-cols-1 gap-3">
                            <div class="flex min-w-0 flex-col justify-end">
                                <x-ui.field-label for="dp-satisfaction_rate">درصد پیشنهاد کاربران (۰ تا ۱۰۰)</x-ui.field-label>
                                <div class="relative">
                                    <x-ui.input type="number" id="dp-satisfaction_rate" x-bind:readonly="!visSatisfaction" x-bind:tabindex="visSatisfaction ? null : -1" name="satisfaction_rate" min="0" max="100" :value="old('satisfaction_rate', $stats['satisfaction_rate'] ?? 95)" class="pl-10 read-only:opacity-50 read-only:cursor-not-allowed"/>
                                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-400">٪</span>
                                </div>
                                @error('satisfaction_rate')<p data-invalid class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="flex min-w-0 flex-col gap-6 rounded-xl bg-gray-100/80 dark:bg-gray-900/40 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="min-w-0 text-xs font-bold leading-5 text-gray-800 dark:text-gray-200">تعداد نوبت‌های موفق در سامانه</h4>
                            <x-ui.toggle size="sm" name="visibility_successful_bookings" x-model="visBookings" aria-label="نمایش عمومی: تعداد نوبت‌های موفق در سامانه"/>
                        </div>
                        <div class="mt-auto grid grid-cols-2 gap-3">
                            <div class="flex min-w-0 flex-col justify-end">
                                <x-ui.field-label for="dp-successful_bookings_count">تعداد نوبت‌های موفق</x-ui.field-label>
                                <x-ui.input type="number" id="dp-successful_bookings_count" x-bind:readonly="!visBookings" x-bind:tabindex="visBookings ? null : -1" name="successful_bookings_count" min="0" :value="old('successful_bookings_count', $stats['successful_bookings_count'] ?? 0)" class="read-only:opacity-50 read-only:cursor-not-allowed"/>
                                @error('successful_bookings_count')<p data-invalid class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            </div>
                            <div class="flex min-w-0 flex-col justify-end">
                                <x-ui.field-label for="dp-platform_name">نام سامانه در متن</x-ui.field-label>
                                <x-ui.input type="text" id="dp-platform_name" x-bind:readonly="!visBookings" x-bind:tabindex="visBookings ? null : -1" name="platform_name" :value="old('platform_name', $stats['platform_name'] ?? '')" :placeholder="'پیش‌فرض: ' . (config('app.name') ?: 'دکترتو')" class="read-only:opacity-50 read-only:cursor-not-allowed"/>
                                @error('platform_name')<p data-invalid class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="flex min-w-0 flex-col gap-6 rounded-xl bg-gray-100/80 dark:bg-gray-900/40 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="min-w-0 text-xs font-bold leading-5 text-gray-800 dark:text-gray-200">تاییدیه پزشکان و همکاران</h4>
                            <x-ui.toggle size="sm" name="visibility_endorsements" x-model="visEndorsements" aria-label="نمایش عمومی: تاییدیه پزشکان و همکاران"/>
                        </div>
                        <div class="mt-auto grid grid-cols-1 gap-3">
                            <div class="flex min-w-0 flex-col justify-end">
                                <x-ui.field-label for="dp-endorsements_count">تعداد پزشکان تایید‌کننده</x-ui.field-label>
                                <x-ui.input type="number" id="dp-endorsements_count" x-bind:readonly="!visEndorsements" x-bind:tabindex="visEndorsements ? null : -1" name="endorsements_count" min="0" :value="old('endorsements_count', $stats['endorsements_count'] ?? 0)" placeholder="مثال: ۱۰" class="read-only:opacity-50 read-only:cursor-not-allowed"/>
                                @error('endorsements_count')<p data-invalid class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
            </div>

            <div class="border-t border-gray-100 dark:border-gray-700/40 pt-4 flex justify-end">
                    <button type="submit" :disabled="!dirty" class="{{ $btnPrimary }} w-full sm:w-auto">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>ذخیره تنظیمات آمار و اعتبارسنجی</span>
                    </button>
                </div>
        </x-ui.card>
    </form>

    @php
        $insurances = $profile->insurances;
        if (is_string($insurances)) $insurances = json_decode($insurances, true);
        if (!is_array($insurances)) $insurances = [];
    @endphp

    <form method="POST"
          action="{{ route('user.doctor-profile.update.insurance') }}"
          enctype="multipart/form-data"
          data-form-errors
          x-effect="[selected.length]; check()"
          x-data="{ ...dirtyForm(@js(old('insurances') !== null), ['_token']), ...insuranceSelector(@js($insurances)) }">
        @csrf

        <x-ui.card title="بیمه‌های طرف قرارداد" body-class="p-5 sm:p-6 space-y-4">
            <x-slot:icon><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg></x-slot:icon>
            <x-slot:actions>
                <div class="ms-auto flex items-center gap-2">
                    <span class="text-xs font-bold text-gray-500 dark:text-gray-400">نمایش عمومی</span>
                    <x-ui.toggle size="sm" :checked="$profile->isVisible('insurances')" onchange="toggleVisibility('insurances', this)" aria-label="نمایش عمومی: بیمه‌های طرف قرارداد"/>
                </div>
            </x-slot:actions>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3" x-show="selected.length > 0">
                <template x-for="(item, index) in selected" :key="index">
                    <div class="flex min-w-0 items-center gap-2.5 rounded-xl border border-gray-100 dark:border-gray-700/50 bg-gray-50/70 dark:bg-gray-900/40 px-3 py-2">
                        <div class="w-9 h-9 shrink-0 overflow-hidden rounded-lg bg-white dark:bg-gray-800 flex items-center justify-center">
                            <img x-show="item.preview || item.logo" alt=""
                                 :src="item.preview ? item.preview : `/storage/${item.logo}`"
                                 class="w-full h-full object-cover">
                            <span x-show="!item.preview && !item.logo"
                                  x-text="item.name.charAt(0)"
                                  class="text-xs font-bold text-gray-500"></span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p x-text="item.name" class="text-xs font-bold leading-5 wrap-anywhere text-gray-800 dark:text-white"></p>
                            <p class="text-[11px] text-gray-400"
                               x-text="item.preview ? 'لوگوی جدید' : (item.logo ? 'ذخیره شده' : 'بدون لوگو')"></p>
                        </div>
                        <button type="button" @click="remove(index)" title="حذف" aria-label="حذف"
                                class="w-7 h-7 shrink-0 rounded-lg flex items-center justify-center text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors cursor-pointer"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>
                </template>
            </div>
            <x-ui.empty-state x-show="selected.length === 0" class="py-8!" title="هنوز بیمه‌ای اضافه نشده." description="">
                <x-slot:icon><span class="[&>svg]:w-8 [&>svg]:h-8"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg></span></x-slot:icon>
            </x-ui.empty-state>

            <div class="grid grid-cols-1 sm:grid-cols-[1fr_1fr_auto] items-end gap-3">
                <div class="min-w-0">
                    <x-ui.field-label for="dp-insurance-name">نام بیمه</x-ui.field-label>
                    <x-ui.input id="dp-insurance-name" x-model="newItem" placeholder="مثال: بیمه ایران"/>
                </div>
                <div class="min-w-0">
                    <x-ui.field-label for="dp-insurance-logo">لوگو</x-ui.field-label>
                    <input type="file" id="dp-insurance-logo" x-ref="logo" accept="image/*"
                           class="block w-full h-11 p-1.5 rounded-xl border border-dashed border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 text-[11px] text-gray-500 dark:text-gray-400 cursor-pointer file:me-2 file:h-full file:rounded-lg file:border-0 file:bg-indigo-50 dark:file:bg-indigo-900/40 file:px-3 file:text-[11px] file:font-bold file:text-indigo-700 dark:file:text-indigo-300">
                </div>
                <button type="button" @click="addNew()" :disabled="!newItem.trim()" class="{{ $btnLight }}">
                    افزودن بیمه
                </button>
            </div>

            <input type="hidden" name="insurances"
                   :value="selected.length ? JSON.stringify(selected) : ''">
            @error('insurances')<p data-invalid class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror

            <div class="border-t border-gray-100 dark:border-gray-700/40 pt-4 flex justify-end">
                    <button type="submit" :disabled="!dirty" class="{{ $btnPrimary }} w-full sm:w-auto">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>ذخیره بیمه‌ها</span>
                    </button>
                </div>
        </x-ui.card>
    </form>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

        {{-- PHOTO GALLERY --}}
        <x-ui.card title="گالری تصاویر" class="min-w-0" body-class="p-5 sm:p-6 space-y-4">
            <x-slot:icon><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></x-slot:icon>
            <x-slot:actions>
                {{-- Visibility saves via the about form on page reload --}}
                <form id="gallery-vis-form" method="POST" action="{{ route('user.doctor-profile.about.update') }}" class="hidden">
                    @csrf
                    <input type="hidden" name="medical_system_number"
                           value="{{ $profile->medical_system_number }}">
                    <input type="hidden" name="visibility_about"
                           value="{{ $profile->isVisible('about_me') ? '1' : '' }}">
                    <input type="hidden" name="visibility_insurances"
                           value="{{ $profile->isVisible('insurances') ? '1' : '' }}">
                    <input type="hidden" name="visibility_gallery" id="gallery-vis-input"
                           value="{{ $profile->isVisible('gallery') ? '1' : '' }}">
                    <input type="hidden" name="visibility_video"
                           value="{{ $profile->isVisible('video') ? '1' : '' }}">
                </form>
                <div class="ms-auto flex items-center gap-2">
                    <span class="text-xs font-bold text-gray-500 dark:text-gray-400">نمایش عمومی</span>
                    <x-ui.toggle size="sm" :checked="$profile->isVisible('gallery')" onchange="toggleVisibility('gallery', this)" aria-label="نمایش عمومی: گالری تصاویر"/>
                </div>
            </x-slot:actions>

            {{-- Existing photos --}}
            @if($photos->count())
                <x-ui.show-more :count="$photos->count()" :limit="12" button-class="col-span-full" class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    @foreach($photos as $photo)
                        <div class="relative min-w-0 overflow-hidden rounded-xl border border-gray-100 dark:border-gray-700/50 aspect-square"
                             @if($loop->index >= 12) x-show="more" x-collapse x-cloak @endif>
                            <img src="{{ asset('storage/'.$photo->file_path) }}" alt="" loading="lazy"
                                 class="w-full h-full object-cover">
                            <form method="POST"
                                  action="{{ route('user.doctor-profile.media.delete', $photo->id) }}"
                                  class="absolute bottom-1.5 left-1.5">
                                @csrf
                                @method('DELETE')
                                <x-ui.delete-button/>
                            </form>
                        </div>
                    @endforeach
                </x-ui.show-more>
            @else
                <x-ui.empty-state class="py-8!" title="هنوز تصویری اضافه نشده." description="">
                    <x-slot:icon><span class="[&>svg]:w-8 [&>svg]:h-8"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></span></x-slot:icon>
                </x-ui.empty-state>
            @endif

            {{-- Upload area --}}
            <form method="POST" action="{{ route('user.doctor-profile.photo-upload') }}" enctype="multipart/form-data" data-form-errors>
                    @csrf
                    @error('photos')<p data-invalid class="mb-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    <input id="photos" type="file" name="photos[]" multiple accept="image/*" class="sr-only peer"
                           onchange="this.form.submit()">
                    <label for="photos" class="flex w-full cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/40 px-4 py-5 text-center transition-colors hover:border-indigo-400 peer-focus-visible:border-indigo-500 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500/30">
                        <span class="text-gray-400 [&>svg]:w-6 [&>svg]:h-6"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg></span>
                        <span class="text-xs font-bold text-gray-700 dark:text-gray-300">افزودن تصویر</span>
                        <span class="text-[11px] text-gray-400">حداکثر ۱۲ تصویر — هر تصویر تا ۱۰ مگابایت</span>
                    </label>
                </form>
        </x-ui.card>

        {{-- VIDEO GALLERY --}}
        <x-ui.card title="گالری ویدیوها" class="min-w-0" body-class="p-5 sm:p-6 space-y-4">
            <x-slot:icon><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9A2.25 2.25 0 0013.5 5.25h-9A2.25 2.25 0 002.25 7.5v9A2.25 2.25 0 004.5 18.75z"/></svg></x-slot:icon>
            <x-slot:actions>
                <form id="video-vis-form" method="POST" action="{{ route('user.doctor-profile.about.update') }}" class="hidden">
                    @csrf
                    <input type="hidden" name="medical_system_number"
                           value="{{ $profile->medical_system_number }}">
                    <input type="hidden" name="visibility_about"
                           value="{{ $profile->isVisible('about') ? '1' : '' }}">
                    <input type="hidden" name="visibility_insurances"
                           value="{{ $profile->isVisible('insurances') ? '1' : '' }}">
                    <input type="hidden" name="visibility_gallery"
                           value="{{ $profile->isVisible('gallery') ? '1' : '' }}">
                    <input type="hidden" name="visibility_video" id="video-vis-input"
                           value="{{ $profile->isVisible('video') ? '1' : '' }}">
                </form>
                <div class="ms-auto flex items-center gap-2">
                    <span class="text-xs font-bold text-gray-500 dark:text-gray-400">نمایش عمومی</span>
                    <x-ui.toggle size="sm" :checked="$profile->isVisible('video')" onchange="toggleVisibility('video', this)" aria-label="نمایش عمومی: گالری ویدیو"/>
                </div>
            </x-slot:actions>

            {{-- Existing videos --}}
            @if($videos->count())
                <x-ui.show-more :count="$videos->count()" class="grid grid-cols-1 sm:grid-cols-2 gap-3" button-class="col-span-full">
                    @foreach($videos as $video)
                        <div class="min-w-0 rounded-xl border border-gray-100 dark:border-gray-700/50 p-2"
                             @if($loop->index >= 6) x-show="more" x-collapse x-cloak @endif>
                            <video controls preload="metadata" class="w-full rounded-lg aspect-video">
                                <source src="{{ asset('storage/'.$video->file_path) }}">
                            </video>
                            <form method="POST"
                                  action="{{ route('user.doctor-profile.media.delete', $video->id) }}"
                                  class="mt-2 flex items-center justify-between gap-2">
                                @csrf
                                @method('DELETE')
                                <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400">حذف ویدیو</span>
                                <x-ui.delete-button/>
                            </form>
                        </div>
                    @endforeach
                </x-ui.show-more>
            @else
                <x-ui.empty-state class="py-8!" title="هنوز ویدیویی اضافه نشده." description="">
                    <x-slot:icon><span class="[&>svg]:w-8 [&>svg]:h-8"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9A2.25 2.25 0 0013.5 5.25h-9A2.25 2.25 0 002.25 7.5v9A2.25 2.25 0 004.5 18.75z"/></svg></span></x-slot:icon>
                </x-ui.empty-state>
            @endif

            {{-- Upload area --}}
            <form method="POST" action="{{ route('user.doctor-profile.video-upload') }}" enctype="multipart/form-data" data-form-errors>
                    @csrf
                    @error('videos')<p data-invalid class="mb-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    <input id="videos" type="file" name="videos[]" multiple accept="video/*" class="sr-only peer"
                           onchange="this.form.submit()">
                    <label for="videos" class="flex w-full cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/40 px-4 py-5 text-center transition-colors hover:border-indigo-400 peer-focus-visible:border-indigo-500 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500/30">
                        <span class="text-gray-400 [&>svg]:w-6 [&>svg]:h-6"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9A2.25 2.25 0 0013.5 5.25h-9A2.25 2.25 0 002.25 7.5v9A2.25 2.25 0 004.5 18.75z"/></svg></span>
                        <span class="text-xs font-bold text-gray-700 dark:text-gray-300">افزودن ویدیو</span>
                        <span class="text-[11px] text-gray-400">حداکثر ۲۰ مگابایت</span>
                    </label>
                </form>
        </x-ui.card>
    </div>
</div>

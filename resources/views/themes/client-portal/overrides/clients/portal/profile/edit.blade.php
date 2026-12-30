@extends('clients::layouts.client')

@php
    $title = 'پروفایل کاربری';
    $portalAccess = app(\Modules\Clients\App\Services\ClientPortalConfigService::class)->access();
    $allowProfileEdit = (bool) ($portalAccess['allow_profile_edit'] ?? true);
    $allowPasswordChange = (bool) ($portalAccess['allow_password_change'] ?? true);
    // گروه‌ها را برای تب‌ها آماده می‌کنیم
    $groups = array_keys($groupedFields);
    // display only: the group holding the username moves into «امنیت و ورود»; the other groups keep their own tab
    $loginGroup = collect($groupedFields)->search(fn ($fields) => collect($fields)->contains('id', 'username'));
    $tabGroups = array_values(array_filter($groups, fn ($g) => $g !== $loginGroup));
    $firstGroup = $tabGroups[0] ?? 'addresses';

    $baseInputClass = "h-10 w-full rounded-xl border-0 bg-gray-100 dark:bg-gray-800 px-4 text-sm! text-gray-900 dark:text-gray-100 outline-none placeholder:text-gray-400 placeholder:text-xs md:placeholder:text-sm focus:ring-2 focus:ring-(--portal-primary)";

    $lockedInputClass = "h-10 w-full rounded-xl border-0 bg-gray-100 dark:bg-gray-800 px-4 text-sm! text-gray-500 dark:text-gray-400 outline-none cursor-not-allowed";

    // display only: the tab list shared by the phone chips and the desktop side list
    $idCardIcon = ['M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2'];
    $tabList = [];
    foreach ($tabGroups as $groupName) {
        $tabList[] = ['id' => $groupName, 'label' => $groupName, 'icon' => $idCardIcon];
    }
    $tabList[] = ['id' => 'addresses', 'label' => 'آدرس‌های من', 'icon' => ['M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z', 'M15 11a3 3 0 11-6 0 3 3 0 016 0z']];
    $tabList[] = ['id' => 'security', 'label' => 'امنیت و ورود', 'icon' => ['M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z']];
    $numericIds = ['phone', 'mobile', 'national_code', 'postal_code'];
    $saveIcon = 'M5 13l4 4L19 7';
    $lockIcon = 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z';
    $eyeIcon = 'M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z';
@endphp

@section('content')
    <x-portal.page-header :title="$title" :back="route('client.dashboard')" dark />
    @includeIf('partials.jalali-date-picker')

    <div class="max-w-7xl" x-data="{
            activeTab: '{{ $firstGroup }}',
            dirty: false,
            phonePop: false,
            switchTab(tab) {
                this.activeTab = tab;
            }
        }" @keydown.escape.window="phonePop = false">

        {{-- نمایش پیام‌ها --}}
        @if (session('success'))
            <div class="mb-4 flex items-center gap-3 rounded-(--portal-radius) bg-emerald-50 p-4 text-emerald-700 lg:mb-6" role="status">
                <x-portal.status-icon tone="success" />
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        <div class="lg:grid lg:grid-cols-4 lg:items-start lg:gap-6">

            {{-- identity on top of the menu card (desktop); on phones the card holds the identity only, the tabs follow as a segmented control --}}
            <aside class="lg:sticky lg:top-8">
                <x-portal.card :padding="false" class="p-3">
                    <div class="flex items-center gap-3 p-2 lg:pb-4">
                        <span class="grid size-12 shrink-0 place-items-center rounded-full bg-(--portal-tint) text-(--portal-tint-ink)">
                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 class="truncate text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $client->full_name }}</h2>
                            @if($client->phone)
                                <p class="mt-2 flex items-center gap-1 text-xs text-gray-500 dark:text-gray-400">
                                    <span dir="ltr" class="tabular-nums">{{ \Morilog\Jalali\CalendarUtils::convertNumbers($client->phone) }}</span>
                                    @if($phoneRequiresOtp)
                                        <span tabindex="0" class="inline-flex rounded-full outline-none focus-visible:ring-2 focus-visible:ring-(--portal-primary)" x-tooltip.raw="شماره تماس شما جهت احراز هویت استفاده می‌شود. برای تغییر آن لطفاً با پشتیبانی در ارتباط باشید.">
                                            <svg class="size-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $lockIcon }}"/></svg>
                                            <span class="sr-only">شماره تماس غیرقابل تغییر است؛ برای تغییر آن با پشتیبانی در ارتباط باشید.</span>
                                        </span>
                                    @endif
                                </p>
                            @endif
                        </div>
                    </div>
                    <nav aria-label="بخش‌های پروفایل" class="max-lg:hidden flex flex-col gap-2">
                        @foreach($tabList as $t)
                            <button type="button" @click="switchTab('{{ $t['id'] }}')" :aria-current="activeTab === '{{ $t['id'] }}' ? 'page' : null"
                                    :class="activeTab === '{{ $t['id'] }}' ? 'bg-(--portal-tint) text-(--portal-tint-ink)' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5'"
                                    class="flex h-12 w-full items-center gap-3 rounded-xl px-4 text-sm font-medium outline-none focus-visible:ring-2 focus-visible:ring-(--portal-primary)">
                                <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">@foreach($t['icon'] as $d)<path stroke-linecap="round" stroke-linejoin="round" d="{{ $d }}"/>@endforeach</svg>
                                <span class="flex-1 text-start">{{ $t['label'] }}</span>
                            </button>
                        @endforeach
                    </nav>
                </x-portal.card>

                {{-- phones: the three sections as a segmented control, each part as wide as its text --}}
                <x-portal.segment class="mt-4 w-full! lg:hidden" aria-label="بخش‌های پروفایل">
                    @foreach($tabList as $t)
                        <x-portal.segment-item active="activeTab === '{{ $t['id'] }}'" x-on:click="switchTab('{{ $t['id'] }}')" class="flex-auto!">{{ $t['label'] }}</x-portal.segment-item>
                    @endforeach
                </x-portal.segment>
            </aside>

            <div class="max-lg:mt-4 lg:col-span-3">

                {{-- فرم اصلی --}}
                <form x-show="activeTab !== 'addresses'" x-cloak @input="dirty = true" @change="dirty = true" x-on:combo-change="dirty = true"
                      action="{{ route('client.profile.update') }}" method="POST" enctype="multipart/form-data"
                      class="space-y-4 lg:space-y-6">
                    @csrf
                    @method('PUT')

                    {{-- محتوای تب‌ها بر اساس گروه‌های فرم --}}
                    @foreach($groupedFields as $groupName => $fields)
                        @php $isLoginGroup = $groupName === $loginGroup; @endphp
                        {{-- the login group sits in «امنیت و ورود», above the password part --}}
                        <x-portal.card :padding="false" x-show="activeTab === '{{ $isLoginGroup ? 'security' : $groupName }}'" x-cloak>
                            <div class="p-4 lg:p-6">
                            <div class="mb-6  flex justify-between items-center">
                                @if($isLoginGroup)
                                    <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">امنیت و ورود</h2>
                                @else
                                    <div>
                                        <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $groupName }}</h2>
                                        <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">اطلاعات مربوط به این بخش را می‌توانید مشاهده یا ویرایش کنید.</p>
                                    </div>
                                @endif
                                @if($allowProfileEdit)
                                    <x-portal.button type="submit" :icon="$saveIcon" x-bind:disabled="!dirty" class="[&>svg]:size-4 h-9! text-xs gap-1!">ذخیره تغییرات</x-portal.button>
                                @else
                                    <span class="rounded-full bg-gray-100 dark:bg-gray-800 px-3 py-1.5 text-xs text-gray-500 dark:text-gray-400">فقط مشاهده</span>
                                @endif

                            </div>

                            <div class="grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2">
                                @foreach ($fields as $field)
                                            @php
                                                // محاسبه مقدار اولیه برای فیلد
                                                $fid = $field['id'];
                                                $clientCols = \Illuminate\Support\Facades\Schema::getColumnListing('clients');
                                                $val = in_array($fid, $clientCols) ? ($client->{$fid} ?? '') : ($client->meta[$fid] ?? '');
                                                $fieldValue = old($fid, $val);

                                                $widthClass = match($field['width'] ?? 'full') {
                                                    '1/3', '1/2' => 'md:col-span-1',
                                                    'full' => 'md:col-span-2',
                                                    default => 'md:col-span-2',
                                                };

                                                $isLocked = in_array($fid, $lockedFields);
                                                $isNumeric = in_array($fid, $numericIds, true) || ($field['type'] ?? '') === 'number';
                                                $isUnauth = in_array($fid, $unauthFields ?? []);
                                                $type = $field['type'] ?? 'text';

                                                // بررسی options برای فیلدهای انتخابی
                                                $opts = [];
                                                if (!empty($field['options_json'])) {
                                                    $parsed = json_decode($field['options_json'], true);
                                                    if (is_array($parsed)) $opts = $parsed;
                                                }
                                            @endphp

                                    @if($isLocked)
                                        {{-- locked: the display value for the muted input below --}}
                                                @if($type === 'select-province-city')
                                                             @php
                                                                 $decodedCity = is_string($fieldValue) ? json_decode($fieldValue, true) : $fieldValue;
                                                                 $cityStr = '';
                                                                 if(is_array($decodedCity)) {
                                                                     $prov = $decodedCity['province'] ?? '';
                                                                     $cit = $decodedCity['city'] ?? '';
                                                                     if($prov) $cityStr .= $prov;
                                                                     if($cit) $cityStr .= ($cityStr ? ' - ' : '') . $cit;
                                                                 } else {
                                                                     $cityStr = $fieldValue;
                                                                 }
                                                             @endphp
                                                    @php $lockedValue = $cityStr; @endphp
                                                @else
                                                             @php
                                                                 // پیدا کردن عنوان نمایشی برای فیلدهای سلکت و رادیو قفل شده
                                                                 $displayVal = $fieldValue;
                                                                 if (in_array($type, ['select', 'radio'])) {
                                                                     $displayOptions = [];
                                                                     if (!empty($field['options_json'])) {
                                                                         $parsedOpts = json_decode($field['options_json'], true);
                                                                         if (is_array($parsedOpts)) {
                                                                             $displayOptions = $parsedOpts;
                                                                         } else {
                                                                             $lines = array_filter(array_map('trim', explode("\n", $field['options_json'])));
                                                                             foreach ($lines as $line) {
                                                                                 if (str_contains($line, ':')) {
                                                                                     [$okey, $oval] = array_map('trim', explode(':', $line, 2));
                                                                                     $displayOptions[$okey] = $oval;
                                                                                 } else {
                                                                                     $displayOptions[$line] = $line;
                                                                                 }
                                                                             }
                                                                         }
                                                                     }

                                                                     $getDisplayLabel = function($val) use ($displayOptions) {
                                                                         $valStr = (string)$val;
                                                                         if (isset($displayOptions[$valStr])) {
                                                                             return $displayOptions[$valStr];
                                                                         }
                                                                         $flipped = array_flip($displayOptions);
                                                                         if (isset($flipped[$valStr])) {
                                                                             return $valStr;
                                                                         }
                                                                         return $val;
                                                                     };

                                                                     // بررسی آرایه یا مقدار متنی معمولی
                                                                     $rawVals = $fieldValue;
                                                                     if (is_string($fieldValue) && str_starts_with($fieldValue, '[') && str_ends_with($fieldValue, ']')) {
                                                                         $decodedArr = json_decode($fieldValue, true);
                                                                         if (is_array($decodedArr)) {
                                                                             $rawVals = $decodedArr;
                                                                         }
                                                                     }

                                                                     if (is_array($rawVals)) {
                                                                         $mappedVals = array_map($getDisplayLabel, $rawVals);
                                                                         $displayVal = implode(', ', $mappedVals);
                                                                     } else {
                                                                         $displayVal = $getDisplayLabel($fieldValue);
                                                                     }
                                                                 } else {
                                                                     if (is_array($fieldValue)) {
                                                                         $displayVal = implode(', ', $fieldValue);
                                                                     }
                                                                 }
                                                             @endphp
                                                    @php $lockedValue = $displayVal; @endphp
                                                @endif
                                        @php $lockedValue = is_scalar($lockedValue) ? trim((string) $lockedValue) : ''; $lockedLtr = $isNumeric || $fid === 'email'; @endphp
                                    @endif
                                    <div class="{{ $widthClass }}">
                                        <label for="field_{{ $fid }}" class="mb-2 flex items-center gap-1.5 text-xs font-medium text-gray-800 dark:text-gray-200">
                                            {{ $field['label'] }}
                                            @if(($field['required'] ?? false) && !$isLocked)
                                                <span class="text-rose-800 leading-none">*</span>
                                            @endif
                                            @if($isLocked)
                                                <span tabindex="0" class="inline-flex rounded-full outline-none focus-visible:ring-2 focus-visible:ring-(--portal-primary)" x-tooltip.raw="غیرقابل ویرایش (فقط توسط مدیر)">
                                                    <svg class="size-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $lockIcon }}"/></svg>
                                                </span>
                                            @endif
                                        </label>

                                        @if($isLocked)
                                            {{-- locked: same box as the other inputs, muted and disabled; no name, so the form posts what it always posted --}}
                                            <input type="text" id="field_{{ $fid }}" value="{{ $lockedValue !== '' ? $lockedValue : '—' }}" disabled
                                                   class="{{ $lockedInputClass }} {{ $lockedLtr ? 'text-left tabular-nums' : '' }} h-10!" @if($lockedLtr) dir="ltr" @endif>
                                        @else
                                            {{-- رندر فیلد بر اساس نوع --}}
                                            @switch($type)
                                                @case('textarea')
                                                    <textarea id="field_{{ $fid }}" name="{{ $fid }}" rows="4"
                                                              class="min-h-28 w-full resize-y rounded-xl border-0 bg-gray-100 dark:bg-gray-800 p-4 text-sm text-gray-900 dark:text-gray-100 outline-none placeholder:text-gray-400 placeholder:text-xs md:placeholder:text-sm focus:ring-2 focus:ring-(--portal-primary)"
                                                              placeholder="{{ $field['placeholder'] ?? '' }}">{{ $fieldValue }}</textarea>
                                                    @break

                                                @case('date')
                                                    <x-portal.date-input name="{{ $fid }}" id="field_{{ $fid }}" value="{{ $fieldValue }}" placeholder="{{ $field['placeholder'] ?? '' }}" />
                                                    @break

                                                @case('select-province-city')
                                                            @php
                                                                // بارگذاری داده‌های استان و شهر
                                                                $jsonPath = base_path('Modules/Clients/resources/data/iran-provinces-cities.json');
                                                                $provincesData = [];
                                                                if (file_exists($jsonPath)) {
                                                                    $provincesData = json_decode(file_get_contents($jsonPath), true) ?? [];
                                                                }
                                                                $provinces = array_keys($provincesData);

                                                                // مقدار فعلی
                                                                $currentValue = $fieldValue;
                                                                if (is_string($currentValue)) {
                                                                    $currentValue = json_decode($currentValue, true) ?? [];
                                                                }
                                                                if (!is_array($currentValue)) {
                                                                    $currentValue = [];
                                                                }
                                                                $selectedProvince = $currentValue['province'] ?? '';
                                                                $selectedCity = $currentValue['city'] ?? '';

                                                                // شهرهای استان انتخاب شده
                                                                $cities = [];
                                                                if ($selectedProvince && isset($provincesData[$selectedProvince])) {
                                                                    $cities = $provincesData[$selectedProvince];
                                                                }
                                                            @endphp

                                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" x-data="{
                                                                province: @js($selectedProvince),
                                                                city: @js($selectedCity),
                                                                provinces: @js($provinces),
                                                                cities: @js($cities),
                                                                provincesData: @js($provincesData),
                                                                searchProvince: '',
                                                                searchCity: '',
                                                                openProvince: false,
                                                                openCity: false,
                                                                init() {
                                                                    if (this.province && this.provincesData[this.province]) {
                                                                        this.cities = this.provincesData[this.province];
                                                                    }
                                                                },
                                                                updateCities() {
                                                                    if (this.province && this.provincesData[this.province]) {
                                                                        this.cities = this.provincesData[this.province];
                                                                        this.city = '';
                                                                        this.searchCity = '';
                                                                        this.updateValue();
                                                                    } else {
                                                                        this.cities = [];
                                                                        this.city = '';
                                                                        this.searchCity = '';
                                                                        this.updateValue();
                                                                    }
                                                                },
                                                                updateValue() {
                                                                    const value = JSON.stringify({province: this.province || '', city: this.city || ''});
                                                                    $refs.hiddenInput.value = value;
                                                                },
                                                                get filteredProvinces() {
                                                                    if (this.searchProvince === '') return this.provinces;
                                                                    return this.provinces.filter(p => p.includes(this.searchProvince));
                                                                },
                                                                get filteredCities() {
                                                                    if (this.searchCity === '') return this.cities;
                                                                    return this.cities.filter(c => c.includes(this.searchCity));
                                                                }
                                                    }">
                                                        <input type="hidden" name="{{ $fid }}" x-ref="hiddenInput" value="{{ is_string($fieldValue) ? $fieldValue : json_encode($currentValue) }}">

                                                        {{-- سلکتور استان با جستجو --}}
                                                        <x-portal.combobox x-model="province" options-expr="provinces" placeholder="انتخاب استان..." x-on:combo-change="updateCities()" />

                                                        {{-- سلکتور شهر با جستجو --}}
                                                        <x-portal.combobox x-model="city" options-expr="cities" disabled-expr="!province || cities.length === 0" placeholder="انتخاب شهر..." x-on:combo-change="updateValue()" />
                                                    </div>
                                                @break

                                                @case('select')
                                                    @if(!empty($field['multiple']))
                                                        @php
                                                            $decodedVal = is_string($fieldValue) ? json_decode($fieldValue, true) : $fieldValue;
                                                            if (!is_array($decodedVal)) $decodedVal = $decodedVal ? [$decodedVal] : [];
                                                            $tagOptions = [];
                                                            foreach($opts as $ov => $ol) {
                                                                $tagOptions[] = [is_string($ov) ? $ov : $ol, is_string($ol) ? $ol : $ov];
                                                            }
                                                        @endphp
                                                        <x-portal.tag-group name="{{ $fid }}[]" :options="$tagOptions" :selected="$decodedVal" />
                                                    @elseif(!empty($field['searchable']))
                                                        {{-- حالت تک انتخابی با امکان جستجو در پورتال کلاینت --}}
                                                        @php
                                                            $currentValArray = $fieldValue ? [(string) $fieldValue] : [];
                                                            $selectOptions = [];
                                                            foreach ($opts as $ov => $ol) {
                                                                $value = is_string($ov) ? $ov : $ol;
                                                                $label = is_string($ol) ? $ol : $ov;
                                                                $selectOptions[] = ['value' => (string) $value, 'label' => $label];
                                                            }
                                                        @endphp
                                                        <x-portal.combobox name="{{ $fid }}" id="field_{{ $fid }}" :options="$selectOptions" :value="(string) $fieldValue"
                                                                           :placeholder="$field['placeholder'] ?? 'انتخاب کنید...'" :creatable="!empty($field['creatable'])" :clearable="true" />
                                                    @else
                                                        {{-- plain single select: the portal dropdown in select mode (same name + value through its hidden input) --}}
                                                        @php
                                                            $dropOptions = [];
                                                            foreach ($opts as $ov => $ol) {
                                                                $dropOptions[] = ['value' => (string) (is_string($ov) ? $ov : $ol), 'label' => (string) (is_string($ol) ? $ol : $ov)];
                                                            }
                                                        @endphp
                                                        <x-portal.dropdown name="{{ $fid }}" id="field_{{ $fid }}" :options="$dropOptions" :value="(string) $fieldValue"
                                                                           :placeholder="$field['placeholder'] ?? 'انتخاب کنید...'" placement="bottom-start" width="w-full" />
                                                    @endif
                                                    @break

                                                @case('checkbox')
                                                    @if(!empty($opts))
                                                        @php
                                                            $selectedValues = is_array($fieldValue) ? $fieldValue : (is_string($fieldValue) && str_starts_with(trim($fieldValue), '[') ? (json_decode($fieldValue, true) ?: []) : ($fieldValue ? [$fieldValue] : []));
                                                            $tagOptions = [];
                                                            foreach($opts as $ov => $ol) {
                                                                $tagOptions[] = [is_string($ov) ? $ov : $ol, is_string($ol) ? $ol : $ov];
                                                            }
                                                        @endphp
                                                        <x-portal.tag-group name="{{ $fid }}[]" :options="$tagOptions" :selected="$selectedValues" />
                                                    @else
                                                        <x-portal.cell-switch id="field_{{ $fid }}" name="{{ $fid }}" value="1" :checked="$fieldValue ? true : false" :title="$field['placeholder'] ?: 'تأیید / فعال'" />
                                                    @endif
                                                    @break

                                                @case('radio')
                                                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                                        @foreach($opts as $ov => $ol)
                                                            @php
                                                                $v = is_string($ov) ? $ov : $ol;
                                                                $l = is_string($ol) ? $ol : $ov;
                                                            @endphp
                                                            <label class="relative cursor-pointer">
                                                                <input type="radio" name="{{ $fid }}" class="peer sr-only" value="{{ $v }}" {{ $fieldValue == $v ? 'checked' : '' }}>
                                                                <span class="flex h-12 items-center gap-3 rounded-2xl bg-gray-100 dark:bg-gray-800 px-4 text-sm text-gray-700 dark:text-gray-300 transition-colors peer-checked:bg-(--portal-tint) peer-checked:font-semibold peer-checked:text-(--portal-tint-ink) peer-focus-visible:ring-2 peer-focus-visible:ring-(--portal-primary) [&_i]:hidden peer-checked:[&_i]:block">
                                                                    <span class="grid size-5 shrink-0 place-items-center rounded-full bg-white dark:bg-gray-900 shadow-(--portal-shadow)"><i class="size-2.5 rounded-full bg-(--portal-primary)"></i></span>
                                                                    {{ $l }}
                                                                </span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                    @break

                                                @case('file')
                                                    <x-portal.drop-zone name="{{ $fid }}" id="field_{{ $fid }}" />
                                                    @if($fieldValue && is_string($fieldValue))
                                                        <div class="mt-3 flex items-center gap-2 rounded-2xl bg-gray-50 dark:bg-gray-800 p-3 text-sm text-gray-600 dark:text-gray-300">
                                                            <svg class="size-4 shrink-0 text-gray-500 dark:text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" /></svg>
                                                            <span>فایل فعلی:</span>
                                                            <a href="{{ Storage::url($fieldValue) }}" target="_blank" class="min-w-0 max-w-[200px] truncate text-(--portal-tint-ink) hover:underline dir-ltr">{{ basename($fieldValue) }}</a>
                                                        </div>
                                                    @endif
                                                    @break

                                                @default
                                                    <input type="{{ $type === 'text' ? 'text' : ($type === 'number' ? 'number' : ($type === 'email' ? 'email' : 'text')) }}"
                                                           id="field_{{ $fid }}" name="{{ $fid }}" value="{{ $fieldValue }}"
                                                           class="{{ $baseInputClass }} {{ $isNumeric ? 'text-left tabular-nums' : '' }} h-10!" @if($isNumeric) dir="ltr" @endif
                                                           placeholder="{{ $field['placeholder'] ?? '' }}"
                                                           @if($field['required'] ?? false) required @endif>
                                            @endswitch
                                        @endif

                                        @error($fid)
                                            <div class="mt-2 flex items-center gap-1.5 text-sm text-rose-800">
                                                <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                {{ $message }}
                                            </div>
                                        @enderror
                                    </div>
                                @endforeach
                            </div>

                            </div>
                        </x-portal.card>
                    @endforeach

                    {{-- «امنیت و ورود»: password part (under the username part when the form has one) --}}
                    @if($allowPasswordChange)
                    <x-portal.card :padding="false" x-show="activeTab === 'security'" x-cloak>
                        <div class="p-4 lg:p-6">
                        <div class="mb-5">
                            @unless($loginGroup)
                                <h2 class="mb-4 text-base font-semibold text-gray-900 dark:text-gray-100">امنیت و ورود</h2>
                            @endunless
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ ($client->password_generated ?? false) ? 'تعیین رمز عبور' : 'تغییر رمز عبور' }}</h3>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                @if($client->password_generated ?? false)
                                    شما تاکنون رمز عبوری برای این حساب تعیین نکرده‌اید. برای ورود با رمز عبور، یک رمز دلخواه با حداقل ۸ کاراکتر تعیین کنید.
                                @else
                                    برای امنیت بیشتر، از رمزی با حداقل ۸ کاراکتر استفاده کنید.
                                @endif
                            </p>
                        </div>

                        <div class="grid grid-cols-1 gap-5">
                            @unless($client->password_generated ?? false)
                            {{-- رمز عبور فعلی --}}
                            <div x-data="{ show: false }">
                                <label for="current_password" class="mb-2 block text-xs font-medium text-gray-800 dark:text-gray-200">رمز عبور فعلی</label>
                                <div class="relative">
                                    <input :type="show ? 'text' : 'password'" id="current_password" name="current_password" autocomplete="current-password"
                                           class="{{ $baseInputClass }} pr-12 dir-ltr" dir="ltr">
                                    <button type="button" @click="show = !show" :aria-label="show ? 'پنهان کردن رمز' : 'نمایش رمز'" class="absolute inset-y-0 right-3 my-auto grid size-8 place-items-center rounded-full text-gray-500 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700">
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $eyeIcon }}"/><path x-show="show" stroke-linecap="round" stroke-linejoin="round" d="M4 4l16 16"/></svg>
                                    </button>
                                </div>
                                @error('current_password')
                                    <div class="mt-2 flex items-center gap-1.5 text-sm text-rose-800">
                                        <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>
                            @endunless

                            {{-- رمز عبور جدید --}}
                            <div x-data="{ show: false }">
                                <label for="password" class="mb-2 block text-xs font-medium text-gray-800 dark:text-gray-200">رمز عبور جدید</label>
                                <div class="relative">
                                    <input :type="show ? 'text' : 'password'" id="password" name="password" autocomplete="new-password"
                                           class="{{ $baseInputClass }} pr-12 dir-ltr" dir="ltr" aria-describedby="password-help">
                                    <button type="button" @click="show = !show" :aria-label="show ? 'پنهان کردن رمز' : 'نمایش رمز'" class="absolute inset-y-0 right-3 my-auto grid size-8 place-items-center rounded-full text-gray-500 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700">
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $eyeIcon }}"/><path x-show="show" stroke-linecap="round" stroke-linejoin="round" d="M4 4l16 16"/></svg>
                                    </button>
                                </div>
                                <p id="password-help" class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">حداقل ۸ کاراکتر</p>
                                @error('password')
                                    <div class="mt-2 flex items-center gap-1.5 text-sm text-rose-800">
                                        <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            {{-- تکرار رمز عبور جدید --}}
                            <div x-data="{ show: false }">
                                <label for="password_confirmation" class="mb-2 block text-xs font-medium text-gray-800 dark:text-gray-200">تکرار رمز عبور جدید</label>
                                <div class="relative">
                                    <input :type="show ? 'text' : 'password'" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                                           class="{{ $baseInputClass }} pr-12 dir-ltr" dir="ltr">
                                    <button type="button" @click="show = !show" :aria-label="show ? 'پنهان کردن رمز' : 'نمایش رمز'" class="absolute inset-y-0 right-3 my-auto grid size-8 place-items-center rounded-full text-gray-500 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700">
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $eyeIcon }}"/><path x-show="show" stroke-linecap="round" stroke-linejoin="round" d="M4 4l16 16"/></svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                        </div>
                            <div class="border-t border-gray-100 dark:border-gray-800 px-4 py-3 lg:px-6">
                                <div class="flex max-w-2xl items-center justify-end gap-4">
                                    <span x-show="dirty" x-cloak x-transition.opacity class="inline-flex items-center gap-1.5 text-xs text-orange-800">
                                        <x-portal.status-icon tone="warning" size="xs" />
                                        تغییرات ذخیره نشده
                                    </span>
                                    <x-portal.button type="submit" :icon="$lockIcon" x-bind:disabled="!dirty">تغییر رمز عبور</x-portal.button>
                                </div>
                            </div>
                    </x-portal.card>
                    @else
                        <x-portal.card x-show="activeTab === 'security'" x-cloak>
                            <p class="text-xs text-gray-500 dark:text-gray-400">تغییر رمز عبور در حال حاضر توسط مدیریت غیرفعال شده است.</p>
                        </x-portal.card>
                    @endif
                </form>

                {{-- پنل آدرس‌های من --}}
                <div x-show="activeTab === 'addresses'" x-cloak style="display:none;">
                    @livewire('clients::portal.client-address-manager')
                </div>

            </div>
        </div>
    </div>
@endsection

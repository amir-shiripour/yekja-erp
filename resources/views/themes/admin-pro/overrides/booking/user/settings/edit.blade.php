@php use Modules\Booking\Entities\BookingSetting; @endphp
@extends('layouts.user')

@php
    $serviceLabel = config('booking.labels.service', 'سرویس');
    $servicesLabel = config('booking.labels.services', 'سرویس‌ها');
    $providerLabel = config('booking.labels.provider', 'ارائه‌دهنده');
    $providersLabel = config('booking.labels.providers', 'ارائه‌دهندگان');

    $faNum = function ($str) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string) $str);
    };

    $cardClass = 'bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs';
    $headerClass = 'px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-3';
    $inputClass = 'w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3.5 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all';
    $labelClass = 'block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5';

    $initialTab = request('tab', old('_active_tab', 'general'));
    $allowedTabs = ['general', 'cure', 'schedule', 'appearance', 'holidays', 'sync', 'ads', 'laboratory', 'workflows'];
    if (!in_array($initialTab, $allowedTabs, true)) {
        $initialTab = 'general';
    }

    $syncGroupsCount = count($syncGroups ?? []);
    $exceptionsCount = is_countable($globalExceptions ?? []) ? count($globalExceptions) : 0;
    $labTypesCount = count($settings->laboratory_settings['types'] ?? []);

    $settingsTabs = [
        [
            'key'   => 'general',
            'label' => 'عمومی و ظرفیت',
            'short' => 'عمومی',
            'icon'  => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>',
        ],
        [
            'key'   => 'cure',
            'label' => 'طرح درمان',
            'short' => 'طرح درمان',
            'icon'  => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>',
        ],
        [
            'key'   => 'schedule',
            'label' => 'برنامه زمانی هفتگی',
            'short' => 'زمان‌بندی',
            'icon'  => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
        ],
        [
            'key'   => 'appearance',
            'label' => 'ظاهری و نمایش',
            'short' => 'ظاهری',
            'icon'  => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>',
        ],
        [
            'key'   => 'holidays',
            'label' => 'تعطیلات و استثنائات',
            'short' => 'تعطیلات',
            'badge' => $exceptionsCount > 0 ? $faNum($exceptionsCount) : null,
            'icon'  => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>',
        ],
        [
            'key'   => 'sync',
            'label' => 'هماهنگ‌سازی ' . $servicesLabel,
            'short' => 'هماهنگی',
            'badge' => $syncGroupsCount > 0 ? $faNum($syncGroupsCount) : null,
            'icon'  => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>',
        ],
        [
            'key'   => 'ads',
            'label' => 'تبلیغات و بنرها',
            'short' => 'تبلیغات',
            'icon'  => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" /></svg>',
        ],
        [
            'key'   => 'workflows',
            'label' => 'گردش کارها',
            'short' => 'گردش کار',
            'icon'  => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>',
        ],
    ];
@endphp

@section('title', 'تنظیمات سیستم نوبت‌دهی')

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-40 md:pb-12"
         x-data="{
             activeTab: @js($initialTab),
             switchTab(tab) {
                 this.activeTab = tab;
                 const url = new URL(window.location.href);
                 url.searchParams.set('tab', tab);
                 window.history.replaceState({}, '', url);
             }
         }">

        <header class="{{ $cardClass }} p-4 sm:p-6 space-y-3 sm:space-y-4">

            <div class="flex items-center justify-between gap-3 sm:gap-6">
                <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                            تنظیمات سیستم نوبت‌دهی
                        </h1>
                        <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">
                            پیکربندی متمرکز قوانین، طرح درمان، برنامه زمانی هفتگی، تعطیلات،
                            همگام‌سازی {{ $servicesLabel }}، بنرها و لابراتوار
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 shrink-0">
                    <x-ui.quick-access label="دسترسی سریع" :items="[
                        [
                            'label' => 'داشبورد نوبت‌دهی',
                            'href' => route('user.booking.dashboard'),
                            'variant' => 'indigo',
                            'active' => request()->routeIs('user.booking.dashboard'),
                        ],
                        [
                            'label' => 'مدیریت ' . $servicesLabel,
                            'href' => route('user.booking.services.index'),
                            'variant' => 'emerald',
                            'active' => request()->routeIs('user.booking.services.*'),
                        ],
                        [
                            'label' => 'مدیریت ' . $providersLabel,
                            'href' => route('user.booking.providers.index'),
                            'variant' => 'sky',
                            'active' => request()->routeIs('user.booking.providers.*'),
                        ],
                        [
                            'label' => 'دسته‌بندی‌ها',
                            'href' => route('user.booking.categories.index'),
                            'variant' => 'amber',
                            'active' => request()->routeIs('user.booking.categories.*'),
                        ],
                    ]"/>
                </div>
            </div>
        </header>

        @if($errors->any())
            <x-ui.alert variant="danger" title="خطا در ذخیره‌سازی تنظیمات" :dismissible="true">
                <ul class="list-disc list-inside space-y-1 text-xs">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز" :dismissible="true">
                {{ session('success') }}
            </x-ui.alert>
        @endif

        <form method="POST" action="{{ route('user.booking.settings.update') }}" enctype="multipart/form-data"
              class="space-y-6">
            @csrf
            <input type="hidden" name="_active_tab" :value="activeTab">

            <div class="{{ $cardClass }}">
                <x-ui.responsive-tabs
                    :tabs="$settingsTabs"
                    activeVar="activeTab"
                    selectFn="switchTab"
                    :primaryCount="3"
                    moreLabel="سایر بخش‌ها"
                />

                <div
                    class="px-4 sm:px-6 py-2.5 flex items-center justify-between gap-3 text-[11px] text-gray-500 dark:text-gray-400">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
                        <span class="truncate" x-show="activeTab === 'general'">پیکربندی عمومی، واحد پول، ظرفیت‌ها، جریان نوبت، مالیات و وضعیت‌های نوبت</span>
                        <span class="truncate" x-show="activeTab === 'cure'" x-cloak>مدیریت وضعیت‌های طرح درمان، تخفیف، ضمانت، یادداشت‌ها و نقشه دندانی</span>
                        <span class="truncate" x-show="activeTab === 'schedule'" x-cloak>تعریف برنامه کاری هفتگی پیش‌فرض کلینیک و ساعات استراحت روزانه</span>
                        <span class="truncate" x-show="activeTab === 'appearance'" x-cloak>تنظیم اطلاعات قابل مشاهده در داشبورد و پرتال مراجعین</span>
                        <span class="truncate" x-show="activeTab === 'holidays'" x-cloak>مدیریت تقویم تعطیلات رسمی و روزهای استثناء سراسری (ذخیره آنی روی تقویم)</span>
                        <span class="truncate" x-show="activeTab === 'sync'" x-cloak>تعریف ردیف‌های هماهنگ‌سازی جهت جلوگیری از تداخل ظرفیت بین {{ $servicesLabel }} هم‌پوشان</span>
                        <span class="truncate" x-show="activeTab === 'ads'" x-cloak>بارگذاری بنرهای دسکتاپ و موبایل با فشرده‌سازی خودکار WebP و پیش‌نمایش زنده</span>
                        <span class="truncate" x-show="activeTab === 'laboratory'" x-cloak>طراحی جریان کار پروتز، مراکز همکار، قوانین ارجاع خودکار و مرتب‌سازی مراحل</span>
                        <span class="truncate" x-show="activeTab === 'workflows'" x-cloak>مدیریت داینامیک گردش کارهای ماژول نوبتدهی: فعال/غیرفعالسازی و بازنشانی به پیشفرض</span>
                    </div>
                    <x-ui.badge variant="indigo" size="sm" x-show="activeTab !== 'holidays'">ذخیره از نوار پایین
                    </x-ui.badge>
                    <x-ui.badge variant="emerald" size="sm" x-show="activeTab === 'holidays'" x-cloak>ذخیره خودکار در
                        تقویم
                    </x-ui.badge>
                </div>
            </div>

            <div x-show="activeTab === 'general'"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100">
                @include('themes.admin-pro.overrides.booking.user.settings.partials.tab-general')
            </div>

            <div x-show="activeTab === 'cure'" x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100">
                @include('themes.admin-pro.overrides.booking.user.settings.partials.tab-cure')
            </div>

            <div x-show="activeTab === 'schedule'" x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100">
                @include('themes.admin-pro.overrides.booking.user.settings.partials.tab-schedule')
            </div>

            <div x-show="activeTab === 'appearance'" x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100">
                @include('themes.admin-pro.overrides.booking.user.settings.partials.tab-appearance')
            </div>

            <div x-show="activeTab === 'holidays'" x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100">
                @include('themes.admin-pro.overrides.booking.user.settings.partials.tab-holidays')
            </div>

            <div x-show="activeTab === 'sync'" x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100">
                @include('themes.admin-pro.overrides.booking.user.settings.partials.tab-sync')
            </div>

            <div x-show="activeTab === 'ads'" x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100">
                @include('themes.admin-pro.overrides.booking.user.settings.partials.tab-ads')
            </div>

            <div x-show="activeTab === 'laboratory'" x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100">
                @include('themes.admin-pro.overrides.booking.user.settings.partials.tab-laboratory')
            </div>

            <div x-show="activeTab === 'workflows'" x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100">
                <livewire:workflows.module-panel module="booking" />
            </div>

            <x-ui.submit-bar
                x-show="activeTab !== 'holidays' && activeTab !== 'workflows'"
                :sticky="false"
                class="sticky bottom-24 md:bottom-6 z-20"
                submitLabel="ذخیره تنظیمات"
                cancelLabel="بازگشت به داشبورد"
                :cancelHref="route('user.booking.dashboard')"
                variant="indigo"
            />
        </form>
    </div>

    @includeIf('partials.jalali-date-picker')

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('serviceSyncComponent', () => ({
                groups: (@json($syncGroups ?? [])).map(g => ({
                    ...g,
                    provider_user_id: (g.provider_user_id !== null && g.provider_user_id !== undefined && g.provider_user_id !== '') ? String(g.provider_user_id) : ''
                })),
                services: @json($services ?? []),
                providers: @json($providers ?? []),
                serviceFilter: 'all',
                serviceSearch: '',

                addGroup() {
                    const nextNum = this.groups.length + 1;
                    this.groups.push({
                        id: 'group_' + Date.now(),
                        name: 'هماهنگی ' + nextNum,
                        provider_user_id: '',
                        service_ids: []
                    });
                    window.toast?.info('ردیف هماهنگی جدید اضافه شد', 'هماهنگ‌سازی');
                },

                removeGroup(index) {
                    this.groups.splice(index, 1);
                },

                get syncedServicesCount() {
                    return this.services.filter(s => this.getServiceGroupNames(s.id).length > 0).length;
                },

                get unsyncedServicesCount() {
                    return Math.max(0, this.services.length - this.syncedServicesCount);
                },

                get filteredServices() {
                    const q = String(this.serviceSearch || '').trim().toLowerCase();
                    return this.services.filter(s => {
                        const isSynced = this.getServiceGroupNames(s.id).length > 0;
                        if (this.serviceFilter === 'synced' && !isSynced) return false;
                        if (this.serviceFilter === 'unsynced' && isSynced) return false;
                        if (q && !String(s.name || '').toLowerCase().includes(q)) return false;
                        return true;
                    });
                },

                toggleServiceInGroup(groupIndex, serviceId) {
                    const targetGroup = this.groups[groupIndex];
                    if (!targetGroup) return;

                    const isCurrentlyInTarget = targetGroup.service_ids.includes(serviceId);

                    if (isCurrentlyInTarget) {
                        targetGroup.service_ids = targetGroup.service_ids.filter(id => id !== serviceId);
                        return;
                    }

                    let existingGroupIndex = -1;
                    let existingGroupName = '';

                    for (let i = 0; i < this.groups.length; i++) {
                        if (i !== groupIndex && this.groups[i].service_ids.includes(serviceId)) {
                            existingGroupIndex = i;
                            existingGroupName = this.groups[i].name || ('ردیف ' + (i + 1));
                            break;
                        }
                    }

                    if (existingGroupIndex !== -1) {
                        const sObj = this.services.find(s => s.id === serviceId);
                        const sName = sObj ? sObj.name : 'این سرویس';
                        this.groups[existingGroupIndex].service_ids = this.groups[existingGroupIndex].service_ids.filter(id => id !== serviceId);
                        window.toast?.info(`«${sName}» از ردیف «${existingGroupName}» به «${targetGroup.name}» منتقل شد`, 'انتقال سرویس');
                    }

                    targetGroup.service_ids.push(serviceId);
                },

                getServiceGroupNames(serviceId) {
                    const names = [];
                    for (const group of this.groups) {
                        if (group.service_ids.includes(serviceId)) {
                            names.push(group.name);
                        }
                    }
                    return names;
                }
            }));

            Alpine.data('taxSettings', () => ({
                taxEnabled: @js((bool) old('tax_enabled', $settings->tax_enabled ?? false)),
                taxType: @js(old('tax_type', $settings->tax_type ?? 'PERCENT')),
                taxAmount: @js((string) old('tax_amount', $settings->tax_amount ?? '')),
            }));

            Alpine.data('adsTabManager', () => ({
                doctorBannerEnabled: @json((bool) old('ads_doctor_enabled', $settings->ads['doctor_page']['enabled'] ?? false)),
                desktopPreviewUrl: @json($settings->doctor_banner_desktop_url),
                mobilePreviewUrl: @json($settings->doctor_banner_mobile_url),
                doctorBannerLink: @json(old('ads_doctor_link', $settings->doctor_banner_link ?? '')),
                doctorBannerOpenNewTab: @json((bool) old('ads_doctor_open_new_tab', $settings->doctor_banner_open_new_tab ?? true)),
                doctorBannerAlt: @json(old('ads_doctor_alt_text', $settings->doctor_banner_alt ?? '')),
                deleteDesktopImage: false,
                deleteMobileImage: false,
                previewViewport: 'desktop',

                simulateUploadProgress(containerEl) {
                    if (!containerEl) return;
                    const uploadBox = containerEl.querySelector('[x-on\\:livewire-upload-start]') || containerEl.firstElementChild;
                    if (!uploadBox) return;
                    uploadBox.dispatchEvent(new CustomEvent('livewire-upload-start', {bubbles: true}));
                    setTimeout(() => uploadBox.dispatchEvent(new CustomEvent('livewire-upload-progress', {
                        detail: {progress: 45},
                        bubbles: true
                    })), 80);
                    setTimeout(() => uploadBox.dispatchEvent(new CustomEvent('livewire-upload-progress', {
                        detail: {progress: 85},
                        bubbles: true
                    })), 190);
                    setTimeout(() => uploadBox.dispatchEvent(new CustomEvent('livewire-upload-finish', {bubbles: true})), 340);
                },

                handleDesktopFile(event, containerEl) {
                    const file = event.target?.files?.[0];
                    if (file) {
                        this.desktopPreviewUrl = URL.createObjectURL(file);
                        this.deleteDesktopImage = false;
                        this.simulateUploadProgress(containerEl);
                    }
                },

                removeDesktopImage() {
                    this.desktopPreviewUrl = null;
                    this.deleteDesktopImage = true;
                },

                handleMobileFile(event, containerEl) {
                    const file = event.target?.files?.[0];
                    if (file) {
                        this.mobilePreviewUrl = URL.createObjectURL(file);
                        this.deleteMobileImage = false;
                        this.simulateUploadProgress(containerEl);
                    }
                },

                removeMobileImage() {
                    this.mobilePreviewUrl = null;
                    this.deleteMobileImage = true;
                }
            }));

            Alpine.data('labTabManager', () => ({
                labEnabled: @json((bool) old('laboratory_enabled', $settings->laboratory_enabled ?? false)),
                defaultPartner: @json(old('laboratory_default_partner', $settings->laboratory_default_partner ?? 'آرمان سلامت')),
                labSubTab: 'workflows',
                activeTypeIndex: 0,
                activeCategoryIndex: 0,
                showTypeSettings: false,
                showCatTechnical: false,
                partners: @json($settings->laboratory_settings['partners'] ?? []),
                types: @json($settings->laboratory_settings['types'] ?? []),
                categoryTemplates: @json(BookingSetting::getLaboratoryCategoryTemplates()),
                integrations: @json(BookingSetting::getLaboratoryIntegrationSettings()),
                openCategories: {},
                activeVariantByCat: {},
                expandedStages: {},
                expandedOutcomes: {},

                init() {
                    if (!Array.isArray(this.partners)) {
                        this.partners = [];
                    }
                    if (!this.types || this.types.length === 0) {
                        this.types = [
                            {
                                id: 'external',
                                name: 'لابراتوار طرف قرارداد (خارجی)',
                                default_partner: 'آرمان سلامت',
                                categories: []
                            }
                        ];
                    }
                    this.types.forEach(t => {
                        if (!Array.isArray(t.categories)) t.categories = [];
                        t.categories.forEach(c => this.normalizeCategory(c));
                    });
                },

                bindSortable(el, getList, handleSelector, onMoved) {
                    if (!el || typeof window.Sortable === 'undefined' || el.dataset.sortableBound) {
                        return;
                    }
                    el.dataset.sortableBound = '1';
                    window.Sortable.create(el, {
                        handle: handleSelector,
                        draggable: '[data-sortable-item]',
                        animation: 180,
                        ghostClass: 'opacity-40',
                        chosenClass: 'ring-2',
                        onEnd: (evt) => {
                            const list = getList();
                            if (!Array.isArray(list) || evt.oldIndex === evt.newIndex) return;
                            const items = Array.from(el.querySelectorAll(':scope > [data-sortable-item]'));
                            const ref = items[evt.oldIndex < evt.newIndex ? evt.oldIndex : evt.oldIndex + 1];
                            el.insertBefore(evt.item, ref || null);
                            const [moved] = list.splice(evt.oldIndex, 1);
                            list.splice(evt.newIndex, 0, moved);
                            if (typeof onMoved === 'function') {
                                onMoved(evt.oldIndex, evt.newIndex);
                            }
                        }
                    });
                },

                initCategorySortable(el) {
                    this.bindSortable(
                        el,
                        () => (this.types[this.activeTypeIndex] && this.types[this.activeTypeIndex].categories) || [],
                        '.cat-drag-handle',
                        (oldIdx, newIdx) => {
                            if (this.activeCategoryIndex === oldIdx) {
                                this.activeCategoryIndex = newIdx;
                            }
                        }
                    );
                },

                initStageSortable(el, getList) {
                    this.bindSortable(el, getList, '.stage-drag-handle');
                },

                initPartnerSortable(el) {
                    this.bindSortable(el, () => this.partners, '.partner-drag-handle');
                },

                selectLabType(tIndex) {
                    this.activeTypeIndex = tIndex;
                    this.activeCategoryIndex = 0;
                    this.showCatTechnical = false;
                },

                selectCategory(cIdx) {
                    this.activeCategoryIndex = cIdx;
                    this.showCatTechnical = false;
                },

                toggleStageDetails(stage) {
                    const k = stage.key || stage.title;
                    this.expandedStages[k] = !this.expandedStages[k];
                },

                isStageDetailsOpen(stage) {
                    const k = stage.key || stage.title;
                    return !!this.expandedStages[k];
                },

                toggleOutcomeDetails(outcome) {
                    const k = outcome.key || outcome.label;
                    this.expandedOutcomes[k] = !this.expandedOutcomes[k];
                },

                isOutcomeDetailsOpen(outcome) {
                    const k = outcome.key || outcome.label;
                    return !!this.expandedOutcomes[k];
                },

                getStageSummaryBadge(stage) {
                    if (stage.stage_type === 'selection') {
                        if (stage.options_source === 'partners') {
                            return 'مراکز همکار (' + (this.partners ? this.partners.length : 0) + ')';
                        }
                        return (stage.options ? stage.options.length : 0) + ' گزینه';
                    }
                    if (stage.stage_type === 'decision') {
                        return (stage.outcomes ? stage.outcomes.length : 0) + ' مسیر تصمیم';
                    }
                    return '';
                },

                normalizeCategory(cat) {
                    cat.has_variants = !!cat.has_variants;
                    if (!Array.isArray(cat.stages)) cat.stages = [];
                    if (!Array.isArray(cat.variants)) cat.variants = [];
                    this.normalizeStageList(cat.stages);
                    cat.variants.forEach(v => {
                        if (!Array.isArray(v.stages)) v.stages = [];
                        this.normalizeStageList(v.stages);
                    });
                },

                normalizeStageList(list) {
                    if (!Array.isArray(list)) return;
                    list.forEach(s => {
                        if (!s.stage_type) s.stage_type = 'standard';
                        s.is_optional = !!s.is_optional;
                        if (!s.options_source) s.options_source = 'custom';
                        if (!Array.isArray(s.options)) s.options = [];
                        if (!Array.isArray(s.outcomes)) s.outcomes = [];
                        s.outcomes.forEach(out => {
                            if (!out.effect) out.effect = 'finish';
                            if (!Array.isArray(out.stages)) out.stages = [];
                            this.normalizeStageList(out.stages);
                        });
                    });
                },

                addPartner() {
                    this.partners.push({
                        id: 'partner_' + Date.now() + '_' + Math.floor(Math.random() * 100),
                        name: 'مرکز جدید',
                        lab_type: 'external',
                    });
                },

                removePartner(idx) {
                    this.partners.splice(idx, 1);
                },

                getActiveVariantIndex(cIndex) {
                    const key = this.activeTypeIndex + '_' + cIndex;
                    return this.activeVariantByCat[key] ?? 0;
                },

                setActiveVariantIndex(cIndex, vIdx) {
                    const key = this.activeTypeIndex + '_' + cIndex;
                    this.activeVariantByCat[key] = vIdx;
                },

                toggleCategoryVariants(category) {
                    if (category.has_variants && (!category.variants || category.variants.length === 0)) {
                        const existingStages = Array.isArray(category.stages) && category.stages.length > 0
                            ? JSON.parse(JSON.stringify(category.stages))
                            : [
                                {
                                    key: 'stage_' + Date.now(),
                                    title: 'طراحی اولیه',
                                    stage_type: 'standard',
                                    offset: 24,
                                    unit: 'hours',
                                    is_receive: false,
                                    options_source: 'custom',
                                    options: [],
                                    outcomes: []
                                },
                                {
                                    key: 'receive_' + Date.now(),
                                    title: 'تحویل',
                                    stage_type: 'standard',
                                    offset: 2,
                                    unit: 'days',
                                    is_receive: true,
                                    options_source: 'custom',
                                    options: [],
                                    outcomes: []
                                }
                            ];
                        category.variants = [
                            {id: 'normal', name: 'معمولی', stages: existingStages}
                        ];
                    }
                },

                addVariant(category, cIndex) {
                    if (!Array.isArray(category.variants)) category.variants = [];
                    category.variants.push({
                        id: 'var_' + Date.now(),
                        name: 'متد جدید ' + (category.variants.length + 1),
                        stages: [
                            {
                                key: 'stage_' + Date.now(),
                                title: 'مرحله اول',
                                stage_type: 'standard',
                                offset: 1,
                                unit: 'days',
                                is_receive: false,
                                options_source: 'custom',
                                options: [],
                                outcomes: []
                            },
                            {
                                key: 'receive_' + Date.now(),
                                title: 'تحویل',
                                stage_type: 'standard',
                                offset: 2,
                                unit: 'days',
                                is_receive: true,
                                options_source: 'custom',
                                options: [],
                                outcomes: []
                            }
                        ]
                    });
                    this.setActiveVariantIndex(cIndex, category.variants.length - 1);
                },

                removeVariant(category, cIndex, vIdx) {
                    if (category.variants.length <= 1) return;
                    category.variants.splice(vIdx, 1);
                    if (this.getActiveVariantIndex(cIndex) >= category.variants.length) {
                        this.setActiveVariantIndex(cIndex, Math.max(0, category.variants.length - 1));
                    }
                },

                getCategoryTotalTime(category) {
                    if (category.has_variants && category.variants && category.variants.length > 0) {
                        return category.variants.length + ' متد اجرایی';
                    }
                    if (!category.stages || category.stages.length === 0) {
                        return 'بدون مرحله';
                    }
                    let totalHours = 0;
                    category.stages.forEach(s => {
                        const offset = parseInt(s.offset, 10) || 0;
                        if (s.unit === 'hours') {
                            totalHours += offset;
                        } else {
                            totalHours += offset * 24;
                        }
                    });
                    if (totalHours === 0) return '۰ روز';
                    const days = Math.floor(totalHours / 24);
                    const remHours = totalHours % 24;
                    const parts = [];
                    if (days > 0) parts.push(days + ' روز');
                    if (remHours > 0) parts.push(remHours + ' ساعت');
                    return parts.join(' و ');
                },

                addType() {
                    const id = 'lab_type_' + Date.now();
                    this.types.push({
                        id: id,
                        name: 'نوع لابراتوار جدید',
                        default_partner: 'مرکز همکار',
                        categories: [
                            {
                                id: 'cat_' + Date.now(),
                                name: 'دسته‌بندی جدید',
                                description: '',
                                has_variants: false,
                                variants: [],
                                stages: [
                                    {
                                        key: 'stage_1',
                                        title: 'پیگیری اول',
                                        stage_type: 'standard',
                                        offset: 7,
                                        unit: 'days',
                                        is_receive: false,
                                        options_source: 'custom',
                                        options: [],
                                        outcomes: []
                                    },
                                    {
                                        key: 'stage_receive',
                                        title: 'دریافت کار',
                                        stage_type: 'standard',
                                        offset: 3,
                                        unit: 'days',
                                        is_receive: true,
                                        options_source: 'custom',
                                        options: [],
                                        outcomes: []
                                    }
                                ]
                            }
                        ]
                    });
                    this.activeTypeIndex = this.types.length - 1;
                    this.activeCategoryIndex = 0;
                },

                removeType(typeIndex) {
                    if (this.types.length <= 1) {
                        window.toast?.warning('حداقل یک نوع لابراتوار باید وجود داشته باشد.', 'خطا');
                        return;
                    }
                    this.types.splice(typeIndex, 1);
                    if (this.activeTypeIndex >= this.types.length) {
                        this.activeTypeIndex = Math.max(0, this.types.length - 1);
                    }
                    this.activeCategoryIndex = 0;
                },

                addCategory(typeIndex) {
                    const catId = 'cat_' + Date.now();
                    if (!this.types[typeIndex].categories) {
                        this.types[typeIndex].categories = [];
                    }
                    this.types[typeIndex].categories.push({
                        id: catId,
                        name: 'دسته‌بندی جدید',
                        description: '',
                        has_variants: false,
                        variants: [],
                        stages: [
                            {
                                key: 'stage_1',
                                title: 'پیگیری اول',
                                stage_type: 'standard',
                                offset: 5,
                                unit: 'days',
                                is_receive: false,
                                options_source: 'custom',
                                options: [],
                                outcomes: []
                            },
                            {
                                key: 'stage_receive',
                                title: 'دریافت کار',
                                stage_type: 'standard',
                                offset: 3,
                                unit: 'days',
                                is_receive: true,
                                options_source: 'custom',
                                options: [],
                                outcomes: []
                            }
                        ]
                    });
                    this.activeCategoryIndex = this.types[typeIndex].categories.length - 1;
                },

                cloneTemplateWithUniqueKeys(tpl, existingIds) {
                    const cloned = JSON.parse(JSON.stringify(tpl));
                    delete cloned.badge;

                    let baseId = cloned.id || ('cat_' + Date.now());
                    let uniqueId = baseId;
                    let counter = 2;
                    while (existingIds.includes(uniqueId)) {
                        uniqueId = baseId + '_' + counter;
                        counter++;
                    }
                    cloned.id = uniqueId;
                    if (counter > 2) {
                        cloned.name = cloned.name + ' (' + (counter - 1) + ')';
                    }

                    const suffix = '_' + Date.now().toString(36) + '_' + Math.floor(Math.random() * 1000);
                    const keyMap = {};

                    const collectAndRemap = (stages) => {
                        if (!Array.isArray(stages)) return;
                        stages.forEach(s => {
                            const oldKey = s.key || ('st_' + Math.random().toString(36).slice(2, 7));
                            const newKey = oldKey + suffix;
                            keyMap[oldKey] = newKey;
                            s.key = newKey;
                            if (Array.isArray(s.outcomes)) {
                                s.outcomes.forEach(o => {
                                    if (o.key) o.key = o.key + suffix;
                                    if (Array.isArray(o.stages)) {
                                        collectAndRemap(o.stages);
                                    }
                                });
                            }
                        });
                    };

                    const remapLoopTargets = (stages) => {
                        if (!Array.isArray(stages)) return;
                        stages.forEach(s => {
                            if (Array.isArray(s.outcomes)) {
                                s.outcomes.forEach(o => {
                                    if (o.effect === 'loop_to_stage' && o.target_stage_key && keyMap[o.target_stage_key]) {
                                        o.target_stage_key = keyMap[o.target_stage_key];
                                    }
                                    if (Array.isArray(o.stages)) {
                                        remapLoopTargets(o.stages);
                                    }
                                });
                            }
                        });
                    };

                    if (cloned.has_variants && Array.isArray(cloned.variants)) {
                        cloned.variants.forEach(v => {
                            collectAndRemap(v.stages || []);
                            remapLoopTargets(v.stages || []);
                        });
                    } else {
                        collectAndRemap(cloned.stages || []);
                        remapLoopTargets(cloned.stages || []);
                    }

                    this.normalizeCategory(cloned);
                    return cloned;
                },

                addCategoryFromTemplate(typeIndex, tpl) {
                    if (!this.types[typeIndex].categories) {
                        this.types[typeIndex].categories = [];
                    }
                    const existingIds = this.types[typeIndex].categories.map(c => c.id);
                    const cloned = this.cloneTemplateWithUniqueKeys(tpl, existingIds);
                    this.types[typeIndex].categories.push(cloned);
                    this.activeCategoryIndex = this.types[typeIndex].categories.length - 1;
                    this.showCatTechnical = false;
                },

                addAllTemplatesToType(typeIndex) {
                    if (!Array.isArray(this.categoryTemplates)) return;
                    this.categoryTemplates.forEach(tpl => {
                        this.addCategoryFromTemplate(typeIndex, tpl);
                    });
                },

                removeCategory(typeIndex, catIndex) {
                    this.types[typeIndex].categories.splice(catIndex, 1);
                    const len = this.types[typeIndex].categories.length;
                    if (this.activeCategoryIndex >= len) {
                        this.activeCategoryIndex = Math.max(0, len - 1);
                    }
                },

                addStage(typeIndex, catIndex) {
                    const cat = this.types[typeIndex].categories[catIndex];
                    if (!cat.stages) cat.stages = [];
                    this.addStageToList(cat.stages);
                },

                addStageToList(list) {
                    if (!Array.isArray(list)) return;
                    const stepNum = list.length + 1;
                    list.push({
                        key: 'stage_' + Date.now() + '_' + Math.floor(Math.random() * 1000),
                        title: 'مرحله پیگیری ' + stepNum,
                        stage_type: 'standard',
                        offset: 1,
                        unit: 'days',
                        is_optional: false,
                        is_receive: false,
                        options_source: 'custom',
                        sync_order_partner: false,
                        options: [],
                        outcomes: []
                    });
                },

                addChildStage(outcome) {
                    if (!Array.isArray(outcome.stages)) {
                        outcome.stages = [];
                    }
                    this.addStageToList(outcome.stages);
                },

                removeStageFromList(list, stageIndex) {
                    if (!Array.isArray(list)) return;
                    list.splice(stageIndex, 1);
                },

                moveStageInList(list, stageIndex, direction) {
                    if (!Array.isArray(list)) return;
                    const targetIndex = stageIndex + direction;
                    if (targetIndex < 0 || targetIndex >= list.length) return;
                    const temp = list[stageIndex];
                    list[stageIndex] = list[targetIndex];
                    list[targetIndex] = temp;
                },

                onStageTypeChanged(stage) {
                    if (stage.stage_type === 'selection') {
                        if (!stage.options_source) stage.options_source = 'custom';
                        if (!Array.isArray(stage.options) || stage.options.length === 0) {
                            stage.options = [
                                {key: 'opt_' + Date.now() + '_1', label: 'گزینه اول'},
                                {key: 'opt_' + Date.now() + '_2', label: 'گزینه دوم'}
                            ];
                        }
                    } else if (stage.stage_type === 'decision') {
                        stage.is_receive = false;
                        if (!Array.isArray(stage.outcomes) || stage.outcomes.length === 0) {
                            stage.outcomes = [
                                {key: 'out_finish_' + Date.now(), label: 'تحویل نهایی', effect: 'finish', stages: []},
                                {key: 'out_branch_' + Date.now(), label: 'اصلاحیه', effect: 'spawn_stages', stages: []}
                            ];
                        }
                    }
                },

                addSelectionOption(stage) {
                    if (!Array.isArray(stage.options)) stage.options = [];
                    stage.options.push({
                        key: 'opt_' + Date.now() + '_' + Math.floor(Math.random() * 100),
                        label: 'گزینه جدید'
                    });
                },

                addDecisionOutcome(stage) {
                    if (!Array.isArray(stage.outcomes)) stage.outcomes = [];
                    stage.outcomes.push({
                        key: 'out_' + Date.now() + '_' + Math.floor(Math.random() * 100),
                        label: 'مسیر جدید',
                        effect: 'spawn_stages',
                        target_stage_key: '',
                        stages: []
                    });
                },

                onOutcomeEffectChanged(outcome) {
                    if (outcome.effect === 'spawn_stages' && !Array.isArray(outcome.stages)) {
                        outcome.stages = [];
                    }
                },

                getLoopTargetCandidates(category, cIndex) {
                    let rootStages = category.stages || [];
                    if (category.has_variants && category.variants && category.variants.length > 0) {
                        const vIdx = this.getActiveVariantIndex(cIndex);
                        rootStages = (category.variants[vIdx] && category.variants[vIdx].stages) || [];
                    }
                    const results = [];
                    const walk = (list, prefix) => {
                        if (!Array.isArray(list)) return;
                        list.forEach(s => {
                            if (s.stage_type === 'decision' && s.key) {
                                results.push({
                                    key: s.key,
                                    label: (prefix ? prefix + ' ← ' : '') + (s.title || s.key)
                                });
                            }
                            if (Array.isArray(s.outcomes)) {
                                s.outcomes.forEach(o => {
                                    if (Array.isArray(o.stages)) {
                                        walk(o.stages, (prefix ? prefix + ' ← ' : '') + (o.label || o.key || 'شاخه'));
                                    }
                                });
                            }
                        });
                    };
                    walk(rootStages, '');
                    return results;
                }
            }));
        });
    </script>
@endsection

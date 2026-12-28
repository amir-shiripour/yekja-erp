@php use App\Tenancy\TenantManager;use Modules\ResellerHub\App\Http\Controllers\TenantSubscriptionController;use Modules\ResellerHub\App\Services\Kyc\KycGateService; @endphp
@extends('layouts.user')

@php
    $title = __('پروفایل کاربری');
    $user = auth()->user();
    $userRolesDisplay = $user->roles->pluck('display_name')->toArray();

    $showProfileContractsTab = class_exists(\Modules\ContractForge\App\Models\Contract::class)
        && class_exists(\Modules\ContractForge\App\Livewire\UserContractsPanel::class)
        && \App\Models\Module::where('slug', 'contractforge')->where('installed', true)->where('active', true)->exists();

    $pendingUserContractsCount = 0;
    if ($showProfileContractsTab) {
        $pendingUserContractsCount = \Modules\ContractForge\App\Models\Contract::query()
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere(function ($sub) use ($user) {
                        $sub->where('contractable_type', get_class($user))
                            ->where('contractable_id', $user->id);
                    });
            })
            ->whereIn('status', ['active', 'pending_signature'])
            ->count();
    }

    // tabs shown to this user
    $tabIcon = fn (string $d) => '<svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="' . $d . '"/></svg>';
    $hasProfileTenant = app(TenantManager::class)->hasTenant();
    $profileTabs = array_filter([
        'profile' => ['label' => 'اطلاعات کاربری', 'd' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
        'contracts' => $showProfileContractsTab ? ['label' => 'قراردادهای من', 'd' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'badge' => $pendingUserContractsCount ?: null] : null,
        'kyc' => $hasProfileTenant ? ['label' => 'احراز هویت', 'd' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'] : null,
        'subscription' => $hasProfileTenant ? ['label' => 'اشتراک فعلی', 'd' => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z'] : null,
        'package_upgrade' => $hasProfileTenant ? ['label' => 'خرید و ارتقای پکیج', 'd' => 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6'] : null,
        'billing_history' => $hasProfileTenant ? ['label' => 'سوابق مالی', 'd' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'] : null,
        'domain_branding' => $hasProfileTenant ? ['label' => 'دامنه و برند اختصاصی', 'd' => 'M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9'] : null,
        'security' => Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::updatePasswords()) ? ['label' => 'امنیت', 'd' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'] : null,
        'sessions' => ['label' => 'نشست‌ها', 'd' => 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
        'doctor' => $user->canAccessDoctorTab() ? ['label' => 'پروفایل پزشک', 'd' => 'M5.121 17.804A4 4 0 015 16V5a2 2 0 012-2h10a2 2 0 012 2v11a4 4 0 01-.121 1.804M9 21h6'] : null,
    ]);
    $profileTabOptions = collect($profileTabs)->map(fn ($t, $k) => ['value' => $k, 'label' => $t['label'], 'icon' => $tabIcon($t['d']), 'badge' => $t['badge'] ?? null])->values()->all();
@endphp

@section('content')

    <div class="mx-auto max-w-full space-y-6"
         x-data="{
             mobileHome: window.innerWidth < 768 && !new URLSearchParams(window.location.search).get('active_tab') && !window.location.hash.replace('#', '') && !@js(session()->has('active_tab')),
             openTab(tab) {
                 this.activeTab = tab;
                 this.mobileHome = false;
                 window.scrollTo({ top: 0 });
             },
             backToList() {
                 this.mobileHome = true;
                 history.replaceState(null, '', window.location.pathname);
                 window.scrollTo({ top: 0 });
             },
             activeTab: (function() {
                 const validTabs = ['profile', 'contracts', 'kyc', 'subscription', 'package_upgrade', 'billing_history', 'domain_branding', 'security', 'sessions', 'doctor'];
                 const urlParam = new URLSearchParams(window.location.search).get('active_tab');
                 if (validTabs.includes(urlParam)) return urlParam;
                 const hash = window.location.hash.replace('#', '');
                 if (validTabs.includes(hash)) return hash;
                 const saved = localStorage.getItem('crm_profile_active_tab');
                 if (validTabs.includes(saved)) return saved;
                 return '{{ session('active_tab', request('active_tab', request()->has('invoices_page') ? 'billing_history' : 'profile')) }}';
             })(),
             init() {
                 const validTabs = ['profile', 'contracts', 'kyc', 'subscription', 'package_upgrade', 'billing_history', 'domain_branding', 'security', 'sessions', 'doctor'];
                 const syncUrl = (val) => {
                     try {
                         if (!validTabs.includes(val)) return;
                         localStorage.setItem('crm_profile_active_tab', val);
                         const url = new URL(window.location.href);
                         url.searchParams.set('active_tab', val);
                         url.hash = val;
                         history.replaceState(null, '', url.pathname + url.search + url.hash);
                     } catch (e) {}
                 };

                 const hash = window.location.hash.replace('#', '');
                 const urlParam = new URLSearchParams(window.location.search).get('active_tab');
                 const saved = localStorage.getItem('crm_profile_active_tab');
                 const target = (validTabs.includes(urlParam) ? urlParam : (validTabs.includes(hash) ? hash : (validTabs.includes(saved) ? saved : this.activeTab)));
                 if (target && target !== this.activeTab) {
                     this.activeTab = target;
                 }
                 if (!this.mobileHome) syncUrl(this.activeTab);

                 this.$watch('activeTab', (val) => {
                     syncUrl(val);
                 });
                 this.$watch('mobileHome', (home) => {
                     if (!home) syncUrl(this.activeTab);
                 });
                 window.addEventListener('hashchange', () => {
                     const h = window.location.hash.replace('#', '');
                     if (h && validTabs.includes(h)) {
                         this.activeTab = h;
                         this.mobileHome = false;
                     }
                 });
             }
         }">
        <div class="relative dark:bg-gray-900/30 border-b border-gray-200 dark:border-gray-700 pb-4 md:pb-8">
            <div class="flex flex-col xl:flex-row items-start xl:items-center justify-between gap-4 md:gap-6">

                {{-- Avatar + name --}}
                <div class="flex items-center gap-4 min-w-0 max-md:w-full" x-bind:class="!mobileHome && 'max-md:gap-1'">
                    <button type="button" x-show="!mobileHome" x-cloak x-on:click="backToList()"
                            class="md:hidden flex size-9 shrink-0 items-center justify-center text-gray-600 dark:text-gray-300 cursor-pointer"
                            aria-label="بازگشت" title="بازگشت">
                        <svg class="size-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                    </button>
                    {{-- mobile inner pages: the tab's title replaces the photo + name --}}
                    <div x-show="!mobileHome" x-cloak class="md:hidden flex flex-wrap items-center gap-x-1.5 gap-y-2 min-w-0">
                        <h1 class="text-base font-bold text-gray-900 dark:text-white"
                            x-text="@js(collect($profileTabs)->map(fn ($t) => $t['label']))[activeTab] ?? ''"></h1>
                    </div>
                    {{-- Photo menu: picking/deleting is done by the info form (Livewire) through window events --}}
                    {{-- Photo menu: picking/deleting is done by the info form (Livewire) through window events --}}
                    <div class="relative shrink-0" x-bind:class="!mobileHome && 'max-md:hidden'"
                         x-data="{ photoDeleteOpen: false, photoBusy: false }"
                         x-on:livewire-upload-start.window="$event.target.id === 'photo' && (photoBusy = true)"
                         x-on:livewire-upload-error.window="$event.target.id === 'photo' && (photoBusy = false)"
                         x-on:profile-photo-idle.window="photoBusy = false">
                    @if(Laravel\Jetstream\Jetstream::managesProfilePhotos() && $user->profile_photo_path)
                        <img class="size-12 shrink-0 rounded-full object-cover ring-4 ring-white dark:ring-gray-800"
                             src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}"/>
                    @else
                        <div class="flex size-12 shrink-0 items-center justify-center rounded-full
                        bg-indigo-100 text-indigo-600 dark:bg-indigo-900/50 dark:text-indigo-300
                        text-xl leading-none font-bold ring-4 ring-white dark:ring-gray-800">
                            {{ mb_substr($user->name, 0, 1) }}
                        </div>
                    @endif

                    @if(Laravel\Jetstream\Jetstream::managesProfilePhotos())
                        @php $photoBtnClass = "flex size-5 items-center justify-center rounded-full bg-white text-gray-600 shadow-sm ring-1 ring-gray-200 transition-colors hover:text-indigo-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700 dark:hover:text-indigo-400 cursor-pointer"; @endphp
                        <div class="absolute -bottom-1 -left-1">
                        @if($user->profile_photo_path)
                            <x-ui.dropdown placement="bottom-start" width="w-44" trigger-label="عکس پروفایل"
                                           trigger-class="{{ $photoBtnClass }}">
                                <x-slot:trigger>
                                    <svg x-show="!photoBusy" class="size-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                    </svg>
                                    <svg x-show="photoBusy" x-cloak class="size-3 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                                    </svg>
                                </x-slot:trigger>

                                    <x-portal.dropdown-item icon="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"
                                                            x-on:click="$dispatch('profile-photo-pick')">ویرایش عکس</x-portal.dropdown-item>
                                    <x-portal.dropdown-item danger icon="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                                            x-on:click="photoDeleteOpen = true">حذف عکس</x-portal.dropdown-item>
                            </x-ui.dropdown>
                        @else
                            {{-- no photo yet: the pencil opens the file picker directly --}}
                            <button type="button" class="{{ $photoBtnClass }}" aria-label="انتخاب عکس پروفایل" title="انتخاب عکس پروفایل"
                                    x-on:click="$dispatch('profile-photo-pick')">
                                    <svg x-show="!photoBusy" class="size-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                    </svg>
                                    <svg x-show="photoBusy" x-cloak class="size-3 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                                    </svg>
                            </button>
                        @endif
                        </div>

                        @if($user->profile_photo_path)
                            <x-ui.modal show="photoDeleteOpen" close="photoDeleteOpen = false" panel-class="text-center"
                                        role="dialog" aria-modal="true">
                                <div class="w-12 h-12 mx-auto rounded-2xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 flex items-center justify-center">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-black text-gray-900 dark:text-white">حذف عکس</h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">آیا از حذف عکس پروفایل مطمئن هستید؟</p>
                                </div>
                                <div class="flex items-center justify-center gap-2.5 pt-2">
                                    <button type="button" @click="photoDeleteOpen = false"
                                            class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold cursor-pointer">
                                        انصراف
                                    </button>
                                    <button type="button" @click="photoBusy = true; photoDeleteOpen = false; $dispatch('profile-photo-delete')"
                                            class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black cursor-pointer">
                                        بله، حذف شود
                                    </button>
                                </div>
                            </x-ui.modal>
                        @endif
                    @endif
                    </div>

                    <div class="min-w-0" x-bind:class="!mobileHome && 'max-md:hidden'">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-lg md:text-xl font-bold text-gray-900 dark:text-white wrap-anywhere">{{ $user->name }}</h1>
                        </div>
                            @php
                                $profileTenant = app(TenantManager::class)->getTenant() ?? $user->tenant;
                            @endphp
                            @if($profileTenant && class_exists(KycGateService::class))
                            <div class="mt-1.5 flex flex-wrap items-center gap-3">
                                @php
                                    $profileKycGate = app(KycGateService::class);
                                    $profileKycLabel = $profileKycGate->currentTierLabel($profileTenant);
                                    $profileKycModel = $profileKycGate->currentTierModel($profileTenant);
                                    $profileKycVariant = $profileKycModel ? ($profileKycModel->color ?: 'indigo') : 'amber';
                                    $profileKycUrl = \Illuminate\Support\Facades\Route::has('tenant.kyc.index') ? route('tenant.kyc.index') : url('/user/kyc');
                                @endphp
                                <button type="button" @click="openTab('kyc')" class="max-w-full text-start transition-opacity hover:opacity-85 cursor-pointer">
                                    <x-ui.badge :variant="$profileKycVariant" class="max-w-full rounded-full! whitespace-normal! leading-4 max-md:px-2! max-md:text-[10px]!">
                                        <span class="inline-flex items-center gap-1">
                                            <svg class="size-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"> <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/> </svg>
                                            <span class="min-w-0 wrap-anywhere">احراز هویت: {{ $profileKycLabel }}</span>
                                        </span>
                                    </x-ui.badge>
                                </button>
                            </div>

                            @endif
                    </div>
                </div>

                {{-- Tab nav (phones use the list below + the back button): one row of fixed width; the rest is reached by swiping or with the edge arrows --}}
                <div class="max-md:hidden relative w-full xl:w-auto xl:max-w-[34rem] 2xl:max-w-[45rem] min-w-0 shrink-0"
                     x-data="{
                         before: false, after: false,
                         measure() {
                             const bar = this.$refs.bar, pos = Math.abs(bar.scrollLeft);
                             this.before = pos > 2;
                             this.after = pos + bar.clientWidth < bar.scrollWidth - 2;
                         },
                         move(dir) { this.$refs.bar.scrollBy({ left: -dir * this.$refs.bar.clientWidth * 0.7, behavior: 'smooth' }); },
                         reveal(behavior = 'smooth') {
                             const bar = this.$refs.bar, tab = bar.querySelector('[aria-checked=true]');
                             if (!tab) return;
                             const b = bar.getBoundingClientRect(), t = tab.getBoundingClientRect();
                             bar.scrollBy({ left: t.left + t.width / 2 - b.left - b.width / 2, behavior });
                         },
                     }"
                     x-init="$nextTick(() => { reveal('instant'); measure(); }); new ResizeObserver(() => measure()).observe($refs.bar); $watch('activeTab', () => $nextTick(() => reveal()))">
                    <div x-ref="bar" x-on:scroll.passive="measure()"
                         class="overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden rounded-xl bg-gray-100/90 dark:bg-gray-800/90 border border-gray-200/60 dark:border-gray-700/60">
                        <x-ui.segmented-button model="activeTab" size="lg" :options="$profileTabOptions"
                                               class="w-max! min-w-full flex-nowrap! border-0! bg-transparent! [&>button]:shrink-0! [&>button]:whitespace-nowrap"/>
                    </div>
                    @foreach([['before', -1, 'start-0 rounded-s-xl', 'M9 5l7 7-7 7', 'بخش‌های قبلی'], ['after', 1, 'end-0 rounded-e-xl', 'M15 19l-7-7 7-7', 'بخش‌های بعدی']] as [$side, $dir, $pos, $d, $label])
                        <button type="button" x-show="{{ $side }}" x-cloak x-transition.opacity x-on:click="move({{ $dir }})" tabindex="-1" aria-label="{{ $label }}"
                                class="absolute inset-y-px {{ $pos }} flex w-9 items-center justify-center bg-gray-100/95 dark:bg-gray-800/95 text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 cursor-pointer">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $d }}"/></svg>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- mobile: settings-style list of tabs --}}
        <nav x-show="mobileHome" x-cloak class="md:hidden rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm divide-y divide-gray-100 dark:divide-gray-700/70 overflow-hidden" aria-label="بخش‌های پروفایل">
            @foreach($profileTabs as $tabKey => $tab)
                <button type="button" x-on:click="openTab(@js($tabKey))"
                        class="flex w-full items-center gap-3 px-4 py-3.5 text-start active:bg-gray-50 dark:active:bg-gray-700/50 cursor-pointer">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-950/50 dark:text-indigo-400">{!! $tabIcon($tab['d']) !!}</span>
                    <span class="flex-1 min-w-0 truncate text-sm font-bold text-gray-800 dark:text-gray-100">{{ $tab['label'] }}</span>
                    @if(!empty($tab['badge']))
                        <x-ui.badge variant="amber" size="sm">{{ str_replace(range(0, 9), ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], (string) $tab['badge']) }}</x-ui.badge>
                    @endif
                    <svg class="size-4 shrink-0 text-gray-400 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </button>
            @endforeach
        </nav>

        {{-- mobile: logout as its own one-row card --}}
        <div x-show="mobileHome" x-cloak
              class="md:hidden rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
            <button type="button" x-on:click="$dispatch('confirm-logout')" class="flex w-full items-center gap-3 px-4 py-3.5 text-start active:bg-rose-50 dark:active:bg-rose-950/30 cursor-pointer">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-rose-600 dark:bg-rose-950/50 dark:text-rose-400">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                </span>
                <span class="flex-1 text-sm font-bold text-rose-600 dark:text-rose-400">خروج از حساب</span>
            </button>
        </div>

        <div x-bind:class="mobileHome && 'max-md:hidden'">

            {{-- احراز هویت چندمرحله‌ای مستاجر --}}
            @if(app(TenantManager::class)->hasTenant() && view()->exists('resellerhub::tenant.kyc.profile-tab'))
                @include('resellerhub::tenant.kyc.profile-tab')
            @endif

            {{-- اطلاعات کاربری --}}
            <div x-show="activeTab === 'profile'" x-cloak>
                @if (Laravel\Fortify\Features::canUpdateProfileInformation())
                    @livewire('profile.update-profile-information-form')
                @endif
            </div>

            {{-- اشتراک و پلن نمایندگی فروش --}}
            @php
                $currentTenantForProfile = app(TenantManager::class)->getTenant() ?? auth()->user()?->tenant;
            @endphp
            @if($currentTenantForProfile && $currentTenantForProfile->reseller_id && class_exists(TenantSubscriptionController::class))
                @php
                    $subData = null;
                    try {
                        $subData = app(TenantSubscriptionController::class)->getSubscriptionData();
                    } catch (\Throwable $e) {
                        $subData = null;
                    }
                @endphp
                <div x-show="activeTab === 'subscription'" x-cloak>
                    @if($subData)
                        @include('resellerhub::tenant.partials.subscription-content', $subData)
                    @else
                        <x-ui.empty-state title="اطلاعات اشتراک برای این حساب در دسترس نمی‌باشد" :description="null"/>
                    @endif
                </div>

                {{-- خرید و ارتقای پکیج --}}
                <div x-show="activeTab === 'package_upgrade'" x-cloak>
                    @if($subData)
                        @include('resellerhub::tenant.partials.package-upgrade-content', $subData)
                    @else
                        <x-ui.empty-state title="اطلاعات پکیج برای این حساب در دسترس نمی‌باشد" :description="null"/>
                    @endif
                </div>

                {{-- سوابق مالی --}}
                <div x-show="activeTab === 'billing_history'" x-cloak>
                    @if($subData)
                        @include('resellerhub::tenant.partials.billing-history-content', $subData)
                    @else
                        <x-ui.empty-state title="سوابق مالی برای این حساب در دسترس نمی‌باشد" :description="null"/>
                    @endif
                </div>

                {{-- دامنه و برند اختصاصی سامانه --}}
                <div x-show="activeTab === 'domain_branding'" x-cloak>
                    @include('resellerhub::tenant.partials.domain-branding-content')
                </div>
            @endif

            {{-- امنیت --}}
            <div x-show="activeTab === 'security'" x-cloak>
                <div class="space-y-6">
                    @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::updatePasswords()))
                        <div>@livewire('profile.update-password-form')</div>
                    @endif
                    @if (Laravel\Fortify\Features::canManageTwoFactorAuthentication())
                        <div>@livewire('profile.two-factor-authentication-form')</div>
                    @endif
                </div>
            </div>

            {{-- نشست‌ها --}}
            <div x-show="activeTab === 'sessions'" x-cloak>
                <div class="space-y-6">
                    <div>@livewire('profile.logout-other-browser-sessions-form')</div>
                    @if (Laravel\Jetstream\Jetstream::hasAccountDeletionFeatures())
                        <div>@livewire('profile.delete-user-form')</div>
                    @endif
                </div>
            </div>

            {{-- قراردادهای من --}}
            @if($showProfileContractsTab)
                <div x-show="activeTab === 'contracts'" x-cloak>
                    @livewire('contractforge::user-contracts-panel')
                </div>
            @endif

            @if(auth()->user()->canAccessDoctorTab())
                <template x-if="activeTab === 'doctor'">
                    @include('profile.partials.doctor')
                </template>
            @endif

        </div>
    </div>

    @if(auth()->user()->canAccessDoctorTab())
        <x-ui.form-errors/>
        @includeIf('resellerhub::partials.prevent-double-submit')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('insuranceSelector', (initialInsurances = []) => ({
                    selected: initialInsurances,
                    newItem: '',

                    addNew() {
                        if (this.newItem.trim() === '') return;

                        const fileInput = this.$refs.logo;
                        const file = fileInput.files[0];

                        const newInsurance = {
                            name: this.newItem,
                            logo: null,
                            preview: null
                        };

                        this.selected.push(newInsurance);
                        const index = this.selected.length - 1;

                        if (file) {
                            const reader = new FileReader();
                            reader.onload = (e) => {
                                // This embeds the file data safely into the array for form submission
                                this.selected[index].preview = e.target.result;
                            };
                            reader.readAsDataURL(file);
                        }

                        this.newItem = '';
                        fileInput.value = '';
                    },

                    remove(index) {
                        this.selected.splice(index, 1);
                    }
                }));
            });

            // mixed into a form's x-data: `dirty` turns true once the form's values differ from the opened ones
            function dirtyForm(changed = false, ignore = []) {
                return {
                    dirty: changed,
                    opened: null,
                    check() {
                        // after Alpine has written the hidden inputs
                        this.$nextTick(() => {
                            const now = JSON.stringify([...new FormData(this.$root)].filter(([name, value]) => !ignore.includes(name) && !(value instanceof File)));
                            this.opened ??= now;
                            this.dirty = changed || now !== this.opened;
                        });
                    },
                };
            }

            function insuranceSelector(selectedInsurances = []) {
                return {
                    selected: selectedInsurances ?? [],
                    newItem: '',
                    addNew() {
                        const name = this.newItem.trim();
                        const file = this.$refs.logo.files[0];
                        if (!name) {
                            alert('نام بیمه را وارد کنید');
                            return;
                        }
                        if (this.selected.some(i => i.name === name)) {
                            alert('این بیمه قبلاً اضافه شده');
                            return;
                        }

                        const index = this.selected.length;
                        const preview = file ? URL.createObjectURL(file) : null;

                        if (file) {
                            const dt = new DataTransfer();
                            dt.items.add(file);
                            const input = document.createElement('input');
                            input.type = 'file';
                            input.name = `logos[${index}]`;
                            input.files = dt.files;
                            input.hidden = true;
                            this.$root.appendChild(input);
                        }

                        this.selected.push({name, logo: null, preview, file_index: file ? index : null});
                        this.newItem = '';
                        this.$refs.logo.value = '';
                    },
                    remove(index) {
                        if (this.selected[index]?.preview) URL.revokeObjectURL(this.selected[index].preview);
                        this.selected.splice(index, 1);
                    }
                };
            }

            function submitDoctorVisibilityForm() {
                document.getElementById('doctor-about-form').submit();
            }

            function toggleVisibility(key, el) {
                fetch("{{ route('user.doctor-profile.visibility.toggle') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    },
                    body: JSON.stringify({
                        key: key,
                        value: el.checked
                    }),
                })
                    .then(res => res.json())
                    .then(data => {
                        // optional: UI feedback
                        console.log(data);
                    })
                    .catch(err => {
                        console.error(err);
                        el.checked = !el.checked; // revert if failed
                    });
            }
        </script>
    @endif

    <style>
        /* keep the scrollbar's space even when content gets short (tab switches, contract filters) so the layout doesn't jump */
        html {
            scrollbar-gutter: stable;
        }

        [x-cloak] {
            display: none !important;
        }

        .hide-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .hide-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>

@endsection


@php
    use App\Tenancy\TenantManager;
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    use Modules\ResellerHub\App\Services\DomainVerificationService;
    use Modules\ResellerHub\App\Models\ResellerSetting;

    /** @var TenantManager $tenantManager */
    $tenantManager = app(TenantManager::class);
    $activeTenant = $activeTenant ?? ($tenantManager->getTenant() ?: auth()->user()?->tenant);

    if ($activeTenant) {
        $activeTenant->loadMissing(['reseller.user', 'package']);
    }

    $allowsCustomDomain = $activeTenant ? $activeTenant->allowsCustomDomain() : false;
    $allowsWhiteLabel = $activeTenant ? $activeTenant->allowsWhiteLabel() : false;

    $branding = is_array($activeTenant?->branding) ? $activeTenant->branding : [];
    $reseller = $activeTenant?->reseller;
    $resellerSettings = $resellerSettings ?? ($reseller ? ResellerSetting::allForReseller($reseller->id) : []);

    $domainService = app(DomainVerificationService::class);
    $cnameTarget = $domainService->getTargetCname();

    $currentCustomDomain = $activeTenant?->custom_domain ?? '';
    $currentSubdomain = $activeTenant?->subdomain ?? '';
    $tenantUrl = $activeTenant ? $tenantManager->getTenantUrl($activeTenant) : url('/');

    $brandTitle = $branding['brand_title'] ?? ($activeTenant?->name ?? '');
    $brandPrimaryColor = $branding['brand_primary_color'] ?? ($resellerSettings['brand_primary_color'] ?? '#4f46e5');
    $brandFooterText = $branding['brand_footer_text'] ?? '';
    $supportPhone = $branding['support_phone'] ?? ($reseller?->support_phone ?? '');
    $supportEmail = $branding['support_email'] ?? ($reseller?->support_email ?? '');
    $brandLogo = $branding['brand_logo'] ?? null;
    $brandFavicon = $branding['brand_favicon'] ?? null;

    $brandLogoUrl = $brandLogo ? asset('storage/' . $brandLogo) : null;
    $brandFaviconUrl = $brandFavicon ? asset('storage/' . $brandFavicon) : null;
    $colorPresets = array_map(fn ($p) => ['name' => $p['name'], 'hex' => strtolower($p['hex'])], ResellerHelper::whiteLabelColorPresets());
@endphp

@if(!$activeTenant)
    <div
        class="p-8 text-center text-sm rounded-2xl bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 text-gray-500">
        {{ __('resellerhub::messages.domain_branding.tenant_not_found') }}
    </div>
@else
    <div x-data="tenantDomainBrandingHandler()">

        <div class="space-y-6">

            {{-- 1. Domain --}}
            <x-ui.card class="min-w-0" body-class="p-4 sm:p-6 grid grid-cols-1 lg:grid-cols-2 gap-5 lg:gap-6 items-start">
                <x-slot:header>
                    <div class="w-full flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <svg class="w-4 h-4 shrink-0 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <h2 class="text-sm sm:text-base font-black leading-6 text-gray-900 dark:text-white min-w-0 wrap-anywhere">{{ __('resellerhub::messages.domain_branding.custom_domain_title') }}</h2>
                        </div>
                        <x-ui.badge :variant="$allowsCustomDomain ? 'emerald' : 'gray'" :dot="true" class="shrink-0">
                            {{ $allowsCustomDomain ? __('resellerhub::messages.domain_branding.status_active') : __('resellerhub::messages.domain_branding.status_disabled_in_plan') }}
                        </x-ui.badge>
                    </div>
                </x-slot:header>

                {{-- Active subdomain (same address box as the tour's domain window) --}}
                <div class="min-w-0 rounded-xl p-4 bg-indigo-50/60 dark:bg-indigo-950/20 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <h3 class="min-w-0 text-xs font-bold leading-6 text-gray-800 dark:text-gray-200 wrap-anywhere">{{ __('resellerhub::messages.domain_branding.subdomain_title') }}</h3>
                            <x-ui.info-tip :title="__('resellerhub::messages.domain_branding.subdomain_title')" :text="__('resellerhub::messages.domain_branding.subdomain_desc')"/>
                        </div>
                        <x-ui.badge variant="emerald" class="shrink-0">{{ __('resellerhub::messages.domain_branding.status_active') }}</x-ui.badge>
                    </div>
                    <span class="block text-xs text-gray-500 dark:text-gray-400">{{ __('resellerhub::messages.domain_branding.direct_login_url') }}</span>
                    <div class="flex items-center gap-2 px-3 py-2 bg-white dark:bg-gray-900 rounded-xl border border-gray-100 dark:border-gray-700/60">
                        {{-- first in the row = right of the address --}}
                        <a href="{{ $tenantUrl }}" target="_blank" rel="noopener"
                           title="{{ __('resellerhub::messages.domain_branding.view_url') }}" aria-label="{{ __('resellerhub::messages.domain_branding.view_url') }}"
                           class="size-7 shrink-0 rounded-lg flex items-center justify-center text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                        </a>
                        <x-ui.copy-button :text="$tenantUrl" class="shrink-0"/>
                        <span dir="ltr" class="flex-1 min-w-0 text-left text-xs font-bold leading-6 text-indigo-600 dark:text-indigo-400 wrap-anywhere">{{ $tenantUrl }}</span>
                    </div>
                </div>

                @if($allowsCustomDomain)
                    <form @submit.prevent="saveCustomDomain" class="min-w-0 space-y-4 m-0" data-no-double-submit>
                        <div>
                            <x-ui.field-label for="tenant-custom-domain" :tip="__('resellerhub::messages.domain_branding.custom_domain_hint')" :tip-title="__('resellerhub::messages.domain_branding.custom_domain_label')">{{ __('resellerhub::messages.domain_branding.custom_domain_label') }}</x-ui.field-label>
                            <x-ui.input id="tenant-custom-domain" x-model="customDomainInput" :ltr="true"
                                        x-bind:data-invalid="errors.custom_domain ? '' : null"
                                        placeholder="{{ __('resellerhub::messages.domain_branding.custom_domain_placeholder') }}"
                                        class="data-invalid:border-rose-400! placeholder:text-[11px] font-mono"/>
                        </div>

                        {{-- DNS / CNAME (same guide as the tour: icon beside the title only, the rest full width) --}}
                        <x-ui.alert variant="warning" :title="__('resellerhub::messages.domain_branding.cname_box_title')" class="block! [&>svg]:float-right [&>svg]:ml-2 [&>div>div]:clear-both [&>div>div]:pt-1">
                            <p class="leading-6 wrap-anywhere">{{ __('resellerhub::messages.domain_branding.cname_box_desc') }}</p>
                            <div dir="ltr" class="mt-2 flex items-center gap-2 px-3 py-2 bg-white dark:bg-gray-900 rounded-xl border border-gray-100 dark:border-gray-700/60 text-xs text-gray-800 dark:text-gray-200">
                                <span class="flex-1 min-w-0 text-left font-bold leading-5 wrap-anywhere select-all">{{ $cnameTarget }}</span>
                                <span class="shrink-0 text-gray-400 dark:text-gray-500">CNAME</span>
                                <x-ui.copy-button :text="$cnameTarget" class="shrink-0"/>
                            </div>
                        </x-ui.alert>

                        <div class="flex flex-wrap items-stretch justify-end gap-2 pt-4 border-t border-gray-100 dark:border-gray-700/60">
                            <button type="submit" :disabled="domainSubmitting || (customDomainInput || '').trim() === savedDomain" class="max-sm:flex-1 min-w-0 min-h-11 px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center justify-center gap-2 transition-colors">
                                    <template x-if="domainSubmitting">
                                        <svg class="animate-spin w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                        </svg>
                                    </template>
                                <span x-text="domainSubmitting ? checkingAndSavingText : connectDomainBtnText"></span>
                            </button>

                            <template x-if="customDomainInput">
                                <button type="button" @click="disconnectCustomDomain" :disabled="domainSubmitting"
                                        title="{{ __('resellerhub::messages.domain_branding.disconnect_domain_title') }}"
                                        class="px-4 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/50 dark:hover:bg-rose-950/80 text-rose-700 dark:text-rose-300 text-xs font-bold cursor-pointer disabled:opacity-50 transition-colors">
                                    {{ __('resellerhub::messages.domain_branding.disconnect_domain_btn') }}
                                </button>
                            </template>
                        </div>
                    </form>
                @else
                        <div class="rounded-xl bg-gray-100/80 dark:bg-gray-900/40 p-5 flex flex-col items-center text-center gap-3">
                            <svg class="w-6 h-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            <h3 class="text-sm font-black leading-6 text-gray-900 dark:text-white wrap-anywhere">{{ __('resellerhub::messages.domain_branding.custom_domain_locked_title') }}</h3>
                            <p class="max-w-md text-xs text-gray-500 dark:text-gray-400 leading-relaxed wrap-anywhere">{{ __('resellerhub::messages.domain_branding.custom_domain_locked_desc') }}</p>
                            <x-ui.link-button variant="solid" x-on:click="activeTab = 'subscription'">{{ __('resellerhub::messages.domain_branding.upgrade_plan_btn') }}</x-ui.link-button>
                        </div>
                @endif
            </x-ui.card>

            {{-- 2. White-label branding --}}
            <x-ui.card class="min-w-0" body-class="p-4 sm:p-6">
                <x-slot:header>
                    <div class="w-full flex items-center flex-wrap justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <svg class="w-4 h-4 shrink-0 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>
                            </svg>
                            <h2 class="text-sm sm:text-base font-black leading-6 text-gray-900 dark:text-white min-w-0 wrap-anywhere">{{ __('resellerhub::messages.domain_branding.whitelabel_title') }}</h2>
                        </div>
                        <div class="flex justify-end grow">
                            <x-ui.badge :variant="$allowsWhiteLabel ? 'indigo' : 'gray'" :dot="true" class="shrink-0">
                                {{ $allowsWhiteLabel ? __('resellerhub::messages.domain_branding.status_active') : __('resellerhub::messages.domain_branding.status_disabled_in_plan') }}
                            </x-ui.badge>
                        </div>

                    </div>
                </x-slot:header>

                @if($allowsWhiteLabel)
                    <form @submit.prevent="saveBranding" class="space-y-5" data-no-double-submit>
                        {{-- same order and fields as the branding step of the system edit wizard and the tour --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="min-w-0">
                                <x-ui.field-label for="tenant-brand-title" :required="true">{{ __('resellerhub::messages.domain_branding.brand_title_label') }}</x-ui.field-label>
                                <x-ui.input id="tenant-brand-title" x-model="brandTitle" required placeholder="{{ __('resellerhub::messages.domain_branding.brand_title_placeholder') }}"
                                            x-bind:data-invalid="errors.brand_title ? '' : null"
                                            class="data-invalid:border-rose-400! placeholder:text-[11px]"/>
                            </div>
                            <div class="min-w-0">
                                <x-ui.field-label for="tenant-brand-footer">{{ __('resellerhub::messages.domain_branding.footer_text_label') }}</x-ui.field-label>
                                <x-ui.input id="tenant-brand-footer" x-model="brandFooterText" placeholder="{{ __('resellerhub::messages.domain_branding.footer_text_placeholder') }}"
                                            x-bind:data-invalid="errors.brand_footer_text ? '' : null"
                                            class="data-invalid:border-rose-400! placeholder:text-[11px]"/>
                            </div>
                            <div class="min-w-0">
                                <x-ui.field-label for="tenant-brand-phone">{{ __('resellerhub::messages.domain_branding.support_phone_label') }}</x-ui.field-label>
                                <x-ui.input id="tenant-brand-phone" x-model="supportPhone" :ltr="true" placeholder="02188888888"
                                            x-bind:data-invalid="errors.support_phone ? '' : null"
                                            class="data-invalid:border-rose-400! placeholder:text-[11px]"/>
                            </div>
                            <div class="min-w-0">
                                <x-ui.field-label for="tenant-brand-email">{{ __('resellerhub::messages.domain_branding.support_email_label') }}</x-ui.field-label>
                                <x-ui.input id="tenant-brand-email" x-model="supportEmail" type="email" :ltr="true" placeholder="support@yourcompany.ir"
                                            x-bind:data-invalid="errors.support_email ? '' : null"
                                            class="data-invalid:border-rose-400! placeholder:text-[11px]"/>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="min-w-0">
                                <x-ui.field-label for="tenant-brand-logo">{{ __('resellerhub::messages.domain_branding.logo_label') }}</x-ui.field-label>
                                <div class="flex items-center gap-3">
                                    <label for="tenant-brand-logo" @dragover.prevent="dragging = 'logo'" @dragleave.prevent="dragging = null"
                                           @drop.prevent="dragging = null; pickImage('logo', $event.dataTransfer.files[0])"
                                           x-bind:data-invalid="errors.brand_logo ? '' : null"
                                           :class="dragging === 'logo' ? 'border-indigo-500 bg-indigo-50/80 dark:bg-indigo-950/50' : 'border-gray-300 dark:border-gray-600 hover:border-indigo-500 bg-gray-50 dark:bg-gray-900/40'"
                                           class="flex-1 min-w-0 min-h-12 flex items-center justify-center gap-2 px-4 py-2.5 border-2 border-dashed rounded-xl cursor-pointer transition-colors text-xs text-gray-500 dark:text-gray-400 focus-within:border-indigo-500 data-invalid:border-rose-400!">
                                        <svg class="w-5 h-5 shrink-0 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        <span class="min-w-0 truncate" x-text="logoFile ? logoFile.name : 'انتخاب یا رها کردن فایل...'"></span>
                                        <input type="file" id="tenant-brand-logo" @change="pickImage('logo', $event.target.files[0]); $event.target.value = ''" accept="image/png,image/jpeg,image/svg+xml,image/webp" class="sr-only">
                                    </label>
                                    <div class="size-12 shrink-0 rounded-xl border border-gray-200 dark:border-gray-700 p-1 bg-white dark:bg-gray-800 flex items-center justify-center overflow-hidden">
                                        <template x-if="logoPreviewUrl">
                                            <img :src="logoPreviewUrl" alt="{{ __('resellerhub::messages.domain_branding.logo_label') }}" class="max-w-full max-h-full object-contain">
                                        </template>
                                        <template x-if="!logoPreviewUrl">
                                            <span class="text-[10px] leading-4 text-center text-gray-400 dark:text-gray-500 font-bold">{{ __('resellerhub::messages.domain_branding.no_logo') }}</span>
                                        </template>
                                    </div>
                                </div>
                                <div class="mt-1.5 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-[11px] leading-5">
                                    <span class="text-gray-500 dark:text-gray-400">{{ __('resellerhub::messages.domain_branding.logo_hint') }}</span>
                                    <button type="button" x-show="logoPreviewUrl" x-cloak @click="removeLogo"
                                            class="font-bold text-rose-700 dark:text-rose-400 hover:underline cursor-pointer">{{ __('resellerhub::messages.domain_branding.remove_logo_btn') }}</button>
                                </div>
                            </div>
                            <div class="min-w-0">
                                <x-ui.field-label for="tenant-brand-favicon">{{ __('resellerhub::messages.domain_branding.favicon_label') }}</x-ui.field-label>
                                <div class="flex items-center gap-3">
                                    <label for="tenant-brand-favicon" @dragover.prevent="dragging = 'favicon'" @dragleave.prevent="dragging = null"
                                           @drop.prevent="dragging = null; pickImage('favicon', $event.dataTransfer.files[0])"
                                           x-bind:data-invalid="errors.brand_favicon ? '' : null"
                                           :class="dragging === 'favicon' ? 'border-indigo-500 bg-indigo-50/80 dark:bg-indigo-950/50' : 'border-gray-300 dark:border-gray-600 hover:border-indigo-500 bg-gray-50 dark:bg-gray-900/40'"
                                           class="flex-1 min-w-0 min-h-12 flex items-center justify-center gap-2 px-4 py-2.5 border-2 border-dashed rounded-xl cursor-pointer transition-colors text-xs text-gray-500 dark:text-gray-400 focus-within:border-indigo-500 data-invalid:border-rose-400!">
                                        <svg class="w-5 h-5 shrink-0 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                                        <span class="min-w-0 truncate" x-text="faviconFile ? faviconFile.name : 'انتخاب یا رها کردن فایل...'"></span>
                                        <input type="file" id="tenant-brand-favicon" @change="pickImage('favicon', $event.target.files[0]); $event.target.value = ''" accept="image/x-icon,image/png,image/svg+xml" class="sr-only">
                                    </label>
                                    <div class="size-12 shrink-0 rounded-xl border border-gray-200 dark:border-gray-700 p-1 bg-white dark:bg-gray-800 flex items-center justify-center overflow-hidden">
                                        <template x-if="faviconPreviewUrl">
                                            <img :src="faviconPreviewUrl" alt="{{ __('resellerhub::messages.domain_branding.favicon_label') }}" class="size-6 object-contain">
                                        </template>
                                        <template x-if="!faviconPreviewUrl">
                                            <span class="text-[10px] leading-4 text-center text-gray-400 dark:text-gray-500 font-bold">{{ __('resellerhub::messages.domain_branding.no_favicon') }}</span>
                                        </template>
                                    </div>
                                </div>
                                <div class="mt-1.5 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-[11px] leading-5">
                                    <span class="text-gray-500 dark:text-gray-400">{{ __('resellerhub::messages.domain_branding.favicon_hint') }}</span>
                                    <button type="button" x-show="faviconPreviewUrl" x-cloak @click="removeFavicon"
                                            class="font-bold text-rose-700 dark:text-rose-400 hover:underline cursor-pointer">{{ __('resellerhub::messages.domain_branding.remove_favicon_btn') }}</button>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-5 border-t border-gray-100 dark:border-gray-700/60">
                            <div class="min-w-0 rounded-xl" x-bind:data-invalid="errors.brand_primary_color ? '' : null">
                                <x-ui.field-label :required="true">{{ __('resellerhub::messages.domain_branding.brand_color_label') }}</x-ui.field-label>
                                <x-ui.color-picker x-model="brandPrimaryColor" :value="$brandPrimaryColor" :swatches="array_column($colorPresets, 'hex')"
                                                   class="[&>div.absolute]:max-w-full [&>div.absolute]:p-3"/>
                            </div>
                            <div class="min-w-0">
                                <span class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">پالت رنگ‌های آماده و پیش‌فرض</span>
                                <div class="grid grid-cols-2 xl:grid-cols-4 gap-2">
                                    @foreach($colorPresets as $preset)
                                        <button type="button" title="{{ $preset['name'] }}" @click="brandPrimaryColor = '{{ $preset['hex'] }}'"
                                                :aria-pressed="((brandPrimaryColor || '').toLowerCase() === '{{ $preset['hex'] }}').toString()"
                                                :class="(brandPrimaryColor || '').toLowerCase() === '{{ $preset['hex'] }}'
                                                    ? 'border-indigo-300 dark:border-indigo-700 bg-indigo-50/70 dark:bg-indigo-950/30 text-indigo-700 dark:text-indigo-300'
                                                    : 'border-gray-100 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700/60'"
                                                class="min-w-0 flex items-center gap-1.5 p-2 min-h-10 rounded-xl border transition-colors cursor-pointer text-start">
                                            <span class="size-4 rounded-full shrink-0" style="background-color: {{ $preset['hex'] }}"></span>
                                            <span class="min-w-0 text-xs font-bold leading-5 wrap-anywhere">{{ $preset['name'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end pt-4 border-t border-gray-100 dark:border-gray-700/40">
                            <button type="submit" :disabled="brandingSubmitting || brandingState() === savedBranding" class="w-full sm:w-auto min-h-11 px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center justify-center gap-2 transition-colors">
                                    <template x-if="brandingSubmitting">
                                        <svg class="animate-spin w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                        </svg>
                                    </template>
                                <span x-text="brandingSubmitting ? savingText : saveBrandingBtnText"></span>
                            </button>
                        </div>
                    </form>
                @else
                        <div class="rounded-xl bg-gray-100/80 dark:bg-gray-900/40 p-5 flex flex-col items-center text-center gap-3">
                            <svg class="w-6 h-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            <h3 class="text-sm font-black leading-6 text-gray-900 dark:text-white wrap-anywhere">{{ __('resellerhub::messages.domain_branding.whitelabel_locked_title') }}</h3>
                            <p class="max-w-md text-xs text-gray-500 dark:text-gray-400 leading-relaxed wrap-anywhere">{{ __('resellerhub::messages.domain_branding.whitelabel_locked_desc') }}</p>
                            <x-ui.link-button variant="solid" x-on:click="activeTab = 'subscription'">{{ __('resellerhub::messages.domain_branding.view_packages_btn') }}</x-ui.link-button>
                        </div>
                @endif
            </x-ui.card>
        </div>

        {{-- Disconnect confirmation --}}
        <x-ui.modal show="disconnectOpen" close="disconnectOpen = false"
                    x-effect="document.body.classList.toggle('overflow-hidden', disconnectOpen)"
                    x-on:keydown.escape.window="disconnectOpen = false"
                    role="dialog" aria-modal="true" aria-labelledby="tenant-disconnect-title">
            <x-ui.modal-header id="tenant-disconnect-title" :title="__('resellerhub::messages.domain_branding.disconnect_domain_title')" close="disconnectOpen = false">
                <x-slot:icon>
                            <svg class="text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                </x-slot:icon>
            </x-ui.modal-header>
            <p class="text-xs leading-6 text-gray-600 dark:text-gray-300 wrap-anywhere" x-text="disconnectConfirmText"></p>
            <div class="flex justify-end gap-2">
                <button type="button" @click="disconnectOpen = false"
                        class="px-5 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700/60 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold cursor-pointer">{{ __('resellerhub::messages.common.cancel') }}</button>
                <button type="button" @click="confirmDisconnect" :disabled="domainSubmitting"
                        class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer disabled:opacity-50">
                    {{ __('resellerhub::messages.domain_branding.disconnect_domain_btn') }}
                </button>
            </div>
        </x-ui.modal>
    </div>

    @include('resellerhub::partials.prevent-double-submit')

    <script>
        function tenantDomainBrandingHandler() {
            return {
                customDomainInput: @json($currentCustomDomain),
                brandTitle: @json($brandTitle),
                brandPrimaryColor: @json($brandPrimaryColor),
                brandFooterText: @json($brandFooterText),
                supportPhone: @json($supportPhone),
                supportEmail: @json($supportEmail),
                logoPreviewUrl: @json($brandLogoUrl),
                faviconPreviewUrl: @json($brandFaviconUrl),
                logoFile: null,
                faviconFile: null,
                removeLogoFlag: false,
                removeFaviconFlag: false,
                domainSubmitting: false,
                brandingSubmitting: false,
                dragging: null,
                disconnectOpen: false,
                savedDomain: @json($currentCustomDomain ?? ''),
                savedBranding: '',
                errors: {},

                checkingAndSavingText: @json(__('resellerhub::messages.domain_branding.checking_and_saving')),
                connectDomainBtnText: @json(__('resellerhub::messages.domain_branding.connect_domain_btn')),
                disconnectConfirmText: @json(__('resellerhub::messages.domain_branding.disconnect_confirm')),
                domainSaveErrorText: @json(__('resellerhub::messages.domain_branding.domain_save_error')),
                serverConnectionErrorText: @json(__('resellerhub::messages.common.server_connection_error')),
                savingText: @json(__('resellerhub::messages.domain_branding.saving')),
                saveBrandingBtnText: @json(__('resellerhub::messages.domain_branding.save_branding_btn')),
                brandingSaveErrorText: @json(__('resellerhub::messages.domain_branding.branding_save_error')),

                init() { this.savedBranding = this.brandingState(); },

                // compared with the opened state: save stays disabled until something changes
                brandingState() {
                    return JSON.stringify([this.brandTitle, this.brandFooterText, this.supportPhone, this.supportEmail].map(v => v || '')
                        .concat((this.brandPrimaryColor || '').toLowerCase(), !!this.logoFile, !!this.faviconFile, this.removeLogoFlag, this.removeFaviconFlag));
                },

                // kind: 'logo' | 'favicon'; from the file field or dropped on the zone
                pickImage(kind, file) {
                    if (!file || !file.type.startsWith('image/')) return;
                    this[kind + 'File'] = file;
                    this[kind === 'logo' ? 'removeLogoFlag' : 'removeFaviconFlag'] = false;
                    const reader = new FileReader();
                    reader.onload = (event) => { this[kind + 'PreviewUrl'] = event.target.result; };
                    reader.readAsDataURL(file);
                },

                removeLogo() {
                    this.logoFile = null;
                    this.logoPreviewUrl = null;
                    this.removeLogoFlag = true;
                },

                removeFavicon() {
                    this.faviconFile = null;
                    this.faviconPreviewUrl = null;
                    this.removeFaviconFlag = true;
                },

                async saveCustomDomain() {
                    if (this.domainSubmitting) return;
                    this.domainSubmitting = true;
                    this.errors = {};

                    try {
                        const res = await fetch("{{ route('tenant.domain.update') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                custom_domain: this.customDomainInput
                            })
                        });

                        const data = await res.json();
                        this.domainSubmitting = false;

                        if (res.ok && data.success) {
                            if (window.showToast) {
                                window.showToast('success', data.message);
                            }
                            this.customDomainInput = data.custom_domain || '';
                            setTimeout(() => window.location.reload(), 800);
                        } else {
                            this.errors = data.errors || (res.status === 422 ? { custom_domain: true } : {});
                            const err = data.message || this.domainSaveErrorText;
                            if (window.showToast) {
                                window.showToast('error', err);
                            }
                        }
                    } catch (err) {
                        this.domainSubmitting = false;
                        if (window.showToast) {
                            window.showToast('error', this.serverConnectionErrorText);
                        }
                    }
                },

                disconnectCustomDomain() {
                    this.disconnectOpen = true;
                },

                async confirmDisconnect() {
                    this.disconnectOpen = false;
                    this.customDomainInput = '';
                    await this.saveCustomDomain();
                },

                async saveBranding() {
                    if (this.brandingSubmitting) return;
                    this.brandingSubmitting = true;
                    this.errors = {};

                    try {
                        const formData = new FormData();
                        formData.append('brand_title', this.brandTitle || '');
                        formData.append('brand_primary_color', this.brandPrimaryColor || '#4f46e5');
                        formData.append('brand_footer_text', this.brandFooterText || '');
                        formData.append('support_phone', this.supportPhone || '');
                        formData.append('support_email', this.supportEmail || '');

                        if (this.removeLogoFlag) {
                            formData.append('remove_brand_logo', '1');
                        } else if (this.logoFile) {
                            formData.append('brand_logo', this.logoFile);
                        }

                        if (this.removeFaviconFlag) {
                            formData.append('remove_brand_favicon', '1');
                        } else if (this.faviconFile) {
                            formData.append('brand_favicon', this.faviconFile);
                        }

                        const res = await fetch("{{ route('tenant.branding.update') }}", {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: formData
                        });

                        const data = await res.json();
                        this.brandingSubmitting = false;

                        if (res.ok && data.success) {
                            if (window.showToast) {
                                window.showToast('success', data.message);
                            }
                            if (data.brand_logo_url) {
                                this.logoPreviewUrl = data.brand_logo_url;
                            }
                            if (data.brand_favicon_url) {
                                this.faviconPreviewUrl = data.brand_favicon_url;
                            }
                            setTimeout(() => window.location.reload(), 800);
                        } else {
                            this.errors = data.errors || {};
                            const err = data.message || this.brandingSaveErrorText;
                            if (window.showToast) {
                                window.showToast('error', err);
                            }
                        }
                    } catch (err) {
                        this.brandingSubmitting = false;
                        if (window.showToast) {
                            window.showToast('error', this.serverConnectionErrorText);
                        }
                    }
                }
            };
        }
    </script>
@endif

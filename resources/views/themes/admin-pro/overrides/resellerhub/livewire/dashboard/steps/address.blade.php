    @php
        $displayHost = request()->getHost() ?: 'crm-laravel.test';
    @endphp
    {{-- x-data stays on a plain div: Blade does not compile @entangle inside component-tag attributes --}}
    <div x-data="{
             slug: @entangle('subdomainInput'),
             domainKind: @entangle('domainType'),
             get cleanSlug() {
                 return (this.slug || '').toString().toLowerCase().trim();
             },
             // same rule as saveDomain()
             get slugState() {
                 return !this.cleanSlug ? 'empty' : (/^[a-z0-9-]{3,50}$/.test(this.cleanSlug) ? 'valid' : 'invalid');
             }
         }" wire:key="tour-domain-window">
        {{-- data-no-double-submit: Livewire disables the button itself while saving --}}
        <form wire:submit="saveDomain" class="flex flex-col gap-5 sm:gap-6 m-0" data-form-errors data-no-double-submit>
            @include('resellerhub::livewire.dashboard.steps.header', ['submit' => 'saveDomain', 'invalid' => "domainKind !== 'custom_domain' && slugState === 'invalid'",
                'state' => '[domainKind, cleanSlug, $wire.customDomainInput]',
                'filled' => "domainKind === 'custom_domain' ? (\$wire.customDomainInput || '').trim() : cleanSlug"])
            <div class="space-y-5">
                @if (!empty($allowCustomDomains))
                    <div class="hidden sm:block w-fit max-w-full pb-3" wire:ignore>
                        <x-ui.segmented-button model="domainKind" :value="$domainType"
                                               :options="['subdomain' => 'نشانی اختصاصی ابری (پیش‌فرض)', 'custom_domain' => 'دامنه اختصاصی (Custom Domain)']"/>
                    </div>
                    <div class="sm:hidden" wire:ignore>
                        <x-ui.field-label>نوع دامنه:</x-ui.field-label>
                        <x-ui.select size="lg" x-model="domainKind" :value="$domainType" :searchable="false" :clearable="false"
                                     :options="['subdomain' => 'نشانی اختصاصی ابری (پیش‌فرض)', 'custom_domain' => 'دامنه اختصاصی (Custom Domain)']"/>
                    </div>
                @endif

                    <div class="grid grid-cols-1 items-start gap-x-6 gap-y-4" wire:key="tour-domain-subdomain" x-show="{{ empty($allowCustomDomains) ? 'true' : "domainKind !== 'custom_domain'" }}">
                        <div class="w-full sm:w-3/4 lg:w-1/2">
                            <x-ui.field-label for="tour-subdomain" :required="true" tip-title="نام و شناسه اختصاصی سامانه"
                                              tip="فقط حروف انگلیسی، عدد و خط تیره (-)">نام و شناسه اختصاصی سامانه:</x-ui.field-label>
                            <div @error('subdomainInput') data-invalid @enderror data-required>
                            <div dir="ltr"
                                 class="flex items-center h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-500 overflow-hidden transition">
                                <span class="inline-flex items-center h-full max-w-1/2 px-3.5 bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 text-xs font-bold border-r border-gray-200 dark:border-gray-700 select-none">
                                    <span class="truncate" title="{{ $displayHost }}/">{{ $displayHost }}/</span>
                                </span>
                                <input type="text" id="tour-subdomain" x-model="slug" placeholder="my-company"
                                       class="flex-1 min-w-0 h-full px-3.5 bg-transparent text-gray-900 dark:text-white text-xs font-bold outline-none text-left placeholder:text-[11px] placeholder:font-normal placeholder:text-gray-400 border-0 focus:ring-0"/>
                            </div>
                            @error('subdomainInput')
                            <p class="tour-error text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p>
                            @enderror
                            </div>
                        </div>

                        {{-- Live preview of the address --}}
                        <div class="w-full lg:w-2/3 min-w-0 rounded-xl p-4 bg-gray-50 dark:bg-gray-900/40 flex flex-col gap-2.5">
                            {{-- phones: the state goes under the address, on the left --}}
                            <div class="contents sm:flex sm:flex-wrap sm:items-center sm:justify-between sm:gap-2">
                                <span class="text-xs font-bold text-gray-800 dark:text-gray-200">پیش‌نمایش زنده نشانی سامانه شما</span>
                                <span class="max-sm:order-last max-sm:self-end text-[11px] font-bold text-gray-500 dark:text-gray-400" :class="{ 'text-emerald-600! dark:text-emerald-400!': slugState === 'valid', 'text-rose-600! dark:text-rose-400!': slugState === 'invalid' }"
                                      x-text="{ valid: 'نشانی معتبر', invalid: 'نشانی نامعتبر', empty: 'در انتظار ورود نام' }[slugState]"></span>
                            </div>
                            <p dir="ltr" class="px-3 py-2.5 bg-white dark:bg-gray-900 rounded-xl border border-gray-100 dark:border-gray-700/60 text-xs leading-relaxed whitespace-nowrap overflow-x-auto scrollbar-thin text-left text-gray-400 dark:text-gray-500">https://<span class="text-gray-700 dark:text-gray-200 font-semibold">{{ $displayHost }}/</span><span class="font-black text-gray-900 dark:text-white" x-text="cleanSlug || 'my-company'"></span>/user/dashboard</p>
                        </div>
                    </div>
                @if (!empty($allowCustomDomains))
                    <div class="grid grid-cols-1 items-start gap-x-6 gap-y-4" wire:key="tour-domain-custom" x-show="domainKind === 'custom_domain'" x-cloak>
                        <div class="w-full sm:w-3/4 lg:w-1/2" @error('customDomainInput') data-invalid @enderror data-required>
                            <x-ui.field-label for="tour-custom-domain" :required="true">آدرس دامنه مستقل شما (بدون http/https):</x-ui.field-label>
                            <x-ui.input id="tour-custom-domain" :ltr="true" wire:model="customDomainInput" placeholder="crm.yourbrand.ir"/>
                            @error('customDomainInput')
                            <p class="tour-error text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="w-full lg:w-2/3 min-w-0 rounded-xl p-4 bg-gray-50 dark:bg-gray-900/40 text-[11px] leading-5 sm:text-xs sm:leading-6 text-gray-600 dark:text-gray-300">
                            <p class="font-bold text-gray-800 dark:text-gray-200 mb-1">راهنمای اتصال DNS دامنه اختصاصی</p>
                            <p>برای فعال‌سازی دامنه، در پنل مدیریت DNS دامنه خود یک رکورد از نوع <span class="font-bold">CNAME</span> به سمت مقدار زیر تنظیم کنید:</p>
                            <div dir="ltr" class="mt-2 flex flex-wrap items-center justify-between gap-2 p-2.5 bg-white dark:bg-gray-900 rounded-xl border border-gray-100 dark:border-gray-700/60 text-xs text-gray-800 dark:text-gray-200">
                                <span class="break-all font-bold">{{ $cnameTarget }}</span>
                                <span class="text-gray-400 dark:text-gray-500">CNAME</span>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </form>
    </div>

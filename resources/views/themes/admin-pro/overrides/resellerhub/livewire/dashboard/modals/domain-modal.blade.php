    @php
        // once the step is done the window shows the saved address
        $savedSlug = collect($cards)->contains(fn ($c) => $c['step']->slug === 'configure_domain' && $c['done']) ? (string) $tenant->subdomain : '';
        $displayHost = request()->getHost() ?: 'crm-laravel.test';
        $domainInput = 'w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 px-3.5 text-xs text-gray-900 dark:text-white placeholder:text-[11px] placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition h-11';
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
         }" x-init="slug = slug || @js($savedSlug)" wire:key="tour-domain-window">
    <x-ui.modal show="$wire.showDomainModal" close="$wire.showDomainModal = false" max-width="max-w-xl"
                role="dialog" aria-modal="true" aria-labelledby="domain-step-modal-title">
        <x-ui.modal-header id="domain-step-modal-title" title="تنظیم دامین دلخواه سامانه" icon-tone="sky" close="$wire.showDomainModal = false">
            <x-slot:icon>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
            </x-slot:icon>
        </x-ui.modal-header>

        {{-- data-no-double-submit: Livewire disables the button itself while saving --}}
        <form wire:submit="saveDomain" class="space-y-4 m-0" data-form-errors data-no-double-submit>
            <div class="space-y-5">
                @if (!empty($allowCustomDomains))
                    <div class="hidden sm:block" wire:ignore>
                        <x-ui.segmented-button model="domainKind" :value="$domainType" :full-width="true"
                                               :options="['subdomain' => 'نشانی اختصاصی ابری (پیش‌فرض)', 'custom_domain' => 'دامنه اختصاصی (Custom Domain)']"/>
                    </div>
                    <div class="sm:hidden" wire:ignore>
                        <x-ui.field-label>نوع دامنه:</x-ui.field-label>
                        <x-ui.select size="lg" x-model="domainKind" :value="$domainType" :searchable="false" :clearable="false"
                                     :options="['subdomain' => 'نشانی اختصاصی ابری (پیش‌فرض)', 'custom_domain' => 'دامنه اختصاصی (Custom Domain)']"/>
                    </div>
                @endif

                    <div class="space-y-4" wire:key="tour-domain-subdomain" x-show="{{ empty($allowCustomDomains) ? 'true' : "domainKind !== 'custom_domain'" }}">
                        <div>
                            <x-ui.field-label for="tour-subdomain" tip-title="نام و شناسه اختصاصی سامانه"
                                              tip="فقط حروف انگلیسی، عدد و خط تیره (-)">نام و شناسه اختصاصی سامانه:</x-ui.field-label>
                            <div dir="ltr"
                                 class="flex items-center h-11 rounded-xl border bg-gray-50 dark:bg-gray-900/50 focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-500 overflow-hidden transition @error('subdomainInput') border-rose-400 dark:border-rose-500 @else border-gray-200 dark:border-gray-700 @enderror">
                                <span class="inline-flex items-center h-full max-w-1/2 px-3.5 bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 text-xs font-bold border-r border-gray-200 dark:border-gray-700 select-none">
                                    <span class="truncate" title="{{ $displayHost }}/">{{ $displayHost }}/</span>
                                </span>
                                <input type="text" id="tour-subdomain" x-model="slug" placeholder="my-company" @error('subdomainInput') data-invalid @enderror
                                       class="flex-1 min-w-0 h-full px-3.5 bg-transparent text-gray-900 dark:text-white text-xs font-bold outline-none text-left placeholder:text-[11px] placeholder:font-normal placeholder:text-gray-400 border-0 focus:ring-0"/>
                            </div>
                            @error('subdomainInput')
                            <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Live preview of the address --}}
                        <div class="rounded-xl p-4 bg-indigo-50/60 dark:bg-indigo-950/20 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold text-gray-800 dark:text-gray-200">پیش‌نمایش زنده نشانی سامانه شما</span>
                                <span class="ms-auto">
                                    <x-ui.badge variant="success" x-show="slugState === 'valid'">نشانی معتبر</x-ui.badge>
                                    <x-ui.badge variant="danger" x-show="slugState === 'invalid'" x-cloak>نشانی نامعتبر</x-ui.badge>
                                    <x-ui.badge variant="secondary" x-show="slugState === 'empty'">در انتظار ورود نام</x-ui.badge>
                                </span>
                            </div>
                            <p dir="ltr" class="px-3 py-2.5 bg-white dark:bg-gray-900 rounded-xl border border-gray-100 dark:border-gray-700/60 text-xs leading-relaxed break-all text-left text-gray-400 dark:text-gray-500">https://<span class="text-gray-700 dark:text-gray-200 font-semibold">{{ $displayHost }}/</span><span class="font-black text-indigo-600 dark:text-indigo-400" x-text="cleanSlug || 'my-company'"></span>/user/dashboard</p>
                        </div>
                    </div>
                @if (!empty($allowCustomDomains))
                    <div class="space-y-4" wire:key="tour-domain-custom" x-show="domainKind === 'custom_domain'" x-cloak>
                        <div @error('customDomainInput') data-invalid @enderror>
                            <x-ui.field-label for="tour-custom-domain">آدرس دامنه مستقل شما (بدون http/https):</x-ui.field-label>
                            <input type="text" id="tour-custom-domain" wire:model="customDomainInput" placeholder="crm.yourbrand.ir" dir="ltr"
                                   class="{{ $domainInput }} text-left @error('customDomainInput') border-rose-400! dark:border-rose-500! @enderror"/>
                            @error('customDomainInput')
                            <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- icon beside the title only, the rest full width --}}
                        <x-ui.alert variant="warning" title="راهنمای اتصال DNS دامنه اختصاصی" class="block! [&>svg]:float-right [&>svg]:ml-2 [&>div>div]:clear-both [&>div>div]:pt-1">
                            <p>برای فعال‌سازی دامنه، در پنل مدیریت DNS دامنه خود یک رکورد از نوع <span class="font-bold">CNAME</span> به سمت مقدار زیر تنظیم کنید:</p>
                            <div dir="ltr" class="mt-2 flex flex-wrap items-center justify-between gap-2 p-2.5 bg-white dark:bg-gray-900 rounded-xl border border-gray-100 dark:border-gray-700/60 text-xs text-gray-800 dark:text-gray-200">
                                <span class="break-all font-bold">{{ $cnameTarget }}</span>
                                <span class="text-gray-400 dark:text-gray-500">CNAME</span>
                            </div>
                        </x-ui.alert>
                    </div>
                @endif
            </div>

            {{-- Modal Footer --}}
            <div class="pt-4 flex justify-end border-t border-gray-100 dark:border-gray-700/60">
                <button
                    type="submit"
                    class="w-full sm:w-auto h-11 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-2"
                >
                    <span>ذخیره و تایید دامین</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M5 13l4 4L19 7"/>
                    </svg>
                </button>
            </div>
        </form>
    </x-ui.modal>
    </div>

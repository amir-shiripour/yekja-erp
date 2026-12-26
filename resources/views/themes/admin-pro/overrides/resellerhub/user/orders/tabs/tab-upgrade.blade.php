@php
    use Modules\ResellerHub\App\Helpers\ResellerHelper;

    $tab2Modules = $order->modules_snapshot ?? [];
    // Fallback: derive the snapshot from the tenant's provisioned modules.
    if (empty($tab2Modules) && $tenant && $tenant->relationLoaded('modules') && $tenant->modules->isNotEmpty()) {
        $tab2Modules = $tenant->modules->map(fn($m) => ['title' => null, 'slug' => $m->module_slug ?? $m->slug, 'type' => 'ماژول'])->toArray();
    }
    $resolveModuleLabel = static function ($item): string {
        $slug = is_array($item) ? (string)($item['slug'] ?? $item['key'] ?? '') : '';
        $stored = is_array($item) ? (string)($item['title'] ?? '') : (string)$item;
        $resolved = $slug !== '' ? ResellerHelper::getModuleTitle($slug) : '';
        foreach ([$resolved, $stored] as $candidate) {
            if ($candidate !== '' && preg_match('/\p{Arabic}/u', $candidate) === 1) {
                return $candidate;
            }
        }
        return $resolved ?: ($stored ?: 'ماژول');
    };
    $tab2Modules = collect($tab2Modules)->map(static function ($item) use ($resolveModuleLabel) {
        $type = is_array($item) ? ($item['type'] ?? 'module') : 'module';
        return ['title' => $resolveModuleLabel($item), 'subtitle' => $type === 'feature' ? 'قابلیت فعال در اشتراک' : 'ماژول فعال در اشتراک'];
    })->values()->all();

    $upCalcModes = [
        'prorated' => ['تسهیم به نسبت', 'محاسبه دقیق بر پایه تعداد روزهای باقیمانده تا پایان اعتبار'],
        'full' => ['مابه‌التفاوت کامل دوره', 'کسر کامل مبلغ پکیج قبلی از پکیج جدید برای کل دوره'],
        'custom' => ['مبلغ توافقی / دلخواه', 'تعیین مستقیم مبلغ فاکتور ارتقا توسط خود شما'],
    ];
    $upTile = 'rounded-xl bg-gray-50 dark:bg-gray-900/40 p-3.5 min-w-0';
    $upTileLabel = 'block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1';
@endphp
<div role="tabpanel" id="tabpanel-package_upgrade" x-show="activeTab === 'package_upgrade'" x-cloak class="space-y-6 sm:space-y-8">

    {{-- Current package & modules --}}
    <x-ui.card title="پکیج و ماژول‌های فعال کنونی سفارش" body-class="p-4 sm:p-6 space-y-5">
        <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['box'] }}"/></svg></x-slot:icon>
        <x-slot:actions>
            <div class="ms-auto flex flex-wrap items-center justify-end gap-1.5">
                <x-ui.badge variant="indigo">{{ $cyclePhrase }}</x-ui.badge>
                <x-ui.badge :variant="$remainingDaysCount > 0 ? 'emerald' : 'rose'">{{ $remainingDaysCount > 0 ? ($faNum($remainingDaysCount) . ' روز مانده') : 'منقضی شده' }}</x-ui.badge>
            </div>
        </x-slot:actions>

            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="{{ $upTile }}">
                    <dt class="{{ $upTileLabel }}">عنوان پکیج فعال</dt>
                    <dd class="font-black text-sm sm:text-base text-gray-900 dark:text-white break-words">{{ $package?->name ?? 'پکیج سفارشی (اختصاصی)' }}</dd>
                </div>
                <div class="{{ $upTile }}">
                    <dt class="{{ $upTileLabel }}">هزینه اشتراک سفارش</dt>
                    <dd><x-ui.money class="font-black text-sm sm:text-base text-gray-900 dark:text-white" :amount="$order->total_amount" :currency="$currencyLabel" /></dd>
                </div>
                <div class="{{ $upTile }}">
                    <dt class="{{ $upTileLabel }} flex items-start justify-between gap-2">
                        <span class="shrink-0 whitespace-nowrap">سامانه متصل (CRM)</span>
                        @if($tenant)
                            <span class="font-normal text-gray-400 truncate min-w-0" dir="ltr" title="{{ $tenant->subdomain }}">{{ $tenant->subdomain }}.*</span>
                        @endif
                    </dt>
                    @if($tenant)
                        <dd class="font-black text-sm text-indigo-600 dark:text-indigo-400 truncate" title="{{ $tenant->name }}">
                            <a href="{{ route('reseller.tenants.show', $tenant->id) }}" class="hover:underline">{{ $tenant->name }}</a>
                        </dd>
                    @else
                        <dd class="text-xs text-gray-400">سامانه‌ای متصل نشده است</dd>
                    @endif
                </div>
            </dl>

            <div class="pt-5 border-t border-gray-100 dark:border-gray-700/50 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-xs sm:text-sm font-black text-gray-700 dark:text-gray-300 flex items-center gap-2 min-w-0">
                        <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['check'] }}"/></svg>
                        <span>ماژول‌ها و دسترسی‌های فعال این پکیج و سفارش</span>
                    </h3>
                    <x-ui.badge variant="emerald" class="shrink-0 ms-auto">{{ $faNum(count($tab2Modules)) }} ماژول فعال</x-ui.badge>
                </div>
                @if(!empty($tab2Modules))
                    <x-ui.show-more :count="count($tab2Modules)" button-class="sm:col-span-2 xl:col-span-3" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-2.5">
                        @foreach($tab2Modules as $item)
                            <div class="min-w-0" @if($loop->index >= 6) x-show="more" x-collapse x-cloak @endif>
                                <div class="h-full rounded-xl bg-gray-50 dark:bg-gray-900/40 p-3 flex items-center gap-2.5 min-w-0">
                                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['check'] }}"/></svg>
                                <div class="min-w-0">
                                    <span class="text-xs font-black text-gray-900 dark:text-white block break-words mb-1">{{ $item['title'] }}</span>
                                    <span class="text-[11px] text-gray-400 block truncate">{{ $item['subtitle'] }}</span>
                                </div>
                            </div>
                            </div>
                        @endforeach
                    </x-ui.show-more>
                @else
                    <p class="rounded-xl border border-dashed border-gray-200 dark:border-gray-700 p-5 text-center text-xs text-gray-400">اطلاعات ماژول‌های فعال برای این سفارش ذخیره نشده است.</p>
                @endif
            </div>
    </x-ui.card>

    {{-- Online upgrade: hidden when no package can be picked (all cheaper / only the current one / none) --}}
    <x-ui.card title="ارتقای آنلاین پکیج" body-class="flex-1" x-show="packagesData.some(p => canSelectPackage(p))" x-cloak
               x-data="{ pkgLimit: 6, priceMissing: false, get sortedPackages() { return [...this.packagesData].sort((a, b) => this.canSelectPackage(b) - this.canSelectPackage(a)) } }"
               x-effect="if (upgradeCalcMode !== 'custom' || !upgradeIssueInvoice || finalUpgradeAmount > 0) priceMissing = false">
        <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['up'] }}"/></svg></x-slot:icon>

        {{-- an empty agreed price would make the server fall back to another calculation, so stop it here; upgradeSubmitting guards double submits --}}
        <form method="POST" action="{{ route('reseller.orders.upgrade-package', $order->id) }}" data-no-double-submit
              @submit="if (upgradeCalcMode === 'custom' && upgradeIssueInvoice && !(finalUpgradeAmount > 0)) { $event.preventDefault(); priceMissing = true; window.showToast?.('error', 'لطفا موارد مشخص‌شده را تکمیل نمایید'); $refs.customPrice.scrollIntoView({ behavior: 'smooth', block: 'center' }); $refs.customPrice.focus({ preventScroll: true }) } else { upgradeSubmitting = true }"
              class="p-4 sm:p-6">
            @csrf
            <input type="hidden" name="new_package_id" :value="selectedUpgradePackageId">
            <input type="hidden" name="calculation_mode" :value="upgradeCalcMode">
            <input type="hidden" name="custom_price" :value="upgradeCalcMode === 'custom' ? customUpgradePrice.replace(/\D/g, '') : ''">
            <input type="hidden" name="issue_invoice" :value="upgradeIssueInvoice ? '1' : '0'">

            {{-- 1. Target package --}}
            <div class="space-y-3">
                <div class="flex items-center gap-1.5">
                    <span class="block text-xs font-bold text-gray-700 dark:text-gray-300">پکیج مقصد برای ارتقا را انتخاب کنید</span>
                    <x-ui.info-tip title="پکیج مقصد" :text="'قیمت‌ها بر اساس ' . $cyclePhrase . ' نمایش داده شده‌اند'"/>
                </div>
                {{-- packages that can be picked come first; 6 at a time --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                    <template x-for="pkg in sortedPackages.slice(0, pkgLimit)" :key="pkg.id">
                        <button type="button" @click="canSelectPackage(pkg) && selectUpgradePackage(pkg.id)" :disabled="!canSelectPackage(pkg)"
                                class="p-4 rounded-xl border transition-all text-start flex flex-col justify-between gap-3 min-w-0"
                                :class="!canSelectPackage(pkg) ? 'opacity-60 cursor-not-allowed bg-gray-50 dark:bg-gray-900/40 border-gray-200 dark:border-gray-700' : (selectedUpgradePackageId == pkg.id ? 'border-indigo-500 bg-indigo-50/50 dark:bg-indigo-950/20 ring-2 ring-indigo-500/20 cursor-pointer' : 'border-gray-200 dark:border-gray-700 hover:border-indigo-300 dark:hover:border-indigo-700 bg-white dark:bg-gray-800 cursor-pointer')">
                            <span class="block w-full">
                                <span class="flex items-start justify-between gap-2">
                                    <span class="font-black text-sm text-gray-900 dark:text-white break-words min-w-0" x-text="pkg.name"></span>
                                    <x-ui.badge x-show="pkg.id == currentPackageId" variant="neutral" class="shrink-0 text-[10px]!">پکیج فعلی</x-ui.badge>
                                    <x-ui.badge x-show="pkg.id != currentPackageId && isPackageCheaper(pkg)" variant="rose" class="shrink-0 text-[10px]!">تعرفه کمتر</x-ui.badge>
                                    <x-ui.badge x-show="pkg.id != currentPackageId && !isPackageCheaper(pkg) && selectedUpgradePackageId == pkg.id" variant="indigo" class="shrink-0 text-[10px]!">انتخاب شده</x-ui.badge>
                                </span>
                                <span class="block mt-1.5 text-xs text-gray-500 dark:text-gray-400 line-clamp-2" x-text="pkg.description || 'پکیج استاندارد سامانه '"></span>
                            </span>
                            <span class="pt-2.5 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-2 w-full text-xs">
                                <span class="text-gray-500 dark:text-gray-400 font-bold" x-text="toFa(pkg.modules_count) + ' ماژول پیش‌ فرض'"></span>
                                <x-ui.money class="font-black text-gray-900 dark:text-white" expr="pkg.price_for_order_cycle" :currency="$currencyLabel" />
                            </span>
                        </button>
                    </template>
                </div>
                <div x-show="packagesData.length > pkgLimit" class="flex justify-center">
                    <x-ui.link-button tone="gray" :arrow="false" x-on:click="pkgLimit += 12"><span x-text="'نمایش بیشتر (' + toFa(packagesData.length - pkgLimit) + ')'"></span></x-ui.link-button>
                </div>
            </div>

            {{-- 2–4 appear after a package is picked --}}
            <div x-show="selectedUpgradePackageId" x-collapse x-cloak>
                <div class="space-y-6 pt-6">
                    {{-- 2. Calculation mode --}}
                    <div class="space-y-3 pt-5 border-t border-gray-100 dark:border-gray-700/50">
                        <span class="block text-xs font-bold text-gray-700 dark:text-gray-300">شیوه محاسبه مابه‌التفاوت</span>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                            @foreach($upCalcModes as $mode => [$modeTitle, $modeTip])
                                {{-- admin-pro radio card; the info-tip sits right after the title so its tooltip stays inside the card --}}
                                <div @click="upgradeCalcMode = '{{ $mode }}'" class="flex items-center gap-1.5 p-3.5 rounded-xl border text-xs transition-colors cursor-pointer"
                                     :class="upgradeCalcMode === '{{ $mode }}' ? 'border-indigo-500 bg-indigo-50/50 dark:bg-indigo-950/20 text-indigo-900 dark:text-indigo-200' : 'border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/40'">
                                    <label class="min-w-0 flex items-center gap-2.5 cursor-pointer">
                                        <input type="radio" value="{{ $mode }}" x-model="upgradeCalcMode" class="peer sr-only">
                                        <span class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0 transition-colors peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500/40"
                                              :class="upgradeCalcMode === '{{ $mode }}' ? 'border-indigo-600 bg-indigo-600' : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900'">
                                            <span class="w-1.5 h-1.5 rounded-full bg-white" x-show="upgradeCalcMode === '{{ $mode }}'"></span>
                                        </span>
                                        <span class="font-bold">{{ $modeTitle }}</span>
                                    </label>
                                    <x-ui.info-tip :title="$modeTitle" :text="$modeTip" class="shrink-0 [&_[role=tooltip]]:max-w-44"/>
                                </div>
                            @endforeach
                        </div>
                        <div x-show="upgradeCalcMode === 'custom'" x-collapse>
                            <div class="pt-1 sm:w-80">
                                <x-ui.field-label for="tab-upgrade-custom-price">مبلغ مورد نظر مابه‌التفاوت</x-ui.field-label>
                                <div class="relative">
                                    <input id="tab-upgrade-custom-price" type="text" inputmode="numeric" x-ref="customPrice" :aria-invalid="priceMissing.toString()" :class="priceMissing && 'border-rose-400! dark:border-rose-500!'" x-model="customUpgradePrice" @input="formatCustomPrice($event)" placeholder="مثال: ۵۰۰,۰۰۰" dir="ltr"
                                           class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900/50 px-4 py-2.5 pl-14 text-sm font-bold text-left text-gray-900 dark:text-white placeholder:text-xs placeholder-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15">
                                    <span class="absolute inset-y-0 left-4 flex items-center pointer-events-none text-gray-400 text-[11px] font-bold">{{ $currencyLabel }}</span>
                                </div>
                                <p x-show="priceMissing" x-cloak role="alert" class="mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">مبلغ مابه‌التفاوت را وارد کنید.</p>
                            </div>
                        </div>
                    </div>

                    {{-- 3. Live breakdown --}}
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="block text-xs font-bold text-gray-700 dark:text-gray-300">محاسبه زنده مابه‌التفاوت ارتقای پکیج</span>
                            <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400" x-text="'ارتقا به «' + (selectedNewPackage ? selectedNewPackage.name : '') + '»'"></span>
                        </div>
                        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 text-xs">
                            <div class="{{ $upTile }}">
                                <dt class="{{ $upTileLabel }}">قیمت دوره پکیج جدید</dt>
                                <dd><x-ui.money class="whitespace-normal! font-black text-sm text-gray-900 dark:text-white [overflow-wrap:anywhere]" expr="newPackagePrice" :currency="$currencyLabel" /></dd>
                            </div>
                            <div class="{{ $upTile }}">
                                <dt class="{{ $upTileLabel }}">کسر بابت ارزش پکیج فعلی</dt>
                                <dd><x-ui.money class="whitespace-normal! font-black text-sm text-gray-900 dark:text-white [overflow-wrap:anywhere]" expr="oldPackagePrice" :currency="$currencyLabel" /></dd>
                            </div>
                            <div class="{{ $upTile }}">
                                <dt class="{{ $upTileLabel }}">روزهای باقیمانده اعتبار</dt>
                                <dd class="font-black text-sm text-indigo-600 dark:text-indigo-400 tabular-nums" x-text="toFa(remainingDaysCount) + ' از ' + toFa(totalCycleDaysCount) + ' روز'"></dd>
                            </div>
                            <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-950/25 border border-emerald-100 dark:border-emerald-900/40 p-3.5 min-w-0">
                                <dt class="block text-[11px] font-bold text-emerald-700 dark:text-emerald-300 mb-1" x-text="upgradeIssueInvoice ? 'مبلغ نهایی فاکتور ارتقا' : 'مابه‌التفاوت محاسبه‌شده'"></dt>
                                <dd><x-ui.money class="whitespace-normal! font-black text-base text-emerald-700 dark:text-emerald-300 [overflow-wrap:anywhere]" expr="finalUpgradeAmount" :currency="$currencyLabel" /></dd>
                            </div>
                        </dl>
                        <div x-show="newModulesAdded.length > 0" class="p-3.5 rounded-xl bg-emerald-50/50 dark:bg-emerald-950/15 border border-emerald-100 dark:border-emerald-900/40 flex items-start gap-2.5 text-xs text-emerald-800 dark:text-emerald-300">
                            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['plus'] }}"/></svg>
                            <span class="min-w-0 max-sm:text-[11px] max-sm:leading-6">ماژول‌های جدیدی که به سامانه اضافه خواهند شد: <strong class="font-black max-sm:block max-sm:mt-2" x-text="newModulesAdded.join('، ')"></strong></span>
                        </div>
                    </div>

                    {{-- 4. Invoice toggle, notes, submit --}}
                    <div class="space-y-4">
                        <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="text-xs font-black text-gray-800 dark:text-gray-200">صدور فاکتور برای ارتقای پکیج</span>
                                <x-ui.info-tip title="صدور فاکتور برای ارتقای پکیج" text="در صورت غیرفعال بودن، ارتقای پکیج مستقیماً روی سفارش و سامانه اعمال شده و هیچ فاکتوری صادر نمی‌شود."/>
                            </div>
                            <x-ui.toggle color="emerald" size="sm" x-model="upgradeIssueInvoice" aria-label="صدور فاکتور برای ارتقای پکیج" class="ms-auto"/>
                        </div>

                        <div>
                            <label for="tab-upgrade-notes" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2" x-text="upgradeIssueInvoice ? 'یادداشت برای فاکتور ارتقا (اختیاری)' : 'یادداشت ارتقای پکیج (اختیاری)'"></label>
                            <input id="tab-upgrade-notes" type="text" name="notes" x-model="upgradeNotes" placeholder="توضیحات تکمیلی پیرامون ارتقا..."
                                   class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900/50 px-4 py-2.5 text-sm text-gray-900 dark:text-white placeholder:text-xs placeholder-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15">
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-4 border-t border-gray-100 dark:border-gray-700/50">
                            <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed"
                               x-text="upgradeIssueInvoice ? 'با کلیک بر روی دکمه زیر، فاکتور ارتقای پکیج به صورت خودکار صادر شده و در وضعیت «در انتظار پرداخت» قرار خواهد گرفت.' : 'ارتقا بدون صدور فاکتور مالی انجام شده و پکیج جدید مستقیماً روی سفارش و سامانه مشتری اعمال خواهد شد.'"></p>
                            <button type="submit" :disabled="!selectedUpgradePackageId || !canSelectPackage(selectedNewPackage) || upgradeSubmitting"
                                    class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white font-bold text-xs shadow-xs transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed shrink-0">
                                <svg x-show="upgradeSubmitting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                <span x-text="upgradeIssueInvoice ? 'ارتقای پکیج و صدور فاکتور مابه‌التفاوت' : 'تایید و اعمال مستقیم ارتقای پکیج'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </x-ui.card>
</div>

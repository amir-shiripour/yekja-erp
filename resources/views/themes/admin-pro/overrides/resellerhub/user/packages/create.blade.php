@php
    use Carbon\Carbon;
    use Modules\ResellerHub\App\Enums\PackageColor;
    use Modules\ResellerHub\App\Enums\PackageDiscountType;
    use Modules\ResellerHub\App\Enums\PackageIcon;
    use Modules\ResellerHub\App\Enums\PackagePriceType;
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    use Modules\ResellerHub\App\Models\ResellerSetting;
    use Morilog\Jalali\Jalalian;

    $defaultColor = PackageColor::INDIGO->hex();
    $defaultIcon = PackageIcon::TOOTH->value;
    $defaultPriceType = PackagePriceType::SUBSCRIPTION->value;
    $defaultDiscountType = PackageDiscountType::AMOUNT->value;
@endphp

@extends('layouts.user')

@section('title', 'ساخت پکیج جدید ماژول‌ها')

@php
    $defaultSelectedModules = $availableModules->where('is_allowed', true)->pluck('slug')->values()->toArray();
    $defaultSelectedFeatures = [];
    foreach ($catalog as $catMod) {
        if ($catMod['is_allowed'] && !empty($catMod['features'])) {
            foreach ($catMod['features'] as $f) {
                if (($f['type'] ?? 'feature') === 'feature') {
                    $defaultSelectedFeatures[] = $f['key'];
                }
            }
        }
    }

    $defaultActivePeriods = [];
    $oldActivePeriodsValue = old('active_periods', $defaultActivePeriods);

    $resellerId = $reseller->id ?? (auth()->user()?->reseller?->id ?? 0);
    $currency = $currency ?? ResellerSetting::getCurrencyForReseller($resellerId);
    $currencyLabel = $currencyLabel ?? ResellerSetting::getCurrencyLabelForReseller($resellerId);

    $formattedPeriodDiscounts = [];
    $rawDiscounts = old('period_discounts', []);
    if (is_array($rawDiscounts)) {
        foreach ($rawDiscounts as $m => $cfg) {
            if (!is_array($cfg)) continue;
            $startsJalali = '';
            if (!empty($cfg['discount_starts_at'])) {
                try {
                    $startsJalali = Jalalian::fromCarbon(Carbon::parse($cfg['discount_starts_at']))->format('Y/m/d');
                } catch (Throwable $e) {
                    $startsJalali = (string)$cfg['discount_starts_at'];
                }
            }
            $expiresJalali = '';
            if (!empty($cfg['discount_expires_at'])) {
                try {
                    $expiresJalali = Jalalian::fromCarbon(Carbon::parse($cfg['discount_expires_at']))->format('Y/m/d');
                } catch (Throwable $e) {
                    $expiresJalali = (string)$cfg['discount_expires_at'];
                }
            }
            $hasCustom = !empty($cfg['has_custom']) || ((float)($cfg['discount_value'] ?? 0) > 0);
            $formattedPeriodDiscounts[(string)$m] = [
                'has_custom' => (bool)$hasCustom,
                'discount_value' => (float)($cfg['discount_value'] ?? 0),
                'discount_type' => $cfg['discount_type'] ?? $defaultDiscountType,
                'discount_starts_at' => $startsJalali,
                'discount_expires_at' => $expiresJalali,
            ];
        }
    }

    $initialStep = 1;
    if ($errors->hasAny(['modules', 'modules.*', 'features', 'features.*'])) {
        $initialStep = 2;
    } elseif ($errors->hasAny(['period_prices', 'period_prices.*', 'period_discounts', 'period_discounts.*', 'one_time_price', 'price_type', 'setup_fee', 'discount_value'])) {
        $initialStep = 3;
    }
@endphp

@section('content')
    @include('resellerhub::user.packages.partials.icons-script')
    @include('partials.jalali-date-picker')

    @include('resellerhub::user.packages.partials.create.script')

    <div x-data="packageCreateManager(window.packageCreateConfig)"
         class="max-sm:[&_input::placeholder]:text-xs max-sm:[&_textarea::placeholder]:text-xs max-w-screen-2xl mx-auto space-y-6 sm:space-y-8 pb-32 md:pb-8 relative">
        @include('resellerhub::user.packages.partials.create.header')

        {{-- Stepper Progress Indicator --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-3 sm:p-4 [&_nav>div]:px-3 [&_nav>div]:overflow-visible">
            @include('resellerhub::user.packages.partials.stepper')
        </div>

        <form action="{{ route('reseller.packages.store') }}" method="POST"
              novalidate
              @submit="
                  if (!packageName.trim()) {
                      $event.preventDefault();
                      submitting = false;
                      currentStep = 1;
                      if (window.showToast) window.showToast('warning', 'لطفاً ابتدا نام پکیج را وارد نمایید.');
                      $nextTick(() => { const inp = document.querySelector('input[name=name]'); if (inp) inp.focus(); });
                      return false;
                  }
                  if (selectedModules.length === 0) {
                      $event.preventDefault();
                      submitting = false;
                      currentStep = 2;
                      if (window.showToast) window.showToast('warning', 'لطفاً حداقل یک ماژول برای این پکیج انتخاب کنید.');
                      return false;
                  }
                  if (hasPricingErrors()) {
                      $event.preventDefault();
                      submitting = false;
                      currentStep = 3;
                      if (window.showToast) window.showToast('error', 'لطفاً ابتدا خطاهای مربوط به مبالغ تخفیف را اصلاح نمایید.');
                      return false;
                  }
                  submitting = true;
              "
              class="space-y-6 sm:space-y-8">
            @csrf
            {{-- Hidden Inputs --}}
            <input type="hidden" name="color" :value="selectedColor">
            <input type="hidden" name="icon" :value="selectedIcon">
            <input type="hidden" name="price_type" :value="pricing.price_type">

            {{-- Dynamic Active Periods & Period Prices from Rows --}}
            <template x-for="r in periodRows" :key="'hidden-act-' + r.id">
                <input type="hidden" name="active_periods[]" :value="resolvePeriodKey(r.months)">
            </template>
            <template x-for="r in periodRows" :key="'hidden-prc-' + r.id">
                <input type="hidden" :name="'period_prices[' + r.months + ']'"
                       :value="pricing.price_type === 'subscription' ? getPeriodPrice(r.months) : 0">
            </template>
            <template x-for="r in periodRows" :key="'hidden-dsc-' + r.id">
                <template x-if="pricing.price_type === 'subscription'">
                    <div>
                        <input type="hidden" :name="'period_discounts[' + r.months + '][has_custom]'"
                               :value="getPeriodDiscount(r.months).has_custom ? '1' : '0'">
                        <template x-if="getPeriodDiscount(r.months).has_custom">
                            <div>
                                <input type="hidden" :name="'period_discounts[' + r.months + '][discount_value]'"
                                       :value="getPeriodDiscount(r.months).discount_value">
                                <input type="hidden" :name="'period_discounts[' + r.months + '][discount_type]'"
                                       :value="getPeriodDiscount(r.months).discount_type || 'amount'">
                                <input type="hidden" :name="'period_discounts[' + r.months + '][discount_starts_at]'"
                                       :value="getPeriodDiscount(r.months).discount_starts_at || ''">
                                <input type="hidden" :name="'period_discounts[' + r.months + '][discount_expires_at]'"
                                       :value="getPeriodDiscount(r.months).discount_expires_at || ''">
                            </div>
                        </template>
                    </div>
                </template>
            </template>
            {{-- Legacy Fields Compatibility for 1, 3, 6, 12 --}}
            <template x-for="m in [1, 3, 6, 12]" :key="'legacy-field-' + m">
                <input type="hidden" :name="resolvePeriodKey(m)"
                       :value="(pricing.price_type === 'subscription' && isMonthActive(m)) ? getPeriodPrice(m) : 0">
            </template>

            <input type="hidden" name="one_time_price"
                   :value="pricing.price_type === 'one_time' ? pricing.one_time_price : 0">
            <input type="hidden" name="setup_fee" :value="pricing.setup_fee">
            <input type="hidden" name="discount_type" value="{{ $defaultDiscountType }}">
            <input type="hidden" name="discount_value"
                   :value="pricing.price_type !== 'free' ? pricing.discount_value : 0">

            <template x-for="feat in selectedFeatures" :key="feat">
                <input type="hidden" name="features[]" :value="feat">
            </template>


            {{-- Step 1: Basic Identity --}}
            <div x-show="currentStep === 1"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-cloak class="space-y-6">
                @include('resellerhub::user.packages.partials.create.card-basic')
            </div>

            {{-- Step 2: Modules & Permissions --}}
            <div x-show="currentStep === 2"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-cloak class="space-y-6">
                @include('resellerhub::user.packages.partials.create.card-modules')
            </div>

            {{-- Step 3: Pricing & Discounts --}}
            <div x-show="currentStep === 3"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-cloak class="space-y-6">
                @include('resellerhub::user.packages.partials.create.card-pricing')
            </div>

            @include('resellerhub::user.packages.partials.create.actions')
        </form>
    </div>
@endsection

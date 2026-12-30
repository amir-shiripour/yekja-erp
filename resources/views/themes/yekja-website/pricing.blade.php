@php
  use Modules\ResellerHub\App\Enums\BillingCycle;
  use Modules\ResellerHub\App\Helpers\ResellerHelper;
  use Modules\ResellerHub\App\Models\ResellerSetting;

  // ---- settings (same keys and defaults as resellerhub::public.pricing) ----
  $heroEnabled = $settings['portal_hero_enabled'] ?? true;
  $heroBadge = $settings['portal_hero_badge'] ?? 'تعرفه‌ها و پکیج‌های رسمی سامانه';
  $heroTitle = $settings['portal_hero_title'] ?? 'سرمایه‌گذاری روی رشد کسب‌وکار، با تعرفه‌های شفاف';
  $heroSubtitle = $settings['portal_hero_subtitle'] ?? 'شفاف، بدون هزینه‌های پنهان، با قابلیت ارتقاء و تغییر دوره در هر زمان.';
  $trustBadges = $settings['portal_hero_trust_badges'] ?? ['بدون هزینه‌های پنهان', 'فعال‌سازی آنی پس از پرداخت', 'امکان تغییر دوره یا ارتقاء پکیج'];
  if (is_string($trustBadges)) {
    $trustBadges = json_decode($trustBadges, true) ?: [];
  }
  $gridColumns = (int)($settings['portal_grid_columns'] ?? 3);
  $featuredPackageId = (int)($settings['portal_featured_package_id'] ?? 0);
  $showDailyPrice = $settings['portal_show_daily_price'] ?? true;
  $showSetupFee = $settings['portal_show_setup_fee'] ?? true;
  $ctaText = $settings['portal_cta_text'] ?? 'انتخاب و شروع';
  $enableFilters = $settings['portal_enable_filters'] ?? true;
  $enableModuleFilter = $settings['portal_enable_module_filter'] ?? true;
  $comparisonMode = $settings['portal_comparison_mode'] ?? 'collapsible';
  $faqEnabled = $settings['portal_faq_enabled'] ?? true;
  $faqItems = $settings['portal_faq_items'] ?? [
    ['q' => 'آیا امکان تغییر دوره یا ارتقاء پکیج پس از خرید وجود دارد؟', 'a' => 'بله، در هر لحظه از پنل کاربری می‌توانید پکیج خود را ارتقاء داده یا دوره اشتراک را تمدید فرمایید.'],
    ['q' => 'راه‌اندازی سامانه چقدر زمان می‌برد؟', 'a' => 'فرآیند ایجاد پایگاه داده و پیکربندی اولیه به صورت ۱۰۰٪ خودکار و آنی بلافاصله پس از پرداخت انجام می‌شود.'],
    ['q' => 'آیا امکان اتصال دامنه اختصاصی وجود دارد؟', 'a' => 'بله، علاوه بر آدرس رایگان ساب‌دامین، می‌توانید دامنه اختصاصی شرکت خود را به سامانه متصل فرمایید.'],
  ];
  if (is_string($faqItems)) {
    $faqItems = json_decode($faqItems, true) ?: [];
  }

  // "why cheaper" section: empty setting = default copy
  $sectionDefaults = ResellerSetting::getDefaultPricingSections();
  $sectionText = static fn(string $key) => filled($settings[$key] ?? null) ? $settings[$key] : $sectionDefaults[$key];
  $valueEnabled = $settings['portal_value_enabled'] ?? true;
  $valueItems = $settings['portal_value_items'] ?? null;
  if (is_string($valueItems)) {
    $valueItems = json_decode($valueItems, true);
  }
  if (!is_array($valueItems)) {
    $valueItems = $sectionDefaults['portal_value_items'];
  }

  $currencyLabel = ResellerHelper::currencyLabel($settings['currency'] ?? null);
  $fa = static fn($n) => ResellerHelper::toPersianDigits(number_format((int)$n));

  // Mirror the Finance tab rounding settings (reseller_rounding_mode / reseller_rounding_factor)
  // on every amount displayed to the buyer.
  $resellerId = $resellerId ?? null;
  $roundPrice = static fn(float|int $amount): int => ResellerHelper::roundPrice($amount, $resellerId);
  $roundDisplay = static fn(float|int $amount): int => ResellerHelper::roundDisplayPrice($amount, $resellerId);
  $roundDaily = $roundDisplay;

  $checkSvg = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
  $crossSvg = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M6.5 6.5l11 11M17.5 6.5l-11 11"/></svg>';
  $chevronSvg = '<svg class="dd-chev" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';

  // ---- period switch: monthly/yearly as pills, the rest in "other periods" (same split as the reseller page) ----
  $primaryPeriods = [];
  $secondaryPeriods = [];
  $hasMonthlyOrYearly = isset($availablePeriods['monthly_price']) || isset($availablePeriods['yearly_price']);
  foreach (array_keys($availablePeriods) as $idx => $k) {
    $isPrimary = $hasMonthlyOrYearly ? in_array($k, ['monthly_price', 'yearly_price'], true) : $idx < 2;
    if ($isPrimary) {
      $primaryPeriods[$k] = $availablePeriods[$k];
    } else {
      $secondaryPeriods[$k] = $availablePeriods[$k];
    }
  }

  // packages paid once are sold under their own «مادام‌العمر» choice and are hidden under the monthly ones
  $isLifetime = static fn($p) => $p->isOneTime() && !$p->isFree();
  $lifetimeKey = BillingCycle::LIFETIME->periodKey();
  $hasLifetime = !empty($availablePeriods) && $packages->contains($isLifetime);
  $startPeriod = $hasLifetime && $packages->every(fn($p) => $p->isFree() || $p->isOneTime()) ? $lifetimeKey : $defaultPeriod;
  $firstPackages = $hasLifetime && $startPeriod !== $lifetimeKey ? $packages->reject($isLifetime) : $packages;

  $allModulesInPackages = $packages->flatMap(fn($p) => is_array($p->modules) ? $p->modules : [])->unique()->values();
  $showSearch = $enableFilters && $packages->count() > 4;
  $showModuleFilter = $enableFilters && $enableModuleFilter && $allModulesInPackages->count() > 1;

  // ---- many packages: show 4 cards (featured always included) until "show all" ----
  $cardCap = 4;
  $capCards = $firstPackages->count() > $cardCap;
  $capVisible = [];
  if ($capCards) {
    if ($featuredPackageId && $firstPackages->contains('id', $featuredPackageId)) {
      $capVisible[] = $featuredPackageId;
    }
    foreach ($firstPackages as $p) {
      if (count($capVisible) >= $cardCap) break;
      if (!in_array((int)$p->id, $capVisible, true)) $capVisible[] = (int)$p->id;
    }
  }

  // ---- comparison: only rows that differ between packages ----
  $pkgCount = $packages->count();
  $diffGroups = [];
  foreach ($comparisonData['groups'] ?? [] as $group) {
    $rows = [];
    foreach ($group['rows'] ?? [] as $row) {
      $values = array_map(fn($p) => $row['values'][$p->id] ?? null, $packages->all());
      if (($row['type'] ?? '') === 'quota') {
        $distinct = array_unique(array_map('json_encode', $values));
        if (count($distinct) === 1 && $values[0] !== null) {
          continue;
        }
        if (count(array_filter($values, fn($v) => $v !== null)) === 0) {
          continue;
        }
      } else {
        $activeCount = count(array_filter($values, fn($v) => $v === true));
        if ($activeCount === $pkgCount) {
          continue;
        }
        if ($activeCount === 0) {
          continue;
        }
      }
      $rows[] = $row + ['ordered_values' => $values];
    }
    if ($rows) {
      $diffGroups[] = ['label' => $group['label'] ?? '', 'rows' => $rows];
    }
  }

  // ---- comparison sorting data (same modes as the reseller page) ----
  $defaultMonths = max(1, (int)($availablePeriods[$defaultPeriod]['months'] ?? 1));
  $sortMeta = [];
  foreach ($packages->values() as $i => $p) {
    $featureScore = 0;
    foreach ($comparisonData['groups'] ?? [] as $g) {
      foreach ($g['rows'] ?? [] as $r) {
        $v = $r['values'][$p->id] ?? null;
        if ($v === true || (($r['type'] ?? '') === 'quota' && $v !== null)) {
          $featureScore++;
        }
      }
    }
    $sortPrice = $p->isFree() ? 0 : ($p->isOneTime() ? (int)$p->final_one_time_price
      : ($p->isPeriodActive($defaultPeriod) ? (int)round($p->getFinalPriceForMonths($defaultMonths) / $defaultMonths) : 999999999999));
    $sortMeta[$p->id] = [
      'i' => $i,
      'price' => $sortPrice,
      'features' => $featureScore,
      'discount' => ($p->hasActiveDiscount() || $p->hasActiveDiscountForMonths($defaultMonths)) ? 1 : 0,
    ];
  }

  // ---- structured data from the real prices ----
  $offerPrices = $packages->map(function ($p) use ($defaultPeriod, $availablePeriods, $roundPrice) {
    if ($p->isFree()) {
      return 0;
    }
    if ($p->isOneTime()) {
      return $roundPrice((int)$p->final_one_time_price);
    }
    $months = $availablePeriods[$defaultPeriod]['months'] ?? 1;
    return $p->isPeriodActive($defaultPeriod) ? $roundPrice((int)$p->getFinalPriceForMonths($months)) : null;
  })->filter(fn($v) => $v !== null);
  $toRial = ResellerHelper::isRial($settings['currency'] ?? null) ? 1 : 10;
@endphp

@extends('themes.yekja-website.layout')

@section('title', 'تعرفه و قیمت یکجا | شروع با پلن رایگان همیشگی (۲۰ نوبت)')

@section('meta')
  <meta name="description" content="با پلن رایگان همیشگی یکجا (تا ۲۰ نوبت و ۳ محصول در ماه با پرداخت حضوری و کارت‌به‌کارت) شروع کنید. مقایسه شفاف پلن‌های پایه، حرفه‌ای (با دامنه ir. رایگان) و سازمانی." />
  <link rel="canonical" href="https://yekja.app/pricing" />
  <meta name="robots" content="index, follow" />
  <meta property="og:locale" content="fa_IR" />
  <meta property="og:type" content="website" />
  <meta property="og:site_name" content="یکجا" />
  <meta property="og:title" content="تعرفه و قیمت یکجا | شروع با پلن رایگان همیشگی" />
  <meta property="og:description" content="مقایسه شفاف پلن‌های رایگان، پایه، حرفه‌ای و سازمانی سامانه یکجا." />
  <meta property="og:url" content="https://yekja.app/pricing" />
  <meta name="twitter:card" content="summary_large_image" />
  <script type="application/ld+json">
  {!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
      [
        '@type' => 'SoftwareApplication',
        'name' => 'پلتفرم یکجا',
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Web',
        'url' => 'https://yekja.app/pricing',
        'offers' => [
          '@type' => 'AggregateOffer',
          'priceCurrency' => 'IRR',
          'lowPrice' => (string)(($offerPrices->min() ?? 0) * $toRial),
          'highPrice' => (string)(($offerPrices->max() ?? 0) * $toRial),
          'offerCount' => (string)$packages->count(),
        ],
      ],
      [
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
          ['@type' => 'ListItem', 'position' => 1, 'name' => 'خانه', 'item' => 'https://yekja.app/'],
          ['@type' => 'ListItem', 'position' => 2, 'name' => 'تعرفه‌ها', 'item' => 'https://yekja.app/pricing'],
        ],
      ],
    ],
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_PRETTY_PRINT) !!}
  </script>
@endsection

@push('styles')
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/sections/footer.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/responsive.css') }}" />
  <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/sections/pricing.css') }}" />
@endpush

@section('content')
  <section class="section-pad" style="padding-bottom:72px;">
    <div class="container">

      {{-- HERO --}}
      @if($heroEnabled)
        <div class="pr-hero">
          @if(filled($heroBadge))<div class="eyebrow">{{ $heroBadge }}</div>@endif
          <h1 class="hero-h1">{{ $heroTitle }}</h1>
          @if(filled($heroSubtitle))<p class="pr-hero-sub">{{ $heroSubtitle }}</p>@endif
          @if(!empty($trustBadges))
            <ul class="pr-trust">
              @foreach($trustBadges as $badge)<li>{{ $badge }}</li>@endforeach
            </ul>
          @endif
        </div>
      @endif

      @if($packages->isEmpty())
        <div class="pr-empty">
          <h2 class="title-md">تعرفه‌ها به‌زودی اعلام می‌شود</h2>
          <p style="margin-top:8px;font-size:14px;color:var(--text-secondary);">برای اطلاع از قیمت‌ها با ما در تماس باشید.</p>
          <a href="{{ url('/contact') }}" class="btn btn-navy" style="margin-top:16px;">تماس با ما</a>
        </div>
      @else

        {{-- CONTROLS: period switch | module filter --}}
        <div class="pr-controls">
          @if(!empty($availablePeriods))
            <div class="billing-bar" role="group" aria-label="دوره اشتراک">
              @foreach($primaryPeriods as $pKey => $pData)
                <button type="button" class="bill-opt" data-period="{{ $pKey }}" aria-pressed="false">
                  <span>{{ $pData['label'] }}</span>
                  @if(($pData['months'] ?? null) == 12)<span class="bill-badge">بیشترین صرفه</span>@endif
                </button>
              @endforeach

              @if(!empty($secondaryPeriods))
                <div class="dd" data-dd="period">
                  <button type="button" class="bill-opt dd-btn" aria-haspopup="listbox" aria-expanded="false">
                    <span class="dd-label" data-placeholder="سایر دوره‌ها">سایر دوره‌ها</span>{!! $chevronSvg !!}
                  </button>
                  <ul class="dd-menu" role="listbox" aria-label="سایر دوره‌ها" hidden>
                    @foreach($secondaryPeriods as $sKey => $sData)
                      <li role="option" tabindex="-1" data-value="{{ $sKey }}" data-label="{{ $sData['label'] }}" aria-selected="false">
                        <span>{{ $sData['label'] }}</span>
                        @if(!empty($sData['badge']))<span class="dd-badge">{{ $sData['badge'] }}</span>@endif
                        <span class="dd-check">{!! $checkSvg !!}</span>
                      </li>
                    @endforeach
                  </ul>
                </div>
              @endif
              @if($hasLifetime)
                <button type="button" class="bill-opt" data-period="{{ $lifetimeKey }}" aria-pressed="false"><span>{{ BillingCycle::LIFETIME->label() }}</span></button>
              @endif
            </div>

            {{-- mobile: all periods in one dropdown --}}
            <div class="dd period-m" data-dd="period-m" data-sheet>
              <button type="button" class="dd-btn need-dd-btn" aria-haspopup="listbox" aria-expanded="false" aria-label="دوره اشتراک">
                <span class="dd-label" data-placeholder="دوره اشتراک">دوره اشتراک</span>{!! $chevronSvg !!}
              </button>
              <ul class="dd-menu" role="listbox" aria-label="دوره اشتراک" data-title="دوره اشتراک" hidden>
                @foreach($availablePeriods + ($hasLifetime ? [$lifetimeKey => ['months' => 0, 'label' => BillingCycle::LIFETIME->label(), 'short' => BillingCycle::LIFETIME->label()]] : []) as $aKey => $aData)
                  @php $aBadge = $aData['badge'] ?? ((($aData['months'] ?? null) == 12) ? 'بیشترین صرفه' : ''); @endphp
                  <li role="option" tabindex="-1" data-value="{{ $aKey }}" data-label="{{ $aData['short'] ?? ResellerHelper::durationLabel($aData['months'] ?? null, false) }}" aria-selected="false">
                    <span>{{ $aData['label'] }}</span>
                    @if(filled($aBadge))<span class="dd-badge">{{ $aBadge }}</span>@endif
                    <span class="dd-check">{!! $checkSvg !!}</span>
                  </li>
                @endforeach
              </ul>
            </div>
          @endif

          @if($showSearch || $showModuleFilter)
            <div class="need">
              @if($showSearch)
                <input type="search" class="pr-search" placeholder="جستجوی پکیج..." aria-label="جستجوی پکیج" />
              @endif
              @if($showModuleFilter)
                <div class="dd need-dd" data-dd="module" data-sheet>
                  <button type="button" class="dd-btn need-dd-btn" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="needDdLabel">
                    <span class="dd-label" id="needDdLabel" data-placeholder="به کدام نیاز دارید؟">به کدام نیاز دارید؟</span>{!! $chevronSvg !!}
                  </button>
                  <ul class="dd-menu" role="listbox" aria-label="به کدام نیاز دارید؟" data-title="به کدام نیاز دارید؟" hidden>
                    <li role="option" tabindex="-1" data-value="all" data-label="به کدام نیاز دارید؟" aria-selected="true"><span>همه</span><span class="dd-check">{!! $checkSvg !!}</span></li>
                    @foreach($allModulesInPackages as $mSlug)
                      <li role="option" tabindex="-1" data-value="{{ $mSlug }}" data-label="{{ ResellerHelper::getModuleTitle($mSlug) }}" aria-selected="false"><span>{{ ResellerHelper::getModuleTitle($mSlug) }}</span><span class="dd-check">{!! $checkSvg !!}</span></li>
                    @endforeach
                  </ul>
                </div>
              @endif
            </div>
          @endif
        </div>

        {{-- PACKAGE CARDS: every card shares the same row tracks, so prices and buttons line up --}}
        <div class="pkg-grid cols-{{ $gridColumns }} {{ $capCards ? 'is-capped' : '' }}" style="--cols: {{ in_array($gridColumns, [2, 3, 4], true) ? $gridColumns : 3 }};">
          @foreach($packages as $pkg)
            @php
              $pkgModules = is_array($pkg->modules) ? $pkg->modules : [];
              $isFree = $pkg->isFree();
              $isFeatured = $featuredPackageId && $featuredPackageId === (int)$pkg->id;
              $setupFee = ($showSetupFee && $pkg->setup_fee > 0) ? $fa($roundPrice($pkg->setup_fee)) : null;

              // 4 highlights (the reseller page shows 6): up to 2 quotas, then modules, then features
              $highlights = [];
              foreach ((is_array($pkg->limits ?? null) ? $pkg->limits : []) as $lSlug => $lVal) {
                if (count($highlights) >= 2) break;
                $unit = ResellerHelper::getQuotaUnit($lSlug);
                $highlights[] = ResellerHelper::getQuotaTitle($lSlug) . ': ' . ($lVal == -1 ? 'نامحدود' : ResellerHelper::toPersianDigits($lVal) . ($unit ? ' ' . $unit : ''));
              }
              foreach ($pkgModules as $mSlug) {
                if (count($highlights) >= 3) break;
                $highlights[] = 'ماژول ' . ResellerHelper::getModuleTitle($mSlug);
              }
              foreach (ResellerHelper::filterCommercialFeatures(is_array($pkg->features) ? $pkg->features : []) as $fKey) {
                if (count($highlights) >= 4) break;
                $highlights[] = ResellerHelper::getFeatureTitle($fKey);
              }
              $btnClass = $isFeatured ? 'btn btn-gold' : 'btn btn-navy';
            @endphp

            <article class="pkg-card {{ $isFeatured ? 'pro' : '' }} {{ $capCards && !in_array((int)$pkg->id, $capVisible, true) ? 'is-extra' : '' }}" data-name="{{ $pkg->name }}" data-modules="{{ json_encode($pkgModules) }}" @if($hasLifetime && !$isFree) data-lifetime="{{ $pkg->isOneTime() ? 1 : 0 }}" @endif>
              @if($isFeatured)<div class="pro-tag">پیشنهاد ما</div>@endif
              @if($pkg->hasActiveDiscount())
                  <div class="pkg-chip off" style="direction: ltr;">
                  <span>
                      @if($pkg->discount_type === 'percentage')
                          -{{ ResellerHelper::toPersianDigits($pkg->discount_value) }}٪
                      @else
                          - {{ $fa($pkg->discount_value) }}
                      @endif
                  </span>
                  </div>
              @endif

              <div class="pkg-head">
                <h2 class="pkg-name">{{ $pkg->name }}</h2>
                @if($pkg->description)<p class="pkg-desc">{{ $pkg->description }}</p>@endif
              </div>

              @if($isFree)
                <div class="pkg-price">
                  <div class="price-num num">{{ $fa(0) }} <span class="cur">{{ $currencyLabel }} / ماه</span></div>
                </div>
                <div class="pkg-meta">
                  <span>بدون هزینه اشتراک</span>
                  @if($setupFee)<span>هزینه راه‌اندازی: {{ $setupFee }} <span class="cur">{{ $currencyLabel }}</span></span>@endif
                </div>
                <div class="pkg-cta"><a href="{{ route('portal.checkout.index', ['package' => $pkg->id]) }}" class="{{ $isFeatured ? 'btn btn-gold' : 'btn btn-ghost' }}">شروع رایگان</a></div>

              @elseif($pkg->isOneTime())
                @php
                  $rawOneTime = $roundPrice((int)$pkg->one_time_price);
                  $finalOneTime = $roundPrice((int)$pkg->final_one_time_price);
                  $hasOneTimeDiscount = $pkg->hasActiveDiscount() && $finalOneTime < $rawOneTime;
                @endphp
                <div class="pkg-price">
                  @if($hasOneTimeDiscount)<div class="pkg-old num">{{ $fa($rawOneTime) }}</div>@endif
                  <div class="price-num num">{{ $fa($hasOneTimeDiscount ? $finalOneTime : $rawOneTime) }} <span class="cur">{{ $currencyLabel }} / یک‌باره</span></div>
                </div>
                @if($hasOneTimeDiscount && $pkg->discount_expires_at)<div class="pkg-deadline">مهلت تخفیف: تا {{ ResellerHelper::toPersianDigits($pkg->discount_expires_at_jalali) }}</div>@endif
                @if($setupFee)<div class="pkg-meta"><span>هزینه راه‌اندازی: {{ $setupFee }} <span class="cur">{{ $currencyLabel }}</span></span></div>@endif
                <div class="pkg-cta"><a href="{{ route('portal.checkout.index', ['package' => $pkg->id]) }}" class="{{ $btnClass }}">{{ $ctaText }}</a></div>

              @else
                @foreach($availablePeriods as $pKey => $pData)
                  <div class="pkg-period" data-period="{{ $pKey }}" @if($pKey !== $defaultPeriod) hidden @endif>
                    @if($pkg->isPeriodActive($pKey))
                      @php
                        $months = max(1, (int)($pData['months'] ?? 1));
                        $rawPrice = $roundPrice($pkg->getPriceForMonths($months));
                        $finalPrice = $roundPrice($pkg->getFinalPriceForMonths($months));
                        $hasDiscount = $pkg->hasActiveDiscountForMonths($months) && $finalPrice < $rawPrice;
                        $discountExpJalali = $hasDiscount ? $pkg->getDiscountExpiresAtJalaliForMonths($months) : null;
                        $days = ($months == 12) ? 365 : ($months * 30);
                        $dailyEquivalent = ($finalPrice > 0) ? $roundDaily($finalPrice / $days) : 0;
                      @endphp
                      <div class="pkg-price">
                        @if($hasDiscount)<div class="pkg-old num">{{ $fa($roundDisplay($rawPrice / $months)) }}</div>@endif
                        <div class="price-num num">{{ $fa($roundDisplay($finalPrice / $months)) }} <span class="cur">{{ $currencyLabel }} / ماه</span></div>
                      </div>
                      @if($showDailyPrice && $dailyEquivalent > 0)
                        <div class="pkg-daily">
                          <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="3"/><path d="M3.5 10h17M8 3v4M16 3v4"/></svg>
                          <span>معادل روزانه: <b class="num">{{ $fa($dailyEquivalent) }}</b> <span class="cur">{{ $currencyLabel }}</span></span>
                        </div>
                      @endif
                      @if($discountExpJalali)<div class="pkg-deadline">مهلت تخفیف: تا {{ ResellerHelper::toPersianDigits($discountExpJalali) }}</div>@endif
                      @if($setupFee)<div class="pkg-meta"><span>هزینه راه‌اندازی: {{ $setupFee }} <span class="cur">{{ $currencyLabel }}</span></span></div>@endif
                      <div class="pkg-cta"><a href="{{ route('portal.checkout.index', ['package' => $pkg->id, 'period' => $pKey]) }}" class="{{ $btnClass }}">{{ $ctaText }}</a></div>
                    @else
                      <div class="pkg-na">این پکیج دوره {{ $pData['label'] }} ندارد؛ دوره دیگری را انتخاب کنید.</div>
                    @endif
                  </div>
                @endforeach
              @endif

              @if(!empty($highlights))
                <ul class="pkg-ul">
                  @foreach($highlights as $h)<li>{{ $h }}</li>@endforeach
                </ul>
              @endif
            </article>
          @endforeach
        </div>
        @if($capCards)
          <div class="pr-more"><button type="button" class="btn btn-ghost pr-more-btn">نمایش همه پکیج‌ها ({{ $fa($firstPackages->count()) }})</button></div>
        @endif
        <p class="pr-no-match" hidden>پکیجی با این فیلتر پیدا نشد.</p>

        {{-- COMPARISON: only what's different, names pinned above their columns --}}
        @if($comparisonMode !== 'disabled' && $pkgCount > 1 && !empty($diffGroups))
          <details class="cmp" @if($comparisonMode === 'expanded') open @endif>
            <summary class="cmp-toggle">مقایسه پکیج‌ها: چه چیزی فرق می‌کند؟</summary>
            <div class="cmp-body" style="--n: {{ $pkgCount }};">

              @if(!empty($diffGroups))
                <div class="cmp-tools">
                  <div class="dd cmp-sort" data-dd="sort" data-static-label>
                    <button type="button" class="dd-btn cmp-sort-btn" aria-haspopup="listbox" aria-expanded="false">
                      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12"/></svg>
                      <span class="dd-label">مرتب‌سازی</span>{!! $chevronSvg !!}
                    </button>
                    <ul class="dd-menu" role="listbox" aria-label="مرتب‌سازی مقایسه" hidden>
                      <li class="dd-group" role="presentation">مرتب‌سازی پکیج‌ها</li>
                      @foreach(['pkg:default' => 'ترتیب کارت‌ها (پیش‌فرض)', 'pkg:price_asc' => 'قیمت: کم به زیاد', 'pkg:price_desc' => 'قیمت: زیاد به کم', 'pkg:features_desc' => 'بیشترین امکانات و ماژول‌ها', 'pkg:discount_first' => 'دارای تخفیف ویژه اول'] as $sv => $sl)
                        <li role="option" tabindex="-1" data-group="pkg" data-value="{{ $sv }}" data-label="{{ $sl }}" aria-selected="{{ $sv === 'pkg:default' ? 'true' : 'false' }}"><span>{{ $sl }}</span><span class="dd-check">{!! $checkSvg !!}</span></li>
                      @endforeach
                      <li class="dd-group" role="presentation">مرتب‌سازی امکانات</li>
                      @foreach(['row:smart' => 'هوشمند: فراگیری امکانات (پیش‌فرض)', 'row:alpha' => 'الفبایی: از الف تا ی'] as $sv => $sl)
                        <li role="option" tabindex="-1" data-group="row" data-value="{{ $sv }}" data-label="{{ $sl }}" aria-selected="{{ $sv === 'row:smart' ? 'true' : 'false' }}"><span>{{ $sl }}</span><span class="dd-check">{!! $checkSvg !!}</span></li>
                      @endforeach
                    </ul>
                  </div>
                </div>

                <div class="cmp-headwrap">
                  <div class="cmp-sticky cmp-row">
                    <div class="cmp-corner">تفاوت‌ها</div>
                    @foreach($packages as $pkg)
                      <div class="cmp-cell {{ $featuredPackageId === (int)$pkg->id ? 'is-feat' : '' }}" data-pkg="{{ $pkg->id }}"><span class="cmp-name">{{ $pkg->name }}</span></div>
                    @endforeach
                  </div>
                  <button type="button" class="cmp-arrow cmp-prev" aria-label="ستون قبلی" hidden><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
                  <button type="button" class="cmp-arrow cmp-next" aria-label="ستون بعدی" hidden><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></button>
                </div>

                <div class="cmp-scroll" tabindex="0" role="region" aria-label="جدول مقایسه پکیج‌ها">
                <div class="cmp-track">

                @foreach($diffGroups as $group)
                  <details class="cmp-group" open>
                    <summary class="cmp-gsum">
                      <span class="cmp-gtitle">{{ $group['label'] }}</span>
                      <svg class="cmp-gicon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 10.5l4 4 4-4"/></svg>
                    </summary>
                    @foreach($group['rows'] as $row)
                      @php $isQuota = ($row['type'] ?? '') === 'quota'; @endphp
                      <div class="cmp-row" data-idx="{{ $loop->index }}" data-label="{{ $row['label'] }}">
                        <div class="cmp-label">
                          <span>{{ $row['label'] }}</span>
                          @if(!empty($row['description']))
                            <button type="button" class="cmp-info" data-tip="{{ $row['description'] }}" aria-label="توضیحات: {{ $row['label'] }}"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><path d="M12 11v5.5M12 7.6v.1"/></svg></button>
                          @endif
                        </div>
                        @foreach($packages as $i => $pkg)
                          @php $val = $row['ordered_values'][$i]; @endphp
                          <div class="cmp-cell {{ $featuredPackageId === (int)$pkg->id ? 'is-feat' : '' }}" data-pkg="{{ $pkg->id }}">
                            @if($isQuota && $val !== null)
                              <span class="cmp-num num">{{ $val === -1 ? 'نامحدود' : $fa($val) }}</span>
                            @elseif(!$isQuota && $val === true)
                              <span class="cmp-yes" role="img" aria-label="{{ $pkg->name }}: دارد">{!! $checkSvg !!}</span>
                            @else
                              <span class="cmp-no" role="img" aria-label="{{ $pkg->name }}: ندارد">{!! $crossSvg !!}</span>
                            @endif
                          </div>
                        @endforeach
                      </div>
                    @endforeach
                  </details>
                @endforeach

                {{-- last row: a button per plan (follows the chosen period) --}}
                <div class="cmp-row cmp-cta-row">
                  <div class="cmp-label" aria-hidden="true"></div>
                  @foreach($packages as $pkg)
                    @php
                      $isFeat = $featuredPackageId === (int)$pkg->id;
                      $cmpBtn = $isFeat ? 'btn btn-gold' : ($pkg->isFree() ? 'btn btn-ghost' : 'btn btn-navy');
                    @endphp
                    <div class="cmp-cell {{ $isFeat ? 'is-feat' : '' }}" data-pkg="{{ $pkg->id }}">
                      @if($pkg->isFree() || $pkg->isOneTime())
                        <a href="{{ route('portal.checkout.index', ['package' => $pkg->id]) }}" class="{{ $cmpBtn }}" aria-label="{{ $pkg->name }}: {{ $pkg->isFree() ? 'شروع رایگان' : $ctaText }}">{{ $pkg->isFree() ? 'شروع رایگان' : $ctaText }}</a>
                      @else
                        @foreach($availablePeriods as $pKey => $pData)
                          @if($pkg->isPeriodActive($pKey))
                            <a href="{{ route('portal.checkout.index', ['package' => $pkg->id, 'period' => $pKey]) }}" class="{{ $cmpBtn }} cmp-cta" data-period="{{ $pKey }}" aria-label="{{ $pkg->name }}: {{ $ctaText }}" @if($pKey !== $defaultPeriod) hidden @endif>{{ $ctaText }}</a>
                          @endif
                        @endforeach
                      @endif
                    </div>
                  @endforeach
                </div>
                </div>{{-- /.cmp-track --}}
                </div>{{-- /.cmp-scroll --}}
                {{-- feature help: a hover bubble on desktop, this modal on touch screens --}}
                <div class="cmp-tip" role="tooltip" id="cmpTip" hidden></div>
                <dialog class="cmp-dlg" aria-labelledby="cmpDlgTitle">
                  <div class="cmp-dlg-box">
                    <button type="button" class="cmp-dlg-x" aria-label="بستن"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
                    <span class="cmp-dlg-icon" aria-hidden="true">!</span>
                    <h3 class="cmp-dlg-title" id="cmpDlgTitle">توضیحات</h3>
                    <p class="cmp-dlg-text"></p>
                  </div>
                </dialog>
              @endif
            </div>
          </details>
        @endif
      @endif
    </div>
  </section>

  {{-- WHY CHEAPER --}}
  @if($valueEnabled)
    <section style="padding:0 0 72px;">
      <div class="container">
        <div class="value-box">
          <div>
            <h2 class="section-h2">{{ $sectionText('portal_value_title') }}</h2>
            <p class="section-sub">{{ $sectionText('portal_value_text') }}</p>
          </div>
          @if(!empty($valueItems))
            <div class="value-items">
              @foreach($valueItems as $item)
                <div class="value-item">
                  @if(filled($item['title'] ?? null))<h3 class="title-md" style="font-size:16px;">{{ $item['title'] }}</h3>@endif
                  @if(filled($item['text'] ?? null))<p>{{ $item['text'] }}</p>@endif
                </div>
              @endforeach
            </div>
          @endif
          <div class="value-terms">جزئیات کامل در <a href="{{ url('/terms') }}">قوانین و مقررات یکجا</a></div>
        </div>
      </div>
    </section>
  @endif

  {{-- FAQ --}}
  @if($faqEnabled && !empty($faqItems))
    <section style="padding:0 0 72px;">
      <div class="container">
        <h2 class="section-h2" style="margin-bottom:12px;">سوالات متداول</h2>
        <div class="faq-list">
          @foreach($faqItems as $faq)
            @continue(blank($faq['q'] ?? null))
            <div class="faq-item">
              <button type="button" class="faq-q" aria-expanded="false">{{ $faq['q'] }}</button>
              <div class="faq-panel"><div class="faq-panel-inner"><div class="faq-a">{{ $faq['a'] ?? '' }}</div></div></div>
            </div>
          @endforeach
        </div>
      </div>
    </section>
  @endif
@endsection

@push('scripts')
  <script>
    (function () {
      var $ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

      var mobile = window.matchMedia('(max-width: 767px)');
      // dropdowns marked data-sheet open as a bottom sheet on mobile (css), over this shared backdrop
      var sheetBg = document.createElement('div');
      sheetBg.className = 'dd-backdrop';
      document.body.appendChild(sheetBg);

      // custom dropdown (listbox): used by "other periods" and the mobile module filter
      function dropdown(root, onPick) {
        var btn = root.querySelector('.dd-btn');
        var menu = root.querySelector('.dd-menu');
        var label = root.querySelector('.dd-label');
        var opts = $('[role="option"]', menu);
        var sheet = root.hasAttribute('data-sheet');
        function open(focusIdx) {
          menu.hidden = false;
          btn.setAttribute('aria-expanded', 'true');
          if (sheet && mobile.matches) document.documentElement.classList.add('sheet-open');
          var sel = opts.findIndex(function (o) { return o.getAttribute('aria-selected') === 'true'; });
          (opts[focusIdx != null ? focusIdx : Math.max(sel, 0)] || opts[0]).focus();
        }
        function close(refocus) {
          if (menu.hidden) return;
          menu.hidden = true;
          btn.setAttribute('aria-expanded', 'false');
          if (sheet) document.documentElement.classList.remove('sheet-open');
          if (refocus) btn.focus();
        }
        function set(value) {
          var hit = opts.filter(function (o) { return o.dataset.value === value; })[0] || null;
          // grouped menus (sorting) keep one choice per group
          var group = hit && hit.dataset.group;
          opts.forEach(function (o) {
            if (group && o.dataset.group !== group) return;
            o.setAttribute('aria-selected', o === hit ? 'true' : 'false');
          });
          if (!root.hasAttribute('data-static-label')) {
            label.textContent = hit ? hit.dataset.label : label.dataset.placeholder;
          }
          root.classList.toggle('has-value', !!hit);
          return !!hit;
        }
        btn.addEventListener('click', function () { menu.hidden ? open() : close(); });
        btn.addEventListener('keydown', function (e) {
          if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); open(e.key === 'ArrowUp' ? opts.length - 1 : null); }
        });
        opts.forEach(function (o, i) {
          o.addEventListener('click', function () { close(true); onPick(o.dataset.value); });
          o.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); opts[(i + 1) % opts.length].focus(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); opts[(i - 1 + opts.length) % opts.length].focus(); }
            else if (e.key === 'Home') { e.preventDefault(); opts[0].focus(); }
            else if (e.key === 'End') { e.preventDefault(); opts[opts.length - 1].focus(); }
            else if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); o.click(); }
            else if (e.key === 'Escape' || e.key === 'Tab') { close(e.key === 'Escape'); }
          });
        });
        document.addEventListener('click', function (e) { if (!root.contains(e.target)) close(); });
        if (sheet) mobile.addEventListener('change', function () { close(); });
        return set;
      }

      // period switch: show the chosen period's block inside every card
      var periodRoot = document.querySelector('[data-dd="period"]');
      var setPeriodDd = periodRoot ? dropdown(periodRoot, function (v) { setPeriod(v); }) : null;
      var periodMRoot = document.querySelector('[data-dd="period-m"]');
      var setPeriodM = periodMRoot ? dropdown(periodMRoot, function (v) { setPeriod(v); }) : null;
      var lifetimeKey = @json($lifetimeKey), period = null;
      function setPeriod(key) {
        period = key;
        filterCards();
        $('.pkg-period').forEach(function (el) { el.hidden = el.dataset.period !== key; });
        $('.cmp-cta').forEach(function (a) { a.hidden = a.dataset.period !== key; });
        if (setPeriodM) setPeriodM(key);
        if (fitColumns) fitColumns(); // button text can differ per period
        $('.billing-bar > .bill-opt').forEach(function (b) {
          var on = b.dataset.period === key;
          b.classList.toggle('active', on);
          b.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        if (setPeriodDd) periodRoot.querySelector('.dd-btn').classList.toggle('active', setPeriodDd(key));
      }
      $('.billing-bar > .bill-opt').forEach(function (b) { b.addEventListener('click', function () { setPeriod(b.dataset.period); }); });

      // filters: name search + "which do you need" dropdown; non-matching cards are hidden
      var search = document.querySelector('.pr-search');
      var moduleRoot = document.querySelector('[data-dd="module"]');
      var setModuleDd = moduleRoot ? dropdown(moduleRoot, function (v) { setModule(v); }) : null;
      var module = 'all';
      var grid = document.querySelector('.pkg-grid');
      var more = document.querySelector('.pr-more');
      if (more) more.querySelector('button').addEventListener('click', function () {
        grid.classList.remove('is-capped');
        more.remove();
        more = null;
      });
      function filterCards() {
        var q = search ? search.value.trim().toLowerCase() : '';
        // while filtering, every match shows (the 4-card limit is lifted)
        var filtering = !!q || module !== 'all' || period === lifetimeKey;
        if (grid) grid.classList.toggle('is-filtering', filtering);
        if (more) more.hidden = filtering;
        var shown = 0;
        $('.pkg-card').forEach(function (card) {
          var ok = (!card.dataset.lifetime || (card.dataset.lifetime === '1') === (period === lifetimeKey))
            && (!q || card.dataset.name.toLowerCase().indexOf(q) !== -1)
            && (module === 'all' || JSON.parse(card.dataset.modules || '[]').indexOf(module) !== -1);
          card.hidden = !ok;
          if (ok) shown++;
        });
        var none = document.querySelector('.pr-no-match');
        if (none) none.hidden = shown > 0;
      }
      function setModule(m) {
        module = m;
        if (setModuleDd) setModuleDd(m);
        filterCards();
      }
      if (search) search.addEventListener('input', filterCards);
      setPeriod(@json($startPeriod)); // after the filters: it also decides which cards show

      // comparison sorting: packages reorder their columns, features reorder inside each group
      var sortRoot = document.querySelector('[data-dd="sort"]');
      if (sortRoot) {
        var meta = @json($sortMeta);
        var ids = Object.keys(meta);
        var byIndex = function (a, b) { return meta[a].i - meta[b].i; };
        var sorters = {
          default: byIndex,
          price_asc: function (a, b) { return meta[a].price - meta[b].price || byIndex(a, b); },
          price_desc: function (a, b) { return meta[b].price - meta[a].price || byIndex(a, b); },
          features_desc: function (a, b) { return meta[b].features - meta[a].features || meta[a].price - meta[b].price; },
          discount_first: function (a, b) { return meta[b].discount - meta[a].discount || meta[a].price - meta[b].price; }
        };
        var setSort = dropdown(sortRoot, function (v) {
          setSort(v);
          var kind = v.split(':')[0], mode = v.split(':')[1];
          if (kind === 'pkg') {
            var order = ids.slice().sort(sorters[mode] || byIndex);
            $('.cmp-body .cmp-row').forEach(function (row) {
              order.forEach(function (id) {
                var cell = row.querySelector(':scope > [data-pkg="' + id + '"]');
                if (cell) row.appendChild(cell);
              });
            });
            if (fitColumns) fitColumns();
          } else {
            $('.cmp-group').forEach(function (group) {
              $(':scope > .cmp-row', group)
                .sort(function (a, b) {
                  return mode === 'alpha'
                    ? a.dataset.label.localeCompare(b.dataset.label, 'fa')
                    : a.dataset.idx - b.dataset.idx;
                })
                .forEach(function (row) { group.appendChild(row); });
            });
          }
        });
      }

      // comparison slider: each column is as wide as its plan name, the header follows the body,
      // arrows move to the next/previous column edge
      var scroller = document.querySelector('.cmp-scroll');
      var fitColumns = null;
      if (scroller) {
        var cmpBody = document.querySelector('.cmp-body');
        var head = document.querySelector('.cmp-headwrap .cmp-sticky');
        var corner = head.querySelector('.cmp-corner');
        var prev = document.querySelector('.cmp-prev');
        var next = document.querySelector('.cmp-next');
        var rtl = getComputedStyle(scroller).direction === 'rtl';
        fitColumns = function () {
          if (!head.offsetParent) return; // comparison closed: measure when it opens
          var gap = parseFloat(getComputedStyle(head).columnGap) || 0;
          var floor = mobile.matches ? 72 : 112;
          var range = document.createRange();
          // unwrapped text width + the element's own padding/border (buttons fill their cell, so measure the text)
          var natural = function (el) {
            range.selectNodeContents(el);
            var cs = getComputedStyle(el);
            return range.getBoundingClientRect().width + parseFloat(cs.paddingLeft) + parseFloat(cs.paddingRight)
              + parseFloat(cs.borderLeftWidth) + parseFloat(cs.borderRightWidth);
          };
          var sum = 0;
          var cols = $(':scope > .cmp-cell', head).map(function (h) {
            // every cell of this plan: name, values, buttons; the widest one sets the column
            var w = floor;
            $('[data-pkg="' + h.dataset.pkg + '"]', cmpBody).forEach(function (cell) {
              if (!cell.offsetParent) return; // collapsed group
              var cs = getComputedStyle(cell);
              var pad = parseFloat(cs.paddingLeft) + parseFloat(cs.paddingRight);
              $('.cmp-name, .cmp-num, .btn:not([hidden])', cell).forEach(function (el) {
                w = Math.max(w, Math.ceil(natural(el) + pad));
              });
            });
            sum += w + gap;
            return 'minmax(' + w + 'px, 1fr)';
          });
          cmpBody.style.setProperty('--cmp-cols', cols.join(' '));
          cmpBody.style.setProperty('--cmp-min', sum + 'px');
          sync();
        };
        var sync = function () {
          var sl = scroller.scrollLeft;
          head.style.transform = 'translateX(' + (-sl) + 'px)';
          if (corner) corner.style.transform = 'translateX(' + sl + 'px)';
          cmpBody.style.setProperty('--cmp-vw', scroller.clientWidth + 'px');
          var max = scroller.scrollWidth - scroller.clientWidth;
          var pos = Math.abs(sl);
          prev.hidden = max <= 1 || pos <= 1;
          next.hidden = max <= 1 || pos >= max - 1;
        };
        // distance from the snap line (after the feature names) to each column's start edge, forward = positive
        var go = function (dir) {
          var r = scroller.getBoundingClientRect();
          var line = parseFloat(getComputedStyle(scroller).scrollPaddingInlineStart) || 0;
          var d = $('.cmp-cta-row .cmp-cell', scroller).map(function (c) {
            var b = c.getBoundingClientRect();
            return rtl ? (r.right - line) - b.right : b.left - (r.left + line);
          });
          var t = dir > 0
            ? d.filter(function (x) { return x > 1; }).sort(function (a, b) { return a - b; })[0]
            : d.filter(function (x) { return x < -1; }).sort(function (a, b) { return b - a; })[0];
          if (t != null) scroller.scrollBy({ left: rtl ? -t : t, behavior: 'smooth' });
        };
        scroller.addEventListener('scroll', sync, { passive: true });
        window.addEventListener('resize', fitColumns);
        document.querySelector('.cmp').addEventListener('toggle', fitColumns);
        prev.addEventListener('click', function () { go(-1); });
        next.addEventListener('click', function () { go(1); });
        fitColumns();
        sync();
        if (document.fonts) document.fonts.ready.then(fitColumns);

        // feature help: bubble on hover/focus (desktop), modal on tap (mobile)
        var tip = document.getElementById('cmpTip');
        var dlg = document.querySelector('.cmp-dlg');
        var showTip = function (b) {
          if (mobile.matches) return;
          tip.textContent = b.dataset.tip;
          tip.hidden = false;
          b.setAttribute('aria-describedby', 'cmpTip');
          var r = b.getBoundingClientRect();
          var w = tip.offsetWidth;
          var x = Math.min(Math.max(8, r.left + r.width / 2 - w / 2), window.innerWidth - w - 8);
          tip.style.left = x + 'px';
          tip.style.top = (r.bottom + 8) + 'px';
        };
        var hideTip = function (b) { tip.hidden = true; b.removeAttribute('aria-describedby'); };
        $('.cmp-info').forEach(function (b) {
          b.addEventListener('mouseenter', function () { showTip(b); });
          b.addEventListener('focus', function () { showTip(b); });
          b.addEventListener('mouseleave', function () { hideTip(b); });
          b.addEventListener('blur', function () { hideTip(b); });
          b.addEventListener('click', function () {
            if (!mobile.matches) return;
            dlg.querySelector('.cmp-dlg-text').textContent = b.dataset.tip;
            dlg.showModal();
          });
        });
        window.addEventListener('scroll', function () { tip.hidden = true; }, { passive: true });
        scroller.addEventListener('scroll', function () { tip.hidden = true; }, { passive: true });
        dlg.querySelector('.cmp-dlg-x').addEventListener('click', function () { dlg.close(); });
        dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
      }

      // FAQ accordion
      $('.faq-q').forEach(function (q) {
        q.addEventListener('click', function () {
          var open = q.parentElement.classList.toggle('open');
          q.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
      });
    })();
  </script>
@endpush

{{-- Unified login entry for the tenant landing page.
     One trigger replaces the old panel / portal / provider buttons.
     Usage: @include('themes.tenant-landing.partials.login-menu', ['size' => 'sm'])
--}}
@php
    $providerPluralLabel = $providerPluralLabel ?? 'ارائهدهندگان';
    $size = $size ?? 'sm';
    $variant = $variant ?? 'secondary';
    $label = trim((string) ($label ?? 'ورود')) ?: 'ورود';

    $staffLoginUrl = $staffLoginUrl ?? (\Illuminate\Support\Facades\Route::has('login') ? route('login') : null);
    $portalLoginUrl = $portalLoginUrl ?? (\Illuminate\Support\Facades\Route::has('client.login') ? route('client.login') : null);
    $clientUser = $clientUser ?? auth('client')->user();
    $portalDashboardUrl = $portalDashboardUrl ?? (\Illuminate\Support\Facades\Route::has('client.dashboard') ? route('client.dashboard') : null);

    $staffSignedIn = auth()->check();
    $staffTarget = ($staffSignedIn && \Illuminate\Support\Facades\Route::has('user.dashboard'))
        ? route('user.dashboard')
        : $staffLoginUrl;
    $portalTarget = ($clientUser && $portalDashboardUrl) ? $portalDashboardUrl : $portalLoginUrl;

    $userIcon = 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z';
    $staffIcon = 'M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1';

    $links = collect([
        $staffTarget ? [
            'label' => $staffSignedIn ? 'پنل من' : 'پنل کارکنان و ' . $providerPluralLabel,
            'description' => $staffSignedIn ? 'مدیریت سامانه و سرویس‌ها' : 'مدیریت نوبت‌ها، پروندهها و سرویس‌ها',
            'url' => $staffTarget,
            'icon' => $staffIcon,
        ] : null,
        $portalTarget ? [
            'label' => $clientUser ? 'پرتال من' : 'پرتال مراجعین',
            'description' => $clientUser ? 'نوبت‌ها، فاکتورها و تراکنشهای من' : 'رزرو، پیگیری نوبت و پرداخت آنلاین',
            'url' => $portalTarget,
            'icon' => $userIcon,
        ] : null,
    ])->filter()->values();

    $triggerSize = match ($size) {
        'lg' => 'h-12 px-6 text-sm',
        'md' => 'h-11 px-5 text-sm',
        default => 'h-11 px-4 text-sm',
    };
    $triggerIcon = in_array($size, ['md', 'lg'], true) ? 'size-5' : 'size-4';
    $triggerClasses = $variant === 'primary'
        ? 'bg-(--portal-primary) text-(--portal-on-primary) font-semibold hover:bg-(--portal-primary-strong)'
        : 'bg-gray-100 text-gray-800 font-medium hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700';
@endphp

@if($links->isNotEmpty())
    @if($links->count() === 1)
        <x-portal.button :href="$links->first()['url']" :variant="$variant" :size="$size" :icon="$links->first()['icon']">
            {{ $label }}
        </x-portal.button>
    @else
        <x-portal.dropdown placement="bottom-end" width="w-72" trigger-label="منوی ورود به سامانه">
            <x-slot:trigger>
                <span class="inline-flex {{ $triggerSize }} items-center justify-center gap-1.5 rounded-full outline-none transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900 {{ $triggerClasses }}">
                    <svg class="{{ $triggerIcon }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $userIcon }}"/></svg>
                    <span>{{ $label }}</span>
                    <svg class="size-3 shrink-0 opacity-60 transition-transform duration-200" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </span>
            </x-slot:trigger>

            <div class="px-3 pb-1 pt-2 text-[11px] font-medium text-gray-500 dark:text-gray-400">نوع حساب را انتخاب کنید</div>
            @foreach($links as $link)
                <x-portal.dropdown-item :href="$link['url']" :icon="$link['icon']" :description="$link['description']">
                    {{ $link['label'] }}
                </x-portal.dropdown-item>
            @endforeach
        </x-portal.dropdown>
    @endif
@endif

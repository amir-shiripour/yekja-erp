{{-- منوی کناری: phones get a floating glass bar at the bottom (main pages with labels + the quick-access button); from lg up a column on the right that grows OVER the page
     on hover or keyboard focus. The page never moves.
     Item background comes from --item-bg so only the column holds the state. Items, user and status color: App\View\Components\ClientPortal\Shell --}}
@php
    // phone: icon + label pills (current = small glass pill inside the glass bar); lg: the round column items as before
    $itemClass = 'flex h-10 shrink-0 items-center gap-1.5 overflow-hidden rounded-full px-3 transition-colors focus-visible:ring-2 focus-visible:ring-inset lg:w-full lg:gap-0 lg:px-0';
    $idle      = 'text-gray-700 max-lg:bg-transparent bg-white hover:bg-(--portal-tint)/40 focus-visible:ring-(--portal-primary) dark:text-gray-300 dark:lg:bg-gray-900';
    $current   = 'bg-(--portal-tint) text-(--portal-tint-ink) focus-visible:ring-(--portal-tint-ink) portal-glass-pill max-lg:text-gray-900 dark:max-lg:text-gray-100';
    $iconClass = 'size-5 shrink-0 lg:mx-3';
    // phones (< 560px): only the current item keeps its label, so the bar + quick-access button fit
    $labelClass = 'whitespace-nowrap text-xs font-semibold max-[559px]:[a:not([aria-current])>&]:sr-only lg:pe-4 lg:text-sm lg:font-medium';
    $logoutIcon = 'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1';
@endphp
<nav aria-label="منوی اصلی"
     class="{{ $detail ? 'max-lg:hidden' : '' }} group/dock fixed inset-x-3 bottom-4 z-40 mx-auto flex w-max max-w-[calc(100%-1.5rem)] items-center gap-2 [--item-bg:transparent]
            lg:inset-x-auto lg:start-4 lg:inset-y-4 lg:m-0 lg:w-19 lg:max-w-none lg:flex-col lg:items-stretch lg:gap-0 lg:overflow-hidden lg:rounded-[2.375rem] lg:bg-white lg:p-4 lg:shadow-(--portal-shadow) dark:lg:bg-gray-900 lg:[--item-bg:var(--portal-field)]
            lg:transition-[width,box-shadow] lg:duration-300
            lg:hover:w-64 lg:hover:shadow-2xl lg:hover:[--item-bg:transparent]
            lg:has-[:focus-visible]:w-64 lg:has-[:focus-visible]:shadow-2xl lg:has-[:focus-visible]:[--item-bg:transparent]">
    {{-- جای لوگو + عنوان پنل --}}
    <div class="hidden lg:mb-6 lg:flex lg:items-center lg:gap-3 lg:overflow-hidden">
        @if(!empty($portalLogoUrl))
            <img src="{{ $portalLogoUrl }}" alt="{{ $portalTitle }}" class="size-11 shrink-0 rounded-full object-cover bg-white shadow-(--portal-shadow)">
        @else
            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-(--portal-primary) text-(--portal-on-primary) shadow-(--portal-shadow)" role="img" aria-label="لوگو">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/></svg>
            </span>
        @endif
        <div class="flex min-w-0 flex-col whitespace-nowrap max-lg:sr-only lg:opacity-0 lg:transition-[opacity,max-width,width] lg:duration-300 lg:group-hover/dock:opacity-100 lg:group-has-[:focus-visible]/dock:opacity-100">
            <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $portalTitle }}</p>
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $portalSubtitle }}</span>
        </div>
    </div>

    {{-- phone: the glass pill holding the items --}}
    <div class="flex gap-1 rounded-full p-1.5 portal-glass max-lg:h-auto
                lg:mb-auto lg:flex-col lg:gap-2.5 lg:rounded-none lg:p-0">
        @foreach($items as $item)
            <a href="{{ $item['url'] }}" @class([$itemClass, $item['current'] ? $current : $idle, 'max-lg:hidden' => !$item['phone']]) @if($item['current']) aria-current="page" @endif>
                <svg class="{{ $iconClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/></svg>
                @if($item['short'] !== $item['label'])
                    <span class="{{ $labelClass }} lg:hidden">{{ $item['short'] }}</span>
                    <span class="{{ $labelClass }} max-lg:hidden">{{ $item['label'] }}</span>
                @else
                    <span class="{{ $labelClass }}">{{ $item['label'] }}</span>
                @endif
            </a>
        @endforeach
    </div>


    {{-- phone: «دسترسی سریع»: the same x-portal.dropdown as the desktop header, opening upward from the bolt button (bolt ↔ ×).
         Same list as the header (partials/quick-links, App\View\Components\ClientPortal\Shell::$quickLinks) --}}
    <x-portal.dropdown class="shrink-0 lg:hidden" placement="top-end" width="w-72" trigger-label="دسترسی سریع"
                       trigger-class="relative grid size-14 place-items-center rounded-full bg-(--portal-primary) text-(--portal-on-primary) shadow-[0_10px_30px_-10px_rgb(0_0_0/.5)] transition-colors hover:bg-(--portal-primary-strong) focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2">
        <x-slot:trigger>
                <svg class="size-6 transition duration-200" :class="open && 'scale-50 opacity-0'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                <svg class="absolute size-6 scale-50 opacity-0 transition duration-200" :class="open && 'scale-100 opacity-100'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </x-slot:trigger>
        @include('themes.client-portal.partials.quick-links')
    </x-portal.dropdown>

    {{-- کاربر (فقط دسکتاپ؛ در موبایل در منوی آواتار سربرگ): آواتار با نقطه وضعیت + نام، نام کاربری و خروج وقتی منو باز است --}}
    <div class="flex items-center gap-1 max-lg:hidden lg:mt-6">
        @if($showLogout)
            <form method="POST" action="{{ route('client.logout') }}" class="contents">
                @csrf
                <button type="submit" aria-label="خروج از حساب" title="خروج از حساب"
                        class="grid size-10 shrink-0 place-items-center rounded-full text-gray-500 transition-colors hover:bg-red-50 hover:text-red-600 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-red-600 lg:w-0 lg:overflow-hidden lg:group-hover/dock:w-10 lg:group-has-[:focus-visible]/dock:w-10 lg:opacity-0 lg:transition-[opacity,max-width,width] lg:duration-300 lg:group-hover/dock:opacity-100 lg:group-has-[:focus-visible]/dock:opacity-100">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $logoutIcon }}"/></svg>
                </button>
            </form>
        @endif
        <a href="{{ route('client.profile.show') }}" @if($profileCurrent) aria-current="page" @endif
           @class(['flex min-w-0 flex-1 items-center justify-end gap-3 rounded-full lg:gap-0 transition-colors focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-(--portal-primary)'])>
            <span class="flex min-w-0 flex-col whitespace-nowrap max-lg:sr-only lg:max-w-0 lg:overflow-hidden lg:group-hover/dock:me-3 lg:group-hover/dock:max-w-40 lg:group-has-[:focus-visible]/dock:me-3 lg:group-has-[:focus-visible]/dock:max-w-40 lg:opacity-0 lg:transition-[opacity,max-width,margin] lg:duration-300 lg:group-hover/dock:opacity-100 lg:group-has-[:focus-visible]/dock:opacity-100">
                <span class="truncate text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $client?->full_name ?: $client?->username }}</span>
                <span class="truncate text-xs text-gray-500 dark:text-gray-400" dir="ltr">{{ $client?->username }}</span>
                @if($showStatusBadge)
                    <span class="sr-only">وضعیت حساب: {{ $statusLabel }}</span>
                @endif
            </span>
            <span class="relative grid size-10 shrink-0 place-items-center rounded-full bg-gray-200 text-gray-900 lg:me-1 dark:bg-gray-800 dark:text-gray-100">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                @if($showStatusBadge)
                    <span class="absolute top-0 end-0 size-2.5 rounded-full ring-2 ring-white dark:ring-gray-900 {{ $statusDot }}" title="وضعیت حساب: {{ $statusLabel }}"></span>
                @endif
            </span>
        </a>
    </div>
</nav>

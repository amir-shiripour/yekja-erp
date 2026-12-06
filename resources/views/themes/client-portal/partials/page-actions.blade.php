{{-- کنار عنوان هر صفحه (دسکتاپ و موبایل): حالت شب، اعلان‌ها، دسترسی سریع (فقط دسکتاپ) و آواتار با منوی حساب (فقط موبایل).
     داده‌ها از App\View\Components\ClientPortal\Shell. اعلان‌ها از اسلات پیش‌فرض <x-client-portal.shell> هر صفحه (فعلا بدون منطق جدید) --}}
@php($hasNotifications = $slot->hasActualContent())
<div class="flex shrink-0 items-center gap-2">
    {{-- دسترسی سریع (دسکتاپ): x-portal.dropdown. آیتم‌ها و شرط‌ها در کلاس Shell --}}
    @if($showQuickAccess)
        <x-portal.dropdown class="max-lg:hidden" width="w-72"
                           trigger-class="flex h-10 items-center gap-2 rounded-full bg-(--portal-primary) px-3 text-[13px] font-semibold text-(--portal-on-primary) transition-colors hover:bg-(--portal-primary-strong) focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 sm:px-4">
            <x-slot:trigger>
                <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                <span class="max-sm:sr-only">دسترسی سریع</span>
                <svg class="size-3 shrink-0 transition-transform duration-200 max-sm:hidden" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </x-slot:trigger>
            @include('themes.client-portal.partials.quick-links')
        </x-portal.dropdown>
    @endif
        {{-- حالت شب: only on dark-ready pages (Shell $dark) and when allowThemeToggle is true --}}
        @if($dark && $allowThemeToggle)
            <button type="button" x-data="{ on: document.documentElement.classList.contains('dark') }"
                    @click="on = !on; document.documentElement.classList.toggle('dark', on); try { localStorage.setItem('theme', on ? 'dark' : 'light') } catch (e) {}"
                    :aria-pressed="on.toString()" aria-pressed="false" aria-label="حالت شب" title="حالت شب"
                    class="grid size-9 place-items-center rounded-full bg-white text-gray-700 shadow-(--portal-shadow) transition-colors hover:text-gray-950 focus-visible:ring-2 focus-visible:ring-(--portal-primary) lg:size-10 dark:bg-gray-900 dark:text-gray-200 dark:hover:text-white">
                <svg x-show="!on" class="size-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                <svg x-show="on" x-cloak class="size-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            </button>
        @endif
        {{-- اعلان‌ها: با هاور یا فوکوس باز می‌شود. محتوا از اسلات <x-client-portal.shell> هر صفحه می‌آید (فعلا بدون منطق جدید) --}}
        <div class="group/notif relative">
            <button type="button" aria-label="اعلان‌ها" aria-haspopup="true" aria-controls="portal-notifications"
                    class="grid size-9 place-items-center rounded-full bg-white lg:size-10 text-gray-700 shadow-(--portal-shadow) transition-colors hover:text-gray-950 dark:bg-gray-900 dark:text-gray-200 dark:hover:text-white focus-visible:ring-2 focus-visible:ring-(--portal-primary)">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                @if($hasNotifications)
                    <span class="absolute left-0 top-0 size-2 rounded-full bg-red-700 ring-2 ring-white dark:ring-gray-900 md:left-0.5 md:top-0.5 md:size-2.5"></span>
                    <span class="sr-only">(اعلان جدید)</span>
                @endif
            </button>
            {{-- pt-2 bridges the gap so the box stays open while the pointer moves into it --}}
            <div id="portal-notifications" role="region" aria-label="اعلان‌ها"
                 class="invisible absolute end-0 top-full z-50 w-80 max-w-[calc(100vw-2rem)] opacity-0 transition-[opacity,translate] duration-200 -translate-y-1
                        group-hover/notif:visible group-hover/notif:translate-y-0 group-hover/notif:opacity-100
                        group-focus-within/notif:visible group-focus-within/notif:translate-y-0 group-focus-within/notif:opacity-100">
                <div class="rounded-3xl bg-white p-5 shadow-2xl dark:bg-gray-900">
                    <div class="flex gap-1">
                        <p class="pb-2 text-base font-bold text-gray-900 dark:text-gray-100">اعلان‌ها</p>
                    </div>
                    @if($hasNotifications)
                        <div class="space-y-2">{{ $slot }}</div>
                    @else
                        <x-portal.empty-state title="اعلان تازه‌ای ندارید" icon="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    @endif
                </div>
            </div>
        </div>

        {{-- موبایل: آواتار با نقطه وضعیت؛ منوی آن پروفایل و خروج را دارد (در دسکتاپ این دو در منوی کناری هستند) --}}
        <x-portal.dropdown class="lg:hidden" width="w-60" :trigger-label="'حساب کاربری: ' . ($client?->full_name ?: $client?->username)"
                           trigger-class="relative grid size-9 place-items-center rounded-full bg-white text-gray-900 shadow-(--portal-shadow) transition-colors dark:bg-gray-900 dark:text-gray-100 focus-visible:ring-2 focus-visible:ring-(--portal-primary)">
            <x-slot:trigger>
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                @if($showStatusBadge)
                    <span class="absolute top-0 end-0 size-2 rounded-full ring-2 ring-white dark:ring-gray-900 {{ $statusDot }}" title="وضعیت حساب: {{ $statusLabel }}"></span>
                @endif
            </x-slot:trigger>
            <div class="px-3 pb-2 pt-1.5">
                <p class="truncate text-sm font-semibold text-gray-900 mb-1 dark:text-gray-100">{{ $client?->full_name ?: $client?->username }}</p>
                <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $client?->username }}</p>
                @if($showStatusBadge)
                    <p class="mt-3 flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400"><span class="size-2 rounded-full {{ $statusDot }}" aria-hidden="true"></span>وضعیت حساب: {{ $statusLabel }}</p>
                @endif
            </div>
            <x-portal.dropdown-item :href="route('client.profile.show')" :aria-current="$profileCurrent ? 'page' : null"
                                    icon="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z">پروفایل من</x-portal.dropdown-item>
            @if($showLogout)
                <form method="POST" action="{{ route('client.logout') }}">
                    @csrf
                    <x-portal.dropdown-item type="submit" danger icon="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1">خروج از حساب</x-portal.dropdown-item>
                </form>
            @endif
        </x-portal.dropdown>
</div>

@if($hasNotifications)
    {{-- مودال موقت اعلان‌ها (HeroUI modal): هنگام ورود، یک بار در هر نشست مرورگر، همان محتوای جعبه اعلان را نشان می‌دهد.
         با آمدن منطق واقعی اعلان‌ها حذف/جایگزین می‌شود --}}
    <div x-data="{ open: $persist(true).as('portal-notice-modal').using(sessionStorage) }"
         x-show="open" x-cloak
         @portal-notice-close.window="open = false" @keydown.escape.window="open = false"
         class="fixed inset-0 z-60 grid place-items-center p-4">
        <div x-show="open" x-transition.opacity @click="open = false" class="absolute inset-0 bg-black/40 backdrop-blur-sm" aria-hidden="true"></div>
        <div x-show="open" x-trap.noscroll="open" data-notice-modal
             x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 scale-95"
             x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="opacity-0 scale-95"
             role="dialog" aria-modal="true" aria-labelledby="portal-notice-title"
             class="relative w-full max-w-md rounded-3xl bg-white shadow-2xl dark:bg-gray-900">
            <button type="button" @click="open = false" aria-label="بستن"
                    class="absolute end-3 top-3 grid size-8 place-items-center rounded-full text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white focus-visible:ring-2 focus-visible:ring-(--portal-primary)">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            <h2 id="portal-notice-title" class="p-5 pb-2 text-lg font-semibold text-gray-900 dark:text-gray-100">اعلان‌ها</h2>
            <div class="space-y-2 px-6 pb-6 pt-3">{{ $slot }}</div>
        </div>
    </div>
@endif

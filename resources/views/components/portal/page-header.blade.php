{{-- Top of every portal page in one line: renders the shell (side menu, phone bar, tokens, toast) and puts the title with an optional
     back arrow on the start side; the shell adds night mode, notifications, quick access (desktop) and the account menu (phone) on the end side.
     back = URL for the arrow, dark = the page is styled for dark mode. Default slot = notification content (passed to the shell). --}}
@props(['title', 'back' => null, 'dark' => false])
<x-client-portal.shell :dark="$dark">
    <x-slot:header>
        <h1 class="flex items-center gap-3 text-base font-bold text-gray-900 md:text-2xl dark:text-white">
            @if($back)
                <a href="{{ $back }}" aria-label="بازگشت" class="grid size-8 shrink-0 place-items-center rounded-full bg-white text-gray-700 shadow-(--portal-shadow) transition-colors hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </a>
            @endif
            {{ $title }}
        </h1>
    </x-slot:header>
    {{ $slot }}
</x-client-portal.shell>

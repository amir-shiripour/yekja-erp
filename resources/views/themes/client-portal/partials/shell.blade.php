{{-- Everything every portal page shares. Rendered by App\View\Components\ClientPortal\Shell via <x-client-portal.shell>.
     Slots: header (the page title block), default (notification content) --}}
@include('themes.client-portal.partials.tokens')
@if($dark)
    {{-- dark-ready page: same 'theme' key as the admin panel (dark / light, otherwise the system setting). Runs before the page paints --}}
    <script>try { const t = localStorage.getItem('theme'); document.documentElement.classList.toggle('dark', t === 'dark' || (t !== 'light' && matchMedia('(prefers-color-scheme: dark)').matches)); } catch (e) {}</script>
@endif
<style>
    /* the shared layout's header is hidden (its logout now lives in the side menu) and its width cap is lifted.
       The page keeps room for the closed menu: the column on lg, the bottom bar on phones (via the footer).
       These target the layout's own elements, so they can't be classes. */
    body {background-color: var(--color-bg)}
    body > div > header { display: none; }
    body > div > footer { background: transparent;}
    /* the footer text now sits on the page grey, not white: one step darker keeps 4.5:1 */
    body > div > footer p { color: var(--color-gray-600); }
    :root.dark body > div > footer p { color: var(--color-gray-400); }
    main > div.max-w-7xl { max-width: none; }
    @media (min-width: 1024px) { main > div.max-w-7xl { padding-inline-start: 7.5rem; } }
    :root.dark body {background-color: var(--color-gray-950)}
    /* phones: no footer (it sat between the sticky bars); main keeps room for the bottom bar, detail pages have none */
    @media (max-width: 1023px) {
        body > div > footer { display: none; }
        @unless($detail) body > div > main { padding-bottom: 6rem; } @endunless
    }
</style>
<x-portal.toast />
@include('themes.client-portal.partials.glass')
@include('themes.client-portal.partials.side-menu')
{{-- سربرگ هر صفحه: عنوان صفحه (اسلات header) و دکمه‌های کنار آن --}}
<div class="mb-6 flex items-end justify-between gap-3 lg:mb-8">
    <div class="min-w-0 flex-1">{{ $header ?? '' }}</div>
    @include('themes.client-portal.partials.page-actions')
</div>

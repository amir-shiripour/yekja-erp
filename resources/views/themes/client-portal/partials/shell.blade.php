@include('themes.client-portal.partials.tokens')
@if($dark)
    <script>try {
            const t = localStorage.getItem('theme');
            const def = @js($defaultThemeMode ?? 'system');
            const mode = (t === 'dark' || t === 'light') ? t : def;
            document.documentElement.classList.toggle('dark', mode === 'dark' || (mode === 'system' && matchMedia('(prefers-color-scheme: dark)').matches));
        } catch (e) {
        }</script>
@endif
<style>
    body {
        background-color: var(--color-bg)
    }

    body > div > header {
        display: none;
    }

    body > div > footer {
        background: transparent;
        @if(empty($appearance['show_footer']))  display: none;
    @endif
    }

    body > div > footer p {
        color: var(--color-gray-600);
    }

    :root.dark body > div > footer p {
        color: var(--color-gray-400);
    }

    main > div.max-w-7xl {
        max-width: none;
    }

    @media (min-width: 1024px) {
        main > div.max-w-7xl {
            padding-inline-start: 7.5rem;
        }
    }

    :root.dark body {
        background-color: var(--color-gray-950)
    }

    @media (max-width: 1023px) {
        body > div > footer {
            display: none;
        }

        @unless($detail) body > div > main {
            padding-bottom: 6rem;
        }

    @endunless

    }
</style>
<x-portal.toast/>
@if($glassDockEnabled)
    @include('themes.client-portal.partials.glass')
@endif
@include('themes.client-portal.partials.side-menu')
<div class="mb-6 flex items-end justify-between gap-3 lg:mb-8">
    <div class="min-w-0 flex-1">{{ $header ?? '' }}</div>
    @include('themes.client-portal.partials.page-actions')
</div>

@if(!empty($announcement['enabled']))
    @php
        $annStyles = match($announcement['variant'] ?? 'info') {
            'success' => 'bg-emerald-50/90 border-emerald-200/80 text-emerald-900 dark:bg-emerald-950/40 dark:border-emerald-800/60 dark:text-emerald-100',
            'warning' => 'bg-amber-50/90 border-amber-200/80 text-amber-900 dark:bg-amber-950/40 dark:border-amber-800/60 dark:text-amber-100',
            'danger'  => 'bg-rose-50/90 border-rose-200/80 text-rose-900 dark:bg-rose-950/40 dark:border-rose-800/60 dark:text-rose-100',
            default   => 'bg-white border-gray-200/70 text-gray-900 dark:bg-gray-900 dark:border-gray-800 dark:text-gray-100',
        };
    @endphp
    <div x-data="{ shown: true }" x-show="shown" x-cloak
         class="mb-6 rounded-3xl border p-4 sm:p-5 shadow-(--portal-shadow) {{ $annStyles }}">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1 space-y-1">
                @if(!empty($announcement['title']))
                    <p class="text-sm font-semibold">{{ $announcement['title'] }}</p>
                @endif
                @if(!empty($announcement['body']))
                    <p class="text-xs leading-relaxed opacity-85">{{ $announcement['body'] }}</p>
                @elseif(empty($announcement['title']))
                    <p class="text-sm font-semibold">اطلاعیه سیستم</p>
                @endif
                @if(!empty($announcement['cta_label']) && !empty($announcement['cta_url']))
                    <div class="pt-2">
                        <a href="{{ $announcement['cta_url'] }}"
                           class="inline-flex items-center gap-1.5 rounded-full bg-(--portal-primary) px-4 py-1.5 text-xs font-semibold text-(--portal-on-primary) hover:bg-(--portal-primary-strong) transition-colors">
                            <span>{{ $announcement['cta_label'] }}</span>
                        </a>
                    </div>
                @endif
            </div>
            @if(!empty($announcement['dismissible']))
                <button type="button" @click="shown = false" aria-label="بستن اطلاعیه"
                        class="grid size-8 shrink-0 place-items-center rounded-full hover:bg-black/5 dark:hover:bg-white/10 transition-colors cursor-pointer">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            @endif
        </div>
    </div>
@endif

@if(!empty($support['enabled']))
    <div x-data="{ supportOpen: false }" class="fixed bottom-24 end-4 lg:bottom-6 lg:end-6 z-40">
        <button type="button" @click="supportOpen = !supportOpen"
                class="flex items-center gap-2 rounded-full bg-(--portal-primary) px-4 py-2.5 text-xs font-semibold text-(--portal-on-primary) shadow-xl hover:bg-(--portal-primary-strong) transition-all cursor-pointer">
            <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
            </svg>
            <span>{{ $support['label'] ?? 'پشتیبانی آنلاین' }}</span>
        </button>
        <div x-show="supportOpen" x-cloak @click.outside="supportOpen = false"
             class="absolute bottom-full end-0 mb-2 w-72 rounded-3xl bg-white dark:bg-gray-900 p-4 shadow-2xl border border-gray-200/70 dark:border-gray-800 space-y-2.5">
            <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                <span
                    class="text-xs font-semibold text-gray-900 dark:text-gray-100">{{ $support['label'] ?? 'پشتیبانی آنلاین' }}</span>
                @if(!empty($support['hours']))
                    <span class="text-[11px] text-gray-500 dark:text-gray-400">{{ $support['hours'] }}</span>
                @endif
            </div>
            @if(!empty($support['phone']))
                <a href="tel:{{ $support['phone'] }}"
                   class="flex items-center justify-between rounded-2xl px-3 py-2 text-xs font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800">
                    <span>تماس تلفنی</span>
                    <span class="font-mono dir-ltr">{{ $support['phone'] }}</span>
                </a>
            @endif
            @if(!empty($support['whatsapp']))
                <a href="{{ str_starts_with($support['whatsapp'], 'http') ? $support['whatsapp'] : 'https://wa.me/' . preg_replace('/\D+/', '', $support['whatsapp']) }}"
                   target="_blank" rel="noopener"
                   class="flex items-center justify-between rounded-2xl px-3 py-2 text-xs font-medium text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/30">
                    <span>واتساپ</span>
                    <span>گفتگوی مستقیم</span>
                </a>
            @endif
            @if(!empty($support['telegram']))
                <a href="{{ str_starts_with($support['telegram'], 'http') ? $support['telegram'] : 'https://t.me/' . ltrim($support['telegram'], '@') }}"
                   target="_blank" rel="noopener"
                   class="flex items-center justify-between rounded-2xl px-3 py-2 text-xs font-medium text-sky-700 dark:text-sky-400 hover:bg-sky-50 dark:hover:bg-sky-950/30">
                    <span>تلگرام</span>
                    <span>ارسال پیام</span>
                </a>
            @endif
            @if(!empty($support['email']))
                <a href="mailto:{{ $support['email'] }}"
                   class="flex items-center justify-between rounded-2xl px-3 py-2 text-xs font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800">
                    <span>ایمیل</span>
                    <span class="font-mono dir-ltr truncate max-w-[150px]">{{ $support['email'] }}</span>
                </a>
            @endif
            @if(empty($support['phone']) && empty($support['whatsapp']) && empty($support['telegram']) && empty($support['email']))
                <p class="text-xs text-gray-500 dark:text-gray-400 py-1">راه‌های ارتباطی پشتیبانی هنوز در تنظیمات ثبت
                    نشده‌اند.</p>
            @endif
        </div>
    </div>
@endif

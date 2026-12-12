{{--
    ⋮ actions dropdown for a package (index cards + show hero).
    Same pattern as the tenants table ⋮ menu: fixed + teleported so card/overflow never clips it.
    Params: $pkg, $statusClick (Alpine expr), $deleteClick (Alpine expr), $showView (bool, default true), $provisionClick (Alpine expr, optional)
--}}
@php $showView = $showView ?? true; $provisionClick = $provisionClick ?? null; @endphp
<div class="relative inline-flex items-center shrink-0"
     x-data="{
         open: false,
         coords: { top: 0, left: 0 },
         toggle(el) {
             if (this.open) { this.open = false; return; }
             const rect = el.getBoundingClientRect();
             const menuWidth = 208;
             const menuHeight = {{ $provisionClick ? 230 : 190 }};
             const margin = 6;
             const spaceBelow = window.innerHeight - rect.bottom;
             let top = (spaceBelow >= menuHeight + margin || spaceBelow >= rect.top)
                 ? (rect.bottom + margin)
                 : (rect.top - menuHeight - margin);
             let left = rect.left;
             if (left + menuWidth > window.innerWidth - 12) { left = window.innerWidth - menuWidth - 12; }
             if (left < 12) { left = 12; }
             this.coords = { top: Math.round(top), left: Math.round(left) };
             this.open = true;
         }
     }">
    <x-ui.action-button x-on:click.stop="toggle($el)" title="سایر اقدامات" aria-label="سایر اقدامات" aria-haspopup="menu" x-bind:aria-expanded="open">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"/>
        </svg>
    </x-ui.action-button>

    <template x-teleport="body">
        <div x-show="open"
             role="menu"
             @click.outside="open = false"
             @scroll.window.capture="open = false"
             @resize.window="open = false"
             @keydown.escape.window="open = false"
             x-transition:enter="transition ease-out duration-100"
             x-transition:enter-start="transform opacity-0 scale-95"
             x-transition:enter-end="transform opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-75"
             x-transition:leave-start="transform opacity-100 scale-100"
             x-transition:leave-end="transform opacity-0 scale-95"
             :style="'top: ' + coords.top + 'px; left: ' + coords.left + 'px;'"
             style="display: none;"
             dir="rtl"
             class="fixed w-52 rounded-2xl bg-white dark:bg-gray-800 border border-gray-200/90 dark:border-gray-700/80 shadow-2xl py-1.5 z-[99999] text-xs font-bold divide-y divide-gray-100 dark:divide-gray-700/60">
            @if($provisionClick)
                <div class="py-1">
                    <button type="button" role="menuitem" @click="open = false; {{ $provisionClick }}"
                            class="w-full flex items-center gap-2 px-3.5 py-2 text-start text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 transition-colors cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"/></svg>
                        <span>ساخت فوری سامانه با این پکیج</span>
                    </button>
                </div>
            @endif
            <div class="py-1">
                @if($showView)
                    <a href="{{ route('reseller.packages.show', $pkg->id) }}" role="menuitem"
                       class="flex items-center gap-2 px-3.5 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/60 transition-colors">
                        <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>مشاهده جزئیات پکیج</span>
                    </a>
                @endif
                <a href="{{ route('reseller.packages.edit', $pkg->id) }}" role="menuitem"
                   class="flex items-center gap-2 px-3.5 py-2 text-amber-700 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/40 transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                    <span>ویرایش پکیج</span>
                </a>
                <button type="button" role="menuitem" @click="open = false; {{ $statusClick }}"
                        class="w-full flex items-center gap-2 px-3.5 py-2 text-start transition-colors cursor-pointer {{ $pkg->isActive() ? 'text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/60' : 'text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40' }}">
                    @if($pkg->isActive())
                        <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>غیرفعال‌سازی</span>
                    @else
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>فعال‌سازی مجدد</span>
                    @endif
                </button>
            </div>
            <div class="py-1">
                <button type="button" role="menuitem" @click="open = false; {{ $deleteClick }}"
                        class="w-full flex items-center gap-2 px-3.5 py-2 text-start text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span>حذف پکیج</span>
                </button>
            </div>
        </div>
    </template>
</div>

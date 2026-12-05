{{-- Bank card: a plain near-black card with a soft shine that follows the pointer and a slight tilt. Smaller on short screens.
     No expiry date. Card number on the face; account and IBAN under the card. All copy buttons are the tiny morphing ones. --}}
@props(['bank' => 'بانک', 'owner' => '', 'card' => '', 'account' => '', 'iban' => ''])
<div {{ $attributes }}>
    <div x-data="{ mx: 50, my: 50, rx: 0, ry: 0,
                   move(e) { if (matchMedia('(prefers-reduced-motion: reduce)').matches) return; const r = this.$el.getBoundingClientRect();
                             const x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
                             this.mx = x * 100; this.my = y * 100; this.rx = (0.5 - y) * 10; this.ry = (x - 0.5) * 14; },
                   leave() { this.mx = 50; this.my = 50; this.rx = 0; this.ry = 0; } }"
         @pointermove="move($event)" @pointerleave="leave()" class="mx-auto w-full [perspective:900px] ">
        <div class="relative w-full overflow-hidden rounded-[22px] bg-[#0b0b0c] p-5 ring-1 ring-inset ring-white/10 text-white shadow-xl transition-transform duration-200 ease-out"
             :style="`transform: rotateX(${rx}deg) rotateY(${ry}deg)`">
            {{-- shine: a soft white glare that follows the pointer (no colour foil) --}}
            <div class="pointer-events-none absolute inset-0" aria-hidden="true" :style="`background: radial-gradient(circle at ${mx}% ${my}%, rgb(255 255 255 / .14), transparent 50%)`"></div>

            <div class="relative flex flex-col gap-12 justify-between">
                <div class="flex items-start justify-between gap-3">
                    <span class="text-sm font-semibold">{{ $bank }}</span>
                    {{-- chip --}}
                    <span class="h-7 w-9 rounded-md bg-[linear-gradient(135deg,#e8d9a8,#b99b55)] opacity-90" aria-hidden="true"></span>
                </div>
                @if(filled($card))
                    <div class="flex items-center justify-between gap-2" dir="ltr">
                        <span class="text-lg font-medium tracking-[.14em] tabular-nums lg:text-xl">{{ implode(' ', str_split($card, 4)) }}</span>
                        <x-portal.copy :text="$card" label="کپی شماره کارت" tone="dark" />
                    </div>
                @endif
                <div class="flex items-end justify-between gap-3">
                    <span class="min-w-0 truncate text-sm font-medium text-white/90">{{ $owner ?: $bank }}</span>
                    <span class="text-xs tracking-widest text-white/50" dir="ltr" aria-hidden="true">DEBIT</span>
                </div>
            </div>
        </div>
    </div>
    @if(filled($account) || filled($iban))
        <dl class="mt-3 divide-y divide-gray-100 rounded-2xl bg-gray-50 px-4 dark:divide-gray-800 dark:bg-gray-800">
            @if(filled($account))<x-portal.fact label="شماره حساب" ltr :copy="$account">{{ $account }}</x-portal.fact>@endif
            @if(filled($iban))<x-portal.fact label="شماره شبا" ltr :copy="'IR' . $iban">IR{{ $iban }}</x-portal.fact>@endif
        </dl>
    @endif
</div>

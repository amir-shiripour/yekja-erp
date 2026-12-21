{{--
    Card/section header links: light x-ui.link-buttons on desktop, one x-ui.kebab-menu on mobile (<640px).
    items: [['label' => …, 'href' => …, 'icon' => 'SVG path for the mobile row', 'tone' => 'indigo']]

    <x-ui.header-actions menu-label="عملیات پکیج‌ها" :items="[['label' => 'مدیریت پکیج ها', 'href' => route('reseller.packages.index'), 'tone' => 'purple']]" />
--}}
@props([
    'items' => [],
    'menuLabel' => 'عملیات بیشتر',
])

@if(count($items))
    <div {{ $attributes->class('flex items-center gap-2 ms-auto') }}>
        @foreach($items as $item)
            <x-ui.link-button class="max-sm:hidden" :href="$item['href'] ?? null" :tone="$item['tone'] ?? 'indigo'">{{ $item['label'] }}</x-ui.link-button>
        @endforeach
        <x-ui.kebab-menu class="sm:hidden" :label="$menuLabel" size="sm">
            @foreach($items as $item)
                <x-portal.dropdown-item :icon="$item['icon'] ?? 'M9 5l7 7-7 7'" :href="$item['href'] ?? null">{{ $item['label'] }}</x-portal.dropdown-item>
            @endforeach
        </x-ui.kebab-menu>
    </div>
@endif

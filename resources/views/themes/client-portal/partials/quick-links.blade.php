{{-- فهرست «دسترسی سریع» به صورت آیتم‌های x-portal.dropdown. هم دکمه سربرگ (دسکتاپ) و هم دکمه نوار پایین (موبایل) از این استفاده می‌کنند. --}}
@foreach($quickLinks as $link)
    <x-portal.dropdown-item :href="$link['url']" :icon="$link['icon']" :description="$link['description']">{{ $link['label'] }}</x-portal.dropdown-item>
@endforeach
@foreach($customQuickLinks ?? [] as $cLink)
    <x-portal.dropdown-item :href="$cLink['url']" :target="!empty($cLink['new_tab']) ? '_blank' : null"
                            icon="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1">
        {{ $cLink['title'] }}
    </x-portal.dropdown-item>
@endforeach
@if($quickPlaceholder)
    <p class="px-3 py-2.5 text-sm text-gray-500 dark:text-gray-400">سایر بخش‌ها...</p>
@endif

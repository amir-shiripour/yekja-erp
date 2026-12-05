{{-- فهرست «دسترسی سریع» به صورت آیتم‌های x-portal.dropdown. هم دکمه سربرگ (دسکتاپ) و هم دکمه سیاه نوار پایین (موبایل) از این استفاده می‌کنند. آیتم‌ها و شرط‌ها در کلاس Shell --}}
@foreach($quickLinks as $link)
    <x-portal.dropdown-item :href="$link['url']" :icon="$link['icon']" :description="$link['description']">{{ $link['label'] }}</x-portal.dropdown-item>
@endforeach
@if($quickPlaceholder)
    {{-- آیتم‌های غیرفعال (Placeholder) --}}
    <p class="px-3 py-2.5 text-sm text-gray-500 dark:text-gray-400">سایر بخش‌ها...</p>
@endif

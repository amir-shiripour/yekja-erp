{{--
    ⋮ actions menu for a package (index cards + show hero).
    Params: $pkg, $statusClick (Alpine expr), $deleteClick (Alpine expr), $showView (bool, default true), $provisionClick (Alpine expr, optional)
--}}
@php $showView = $showView ?? true; $provisionClick = $provisionClick ?? null; @endphp
<x-ui.kebab-menu label="سایر اقدامات" size="sm" width="w-56">
    @if($provisionClick)
        <x-portal.dropdown-item icon="M13 10V3L4 14h7v7l9-11h-7z" x-on:click="{{ $provisionClick }}">ساخت فوری سامانه با این پکیج</x-portal.dropdown-item>
    @endif
    @if($showView)
        <x-portal.dropdown-item icon="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" :href="route('reseller.packages.show', $pkg->id)">مشاهده جزئیات پکیج</x-portal.dropdown-item>
    @endif
    <x-portal.dropdown-item icon="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" :href="route('reseller.packages.edit', $pkg->id)">ویرایش پکیج</x-portal.dropdown-item>
    @if($pkg->isActive())
        <x-portal.dropdown-item icon="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z" x-on:click="{{ $statusClick }}">غیرفعال‌سازی</x-portal.dropdown-item>
    @else
        <x-portal.dropdown-item icon="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z M21 12a9 9 0 11-18 0 9 9 0 0118 0z" x-on:click="{{ $statusClick }}">فعال‌سازی مجدد</x-portal.dropdown-item>
    @endif
    <x-portal.dropdown-item icon="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" :danger="true" x-on:click="{{ $deleteClick }}">حذف پکیج</x-portal.dropdown-item>
</x-ui.kebab-menu>

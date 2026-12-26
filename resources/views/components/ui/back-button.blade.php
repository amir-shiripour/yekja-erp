{{--
    Icon-only back arrow, placed right before the page h1.
    Props: href, label (aria-label + title), guard (bool): route the click through x-ui.leave-confirm (page needs it + data-leave-guard).
    Example: <x-ui.back-button :href="route('reseller.invoices.index')" label="بازگشت به فاکتورها" />
    Example: <x-ui.back-button :href="route('reseller.tenants.show', $id)" label="بازگشت" :guard="true" />
    A page that needs force-leave can override the click: @click.prevent="$dispatch('confirm-leave', { url: $el.href, force: saved })"
--}}
@props(['href', 'label' => 'بازگشت', 'guard' => false])
<a href="{{ $href }}" title="{{ $label }}" aria-label="{{ $label }}"
   {{ $attributes->merge(array_filter([
       'class' => 'ml-2 inline-flex items-center justify-center shrink-0 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors',
       '@click.prevent' => $guard ? "\$dispatch('confirm-leave', { url: \$el.href })" : null,
   ])) }}>
    <svg class="w-4 h-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
</a>

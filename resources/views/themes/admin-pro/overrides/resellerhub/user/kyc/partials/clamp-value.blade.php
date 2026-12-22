{{-- table value on one line; expects $value (string | null) --}}
<span x-data="kycClamp" @click="toggle()" class="flex items-start gap-1.5" :class="clipped ? 'cursor-pointer' : ''">
    <span data-clamp dir="{{ $isLtr($value) ? 'ltr' : 'rtl' }}" class="block min-w-0 overflow-hidden break-words truncate leading-5 {{ $isLtr($value) ? 'text-left' : '' }}"><bdi>{{ ($value ?? '') !== '' ? $value : '—' }}</bdi></span>
    @include('resellerhub::user.kyc.partials.clamp-chevron', ['chevronClass' => 'text-gray-400 hover:text-gray-600 dark:hover:text-gray-200'])
</span>

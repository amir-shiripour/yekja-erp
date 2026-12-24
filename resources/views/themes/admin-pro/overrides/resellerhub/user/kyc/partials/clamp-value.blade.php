{{-- table value on one line; expects $value (string | null) --}}
<x-ui.clamp :dir="$isLtr($value) ? 'ltr' : 'rtl'" :text-class="'leading-5 ' . ($isLtr($value) ? 'text-left' : '')"><bdi>{{ ($value ?? '') !== '' ? $value : '—' }}</bdi></x-ui.clamp>

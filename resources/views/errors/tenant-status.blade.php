{{-- Rendered by IdentifyTenant with $tenant, $type, $title, $message. Pending/expired show ۴۰۲, suspended/domain_disabled ۴۰۳ --}}
@php
    $code = in_array($type ?? '', ['pending', 'expired'], true) ? 402 : 403;
    $title ??= 'پیام سامانه';
    $redirect = config('app.url');
    $buttonLabel = 'صفحه اصلی';
    $delay = 15; // time to read the message and the support phone
@endphp
@extends('errors.page')

@section('extra')
    @if($tenant?->name)
        <p class="mt-3 text-sm font-semibold text-gray-700 dark:text-gray-300">{{ $tenant->name }}</p>
    @endif
    @if(!empty($tenant?->getBranding('support_phone')))
        <p class="mt-4 rounded-xl bg-gray-100 px-4 py-3 text-xs text-gray-600 dark:bg-gray-800 dark:text-gray-300">
            تماس با پشتیبانی: <span class="font-bold text-gray-900 dark:text-white" dir="ltr">{{ $tenant->getBranding('support_phone') }}</span>
        </p>
    @endif
@endsection

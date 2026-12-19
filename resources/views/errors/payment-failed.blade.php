{{-- Failed online payment. Rendered by the payment callbacks (get-started checkout, reseller invoices, client portal invoices)
     with $redirect = the page the payment started from and $message = the gateway's reason. The area styling comes from errors.page. --}}
@php
    $code = 402;
    $title = 'پرداخت ناموفق بود';
    $message = '';
    $buttonLabel = 'تلاش دوباره برای پرداخت';
    $delay ??= 15; // time to read the reason before going back
@endphp
@extends('errors.page')

@section('extra')
    <p class="max-w-md text-xs leading-relaxed text-gray-600 dark:text-gray-300">
        اگر مبلغی از حساب شما کسر شده باشد، حداکثر تا ۷۲ ساعت آینده توسط بانک به حساب شما بازگردانده می‌شود.
    </p>
@endsection

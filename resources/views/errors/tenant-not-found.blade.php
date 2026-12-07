{{-- Rendered by IdentifyTenant with $subdomain and $host when no tenant has this subdomain --}}
@php
    $code = 404;
    $title = 'سازمان یا سامانه یافت نشد';
    $message = 'آدرس سابدامین «' . ($subdomain ?? 'مورد نظر') . '» در پلتفرم ثبت نشده است یا حذف گردیده است.';
    $redirect = config('app.url');
    $buttonLabel = 'بازگشت به صفحه اصلی';
    $delay = 15;
@endphp
@extends('errors.page')

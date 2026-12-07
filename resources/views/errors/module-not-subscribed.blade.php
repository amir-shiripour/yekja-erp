{{-- Rendered by EnsureTenantHasModule with $moduleSlug, $tenant, $payload when the tenant's plan lacks the module --}}
@php
    $code = 403;
    $title = 'ماژول غیرفعال است';
    $message = 'دسترسی به بخش «' . $moduleSlug . '» در پلن خریداری‌شده شما فعال نیست. جهت ارتقای پکیج و فعال‌سازی این امکان با پشتیبانی در تماس باشید.';
    $redirect = route('user.dashboard');
    $buttonLabel = 'بازگشت به پیشخوان';
@endphp
@extends('errors.page')

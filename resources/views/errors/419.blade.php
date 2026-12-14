@php
    // A stale CSRF token only means the open form is older than the session.
    // The correct recovery is to reload the page that rendered the form (which
    // gives it a fresh token), not to force a login/logout round trip that
    // invalidates every other open tab of the same panel.
    $previousUrl = url()->previous();
    if ($previousUrl && $previousUrl !== url()->full() && !str_contains($previousUrl, '/login')) {
        $redirect = $previousUrl;
        $buttonLabel = 'بازگشت و تلاش مجدد';
        $delay = min(3, (int) ($delay ?? 5));
    }
@endphp
@extends('errors.page')

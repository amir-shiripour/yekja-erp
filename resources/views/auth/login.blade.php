@php $siteTheme = strtolower((string) (function_exists('get_setting') ? get_setting('app_theme', 'default') : 'default')); @endphp
@if (view()->exists("themes.{$siteTheme}.auth.login"))
    {{-- The active website theme ships its own login page --}}
    @include("themes.{$siteTheme}.auth.login")
@else
<x-guest-layout>
    {{-- One entry for sign in and sign up. The flow lives in the component. --}}
    @livewire('auth.unified-auth')
</x-guest-layout>
@endif

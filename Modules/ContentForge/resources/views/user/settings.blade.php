@extends('layouts.user')

@section('title', 'تنظیمات محتوا')

@section('content')
        @include('workflows::partials.settings-automation-tabs-open', ['module' => 'contentforge'])

    @livewire('contentforge::admin.content-settings')
        @include('workflows::partials.settings-automation-tabs-close', ['module' => 'contentforge'])


@endsection

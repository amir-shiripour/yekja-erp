{{-- admin-pro page for the module-owned automation list. --}}
@extends('layouts.user')

@section('title', 'اتوماسیون و گردش کارهای ' . ($meta['label'] ?? ''))

@section('content')
    <livewire:workflows.module-panel :module="$module" />
@endsection

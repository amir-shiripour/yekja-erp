{{-- module-owned automation list page (shared Livewire list + admin-pro theme). --}}
@extends('layouts.user')

@section('title', 'اتوماسیون و گردش کارهای ' . ($meta['label'] ?? ''))

@section('content')
    <livewire:workflows.module-panel :module="$module" />
@endsection

@extends('layouts.user')

@php
    $toFa = static function ($value): string {
        return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], (string) $value);
    };

    $statusConfig = match($contract->status) {
        'signed' => ['label' => 'امضا شده', 'color' => 'emerald'],
        'pending_signature' => ['label' => 'در انتظار امضا', 'color' => 'amber'],
        'cancelled' => ['label' => 'لغو شده', 'color' => 'rose'],
        default => ['label' => 'پیش‌نویس', 'color' => 'slate'],
    };
@endphp

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        {{-- Header & Actions --}}
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 p-6">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">
                        قرارداد شماره {{ $toFa($contract->contract_number) }}
                    </h1>
                    <x-ui.badge :color="$statusConfig['color']" dot>
                        {{ $statusConfig['label'] }}
                    </x-ui.badge>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    قالب: <span class="font-medium text-gray-700 dark:text-gray-300">{{ $contract->template->name ?? '—' }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.action-button :href="route('user.contracts.index')" variant="secondary" size="sm">
                    بازگشت به لیست
                </x-ui.action-button>

                <x-ui.action-button :href="route('user.contracts.print', $contract->id)" target="_blank" variant="secondary" size="sm">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                        </svg>
                    </x-slot:icon>
                    چاپ
                </x-ui.action-button>

                <x-ui.action-button :href="route('user.contracts.pdf', $contract->id)" target="_blank" variant="danger" size="sm">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                    </x-slot:icon>
                    دانلود PDF
                </x-ui.action-button>

                <form action="{{ route('user.contracts.regenerate', $contract->id) }}" method="POST" class="inline-flex">
                    @csrf
                    <x-ui.action-button type="submit" variant="secondary" size="sm" onclick="window.toast && window.toast.info('در حال بازتولید متن قرارداد...')">
                        <x-slot:icon>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                        </x-slot:icon>
                        بازتولید متن
                    </x-ui.action-button>
                </form>

                @if($contract->status === 'draft')
                    <form action="{{ route('user.contracts.send_to_sign', $contract->id) }}" method="POST" class="inline-flex">
                        @csrf
                        <x-ui.action-button type="submit" variant="primary" size="sm">
                            ارسال برای امضا
                        </x-ui.action-button>
                    </form>
                @endif

                @if(in_array($contract->status, ['draft', 'pending_signature'], true))
                    <form action="{{ route('user.contracts.sign', $contract->id) }}" method="POST" class="inline-flex">
                        @csrf
                        <x-ui.action-button type="submit" variant="success" size="sm">
                            <x-slot:icon>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                            </x-slot:icon>
                            ثبت امضای نهایی
                        </x-ui.action-button>
                    </form>

                    <form action="{{ route('user.contracts.cancel', $contract->id) }}" method="POST" class="inline-flex">
                        @csrf
                        <x-ui.action-button type="submit" variant="ghost" size="sm" class="text-rose-600 dark:text-rose-400">
                            لغو قرارداد
                        </x-ui.action-button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Alerts --}}
        @if(session('success'))
            <x-ui.alert type="success" dismissible>{{ session('success') }}</x-ui.alert>
        @endif
        @if(session('error'))
            <x-ui.alert type="error" dismissible>{{ session('error') }}</x-ui.alert>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 items-start">
            {{-- Document Preview --}}
            <div class="lg:col-span-3 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 p-6 sm:p-8">
                <div class="bg-white text-gray-900 rounded-xl border border-gray-200/80 p-6 sm:p-8 max-w-4xl mx-auto">
                    {!! $contract->rendered_html !!}
                </div>
            </div>

            {{-- Metadata Sidebar --}}
            <div class="space-y-4 lg:sticky lg:top-20">
                <x-ui.accordion-card title="مشخصات سند" subtitle="اطلاعات ثبتی قرارداد" :open="true">
                    <div class="space-y-3.5 text-sm">
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-gray-700/60">
                            <span class="text-xs text-gray-500 dark:text-gray-400">شماره سند</span>
                            <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $toFa($contract->contract_number) }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-gray-700/60">
                            <span class="text-xs text-gray-500 dark:text-gray-400">وضعیت</span>
                            <x-ui.badge :color="$statusConfig['color']" size="sm" dot>{{ $statusConfig['label'] }}</x-ui.badge>
                        </div>
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-gray-700/60">
                            <span class="text-xs text-gray-500 dark:text-gray-400">تاریخ صدور</span>
                            <span class="text-xs font-medium text-gray-800 dark:text-gray-200">{{ $toFa(verta($contract->created_at)->format('Y/m/d H:i')) }}</span>
                        </div>
                        @if($contract->signed_at)
                            <div class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-gray-700/60">
                                <span class="text-xs text-gray-500 dark:text-gray-400">تاریخ امضا</span>
                                <span class="text-xs font-medium text-emerald-600 dark:text-emerald-400">{{ $toFa(verta($contract->signed_at)->format('Y/m/d H:i')) }}</span>
                            </div>
                        @endif
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-gray-500 dark:text-gray-400">موجودیت مرتبط</span>
                            <span class="text-xs font-medium text-gray-800 dark:text-gray-200">
                                {{ class_basename($contract->entity_type) }} #{{ $toFa($contract->entity_id) }}
                            </span>
                        </div>
                    </div>
                </x-ui.accordion-card>
            </div>
        </div>
    </div>
@endsection

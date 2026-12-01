@php
    $labelSingular = config('clients.labels.singular', 'مشتری');
@endphp

<div class="h-full space-y-4 text-sm text-gray-800 dark:text-gray-200">
    {{-- Header --}}
    <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-gray-100 dark:border-gray-800">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
            </span>
            <div class="min-w-0">
                <h3 class="text-sm font-black text-gray-900 dark:text-white truncate">
                    ایجاد سریع {{ $labelSingular }}
                </h3>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                    ثبت فوری پرونده جدید بدون ترک داشبورد
                </p>
            </div>
        </div>
    </div>

    {{-- Livewire Inline Form --}}
    @livewire(\Modules\Clients\App\Livewire\ClientForm::class, [
        'client'        => new \Modules\Clients\Entities\Client(),
        'formKey'       => null,
        'asQuickWidget' => true,
        'isQuickMode'   => true,
        'forWidget'     => true,
    ], key('client-quick-create-widget'))
</div>

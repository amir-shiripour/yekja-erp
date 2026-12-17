<header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs space-y-4">
    <div class="flex items-center justify-between flex-wrap gap-3 sm:gap-6">
        <div class="flex items-center gap-2 sm:gap-3 min-w-0">
            <a href="{{ route('reseller.packages.show', $package->id) }}" @click.prevent="$dispatch('confirm-leave', { url: $el.href })" aria-label="{{ __('resellerhub::messages.packages.form.view_details') }}"
               title="{{ __('resellerhub::messages.packages.form.view_details') }}"
               class="ml-2 inline-flex items-center justify-center shrink-0 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors">
                <svg class="w-4 h-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <span class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
            </span>
            <h1 class="min-w-0 text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight">
                {{ __('resellerhub::messages.packages.form.edit_title', ['name' => $package->name]) }}
            </h1>
        </div>
    </div>
    <div class="pt-3 border-t border-gray-100 dark:border-gray-700/60 [&_nav>div]:px-3 [&_nav>div]:overflow-visible">
        @include('resellerhub::user.packages.partials.stepper')
    </div>
</header>

@if (isset($errors) && $errors->any())
    <div
        class="p-4 rounded-2xl bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-900/50 text-red-700 dark:text-red-300 text-xs sm:text-sm space-y-1">
        <div class="font-bold flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ __('resellerhub::messages.packages.form.error_edit_header') }}</span>
        </div>
        <ul class="list-disc list-inside space-y-0.5 ms-4">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

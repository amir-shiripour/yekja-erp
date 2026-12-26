<header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs">
    <div class="flex items-center gap-2 min-w-0">
        <x-ui.back-button :href="route('reseller.packages.show', $package->id)" :guard="true"
                          :label="__('resellerhub::messages.packages.form.view_details')" />
        <span class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
            </svg>
        </span>
        <h1 class="min-w-0 text-base sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight">
            <x-ui.clamp chevron-class="sm:mt-1.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">{{ __('resellerhub::messages.packages.form.edit_title', ['name' => $package->name]) }}</x-ui.clamp>
        </h1>
    </div>
    <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700/60 [&_nav>div]:px-3 [&_nav>div]:overflow-visible">
        @include('resellerhub::user.packages.partials.stepper')
    </div>
</header>

@if (isset($errors) && $errors->any())
    {{-- the name field carries its own data-invalid; any other error brings this list into view --}}
    <div @unless($errors->has('name')) data-invalid @endunless>
        <x-ui.alert variant="error" :title="__('resellerhub::messages.packages.form.error_edit_header')">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    </div>
@endif

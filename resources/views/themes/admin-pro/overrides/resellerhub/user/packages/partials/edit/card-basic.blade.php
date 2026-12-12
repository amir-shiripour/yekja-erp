<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-6 sm:p-8 space-y-6">
    <div class="flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
        <h2 class="text-base font-black text-gray-900 dark:text-white">{{ __('resellerhub::messages.packages.form.card_basic_title') }}</h2>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="md:col-span-2">
            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                {{ __('resellerhub::messages.packages.form.name_label') }} <span class="text-red-500 font-bold">*</span>
            </label>
            <input type="text" name="name" x-model="packageName" id="package_name" value="{{ old('name', $package->name) }}" placeholder="{{ __('resellerhub::messages.packages.form.name_placeholder') }}"
                   class="w-full h-11 px-3.5 rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition">
            <p class="text-xs text-gray-400 mt-1 ms-1">{{ __('resellerhub::messages.packages.form.name_hint') }}</p>
        </div>

        {{-- Status Switch (Active / Inactive) --}}
        <div class="md:col-span-2 p-4 rounded-2xl transition-colors"
             :class="isActive ? 'bg-emerald-50/50 dark:bg-emerald-950/15' : 'bg-amber-50/50 dark:bg-amber-950/15'">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    <div class="min-w-0">
                        <div class="text-sm font-black text-gray-900 dark:text-white flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span
                                x-text="isActive ? '{{ __('resellerhub::messages.packages.form.status_active') }}' : '{{ __('resellerhub::messages.packages.form.status_inactive') }}'"></span>
                            <span class="px-2 py-0.5 rounded-full text-xs font-bold whitespace-nowrap"
                                  :class="isActive ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200' : 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200'"
                                  x-text="isActive ? '{{ __('resellerhub::messages.packages.form.status_active_badge') }}' : '{{ __('resellerhub::messages.packages.form.status_inactive_badge') }}'"></span>
                        </div>
                    </div>
                </div>
                <input type="hidden" name="is_active" :value="isActive ? 1 : 0">
                <x-ui.toggle x-model="isActive" color="emerald" aria-label="وضعیت پکیج" :checked="(bool) old('is_active', $package->isActive())" />
            </div>
        </div>

        {{-- Color Picker --}}
        <div class="md:col-span-2">
            <label
                class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">{{ __('resellerhub::messages.packages.form.color_label') }}</label>
            {{-- Normalise a stored preset key to hex before the picker reads it --}}
            <div x-init="selectedColor = getColorHex(selectedColor)" class="sm:max-w-xs">
                <x-ui.color-picker x-model="selectedColor"
                                   :swatches="array_column(\Modules\ResellerHub\App\Helpers\ResellerHelper::packageColorPresets(), 'hex')" />
            </div>
            <input type="hidden" name="color" :value="getColorHex(selectedColor)">
        </div>

        {{-- Description --}}
        <div class="md:col-span-2">
            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                {{ __('resellerhub::messages.packages.form.desc_label') }}
            </label>
            <textarea class="w-full px-3.5 py-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 text-sm text-gray-900 dark:text-white placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition resize-none" name="description" rows="2" placeholder="{{ __('resellerhub::messages.packages.form.desc_placeholder') }}">{{ old('description', $package->description) }}</textarea>
        </div>
    </div>
</div>

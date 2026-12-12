<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-6 sm:p-8 space-y-6">
    <div class="flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
        <span class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-black text-sm flex items-center justify-center shrink-0">۱</span>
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
                                <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                                      :class="isActive ? 'bg-emerald-500 text-white' : 'bg-amber-500 text-white'">
                                    <template x-if="isActive">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </template>
                                    <template x-if="!isActive">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </template>
                                </span>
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
            <div class="flex items-center gap-2 flex-wrap">
                <template x-for="c in availableColors" :key="c.key">
                    <button type="button" @click="setColor(c.hex)"
                            :title="c.label"
                            :class="getColorHex(selectedColor) === c.hex ? 'ring-2 ring-offset-2 ring-indigo-500 scale-110' : 'opacity-70 hover:opacity-100'"
                            class="w-7 h-7 sm:w-8 sm:h-8 rounded-full transition-all cursor-pointer shadow-xs flex items-center justify-center text-white text-xs"
                            :style="`background-color: ${c.hex}`">
                        <template x-if="getColorHex(selectedColor) === c.hex">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </template>
                    </button>
                </template>

                {{-- Custom Hex / Native Color Picker --}}
                <div
                    class="flex items-center gap-1.5 ms-1 p-1 rounded-xl bg-gray-100 dark:bg-gray-700/60 border border-gray-200 dark:border-gray-600">
                    <input type="color"
                           :value="getColorHex(selectedColor)"
                           @input="selectedColor = $event.target.value"
                           class="w-6 h-6 rounded-lg cursor-pointer border-0 p-0 bg-transparent">
                    <input type="text"
                           x-model="selectedColor"
                           dir="ltr"
                           placeholder="{{ $defaultColor }}"
                           class="w-20 text-xs font-bold text-center bg-transparent border-0 focus:ring-0 p-0 text-gray-800 dark:text-gray-200">
                </div>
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

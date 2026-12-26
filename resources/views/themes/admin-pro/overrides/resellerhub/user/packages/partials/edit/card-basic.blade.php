{{-- shared by the create page, where $package is not set --}}
<div class="flex items-center gap-3">
    <span class="{{ $stepNumberClass }}">۱</span>
    <h2 class="text-base font-black text-gray-900 dark:text-white">{{ __('resellerhub::messages.packages.form.card_basic_title') }}</h2>
</div>

<x-ui.card body-class="p-4 sm:p-6 flex-1">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 sm:gap-6">
        <div class="min-w-0" x-data="{ touched: {{ isset($package) ? 'true' : 'false' }} }">
            <x-ui.field-label for="package_name" :required="true" tip-title="نام پکیج" :tip="__('resellerhub::messages.packages.form.name_hint')">{{ __('resellerhub::messages.packages.form.name_label') }}</x-ui.field-label>
            <input type="text" name="name" x-model="packageName" id="package_name" value="{{ old('name', $package->name ?? '') }}" placeholder="{{ __('resellerhub::messages.packages.form.name_placeholder') }}"
                   maxlength="100" @error('name') data-invalid @enderror
                   @blur="touched = true" :aria-invalid="touched && !packageName.trim()"
                   :class="packageName.trim() || !touched ? 'border-gray-200 dark:border-gray-700' : 'border-red-400 dark:border-red-500/70'"
                   class="w-full h-11 px-4 rounded-xl border {{ $fieldClass }} text-sm">
            @error('name')
                <p class="text-xs text-red-500 mt-1.5">{{ $message }}</p>
            @enderror
        </div>

        {{-- Color Picker --}}
        <div class="min-w-0">
            <x-ui.field-label>{{ __('resellerhub::messages.packages.form.color_label') }}</x-ui.field-label>
            {{-- Normalise a stored preset key to hex before the picker reads it --}}
            <div x-init="selectedColor = getColorHex(selectedColor)">
                <x-ui.color-picker x-model="selectedColor"
                                   :swatches="array_column(\Modules\ResellerHub\App\Helpers\ResellerHelper::packageColorPresets(), 'hex')" />
            </div>
            <input type="hidden" name="color" :value="getColorHex(selectedColor)">
        </div>

        {{-- Description --}}
        <div class="md:col-span-2">
            <x-ui.field-label for="package_description">توضیحات کوتاه پکیج</x-ui.field-label>
            <textarea id="package_description" name="description" rows="3" maxlength="500" placeholder="{{ __('resellerhub::messages.packages.form.desc_placeholder') }}"
                      class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 {{ $fieldClass }} text-sm leading-6 resize-none scrollbar-thin">{{ old('description', $package->description ?? '') }}</textarea>
        </div>

        {{-- Status Switch (Active / Inactive) --}}
        <div class="md:col-span-2 p-4 rounded-2xl transition-colors flex items-center justify-between gap-3"
             :class="isActive ? 'bg-emerald-50/50 dark:bg-emerald-950/15' : 'bg-amber-50/50 dark:bg-amber-950/15'">
            <div class="flex items-center gap-1.5 min-w-0">
                <span class="text-xs font-bold text-gray-900 dark:text-white"
                      x-text="isActive ? '{{ __('resellerhub::messages.packages.form.status_active') }}' : '{{ __('resellerhub::messages.packages.form.status_inactive') }}'"></span>
                <x-ui.info-tip title="وضعیت پکیج" text-expr="isActive ? 'این پکیج مستقیما در دسترس برای سفارش خواهد بود.' : 'این پکیج از دید کاربران جدید پنهان خواهد بود.'"/>
            </div>
            <input type="hidden" name="is_active" :value="isActive ? 1 : 0">
            <x-ui.toggle x-model="isActive" color="emerald" aria-label="وضعیت پکیج" :checked="(bool) old('is_active', isset($package) ? $package->isActive() : true)" />
        </div>
    </div>
</x-ui.card>

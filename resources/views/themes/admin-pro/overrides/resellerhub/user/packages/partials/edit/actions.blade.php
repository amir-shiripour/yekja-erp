@php $navClass = $lbIcon . ' h-10 px-5! font-black! w-full sm:w-auto justify-center'; @endphp
<div class="flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3">
    {{-- Cancel on step 1, previous step on 2 and 3 --}}
    <x-ui.link-button tone="gray" :arrow="false" :href="route('reseller.packages.index')" :class="$navClass"
                      x-show="currentStep === 1" x-on:click.prevent="$dispatch('confirm-leave', { url: $el.href })">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        <span>{{ __('resellerhub::messages.packages.form.cancel') }}</span>
    </x-ui.link-button>
    <x-ui.link-button tone="gray" :arrow="false" :class="$navClass" x-show="currentStep > 1" x-cloak x-on:click="prevStep()">
        <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        <span x-text="currentStep === 2 ? 'مرحله قبلی: مشخصات پکیج' : 'مرحله قبلی: ماژول‌ها و امکانات'"></span>
    </x-ui.link-button>

    <span class="max-md:hidden text-xs text-gray-400"
          x-text="'مرحله ' + faNum(currentStep) + ' از ۳: ' + (currentStep === 1 ? 'مشخصات و هویت پکیج' : (currentStep === 2 ? 'ماژول‌ها و دسترسی‌ها' : 'تعرفه‌گذاری و قیمت'))"></span>

    {{-- Never disabled for missing data: the click explains what is missing (nextStep / form submit) --}}
    <x-ui.link-button variant="solid" :arrow="false" :class="$navClass" x-show="currentStep < 3" x-on:click="nextStep()">
        <span x-text="currentStep === 1 ? 'مرحله بعدی: ماژول‌ها و دسترسی‌ها' : 'مرحله بعدی: تعرفه‌گذاری و قیمت'"></span>
        <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
    </x-ui.link-button>
    <button x-show="currentStep === 3" x-cloak type="submit" :disabled="submitting"
            class="h-10 inline-flex items-center justify-center gap-2 px-5 rounded-xl text-xs font-black transition-colors cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap w-full sm:w-auto shrink-0 bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs">
        <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
        <svg x-show="!submitting" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        <span x-text="submitting ? '{{ __('resellerhub::messages.packages.form.saving') }}' : '{{ __('resellerhub::messages.packages.form.' . (isset($package) ? 'submit_edit' : 'submit_create')) }}'"></span>
    </button>
</div>

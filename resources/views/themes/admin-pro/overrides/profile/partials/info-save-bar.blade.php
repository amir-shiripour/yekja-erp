{{-- save row of the info form; sits on the page, under the last card --}}
<x-ui.submit-bar :sticky="false" :showCancel="false" wireTarget="updateProfileInformation"
                 submitDisabledExpr="!dirty || htmlInvalid || phoneInvalid"
                 :submitLabel="__('resellerhub::messages.profile.save_changes')"
                 :loadingLabel="__('resellerhub::messages.profile.saving')"
                 class="p-0! bg-transparent! border-0! shadow-none! backdrop-blur-none! justify-end! [&>div:empty]:hidden
                        max-sm:[&>div:last-child]:flex-col-reverse max-sm:[&>div:last-child]:items-stretch max-sm:[&>div:last-child>button]:flex-none">
    <x-action-message class="text-xs font-bold text-emerald-600 dark:text-emerald-400 max-sm:text-center" on="saved">
        {{ __('resellerhub::messages.profile.saved_success') }}
    </x-action-message>
</x-ui.submit-bar>

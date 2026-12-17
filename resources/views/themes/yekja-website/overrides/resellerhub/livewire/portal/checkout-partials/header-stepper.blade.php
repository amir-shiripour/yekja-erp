<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-6 space-y-4">
    <h1 class="text-2xl sm:text-[34px] leading-snug font-black text-gray-900 dark:text-white text-center">
        {{ __('resellerhub::messages.portal.checkout.title') }}
    </h1>

    <div class="pt-3 border-t border-gray-100 dark:border-gray-700/50">
        <x-ui.stepper :steps="[
            [
                'label' => __('resellerhub::messages.portal.checkout.step1_title'),
                'state' => $step === 1 ? 'current' : 'done',
                'attributes' => $step === 2 ? ['wire:click' => '$set(\'step\', 1)', 'title' => 'بازگشت و ویرایش پکیج و دامنه'] : [],
            ],
            [
                'label' => __('resellerhub::messages.portal.checkout.step2_title'),
                'state' => $step === 2 ? 'current' : 'pending',
                'disabled' => $step === 1,
            ],
        ]" />
    </div>
</div>

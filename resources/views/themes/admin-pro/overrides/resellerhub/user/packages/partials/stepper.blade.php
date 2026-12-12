<x-ui.stepper
    model="currentStep"
    onStepClick="goToStep"
    :steps="[
        ['key' => 'basic', 'label' => 'مشخصات و هویت پکیج', 'short' => 'مشخصات'],
        ['key' => 'modules', 'label' => 'ماژول‌ها و دسترسی‌ها', 'short' => 'ماژول‌ها'],
        ['key' => 'pricing', 'label' => 'تعرفه‌گذاری و قیمت', 'short' => 'تعرفه'],
    ]"
/>

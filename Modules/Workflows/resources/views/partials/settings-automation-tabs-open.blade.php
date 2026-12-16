{{-- Opening half of the reusable "Settings / Automation" tab wrapper. --}}
<div x-data="{ automationTab: '{{ request('tab') === 'automation' ? 'automation' : 'general' }}' }" class="space-y-6">
    <div class="flex gap-1 border-b border-gray-200 dark:border-gray-700 overflow-x-auto custom-scrollbar">
        <button type="button" @click="automationTab = 'general'"
                :class="automationTab === 'general'
                    ? 'border-b-2 border-indigo-600 text-indigo-600 dark:text-indigo-400'
                    : 'border-b-2 border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                class="pb-3 px-4 text-xs font-bold whitespace-nowrap transition-colors">
            تنظیمات
        </button>
        <button type="button" @click="automationTab = 'automation'"
                :class="automationTab === 'automation'
                    ? 'border-b-2 border-indigo-600 text-indigo-600 dark:text-indigo-400'
                    : 'border-b-2 border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                class="pb-3 px-4 text-xs font-bold whitespace-nowrap transition-colors">
            اتوماسیون و گردش کارها
        </button>
    </div>

    <div x-show="automationTab === 'general'">

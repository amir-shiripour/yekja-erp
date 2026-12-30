{{--
    Unified manual contract issuance modal for both system users and reseller
    sub-accounts. The parent view owns the Alpine state:
      manualOpen, manualSaving, manualErrors, manualType, manualForm
    Controller must pass: $canIssueManualSubAccount, $manualTemplatesByType.
--}}
@php
    $manualUserTemplates = collect(($manualTemplatesByType ?? [])['user'] ?? [])
        ->map(fn ($t) => [
            'value' => (string) $t['id'],
            'label' => $t['name'] . (($t['purpose'] ?? 'general') === 'kyc' ? ' (ویژه KYC)' : ''),
        ])->values()->all();

    $manualSubTemplates = collect(($manualTemplatesByType ?? [])['sub_account'] ?? [])
        ->map(fn ($t) => [
            'value' => (string) $t['id'],
            'label' => $t['name'] . (($t['purpose'] ?? 'general') === 'kyc' ? ' (ویژه KYC)' : ''),
        ])->values()->all();

    $canSub = (bool) ($canIssueManualSubAccount ?? false);
@endphp

<x-ui.modal show="manualOpen" close="manualOpen = false" max-width="max-w-lg">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h3 class="flex items-center gap-1.5 text-sm sm:text-base font-black text-gray-900 dark:text-white">
                صدور قرارداد دستی
                <x-ui.info-tip
                    label="راهنمای صدور قرارداد دستی"
                    text="نوع طرف قرارداد را انتخاب کنید، سپس قالب و افراد را مشخص کنید. هم برای کاربران سیستم و هم برای زیرمجموعه‌ها می‌توانید چند مورد را انتخاب کنید تا برای هرکدام یک قرارداد جداگانه صادر شود. لیست با جستجو و اسکرول از سرور بارگذاری می‌شود."
                />
            </h3>
        </div>
        <button type="button" @click="manualOpen = false"
                class="shrink-0 p-1.5 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <form action="{{ route('user.contracts.generate_manual') }}" method="POST"
          class="space-y-4" data-filter-sheet @submit.prevent="submitManual($event)">
        @csrf
        <input type="hidden" name="entity_type" :value="manualType">

        {{-- Party type --}}
        <div class="space-y-1.5">
            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">طرف قرارداد</label>

            @if($canSub)
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="setManualType('user')"
                            class="h-11 rounded-xl border-2 text-xs font-bold transition-colors cursor-pointer"
                            :class="manualType === 'user'
                                ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300'
                                : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-300 hover:border-indigo-300'">
                        کاربر سیستم
                    </button>
                    <button type="button" @click="setManualType('sub_account')"
                            class="h-11 rounded-xl border-2 text-xs font-bold transition-colors cursor-pointer"
                            :class="manualType === 'sub_account'
                                ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300'
                                : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-300 hover:border-emerald-300'">
                        زیرمجموعه نمایندگی
                    </button>
                </div>
            @else
                <div class="h-11 flex items-center px-3.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 text-xs font-bold text-gray-700 dark:text-gray-300">
                    کاربر سیستم
                </div>
            @endif
        </div>

        {{-- Template --}}
        <div class="space-y-1.5">
            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">قالب قرارداد</label>

            <div x-show="manualType === 'user'" class="space-y-1.5">
                @if(count($manualUserTemplates))
                    <x-ui.searchable-select
                        name="manual_user_template"
                        :options="$manualUserTemplates"
                        placeholder="قالب قرارداد کاربر را انتخاب کنید"
                        search-placeholder="جستجوی قالب..."
                        size="lg"
                        x-model="manualForm.template_id"
                    />
                @else
                    <div class="p-3 rounded-xl border border-dashed border-indigo-200 dark:border-indigo-800/70 bg-indigo-50/40 dark:bg-indigo-950/20 space-y-1">
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">هنوز قالب فعالی برای کاربر سیستم ندارید.</p>
                        <a href="{{ route('user.contracts.templates.create', ['entity_type' => 'user', 'purpose' => 'general']) }}"
                           class="text-xs font-bold text-indigo-600 hover:underline">+ ساخت قالب قرارداد کاربر</a>
                    </div>
                @endif
            </div>

            <div x-show="manualType === 'sub_account'" class="space-y-1.5">
                @if(count($manualSubTemplates))
                    <x-ui.searchable-select
                        name="manual_sub_template"
                        :options="$manualSubTemplates"
                        placeholder="قالب قرارداد زیرمجموعه را انتخاب کنید"
                        search-placeholder="جستجوی قالب..."
                        size="lg"
                        x-model="manualForm.template_id"
                    />
                @else
                    <div class="p-3 rounded-xl border border-dashed border-emerald-200 dark:border-emerald-800/70 bg-emerald-50/40 dark:bg-emerald-950/20 space-y-1">
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">هنوز قالب فعالی برای زیرمجموعه ندارید.</p>
                        <a href="{{ route('user.contracts.templates.create', ['entity_type' => 'sub_account', 'purpose' => 'general']) }}"
                           class="text-xs font-bold text-emerald-600 hover:underline">+ ساخت قالب قرارداد زیرمجموعه</a>
                    </div>
                @endif
            </div>

            <input type="hidden" name="template_id" :value="manualForm.template_id">
            <p class="text-[11px] text-rose-600 dark:text-rose-400 font-semibold"
               x-show="manualErrors.template_id" x-text="manualErrors.template_id" x-cloak></p>
        </div>

        {{-- Party entity --}}
        <div class="space-y-1.5">
            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300"
                   x-text="manualType === 'sub_account' ? 'زیرمجموعه‌ها (چندانتخابی)' : 'کاربران (چندانتخابی)'">کاربران</label>

            <div x-show="manualType === 'user'" class="space-y-1.5">
                <x-ui.remote-select
                    :url="route('user.contracts.users.search')"
                    placeholder="یک یا چند کاربر انتخاب کنید"
                    search-placeholder="نام، ایمیل یا موبایل را جستجو کنید (حداقل ۲ حرف)..."
                    empty-text="کاربری یافت نشد"
                    :multiple="true"
                    class="[&_ul]:scrollbar-thin"
                    @keydown.escape.stop=""
                    @selection-changed="manualForm.entity_ids = ($event.detail || []).map(item => String(item.id ?? item.value))"
                />
            </div>

            @if($canSub)
                <div x-show="manualType === 'sub_account'" class="space-y-1.5">
                    <x-ui.remote-select
                        :url="route('user.contracts.sub_accounts.search')"
                        placeholder="یک یا چند زیرمجموعه انتخاب کنید"
                        search-placeholder="نام، ایمیل یا موبایل را جستجو کنید (حداقل ۲ حرف)..."
                        empty-text="زیرمجموعه‌ای یافت نشد"
                        :multiple="true"
                        class="[&_ul]:scrollbar-thin"
                        @keydown.escape.stop=""
                        @selection-changed="manualForm.entity_ids = ($event.detail || []).map(item => String(item.id ?? item.value))"
                    />
                </div>
            @endif

            <template x-for="id in manualForm.entity_ids" :key="id">
                <input type="hidden" name="entity_ids[]" :value="id">
            </template>
            <p class="text-[11px] text-rose-600 dark:text-rose-400 font-semibold"
               x-show="manualErrors.entity_ids"
               x-text="manualErrors.entity_ids" x-cloak></p>
        </div>

        {{-- Initial status --}}
        <div class="space-y-1.5">
            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">وضعیت اولیه</label>
            <x-ui.searchable-select
                name="initial_status"
                value="active"
                :options="[
                    ['value' => 'active', 'label' => 'فعال (قابل امضا)'],
                    ['value' => 'draft', 'label' => 'پیش‌نویس'],
                ]"
                placeholder="وضعیت اولیه قرارداد"
                :searchable="false"
                size="lg"
                x-model="manualForm.initial_status"
            />
        </div>

        <div class="flex items-center gap-2 pt-1">
            <button type="submit"
                    :disabled="manualSaving"
                    class="flex-1 h-11 inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-xs sm:text-sm font-bold transition-colors cursor-pointer">
                <svg x-show="manualSaving" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span x-text="manualSaving ? 'در حال صدور...' : (manualForm.entity_ids.length > 1 ? 'صدور قرارداد برای انتخاب‌شده‌ها' : 'صدور قرارداد')">صدور قرارداد</span>
            </button>
            <button type="button" @click="manualOpen = false"
                    class="h-11 px-4 rounded-xl bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs sm:text-sm font-bold transition-colors cursor-pointer">
                انصراف
            </button>
        </div>
    </form>
</x-ui.modal>

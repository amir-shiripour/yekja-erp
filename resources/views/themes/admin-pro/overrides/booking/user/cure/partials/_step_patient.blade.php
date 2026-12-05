<div class="w-full">
    <x-ui.accordion-card
        title="مشخصات {{ $clientLabel }}، وضعیت و کادر درمان"
        subtitle="انتخاب بیمار یا ثبت پرونده جدید، تعیین وضعیت اولیه و انتساب تیم درمان"
        variant="indigo"
        :open="true"
        bodyClass="p-4 sm:p-6 space-y-6"
    >
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
        </x-slot:icon>

        <x-slot:actions>
            <div class="flex items-center gap-2 flex-wrap">
                @if(\Modules\Booking\Entities\BookingSetting::isLaboratoryEnabled() && (auth()->user()?->can('booking.laboratory.create') || auth()->user()?->can('booking.laboratory.manage')))
                    <template x-if="clientId">
                        <a :href="'{{ route('user.booking.laboratory.index') }}?client_id=' + clientId + '&action=create&teeth=' + (selectedTeeth ? selectedTeeth.join(',') : '')"
                           target="_blank"
                           class="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl border border-indigo-200 dark:border-indigo-800/60 bg-indigo-50/70 dark:bg-indigo-950/30 text-indigo-700 dark:text-indigo-300 text-xs font-bold hover:bg-indigo-100 transition-colors shrink-0">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                            </svg>
                            <span class="hidden sm:inline">سفارش لابراتوار</span>
                        </a>
                    </template>
                @endif

                <button type="button"
                        x-show="!isReadOnly"
                        @click="showQuickClientModal = true"
                        class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/50 text-indigo-700 dark:text-indigo-300 text-xs font-bold hover:bg-indigo-100 transition-colors cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>{{ $clientLabel }} جدید</span>
                </button>
            </div>
        </x-slot:actions>

        {{-- بخش ۱: انتخاب بیمار / مشتری (تمام عرض) --}}
        <div>
            <x-ui.searchable-select
                variant="card"
                color="indigo"
                label="بیمار / {{ $clientLabel }} هدف"
                cardTitle="انتخاب {{ $clientLabel }} طرح درمان"
                cardSubtitle="برای جستجو یا تغییر {{ $clientLabel }} کلیک کنید"
                placeholder="جستجو و انتخاب {{ $clientLabel }}..."
                searchPlaceholder="نام، شماره تماس، کد ملی یا شماره پرونده..."
                searchUrl="/user/clients/search"
                dynamicOptions="getClientSelectOptions()"
                dynamicValue="clientId ? String(clientId) : ''"
                :disabled="$isReadOnly"
                :clearable="!$isReadOnly"
                :showInitial="true"
                :required="true"
                @change="onClientSelectChange($event.detail)"
                @option-selected="onClientOptionSelected($event.detail)"
            />
        </div>

        {{-- بخش ۲: وضعیت و دراپ‌داون‌های کادر درمان در یک ردیف افقی روی دسکتاپ --}}
        <div class="pt-5 border-t border-gray-100 dark:border-gray-700/60">
            <div class="flex flex-col md:flex-row items-stretch md:items-end gap-4">
                <div class="w-full md:flex-1 min-w-0">
                    <x-ui.select
                        label="وضعیت طرح درمان"
                        dynamicOptions="getStatusSelectOptions()"
                        dynamicValue="status"
                        :searchable="false"
                        :clearable="false"
                        :disabled="$isReadOnly"
                        @change="status = $event.detail"
                        placeholder="انتخاب وضعیت..."
                    />
                </div>

                <template x-for="role in assignableRoles" :key="role.role_id">
                    <div class="w-full md:flex-1 min-w-0">
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5" x-text="'انتخاب ' + role.role_label"></label>
                        <x-ui.select
                            placeholder="انتخاب همکار..."
                            searchPlaceholder="جستجوی نام همکار..."
                            :searchable="true"
                            :clearable="true"
                            :disabled="$isReadOnly"
                            dynamicOptions="getRoleUserSelectOptions(role)"
                            dynamicValue="String(getAssignedUserId(role.role_id) || '')"
                            @change="setAssignedUser(role.role_id, role.role_name, $event.detail, role.users)"
                        />
                    </div>
                </template>
            </div>
        </div>
    </x-ui.accordion-card>
</div>

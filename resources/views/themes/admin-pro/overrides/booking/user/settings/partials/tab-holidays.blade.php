<div class="space-y-6">
    <x-ui.alert variant="info" title="ذخیره خودکار در تقویم تعطیلات">
        تغییراتی که در تقویم تعطیلات و روزهای استثنای سراسری اعمال می‌کنید بلافاصله و به صورت مجزا در پایگاه داده ذخیره
        می‌شوند و نیازی به زدن دکمه «ذخیره تنظیمات» ندارند.
    </x-ui.alert>

    <x-ui.accordion-card
        title="تقویم تعطیلات و استثنائات سراسری"
        subtitle="مدیریت روزهای تعطیل تقویم شمسی و ثبت تعطیلات گروهی"
        variant="rose"
        :open="true"
        bodyClass="p-4 sm:p-6">
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
        </x-slot:icon>
        <x-booking::jalali-holiday-calendar
            scopeType="GLOBAL"
            :storeUrl="route('user.booking.settings.holidays.store')"
            :batchUrl="route('user.booking.settings.holidays.batch')"
            :exceptions="$globalExceptions"
        />
    </x-ui.accordion-card>
</div>

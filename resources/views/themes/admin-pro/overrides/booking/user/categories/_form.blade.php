@php
    use Modules\Booking\Entities\BookingCategory;$editing = isset($category) && $category->exists;
    $serviceLabel = config('booking.labels.service', 'سرویس');
    $servicesLabel = config('booking.labels.services', 'سرویس‌ها');

    $statusOptions = [
        ['value' => BookingCategory::STATUS_ACTIVE, 'label' => 'فعال'],
        ['value' => BookingCategory::STATUS_INACTIVE, 'label' => 'غیرفعال'],
    ];

    $selectedStatus = old('status', $category->status ?? BookingCategory::STATUS_ACTIVE);
@endphp

<div
    class="relative z-30 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs">
    <div
        class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <span
                class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
            </span>
            <div>
                <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">اطلاعات دسته‌بندی</h2>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">مشخصات اصلی، وضعیت انتشار و اولویت
                    نمایش {{ $servicesLabel }}</p>
            </div>
        </div>
    </div>

    <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="md:col-span-2">
            <label for="category_name" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                نام دسته‌بندی <span class="text-rose-500">*</span>
            </label>
            <input id="category_name"
                   name="name"
                   type="text"
                   value="{{ old('name', $category->name ?? '') }}"
                   required
                   placeholder="مثال: خدمات دندانپزشکی، مشاوره یا زیبایی"
                   class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 px-3.5 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all">
            @error('name')
            <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400 flex items-center gap-1">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/>
                </svg>
                <span>{{ $message }}</span>
            </p>
            @enderror
        </div>

        <div class="relative z-30">
            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">وضعیت دسته‌بندی</label>
            <x-ui.select
                name="status"
                :options="$statusOptions"
                :value="$selectedStatus"
                :searchable="false"
                :clearable="false"
            />
            @error('status')
            <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400 flex items-center gap-1">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/>
                </svg>
                <span>{{ $message }}</span>
            </p>
            @enderror
        </div>

        <div>
            <label for="category_sort_order" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">ترتیب
                نمایش</label>
            <input id="category_sort_order"
                   name="sort_order"
                   type="number"
                   min="0"
                   value="{{ old('sort_order', $category->sort_order ?? 0) }}"
                   placeholder="0"
                   class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 px-3.5 text-xs sm:text-sm tabular-nums font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all">
            <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                اولویت نمایش دسته‌ها در لیست‌ها و فرم رزرو (اعداد کوچکتر زودتر نمایش داده می‌شوند).
            </p>
            @error('sort_order')
            <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400 flex items-center gap-1">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/>
                </svg>
                <span>{{ $message }}</span>
            </p>
            @enderror
        </div>
    </div>
</div>

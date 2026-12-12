<x-ui.modal show="confirmSeedModalOpen" close="confirmSeedModalOpen = false" max-width="max-w-lg"
            panel-class="text-right" role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <div class="flex items-start gap-4">
        <div
            class="shrink-0 flex items-center justify-center h-12 w-12 rounded-2xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
        </div>
        <div class="flex-1 min-w-0">
            <h3 class="text-base font-black text-gray-900 dark:text-white" id="modal-title">
                تایید نصب و بازنشانی گردش کارهای نمایندگی
            </h3>
            <div class="mt-2.5 text-xs text-gray-500 dark:text-gray-400 leading-relaxed space-y-2">
                <p>
                    آیا از اجرای عملیات نصب و بازنشانی <strong>۱۴ گردش کار استاندارد سامانه
                        نمایندگی</strong> اطمینان دارید؟
                </p>
                <p class="text-gray-600 dark:text-gray-300">
                    با تایید این مرحله، تمامی ۱۴ گردش کار استاندارد زیر ثبت و مجدداً با سیستم مرکزی
                    همگام‌سازی خواهند شد:
                </p>
                <ul class="list-disc list-inside space-y-1 text-gray-600 dark:text-gray-300 ps-1 font-medium">
                    <li>۴ گردش کار چرخه تسویه، پرداخت، لغو و تغییر وضعیت سفارشات</li>
                    <li>۳ گردش کار معوقات، مهلت ارفاقی ۷ روزه و لغو خودکار</li>
                    <li>۲ گردش کار صدور خودکار فاکتور تمدید دوره و بازگشت وضعیت فاکتور</li>
                    <li>۵ گردش کار پیامکی یادآوری تمدید، صدور فاکتور، تعلیق و تایید پرداخت مشتریان</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="flex flex-col-reverse sm:flex-row sm:justify-end items-stretch sm:items-center gap-2 pt-4 border-t border-gray-100 dark:border-gray-700/60">
        <button type="button"
                @click="confirmSeedModalOpen = false"
                class="h-10 inline-flex justify-center items-center px-4 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700/60 dark:hover:bg-gray-700 text-xs font-bold text-gray-700 dark:text-gray-200 transition-colors cursor-pointer">
            انصراف
        </button>
        <button type="button"
                @click="document.getElementById('seedWorkflowsForm').submit()"
                class="h-10 inline-flex justify-center items-center gap-2 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-black text-white shadow-xs transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <span>بله، نصب و بازنشانی کن</span>
        </button>
    </div>
</x-ui.modal>

<form id="seedWorkflowsForm" action="{{ route('reseller.settings.seed-workflows') }}" method="POST"
      class="hidden">
    @csrf
</form>

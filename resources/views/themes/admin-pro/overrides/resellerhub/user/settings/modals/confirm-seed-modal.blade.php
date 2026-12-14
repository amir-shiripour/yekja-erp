<x-ui.modal show="confirmSeedModalOpen" close="confirmSeedModalOpen = false" max-width="max-w-lg"
            panel-class="text-right" role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <div class="flex flex-col items-center gap-4">
        <div
            class="shrink-0 flex items-center justify-center h-12 w-12 rounded-2xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
        </div>
        <div class="flex-1 text-center min-w-0">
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
                <ul class="list-none space-y-1 text-gray-600 dark:text-gray-300 ps-1 font-medium flex flex-col items-center [&>li]:flex [&>li]:items-center [&>li]:gap-1">
                    <li>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="size-4 shrink-0 text-emerald-500">
                            <path fill-rule="evenodd" d="M12.416 3.376a.75.75 0 0 1 .208 1.04l-5 7.5a.75.75 0 0 1-1.154.114l-3-3a.75.75 0 0 1 1.06-1.06l2.353 2.353 4.493-6.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" />
                        </svg>
                        ۴ گردش کار چرخه تسویه، پرداخت، لغو و تغییر وضعیت سفارشات
                    </li>
                    <li>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="size-4 shrink-0 text-emerald-500">
                            <path fill-rule="evenodd" d="M12.416 3.376a.75.75 0 0 1 .208 1.04l-5 7.5a.75.75 0 0 1-1.154.114l-3-3a.75.75 0 0 1 1.06-1.06l2.353 2.353 4.493-6.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" />
                        </svg>
                        ۳ گردش کار معوقات، مهلت ارفاقی ۷ روزه و لغو خودکار
                    </li>
                    <li>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="size-4 shrink-0 text-emerald-500">
                            <path fill-rule="evenodd" d="M12.416 3.376a.75.75 0 0 1 .208 1.04l-5 7.5a.75.75 0 0 1-1.154.114l-3-3a.75.75 0 0 1 1.06-1.06l2.353 2.353 4.493-6.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" />
                        </svg>
                        ۲ گردش کار صدور خودکار فاکتور تمدید دوره و بازگشت وضعیت فاکتور
                    </li>
                    <li>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="size-4 shrink-0 text-emerald-500">
                            <path fill-rule="evenodd" d="M12.416 3.376a.75.75 0 0 1 .208 1.04l-5 7.5a.75.75 0 0 1-1.154.114l-3-3a.75.75 0 0 1 1.06-1.06l2.353 2.353 4.493-6.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" />
                        </svg>
                        ۵ گردش کار پیامکی یادآوری تمدید، صدور فاکتور، تعلیق و تایید پرداخت مشتریان
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="flex flex-col-reverse sm:flex-row sm:justify-center items-stretch sm:items-center gap-2 pt-4 border-t border-gray-100 dark:border-gray-700/60">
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

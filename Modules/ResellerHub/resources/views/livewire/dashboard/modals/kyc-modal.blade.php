@php use App\Models\CustomUserField;
 use App\Tenancy\TenantManager;
 use Modules\ResellerHub\App\Models\ResellerKycSubmission;
 use Modules\ResellerHub\App\Models\ResellerKycTier;
@endphp
@if ($showKycModal)
    @php
        $modalTenant = app(TenantManager::class)->getTenant();
        $tier1Fields = CustomUserField::withoutGlobalScopes()->forKycTier(1)->orderBy('sort_order')->get();
        if ($tier1Fields->isEmpty() && !CustomUserField::withoutGlobalScopes()->forSubAccounts()->whereNotNull('kyc_tier')->exists()) {
            $tier1Fields = CustomUserField::withoutGlobalScopes()->forSubAccounts()->orderBy('sort_order')->get();
        }
        $tier1Pending = ($modalTenant && \Illuminate\Support\Facades\Schema::hasTable('reseller_kyc_submissions'))
            ? ResellerKycSubmission::query()
                ->forTenant($modalTenant->id)->where('tier', 1)->where('status', 'pending')->exists()
            : false;
        $tier1Model = ($modalTenant && class_exists(ResellerKycTier::class))
            ? ResellerKycTier::forResellerOrSeed($modalTenant->reseller_id, true)->firstWhere('level', 1)
            : null;
    @endphp
    <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity" wire:click="closeKycModal"></div>
        <div class="flex min-h-screen items-center justify-center p-4 text-center sm:p-0">
            <div
                class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-gray-800 text-right shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-xl border border-gray-200/80 dark:border-gray-700">

                {{-- Modal Header --}}
                <div
                    class="p-6 bg-gray-50/80 dark:bg-gray-900/50 border-b border-gray-200/80 dark:border-gray-700 flex items-center justify-between">
                    <div class="flex items-center gap-3.5">
                        <span
                            class="flex items-center justify-center w-11 h-11 rounded-2xl bg-indigo-600 text-white shadow-md shadow-indigo-600/25 shrink-0">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-base font-black text-gray-900 dark:text-white">
                                {{ $tier1Model?->name ?? 'احراز هویت مرحله ۱' }}
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                {{ $tier1Model?->description ?? 'اطلاعات هویتی پایه جهت تایید و فعال‌سازی سامانه' }}
                            </p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeKycModal"
                            class="p-2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                @if($tier1Pending)
                    <div class="p-8 text-center space-y-3">
                        <div
                            class="w-14 h-14 mx-auto rounded-2xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 flex items-center justify-center">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <h4 class="text-sm font-black text-gray-900 dark:text-white">درخواست احراز هویت شما در حال بررسی
                            است</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400">مدارک مرحله ۱ ارسال شده و پس از تایید مدیر،
                            این گام به‌صورت خودکار تکمیل می‌شود.</p>
                        <div class="pt-3 flex items-center justify-center gap-2">
                            <a href="{{ route('profile.show', ['active_tab' => 'kyc']) }}"
                               class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">مشاهده
                                وضعیت در پروفایل</a>
                            <button type="button" wire:click="closeKycModal"
                                    class="px-4 py-2 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold cursor-pointer">
                                بستن
                            </button>
                        </div>
                    </div>
                @else
                    <form method="POST" action="{{ route('tenant.kyc.submit', 1) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="p-6 space-y-4 max-h-[65vh] overflow-y-auto">
                            @forelse ($tier1Fields as $field)
                                @php $fType = strtolower((string) ($field->field_type ?? 'text')); @endphp
                                <div class="space-y-1.5">
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                        {{ $field->label }}
                                        @if ($field->is_required)
                                            <span class="text-rose-500">*</span>
                                        @endif
                                    </label>
                                    @if ($fType === 'video')
                                        <input type="file" name="kycFiles[{{ $field->field_name }}]"
                                               accept="video/mp4,video/webm,video/quicktime" capture="user"
                                               @required($field->is_required)
                                               class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-xs">
                                    @elseif (in_array($fType, ['file', 'image'], true))
                                        <input type="file" name="kycFiles[{{ $field->field_name }}]"
                                               accept="{{ $fType === 'image' ? '.jpg,.jpeg,.png,.webp' : '.jpg,.jpeg,.png,.webp,.pdf' }}"
                                               @required($field->is_required)
                                               class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-xs">
                                    @elseif ($fType === 'textarea')
                                        <textarea name="kycForm[{{ $field->field_name }}]" rows="2"
                                                  @required($field->is_required)
                                                  class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-xs">{{ $kycForm[$field->field_name] ?? '' }}</textarea>
                                    @else
                                        <input
                                            type="{{ in_array($fType, ['number', 'date', 'email', 'tel'], true) ? $fType : 'text' }}"
                                            name="kycForm[{{ $field->field_name }}]"
                                            value="{{ $kycForm[$field->field_name] ?? '' }}"
                                            @required($field->is_required)
                                            class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-xs"
                                            placeholder="ورود {{ $field->label }}">
                                    @endif
                                </div>
                            @empty
                                <p class="text-xs text-gray-500 text-center py-4">با کلیک روی دکمه زیر درخواست احراز
                                    هویت مرحله ۱ ثبت می‌شود.</p>
                            @endforelse
                        </div>

                        <div
                            class="p-5 bg-gray-50/80 dark:bg-gray-900/50 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between gap-3">
                            <a href="{{ route('profile.show', ['active_tab' => 'kyc']) }}"
                               class="text-xs font-bold text-indigo-600 hover:underline">مشاهده همه سطوح در پروفایل</a>
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="closeKycModal"
                                        class="px-4 py-2.5 text-xs font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-200/60 dark:hover:bg-gray-700 rounded-xl cursor-pointer">
                                    انصراف
                                </button>
                                <button type="submit"
                                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black shadow-md shadow-indigo-600/25 cursor-pointer">
                                    <span>{{ ($tier1Model && !$tier1Model->requires_manual_review) ? 'ثبت و تایید احراز هویت' : 'ارسال جهت بررسی' }}</span>
                                </button>
                            </div>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endif

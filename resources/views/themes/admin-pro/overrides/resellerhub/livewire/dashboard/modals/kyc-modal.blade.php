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
        $kycInput = 'w-full px-3.5 py-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 text-sm text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition';
        $kycFile = 'w-full rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 text-xs text-gray-600 dark:text-gray-300 file:me-3 file:h-10 file:px-4 file:border-0 file:bg-indigo-50 dark:file:bg-indigo-950/60 file:text-indigo-600 dark:file:text-indigo-400 file:text-xs file:font-bold cursor-pointer';
    @endphp
    <x-ui.modal show="true" close="$wire.closeKycModal()" max-width="max-w-xl"
                role="dialog" aria-modal="true" aria-labelledby="kyc-step-modal-title">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <h3 id="kyc-step-modal-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                        {{ $tier1Model?->name ?? 'احراز هویت مرحله ۱' }}
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        {{ $tier1Model?->description ?? 'اطلاعات هویتی پایه جهت تایید و فعال‌سازی سامانه' }}
                    </p>
                </div>
            </div>
            <button type="button" wire:click="closeKycModal" aria-label="بستن"
                    class="w-8 h-8 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        @if($tier1Pending)
            <div class="pt-6 pb-2 text-center space-y-3 border-t border-gray-100 dark:border-gray-700/60">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                    <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h4 class="text-sm font-black text-gray-900 dark:text-white">درخواست احراز هویت شما در حال بررسی
                    است</h4>
                <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">مدارک مرحله ۱ ارسال شده و پس از تایید مدیر،
                    این گام به‌صورت خودکار تکمیل می‌شود.</p>
                <div class="pt-3 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-center gap-2.5">
                    <a href="{{ route('profile.show', ['active_tab' => 'kyc']) }}"
                       class="inline-flex items-center justify-center h-11 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold transition-colors">مشاهده
                        وضعیت در پروفایل</a>
                    <button type="button" wire:click="closeKycModal"
                            class="h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 text-xs sm:text-sm font-bold transition-colors cursor-pointer">
                        بستن
                    </button>
                </div>
            </div>
        @else
            <form method="POST" action="{{ route('tenant.kyc.submit', 1) }}" enctype="multipart/form-data"
                  class="space-y-4 m-0 pt-4 border-t border-gray-100 dark:border-gray-700/60">
                @csrf
                <div class="space-y-4">
                    @forelse ($tier1Fields as $field)
                        @php $fType = strtolower((string) ($field->field_type ?? 'text')); @endphp
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                                {{ $field->label }}
                                @if ($field->is_required)
                                    <span class="text-rose-500">*</span>
                                @endif
                            </label>
                            @if ($fType === 'video')
                                <input type="file" name="kycFiles[{{ $field->field_name }}]"
                                       accept="video/mp4,video/webm,video/quicktime" capture="user"
                                       @required($field->is_required)
                                       class="{{ $kycFile }}">
                            @elseif (in_array($fType, ['file', 'image'], true))
                                <input type="file" name="kycFiles[{{ $field->field_name }}]"
                                       accept="{{ $fType === 'image' ? '.jpg,.jpeg,.png,.webp' : '.jpg,.jpeg,.png,.webp,.pdf' }}"
                                       @required($field->is_required)
                                       class="{{ $kycFile }}">
                            @elseif ($fType === 'textarea')
                                <textarea name="kycForm[{{ $field->field_name }}]" rows="2"
                                          @required($field->is_required)
                                          class="{{ $kycInput }} resize-y">{{ $kycForm[$field->field_name] ?? '' }}</textarea>
                            @else
                                <input
                                    type="{{ in_array($fType, ['number', 'date', 'email', 'tel'], true) ? $fType : 'text' }}"
                                    name="kycForm[{{ $field->field_name }}]"
                                    value="{{ $kycForm[$field->field_name] ?? '' }}"
                                    @required($field->is_required)
                                    class="{{ $kycInput }} h-11"
                                    placeholder="ورود {{ $field->label }}">
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-gray-500 dark:text-gray-400 text-center py-4">با کلیک روی دکمه زیر درخواست احراز
                            هویت مرحله ۱ ثبت می‌شود.</p>
                    @endforelse
                </div>

                <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
                    <a href="{{ route('profile.show', ['active_tab' => 'kyc']) }}"
                       class="text-center text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">مشاهده همه سطوح در پروفایل</a>
                    <div class="flex flex-col-reverse sm:flex-row sm:items-center gap-2.5">
                        <button type="button" wire:click="closeKycModal"
                                class="w-full sm:w-auto h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer">
                            انصراف
                        </button>
                        <button type="submit"
                                class="w-full sm:w-auto h-11 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-2">
                            <span>{{ ($tier1Model && !$tier1Model->requires_manual_review) ? 'ثبت و تایید احراز هویت' : 'ارسال جهت بررسی' }}</span>
                        </button>
                    </div>
                </div>
            </form>
        @endif
    </x-ui.modal>
@endif

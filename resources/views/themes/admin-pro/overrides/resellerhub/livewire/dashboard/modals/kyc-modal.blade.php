@php use App\Models\CustomUserField;
 use App\Tenancy\TenantManager;
 use Modules\ResellerHub\App\Models\ResellerKycSubmission;
 use Modules\ResellerHub\App\Models\ResellerKycTier;
@endphp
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
        // what was sent last time: the newest request that carries values, else the saved profile values
        $oldKyc = $tier1Pending || !$modalTenant || !\Illuminate\Support\Facades\Schema::hasTable('reseller_kyc_submissions') ? null
            : ResellerKycSubmission::query()->forTenant($modalTenant->id)->where('tier', 1)->latest('id')->limit(10)->get()
                ->first(fn ($s) => !empty($s->payload) || !empty($s->documents));
        $oldDocs = collect($oldKyc?->documents ?? [])->map(fn ($d) => $d['field_name'] ?? $d['field'] ?? null)->filter()->all();
        $kycValue = function ($name) use ($oldKyc, $kycForm) {
            $value = $oldKyc?->payload[$name] ?? $kycForm[$name] ?? '';

            return is_array($value) ? implode('، ', $value) : (string) $value;
        };
        $isNationalId = fn ($f) => in_array(strtolower((string) $f->field_name), ['national_id', 'national_code', 'melli_code', 'code_melli', 'kdmly'], true)
            || in_array(preg_replace('/[\s\x{200c}]+/u', '', strtr((string) $f->label, ['ي' => 'ی', 'ك' => 'ک'])), ['کدملی', 'شمارهملی'], true);
        $kycInput = 'w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 px-3.5 text-xs text-gray-900 dark:text-white placeholder:text-[11px] placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition py-2.5';
        $kycFile = 'w-full rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 text-xs text-gray-600 dark:text-gray-300 file:me-3 file:h-10 file:px-4 file:border-0 file:bg-indigo-50 dark:file:bg-indigo-950/60 file:text-indigo-600 dark:file:text-indigo-400 file:text-xs file:font-bold cursor-pointer';
    @endphp
    <x-ui.modal show="$wire.showKycModal" close="$wire.showKycModal = false" max-width="max-w-xl"
                role="dialog" aria-modal="true" aria-labelledby="kyc-step-modal-title">
        <x-ui.modal-header id="kyc-step-modal-title" close="$wire.showKycModal = false"
                           :title="$tier1Model?->name ?? 'احراز هویت مرحله ۱'">
            <x-slot:icon>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            </x-slot:icon>
        </x-ui.modal-header>

        @if($tier1Pending)
            <div class="pt-2 pb-2 text-center space-y-3">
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
                </div>
            </div>
        @else
            <form method="POST" action="{{ route('tenant.kyc.submit', 1) }}" enctype="multipart/form-data"
                  class="space-y-4 m-0" data-form-errors>
                @csrf
                <div class="space-y-4">
                    @forelse ($tier1Fields as $field)
                        @php $fType = strtolower((string) ($field->field_type ?? 'text')); @endphp
                        <div>
                            <x-ui.field-label :for="'kyc-field-' . $loop->index" :required="(bool) $field->is_required">{{ $field->label }}</x-ui.field-label>
                            @if ($fType === 'video')
                                <input type="file" id="kyc-field-{{ $loop->index }}" name="kycFiles[{{ $field->field_name }}]"
                                       accept="video/mp4,video/webm,video/quicktime" capture="user"
                                       @required($field->is_required)
                                       class="{{ $kycFile }}">
                            @elseif (in_array($fType, ['file', 'image'], true))
                                <input type="file" id="kyc-field-{{ $loop->index }}" name="kycFiles[{{ $field->field_name }}]"
                                       accept="{{ $fType === 'image' ? '.jpg,.jpeg,.png,.webp' : '.jpg,.jpeg,.png,.webp,.pdf' }}"
                                       @required($field->is_required)
                                       class="{{ $kycFile }}">
                            @elseif ($fType === 'textarea')
                                <textarea id="kyc-field-{{ $loop->index }}" name="kycForm[{{ $field->field_name }}]" rows="2"
                                          @required($field->is_required)
                                          class="{{ $kycInput }} resize-y scrollbar-thin">{{ $kycValue($field->field_name) }}</textarea>
                            @elseif ($isNationalId($field))
                                {{-- the visible input gets the native checks here: the component keeps the value in a hidden field --}}
                                <div wire:ignore class="[&_input]:text-xs! [&_input]:placeholder:text-[11px]"
                                     x-data x-init="$nextTick(() => {
                                         const input = $el.querySelector('input[inputmode=numeric]'), field = Alpine.$data(input);
                                         input.id = 'kyc-field-{{ $loop->index }}';
                                         input.required = {{ $field->is_required ? 'true' : 'false' }};
                                         Alpine.effect(() => input.setCustomValidity(field.nid && field.status !== 'valid' ? 'کد ملی معتبر نیست' : ''));
                                     })">
                                    <x-ui.national-id-input :label="false" name="kycForm[{{ $field->field_name }}]" :value="$kycValue($field->field_name)" :placeholder="'ورود ' . $field->label"/>
                                </div>
                            @else
                                <input
                                    id="kyc-field-{{ $loop->index }}"
                                    type="{{ in_array($fType, ['number', 'date', 'email', 'tel'], true) ? $fType : 'text' }}"
                                    name="kycForm[{{ $field->field_name }}]"
                                    value="{{ $kycValue($field->field_name) }}"
                                    @required($field->is_required)
                                    class="{{ $kycInput }} h-11"
                                    placeholder="ورود {{ $field->label }}">
                            @endif
                            @if (in_array($field->field_name, $oldDocs, true))
                                <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">فایل این بخش قبلاً ارسال شده است.</p>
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
                        <button type="button" @click="$wire.showKycModal = false"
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

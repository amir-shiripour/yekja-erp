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
        // known from the account when nothing was saved yet
        $account = $modalTenant?->subAccount;
        $known = ['full_name' => $account?->name, 'name' => $account?->name, 'fullname' => $account?->name,
            'mobile' => $account?->mobile, 'mobile_number' => $account?->mobile];
        $kycValue = function ($name) use ($oldKyc, $kycForm, $known) {
            $value = old('kycForm.' . $name) ?? $oldKyc?->payload[$name] ?? $kycForm[$name] ?? '';
            if ($value === '' || $value === []) {
                $value = $known[strtolower((string) $name)] ?? '';
            }

            return is_array($value) ? implode('، ', $value) : (string) $value;
        };
        // the last answer was a rejection: show its reason above the form
        $lastKyc = !$modalTenant || !\Illuminate\Support\Facades\Schema::hasTable('reseller_kyc_submissions') ? null
            : ResellerKycSubmission::query()->forTenant($modalTenant->id)->where('tier', 1)->latest('id')->first();
        $kycRejection = $lastKyc?->status === 'rejected' ? ($lastKyc->rejection_reason ?: 'دلیلی ثبت نشده است.') : null;
        // a normal form post: its errors and typed values come back through the session
        $kycErrors = session('errors')?->getBag('default') ?? new \Illuminate\Support\MessageBag;
        // same limits as KycWorkflowService
        $kycMaxSize = fn ($type) => $type === 'video' ? '۲۵ مگابایت' : '۴ مگابایت';
        $isNationalId = fn ($f) => in_array(strtolower((string) $f->field_name), ['national_id', 'national_code', 'melli_code', 'code_melli', 'kdmly'], true)
            || in_array(preg_replace('/[\s\x{200c}]+/u', '', strtr((string) $f->label, ['ي' => 'ی', 'ك' => 'ک'])), ['کدملی', 'شمارهملی'], true);
    @endphp
@if($tier1Pending)
    <div class="flex flex-col gap-4 sm:gap-6">
        @include('resellerhub::livewire.dashboard.steps.header', ['actions' => [
            ['label' => 'مشاهده وضعیت در پروفایل', 'icon' => 'M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7s-8.268-2.943-9.542-7z', 'solid' => false, 'tone' => 'gray', 'full' => true, 'href' => route('profile.show', ['active_tab' => 'kyc'])],
        ]])
        <div role="status" class="flex items-start gap-2 sm:gap-3 p-3 sm:p-4 rounded-2xl border border-amber-500/25 bg-amber-500/10">
            <svg class="size-4 sm:size-5 shrink-0 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div class="min-w-0 space-y-1 sm:space-y-1.5">
                <p class="text-xs sm:text-sm font-black text-amber-800 dark:text-amber-300">در حال بررسی</p>
                <p class="text-[11px] sm:text-xs text-gray-600 dark:text-gray-300 leading-5 sm:leading-6">
                    مدارک شما{{ $lastKyc?->created_at ? ' در ' . reseller_fa_num(reseller_format_jalali($lastKyc->created_at)) : '' }} ارسال شده است. پس از تایید مدیر، این گام خودکار تکمیل می‌شود.
                </p>
            </div>
        </div>
    </div>
@else
    {{-- wire:ignore: the typed values live only in the browser until the form is posted --}}
    <div wire:ignore>
        <form method="POST" action="{{ route('tenant.kyc.submit', 1) }}" enctype="multipart/form-data"
              class="flex flex-col gap-5 sm:gap-6 m-0" data-form-errors>
            @csrf
            <input type="hidden" name="from_tour" value="1">
            @include('resellerhub::livewire.dashboard.steps.header', ['submit' => true, 'invalid' => 'false', 'declined' => $kycRejection !== null || $kycErrors->any(),
                'state' => '(tick, formValues())', 'filled' => '(tick, formFilled())'])
            @if($kycRejection || $kycErrors->has('tier'))
                <x-ui.alert variant="error" :title="$kycErrors->first('tier') ?: 'درخواست قبلی شما رد شد'" class="wrap-anywhere [&_p+div]:mt-2 [&_p]:text-rose-800! dark:[&_p]:text-rose-300!">{{ $kycRejection }}</x-ui.alert>
            @endif
                <div class="grid grid-cols-1 sm:grid-cols-2 2xl:grid-cols-3 items-start gap-x-6 gap-y-5">
                    @forelse ($tier1Fields as $field)
                        @php
                            $fType = strtolower((string) ($field->field_type ?? 'text'));
                            $fError = $kycErrors->first('kycForm.' . $field->field_name) ?: $kycErrors->first('kycFiles.' . $field->field_name);
                        @endphp
                        <div @class(['min-w-0', 'col-span-full' => $fType === 'textarea'])>
                            <x-ui.field-label :for="'kyc-field-' . $loop->index" :required="(bool) $field->is_required" :tip-title="$field->label"
                                              :tip="in_array($fType, ['video', 'file', 'image'], true) ? 'حداکثر حجم مجاز: ' . $kycMaxSize($fType) : null">{{ $field->label }}</x-ui.field-label>
                            <div @if($fError) data-invalid @endif @if($field->is_required) data-required @endif>
                            @if (in_array($fType, ['video', 'file', 'image'], true))
                                {{-- the real file field is only see-through, not hidden: a failed submit scrolls to it --}}
                                <div class="[&_input[type=file]]:block! [&_input[type=file]]:absolute [&_input[type=file]]:inset-0 [&_input[type=file]]:size-full [&_input[type=file]]:opacity-0 [&_input[type=file]]:pointer-events-none">
                                    <x-ui.file-upload :id="'kyc-field-' . $loop->index" :name="'kycFiles[' . $field->field_name . ']'"
                                                      :accept="['video' => 'video/*', 'image' => '.jpg,.jpeg,.png,.webp', 'file' => '.jpg,.jpeg,.png,.webp,.pdf'][$fType]"
                                                      :capture="$fType === 'video' ? 'user' : null" :required="(bool) $field->is_required" :compact="true"/>
                                </div>
                            @elseif ($fType === 'textarea')
                                <x-ui.textarea :id="'kyc-field-' . $loop->index" name="kycForm[{{ $field->field_name }}]" rows="2" :required="(bool) $field->is_required">{{ $kycValue($field->field_name) }}</x-ui.textarea>
                            @elseif ($isNationalId($field))
                                {{-- the visible input gets the native checks here: the component keeps the value in a hidden field.
                                     A rejected code is refused only when it is the form's single field: otherwise the reason may
                                     have been another one (a blurry photo), and the same code has to be accepted again. --}}
                                <div wire:ignore class="[&_input]:text-xs! [&_input]:placeholder:text-[11px]"
                                     x-data x-init="$nextTick(() => {
                                         const input = $el.querySelector('input[inputmode=numeric]'), field = Alpine.$data(input);
                                         input.id = 'kyc-field-{{ $loop->index }}';
                                         input.required = {{ $field->is_required ? 'true' : 'false' }};
                                         Alpine.effect(() => input.setCustomValidity(field.status === 'rejected' ? 'این کد رد شده است' : (field.nid && field.status !== 'valid' ? 'کد ملی معتبر نیست' : '')));
                                     })">
                                    <x-ui.national-id-input :label="false" name="kycForm[{{ $field->field_name }}]" :value="$kycValue($field->field_name)" :rejected="$kycRejection && $tier1Fields->count() === 1 ? ($lastKyc->payload[$field->field_name] ?? null) : null" :placeholder="'ورود ' . $field->label"/>
                                </div>
                            @elseif ($fType === 'number')
                                <x-gazal.number-input :id="'kyc-field-' . $loop->index" name="kycForm[{{ $field->field_name }}]" :value="$kycValue($field->field_name)" :required="(bool) $field->is_required" placeholder="ورود {{ $field->label }}"/>
                            @elseif ($fType === 'date' && !preg_match('/birth|tavalod|تولد/iu', $field->field_name . ' ' . $field->label))
                                {{-- the component keeps its own events, so the form hears about a picked date from here --}}
                                <div class="relative" x-data="{ picked: @js($kycValue($field->field_name)) }" x-init="$watch('picked', value => $nextTick(() => $dispatch('change', value)))">
                                    <x-ui.date-input :id="'kyc-field-' . $loop->index" name="kycForm[{{ $field->field_name }}]" :value="$kycValue($field->field_name)" x-model="picked"/>
                                    @if ($field->is_required)
                                        {{-- the browser skips the required check on the component's read-only field, so this see-through one gets it --}}
                                        <input type="text" required :value="picked" tabindex="-1" aria-hidden="true" class="absolute inset-0 size-full opacity-0 pointer-events-none">
                                    @endif
                                </div>
                            @elseif ($fType === 'date')
                                <x-gazal.birth-date :id="'kyc-field-' . $loop->index" name="kycForm[{{ $field->field_name }}]" :value="$kycValue($field->field_name)" :required="(bool) $field->is_required"/>
                            @else
                                <x-ui.input :type="in_array($fType, ['email', 'tel'], true) ? $fType : 'text'" :id="'kyc-field-' . $loop->index"
                                            name="kycForm[{{ $field->field_name }}]" :value="$kycValue($field->field_name)" :required="(bool) $field->is_required" placeholder="ورود {{ $field->label }}"/>
                            @endif
                            @if ($fError)
                                <p class="tour-error text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $fError }}</p>
                            @endif
                            </div>
                            @if (in_array($field->field_name, $oldDocs, true))
                                <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">فایل این بخش قبلاً ارسال شده است.</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-gray-500 dark:text-gray-400 leading-6 col-span-full">با کلیک روی دکمه زیر درخواست احراز
                            هویت مرحله ۱ ثبت می‌شود.</p>
                    @endforelse
                </div>
        </form>
    </div>
@endif

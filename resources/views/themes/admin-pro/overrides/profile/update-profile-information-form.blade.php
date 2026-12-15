@php
    /** @noinspection SqlResolve */
    use App\Models\CustomUserField;
    use App\Models\UserCustomValue;
    use App\Tenancy\TenantManager;

    $user = auth()->user();
    $userRoles = $user->roles->pluck('name')->toArray();
    $userRolesDisplay = $user->roles->pluck('display_name')->toArray();
    $isSubAccount = !empty($user->tenant_id) || app(TenantManager::class)->hasTenant();

    $customFields = CustomUserField::query()
        ->when($isSubAccount, function ($query) use ($userRoles) {
            $query->where('entity_type', CustomUserField::ENTITY_SUB_ACCOUNT)
                  ->orWhereIn('role_name', $userRoles);
        }, function ($query) use ($userRoles) {
            $query->whereIn('role_name', $userRoles);
        })
        ->orderBy('id')
        ->get()
        ->unique('field_name');

    $customValues = UserCustomValue::where('user_id', $user->id)->get()->keyBy('field_name');

    if (!isset($this->state['custom']) || !is_array($this->state['custom'])) {
        $this->state['custom'] = [];
    }
    foreach ($customFields as $cf) {
        if (!array_key_exists($cf->field_name, $this->state['custom'])) {
            $val = $customValues->get($cf->field_name)?->value ?? '';
            if ($cf->field_type === 'checkbox') {
                if (is_string($val)) {
                    $decoded = json_decode($val, true);
                    $this->state['custom'][$cf->field_name] = is_array($decoded) ? $decoded : [];
                } else {
                    $this->state['custom'][$cf->field_name] = is_array($val) ? $val : [];
                }
            } else {
                $this->state['custom'][$cf->field_name] = $val;
            }
        }
    }

    $inputTypes = ['text','number','email','date','datetime-local','time','month','week','url','tel','password','color','range','hidden'];
    $cardClass = "bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm mb-6";
    $headerClass = "px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4";
    $titleClass = "text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2";
    $descClass = "text-xs text-gray-500 dark:text-gray-400 mt-1";
    $inputClass = "w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 text-xs font-bold text-gray-900 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 dark:focus:bg-gray-800 placeholder-gray-400 dark:placeholder-gray-600";
    $labelClass = "block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2";
    $labelTipClass = "block text-xs font-bold text-gray-700 dark:text-gray-300";
    $btnPrimaryClass = "inline-flex items-center justify-center gap-2 px-8 py-3 rounded-xl bg-indigo-600 text-white font-bold text-sm shadow-lg shadow-indigo-500/30 hover:bg-indigo-700 hover:shadow-indigo-500/50 transition-all active:scale-95 disabled:opacity-70 disabled:cursor-not-allowed";
    $btnDangerClass = "inline-flex items-center justify-center gap-2 px-8 py-3 rounded-xl bg-red-600 text-white font-bold text-sm shadow-lg shadow-red-500/30 hover:bg-red-700 hover:shadow-red-500/50 transition-all active:scale-95 disabled:opacity-70 disabled:cursor-not-allowed";
    $footerClass = "px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30 flex items-center justify-end gap-4";
@endphp

{{-- Save stays disabled until state differs from the last saved snapshot and every field is valid --}}
<form wire:submit="updateProfileInformation" class="{{ $cardClass }}"
      x-data="{ saved: JSON.stringify($wire.state), htmlInvalid: false, phoneInvalid: false,
                get dirty() { return JSON.stringify($wire.state) !== this.saved },
                check() { this.$nextTick(() => {
                    this.htmlInvalid = !this.$el.checkValidity();
                    const d = Alpine.$data(this.$el.querySelector('#mobile'));
                    this.phoneInvalid = !!d?.digits && !d.valid;
                }) } }"
      x-init="check(); $wire.on('saved', () => saved = JSON.stringify($wire.state))"
      x-on:input="check()" x-on:change="check()">
    {{-- هدر فرم --}}
    <div class="{{ $headerClass }}">
        <div class="flex items-center gap-1.5">
            <h2 class="{{ $titleClass }}">{{ __('resellerhub::messages.profile.personal_info_title') }}</h2>
            <x-ui.info-tip :title="__('resellerhub::messages.profile.personal_info_title')"
                           :text="__('resellerhub::messages.profile.personal_info_desc')"/>
        </div>
    </div>

    {{-- محتوای فرم --}}
    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">

        <!-- Profile Photo: picked/removed from the header menu (show.blade.php) via window events -->
        @if (Laravel\Jetstream\Jetstream::managesProfilePhotos())
            <input type="file" id="photo" class="hidden" accept="image/*" x-data
                   wire:model.live="photo"
                   x-on:profile-photo-pick.window="$el.click()"
                   x-on:profile-photo-delete.window="$wire.deleteProfilePhoto().then(() => window.location.reload())"
                   x-on:livewire-upload-finish="$wire.updateProfileInformation()"/>
            @error('photo')
                <div class="md:col-span-2"><x-input-error for="photo" class="text-xs text-red-500 font-bold"/></div>
            @enderror
        @endif

        <!-- Name -->
        <div class="md:col-span-1">
            <label for="name" class="{{ $labelClass }}">{{ __('resellerhub::messages.profile.name_label') }} <span
                    class="text-red-500">*</span></label>
            <input id="name" type="text" class="{{ $inputClass }}" wire:model="state.name" required autocomplete="name"
                   placeholder="{{ __('resellerhub::messages.profile.name_placeholder') }}"/>
            <x-input-error for="name" class="mt-2 text-xs text-red-500 font-bold"/>
        </div>

        <!-- Email -->
        <div class="md:col-span-1">
            <label for="email" class="{{ $labelClass }}">{{ __('resellerhub::messages.profile.email_label') }} <span class="text-red-500">*</span></label>
            <div class="relative">
                <input id="email" type="email" class="{{ $inputClass }} dir-ltr text-left !pl-11"
                       wire:model="state.email" required autocomplete="username" placeholder="example@domain.com"/>
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
            </div>
            <x-input-error for="email" class="mt-2 text-xs text-red-500 font-bold"/>

            @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::emailVerification()) && ! $this->user->hasVerifiedEmail())
                <x-ui.alert variant="warning" class="mt-3">
                    <p class="font-medium">
                        {{ __('resellerhub::messages.profile.email_unverified') }}
                        <button type="button"
                                class="underline font-bold hover:text-amber-900 dark:hover:text-amber-100 focus:outline-none"
                                wire:click.prevent="sendEmailVerification">
                            {{ __('resellerhub::messages.profile.resend_verification') }}
                        </button>
                    </p>
                    @if ($this->verificationLinkSent)
                        <p class="mt-2 font-bold text-emerald-600 dark:text-emerald-400">
                            {{ __('resellerhub::messages.profile.verification_sent') }}
                        </p>
                    @endif
                </x-ui.alert>
            @endif
        </div>

        <!-- Mobile -->
        {{-- phone-input's operator/hint line is hidden (only its error stays); the format rule is the label's info-tip --}}
        <div class="md:col-span-1">
            <div class="flex items-center gap-1.5 mb-2">
                <label for="mobile" class="{{ $labelTipClass }}">{{ __('resellerhub::messages.profile.mobile_label') }}</label>
                <x-ui.info-tip :title="__('resellerhub::messages.profile.mobile_label')"
                               text="شماره باید ۱۰ رقمی بوده و با ۹ شروع شود (بدون صفر اول، مثلاً ۹۱۲۳۴۵۶۷۸۹)."/>
            </div>
            <div class="[&_.pt-0\.5:not(:has(.text-rose-600))]:hidden!"
                 x-on:input="$nextTick(() => $wire.set('state.mobile', $el.querySelector('input[type=hidden]').value, false))">
                <x-ui.phone-input id="mobile" name="mobile" :value="$this->state['mobile'] ?? ''"/>
            </div>
            <x-input-error for="mobile" class="mt-2 text-xs text-red-500 font-bold"/>
        </div>

        <!-- Role (Readonly) -->
        <div class="md:col-span-1 flex flex-col md:gap-6 gap-4">
            <div class="flex items-center gap-1.5">
                <label class="{{ $labelTipClass }}">{{ __('resellerhub::messages.profile.roles_label') }}</label>
                <x-ui.info-tip :title="__('resellerhub::messages.profile.roles_label')"
                               :text="__('resellerhub::messages.profile.role_notice')"/>
            </div>
            <div class="flex flex-wrap gap-2">
                @forelse($userRolesDisplay as $role)
                    <x-ui.badge size="md">{{ $role }}</x-ui.badge>
                @empty
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('resellerhub::messages.profile.no_role') }}</span>
                @endforelse
            </div>
        </div>

        <!-- Categorized Custom Fields Sections -->
        @if($customFields->isNotEmpty())
            @php
                $groupedFields = $customFields->groupBy(function($item) {
                    return CustomUserField::resolveCategoryGroup($item->field_name, $item->category_group ?? null);
                });

                $categoryMeta = [
                    'contact' => [
                        'badge' => 'sky',
                        'title' => __('resellerhub::messages.profile.categories.contact_title'),
                        'desc' => __('resellerhub::messages.profile.categories.contact_desc'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />',
                    ],
                    'identity' => [
                        'badge' => 'indigo',
                        'title' => __('resellerhub::messages.profile.categories.identity_title'),
                        'desc' => __('resellerhub::messages.profile.categories.identity_desc'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />',
                    ],
                    'business' => [
                        'badge' => 'emerald',
                        'title' => __('resellerhub::messages.profile.categories.business_title'),
                        'desc' => __('resellerhub::messages.profile.categories.business_desc'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />',
                    ],
                    'system' => [
                        'badge' => 'amber',
                        'title' => __('resellerhub::messages.profile.categories.system_title'),
                        'desc' => __('resellerhub::messages.profile.categories.system_desc'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />',
                    ],
                    'general' => [
                        'badge' => 'purple',
                        'title' => __('resellerhub::messages.profile.categories.general_title'),
                        'desc' => __('resellerhub::messages.profile.categories.general_desc'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />',
                    ],
                ];
            @endphp

            @foreach($groupedFields as $grpKey => $fieldsInGroup)
                @php
                    $meta = $categoryMeta[$grpKey] ?? $categoryMeta['general'];
                @endphp
                <div class="md:col-span-2 pt-6 border-t border-gray-100 dark:border-gray-700 space-y-4">
                    <div
                        class="flex items-center justify-between gap-3 pb-2 border-b border-gray-100 dark:border-gray-800">
                        <div class="flex items-center gap-2.5">
                            <svg class="w-5 h-5 text-gray-500 dark:text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                {!! $meta['icon'] !!}
                            </svg>
                            <h3 class="{{ $titleClass }}">{{ $meta['title'] }}</h3>
                            <x-ui.info-tip :title="$meta['title']" :text="$meta['desc']"/>
                        </div>
                        <x-ui.badge :variant="$meta['badge']">
                            {{ __('resellerhub::messages.profile.fields_count', ['count' => count($fieldsInGroup)]) }}
                        </x-ui.badge>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-2">
                        @foreach($fieldsInGroup as $field)
                            @php
                                $existing = $customValues->get($field->field_name)?->value ?? '';
                                $type = strtolower($field->field_type ?? 'text');
                                if ($type === 'file') continue;

                                $isFullWidth = ($type === 'textarea');
                                $opts = null;
                                if (is_array($field->meta)) {
                                    $opts = $field->meta['options'] ?? null;
                                } elseif (is_string($field->meta)) {
                                    $decodedMeta = json_decode($field->meta, true);
                                    $opts = is_array($decodedMeta) ? ($decodedMeta['options'] ?? null) : null;
                                }
                                $isLtrField = in_array($type, ['number', 'email', 'url', 'tel', 'color']) || in_array($field->field_name, ['kdmly', 'national_code', 'national_id', 'melli_code']);
                            @endphp

                            <div class="{{ $isFullWidth ? 'md:col-span-2' : 'md:col-span-1' }}">
                                <label for="custom_{{ $field->field_name }}" class="{{ $labelClass }}">
                                    {{ $field->label }}
                                    @if($field->is_required)
                                        <span class="text-red-500">*</span>
                                    @endif
                                </label>

                                @if($type === 'textarea')
                                    <textarea id="custom_{{ $field->field_name }}"
                                              wire:model="state.custom.{{ $field->field_name }}" rows="3"
                                              class="{{ $inputClass }} resize-none leading-relaxed"></textarea>

                                @elseif($type === 'file')
                                    <div
                                        class="flex items-center justify-center w-full p-4 border border-dashed rounded-xl border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-900/50">
                                        <div class="text-sm text-center text-gray-500 dark:text-gray-400">
                                            {{ __('resellerhub::messages.profile.file_readonly_notice') }}
                                            @if($existing && is_string($existing))
                                                <div
                                                    class="mt-2 text-indigo-600 dark:text-indigo-400 font-bold">{{ __('resellerhub::messages.profile.file_uploaded_notice') }}</div>
                                            @endif
                                        </div>
                                    </div>

                                @elseif($type === 'select' && is_array($opts))
                                    <div class="[&_.truncate]:text-[11px]!">
                                        <x-ui.select id="custom_{{ $field->field_name }}"
                                                     wire:model="state.custom.{{ $field->field_name }}"
                                                     :value="$this->state['custom'][$field->field_name] ?? ''"
                                                     :placeholder="__('resellerhub::messages.profile.select_placeholder')"
                                                     :options="collect($opts)->mapWithKeys(fn ($o) => [$o => $o])->all()"/>
                                    </div>

                                @elseif($type === 'radio' && is_array($opts))
                                    <x-ui.segmented-button wire:model="state.custom.{{ $field->field_name }}"
                                                           :options="collect($opts)->mapWithKeys(fn ($o) => [$o => $o])->all()"/>

                                @elseif($type === 'checkbox' && is_array($opts))
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                                        @foreach($opts as $opt)
                                            <x-ui.checkbox card :label="$opt" :value="$opt"
                                                           wire:model="state.custom.{{ $field->field_name }}"/>
                                        @endforeach
                                    </div>

                                @else
                                    <input id="custom_{{ $field->field_name }}"
                                           type="{{ in_array($type, $inputTypes) ? $type : 'text' }}"
                                           class="{{ $inputClass }} {{ $isLtrField ? 'dir-ltr text-left font-mono' : '' }}"
                                           wire:model="state.custom.{{ $field->field_name }}"/>
                                @endif

                                <x-input-error for="custom.{{ $field->field_name }}"
                                               class="mt-2 text-xs text-red-500 font-bold"/>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        @endif
    </div>

    {{-- فوتر و ذخیره --}}
    <x-ui.submit-bar :sticky="false" :showCancel="false" wireTarget="updateProfileInformation"
                     submitDisabledExpr="!dirty || htmlInvalid || phoneInvalid"
                     :submitLabel="__('resellerhub::messages.profile.save_changes')"
                     :loadingLabel="__('resellerhub::messages.profile.saving')"
                     class="rounded-none! rounded-b-2xl! border-x-0! border-b-0! shadow-none! [&>div:empty]:hidden
                            max-sm:[&>div:last-child]:flex-col-reverse max-sm:[&>div:last-child]:items-stretch max-sm:[&>div:last-child>button]:flex-none">
        <x-action-message class="text-xs font-bold text-emerald-600 dark:text-emerald-400 max-sm:text-center" on="saved">
            {{ __('resellerhub::messages.profile.saved_success') }}
        </x-action-message>
    </x-ui.submit-bar>
</form>

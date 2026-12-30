{{-- the reseller's own form; loaded from the server when the step is reached --}}
@if (!$showCustomFieldsModal || $activeCustomStepSlug !== $c['slug'])
    <div class="flex flex-col gap-5 sm:gap-6">
        @include('resellerhub::livewire.dashboard.steps.header', ['submit' => null, 'actions' => null])
        @include('resellerhub::livewire.dashboard.steps.skeleton', ['rows' => 4])
    </div>
@else
{{-- data-no-double-submit: Livewire disables the button itself while saving --}}
<form wire:submit.prevent="saveCustomFields" class="flex flex-col gap-5 sm:gap-6 m-0" x-on:input="formDirty = true" x-on:change="formDirty = true" data-form-errors data-no-double-submit>
    @include('resellerhub::livewire.dashboard.steps.header', ['submit' => 'saveCustomFields', 'invalid' => 'false',
        'state' => '$wire.customFieldsForm',
        'filled' => \Illuminate\Support\Js::from(collect($activeCustomStepFields)->filter(fn ($f) => !empty($f['required']) || !empty($f['is_required']))->map(fn ($f) => $f['name'] ?? $f['field_name'] ?? '')->values()->all()) . ".every(name => ![undefined, null, '', false].includes(\$wire.customFieldsForm[name]))"])
    @if(empty($activeCustomStepFields))
        <x-ui.empty-state title="فیلد سفارشی برای این مرحله پیکربندی نشده است." description="می‌توانید دکمه ثبت را جهت تأیید گام بزنید."/>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 2xl:grid-cols-3 items-start gap-x-6 gap-y-5">
            @foreach($activeCustomStepFields as $field)
                @php
                    $fName = $field['name'] ?? $field['field_name'] ?? '';
                    $fLabel = $field['label'] ?? $fName;
                    $fType = strtolower($field['type'] ?? $field['field_type'] ?? 'text');
                    $fRequired = !empty($field['required']) || !empty($field['is_required']);
                    $fPlaceholder = $field['placeholder'] ?? '';
                    $fKey = 'customFieldsForm.' . $fName;
                    $fId = 'tour-field-' . $loop->index;
                    $hasError = $errors->has($fKey);
                    $isLtr = in_array($fType, ['email', 'url'], true);
                @endphp
                <div wire:key="{{ $activeCustomStepSlug }}-{{ $fId }}"
                     @class(['min-w-0', 'col-span-full' => $fType === 'textarea']) @if($hasError) data-invalid @endif @if($fRequired) data-required @endif>
                    <x-ui.field-label :for="$fId" :required="$fRequired" class="leading-5">{{ $fLabel }}</x-ui.field-label>

                    @if($fType === 'textarea')
                        <x-ui.textarea :id="$fId" wire:model="{{ $fKey }}" placeholder="{{ $fPlaceholder }}"/>
                    @elseif($fType === 'select')
                        @php
                            $selectOpts = [];
                            if (is_array($field['options'] ?? null)) {
                                $selectOpts = $field['options'];
                            } elseif (!empty($field['options'])) {
                                $selectOpts = array_map('trim', explode(',', $field['options']));
                            }
                        @endphp
                        {{-- x-ui.select drops wire:model, so the choice is handed to Livewire here --}}
                        <div class="[&_span]:text-xs!" wire:ignore
                             x-data="{ picked: @js((string) ($customFieldsForm[$fName] ?? '')) }"
                             x-init="$watch('picked', value => { $wire.set(@js($fKey), value, false); $dispatch('change', value); })">
                            <x-ui.select size="lg" :id="$fId" x-model="picked" :value="$customFieldsForm[$fName] ?? ''" placeholder="انتخاب کنید..."
                                         :options="collect($selectOpts)->mapWithKeys(fn ($o) => [$o => $o])->all()" :searchable="count($selectOpts) > 8"/>
                        </div>
                    @elseif($fType === 'checkbox')
                        <div class="[&>label]:min-h-11 [&>label]:bg-gray-50/70! dark:[&>label]:bg-gray-900/60!">
                            <x-ui.checkbox :card="true" size="sm" :id="$fId" value="1" wire:model="{{ $fKey }}" :label="$fPlaceholder ?: 'فعال‌سازی / تأیید'"/>
                        </div>
                    @elseif($fType === 'currency')
                        {{-- the component has no id prop; the label needs one --}}
                        <div x-init="$el.querySelector('input[type=text]').id = @js($fId)">
                            <x-ui.price-input wire:model="{{ $fKey }}" placeholder="{{ $fPlaceholder ?: 'مبلغ به تومان' }}"/>
                        </div>
                    @elseif($fType === 'tel')
                        {{-- «تلفن ثابت / فکس» in the reseller's settings --}}
                        <x-gazal.landline-input :id="$fId" wire:model="{{ $fKey }}"/>
                    @elseif($fType === 'number')
                        <x-gazal.number-input :id="$fId" wire:model="{{ $fKey }}" :placeholder="$fPlaceholder"/>
                    @elseif(in_array($fType, ['mobile', 'phone'], true))
                        {{-- the component keeps the clean number in its hidden input --}}
                        <div wire:ignore x-data x-on:input="$nextTick(() => $wire.set(@js($fKey), $el.querySelector('input[type=hidden]').value, false))">
                            <x-ui.phone-input :id="$fId" :name="$fName" :value="$customFieldsForm[$fName] ?? ''" :mode="$fType === 'mobile' ? 'mobile' : 'line'"
                                              :placeholder="$fPlaceholder ?: ($fType === 'mobile' ? '912 345 6789' : '')" :hint="false"/>
                        </div>
                    @elseif($fType === 'date' && preg_match('/birth|tavalod|تولد/iu', $fName . ' ' . $fLabel))
                        <x-gazal.birth-date :id="$fId" wire:model="{{ $fKey }}"/>
                    @elseif($fType === 'date')
                        {{-- the component keeps its own events, so the form hears about a picked date from here --}}
                        <div x-data x-init="$watch(() => $wire.customFieldsForm[@js($fName)], value => $dispatch('change', value))">
                            <x-ui.date-input :id="$fId" wire:model="{{ $fKey }}"/>
                        </div>
                    @elseif($fType === 'time')
                        <x-ui.time-picker wire:model="{{ $fKey }}" class="[&>[role=button]]:h-11! [&>[role=button]]:bg-gray-50/70! dark:[&>[role=button]]:bg-gray-900/60! [&>[role=button]]:text-xs! [&>[role=button]]:shadow-none!"/>
                    @else
                        <x-ui.input :type="in_array($fType, ['email', 'url'], true) ? $fType : 'text'" :ltr="$isLtr" :id="$fId" wire:model="{{ $fKey }}"
                                    :placeholder="$fPlaceholder ?: ($fType === 'url' ? 'https://...' : '')"/>
                    @endif

                    @error($fKey)
                    <p class="tour-error text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1.5">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        </div>
    @endif
</form>
@endif

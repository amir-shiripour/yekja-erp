@php
    use Modules\ContractForge\Support\SigningMode;$templateConfig = is_array($templateSigningConfig ?? null) && $templateSigningConfig !== []
        ? $templateSigningConfig
        : null;
    $modeValue = old('signing_mode', SigningMode::fromConfig($templateConfig)->value);
    $defaults = is_array($signingDefaults ?? null) ? $signingDefaults : [];
    $cfg = array_merge($defaults, $templateConfig ?? []);

    $cbEnabled = (string) old('signing_checkbox_enabled', !empty($cfg['checkbox_enabled']) ? '1' : '0') === '1';
    $cbRequired = (string) old('signing_checkbox_required', !empty($cfg['checkbox_required']) ? '1' : '0') === '1';
    $handEnabled = (string) old('signing_hand_enabled', !empty($cfg['hand_enabled']) ? '1' : '0') === '1';
    $handRequired = (string) old('signing_hand_required', !empty($cfg['hand_required']) ? '1' : '0') === '1';
    $otpEnabled = (string) old('signing_otp_enabled', !empty($cfg['otp_enabled']) ? '1' : '0') === '1';
    $otpRequired = (string) old('signing_otp_required', !empty($cfg['otp_required']) ? '1' : '0') === '1';
    $requireScroll = (string) old('signing_require_scroll', !empty($cfg['require_scroll']) ? '1' : '0') === '1';
    $embedHand = (string) old('signing_hand_embed_in_pdf', !empty($cfg['hand_embed_in_pdf']) ? '1' : '0') === '1';

    $modes = SigningMode::cases();
    $modeOptions = [];
    $modeDescriptions = [];
    foreach ($modes as $mode) {
        $modeOptions[] = [
            'value' => $mode->value,
            'label' => $mode->shortLabel(),
            'badge' => $mode === SigningMode::Strict ? 'مناسب KYC' : null,
        ];
        $modeDescriptions[$mode->value] = $mode->description();
    }
@endphp

<x-ui.card
    title="امضای الکترونیکی این قالب"
    tip="اگر تنظیمات امضا برای همه قراردادها یکی است، حالت «پیش‌فرض سامانه» را نگه دارید. برای قالب‌های KYC معمولاً حالت «استاندارد / KYC» مناسب است."
    tip-title="راهنمای امضای قالب"
    icon-tone="amber"
    body-class="p-4 sm:p-6 space-y-4"
    :x-data="json_encode([
        'mode' => $modeValue,
        'cb' => $cbEnabled,
        'hand' => $handEnabled,
        'otp' => $otpEnabled,
        'descriptions' => $modeDescriptions,
    ], JSON_UNESCAPED_UNICODE)"
>
    <x-slot:icon>
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
        </svg>
    </x-slot:icon>

    <div class="space-y-2">
        <x-ui.segmented-button
            name="signing_mode"
            model="mode"
            :options="$modeOptions"
            size="md"
            full-width
        />
        <p class="text-[11px] leading-5 text-gray-500 dark:text-gray-400" x-text="descriptions[mode]"></p>

        @error('signing_mode')
        <x-ui.alert variant="error" :dismissible="false">{{ $message }}</x-ui.alert>
        @enderror
    </div>

    {{-- Inherit summary --}}
    <div x-show="mode === 'inherit'" x-cloak>
        <x-ui.alert variant="info" title="پیش‌فرض سامانه" :dismissible="false">
            این قالب امضای اختصاصی ندارد و دقیقاً از تنظیمات امضای پیش‌فرض سامانه استفاده می‌کند.
            @can('contractforge.settings.manage')
                <a href="{{ route('user.contracts.settings.edit') }}"
                   class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">مشاهده تنظیمات پیش‌فرض</a>
            @endcan
        </x-ui.alert>
    </div>

    {{-- Simple summary --}}
    <div x-show="mode === 'simple'" x-cloak>
        <x-ui.alert variant="info" title="مراحل امضای این قالب" :dismissible="false">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <x-ui.badge variant="emerald">۱. تأیید مطالعه مفاد (اجباری)</x-ui.badge>
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">فقط چک‌باکس مطالعه اجباری است؛ امضای دستی و OTP
                    برای این قالب غیرفعال می‌شوند.</p>
            </div>
        </x-ui.alert>
    </div>

    {{-- Strict summary --}}
    <div x-show="mode === 'strict'" x-cloak>
        <x-ui.alert variant="warning" title="مراحل امضای این قالب" :dismissible="false">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <x-ui.badge variant="emerald">۱. تأیید مطالعه مفاد (اجباری)</x-ui.badge>
                    <x-ui.badge variant="indigo">۲. امضای دستی (اجباری)</x-ui.badge>
                    <x-ui.badge variant="amber">۳. تأیید پیامکی OTP (اجباری)</x-ui.badge>
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">طول کد، اعتبار، متن پیامک و سایر پارامترهای OTP
                    از تنظیمات پیش‌فرض سامانه خوانده می‌شود.</p>
            </div>
        </x-ui.alert>
    </div>

    {{-- Custom settings --}}
    <div x-show="mode === 'custom'" x-cloak class="space-y-4 pt-2 border-t border-gray-100 dark:border-gray-700/60">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-start">
            {{-- Checkbox --}}
            <x-ui.card title="تأیید مطالعه مفاد" icon-tone="emerald" body-class="p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs text-gray-600 dark:text-gray-300">فعال</span>
                    <div>
                        <input type="hidden" name="signing_checkbox_enabled" value="0">
                        <x-ui.toggle name="signing_checkbox_enabled" :checked="$cbEnabled" color="indigo"
                                     x-on:change="cb = $event.target.checked"/>
                    </div>
                </div>
                <div x-show="cb" class="flex items-center justify-between gap-2">
                    <span class="text-xs text-gray-600 dark:text-gray-300">اجباری</span>
                    <div>
                        <input type="hidden" name="signing_checkbox_required" value="0">
                        <x-ui.toggle name="signing_checkbox_required" :checked="$cbRequired" color="emerald"/>
                    </div>
                </div>
                <div x-show="cb" class="space-y-1.5">
                    <x-ui.field-label for="signing_checkbox_text">متن چک‌باکس پذیرش</x-ui.field-label>
                    <x-ui.textarea
                        id="signing_checkbox_text"
                        name="signing_checkbox_text"
                        rows="2"
                        placeholder="{{ $defaults['checkbox_text'] ?? 'کلیه مفاد، شرایط و پیوست‌های این قرارداد را با دقت مطالعه کرده و می‌پذیرم.' }}"
                    >{{ old('signing_checkbox_text', $templateConfig['checkbox_text'] ?? '') }}</x-ui.textarea>
                    <p class="text-[11px] text-gray-400">خالی بگذارید تا متن پیش‌فرض سامانه استفاده شود.</p>
                </div>
                <div x-show="cb"
                     class="flex items-center justify-between gap-2 pt-2 border-t border-gray-100 dark:border-gray-700/60">
                    <span
                        class="text-xs text-gray-600 dark:text-gray-300">الزام مطالعه کامل متن (اسکرول تا انتها)</span>
                    <div>
                        <input type="hidden" name="signing_require_scroll" value="0">
                        <x-ui.toggle name="signing_require_scroll" :checked="$requireScroll" color="indigo"/>
                    </div>
                </div>
            </x-ui.card>

            {{-- Hand signature --}}
            <x-ui.card title="امضای دستی دیجیتال" icon-tone="indigo" body-class="p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs text-gray-600 dark:text-gray-300">فعال</span>
                    <div>
                        <input type="hidden" name="signing_hand_enabled" value="0">
                        <x-ui.toggle name="signing_hand_enabled" :checked="$handEnabled" color="indigo"
                                     x-on:change="hand = $event.target.checked"/>
                    </div>
                </div>
                <div x-show="hand" class="flex items-center justify-between gap-2">
                    <span class="text-xs text-gray-600 dark:text-gray-300">اجباری</span>
                    <div>
                        <input type="hidden" name="signing_hand_required" value="0">
                        <x-ui.toggle name="signing_hand_required" :checked="$handRequired" color="emerald"/>
                    </div>
                </div>
                <div x-show="hand" class="flex items-center justify-between gap-2">
                    <span class="text-xs text-gray-600 dark:text-gray-300">درج امضا در PDF</span>
                    <div>
                        <input type="hidden" name="signing_hand_embed_in_pdf" value="0">
                        <x-ui.toggle name="signing_hand_embed_in_pdf" :checked="$embedHand" color="indigo"/>
                    </div>
                </div>
            </x-ui.card>

            {{-- OTP --}}
            <x-ui.card title="تأیید پیامکی (OTP)" icon-tone="amber" body-class="p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs text-gray-600 dark:text-gray-300">فعال</span>
                    <div>
                        <input type="hidden" name="signing_otp_enabled" value="0">
                        <x-ui.toggle name="signing_otp_enabled" :checked="$otpEnabled" color="indigo"
                                     x-on:change="otp = $event.target.checked"/>
                    </div>
                </div>
                <div x-show="otp" class="flex items-center justify-between gap-2">
                    <span class="text-xs text-gray-600 dark:text-gray-300">اجباری</span>
                    <div>
                        <input type="hidden" name="signing_otp_required" value="0">
                        <x-ui.toggle name="signing_otp_required" :checked="$otpRequired" color="emerald"/>
                    </div>
                </div>
            </x-ui.card>
        </div>

        <div x-show="otp" x-cloak>
            <x-ui.card title="تنظیمات OTP این قالب (اختیاری)" icon-tone="amber" body-class="p-4 space-y-3">
                <p class="text-[11px] text-gray-500 dark:text-gray-400">هر فیلد را خالی بگذارید تا مقدار پیش‌فرض سامانه
                    استفاده شود.</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <x-ui.field-label for="signing_otp_pattern_id">شناسه الگوی پیامک</x-ui.field-label>
                        <x-ui.input
                            id="signing_otp_pattern_id"
                            name="signing_otp_pattern_id"
                            :ltr="true"
                            value="{{ old('signing_otp_pattern_id', $templateConfig['otp_pattern_id'] ?? '') }}"
                            placeholder="{{ $defaults['otp_pattern_id'] ?: 'خالی = پیامک متنی' }}"
                        />
                    </div>
                    <div>
                        <x-ui.field-label for="signing_otp_message_template">قالب پیامک</x-ui.field-label>
                        <x-ui.input
                            id="signing_otp_message_template"
                            name="signing_otp_message_template"
                            :ltr="true"
                            value="{{ old('signing_otp_message_template', $templateConfig['otp_message_template'] ?? '') }}"
                            placeholder="{{ $defaults['otp_message_template'] ?? 'کد تأیید امضای قرارداد {contract_number}: {code}' }}"
                        />
                    </div>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                    @foreach([
                        ['signing_otp_length', 'otp_length', 'طول کد (۴ تا ۸)'],
                        ['signing_otp_ttl', 'otp_ttl', 'اعتبار (دقیقه)'],
                        ['signing_otp_cooldown', 'otp_cooldown', 'فاصله ارسال مجدد (ثانیه)'],
                        ['signing_otp_max_resends', 'otp_max_resends', 'حداکثر ارسال در ساعت'],
                        ['signing_otp_max_attempts', 'otp_max_attempts', 'حداکثر تلاش نامعتبر'],
                    ] as [$inputName, $key, $label])
                        <div>
                            <x-ui.field-label :for="$inputName">{{ $label }}</x-ui.field-label>
                            <x-ui.input
                                type="number"
                                :id="$inputName"
                                :name="$inputName"
                                value="{{ old($inputName, $templateConfig[$key] ?? '') }}"
                                placeholder="{{ $defaults[$key] ?? '' }}"
                            />
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>
    </div>
</x-ui.card>

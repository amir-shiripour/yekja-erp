@php
    $hasTemplateConfig = is_array($templateSigningConfig ?? null) && $templateSigningConfig !== [];
    $cfg = array_merge($signingDefaults ?? [], $hasTemplateConfig ? $templateSigningConfig : []);
    $isEnabled = (string) old('signing_config_enabled', $hasTemplateConfig ? '1' : '0') === '1';

    $cbEnabled = (string) old('signing_checkbox_enabled', !empty($cfg['checkbox_enabled']) ? '1' : '0') === '1';
    $cbRequired = (string) old('signing_checkbox_required', !empty($cfg['checkbox_required']) ? '1' : '0') === '1';
    $handEnabled = (string) old('signing_hand_enabled', !empty($cfg['hand_enabled']) ? '1' : '0') === '1';
    $handRequired = (string) old('signing_hand_required', !empty($cfg['hand_required']) ? '1' : '0') === '1';
    $otpEnabled = (string) old('signing_otp_enabled', !empty($cfg['otp_enabled']) ? '1' : '0') === '1';
    $otpRequired = (string) old('signing_otp_required', !empty($cfg['otp_required']) ? '1' : '0') === '1';
    $requireScroll = (string) old('signing_require_scroll', !empty($cfg['require_scroll']) ? '1' : '0') === '1';
    $embedHand = (string) old('signing_hand_embed_in_pdf', !empty($cfg['hand_embed_in_pdf']) ? '1' : '0') === '1';
@endphp

<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-5 space-y-4"
     x-data="{ enabled: @js($isEnabled) }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">تنظیمات امضای الکترونیکی این قالب</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                با فعال‌سازی این بخش، مراحل امضا برای قراردادهای این قالب (مثلاً قرارداد احراز هویت) به‌صورت چندمرحله‌ای و مستقل از تنظیمات پیش‌فرض مستأجر اعمال می‌شود.
            </p>
        </div>
        <label class="inline-flex items-center gap-2 text-xs font-bold text-gray-700 dark:text-gray-200 shrink-0 cursor-pointer">
            <input type="hidden" name="signing_config_enabled" value="0">
            <input type="checkbox" name="signing_config_enabled" value="1" class="ui-cb-input" x-model="enabled"
                   @checked($isEnabled)>
            <span>تنظیمات اختصاصی این قالب</span>
        </label>
    </div>

    <div x-show="enabled" x-cloak class="space-y-4 pt-2 border-t border-gray-100 dark:border-gray-700/60">
        <p class="text-[11px] text-gray-500 dark:text-gray-400">
            ترتیب مراحل: تأیید مفاد (چک‌باکس) ← امضای دستی دیجیتال ← تأیید پیامکی (OTP)
        </p>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60 space-y-2">
                <div class="text-xs font-bold text-gray-800 dark:text-gray-100">۱) تأیید مطالعه مفاد (چک‌باکس)</div>
                <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300 cursor-pointer">
                    <input type="hidden" name="signing_checkbox_enabled" value="0">
                    <input type="checkbox" name="signing_checkbox_enabled" value="1" class="ui-cb-input" @checked($cbEnabled)>
                    فعال
                </label>
                <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300 cursor-pointer">
                    <input type="hidden" name="signing_checkbox_required" value="0">
                    <input type="checkbox" name="signing_checkbox_required" value="1" class="ui-cb-input" @checked($cbRequired)>
                    اجباری
                </label>
            </div>

            <div class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60 space-y-2">
                <div class="text-xs font-bold text-gray-800 dark:text-gray-100">۲) امضای دستی دیجیتال</div>
                <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300 cursor-pointer">
                    <input type="hidden" name="signing_hand_enabled" value="0">
                    <input type="checkbox" name="signing_hand_enabled" value="1" class="ui-cb-input" @checked($handEnabled)>
                    فعال
                </label>
                <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300 cursor-pointer">
                    <input type="hidden" name="signing_hand_required" value="0">
                    <input type="checkbox" name="signing_hand_required" value="1" class="ui-cb-input" @checked($handRequired)>
                    اجباری
                </label>
                <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300 cursor-pointer">
                    <input type="hidden" name="signing_hand_embed_in_pdf" value="0">
                    <input type="checkbox" name="signing_hand_embed_in_pdf" value="1" class="ui-cb-input" @checked($embedHand)>
                    درج امضا در PDF
                </label>
            </div>

            <div class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60 space-y-2">
                <div class="text-xs font-bold text-gray-800 dark:text-gray-100">۳) تأیید پیامکی (OTP)</div>
                <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300 cursor-pointer">
                    <input type="hidden" name="signing_otp_enabled" value="0">
                    <input type="checkbox" name="signing_otp_enabled" value="1" class="ui-cb-input" @checked($otpEnabled)>
                    فعال
                </label>
                <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300 cursor-pointer">
                    <input type="hidden" name="signing_otp_required" value="0">
                    <input type="checkbox" name="signing_otp_required" value="1" class="ui-cb-input" @checked($otpRequired)>
                    اجباری
                </label>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">متن چک‌باکس پذیرش</label>
                <textarea name="signing_checkbox_text" rows="2"
                          class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 p-3 text-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">{{ old('signing_checkbox_text', $cfg['checkbox_text'] ?? '') }}</textarea>
            </div>
            <div class="space-y-3">
                <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300 cursor-pointer">
                    <input type="hidden" name="signing_require_scroll" value="0">
                    <input type="checkbox" name="signing_require_scroll" value="1" class="ui-cb-input" @checked($requireScroll)>
                    الزام مطالعه کامل متن (اسکرول تا انتها) پیش از تأیید
                </label>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">قالب پیامک OTP</label>
                    <input type="text" name="signing_otp_message_template" dir="ltr"
                           value="{{ old('signing_otp_message_template', $cfg['otp_message_template'] ?? 'کد تأیید امضای قرارداد {contract_number}: {code}') }}"
                           class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none">
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
            <div>
                <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">طول کد (۴ تا ۸)</label>
                <input type="number" name="signing_otp_length" min="4" max="8" value="{{ old('signing_otp_length', $cfg['otp_length'] ?? 5) }}"
                       class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">اعتبار (دقیقه)</label>
                <input type="number" name="signing_otp_ttl" min="1" max="15" value="{{ old('signing_otp_ttl', $cfg['otp_ttl'] ?? 3) }}"
                       class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">فاصله ارسال مجدد (ثانیه)</label>
                <input type="number" name="signing_otp_cooldown" min="15" max="300" value="{{ old('signing_otp_cooldown', $cfg['otp_cooldown'] ?? 60) }}"
                       class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">حداکثر ارسال در ساعت</label>
                <input type="number" name="signing_otp_max_resends" min="1" max="10" value="{{ old('signing_otp_max_resends', $cfg['otp_max_resends'] ?? 5) }}"
                       class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">حداکثر تلاش نامعتبر</label>
                <input type="number" name="signing_otp_max_attempts" min="3" max="10" value="{{ old('signing_otp_max_attempts', $cfg['otp_max_attempts'] ?? 5) }}"
                       class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">شناسه الگوی پیامک (اختیاری)</label>
            <input type="text" name="signing_otp_pattern_id" dir="ltr"
                   value="{{ old('signing_otp_pattern_id', $cfg['otp_pattern_id'] ?? '') }}"
                   class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none"
                   placeholder="pattern id — خالی = ارسال پیامک متنی">
        </div>
    </div>
</div>

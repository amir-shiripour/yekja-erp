<?php

namespace Modules\Booking\Http\Controllers\Web;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Modules\Booking\Entities\Appointment;
use Modules\Booking\Entities\BookingService;
use Modules\Booking\Entities\BookingSetting;
use Modules\Booking\Entities\BookingPayment;
use Modules\Booking\Services\AppointmentService;
use Modules\Booking\Services\BookingEngine;
use Modules\Booking\Services\GuestVerificationSession;
use Modules\Booking\Services\PaymentService;
use App\Tenancy\PublicSite\PublicSiteContext;
use Modules\Clients\Entities\ClientSetting;
use Modules\Clients\Entities\Client;
use Modules\Clients\Entities\ClientStatus;
use Modules\Clients\App\Services\ClientFormService;
use Modules\Clients\App\Http\Controllers\Portal\ClientAuthController;
use Modules\Sms\Entities\SmsOtp;
use Modules\Sms\Services\SmsManager;
use Modules\Sms\Entities\SmsGatewaySetting;
use Modules\Sms\Entities\SmsMessage;
use Modules\Settings\Entities\Setting;
use Morilog\Jalali\CalendarUtils;
use Carbon\Carbon;

class OnlineBookingController extends Controller
{
    private function applyTax($price, $settings)
    {
        $price = (float) $price;
        if (!$settings->tax_enabled) {
            return $price;
        }
        $amount = (float) $settings->tax_amount;
        if ($settings->tax_type === 'PERCENT') {
            return $price + ($price * $amount / 100);
        }
        return $price + $amount;
    }

    public function index(BookingEngine $engine, PublicSiteContext $context)
    {
        $context->applyProviderLabels();
        $settings = BookingSetting::current();
        $flow = $settings->user_appointment_flow ?? 'SERVICE_FIRST';
        $bookingStatus = $context->bookingStatus();
        $bookingActive = $bookingStatus === PublicSiteContext::ACTIVE;

        // فقط سرویس‌های فعال را بگیر
        $services = BookingService::query()
            ->where('status', BookingService::STATUS_ACTIVE)
            ->with(['serviceProviders' => function ($query) {
                $query->where('is_active', true)->with([
                    'provider.profile',
                    'provider.doctorMedia',
                ]);
            }])
            ->orderBy('name')
            ->get();

        // فیلتر کردن سرویس‌هایی که حداقل یک provider فعال دارند و امکان رزرو آنلاین دارند
        $availableServices = $services->filter(function ($service) use ($engine, $settings) {
            // اگر رزرو آنلاین در سطح global غیرفعال است
            if (!$settings->global_online_booking_enabled) {
                return false;
            }

            // بررسی اینکه آیا حداقل یک provider فعال دارد که امکان رزرو آنلاین دارد
            foreach ($service->serviceProviders as $sp) {
                if ($sp->is_active && $engine->isOnlineBookingEnabled($service->id, $sp->provider_user_id)) {
                    return true;
                }
            }

            return false;
        });

        // محاسبه و اعمال ارزش افزوده (مالیات) روی تمام سرویس‌ها
        $availableServices->transform(function ($service) use ($settings) {
            $service->final_price = $this->applyTax($service->base_price, $settings);
            return $service;
        });

        if (!$bookingActive) {
            $availableServices = collect();
        }

        // A tenant with only one online provider has no provider list page:
        // services are shown directly and the provider is preselected on each
        // service booking page.
        if ($flow === 'PROVIDER_FIRST' && $context->hasSingleOnlineProvider()) {
            $flow = 'SERVICE_FIRST';
        }

        // اگر جریان روی "ارائه‌دهنده اول" بود، لیست پزشکان را استخراج و نمایش می‌دهیم
        if ($flow === 'PROVIDER_FIRST') {

            $providers = collect();

            foreach ($availableServices as $service) {

                foreach ($service->serviceProviders as $sp) {

                    if ($sp->is_active &&
                        $engine->isOnlineBookingEnabled($service->id, $sp->provider_user_id)) {

                        $prov = $sp->provider;

                        if ($prov && $prov->profile) {
                            $prov->bio = $prov->profile->bio ?? null;
                            $prov->avatar = $prov->profile->avatar ?? null;
                            $prov->checked_inputs = $prov->profile->checked_inputs ?? [];
                            $media = $prov->doctorMedia ?? collect();
                            $prov->gallery = $media->where('type', 'photo')->values()->toArray();
                            $prov->videos  = $media->where('type', 'video')->values()->toArray();
                        }

                        if ($prov && !$providers->contains('id', $prov->id)) {

                            $prov->min_price = $service->final_price;

                            $providers->push($prov);

                        } elseif ($prov) {

                            $existingProv = $providers->firstWhere('id', $prov->id);

                            if ($existingProv) {

                                $existingProv->min_price = min(
                                    $existingProv->min_price,
                                    $service->final_price
                                );
                            }
                        }
                    }
                }
            }
            return view('booking::web.index', [
                'items' => $providers,
                'flow' => $flow,
                'settings' => $settings,
                'bookingStatus' => $bookingStatus,
                'bookingStatusMessage' => $context->statusMessage($bookingStatus),
            ]);
        }


        return view('booking::web.index', [
            'items' => $availableServices,
            'flow' => $flow,
            'settings' => $settings,
            'bookingStatus' => $bookingStatus,
            'bookingStatusMessage' => $context->statusMessage($bookingStatus),
        ]);
    }

    /**
     * Public list of online-bookable providers.
     * When the tenant has only one online provider, the list page does not
     * exist and the visitor is sent straight to that provider's profile.
     */
    public function providers(BookingEngine $engine, PublicSiteContext $context)
    {
        $context->applyProviderLabels();
        $settings = BookingSetting::current();
        $bookingStatus = $context->bookingStatus();
        $bookingActive = $bookingStatus === PublicSiteContext::ACTIVE;

        if (!$bookingActive) {
            return view('booking::web.index', [
                'items' => collect(),
                'flow' => 'PROVIDER_FIRST',
                'settings' => $settings,
                'bookingStatus' => $bookingStatus,
                'bookingStatusMessage' => $context->statusMessage($bookingStatus),
            ]);
        }

        $onlineProviders = $context->onlineProviders();
        if ($onlineProviders->count() === 1) {
            return redirect()->route('booking.public.provider', $onlineProviders->first()->id);
        }

        $services = BookingService::query()
            ->where('status', BookingService::STATUS_ACTIVE)
            ->with(['serviceProviders' => function ($query) {
                $query->where('is_active', true)->with(['provider.profile', 'provider.doctorMedia']);
            }])
            ->get();

        $providers = collect();
        foreach ($services as $service) {
            $price = $this->applyTax($service->base_price, $settings);

            foreach ($service->serviceProviders as $sp) {
                if (!$sp->is_active || !$engine->isOnlineBookingEnabled($service->id, $sp->provider_user_id)) {
                    continue;
                }

                $provider = $sp->provider;
                if (!$provider) {
                    continue;
                }

                if ($providers->contains('id', $provider->id)) {
                    $existing = $providers->firstWhere('id', $provider->id);
                    if ($existing) {
                        $existing->min_price = min((float) ($existing->min_price ?? $price), (float) $price);
                    }
                    continue;
                }

                $provider->min_price = $price;
                $providers->push($provider);
            }
        }

        return view('booking::web.index', [
            'items' => $providers->values(),
            'flow' => 'PROVIDER_FIRST',
            'settings' => $settings,
            'bookingStatus' => $bookingStatus,
            'bookingStatusMessage' => $context->statusMessage($bookingStatus),
        ]);
    }

    public function service(Request $request, BookingService $service, PublicSiteContext $context)
    {
        $context->applyProviderLabels();
        $service->load([
            'serviceProviders.provider.profile',
            'serviceProviders.provider.doctorMedia',
            'appointmentForm',
        ]);
        $settings = BookingSetting::current();
        $bookingStatus = $context->bookingStatus();
        $bookingStatusMessage = $context->statusMessage($bookingStatus);

        // اعمال مالیات برای نمایش نهایی
        $service->final_price = $this->applyTax($service->base_price, $settings);

        $now = Carbon::now();
        $jDate = CalendarUtils::toJalali($now->year, $now->month, $now->day);
        $currentJalali = [
            'year' => $jDate[0],
            'month' => $jDate[1],
            'day' => $jDate[2],
        ];

        $paymentContext = $this->resolvePaymentContext($service);

        // Provider preselected from the public provider page: the visitor chose
        // this provider there, so the provider step is skipped and locked.
        $requestedProviderId = (int) $request->query('provider', 0) ?: null;

        $client = Auth::guard('client')->user();
        $clientFields = $client ? [] : app(ClientFormService::class)->registrationFieldsForView();
        $guestVerifiedPhone = $client ? '' : (string) (app(GuestVerificationSession::class)->phone($request) ?? '');

        return view('booking::web.service', compact('service', 'settings', 'currentJalali', 'paymentContext', 'bookingStatus', 'bookingStatusMessage', 'requestedProviderId', 'clientFields', 'guestVerifiedPhone'));
    }

    /**
     * Build payment methods / gateways / bank accounts for the public booking page
     * from the same settings the client portal uses (settings table).
     */
    public function resolvePaymentContext(BookingService $service, ?int $providerUserId = null): array
    {
        $settings = BookingSetting::current();

        $settingsMap = app(\Modules\Settings\Services\TenantSettingsService::class)->all();

        $activeRaw = $settingsMap['active_payment_methods'] ?? '[]';
        $activeMethods = is_string($activeRaw)
            ? (json_decode($activeRaw, true) ?: [])
            : (is_array($activeRaw) ? $activeRaw : []);
        if (!is_array($activeMethods)) {
            $activeMethods = [];
        }

        $onlineGateways = [];
        if (($settingsMap['zarinpal_status'] ?? '') === 'active') {
            $onlineGateways[] = ['id' => 'zarinpal', 'label' => 'درگاه زرین‌پال'];
        }
        if (($settingsMap['zibal_status'] ?? '') === 'active') {
            $onlineGateways[] = ['id' => 'zibal', 'label' => 'درگاه زیبال'];
        }
        if (($settingsMap['behpardakht_status'] ?? '') === 'active') {
            $onlineGateways[] = ['id' => 'behpardakht', 'label' => 'درگاه بهپرداخت ملت'];
        }
        if (($settingsMap['sep_status'] ?? '') === 'active') {
            $onlineGateways[] = ['id' => 'sep', 'label' => 'درگاه سامان کیش (سپ)'];
        }

        $rawAccounts = is_string($settingsMap['bank_transfer_accounts'] ?? null)
            ? (json_decode($settingsMap['bank_transfer_accounts'], true) ?: [])
            : (is_array($settingsMap['bank_transfer_accounts'] ?? null) ? $settingsMap['bank_transfer_accounts'] : []);
        $activeBankAccounts = array_filter($rawAccounts, function ($acc) {
            return !isset($acc['is_active']) || filter_var($acc['is_active'], FILTER_VALIDATE_BOOLEAN);
        });
        $bankAccounts = array_values(array_map(function ($acc, $index) {
            return [
                'id' => $acc['id'] ?? ($acc['bank_name'] ?? ('acc_' . $index)),
                'bank_name' => $acc['bank_name'] ?? 'بانک',
                'owner_name' => $acc['owner_name'] ?? ($acc['owner'] ?? ($acc['name'] ?? '')),
                'card_number' => !empty($acc['card_number']) ? preg_replace('/[^0-9]/', '', $acc['card_number']) : '',
                'account_number' => $acc['account_number'] ?? '',
                'iban' => $acc['iban'] ?? '',
            ];
        }, $activeBankAccounts, array_keys($activeBankAccounts)));

        $posDevices = is_string($settingsMap['pos_devices'] ?? null) ? (json_decode($settingsMap['pos_devices'], true) ?: []) : [];
        $installmentTypes = is_string($settingsMap['installment_types'] ?? null) ? (json_decode($settingsMap['installment_types'], true) ?: []) : [];

        $allMethodLabels = [
            'online' => 'درگاه پرداخت آنلاین',
            'pos' => 'دستگاه کارتخوان (POS)',
            'transfer' => 'انتقال بانکی / کارت به کارت (شبا)',
            'cod' => 'پرداخت در محل (نقد)',
            'installment' => 'پرداخت قسطی / چک',
        ];

        $availablePaymentMethods = [];
        if (in_array('online', $activeMethods, true) && !empty($onlineGateways)) {
            $availablePaymentMethods['online'] = $allMethodLabels['online'];
        }
        if (in_array('pos', $activeMethods, true) && ($settingsMap['pos_status'] ?? '') === 'active') {
            $availablePaymentMethods['pos'] = $allMethodLabels['pos'];
        }
        if (in_array('transfer', $activeMethods, true) && ($settingsMap['bank_transfer_status'] ?? '') === 'active' && !empty($bankAccounts)) {
            $availablePaymentMethods['transfer'] = $allMethodLabels['transfer'];
        }
        if (in_array('cod', $activeMethods, true) && ($settingsMap['cod_status'] ?? '') === 'active') {
            $availablePaymentMethods['cod'] = $allMethodLabels['cod'];
        }
        if (in_array('installment', $activeMethods, true) && ($settingsMap['installment_status'] ?? '') === 'active') {
            $availablePaymentMethods['installment'] = $allMethodLabels['installment'];
        }

        // Enforce the current tenant's KYC tier: unverified sub-tenants must not
        // see or be able to submit payment methods their tier has not unlocked.
        if (class_exists(\Modules\ResellerHub\App\Services\Kyc\KycGateService::class)) {
            $availablePaymentMethods = app(\Modules\ResellerHub\App\Services\Kyc\KycGateService::class)
                ->filterPaymentMethodsForCurrentTenant($availablePaymentMethods);
        }

        $paymentSubItems = [
            'pos' => array_values(array_map(fn ($d) => [
                'id' => $d['id'] ?? ($d['name'] ?? ''),
                'label' => ($d['name'] ?? 'کارتخوان') . (!empty($d['account_number']) ? ' (حساب: ' . $d['account_number'] . ')' : ''),
            ], $posDevices)),
            'transfer' => array_values(array_map(fn ($a) => [
                'id' => $a['id'] ?? ($a['bank_name'] ?? ''),
                'label' => ($a['bank_name'] ?? 'بانک')
                    . (!empty($a['owner_name']) ? ' - ' . $a['owner_name'] : '')
                    . (!empty($a['card_number']) ? ' (' . $a['card_number'] . ')' : (!empty($a['iban']) ? ' (' . $a['iban'] . ')' : '')),
            ], $bankAccounts)),
            'installment' => array_values(array_map(fn ($i) => [
                'id' => $i['id'] ?? ($i['title'] ?? ''),
                'label' => ($i['title'] ?? 'طرح اقساطی') . (!empty($i['default_tier_config']['max_months']) ? ' (' . $i['default_tier_config']['max_months'] . ' ماهه)' : ''),
            ], $installmentTypes)),
            'online' => $onlineGateways,
        ];

        $paymentService = app(PaymentService::class);

        $providerAmounts = [];
        $requiresPayment = false;
        $service->loadMissing('serviceProviders');
        foreach ($service->serviceProviders->where('is_active', true) as $sp) {
            $amount = (float) $paymentService->calculateAmount($service, $sp);
            if ($amount <= 0 && $service->payment_mode === BookingService::PAYMENT_MODE_NONE) {
                // Pay-at-venue services: the summary still shows the real price
                // instead of 0; no online payment is required.
                $displayPrice = (float) $sp->effectivePrice();
                if ($displayPrice <= 0) {
                    $displayPrice = (float) $service->base_price;
                }
                $amount = $this->applyTax($displayPrice, $settings);
            }
            $providerAmounts[(string) $sp->provider_user_id] = $amount;
            if ($amount > 0 && ($settings->tax_enabled || $service->payment_mode !== BookingService::PAYMENT_MODE_NONE)) {
                $requiresPayment = true;
            }
        }

        if ($providerUserId !== null && isset($providerAmounts[(string) $providerUserId])) {
            $amount = $providerAmounts[(string) $providerUserId];
        } else {
            $amount = $providerAmounts ? reset($providerAmounts) : (float) $paymentService->calculateAmount($service, new \Modules\Booking\Entities\BookingServiceProvider(['service_id' => $service->id]));
        }
        if ($amount <= 0 && $service->payment_mode === BookingService::PAYMENT_MODE_NONE) {
            $amount = $this->applyTax($service->base_price, $settings);
        }

        return [
            'availablePaymentMethods' => $availablePaymentMethods,
            'paymentSubItems' => $paymentSubItems,
            'bankAccounts' => $bankAccounts,
            'onlineGateways' => $onlineGateways,
            'requiresPayment' => $requiresPayment,
            'amount' => (float) $amount,
            'providerAmounts' => $providerAmounts,
            'defaultPaymentGateway' => $settingsMap['default_payment_gateway'] ?? null,
            'currencyLabel' => ($settings->currency_unit ?? 'IRT') === 'IRR' ? 'ریال' : 'تومان',
        ];
    }

    private function normalizePhone(?string $phone): string
    {
        return ClientAuthController::normalizePhoneNumber($phone);
    }

    private function isValidMobile(string $phone): bool
    {
        return strlen($phone) === 11 && str_starts_with($phone, '09');
    }

    private function findClientByPhone(string $phone): ?Client
    {
        if ($phone === '') {
            return null;
        }

        return Client::query()
            ->where('phone', $phone)
            ->first()
            ?: Client::query()->where('username', $phone)->first();
    }

    private function makeClientUsername(string $phone): string
    {
        $username = $phone;
        $counter = 1;
        while (Client::query()->where('username', $username)->exists()) {
            $username = $phone . '_' . $counter++;
        }
        return $username;
    }

    private function formFieldOptions(array $field): array
    {
        $raw = $field['options'] ?? null;
        if (is_string($raw)) {
            return array_values(array_filter(array_map('trim', explode(',', $raw)), fn ($v) => $v !== ''));
        }
        if (is_array($raw)) {
            return array_values(array_map('strval', $raw));
        }
        return [];
    }

    private function rangeBounds(array $field): array
    {
        $options = $this->formFieldOptions($field);
        if (count($options) >= 2 && is_numeric($options[0]) && is_numeric($options[1]) && (float) $options[1] > (float) $options[0]) {
            return [(int) $options[0], (int) $options[1]];
        }
        return [0, 10];
    }

    public function sendBookingOtp(Request $request, SmsManager $sms, PublicSiteContext $context)
    {
        if (! $context->isBookingActive()) {
            return response()->json([
                'success' => false,
                'message' => 'رزرو آنلاین در حال حاضر فعال نیست.',
            ], 422);
        }

        $data = $request->validate([
            'phone' => ['required', 'string'],
        ]);

        $phone = $this->normalizePhone($data['phone']);
        if (! $this->isValidMobile($phone)) {
            return response()->json([
                'success' => false,
                'message' => 'شماره موبایل معتبر وارد کنید. مثال: ۰۹۱۲۳۴۵۶۷۸۹',
            ], 422);
        }

        // Do not create the client before the OTP is verified.
        $client = $this->findClientByPhone($phone);

        $otpLength         = (int) ClientSetting::getValue('auth.otp_length', 5);
        $otpTtl            = (int) ClientSetting::getValue('auth.otp_ttl', 5);
        $otpResendInterval = (int) ClientSetting::getValue('auth.otp_resend_interval', 60);
        $otpMaxRequests    = (int) ClientSetting::getValue('auth.otp_max_requests', 3);

        $otpLength = max(3, min(10, $otpLength));
        $otpTtl = max(1, min(60, $otpTtl));
        $otpResendInterval = max(10, min(600, $otpResendInterval));
        $otpMaxRequests = max(1, min(10, $otpMaxRequests));

        $context = 'booking_client';

        // 1) محدودیت ارسال مجدد (cooldown)
        $last = SmsOtp::query()
            ->where('phone', $phone)
            ->where('context', $context)
            ->latest()
            ->first();

        if ($last && $last->created_at && now()->diffInSeconds($last->created_at) < $otpResendInterval) {
            $remain = $otpResendInterval - now()->diffInSeconds($last->created_at);
            return response()->json([
                'success' => false,
                'message' => "برای ارسال مجدد، {$remain} ثانیه صبر کنید.",
                'resend_in' => $remain,
            ], 429);
        }

        // 2) محدودیت تعداد درخواست‌ها (در یک بازه کوتاه)
        $windowMinutes = max(5, $otpTtl);
        $recentCount = SmsOtp::query()
            ->where('phone', $phone)
            ->where('context', $context)
            ->where('created_at', '>=', now()->subMinutes($windowMinutes))
            ->count();

        if ($recentCount >= $otpMaxRequests) {
            return response()->json([
                'success' => false,
                'message' => 'تعداد درخواست‌های ارسال کد بیش از حد مجاز است. کمی بعد دوباره تلاش کنید.',
            ], 429);
        }

        // تولید کد
        $code = (string) random_int(10 ** ($otpLength - 1), (10 ** $otpLength) - 1);

        // پترن OTP کلاینت از تنظیمات SMS (آخرین رکورد)
        $patternId = null;
        if (class_exists(SmsGatewaySetting::class)) {
            $globalSetting = SmsGatewaySetting::query()->orderByDesc('id')->first();
            $patternId = data_get($globalSetting, 'config.client_otp_pattern');
        }

        // Only the newest code stays valid for this phone/context.
        SmsOtp::query()
            ->where('phone', $phone)
            ->where('context', $context)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $options = [
            'type'        => SmsMessage::TYPE_OTP,
            'related_type'=> 'CLIENT',
            'related_id'  => $client?->id,
            'meta'        => [
                'context' => $context,
                'otp'     => $code,
            ],
        ];

        // اگر پترن ست شده → ارسال پترنی (ReplaceToken = [code])
        if (!empty($patternId)) {
            $sms->sendPattern($phone, (string) $patternId, [$code], $options);
        } else {
            // بدون پترن → متن ساده
            $sms->sendText($phone, "کد ورود شما: {$code}", $options);
        }

        SmsOtp::create([
            'phone'      => $phone,
            'code'       => $code,
            'context'    => $context,
            'client_id'  => $client?->id,
            'expires_at' => now()->addMinutes($otpTtl),
            'meta'       => [
                'username' => $client?->username ?? $phone,
                'is_registration' => ! $client,
            ],
        ]);

        $response = [
            'success' => true,
            'registered' => (bool) $client,
            'expires_in' => $otpTtl * 60,
            'resend_in'  => $otpResendInterval,
            'message' => $client
                ? 'کد تایید ارسال شد.'
                : 'کد تایید ارسال شد. پس از تایید، حساب شما ساخته می‌شود.',
        ];

        // Local development only: return the generated code so it can be tested
        // without a real SMS gateway. Requires both local env and debug mode so a
        // misconfigured deployment never leaks OTPs into a JSON response.
        if (app()->environment('local') && config('app.debug')) {
            $response['dev_otp'] = $code;
        }

        return response()->json($response);
    }

    /**
     * Verify the OTP sent from the booking page. Existing clients are logged in
     * right away; new phone numbers get a verified session marker so the
     * details form can create the account on final submit.
     */
    public function verifyBookingOtp(Request $request, PublicSiteContext $context, GuestVerificationSession $guestSession)
    {
        if (! $context->isBookingActive()) {
            return response()->json([
                'success' => false,
                'message' => 'رزرو آنلاین در حال حاضر فعال نیست.',
            ], 422);
        }

        $data = $request->validate([
            'phone' => ['required', 'string'],
            'code' => ['required', 'string', 'max:20'],
        ]);

        $phone = $this->normalizePhone($data['phone']);
        $code = trim(ClientAuthController::toEnglishNumbers($data['code']));

        if (! $this->isValidMobile($phone)) {
            return response()->json([
                'success' => false,
                'message' => 'شماره موبایل معتبر نیست.',
            ], 422);
        }

        $client = $this->findClientByPhone($phone);
        $contextKey = 'booking_client';

        $otp = SmsOtp::query()
            ->where('phone', $phone)
            ->where('context', $contextKey)
            ->where('code', $code)
            ->latest()
            ->first();

        if (! $otp || $otp->isExpired() || $otp->isUsed()) {
            return response()->json([
                'success' => false,
                'message' => 'کد تایید نامعتبر است یا منقضی شده است.',
            ], 422);
        }

        if ($client && (int) $otp->client_id !== (int) $client->id) {
            return response()->json([
                'success' => false,
                'message' => 'کد تایید نامعتبر است یا منقضی شده است.',
            ], 422);
        }

        $otp->update(['used_at' => now()]);

        if ($client) {
            Auth::guard('client')->login($client);
            $guestSession->forget($request);

            return response()->json([
                'success' => true,
                'registered' => true,
                'client' => [
                    'full_name' => $client->full_name,
                    'phone' => $client->phone,
                ],
            ]);
        }

        $guestSession->mark($request, $phone);

        return response()->json([
            'success' => true,
            'registered' => false,
            'phone' => $phone,
        ]);
    }

    public function calendar(Request $request, BookingService $service, BookingEngine $engine, PublicSiteContext $context)
    {
        if (!$context->isBookingActive()) {
            return response()->json(['data' => []], 200);
        }

        $settings = BookingSetting::current();
        if (! $settings->global_online_booking_enabled) {
            return response()->json(['data' => []], 200);
        }

        $data = $request->validate([
            'provider_user_id' => ['required', 'integer'],
            'year' => ['required', 'integer'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $providerId = (int) $data['provider_user_id'];

        // اگر آنلاین بوکینگ برای این سرویس/ارائه‌دهنده فعال نیست، کل ماه رو خالی برگردون
        if (! $engine->isOnlineBookingEnabled($service->id, $providerId)) {
            return response()->json(['data' => []], 200);
        }

        $scheduleTz = config('booking.timezones.schedule', 'Asia/Tehran');
        $viewerTz = config('booking.timezones.display_default', $scheduleTz);

        $year = (int) $data['year'];
        $month = (int) $data['month'];

        // [Architecture Note]: This entire manual loop and calendar logic should ideally be
        // delegated to something like `$engine->getMonthlyAvailability($year, $month, ...)`

        // تشخیص خودکار نوع تقویم:
        // - اگر سال بزرگ (>=1700) بود => میلادی
        // - اگر سال کوچک‌تر بود => جلالی (معمولاً 13xx/14xx)
        $isGregorian = $year >= 1700;

        // بازه ماه را به Carbon (میلادی) تبدیل می‌کنیم
        if ($isGregorian) {
            $start = Carbon::create($year, $month, 1, 0, 0, 0, $scheduleTz);
            if (! $start) {
                return response()->json(['data' => []], 200);
            }
            $end = $start->copy()->endOfMonth();
        } else {
            // Jalali year/month -> Gregorian start/end
            $start = $this->parseFlexibleLocalDate(sprintf('%04d-%02d-01', $year, $month), $scheduleTz);
            if (! $start) {
                return response()->json(['data' => []], 200);
            }

            // طول ماه جلالی را محاسبه می‌کنیم با تبدیل روز 1..31 تا وقتی ماه عوض شود
            $end = null;
            for ($d = 1; $d <= 31; $d++) {
                $tmp = $this->parseFlexibleLocalDate(sprintf('%04d-%02d-%02d', $year, $month, $d), $scheduleTz);
                if (! $tmp) {
                    break;
                }
                $end = $tmp;
            }
            if (! $end) {
                return response()->json(['data' => []], 200);
            }
        }

        Log::info('[Booking][OnlineCalendar] request', [
            'service_id' => $service->id,
            'provider_user_id' => $providerId,
            'year' => $year,
            'month' => $month,
            'calendar' => $isGregorian ? 'gregorian' : 'jalali',
            'range_start' => $start->toDateString(),
            'range_end' => $end->toDateString(),
        ]);

        $cursor = $start->copy()->startOfDay();
        $endDay = $end->copy()->startOfDay();

        // One engine call for the whole range instead of one call per day.
        try {
            $slots = $engine->generateSlots(
                $service->id,
                $providerId,
                $cursor->toDateString(),
                $endDay->toDateString(),
                viewerTimezone: $viewerTz
            );
        } catch (\Throwable $e) {
            Log::warning('[Booking][OnlineCalendar] generateSlots failed', [
                'service_id' => $service->id,
                'provider_user_id' => $providerId,
                'from' => $cursor->toDateString(),
                'to' => $endDay->toDateString(),
                'error' => $e->getMessage(),
            ]);
            $slots = [];
        }

        // A day is open when at least one of its slots has free capacity.
        $openDates = [];
        foreach ($slots as $slot) {
            if (! empty($slot['sync_blocked'])) {
                continue;
            }

            $remaining = $slot['remaining_capacity'] ?? null;
            if ($remaining === null || (int) $remaining > 0) {
                $openDates[$slot['local_date']] = true;
            }
        }

        $days = [];
        $safety = 0;

        while ($cursor->lte($endDay) && $safety < 40) {
            $dateStr = $cursor->toDateString(); // Gregorian ISO Y-m-d
            $has = isset($openDates[$dateStr]);

            $days[] = [
                'local_date' => $dateStr,
                'is_closed' => ! $has,
                'has_available_slots' => $has,
            ];

            $cursor->addDay();
            $safety++;
        }

        return response()->json([
            'data' => $days,
            'meta' => [
                'calendar' => $isGregorian ? 'gregorian' : 'jalali',
                'schedule_tz' => $scheduleTz,
                'viewer_tz' => $viewerTz,
            ],
        ], 200);
    }

    public function slots(Request $request, BookingService $service, BookingEngine $engine, PublicSiteContext $context)
    {
        if (!$context->isBookingActive()) {
            return response()->json(['data' => []], 200);
        }

        $settings = BookingSetting::current();
        if (! $settings->global_online_booking_enabled) {
            return response()->json(['data' => []], 200);
        }

        $data = $request->validate([
            'provider_user_id' => ['required', 'integer'],
            'date_local' => ['required', 'string'],
        ]);

        $scheduleTz = config('booking.timezones.schedule', 'Asia/Tehran');

        $localDate = $this->parseFlexibleLocalDate($data['date_local'], $scheduleTz);
        if (! $localDate) {
            return response()->json(['data' => []], 200);
        }

        $providerId = (int) $data['provider_user_id'];

        if (! $engine->isOnlineBookingEnabled($service->id, $providerId)) {
            return response()->json(['data' => []], 200);
        }

        Log::info('[Booking][OnlineSlots] request', [
            'service_id' => $service->id,
            'provider_user_id' => $providerId,
            'date_local' => $data['date_local'],
            'date_gregorian' => $localDate->toDateString(),
        ]);

        $slots = $engine->generateSlots(
            $service->id,
            $providerId,
            $localDate->toDateString(),
            $localDate->toDateString(),
            viewerTimezone: config('booking.timezones.display_default', $scheduleTz)
        );

        return response()->json(['data' => $slots]);
    }

    /**
     * Next available slots for the "earliest time" section of the booking page.
     */
    public function earliest(Request $request, BookingService $service, BookingEngine $engine, \App\Tenancy\PublicSite\PublicSiteContext $context)
    {
        if (!$context->isBookingActive()) {
            return response()->json(['data' => []], 200);
        }

        $data = $request->validate([
            'provider_user_id' => ['nullable', 'integer'],
            'days' => ['nullable', 'integer', 'min:1', 'max:30'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        $providerId = isset($data['provider_user_id']) ? (int) $data['provider_user_id'] : null;

        if (!$providerId) {
            $activeProviders = $service->serviceProviders()
                ->where('is_active', true)
                ->get();

            $candidates = $activeProviders->filter(
                fn ($sp) => $engine->isOnlineBookingEnabled($service->id, $sp->provider_user_id)
            );

            if ($candidates->count() === 1) {
                $providerId = (int) $candidates->first()->provider_user_id;
            }
        }

        if (!$providerId || !$engine->isOnlineBookingEnabled($service->id, $providerId)) {
            return response()->json(['data' => []], 200);
        }

        $slots = $engine->nextAvailableSlots(
            $service->id,
            $providerId,
            null,
            (int) ($data['days'] ?? 14),
            (int) ($data['limit'] ?? 3)
        );

        return response()->json([
            'data' => $slots,
            'provider_user_id' => $providerId,
        ], 200);
    }

    public function book(Request $request, BookingService $service, AppointmentService $appointmentService, BookingEngine $engine, PublicSiteContext $context, GuestVerificationSession $guestSession)
    {
        $settings = BookingSetting::current();
        if (! $settings->global_online_booking_enabled) {
            return back()->withErrors(['service_id' => 'رزرو آنلاین در حال حاضر غیرفعال است.']);
        }

        $bookingStatus = $context->bookingStatus();
        if ($bookingStatus !== PublicSiteContext::ACTIVE) {
            return back()->withErrors([
                'service_id' => $context->statusMessage($bookingStatus) ?: 'رزرو آنلاین در حال حاضر فعال نیست.',
            ])->withInput();
        }

        $client = Auth::guard('client')->user();

        $rules = [
            'provider_user_id' => ['required', 'integer'],
            'date_local' => ['required', 'string'],
            'start_at_utc' => ['required', 'date'],
            'end_at_utc' => ['required', 'date'],
        ];

        $messages = [
            'provider_user_id.required' => 'انتخاب ارائه‌دهنده الزامی است.',
            'date_local.required' => 'انتخاب تاریخ الزامی است.',
            'start_at_utc.required' => 'انتخاب زمان الزامی است.',
            'end_at_utc.required' => 'انتخاب زمان الزامی است.',
            'phone.required' => 'شماره تماس الزامی است.',
        ];

        if (! $client) {
            $rules['phone'] = ['required', 'string', 'max:50'];
        }

        $data = $request->validate($rules, $messages);

        // Guest identity: the phone number must be verified by OTP first
        // (sendBookingOtp -> verifyBookingOtp). A new phone gets a pending
        // account that is saved only after the rest of the booking is valid.
        $pendingGuest = null;
        if (! $client) {
            $phone = $this->normalizePhone($data['phone']);
            if (! $this->isValidMobile($phone)) {
                return back()->withErrors(['phone' => 'شماره موبایل معتبر وارد کنید. مثال: ۰۹۱۲۳۴۵۶۷۸۹'])->withInput();
            }

            $verifiedPhone = (string) ($guestSession->phone($request) ?? '');
            if ($verifiedPhone === '' || $verifiedPhone !== $phone) {
                return back()
                    ->withErrors(['otp_code' => 'ابتدا شماره موبایل خود را با کد پیامکی تایید کنید.'])
                    ->withInput();
            }

            $clientRecord = $this->findClientByPhone($phone);
            if ($clientRecord) {
                $guestSession->forget($request);
                Auth::guard('client')->login($clientRecord);
                $client = Auth::guard('client')->user();
            } else {
                $clientForm = app(ClientFormService::class);
                $registrationFields = $clientForm->registrationFields();
                $clientRules = [
                    'full_name' => ['required', 'string', 'max:255'],
                ];
                $clientMessages = [
                    'full_name.required' => 'نام و نام خانوادگی الزامی است.',
                ];

                foreach ($registrationFields as $field) {
                    $fid = $field['id'];
                    if (in_array($fid, ['full_name', 'phone'], true)) {
                        continue;
                    }
                    $type = $field['type'] ?? 'text';
                    $options = $clientForm->fieldOptions($field);
                    $isMultiple = ($type === 'checkbox' && ! empty($options));
                    $fieldRules = [];

                    if (! empty($field['required'])) {
                        $fieldRules[] = 'required';
                        if ($isMultiple) {
                            $fieldRules[] = 'array';
                            $fieldRules[] = 'min:1';
                        }
                    } else {
                        $fieldRules[] = 'nullable';
                        if ($isMultiple) {
                            $fieldRules[] = 'array';
                        }
                    }

                    if ($type === 'email') {
                        $fieldRules[] = 'email';
                    } elseif ($type === 'number') {
                        $fieldRules[] = 'numeric';
                    } elseif (in_array($type, ['select', 'radio'], true) && ! empty($options) && empty($field['creatable'])) {
                        $fieldRules[] = Rule::in($options);
                    } elseif ($type === 'textarea') {
                        $fieldRules[] = 'string';
                    }

                    $key = 'client_data.' . $fid;
                    $clientRules[$key] = $fieldRules;
                    $label = $field['label'] ?? $fid;
                    $clientMessages["{$key}.required"] = "فیلد {$label} الزامی است.";
                    $clientMessages["{$key}.in"] = "مقدار فیلد {$label} معتبر نیست.";
                    $clientMessages["{$key}.email"] = "فیلد {$label} باید ایمیل معتبر باشد.";
                    $clientMessages["{$key}.numeric"] = "فیلد {$label} باید عدد باشد.";
                }

                $clientValidator = Validator::make($request->all(), $clientRules, $clientMessages);
                if ($clientValidator->fails()) {
                    return back()->withErrors($clientValidator)->withInput();
                }
                $clientValid = $clientValidator->validated();

                $pendingGuest = [
                    'phone' => $phone,
                    'full_name' => trim((string) $clientValid['full_name']),
                    'fields' => $registrationFields,
                    'data' => (array) ($clientValid['client_data'] ?? []),
                ];
            }
        }

        $providerId = (int) $data['provider_user_id'];
        if (! $engine->isOnlineBookingEnabled($service->id, $providerId)) {
            return back()->withErrors(['provider_user_id' => 'رزرو آنلاین برای این سرویس/ارائه‌دهنده فعال نیست.']);
        }

        $scheduleTz = config('booking.timezones.schedule', 'Asia/Tehran');

        $localDate = $this->parseFlexibleLocalDate($data['date_local'], $scheduleTz);
        if (! $localDate) {
            return back()->withErrors(['date_local' => 'تاریخ وارد شده معتبر نیست.'])->withInput();
        }

        $startUtc = Carbon::parse($data['start_at_utc'], 'UTC');
        $endUtc = Carbon::parse($data['end_at_utc'], 'UTC');

        $slots = $engine->generateSlots(
            $service->id,
            $providerId,
            $localDate->toDateString(),
            $localDate->toDateString(),
            viewerTimezone: config('booking.timezones.display_default', $scheduleTz)
        );

        $slotMatched = collect($slots)->first(function ($slot) use ($startUtc, $endUtc) {
            return ($slot['start_at_utc'] ?? null) === $startUtc->toIso8601String()
                && ($slot['end_at_utc'] ?? null) === $endUtc->toIso8601String();
        });

        if (! $slotMatched) {
            return back()
                ->withErrors(['start_at_utc' => 'اسلات انتخاب‌شده معتبر نیست یا ظرفیت ندارد.'])
                ->withInput();
        }

        // Validate Form Data (required + type validation per field)
        $service->load('appointmentForm');
        $formResponse = null;
        if ($service->appointmentForm && is_array($service->appointmentForm->schema_json)) {
            $formData = $request->input('form_data', []);
            if (! is_array($formData)) {
                $formData = [];
            }
            $fields = $service->appointmentForm->schema_json['fields'] ?? [];
            $formRules = [];
            $formMessages = [];
            $allowedNames = [];

            foreach ($fields as $field) {
                $name = $field['name'] ?? null;
                if (! $name || empty($field['collect_from_online']) || ! preg_match('/^[A-Za-z0-9_\-]+$/', $name)) {
                    continue;
                }

                $allowedNames[] = $name;
                $label = $field['label'] ?? $name;
                $type = $field['type'] ?? 'text';
                $key = "form_data.{$name}";
                $fieldRules = [];
                $options = $this->formFieldOptions($field);
                $isMultiple = ($type === 'checkbox' && ! empty($options));

                if (! empty($field['required'])) {
                    $fieldRules[] = 'required';
                    if ($isMultiple) {
                        $fieldRules[] = 'array';
                        $fieldRules[] = 'min:1';
                    }
                } else {
                    $fieldRules[] = 'nullable';
                    if ($isMultiple) {
                        $fieldRules[] = 'array';
                    }
                }

                if ($type === 'email') {
                    $fieldRules[] = 'email';
                } elseif (in_array($type, ['number', 'range'], true)) {
                    $fieldRules[] = 'numeric';
                    if ($type === 'range') {
                        [$min, $max] = $this->rangeBounds($field);
                        $fieldRules[] = "min:{$min}";
                        $fieldRules[] = "max:{$max}";
                    }
                } elseif (in_array($type, ['select', 'radio'], true) && ! empty($options)) {
                    $fieldRules[] = Rule::in($options);
                }

                $formRules[$key] = $fieldRules;
                $formMessages["{$key}.required"] = "فیلد {$label} الزامی است.";
                $formMessages["{$key}.in"] = "مقدار فیلد {$label} معتبر نیست.";
                $formMessages["{$key}.numeric"] = "فیلد {$label} باید عدد باشد.";
                $formMessages["{$key}.email"] = "فیلد {$label} باید ایمیل معتبر باشد.";
                $formMessages["{$key}.min"] = "مقدار فیلد {$label} کمتر از حد مجاز است.";
                $formMessages["{$key}.max"] = "مقدار فیلد {$label} بیشتر از حد مجاز است.";
                $formMessages["{$key}.array"] = "مقدار فیلد {$label} معتبر نیست.";
            }

            if (! empty($formRules)) {
                $formValidator = Validator::make($request->all(), $formRules, $formMessages);
                if ($formValidator->fails()) {
                    return back()->withErrors($formValidator)->withInput();
                }
            }

            $formResponse = array_intersect_key($formData, array_flip($allowedNames));
        }

        // --------------------
        // Payment method selection (gateway / card-to-card / other active methods)
        // --------------------
        $paymentContext = $this->resolvePaymentContext($service, $providerId);
        $requiresPayment = (bool) $paymentContext['requiresPayment'];
        $paymentMethod = null;
        $paymentSubItem = null;
        $manualPayment = [];

        if ($requiresPayment) {
            $availableMethods = array_keys($paymentContext['availablePaymentMethods']);
            if (empty($availableMethods)) {
                return back()
                    ->withErrors(['payment_method' => 'هیچ روش پرداختی فعال نیست. لطفاً با مجموعه تماس بگیرید.'])
                    ->withInput();
            }

            $paymentRules = [
                'payment_method' => ['required', Rule::in($availableMethods)],
                'sub_item' => ['nullable', 'string', 'max:255'],
            ];
            $paymentMessages = [
                'payment_method.required' => 'لطفاً روش پرداخت را انتخاب کنید.',
                'payment_method.in' => 'روش پرداخت انتخاب‌شده فعال یا معتبر نیست.',
            ];

            $selectedMethod = (string) $request->input('payment_method', '');
            if ($selectedMethod !== '' && $selectedMethod !== 'online') {
                // Only the payment receipt is mandatory for manual methods (card-to-card / POS / installment);
                // payer name, phone, tracking code and payment date stay optional.
                $paymentRules += [
                    'payer_name' => ['nullable', 'string', 'max:255'],
                    'payer_mobile' => ['nullable', 'string', 'max:50'],
                    'tracking_code' => ['nullable', 'string', 'max:255'],
                    'payment_date' => ['nullable', 'string', 'max:20'],
                    'receipt_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
                ];
                $paymentMessages += [
                    'receipt_file.required' => 'لطفاً تصویر یا فایل فیش واریزی را بارگذاری نمایید.',
                    'receipt_file.uploaded' => 'بارگذاری فایل فیش واریزی ناموفق بود. لطفاً دوباره تلاش کنید.',
                    'receipt_file.mimes' => 'فرمت فایل فیش واریزی باید JPG، PNG، WEBP یا PDF باشد.',
                    'receipt_file.max' => 'حجم فایل فیش واریزی نباید بیشتر از ۱۰ مگابایت باشد.',
                ];
            }

            $paymentData = $request->validate($paymentRules, $paymentMessages);
            $paymentMethod = $paymentData['payment_method'];
            $paymentSubItem = $paymentData['sub_item'] ?? null;

            if ($paymentMethod === 'online') {
                $gateways = array_values(array_map(
                    fn ($g) => $g['id'],
                    $paymentContext['paymentSubItems']['online'] ?? []
                ));
                if (empty($gateways)) {
                    return back()
                        ->withErrors(['payment_method' => 'درگاه پرداخت آنلاین در حال حاضر فعال نیست.'])
                        ->withInput();
                }
                if (!$paymentSubItem || !in_array($paymentSubItem, $gateways, true)) {
                    $defaultGateway = $paymentContext['defaultPaymentGateway'] ?? null;
                    $paymentSubItem = ($defaultGateway && in_array($defaultGateway, $gateways, true))
                        ? $defaultGateway
                        : $gateways[0];
                }
            } else {
                $subItems = $paymentContext['paymentSubItems'][$paymentMethod] ?? [];
                if (!$paymentSubItem && !empty($subItems)) {
                    $paymentSubItem = $subItems[0]['id'] ?? null;
                }

                $subItemLabel = $paymentSubItem;
                if ($paymentMethod === 'transfer') {
                    foreach ($paymentContext['bankAccounts'] as $acc) {
                        if ((string) ($acc['id'] ?? '') === (string) $paymentSubItem) {
                            $subItemLabel = trim(($acc['bank_name'] ?? 'بانک')
                                . (!empty($acc['owner_name']) ? ' - ' . $acc['owner_name'] : '')
                                . (!empty($acc['card_number']) ? ' (' . $acc['card_number'] . ')' : ''));
                            break;
                        }
                    }
                }

                $receiptPath = null;
                if ($request->hasFile('receipt_file')) {
                    try {
                        $optimizer = app(\App\Services\ImageOptimizerService::class);
                        $receiptPath = $optimizer->uploadAndOptimize(
                            file: $request->file('receipt_file'),
                            directory: 'payment-receipts',
                            disk: 'public'
                        );
                    } catch (\Throwable $e) {
                        try {
                            $receiptPath = $request->file('receipt_file')->store('payment-receipts', 'public');
                        } catch (\Throwable $ex) {
                            $file = $request->file('receipt_file');
                            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                            $file->move(public_path('uploads/payment-receipts'), $filename);
                            $receiptPath = 'uploads/payment-receipts/' . $filename;
                        }
                    }
                }
                $receiptUrl = $receiptPath
                    ? (str_starts_with($receiptPath, 'uploads/') ? asset($receiptPath) : asset('storage/' . $receiptPath))
                    : null;

                $manualPayment = [
                    'sub_item' => $paymentSubItem,
                    'sub_item_label' => $subItemLabel,
                    'payer_name' => $paymentData['payer_name'] ?? null,
                    'payer_mobile' => $paymentData['payer_mobile'] ?? null,
                    'tracking_code' => $paymentData['tracking_code'] ?? null,
                    'payment_date' => $paymentData['payment_date'] ?? null,
                    'receipt_path' => $receiptPath,
                    'receipt_url' => $receiptUrl,
                ];
            }
        }

        // Save and sign in the new guest account only after every booking input
        // is valid, so a failed attempt does not create an orphan client.
        if ($pendingGuest !== null) {
            $meta = [];
            $clientData = [
                'username' => $this->makeClientUsername($pendingGuest['phone']),
                'full_name' => $pendingGuest['full_name'],
                'phone' => $pendingGuest['phone'],
                'status_id' => ClientStatus::active()->orderBy('sort_order')->first()?->id,
                'password' => Hash::make(Str::random(16)),
            ];

            foreach ($pendingGuest['fields'] as $field) {
                $fid = $field['id'];
                if (in_array($fid, ['full_name', 'phone'], true)) {
                    continue;
                }
                $value = $pendingGuest['data'][$fid] ?? null;
                if (in_array($fid, ['email', 'national_code'], true)) {
                    $clientData[$fid] = $value;
                } else {
                    $meta[$fid] = $value;
                }
            }
            $clientData['meta'] = $meta;

            $clientRecord = Client::create($clientData);
            $clientRecord->forceFill(['password_generated' => true])->save();

            try {
                app(ClientFormService::class)->saveNewOptionsFromPayload($meta);
            } catch (\Throwable $e) {
                // Saving new select options is optional; keep the account.
            }

            $guestSession->forget($request);
            Auth::guard('client')->login($clientRecord);
            $client = Auth::guard('client')->user();
        }

        try {
            $hold = $appointmentService->startOnlineHold(
                $service->id,
                $providerId,
                $startUtc->toIso8601String(),
                $endUtc->toIso8601String(),
                $request->session()->getId()
            );
        } catch (\RuntimeException $e) {
            $message = match ($e->getMessage()) {
                'Slot capacity is full.' => 'ظرفیت این بازه زمانی تکمیل است.',
                'Day capacity is full.' => 'ظرفیت روز تکمیل است.',
                'This day is closed.' => 'این روز بسته است.',
                'Slot is outside work windows.' => 'این بازه خارج از ساعات کاری است.',
                'Slot overlaps with break.' => 'این بازه با زمان استراحت تداخل دارد.',
                'Slot crosses day boundary.' => 'بازه انتخابی باید داخل همان روز باشد.',
                default => 'امکان رزرو در این بازه وجود ندارد.',
            };

            return redirect()
                ->route('booking.public.service', $service)
                ->withErrors(['start_at_utc' => $message])
                ->withInput($request->except(['start_at_utc', 'end_at_utc']));
        }

        $clientInput = ['notes' => null, 'client_id' => $client->id];

        try {
            $result = $appointmentService->confirmOnlineHold(
                $hold->id,
                $clientInput,
                appointmentFormResponse: $formResponse,
                payNow: true,
                paymentOptions: [
                    'method' => $paymentMethod,
                    'gateway' => $paymentSubItem,
                    'manual' => $manualPayment,
                ]
            );
        } catch (\RuntimeException $e) {
            $message = match ($e->getMessage()) {
                'Slot hold expired.' => 'زمان نگه‌داشتن موقت نوبت به پایان رسیده است. لطفاً مجدداً بازه زمانی مورد نظر را انتخاب و ثبت کنید.',
                'Slot capacity is full.' => 'ظرفیت این بازه زمانی تکمیل شده است.',
                'Day capacity is full.' => 'ظرفیت روز تکمیل شده است.',
                'This day is closed.' => 'این روز بسته است.',
                'Slot is outside work windows.' => 'این بازه خارج از ساعات کاری است.',
                'Slot overlaps with break.' => 'این بازه با زمان استراحت تداخل دارد.',
                'Gateway initialization failed.' => 'اتصال به درگاه پرداخت آنلاین ناموفق بود. لطفاً روش پرداخت دیگری انتخاب کنید یا دوباره تلاش کنید.',
                default => 'امکان تایید نوبت وجود ندارد. ' . $e->getMessage(),
            };

            Log::warning('[Booking][OnlineBooking] confirm failed (business validation)', [
                'hold_id' => $hold->id,
                'service_id' => $service->id,
                'provider_user_id' => $providerId,
                'error' => $e->getMessage(),
            ]);

            // Release the unusable hold immediately so it does not block the slot.
            try {
                $hold->delete();
            } catch (\Throwable) {
            }

            // Clear the stale slot selection and send the customer back to the
            // time-selection step to pick a fresh slot.
            return redirect()
                ->route('booking.public.service', $service)
                ->withErrors(['start_at_utc' => $message])
                ->withInput($request->except(['start_at_utc', 'end_at_utc']));
        } catch (\Throwable $e) {
            Log::error('[Booking][OnlineBooking] confirm failed unexpectedly', [
                'hold_id' => $hold->id,
                'service_id' => $service->id,
                'provider_user_id' => $providerId,
                'error' => $e->getMessage(),
                'exception' => $e,
            ]);

            try {
                $hold->delete();
            } catch (\Throwable) {
            }

            return redirect()
                ->route('booking.public.service', $service)
                ->withErrors(['start_at_utc' => 'خطا در ثبت نوبت. لطفاً دوباره تلاش کنید.'])
                ->withInput($request->except(['start_at_utc', 'end_at_utc']));
        }

        // Usage cache must reflect the new appointment right away,
        // otherwise the quota check keeps using the stale count.
        try {
            $tenant = app(\App\Tenancy\TenantManager::class)->getTenant();
            if ($tenant) {
                app(\Modules\ResellerHub\App\Services\TenantQuotaService::class)
                    ->invalidateUsage($tenant, \Modules\ResellerHub\App\Enums\QuotaKey::Appointments);
            }
        } catch (\Throwable $e) {
            Log::warning('[Booking][OnlineBooking] quota cache invalidation failed', [
                'error' => $e->getMessage(),
            ]);
        }

        if (!empty($result['gateway']['payment_url'])) {
            return redirect($result['gateway']['payment_url']);
        }

        Log::info('[Booking][OnlineBooking] appointment confirmed', [
            'appointment_id' => $result['appointment']->id ?? null,
            'service_id' => $service->id,
            'provider_user_id' => $providerId,
            'client_id' => $result['appointment']->client_id ?? $client?->id,
            'start_at_utc' => $startUtc->toIso8601String(),
            'end_at_utc' => $endUtc->toIso8601String(),
        ]);

        $appointmentStatus = $result['appointment']->status ?? null;
        if ($appointmentStatus === 'PENDING') {
            $successMessage = ($paymentMethod && $paymentMethod !== 'online')
                ? 'درخواست نوبت شما ثبت شد و اطلاعات پرداخت برای بررسی و تایید ارسال گردید.'
                : 'درخواست نوبت شما ثبت شد و پس از تایید مجموعه، نوبت قطعی می‌شود.';
        } else {
            $successMessage = ($paymentMethod && $paymentMethod !== 'online')
                ? 'نوبت شما ثبت شد و اطلاعات پرداخت برای بررسی و تایید ارسال گردید.'
                : 'نوبت شما با موفقیت ثبت شد.';
        }

        $request->session()->put($this->resultSessionKey($result['appointment']->id), true);

        return redirect()
            ->to($this->resultUrl($result['appointment']->id))
            ->with('success', $successMessage);
    }

    public function verifyPayment(Request $request, $gateway, BookingPayment $payment, AppointmentService $appointmentService, PaymentService $paymentService)
    {
        // کدهای پردازشی از کنترلر به سرویس منتقل شد تا کنترلر تمیز و قابل نگهداری باشد
        $result = $paymentService->verifyGatewayPayment($payment, $gateway, $request->all(), $appointmentService);

        // در صورتی که پرداخت از پنل پورتال کلاینت آغاز شده باشد، به صفحه مربوطه در پورتال برگردانده شود.
        // The session payload is bound to the payment id so a stale portal return URL can
        // never hijack a public booking callback.
        $clientReturn = session()->pull('client_payment_return_url');
        $clientReturnUrl = null;
        if (is_array($clientReturn)
            && (int) ($clientReturn['payment_id'] ?? 0) === (int) $payment->id) {
            $clientReturnUrl = (string) ($clientReturn['url'] ?? '');
        }
        if ($clientReturnUrl && is_string($clientReturnUrl)) {
            $parsedHost = parse_url($clientReturnUrl, PHP_URL_HOST);
            $isRelative = str_starts_with($clientReturnUrl, '/') && !str_starts_with($clientReturnUrl, '//');
            $isSameHost = $parsedHost && strcasecmp($parsedHost, $request->getHost()) === 0 && filter_var($clientReturnUrl, FILTER_VALIDATE_URL);
            if ($isRelative || $isSameHost) {
                return redirect()->to($clientReturnUrl)->with($result['success'] ? 'success' : 'error', $result['message']);
            }
        }

        if (!$result['valid']) {
            return redirect()->route('booking.public.index')->with('error', $result['message']);
        }

        $request->session()->put($this->resultSessionKey($payment->appointment_id), true);
        $resultUrl = $this->resultUrl($payment->appointment_id);

        if ($result['success']) {
            return redirect()->to($resultUrl)
                ->with('success', $result['message']);
        }

        return redirect()->to($resultUrl)
            ->with('error', $result['message']);
    }

    public function result(Request $request, Appointment $appointment)
    {
        $client = Auth::guard('client')->user();
        $isOwner = $client && (int) $client->id === (int) $appointment->client_id;
        $hasSessionAccess = (bool) $request->session()->get($this->resultSessionKey($appointment->id), false);

        if (!$isOwner && !$hasSessionAccess && !$request->hasValidSignature()) {
            abort(403, 'دسترسی به این صفحه مجاز نیست.');
        }

        $appointment->load(['service', 'provider', 'payments']);
        return view('booking::web.result', compact('appointment'));
    }

    /**
     * Signed result URL: protects booking details (client name, payer mobile, receipt)
     * from being read by anyone who guesses the sequential appointment id.
     */
    protected function resultUrl(int $appointmentId): string
    {
        return URL::temporarySignedRoute(
            'booking.public.result',
            now()->addDays(7),
            ['appointment' => $appointmentId]
        );
    }

    protected function resultSessionKey(int $appointmentId): string
    {
        return 'booking_result_access.' . $appointmentId;
    }

    /**
     * Parses date_local that may be:
     * - Gregorian ISO: 2025-12-23
     * - Jalali: 1404-10-02 (or with / separators)
     *
     * Auto-detect based on year.
     * Returns Carbon in $tz at 00:00:00.
     */
    protected function parseFlexibleLocalDate(string $value, string $tz): ?Carbon
    {
        $value = trim($value);

        $datePieces = preg_split('/[^\d]+/', $value);
        if (count($datePieces) < 3) {
            return null;
        }

        [$y, $m, $d] = array_map('intval', array_slice($datePieces, 0, 3));

        // Basic guard
        if ($m < 1 || $m > 12 || $d < 1 || $d > 31) {
            return null;
        }

        try {
            // Gregorian
            if ($y >= 1700) {
                return Carbon::create($y, $m, $d, 0, 0, 0, $tz);
            }

            // Jalali -> Gregorian
            [$gy, $gm, $gd] = CalendarUtils::toGregorian($y, $m, $d);
            return Carbon::create($gy, $gm, $gd, 0, 0, 0, $tz);
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function combineLocalDateAndTime(?Carbon $date, string $time): ?Carbon
    {
        if (! $date || empty($time)) {
            return null;
        }

        $timePieces = preg_split('/[^\d]+/', trim($time));
        if (count($timePieces) < 2) {
            return null;
        }

        $hour = min(max((int) $timePieces[0], 0), 23);
        $minute = min(max((int) $timePieces[1], 0), 59);

        return $date->copy()->setTime($hour, $minute, 0);
    }
}

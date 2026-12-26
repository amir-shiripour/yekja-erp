<?php

namespace Modules\Booking\Http\Controllers\Web;

use App\Models\User;
use App\Tenancy\PublicSite\PublicSiteContext;
use App\Tenancy\Scopes\TenantUserScope;
use Carbon\Carbon;
use Illuminate\Routing\Controller;
use Modules\Booking\Entities\BookingService;
use Modules\Booking\Entities\BookingSetting;
use Modules\Booking\Services\BookingEngine;
use Modules\Booking\Services\GuestVerificationSession;
use Modules\Clients\App\Services\ClientFormService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Morilog\Jalali\CalendarUtils;

/**
 * Public provider profile page. This page is part of the tenant public website
 * and is always reachable; booking is only enabled when the booking section is active.
 */
class ProviderSiteController extends Controller
{
    public function show($providerId, BookingEngine $engine, PublicSiteContext $context, Request $request, GuestVerificationSession $guestSession)
    {
        $tenant = $context->tenant();

        $providerQuery = User::query()->with(['profile', 'doctorMedia']);

        if ($tenant) {
            $providerQuery->withoutGlobalScope(TenantUserScope::class)
                ->where('tenant_id', $tenant->id);
        }

        $provider = $providerQuery->find((int) $providerId);

        if (!$provider) {
            abort(404);
        }

        $context->applyProviderLabels();
        $settings = BookingSetting::current();
        $bookingStatus = $context->bookingStatus();
        $bookingActive = $bookingStatus === PublicSiteContext::ACTIVE;

        $services = BookingService::query()
            ->where('status', BookingService::STATUS_ACTIVE)
            ->whereHas('serviceProviders', function ($query) use ($provider) {
                $query->where('is_active', true)->where('provider_user_id', $provider->id);
            })
            ->orderBy('name')
            ->get();

        $availableServices = $bookingActive
            ? $services->filter(fn ($service) => $engine->isOnlineBookingEnabled($service->id, $provider->id))->values()
            : collect();

        $availableServices->each(function ($service) use ($settings) {
            $service->final_price = $this->applyTax($service->base_price, $settings);
        });

        $now = Carbon::now();
        $jDate = CalendarUtils::toJalali($now->year, $now->month, $now->day);
        $currentJalali = [
            'year' => $jDate[0],
            'month' => $jDate[1],
            'day' => $jDate[2],
        ];

        $client = Auth::guard('client')->user();
        $clientFields = $client ? [] : app(ClientFormService::class)->registrationFieldsForView();
        $guestVerifiedPhone = $client ? '' : (string) ($guestSession->phone($request) ?? '');

        return view('booking::web.provider', [
            'provider' => $provider,
            'providerId' => (int) $provider->id,
            'availableServices' => $availableServices,
            'settings' => $settings,
            'currentJalali' => $currentJalali,
            'bookingStatus' => $bookingStatus,
            'bookingStatusMessage' => $context->statusMessage($bookingStatus),
            'singleProvider' => $context->hasSingleOnlineProvider(),
            'clientFields' => $clientFields,
            'guestVerifiedPhone' => $guestVerifiedPhone,
        ]);
    }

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
}

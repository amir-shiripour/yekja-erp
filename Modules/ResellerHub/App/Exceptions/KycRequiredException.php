<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Modules\ResellerHub\App\Enums\KycCapability;
use Modules\ResellerHub\App\Enums\KycTier;
use RuntimeException;

class KycRequiredException extends RuntimeException
{
    public function __construct(
        public readonly KycCapability $capability,
        public readonly KycTier       $currentTier,
        public readonly KycTier       $requiredTier,
        ?string                       $message = null
    )
    {
        parent::__construct($message ?? sprintf(
            'برای استفاده از قابلیت «%s» تکمیل احراز هویت %s الزامی است (سطح فعلی شما: %s).',
            $capability->label(),
            $requiredTier->label(),
            $currentTier->label()
        ));
    }

    public function toPayload(): array
    {
        return [
            'success' => false,
            'kyc_required' => true,
            'capability' => $this->capability->value,
            'capability_label' => $this->capability->label(),
            'current_tier' => $this->currentTier->value,
            'required_tier' => $this->requiredTier->value,
            'message' => $this->getMessage(),
            'kyc_url' => Route::has('tenant.kyc.index') ? route('tenant.kyc.index') : url('/user/kyc'),
        ];
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        $payload = $this->toPayload();

        if ($request->expectsJson() || $request->isXmlHttpRequest()) {
            return response()->json($payload, 403);
        }

        return redirect()->to($payload['kyc_url'])->with('warning', $this->getMessage());
    }
}

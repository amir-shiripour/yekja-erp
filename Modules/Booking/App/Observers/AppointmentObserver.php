<?php

namespace Modules\Booking\App\Observers;

use App\Tenancy\TenantManager;
use Illuminate\Support\Facades\Log;
use Modules\Booking\Entities\Appointment;
use Modules\Booking\Events\AppointmentUpdated;
use Modules\Booking\Services\BookingPaymentWalletService;

class AppointmentObserver
{
    protected BookingPaymentWalletService $walletSyncService;

    public function __construct(BookingPaymentWalletService $walletSyncService)
    {
        $this->walletSyncService = $walletSyncService;
    }

    /**
     * Broadcast appointment changes so monitoring screens and daily widgets stay in sync.
     */
    public function saved(Appointment $appointment): void
    {
        $this->broadcastChange($appointment, $appointment->wasRecentlyCreated ? 'created' : 'updated');
    }

    public function deleted(Appointment $appointment): void
    {
        $this->broadcastChange($appointment, 'deleted');
    }

    protected function broadcastChange(Appointment $appointment, string $action): void
    {
        try {
            $tenantId = (int) (
                $appointment->tenant_id
                ?: app(TenantManager::class)->getTenantId()
                ?: auth()->user()?->tenant_id
                ?: 0
            );

            broadcast(new AppointmentUpdated($tenantId, (int) $appointment->getKey(), $action))->toOthers();
        } catch (\Throwable $e) {
            Log::warning('[AppointmentObserver] Realtime broadcast failed: ' . $e->getMessage());
        }
    }

    /**
     * Handle the Appointment "updated" event.
     */
    public function updated(Appointment $appointment): void
    {
        if ($appointment->isDirty('status')) {
            $oldStatus = $appointment->getOriginal('status');
            $newStatus = $appointment->status;

            $this->walletSyncService->handleAppointmentStatusChange($appointment, $oldStatus, $newStatus);
        }
    }
}

<?php

namespace Modules\Booking\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Booking\Entities\Appointment;
use Modules\Booking\Entities\BookingPayment;
use Modules\Booking\Services\AppointmentService;

class BookingHandlePaymentTimeouts extends Command
{
    protected $signature = 'booking:handle-payment-timeouts {--dry-run : Do not update records, only report}';
    protected $description = 'Auto-cancel appointments stuck in PENDING_PAYMENT beyond configured timeout.';

    public function handle(): int
    {
        $dbTimeout = \Modules\Booking\Entities\BookingSetting::getValue('payment_timeout_minutes');
        $timeoutMinutes = (int) ($dbTimeout ?: config('booking.payment_timeout_minutes', 20));
        $cutoff = now()->subMinutes($timeoutMinutes);

        $q = Appointment::query()
            ->where('status', Appointment::STATUS_PENDING_PAYMENT)
            ->where(function ($sub) use ($cutoff) {
                $sub->where(function ($q1) use ($cutoff) {
                    $q1->whereNotNull('payment_pending_since')
                        ->where('payment_pending_since', '<=', $cutoff);
                })->orWhere(function ($q2) use ($cutoff) {
                    $q2->whereNull('payment_pending_since')
                        ->where('created_at', '<=', $cutoff);
                });
            });

        $count = $q->count();
        $this->info("Found {$count} appointments timed-out (PENDING_PAYMENT <= {$cutoff->toDateTimeString()})");

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        /** @var AppointmentService $service */
        $service = app(AppointmentService::class);

        $processed = 0;
        $tenantManager = class_exists(\App\Tenancy\TenantManager::class) ? app(\App\Tenancy\TenantManager::class) : null;
        $originalTenant = $tenantManager?->getTenant();

        $q->chunkById(50, function ($appointments) use (&$processed, $service, $tenantManager, $originalTenant) {
            foreach ($appointments as $appt) {
                if ($tenantManager && $appt->tenant_id) {
                    $tenant = \App\Models\Tenant::find($appt->tenant_id);
                    $tenantManager->setTenant($tenant);
                }

                try {
                    DB::transaction(function () use ($service, $appt) {
                        $service->cancelAppointment(
                            $appt,
                            Appointment::STATUS_CANCELED_BY_ADMIN,
                            'Timeout پرداخت (auto-cancel)',
                            authUserId: null
                        );

                        // Mark related payment as canceled (if exists)
                        BookingPayment::query()
                            ->where('appointment_id', $appt->id)
                            ->where('status', BookingPayment::STATUS_PENDING)
                            ->update(['status' => BookingPayment::STATUS_CANCELED]);
                    });
                } finally {
                    if ($tenantManager) {
                        $tenantManager->setTenant($originalTenant);
                    }
                }

                $processed++;
            }
        });

        $this->info("Processed {$processed} timed-out appointments.");

        // Stale PENDING payments attached to appointments that do not wait for payment
        // (e.g. OPTIONAL payment mode): expire the payment attempt, keep the appointment.
        $expiredPayments = 0;
        $stalePayments = BookingPayment::query()
            ->where('status', BookingPayment::STATUS_PENDING)
            ->where('created_at', '<=', $cutoff)
            ->whereHas('appointment', function ($sub) {
                $sub->where('status', '!=', Appointment::STATUS_PENDING_PAYMENT);
            })
            ->get(['id', 'tenant_id', 'status']);

        foreach ($stalePayments as $stalePayment) {
            try {
                if ($tenantManager && $stalePayment->tenant_id) {
                    $tenantManager->setTenant(\App\Models\Tenant::find($stalePayment->tenant_id));
                }

                $payment = BookingPayment::query()->find($stalePayment->id);
                if ($payment && $payment->status === BookingPayment::STATUS_PENDING) {
                    $payment->update(['status' => BookingPayment::STATUS_CANCELLED]);
                    $expiredPayments++;
                }
            } finally {
                if ($tenantManager) {
                    $tenantManager->setTenant($originalTenant);
                }
            }
        }

        $this->info("Expired {$expiredPayments} stale pending payments.");

        return self::SUCCESS;
    }
}

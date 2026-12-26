<?php

namespace Modules\Booking\Services;

use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Modules\Booking\Entities\Appointment;
use Modules\Booking\Entities\BookingDayLock;
use Modules\Booking\Entities\BookingPayment;
use Modules\Booking\Entities\BookingService;
use Modules\Booking\Entities\BookingServiceProvider;
use Modules\Booking\Entities\BookingSetting;
use Modules\Booking\Entities\BookingSlotHold;
use Modules\Booking\Entities\BookingSlotLock;

class AppointmentService
{
    public function __construct(
        protected BookingEngine $engine,
        protected ClientProfileService $clientProfileService,
        protected PaymentService $paymentService,
        protected AuditLogger $audit,
    ) {
    }
    /**
     * لیست تریگرهای قابل انتخاب برای ماژول Workflows
     * (همان event هایی که در همین سرویس triggerWorkflow(...) می‌شوند یا برای workflow-based reminders استفاده می‌شوند)
     */
    public static function workflowTriggerOptions(): array
    {
        return [
            // رویدادهای اصلی
            'appointment_created'          => 'ایجاد نوبت (کلی - هر روشی)',

            // --- رویدادهای دقیق ایجاد (بر اساس منبع و وضعیت اولیه) ---
            'created_online_pending'       => 'رزرو آنلاین: در انتظار تایید (نیاز به بررسی)',
            'created_online_pending_payment' => 'رزرو آنلاین: در انتظار پرداخت',
            'created_online_confirmed'     => 'رزرو آنلاین: تایید شده (اتوماتیک)',
            'created_operator_confirmed'   => 'ثبت توسط اپراتور/ادمین (تایید شده)',

            // --- تغییر وضعیت‌ها (Status Changes) ---
            'appointment_status_changed'   => 'تغییر وضعیت (کلی - هر تغییری)',
            'status_pending'               => 'تغییر وضعیت به: در انتظار تایید',
            'status_pending_payment'       => 'تغییر وضعیت به: در انتظار پرداخت',
            'status_confirmed'             => 'تغییر وضعیت به: تایید شده',
            'status_done'                  => 'تغییر وضعیت به: انجام شده',
            'status_no_show'               => 'تغییر وضعیت به: عدم حضور',
            'status_canceled'              => 'تغییر وضعیت به: لغو شده (کلی)',
            'status_rescheduled'           => 'تغییر وضعیت به: جابجا شده',

            // یادآوری‌های زمان‌دار (Time-based Triggers)
            'appointment_reminder_1_hour_before'  => 'یادآوری: ۱ ساعت قبل از نوبت',
            'appointment_reminder_2_hours_before' => 'یادآوری: ۲ ساعت قبل از نوبت',
            'appointment_reminder_1_day_before'   => 'یادآوری: ۱ روز قبل از نوبت',
            'appointment_reminder_2_days_before'  => 'یادآوری: ۲ روز قبل از نوبت',
            'appointment_reminder_3_days_before'  => 'یادآوری: ۳ روز قبل از نوبت',
            'appointment_reminder_7_days_before'  => 'یادآوری: ۷ روز قبل از نوبت',
        ];
    }

    /**
     * Create a TTL slot hold (online booking).
     * Prevents overbooking by acquiring day+slot locks and checking capacity.
     */
    public function startOnlineHold(
        int $serviceId,
        int $providerUserId,
        string $startAtUtcIso,
        string $endAtUtcIso,
        ?string $clientTempKey = null
    ): BookingSlotHold {
        if (!$this->engine->isOnlineBookingEnabled($serviceId, $providerUserId)) {
            throw new \RuntimeException('Online booking is disabled for this service/provider.');
        }

        $startUtc = Carbon::parse($startAtUtcIso);
        $endUtc   = Carbon::parse($endAtUtcIso);

        if ($endUtc->lte($startUtc)) {
            throw new \InvalidArgumentException('Invalid slot time range.');
        }

        $scheduleTz = config('booking.timezones.schedule', 'Asia/Tehran');
        $localDate  = $startUtc->copy()->timezone($scheduleTz)->toDateString();

        $ttl = (int) config('booking.slot_hold_ttl_minutes', 10);

        return DB::transaction(function () use ($serviceId, $providerUserId, $startUtc, $endUtc, $localDate, $ttl, $clientTempKey) {
            $this->lockDayAndSlot($serviceId, $providerUserId, $localDate, $startUtc, $endUtc);

            $this->assertCapacityAvailable($serviceId, $providerUserId, $localDate, $startUtc, $endUtc);

            // Use application timezone (now()) instead of UTC to ensure consistency with Laravel's casting
            return BookingSlotHold::query()->create([
                'service_id' => $serviceId,
                'provider_user_id' => $providerUserId,
                'client_temp_key' => $clientTempKey,
                'start_at_utc' => $startUtc,
                'end_at_utc' => $endUtc,
                'expires_at_utc' => now('UTC')->addMinutes($ttl),
                'created_at' => now('UTC'),
            ]);
        });
    }

    /**
     * Confirm an online booking by consuming a hold.
     * Creates client (if needed), appointment, payment (if needed).
     *
     * Returns: ['appointment' => Appointment, 'payment' => ?BookingPayment, 'gateway' => array]
     */
    public function confirmOnlineHold(
        int $holdId,
        array $clientInput,
        ?array $appointmentFormResponse = null,
        bool $payNow = true,
        array $paymentOptions = []
    ): array {
        $scheduleTz = config('booking.timezones.schedule', 'Asia/Tehran');
        $paymentMethod = $paymentOptions['method'] ?? 'online';
        $isManualPayment = $paymentMethod && $paymentMethod !== 'online';

        return DB::transaction(function () use ($holdId, $clientInput, $appointmentFormResponse, $payNow, $scheduleTz, $paymentOptions, $paymentMethod, $isManualPayment) {
            /** @var BookingSlotHold $hold */
            $hold = BookingSlotHold::query()->whereKey($holdId)->lockForUpdate()->firstOrFail();

            if ($hold->isExpired()) {
                throw new \RuntimeException('Slot hold expired.');
            }

            // Correctly interpret stored times as UTC
            $startUtc = Carbon::parse($hold->getRawOriginal('start_at_utc'), 'UTC');
            $endUtc   = Carbon::parse($hold->getRawOriginal('end_at_utc'), 'UTC');

            $localDate = $startUtc->copy()->timezone($scheduleTz)->toDateString();

            $this->lockDayAndSlot($hold->service_id, $hold->provider_user_id, $localDate, $startUtc, $endUtc);

            // Capacity check excluding this hold itself
            $this->assertCapacityAvailable(
                $hold->service_id,
                $hold->provider_user_id,
                $localDate,
                $startUtc,
                $endUtc,
                excludeHoldId: $hold->id
            );

            $client = $this->clientProfileService->resolveOrCreateClient(
                $clientInput,
                $clientInput['client_id'] ?? null,
                $hold->provider_user_id // Set provider as creator for new clients
            );

            $service = BookingService::query()->findOrFail($hold->service_id);
            $sp = $this->engine->getServiceProvider($hold->service_id, $hold->provider_user_id);
            if (!$sp) {
                throw new \RuntimeException('Provider is not attached to service.');
            }

            $settings = BookingSetting::current();

            $amount = $this->paymentService->calculateAmount($service, $sp);

            $needsPayment = false;

            if ($settings->tax_enabled && $amount > 0) {
                $needsPayment = true;
            } elseif ($service->payment_mode !== BookingService::PAYMENT_MODE_NONE && $amount > 0) {
                $needsPayment = true;
            }

            // Check auto-confirm setting
            $autoConfirm = $sp->effectiveAutoConfirm();

            $status = $autoConfirm ? Appointment::STATUS_CONFIRMED : Appointment::STATUS_PENDING;

            if ($needsPayment && ($settings->tax_enabled || $service->payment_mode === BookingService::PAYMENT_MODE_REQUIRED)) {
                // Online gateway: appointment waits for payment. Manual (card-to-card/receipt):
                // appointment waits for admin approval of the submitted receipt.
                $status = $isManualPayment ? Appointment::STATUS_PENDING : Appointment::STATUS_PENDING_PAYMENT;
            } elseif ($isManualPayment && $needsPayment) {
                $status = Appointment::STATUS_PENDING;
            }

            $appointment = Appointment::query()->create([
                'service_id' => $hold->service_id,
                'provider_user_id' => $hold->provider_user_id,
                'client_id' => $client->id,
                'status' => $status,
                'start_at_utc' => $startUtc,
                'end_at_utc' => $endUtc,
                'created_by_type' => Appointment::CREATED_BY_CLIENT_ONLINE,
                'created_by_user_id' => null,
                'notes' => $clientInput['notes'] ?? null,
                'appointment_form_response_json' => $appointmentFormResponse,
                'payment_pending_since' => $status === Appointment::STATUS_PENDING_PAYMENT ? now() : null,
            ]);

            $payment = null;
            $gateway = [];

            if ($needsPayment && ($settings->tax_enabled || $service->payment_mode === BookingService::PAYMENT_MODE_REQUIRED || $payNow)) {
                $payment = $this->paymentService->createPendingPayment(
                    $appointment->id,
                    $client->id,
                    $amount,
                    $settings->currency_unit ?? config('booking.defaults.currency_unit', 'IRR')
                );

                if ($isManualPayment) {
                    $manual = $paymentOptions['manual'] ?? [];
                    $meta = array_filter([
                        'sub_item' => $manual['sub_item'] ?? null,
                        'sub_item_label' => $manual['sub_item_label'] ?? null,
                        'payer_name' => $manual['payer_name'] ?? null,
                        'payer_mobile' => $manual['payer_mobile'] ?? null,
                        'tracking_code' => $manual['tracking_code'] ?? null,
                        'payment_date' => $manual['payment_date'] ?? null,
                        'receipt_path' => $manual['receipt_path'] ?? null,
                        'receipt_url' => $manual['receipt_url'] ?? null,
                    ], fn ($v) => $v !== null && $v !== '');

                    $payment->update([
                        'type' => $paymentMethod,
                        'status' => BookingPayment::STATUS_PENDING,
                        'gateway_ref' => $manual['tracking_code'] ?? $payment->gateway_ref,
                        'meta' => array_merge($payment->meta ?? [], $meta),
                        'paid_at' => null,
                    ]);
                    $gateway = [];
                } else {
                    $gateway = $this->paymentService->startGateway($payment, $paymentOptions['gateway'] ?? null);
                    if (empty($gateway['payment_url'])) {
                        // Never leave an unpaid appointment behind when the gateway
                        // cannot be initialised: roll back the whole transaction.
                        throw new \RuntimeException('Gateway initialization failed.');
                    }
                }
            }

            // Consume hold
            $hold->delete();

            // تریگرهای ایجاد نوبت
            $this->triggerWorkflow('appointment_created', $appointment);
            $this->triggerWorkflow('appointment_created_online', $appointment);

            if ($appointment->status === Appointment::STATUS_CONFIRMED) {
                $this->triggerWorkflow('created_online_confirmed', $appointment);
                $this->onAppointmentConfirmed($appointment);
            } elseif ($appointment->status === Appointment::STATUS_PENDING) {
                $this->triggerWorkflow('created_online_pending', $appointment);
            } elseif ($appointment->status === Appointment::STATUS_PENDING_PAYMENT) {
                $this->triggerWorkflow('created_online_pending_payment', $appointment);
                $this->triggerStatusWorkflows($appointment);
            }

            $this->audit->log(
                action: 'APPOINTMENT_CREATED_ONLINE',
                entityType: 'APPOINTMENT',
                entityId: $appointment->id,
                userId: null,
                before: null,
                after: $appointment->toArray(),
                meta: ['hold_id' => $holdId]
            );

            return [
                'appointment' => $appointment->fresh(['service', 'provider', 'client']),
                'payment' => $payment,
                'gateway' => $gateway,
            ];
        });
    }

    /**
     * Mark a payment as PAID and confirm appointment if it was pending.
     */
    public function markPaymentPaid(int $paymentId, ?string $gatewayRef = null): BookingPayment
    {
        return DB::transaction(function () use ($paymentId, $gatewayRef) {
            $payment = BookingPayment::query()->whereKey($paymentId)->lockForUpdate()->firstOrFail();

            if ($payment->status !== BookingPayment::STATUS_PAID) {
                $payment->status = BookingPayment::STATUS_PAID;

                // The initiation authority stays in gateway_ref (so duplicate callbacks
                // can still be matched); the bank/batch reference lives in transaction_ref.
                if ($gatewayRef !== null && $gatewayRef !== '') {
                    $payment->transaction_ref = $gatewayRef;
                }

                $meta = is_array($payment->meta) ? $payment->meta : [];
                if ($gatewayRef !== null && $gatewayRef !== '') {
                    $meta['ref_id'] = $gatewayRef;
                }
                if (!empty($meta)) {
                    $payment->meta = $meta;
                }

                $payment->paid_at = $payment->paid_at ?: now();
                $payment->save();
            }

            $appt = Appointment::query()->whereKey($payment->appointment_id)->lockForUpdate()->first();

            // Note: Wallet synchronization and crediting is automatically handled by BookingPaymentObserver and BookingPaymentWalletService

            // 2) به‌روزرسانی وضعیت نوبت:
            // در صورت ثبت/تایید پرداخت نوبت، اگر وضعیت نوبت در انتظار پرداخت، در انتظار تایید یا پیش‌نویس باشد:
            // اگر تایید خودکار فعال باشد -> وضعیت به CONFIRMED تغییر می‌کند.
            // اگر تایید خودکار فعال نباشد -> وضعیت به PENDING (در انتظار تایید ادمین/اپراتور) تغییر می‌کند.
            if ($appt && in_array($appt->status, [Appointment::STATUS_PENDING_PAYMENT, Appointment::STATUS_PENDING, Appointment::STATUS_DRAFT])) {

                $sp = $this->engine->getServiceProvider($appt->service_id, $appt->provider_user_id);
                $autoConfirm = $sp ? $sp->effectiveAutoConfirm() : (!empty($appt->service?->auto_confirm_online_booking));

                $oldStatus = $appt->status;
                $targetStatus = $autoConfirm ? Appointment::STATUS_CONFIRMED : Appointment::STATUS_PENDING;

                if ($oldStatus !== $targetStatus) {
                    $appt->status = $targetStatus;
                    $appt->save();

                    $this->triggerStatusWorkflows($appt, $oldStatus);

                    $this->audit->log(
                        action: 'PAYMENT_PAID_AND_APPOINTMENT_STATUS_UPDATED',
                        entityType: 'APPOINTMENT',
                        entityId: $appt->id,
                        userId: null,
                        before: null,
                        after: $appt->toArray(),
                        meta: ['payment_id' => $paymentId, 'target_status' => $targetStatus]
                    );
                }
            }

            return $payment;
        });
    }

    /**
     * Release an appointment that is still waiting for an online payment when the
     * gateway reports a definite failure or the customer cancels at the bank.
     * Keeps capacity free immediately instead of waiting for the timeout job.
     */
    public function releasePendingPaymentAppointment(int $appointmentId, string $reason): void
    {
        $appointment = Appointment::query()->whereKey($appointmentId)->first();

        if (!$appointment || $appointment->status !== Appointment::STATUS_PENDING_PAYMENT) {
            return;
        }

        $this->cancelAppointment($appointment, Appointment::STATUS_CANCELED_BY_CLIENT, $reason, null);
    }

    /**
     * Operator/Admin creates appointment without hold (still capacity-safe).
     */
    public function createAppointmentByOperator(
        int $serviceId,
        int $providerUserId,
        int $clientId,
        string $startAtUtcIso,
        string $endAtUtcIso,
        ?int $createdByUserId = null,
        ?string $notes = null,
        ?array $appointmentFormResponse = null,
        ?string $status = null
    ): Appointment {
        $startUtc = Carbon::parse($startAtUtcIso);
        $endUtc   = Carbon::parse($endAtUtcIso);

        if ($endUtc->lte($startUtc)) {
            throw new \InvalidArgumentException('Invalid slot time range.');
        }

        $scheduleTz = config('booking.timezones.schedule', 'Asia/Tehran');
        $localDate  = $startUtc->copy()->timezone($scheduleTz)->toDateString();

        return DB::transaction(function () use ($serviceId, $providerUserId, $clientId, $startUtc, $endUtc, $localDate, $createdByUserId, $notes, $appointmentFormResponse, $status) {
            $this->lockDayAndSlot($serviceId, $providerUserId, $localDate, $startUtc, $endUtc);
            $this->assertCapacityAvailable($serviceId, $providerUserId, $localDate, $startUtc, $endUtc);

            $service = BookingService::query()->findOrFail($serviceId);
            $sp = $this->engine->getServiceProvider($serviceId, $providerUserId);
            $settings = BookingSetting::current();

            $amount = $sp ? $this->paymentService->calculateAmount($service, $sp) : 0;
            $needsPayment = false;

            if ($settings->tax_enabled && $amount > 0) {
                $needsPayment = true;
            } elseif ($service->payment_mode !== BookingService::PAYMENT_MODE_NONE && $amount > 0) {
                $needsPayment = true;
            }

            if (!$status) {
                if ($needsPayment && ($settings->tax_enabled || $service->payment_mode === BookingService::PAYMENT_MODE_REQUIRED)) {
                    $status = Appointment::STATUS_PENDING_PAYMENT;
                } else {
                    $status = Appointment::STATUS_CONFIRMED;
                }
            }

            $appointment = Appointment::query()->create([
                'service_id' => $serviceId,
                'provider_user_id' => $providerUserId,
                'client_id' => $clientId,
                'status' => $status,
                'start_at_utc' => $startUtc,
                'end_at_utc' => $endUtc,
                'created_by_type' => Appointment::CREATED_BY_OPERATOR,
                'created_by_user_id' => $createdByUserId,
                'notes' => $notes,
                'appointment_form_response_json' => $appointmentFormResponse,
            ]);

            if ($needsPayment) {
                $this->paymentService->createPendingPayment(
                    $appointment->id,
                    $clientId,
                    $amount,
                    $settings->currency_unit ?? config('booking.defaults.currency_unit', 'IRR')
                );
            }

            $this->triggerWorkflow('appointment_created', $appointment);

            if ($appointment->status === Appointment::STATUS_CONFIRMED) {
                $this->triggerWorkflow('created_operator_confirmed', $appointment); // <--- تریگر جدید
                $this->onAppointmentConfirmed($appointment);
            } else {
                $this->triggerWorkflow('status_' . $appointment->status, $appointment);
            }

            $this->audit->log(
                action: 'APPOINTMENT_CREATED_OPERATOR',
                entityType: 'APPOINTMENT',
                entityId: $appointment->id,
                userId: $createdByUserId,
                before: null,
                after: $appointment->toArray(),
                meta: null
            );

            return $appointment->fresh(['service', 'provider', 'client']);
        });
    }

    /**
     * Cancel appointment, cleanup reminders and scheduled sms.
     */
    public function cancelAppointment(Appointment $appointment, string $cancelStatus, ?string $reason, ?int $authUserId): Appointment
    {
        return DB::transaction(function () use ($appointment, $cancelStatus, $reason, $authUserId) {
            $appointment = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            $before = $appointment->toArray();
            $previousStatus = $appointment->status;

            $appointment->status = $cancelStatus;
            $appointment->cancel_reason = $reason;
            $appointment->save();

            $this->triggerStatusWorkflows($appointment, $previousStatus);

            $this->cancelFutureReminders($appointment);

            // Optional follow-up task
            if (config('booking.integrations.tasks.enabled', true) && config('booking.integrations.tasks.create_followup_on_cancel', false)) {
                $this->createFollowUpTask($appointment, $authUserId, 'لغو نوبت - پیگیری با مشتری');
            }

            $this->audit->log(
                action: 'APPOINTMENT_CANCELED',
                entityType: 'APPOINTMENT',
                entityId: $appointment->id,
                userId: $authUserId,
                before: $before,
                after: $appointment->toArray(),
                meta: null
            );

            return $appointment;
        });
    }

    /**
     * Restore an appointment auto-canceled due to payment timeout back to PENDING_PAYMENT,
     * re-validating slot/day capacity, restoring or creating its pending payment row,
     * resetting the timeout clock, and re-triggering pending-payment workflows.
     */
    public function restoreAutoCanceledPendingPayment(Appointment $appointment, ?int $authUserId = null): Appointment
    {
        return DB::transaction(function () use ($appointment, $authUserId) {
            $appointment = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();

            if ($appointment->status !== Appointment::STATUS_CANCELED_BY_ADMIN) {
                throw new \InvalidArgumentException('Appointment is not canceled by admin.');
            }

            $reason = (string) ($appointment->cancel_reason ?? '');
            if (!str_contains($reason, 'Timeout پرداخت') && !str_contains($reason, 'auto-cancel')) {
                throw new \InvalidArgumentException('Appointment was not auto-canceled due to payment timeout.');
            }

            $hasPaidPayment = BookingPayment::query()
                ->where('appointment_id', $appointment->id)
                ->where('status', BookingPayment::STATUS_PAID)
                ->lockForUpdate()
                ->exists();

            if ($hasPaidPayment) {
                throw new \RuntimeException('Appointment already has a paid payment.');
            }

            if (!$appointment->start_at_utc || !$appointment->end_at_utc) {
                throw new \InvalidArgumentException('Appointment time range is missing.');
            }

            $scheduleTz = config('booking.timezones.schedule', 'Asia/Tehran');
            $startUtc = $appointment->start_at_utc->copy()->timezone('UTC');
            $endUtc = $appointment->end_at_utc->copy()->timezone('UTC');
            $localDate = $startUtc->copy()->timezone($scheduleTz)->toDateString();

            $this->lockDayAndSlot(
                (int) $appointment->service_id,
                (int) $appointment->provider_user_id,
                $localDate,
                $startUtc,
                $endUtc
            );

            $this->validateSlotAvailableForUpdate(
                (int) $appointment->service_id,
                (int) $appointment->provider_user_id,
                $localDate,
                $startUtc,
                $endUtc,
                $appointment->id
            );

            $before = $appointment->toArray();
            $previousStatus = $appointment->status;

            $appointment->status = Appointment::STATUS_PENDING_PAYMENT;
            $appointment->cancel_reason = null;
            $appointment->payment_pending_since = now();
            $appointment->save();

            // Synchronize BookingPayment: restore latest canceled/failed payment or create pending payment if needed
            $restoredPayment = BookingPayment::query()
                ->where('appointment_id', $appointment->id)
                ->where('status', BookingPayment::STATUS_PENDING)
                ->lockForUpdate()
                ->first();

            if (!$restoredPayment) {
                $canceledPayment = BookingPayment::query()
                    ->where('appointment_id', $appointment->id)
                    ->whereIn('status', [BookingPayment::STATUS_CANCELLED, BookingPayment::STATUS_FAILED])
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if ($canceledPayment) {
                    $canceledPayment->status = BookingPayment::STATUS_PENDING;
                    $canceledPayment->gateway_ref = null;
                    $canceledPayment->save();
                    $restoredPayment = $canceledPayment;
                } else {
                    $service = BookingService::query()->find($appointment->service_id);
                    $sp = $this->engine->getServiceProvider((int) $appointment->service_id, (int) $appointment->provider_user_id);
                    $settings = BookingSetting::current();
                    $amount = ($service && $sp) ? $this->paymentService->calculateAmount($service, $sp) : 0;

                    if ($amount > 0) {
                        $restoredPayment = $this->paymentService->createPendingPayment(
                            $appointment->id,
                            (int) $appointment->client_id,
                            $amount,
                            $settings->currency_unit ?? config('booking.defaults.currency_unit', 'IRR')
                        );
                    }
                }
            }

            // Re-trigger workflows as in normal flow without running the same workflow twice
            $triggeredWorkflowIds = [];
            $this->triggerStatusWorkflows($appointment, $previousStatus, $triggeredWorkflowIds);

            if ($appointment->created_by_type === Appointment::CREATED_BY_CLIENT_ONLINE) {
                $this->triggerWorkflow('created_online_pending_payment', $appointment, $triggeredWorkflowIds);
            }

            $this->audit->log(
                action: 'APPOINTMENT_RESTORED_PENDING_PAYMENT',
                entityType: 'APPOINTMENT',
                entityId: $appointment->id,
                userId: $authUserId,
                before: $before,
                after: $appointment->toArray(),
                meta: [
                    'previous_status' => $previousStatus,
                    'restored_payment_id' => $restoredPayment?->id,
                ]
            );

            return $appointment->fresh(['service', 'provider', 'client', 'payments']);
        });
    }

    /**
     * Mark as no-show and optionally create follow-up task.
     */
    public function markNoShow(Appointment $appointment, ?int $authUserId): Appointment
    {
        return DB::transaction(function () use ($appointment, $authUserId) {
            $appointment = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            $before = $appointment->toArray();
            $previousStatus = $appointment->status;

            $appointment->status = Appointment::STATUS_NO_SHOW;
            $appointment->save();

            $this->triggerStatusWorkflows($appointment, $previousStatus);

            if (config('booking.integrations.tasks.enabled', true) && config('booking.integrations.tasks.create_followup_on_no_show', true)) {
                $this->createFollowUpTask($appointment, $authUserId, 'عدم حضور - پیگیری با مشتری');
            }

            $this->audit->log(
                action: 'APPOINTMENT_NO_SHOW',
                entityType: 'APPOINTMENT',
                entityId: $appointment->id,
                userId: $authUserId,
                before: $before,
                after: $appointment->toArray(),
                meta: null
            );

            $this->triggerWorkflow('appointment_no_show', $appointment);

            return $appointment;
        });
    }

    /**
     * Reschedule by creating a new appointment and marking old one RESCHEDULED.
     */
    public function rescheduleAppointment(
        Appointment $appointment,
        string $newStartAtUtcIso,
        string $newEndAtUtcIso,
        ?int $authUserId
    ): Appointment {
        $newStartUtc = Carbon::parse($newStartAtUtcIso);
        $newEndUtc   = Carbon::parse($newEndAtUtcIso);

        if ($newEndUtc->lte($newStartUtc)) {
            throw new \InvalidArgumentException('Invalid slot time range.');
        }

        $scheduleTz = config('booking.timezones.schedule', 'Asia/Tehran');
        $localDate  = $newStartUtc->copy()->timezone($scheduleTz)->toDateString();

        return DB::transaction(function () use ($appointment, $newStartUtc, $newEndUtc, $localDate, $authUserId) {
            $appointment = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();

            // Lock for new slot
            $this->lockDayAndSlot($appointment->service_id, $appointment->provider_user_id, $localDate, $newStartUtc, $newEndUtc);
            $this->assertCapacityAvailable($appointment->service_id, $appointment->provider_user_id, $localDate, $newStartUtc, $newEndUtc);

            $before = $appointment->toArray();
            $previousStatus = $appointment->status;

            $new = Appointment::query()->create([
                'service_id' => $appointment->service_id,
                'provider_user_id' => $appointment->provider_user_id,
                'client_id' => $appointment->client_id,
                'status' => Appointment::STATUS_CONFIRMED,
                'start_at_utc' => $newStartUtc,
                'end_at_utc' => $newEndUtc,
                'created_by_type' => Appointment::CREATED_BY_OPERATOR,
                'created_by_user_id' => $authUserId,
                'notes' => $appointment->notes,
                'appointment_form_response_json' => $appointment->appointment_form_response_json,
                'rescheduled_from_appointment_id' => $appointment->id,
            ]);

            $appointment->status = Appointment::STATUS_RESCHEDULED;
            $appointment->save();

            $this->cancelFutureReminders($appointment);
            $this->onAppointmentConfirmed($new);

            $this->triggerStatusWorkflows($appointment, $before['status'] ?? null);
            $this->triggerWorkflow('appointment_created', $new);
            $this->triggerWorkflow('created_operator_confirmed', $new);

            $this->audit->log(
                action: 'APPOINTMENT_RESCHEDULED',
                entityType: 'APPOINTMENT',
                entityId: $new->id,
                userId: $authUserId,
                before: $before,
                after: $new->toArray(),
                meta: ['old_appointment_id' => $appointment->id]
            );

            return $new->fresh(['service', 'provider', 'client']);
        });
    }

    protected function lockDayAndSlot(int $serviceId, int $providerUserId, string $localDate, Carbon $startUtc, Carbon $endUtc): void
    {
        // Ensure day lock row exists, then lock it
        try {
            BookingDayLock::query()->create([
                'service_id' => $serviceId,
                'provider_user_id' => $providerUserId,
                'local_date' => $localDate,
            ]);
        } catch (QueryException $e) {
            // ignore duplicate
        }

        BookingDayLock::query()
            ->where('service_id', $serviceId)
            ->where('provider_user_id', $providerUserId)
            ->whereDate('local_date', $localDate)
            ->lockForUpdate()
            ->first();

        try {
            BookingSlotLock::query()->create([
                'service_id' => $serviceId,
                'provider_user_id' => $providerUserId,
                'start_at_utc' => $startUtc,
                'end_at_utc' => $endUtc,
            ]);
        } catch (QueryException $e) {
            // ignore duplicate
        }

        BookingSlotLock::query()
            ->where('service_id', $serviceId)
            ->where('provider_user_id', $providerUserId)
            ->where('start_at_utc', $startUtc)
            ->where('end_at_utc', $endUtc)
            ->lockForUpdate()
            ->first();
    }

    protected function assertCapacityAvailable(
        int $serviceId,
        int $providerUserId,
        string $localDate,
        Carbon $startUtc,
        Carbon $endUtc,
        ?int $excludeHoldId = null
    ): void {
        $scheduleTz = config('booking.timezones.schedule', 'Asia/Tehran');
        $day = Carbon::createFromFormat('Y-m-d', $localDate, $scheduleTz)->startOfDay();
        $policy = $this->engine->resolveDayPolicy($serviceId, $providerUserId, $day);

        if ($policy['is_closed']) {
            throw new \RuntimeException('This day is closed.');
        }

        $this->assertTimeWithinPolicy($localDate, $scheduleTz, $startUtc, $endUtc, $policy);

        $capSlot = (int) ($policy['capacity_per_slot'] ?? 0); // 0 => unlimited
        $capDay  = $policy['capacity_per_day'] !== null ? (int) $policy['capacity_per_day'] : null; // null => unlimited

        $bufBefore = (int) ($policy['buffer_before_minutes'] ?? 0);
        $bufAfter  = (int) ($policy['buffer_after_minutes'] ?? 0);

        $checkStartUtc = $startUtc->copy()->subMinutes($bufBefore);
        $checkEndUtc   = $endUtc->copy()->addMinutes($bufAfter);

        $statuses = (array) config('booking.capacity_consuming_statuses', [
            Appointment::STATUS_CONFIRMED,
            Appointment::STATUS_IN_PROGRESS,
            Appointment::STATUS_PENDING_PAYMENT,
            Appointment::STATUS_PENDING,
            Appointment::STATUS_DRAFT,
            Appointment::STATUS_DONE,
        ]);

        $slotBooked = Appointment::query()
            ->where('service_id', $serviceId)
            ->where('provider_user_id', $providerUserId)
            ->whereIn('status', $statuses)
            ->where('start_at_utc', '<', $checkEndUtc)
            ->where('end_at_utc', '>', $checkStartUtc)
            ->count();

        $slotHeldQ = BookingSlotHold::query()
            ->where('service_id', $serviceId)
            ->where('provider_user_id', $providerUserId)
            ->where('expires_at_utc', '>', now('UTC'))
            ->where('start_at_utc', '<', $checkEndUtc)
            ->where('end_at_utc', '>', $checkStartUtc);

        if ($excludeHoldId) {
            $slotHeldQ->where('id', '!=', $excludeHoldId);
        }

        $slotHeld = $slotHeldQ->count();

        // Check synchronized service rows
        $syncService = app(\Modules\Booking\Services\ServiceSyncService::class);
        if ($syncService->isSyncBlocked($serviceId, $providerUserId, $checkStartUtc, $checkEndUtc, $statuses, excludeHoldId: $excludeHoldId)) {
            throw new \RuntimeException('Slot is occupied by a synchronized service.');
        }

        // Slot capacity check (skip if unlimited)
        if ($capSlot > 0) {
            if (($slotBooked + $slotHeld) >= $capSlot) {
                throw new \RuntimeException('Slot capacity is full.');
            }
        }

        // Day capacity check (skip if unlimited)
        if ($capDay !== null && $capDay > 0) {
            $dayStartUtc = $day->copy()->timezone('UTC');
            $dayEndUtc   = $day->copy()->addDay()->timezone('UTC');

            $dayBooked = Appointment::query()
                ->where('service_id', $serviceId)
                ->where('provider_user_id', $providerUserId)
                ->whereIn('status', $statuses)
                ->where('start_at_utc', '>=', $dayStartUtc)
                ->where('start_at_utc', '<', $dayEndUtc)
                ->count();

            $dayHeldQ = BookingSlotHold::query()
                ->where('service_id', $serviceId)
                ->where('provider_user_id', $providerUserId)
                ->where('expires_at_utc', '>', now('UTC'))
                ->where('start_at_utc', '>=', $dayStartUtc)
                ->where('start_at_utc', '<', $dayEndUtc);

            if ($excludeHoldId) {
                $dayHeldQ->where('id', '!=', $excludeHoldId);
            }

            $dayHeld = $dayHeldQ->count();

            if (($dayBooked + $dayHeld) >= $capDay) {
                throw new \RuntimeException('Day capacity is full.');
            }
        }
    }

    public function validateSlotAvailableForUpdate(
        int $serviceId,
        int $providerUserId,
        string $localDate,
        Carbon $startUtc,
        Carbon $endUtc,
        ?int $excludeAppointmentId = null
    ): void {
        $scheduleTz = config('booking.timezones.schedule', 'Asia/Tehran');
        $day = Carbon::createFromFormat('Y-m-d', $localDate, $scheduleTz)->startOfDay();
        $policy = $this->engine->resolveDayPolicy($serviceId, $providerUserId, $day);

        if ($policy['is_closed']) {
            throw new \RuntimeException('This day is closed.');
        }

        $this->assertTimeWithinPolicy($localDate, $scheduleTz, $startUtc, $endUtc, $policy);

        $capSlot = (int) ($policy['capacity_per_slot'] ?? 0);
        $capDay  = $policy['capacity_per_day'] !== null ? (int) $policy['capacity_per_day'] : null;

        $bufBefore = (int) ($policy['buffer_before_minutes'] ?? 0);
        $bufAfter  = (int) ($policy['buffer_after_minutes'] ?? 0);

        $checkStartUtc = $startUtc->copy()->subMinutes($bufBefore);
        $checkEndUtc   = $endUtc->copy()->addMinutes($bufAfter);

        $statuses = (array) config('booking.capacity_consuming_statuses', [
            Appointment::STATUS_CONFIRMED,
            Appointment::STATUS_IN_PROGRESS,
            Appointment::STATUS_PENDING_PAYMENT,
            Appointment::STATUS_PENDING,
            Appointment::STATUS_DRAFT,
            Appointment::STATUS_DONE,
        ]);

        // Check synchronized service rows
        $syncService = app(\Modules\Booking\Services\ServiceSyncService::class);
        if ($syncService->isSyncBlocked($serviceId, $providerUserId, $checkStartUtc, $checkEndUtc, $statuses, excludeAppointmentId: $excludeAppointmentId)) {
            throw new \RuntimeException('Slot is occupied by a synchronized service.');
        }

        $slotBookedQ = Appointment::query()
            ->where('service_id', $serviceId)
            ->where('provider_user_id', $providerUserId)
            ->whereIn('status', $statuses)
            ->where('start_at_utc', '<', $checkEndUtc)
            ->where('end_at_utc', '>', $checkStartUtc);

        if ($excludeAppointmentId) {
            $slotBookedQ->where('id', '!=', $excludeAppointmentId);
        }

        $slotBooked = $slotBookedQ->count();

        $slotHeld = BookingSlotHold::query()
            ->where('service_id', $serviceId)
            ->where('provider_user_id', $providerUserId)
            ->where('expires_at_utc', '>', now('UTC'))
            ->where('start_at_utc', '<', $checkEndUtc)
            ->where('end_at_utc', '>', $checkStartUtc)
            ->count();

        if ($capSlot > 0 && ($slotBooked + $slotHeld) >= $capSlot) {
            throw new \RuntimeException('Slot capacity is full.');
        }

        if ($capDay !== null && $capDay > 0) {
            $dayStartUtc = $day->copy()->timezone('UTC');
            $dayEndUtc   = $day->copy()->addDay()->timezone('UTC');

            $dayBookedQ = Appointment::query()
                ->where('service_id', $serviceId)
                ->where('provider_user_id', $providerUserId)
                ->whereIn('status', $statuses)
                ->where('start_at_utc', '>=', $dayStartUtc)
                ->where('start_at_utc', '<', $dayEndUtc);

            if ($excludeAppointmentId) {
                $dayBookedQ->where('id', '!=', $excludeAppointmentId);
            }

            $dayBooked = $dayBookedQ->count();

            $dayHeld = BookingSlotHold::query()
                ->where('service_id', $serviceId)
                ->where('provider_user_id', $providerUserId)
                ->where('expires_at_utc', '>', now('UTC'))
                ->where('start_at_utc', '>=', $dayStartUtc)
                ->where('start_at_utc', '<', $dayEndUtc)
                ->count();

            if (($dayBooked + $dayHeld) >= $capDay) {
                throw new \RuntimeException('Day capacity is full.');
            }
        }
    }

    protected function assertTimeWithinPolicy(
        string $localDate,
        string $scheduleTz,
        Carbon $startUtc,
        Carbon $endUtc,
        array $policy
    ): void {
        $startLocal = $startUtc->copy()->timezone($scheduleTz);
        $endLocal   = $endUtc->copy()->timezone($scheduleTz);

        // Debug log removed

        if ($startLocal->toDateString() !== $localDate || $endLocal->toDateString() !== $localDate) {
            throw new \RuntimeException('Slot crosses day boundary.');
        }

        $windows = $policy['work_windows'] ?? [];
        $mergedWindows = [];

        foreach ($windows as $win) {
            if (empty($win['start']) || empty($win['end'])) {
                continue;
            }
            $sWin = Carbon::createFromFormat('Y-m-d H:i', "{$localDate} {$win['start']}", $scheduleTz);
            $eWin = Carbon::createFromFormat('Y-m-d H:i', "{$localDate} {$win['end']}", $scheduleTz);
            $mergedWindows[] = ['start' => $sWin, 'end' => $eWin];
        }

        // Sort by start time and merge contiguous/overlapping windows
        usort($mergedWindows, fn($a, $b) => $a['start']->timestamp - $b['start']->timestamp);
        $combinedWindows = [];
        foreach ($mergedWindows as $w) {
            if (empty($combinedWindows)) {
                $combinedWindows[] = $w;
            } else {
                $last = &$combinedWindows[count($combinedWindows) - 1];
                if ($w['start']->lte($last['end'])) {
                    if ($w['end']->gt($last['end'])) {
                        $last['end'] = $w['end'];
                    }
                } else {
                    $combinedWindows[] = $w;
                }
            }
        }

        $withinWindow = false;
        foreach ($combinedWindows as $win) {
            if ($startLocal->gte($win['start']) && $endLocal->lte($win['end'])) {
                $withinWindow = true;
                break;
            }
        }

        if (!$withinWindow) {
            throw new \RuntimeException('Slot is outside work windows.');
        }

        foreach (($policy['breaks'] ?? []) as $break) {
            $bStartStr = $break['start_local'] ?? $break['start'] ?? null;
            $bEndStr   = $break['end_local'] ?? $break['end'] ?? null;
            if (empty($bStartStr) || empty($bEndStr)) {
                continue;
            }
            $breakStart = Carbon::createFromFormat('Y-m-d H:i', "{$localDate} {$bStartStr}", $scheduleTz);
            $breakEnd   = Carbon::createFromFormat('Y-m-d H:i', "{$localDate} {$bEndStr}", $scheduleTz);

            if ($startLocal->lt($breakEnd) && $endLocal->gt($breakStart)) {
                throw new \RuntimeException('Slot overlaps with break.');
            }
        }
    }

    protected function onAppointmentConfirmed(Appointment $appointment): void
    {
        $this->syncReminders($appointment);
        $this->triggerWorkflow('appointment_confirmed', $appointment);
        $this->triggerWorkflow('status_confirmed', $appointment); // تریگر وضعیت تایید شده
    }

    protected function syncReminders(Appointment $appointment): void
    {
        try {
            if (!$this->isReminderModuleReady()) {
                return;
            }

            // 2. یادآوری‌های مبتنی بر ورک‌فلو (Dynamic Workflow Reminders)
            if ($this->isWorkflowModuleReady()) {
                $Reminder = \Modules\Reminders\Entities\Reminder::class;
                $Workflow = 'Modules\\Workflows\\Entities\\Workflow';

                // پاکسازی یادآوری‌های قبلی ورک‌فلو برای این نوبت
                $Reminder::query()
                    ->where('related_type', 'APPOINTMENT')
                    ->where('related_id', $appointment->id)
                    ->where('channel', 'WORKFLOW')
                    ->where('status', $Reminder::STATUS_OPEN)
                    ->delete();

                // پیدا کردن تمام ورک‌فلوهای فعال که کلیدشان با appointment_reminder_ شروع می‌شود
                // یا دارای تریگر APPOINTMENT_REMINDER هستند
                $activeWorkflows = $Workflow::query()
                    ->where('is_active', true)
                    ->where(function($q) {
                        $q->where('key', 'like', 'appointment_reminder_%')
                          ->orWhereHas('triggers', function($q2) {
                              $q2->where('type', 'APPOINTMENT_REMINDER');
                          });
                    })
                    ->with('triggers')
                    ->get();

                // نگاشت کلیدها به دقیقه (آفست) - برای پشتیبانی از ورک‌فلوهای قدیمی بدون تریگر صریح
                $offsetMap = [
                    'appointment_reminder_1_hour_before'  => -60,
                    'appointment_reminder_2_hours_before' => -120,
                    'appointment_reminder_1_day_before'   => -1440,
                    'appointment_reminder_2_days_before'  => -2880,
                    'appointment_reminder_3_days_before'  => -4320,
                    'appointment_reminder_7_days_before'  => -10080,
                ];

                foreach ($activeWorkflows as $wf) {
                    $triggers = $wf->triggers;
                    $offset = null;
                    $applies = false;

                    // 1. بررسی تریگرهای صریح (Preferred)
                    $reminderTriggers = $triggers->where('type', 'APPOINTMENT_REMINDER');

                    if ($reminderTriggers->isNotEmpty()) {
                        foreach ($reminderTriggers as $trigger) {
                            $config = $trigger->config ?? [];

                            // بررسی محدودیت سرویس
                            if (!empty($config['service_id']) && (int)$config['service_id'] !== (int)$appointment->service_id) {
                                continue;
                            }

                            // بررسی وضعیت (اگر تنظیم شده باشد)
                            if (!empty($config['status']) && $config['status'] !== $appointment->status) {
                                continue;
                            }

                            // تریگر منطبق پیدا شد
                            $applies = true;
                            $offset = $config['offset_minutes'] ?? null;

                            // اگر آفست در کانفیگ نبود، از مپ کلید استفاده کن
                            if ($offset === null) {
                                $offset = $offsetMap[$wf->key] ?? null;
                            }

                            if ($applies) break;
                        }
                    }
                    // 2. پشتیبانی از حالت قدیمی (بر اساس کلید) اگر تریگر صریح نداشت
                    elseif (str_starts_with($wf->key, 'appointment_reminder_')) {
                        $applies = true;
                        $offset = $offsetMap[$wf->key] ?? null;
                    }

                    if ($applies && $offset !== null) {
                        $remindAt = $appointment->start_at_utc->copy()->addMinutes((int)$offset);

                        // اگر زمان یادآوری نگذشته باشد، ایجاد کن
                        if ($remindAt->gt(now())) {
                            $Reminder::query()->create([
                                'user_id'      => $appointment->provider_user_id, // معمولاً سیستم پردازش می‌کند، کاربر مهم نیست
                                'related_type' => 'APPOINTMENT',
                                'related_id'   => $appointment->id,
                                'remind_at'    => $remindAt,
                                'channel'      => 'WORKFLOW',
                                'message'      => $wf->key, // کلید ورک‌فلو به عنوان پیام ذخیره می‌شود تا بعداً تریگر شود
                                'status'       => $Reminder::STATUS_OPEN,
                                'is_sent'      => false,
                            ]);
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('[Booking] syncReminders warning: ' . $e->getMessage());
        }
    }

    protected function buildReminderMessage(Appointment $appointment, string $target): string
    {
        $scheduleTz = config('booking.timezones.display_default', 'Asia/Tehran');
        $dt = $appointment->start_at_utc->copy()->timezone($scheduleTz)->format('Y-m-d H:i');

        $serviceName = $appointment->service?->name ?? 'سرویس';
        $clientName = $appointment->client?->full_name ?? 'مشتری';

        if ($target === 'PROVIDER') {
            return "یادآوری نوبت: {$serviceName} برای {$clientName} در {$dt}";
        }

        return "یادآوری نوبت شما: {$serviceName} در {$dt}";
    }

    protected function cancelFutureReminders(Appointment $appointment): void
    {
        try {
            if ($this->isReminderModuleReady()) {
                $Reminder = \Modules\Reminders\Entities\Reminder::class;
                $Reminder::query()
                    ->where('related_type', 'APPOINTMENT')
                    ->where('related_id', $appointment->id)
                    ->where('is_sent', false)
                    ->where('remind_at', '>', now())
                    ->delete();
            }
        } catch (\Throwable $e) {
            Log::warning('[Booking] cancelFutureReminders warning: ' . $e->getMessage());
        }
    }

    protected function createProviderPreparationTask(Appointment $appointment): void
    {
        if (!class_exists('Modules\\Tasks\\Entities\\Task')) {
            return;
        }

        $Task = \Modules\Tasks\Entities\Task::class;

        $Task::query()->create([
            'title' => 'آماده‌سازی برای نوبت',
            'description' => $this->buildReminderMessage($appointment, 'PROVIDER'),
            'task_type' => $Task::TYPE_SYSTEM,
            'assignee_id' => $appointment->provider_user_id,
            'creator_id' => $appointment->created_by_user_id,
            'status' => $Task::STATUS_TODO,
            'priority' => $Task::PRIORITY_MEDIUM,
            'due_at' => $appointment->start_at_utc->copy()->subMinutes(60),
            'related_type' => 'APPOINTMENT',
            'related_id' => $appointment->id,
            'meta' => [],
        ]);
    }

    protected function createFollowUpTask(Appointment $appointment, ?int $creatorId, string $title): void
    {
        if (!class_exists('Modules\\Tasks\\Entities\\Task')) {
            return;
        }

        $Task = \Modules\Tasks\Entities\Task::class;

        $assigneeId = $creatorId ?: $appointment->provider_user_id;

        $Task::query()->create([
            'title' => $title,
            'description' => $this->buildReminderMessage($appointment, 'CLIENT'),
            'task_type' => $Task::TYPE_FOLLOW_UP,
            'assignee_id' => $assigneeId,
            'creator_id' => $creatorId,
            'status' => $Task::STATUS_TODO,
            'priority' => $Task::PRIORITY_MEDIUM,
            'due_at' => now()->addHours(1),
            'related_type' => 'APPOINTMENT',
            'related_id' => $appointment->id,
            'meta' => [],
        ]);
    }

    /**
     * بررسی اینکه آیا ماژول Workflows واقعاً آماده استفاده است.
     * صرف وجود کلاس کافی نیست - جدول workflows باید در دیتابیس وجود داشته باشد.
     */
    protected function isWorkflowModuleReady(): bool
    {
        if (!config('booking.integrations.workflows.enabled', true)) {
            return false;
        }

        if (!class_exists('Modules\\Workflows\\Entities\\Workflow')) {
            return false;
        }

        // بررسی وجود جدول در دیتابیس (ماژول نصب و migration اجرا شده باشد)
        if (!Schema::hasTable('workflows')) {
            return false;
        }

        return true;
    }

    /**
     * بررسی اینکه آیا ماژول Reminders واقعاً آماده استفاده است.
     * صرف وجود کلاس کافی نیست - جدول reminders باید در دیتابیس وجود داشته باشد.
     */
    protected function isReminderModuleReady(): bool
    {
        if (!config('booking.integrations.reminders.enabled', true)) {
            return false;
        }

        if (!class_exists('Modules\\Reminders\\Entities\\Reminder')) {
            return false;
        }

        // بررسی وجود جدول در دیتابیس (ماژول نصب و migration اجرا شده باشد)
        if (!Schema::hasTable('reminders')) {
            return false;
        }

        return true;
    }

    public function triggerWorkflow(string $key, Appointment $appointment, ?array &$triggeredWorkflowIds = null): void
    {
        if (!$this->isWorkflowModuleReady()) {
            return;
        }

        /** @var class-string $WorkflowClass */
        $WorkflowClass = 'Modules\\Workflows\\Entities\\Workflow';
        /** @var class-string $WorkflowTriggerClass */
        $WorkflowTriggerClass = 'Modules\\Workflows\\Entities\\WorkflowTrigger';

        $engine = app('Modules\\Workflows\\Services\\WorkflowEngine');

        // 1. Get ALL active workflows and filter in PHP to avoid JSON query issues
        $allWorkflows = $WorkflowClass::query()
            ->where('is_active', true)
            ->with('triggers')
            ->get();

        $matchedWorkflows = [];

        foreach ($allWorkflows as $wf) {
            foreach ($wf->triggers as $trigger) {
                $type = $trigger->type;
                $config = $trigger->config ?? [];

                // Check Service ID constraint
                $serviceIds = $config['service_ids'] ?? (isset($config['service_id']) ? [$config['service_id']] : []);
                $serviceIds = array_filter(array_map('intval', $serviceIds));
                $serviceOperator = $config['service_operator'] ?? 'IN';

                if (!empty($serviceIds)) {
                    $inArray = in_array((int)$appointment->service_id, $serviceIds, true);
                    if (($serviceOperator === 'IN' && !$inArray) || ($serviceOperator === 'NOT_IN' && $inArray)) {
                        continue;
                    }
                }

                // Check Provider ID constraint
                $providerIds = $config['provider_ids'] ?? (isset($config['provider_id']) ? [$config['provider_id']] : []);
                $providerIds = array_filter(array_map('intval', $providerIds));
                $providerOperator = $config['provider_operator'] ?? 'IN';

                if (!empty($providerIds)) {
                    $inArray = in_array((int)$appointment->provider_user_id, $providerIds, true);
                    if (($providerOperator === 'IN' && !$inArray) || (($providerOperator === 'NOT_IN' || $providerOperator === 'NOT') && $inArray)) {
                        continue;
                    }
                }

                // Check EVENT triggers
                if ($type === $WorkflowTriggerClass::TYPE_EVENT) {
                    $eventKey = $config['event_key'] ?? null;

                    $isMatched = false;
                    if (is_array($eventKey)) {
                        foreach ($eventKey as $ek) {
                            if (is_string($ek) && strcasecmp($ek, $key) === 0) {
                                $isMatched = true;
                                break;
                            }
                        }
                    } elseif (is_string($eventKey)) {
                        $isMatched = (strcasecmp($eventKey, $key) === 0);
                    }

                    if ($isMatched) {
                        $matchedWorkflows[] = $wf;
                        break; // Found a match in this workflow
                    }
                }

                // Check APPOINTMENT_STATUS triggers (if key starts with status_)
                if ($type === 'APPOINTMENT_STATUS' && str_starts_with($key, 'status_')) {
                    $targetStatus = substr($key, 7); // remove 'status_'
                    $configStatus = $config['status'] ?? null;

                    $isMatched = false;
                    if (is_array($configStatus)) {
                        foreach ($configStatus as $cs) {
                            if (is_string($cs) && strcasecmp($cs, $targetStatus) === 0) {
                                $isMatched = true;
                                break;
                            }
                        }
                    } elseif (is_string($configStatus)) {
                        $isMatched = (strcasecmp($configStatus, $targetStatus) === 0);
                    }

                    if ($isMatched) {
                        $matchedWorkflows[] = $wf;
                        break; // Found a match
                    }
                }
            }
        }

        if (!empty($matchedWorkflows)) {
            foreach ($matchedWorkflows as $wf) {
                if ($triggeredWorkflowIds !== null) {
                    if (in_array((int) $wf->id, $triggeredWorkflowIds, true)) {
                        continue;
                    }
                    $triggeredWorkflowIds[] = (int) $wf->id;
                }
                Log::info("[Booking] Triggering workflow '{$wf->name}' (ID: {$wf->id}) for key '$key'");
                $engine->startWorkflow($wf, 'APPOINTMENT', $appointment->id);
            }
        } else {
            Log::info("[Booking] No active workflow found for key '$key' (Manual Scan)");
        }

        // 2. Legacy: Check for workflow key mapping in config
        $workflowKey = config("booking.integrations.workflows.workflow_keys.{$key}") ?: $key;
        if ($workflowKey && $workflowKey !== $key) { // Only if mapped to something else
             $legacyWf = $WorkflowClass::where('key', $workflowKey)->where('is_active', true)->first();
             if ($legacyWf) {
                 if ($triggeredWorkflowIds !== null) {
                     if (in_array((int) $legacyWf->id, $triggeredWorkflowIds, true)) {
                         return;
                     }
                     $triggeredWorkflowIds[] = (int) $legacyWf->id;
                 }
                 $engine->startWorkflow($legacyWf, 'APPOINTMENT', $appointment->id);
             }
        }
    }

    public function triggerStatusWorkflows(Appointment $appointment, ?string $previousStatus = null, ?array &$triggeredWorkflowIds = null): void
    {
        Log::info("[Booking] triggerStatusWorkflows called. Status: {$appointment->status}, Previous: {$previousStatus}");

        // 1. تریگر کلی تغییر وضعیت
        $this->triggerWorkflow('appointment_status_changed', $appointment, $triggeredWorkflowIds);

        // 2. تریگر اختصاصی برای وضعیت جدید
        if ($appointment->status === Appointment::STATUS_CONFIRMED) {
            $this->onAppointmentConfirmed($appointment);
        } else {
            $this->triggerWorkflow('status_' . $appointment->status, $appointment, $triggeredWorkflowIds);
        }

        // 3. تریگرهای گروهی (برای سازگاری با قبل یا گروه‌بندی منطقی)
        if (in_array($appointment->status, [Appointment::STATUS_CANCELED_BY_ADMIN, Appointment::STATUS_CANCELED_BY_CLIENT])) {
            $this->triggerWorkflow('status_canceled', $appointment, $triggeredWorkflowIds);
            $this->triggerWorkflow('appointment_canceled', $appointment, $triggeredWorkflowIds); // Legacy
        }

        if ($appointment->status === Appointment::STATUS_NO_SHOW) {
            $this->triggerWorkflow('appointment_no_show', $appointment, $triggeredWorkflowIds); // Legacy
        }

        if ($appointment->status === Appointment::STATUS_DONE) {
            $this->triggerWorkflow('appointment_done', $appointment, $triggeredWorkflowIds); // Legacy
        }

        if ($appointment->status === Appointment::STATUS_RESCHEDULED) {
            $this->triggerWorkflow('appointment_rescheduled', $appointment, $triggeredWorkflowIds); // Legacy
        }
    }
}

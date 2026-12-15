<?php

namespace Modules\Booking\App\Livewire\User;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Booking\Entities\Appointment;
use Modules\Booking\Entities\BookingSetting;
use Modules\Booking\Services\AppointmentService;
use Modules\Booking\Services\ClinicMonitoringService;
use Morilog\Jalali\CalendarUtils;
use Morilog\Jalali\Jalalian;

#[Layout('layouts.user', ['title' => 'مانیتورینگ زنده'])]
#[Title('مانیتورینگ زنده')]
class ClinicLiveMonitoring extends Component
{
    public ?int $selectedProviderId = null;

    public ?int $selectedServiceId = null;

    public string $selectedStatus = '';

    public string $selectedDate = '';

    public string $selectedDateJalali = '';

    public string $datePreset = 'today';

    public string $searchQuery = '';

    public int $refreshInterval = 15;

    public bool $quickStatusEnabled = false;

    public ?string $toastSuccess = null;

    public ?string $toastError = null;

    public function boot(ClinicMonitoringService $monitoringService): void
    {
        $user = Auth::user();
        if ($user && ! $monitoringService->canViewAllAppointments($user) && $monitoringService->userIsProvider($user)) {
            $this->selectedProviderId = (int) $user->id;
        }
    }

    public function booted(ClinicMonitoringService $monitoringService): void
    {
        $user = Auth::user();
        if ($user && ! $monitoringService->canViewAllAppointments($user) && $monitoringService->userIsProvider($user)) {
            $this->selectedProviderId = (int) $user->id;
        }
    }

    public function mount(ClinicMonitoringService $monitoringService): void
    {
        $user = Auth::user();
        if (! $user || ! $user->can('booking.monitoring.access')) {
            abort(403, 'شما مجوز دسترسی به مانیتورینگ زنده نوبت‌ها را ندارید.');
        }

        $settings = BookingSetting::current();
        $this->refreshInterval = $settings->getMonitoringRefreshInterval();
        $this->quickStatusEnabled = $settings->isMonitoringQuickStatusEnabled();

        $tz = $monitoringService->getScheduleTimezone();
        $today = Carbon::today($tz);
        $todayJalali = Jalalian::fromDateTime($today)->format('Y/m/d');

        $savedPreset = (string) session('clinic_monitoring_date_preset', 'today');
        $this->datePreset = in_array($savedPreset, ['today', 'tomorrow', 'week', 'month', 'custom'], true)
            ? $savedPreset
            : 'today';

        $savedJalali = session('clinic_monitoring_date_jalali');
        $savedDate = session('clinic_monitoring_date') ?? session('monitoring_filter_date');

        if ($this->datePreset === 'custom' && $savedJalali && $this->isValidJalaliDate($savedJalali)) {
            $this->selectedDateJalali = $savedJalali;
            $this->selectedDate = $this->convertJalaliToGregorian($savedJalali) ?? $today->format('Y-m-d');
        } elseif ($this->datePreset === 'custom' && $savedDate) {
            $this->selectedDate = $savedDate;
            try {
                $this->selectedDateJalali = Jalalian::fromDateTime(Carbon::parse($savedDate, $tz))->format('Y/m/d');
            } catch (\Throwable) {
                $this->selectedDate = $today->format('Y-m-d');
                $this->selectedDateJalali = $todayJalali;
            }
        } elseif ($this->datePreset === 'tomorrow') {
            $tomorrow = $today->copy()->addDay();
            $this->selectedDate = $tomorrow->format('Y-m-d');
            $this->selectedDateJalali = Jalalian::fromDateTime($tomorrow)->format('Y/m/d');
        } else {
            $this->selectedDate = $today->format('Y-m-d');
            $this->selectedDateJalali = $todayJalali;
        }

        // Scoping: If user is a restricted provider, lock to own provider ID
        if (! $monitoringService->canViewAllAppointments($user) && $monitoringService->userIsProvider($user)) {
            $this->selectedProviderId = (int) $user->id;
        } else {
            $sessProv = session('clinic_monitoring_provider_id') ?? session('monitoring_filter_provider');
            if ($sessProv !== null && $sessProv !== 'all' && $sessProv !== '') {
                $candidateId = (int) $sessProv;
                // If previously locked to user's own id while not a provider, reset to view all
                if ($candidateId === (int) $user->id && ! $monitoringService->userIsProvider($user)) {
                    $this->selectedProviderId = null;
                    session()->forget(['clinic_monitoring_provider_id', 'monitoring_filter_provider']);
                } else {
                    $this->selectedProviderId = $candidateId;
                }
            } else {
                $this->selectedProviderId = null;
            }
        }

        $sessServ = session('clinic_monitoring_service_id') ?? session('monitoring_filter_service');
        if ($sessServ !== null && $sessServ !== 'all' && $sessServ !== '') {
            $this->selectedServiceId = (int) $sessServ;
        } else {
            $this->selectedServiceId = null;
        }

        $this->selectedStatus = (string) (session('clinic_monitoring_status_filter')
            ?? session('monitoring_filter_status')
            ?? '');
    }

    public function updatedSelectedProviderId($val): void
    {
        $user = Auth::user();
        $monitoringService = app(ClinicMonitoringService::class);

        if ($user && ! $monitoringService->canViewAllAppointments($user) && $monitoringService->userIsProvider($user)) {
            $this->selectedProviderId = (int) $user->id;
        } elseif ($val === null || $val === '' || $val === 'all') {
            $this->selectedProviderId = null;
        } else {
            $this->selectedProviderId = (int) $val;
        }

        session([
            'clinic_monitoring_provider_id' => $this->selectedProviderId,
            'monitoring_filter_provider' => $this->selectedProviderId,
        ]);
    }

    public function selectProvider(?int $providerId): void
    {
        $this->updatedSelectedProviderId($providerId);
    }

    public function updatedSelectedServiceId($val): void
    {
        if ($val === null || $val === '' || $val === 'all') {
            $this->selectedServiceId = null;
        } else {
            $this->selectedServiceId = (int) $val;
        }

        session([
            'clinic_monitoring_service_id' => $this->selectedServiceId,
            'monitoring_filter_service' => $this->selectedServiceId,
        ]);
    }

    public function updatedSelectedStatus(?string $val): void
    {
        $val = (string) ($val ?? '');
        $this->selectedStatus = $val;
        session([
            'clinic_monitoring_status_filter' => $val,
            'monitoring_filter_status' => $val,
        ]);
    }

    public function updatedDatePreset(?string $val): void
    {
        $preset = in_array((string) $val, ['today', 'tomorrow', 'week', 'month', 'custom'], true)
            ? (string) $val
            : 'today';

        $this->datePreset = $preset;
        session(['clinic_monitoring_date_preset' => $preset]);

        $tz = app(ClinicMonitoringService::class)->getScheduleTimezone();
        $today = Carbon::today($tz);

        if ($preset === 'today') {
            $this->selectedDate = $today->format('Y-m-d');
            $this->selectedDateJalali = Jalalian::fromDateTime($today)->format('Y/m/d');
        } elseif ($preset === 'tomorrow') {
            $tomorrow = $today->copy()->addDay();
            $this->selectedDate = $tomorrow->format('Y-m-d');
            $this->selectedDateJalali = Jalalian::fromDateTime($tomorrow)->format('Y/m/d');
        }

        if (in_array($preset, ['today', 'tomorrow'], true)) {
            session([
                'clinic_monitoring_date_jalali' => $this->selectedDateJalali,
                'clinic_monitoring_date' => $this->selectedDate,
                'monitoring_filter_date' => $this->selectedDate,
            ]);
        }
    }

    public function updatedSelectedDateJalali(string $val): void
    {
        $this->selectedDateJalali = trim($val);
        $gregorian = $this->convertJalaliToGregorian($this->selectedDateJalali);
        if ($gregorian) {
            $this->selectedDate = $gregorian;
            $this->datePreset = 'custom';
            session(['clinic_monitoring_date_preset' => 'custom']);
        }

        session([
            'clinic_monitoring_date_jalali' => $this->selectedDateJalali,
            'clinic_monitoring_date' => $this->selectedDate,
            'monitoring_filter_date' => $this->selectedDate,
        ]);
    }

    public function updatedSelectedDate(string $val): void
    {
        $this->selectedDate = trim($val);
        try {
            $tz = app(ClinicMonitoringService::class)->getScheduleTimezone();
            $this->selectedDateJalali = Jalalian::fromDateTime(Carbon::parse($val, $tz))->format('Y/m/d');
        } catch (\Throwable) {
            // Keep current jalali if parsing fails
        }

        session([
            'clinic_monitoring_date' => $this->selectedDate,
            'monitoring_filter_date' => $this->selectedDate,
            'clinic_monitoring_date_jalali' => $this->selectedDateJalali,
        ]);
    }

    public function resetFilters(ClinicMonitoringService $monitoringService): void
    {
        $user = Auth::user();
        $monitoringService->clearSessionFilters();
        session()->forget(['clinic_monitoring_date_jalali', 'clinic_monitoring_date_preset']);

        $tz = $monitoringService->getScheduleTimezone();
        $today = Carbon::today($tz);
        $this->datePreset = 'today';
        $this->selectedDate = $today->format('Y-m-d');
        $this->selectedDateJalali = Jalalian::fromDateTime($today)->format('Y/m/d');
        $this->selectedServiceId = null;
        $this->selectedStatus = '';
        $this->searchQuery = '';

        if ($user && ! $monitoringService->canViewAllAppointments($user) && $monitoringService->userIsProvider($user)) {
            $this->selectedProviderId = $user->id;
        } else {
            $this->selectedProviderId = null;
        }

        $this->toastSuccess = 'فیلترها با موفقیت به حالت پیش‌فرض بازگردانده شدند.';
        $this->dispatch('notify', type: 'success', text: $this->toastSuccess);
    }

    protected function convertJalaliToGregorian(string $jalaliDate): ?string
    {
        $clean = str_replace(
            ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            trim($jalaliDate)
        );

        if (preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/', $clean, $m)) {
            $g = CalendarUtils::toGregorian((int) $m[1], (int) $m[2], (int) $m[3]);
            return sprintf('%04d-%02d-%02d', $g[0], $g[1], $g[2]);
        }

        return null;
    }

    protected function isValidJalaliDate(string $jalaliDate): bool
    {
        return $this->convertJalaliToGregorian($jalaliDate) !== null;
    }

    /**
     * React to appointment broadcasts from other users instead of polling.
     */
    public function getListeners(): array
    {
        $tenantId = (int) (app(\App\Tenancy\TenantManager::class)->getTenantId() ?: Auth::user()?->tenant_id);

        if ($tenantId <= 0) {
            return [];
        }

        return [
            "echo-private:booking.appointments.{$tenantId},AppointmentUpdated" => 'refreshMonitoring',
        ];
    }

    public function refreshMonitoring(): void
    {
        // Triggers re-render on demand
    }

    public function changeStatus(int $appointmentId, string $newStatus): void
    {
        $settings = BookingSetting::current();
        if (! $settings->isMonitoringQuickStatusEnabled()) {
            $this->toastError = 'قابلیت تغییر وضعیت سریع در تنظیمات غیرفعال است.';
            $this->dispatch('notify', type: 'error', text: $this->toastError);

            return;
        }

        $user = Auth::user();
        $monitoringService = app(ClinicMonitoringService::class);

        if (! $user || (! $monitoringService->isAdminUser($user) && ! $user->can('booking.appointments.edit'))) {
            $this->toastError = 'شما مجوز تغییر وضعیت نوبت را ندارید.';
            $this->dispatch('notify', type: 'error', text: $this->toastError);

            return;
        }

        $appointment = Appointment::query()->find($appointmentId);
        if (! $appointment) {
            $this->toastError = 'نوبت مورد نظر یافت نشد.';
            $this->dispatch('notify', type: 'error', text: $this->toastError);

            return;
        }

        // Ownership enforcement for restricted doctors/providers
        if (! $monitoringService->canViewAllAppointments($user) && $monitoringService->userIsProvider($user)) {
            if ((int) $appointment->provider_user_id !== (int) $user->id) {
                $this->toastError = 'شما فقط مجاز به ویرایش نوبت‌های خود هستید.';
                $this->dispatch('notify', type: 'error', text: $this->toastError);

                return;
            }
        }

        $validStatuses = array_keys(Appointment::statusesList());
        if (! in_array($newStatus, $validStatuses)) {
            $this->toastError = 'وضعیت انتخاب شده نامعتبر است.';
            $this->dispatch('notify', type: 'error', text: $this->toastError);

            return;
        }

        $previousStatus = $appointment->status;
        $appointment->status = $newStatus;

        if ($newStatus === Appointment::STATUS_DONE) {
            if ($settings->allow_appointment_entry_exit_times && empty($appointment->exit_at_utc)) {
                $appointment->exit_at_utc = now('UTC');
            }
        } elseif (in_array($newStatus, [Appointment::STATUS_CANCELED_BY_ADMIN, Appointment::STATUS_CANCELED_BY_CLIENT])) {
            if (empty($appointment->cancel_reason)) {
                $appointment->cancel_reason = $newStatus === Appointment::STATUS_CANCELED_BY_ADMIN
                    ? 'لغو سریع توسط ادمین در مانیتورینگ زنده'
                    : 'لغو سریع در مانیتورینگ زنده';
            }
        }

        $appointment->save();

        if ($previousStatus !== $newStatus) {
            try {
                app(AppointmentService::class)->triggerStatusWorkflows($appointment, $previousStatus);
            } catch (\Throwable $e) {
                Log::warning('Workflow trigger failed in live monitoring: '.$e->getMessage());
            }
        }

        $this->toastSuccess = "وضعیت نوبت #{$appointment->id} به «{$appointment->status_label}» تغییر یافت.";
        $this->dispatch('notify', type: 'success', text: $this->toastSuccess);
    }

    public function quickChangeStatus(int $appointmentId, string $newStatus): void
    {
        $this->changeStatus($appointmentId, $newStatus);
    }

    public function checkIn(int $appointmentId): void
    {
        $user = Auth::user();
        $monitoringService = app(ClinicMonitoringService::class);

        if (! $user || (! $monitoringService->isAdminUser($user) && ! $user->can('booking.appointments.edit'))) {
            $this->toastError = 'شما مجوز ثبت ورود بیمار را ندارید.';
            $this->dispatch('notify', type: 'error', text: $this->toastError);

            return;
        }

        $appointment = Appointment::query()->find($appointmentId);
        if (! $appointment) {
            return;
        }

        if (! $monitoringService->canViewAllAppointments($user) && $monitoringService->userIsProvider($user)) {
            if ((int) $appointment->provider_user_id !== (int) $user->id) {
                $this->toastError = 'شما فقط مجاز به ویرایش نوبت‌های خود هستید.';
                $this->dispatch('notify', type: 'error', text: $this->toastError);

                return;
            }
        }

        $appointment->entry_at_utc = now('UTC');
        $appointment->save();

        $this->toastSuccess = 'ورود مراجع با موفقیت در سیستم ثبت گردید.';
        $this->dispatch('notify', type: 'success', text: $this->toastSuccess);
    }

    public function startVisit(int $appointmentId): void
    {
        $user = Auth::user();
        $monitoringService = app(ClinicMonitoringService::class);

        if (! $user || (! $monitoringService->isAdminUser($user) && ! $user->can('booking.appointments.edit'))) {
            $this->toastError = 'شما مجوز مدیریت ویزیت را ندارید.';
            $this->dispatch('notify', type: 'error', text: $this->toastError);

            return;
        }

        $appointment = Appointment::query()->find($appointmentId);
        if (! $appointment) {
            return;
        }

        if (! $monitoringService->canViewAllAppointments($user) && $monitoringService->userIsProvider($user)) {
            if ((int) $appointment->provider_user_id !== (int) $user->id) {
                $this->toastError = 'شما فقط مجاز به ویرایش نوبت‌های خود هستید.';
                $this->dispatch('notify', type: 'error', text: $this->toastError);

                return;
            }
        }

        if (empty($appointment->entry_at_utc)) {
            $appointment->entry_at_utc = now('UTC');
        }

        $previousStatus = $appointment->status;
        $appointment->status = Appointment::STATUS_IN_PROGRESS;
        $appointment->save();

        if ($previousStatus !== Appointment::STATUS_IN_PROGRESS) {
            try {
                app(AppointmentService::class)->triggerStatusWorkflows($appointment, $previousStatus);
            } catch (\Throwable $e) {
                Log::warning('Workflow trigger failed on startVisit: '.$e->getMessage());
            }
        }

        $this->toastSuccess = 'ویزیت مراجع با موفقیت آغاز شد (در حال انجام).';
        $this->dispatch('notify', type: 'success', text: $this->toastSuccess);
    }

    public function finishVisit(int $appointmentId): void
    {
        $this->changeStatus($appointmentId, Appointment::STATUS_DONE);
    }

    public function recordClientDelay(int $appointmentId, int $minutes = 15): void
    {
        $user = Auth::user();
        $monitoringService = app(ClinicMonitoringService::class);

        if (! $user || (! $monitoringService->isAdminUser($user) && ! $user->can('booking.appointments.edit'))) {
            $this->toastError = 'شما مجوز ثبت تاخیر مراجع را ندارید.';
            $this->dispatch('notify', type: 'error', text: $this->toastError);

            return;
        }

        $appointment = Appointment::query()->find($appointmentId);
        if (! $appointment) {
            return;
        }

        if (! $monitoringService->canViewAllAppointments($user) && $monitoringService->userIsProvider($user)) {
            if ((int) $appointment->provider_user_id !== (int) $user->id) {
                $this->toastError = 'شما فقط مجاز به ویرایش نوبت‌های خود هستید.';
                $this->dispatch('notify', type: 'error', text: $this->toastError);

                return;
            }
        }

        $cleanDelay = max(5, min(240, $minutes));
        $noteTag = "[اعلام تاخیر مراجع: +{$cleanDelay} دقیقه]";
        
        $currentNotes = (string) ($appointment->notes ?? '');
        if (! str_contains($currentNotes, "اعلام تاخیر مراجع")) {
            $appointment->notes = trim(($currentNotes ? $currentNotes . ' | ' : '') . $noteTag);
        } else {
            $appointment->notes = preg_replace('/\[اعلام تاخیر مراجع: \+\d+ دقیقه\]/', $noteTag, $currentNotes);
        }

        $appointment->save();

        $this->toastSuccess = "اعلام تاخیر {$cleanDelay} دقیقه‌ای برای نوبت #{$appointment->id} ثبت شد.";
        $this->dispatch('notify', type: 'success', text: $this->toastSuccess);
    }

    public function clearClientDelay(int $appointmentId): void
    {
        $user = Auth::user();
        $monitoringService = app(ClinicMonitoringService::class);

        if (! $user || (! $monitoringService->isAdminUser($user) && ! $user->can('booking.appointments.edit'))) {
            $this->toastError = 'شما مجوز ویرایش تاخیر مراجع را ندارید.';
            $this->dispatch('notify', type: 'error', text: $this->toastError);

            return;
        }

        $appointment = Appointment::query()->find($appointmentId);
        if (! $appointment) {
            return;
        }

        if (! $monitoringService->canViewAllAppointments($user) && $monitoringService->userIsProvider($user)) {
            if ((int) $appointment->provider_user_id !== (int) $user->id) {
                $this->toastError = 'شما فقط مجاز به ویرایش نوبت‌های خود هستید.';
                $this->dispatch('notify', type: 'error', text: $this->toastError);

                return;
            }
        }

        $currentNotes = (string) ($appointment->notes ?? '');
        $cleanedNotes = preg_replace('/\s*\|\s*\[اعلام تاخیر مراجع: \+\d+ دقیقه\]/', '', $currentNotes);
        $cleanedNotes = preg_replace('/\[اعلام تاخیر مراجع: \+\d+ دقیقه\]\s*\|\s*/', '', $cleanedNotes);
        $cleanedNotes = preg_replace('/\[اعلام تاخیر مراجع: \+\d+ دقیقه\]/', '', $cleanedNotes);

        $appointment->notes = trim($cleanedNotes);
        $appointment->save();

        $this->toastSuccess = "اعلام تاخیر نوبت #{$appointment->id} با موفقیت لغو شد.";
        $this->dispatch('notify', type: 'success', text: $this->toastSuccess);
    }

    public function callNextInQueue(int $nextAppointmentId, ?int $delayedAppointmentId = null): void
    {
        if ($delayedAppointmentId) {
            $delayed = Appointment::query()->find($delayedAppointmentId);
            if ($delayed && ! str_contains((string) $delayed->notes, 'جابجایی نوبت به دلیل تاخیر')) {
                $delayed->notes = trim(($delayed->notes ? $delayed->notes . ' | ' : '') . '[جابجایی نوبت به دلیل تاخیر در حضور]');
                $delayed->save();
            }
        }

        $this->startVisit($nextAppointmentId);
    }

    public function markNoShow(int $appointmentId): void
    {
        $this->changeStatus($appointmentId, Appointment::STATUS_NO_SHOW);
    }

    public function render(ClinicMonitoringService $monitoringService)
    {
        $settings = BookingSetting::current();
        $this->refreshInterval = $settings->getMonitoringRefreshInterval();
        $this->quickStatusEnabled = $settings->isMonitoringQuickStatusEnabled();

        $tz = $monitoringService->getScheduleTimezone();
        $today = Carbon::today($tz);
        if (empty($this->selectedDateJalali)) {
            $this->selectedDateJalali = Jalalian::fromDateTime($today)->format('Y/m/d');
            $this->selectedDate = $today->format('Y-m-d');
        } elseif (empty($this->selectedDate)) {
            $this->selectedDate = $this->convertJalaliToGregorian($this->selectedDateJalali) ?? $today->format('Y-m-d');
        }

        [$rangeStart, $rangeEnd] = match ($this->datePreset) {
            'tomorrow' => [$today->copy()->addDay(), $today->copy()->addDay()],
            'week' => [$today->copy()->startOfWeek(Carbon::SATURDAY), $today->copy()->endOfWeek(Carbon::FRIDAY)],
            'month' => (function () use ($today, $tz) {
                $jToday = Jalalian::fromCarbon($today);
                $jFirst = $jToday->getFirstDayOfMonth();
                return [
                    $jFirst->toCarbon()->timezone($tz)->startOfDay(),
                    $jFirst->addDays($jToday->getMonthDays() - 1)->toCarbon()->timezone($tz)->endOfDay(),
                ];
            })(),
            'custom' => (function () use ($today, $tz) {
                try {
                    $custom = Carbon::parse($this->selectedDate, $tz)->startOfDay();
                } catch (\Throwable) {
                    $custom = $today->copy();
                }
                return [$custom, $custom->copy()];
            })(),
            default => [$today->copy(), $today->copy()],
        };

        $baseQuery = $monitoringService->buildDateRangeQuery($rangeStart, $rangeEnd);

        // Calculate statusCounts filtered by current provider and service selections
        $statsQuery = clone $baseQuery;
        if (! empty($this->selectedProviderId) && $this->selectedProviderId !== 'all') {
            $statsQuery->where('provider_user_id', (int) $this->selectedProviderId);
        }
        if (! empty($this->selectedServiceId) && $this->selectedServiceId !== 'all') {
            $statsQuery->where('service_id', (int) $this->selectedServiceId);
        }
        $statusCounts = $monitoringService->getStatusCounts($statsQuery);

        $providers = $monitoringService->getAccessibleProviders();
        $services = $monitoringService->getActiveServices();
        $statusesList = Appointment::statusesList();

        $filteredQuery = clone $baseQuery;
        $monitoringService->applyFilters(
            $filteredQuery,
            $this->selectedProviderId,
            $this->selectedServiceId,
            $this->selectedStatus
        );

        // Providers Live Overview Matrix (when viewing all providers)
        $providersSummary = null;
        if (empty($this->selectedProviderId)) {
            $providersSummary = $monitoringService->getProvidersLiveSummary($baseQuery, $providers);
        }

        // Waiting Lobby Queue
        $lobbyPatients = $monitoringService->getLobbyWaitingPatients($baseQuery, $this->selectedProviderId);

        // Active patients collection & next in queue group (supports concurrent appointments)
        $activePatients = $monitoringService->resolveActivePatients($filteredQuery);
        $activePatient = $activePatients->first();
        $nextInQueueGroup = $monitoringService->resolveNextInQueueGroup($filteredQuery, $activePatients->pluck('id')->all());
        $nextInQueue = $nextInQueueGroup->first();

        // Table Query with Search Query filter
        $appointmentsQuery = (clone $filteredQuery)
            ->with([
                'service:id,name,color,base_price',
                'client:id,full_name,phone,national_code,case_number',
                'provider:id,name',
            ]);

        if (! empty(trim($this->searchQuery))) {
            $search = trim($this->searchQuery);
            $appointmentsQuery->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($cq) use ($search) {
                        $cq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('national_code', 'like', "%{$search}%")
                            ->orWhere('case_number', 'like', "%{$search}%");
                    });
            });
        }

        $appointments = $appointmentsQuery
            ->orderBy('start_at_utc', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $labelProvider = config('booking.labels.provider', 'ارائه‌دهنده');
        $labelProviders = config('booking.labels.providers', 'ارائه‌دهندگان');
        $labelService = config('booking.labels.service', 'سرویس');
        $labelServices = config('booking.labels.services', 'سرویس‌ها');

        return view('booking::livewire.user.clinic-live-monitoring', [
            'activePatient' => $activePatient,
            'activePatients' => $activePatients,
            'nextInQueue' => $nextInQueue,
            'nextInQueueGroup' => $nextInQueueGroup,
            'statusCounts' => $statusCounts,
            'appointments' => $appointments,
            'providers' => $providers,
            'providersSummary' => $providersSummary,
            'lobbyPatients' => $lobbyPatients,
            'services' => $services,
            'statusesList' => $statusesList,
            'pollInterval' => $this->refreshInterval,
            'quickStatusEnabled' => $this->quickStatusEnabled,
            'labelProvider' => $labelProvider,
            'labelProviders' => $labelProviders,
            'labelService' => $labelService,
            'labelServices' => $labelServices,
        ])->layout('layouts.user', ['title' => 'مانیتورینگ زنده'])->title('مانیتورینگ زنده');
    }
}

<?php

namespace Modules\Booking\Providers;

use App\Tenancy\TenantManager;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use App\Services\Modules\BaseModuleInstaller;
use Livewire\Livewire;
use Modules\Booking\App\Livewire\User\BookingWaitlistManager;
use Modules\Booking\App\Livewire\User\BookingWaitlistModal;
use Modules\Booking\App\Livewire\User\ClientWeeklySchedule;
use Modules\Booking\App\Livewire\User\ClinicLiveMonitoring;
use Modules\Booking\App\Livewire\User\LaboratoryDailyBoard;
use Modules\Booking\App\Livewire\User\LaboratoryManager;
use Modules\Booking\App\Livewire\User\ScheduleManager;
use Modules\Booking\App\Livewire\Widgets\DailyAppointmentsWidget;
use Modules\Booking\App\Models\TreatmentPlan;
use Modules\Booking\App\Observers\AppointmentObserver;
use Modules\Booking\App\Observers\BookingPaymentObserver;
use Modules\Booking\App\Observers\BookingServiceObserver;
use Modules\Booking\App\Observers\TreatmentPlanObserver;
use Modules\Booking\App\Providers\DoctorProfileServiceProvider;
use Modules\Booking\Console\Commands\BookingCleanupHolds;
use Modules\Booking\Console\Commands\BookingDispatchReminders;
use Modules\Booking\Console\Commands\BookingHandlePaymentTimeouts;
use Modules\Booking\Console\Commands\BookingInstall;
use Modules\Booking\Console\Commands\BookingUpdatePermissions;
use Modules\Booking\Entities\Appointment;
use Modules\Booking\Entities\BookingClientSchedule;
use Modules\Booking\Entities\BookingPayment;
use Modules\Booking\Entities\BookingService;
use Modules\Booking\Entities\BookingSetting;
use Illuminate\Support\Facades\Schema;
use App\Support\WidgetRegistry;
use Modules\Clients\Entities\Client;
use Throwable;

class BookingServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Booking';
    protected string $moduleNameLower = 'booking';

    public function boot(): void
    {
        $this->registerConfig();
        $this->registerViews();
        $this->registerTranslations();

        Gate::define('booking.laboratory.access', function ($user) {
            if (!$user) {
                return false;
            }
            return $user->hasRole('super-admin') ||
                $user->canAny([
                    'booking.laboratory.view',
                    'booking.laboratory.view.all',
                    'booking.laboratory.view.own',
                    'booking.laboratory.manage',
                ]);
        });

        Gate::define('booking.monitoring.access', function ($user) {
            if (!$user) {
                return false;
            }
            return $user->hasRole(['super-admin', 'admin']) ||
                $user->canAny([
                    'booking.manage',
                    'booking.appointments.manage',
                    'booking.appointments.view',
                    'booking.appointments.view.all',
                    'booking.appointments.view.own',
                ]);
        });

        Gate::define('booking.queue.access', function ($user) {
            if (!$user) {
                return false;
            }
            if (!BookingSetting::isQueueEnabled()) {
                return false;
            }
            return $user->can('booking.monitoring.access');
        });

        Livewire::component('booking.user.schedule-manager', ScheduleManager::class);
        Livewire::component('booking.user.booking-waitlist-manager', BookingWaitlistManager::class);
        Livewire::component('booking.user.booking-waitlist-modal', BookingWaitlistModal::class);
        Livewire::component('booking.user.clinic-live-monitoring', ClinicLiveMonitoring::class);
        Livewire::component('modules.booking.app.livewire.user.clinic-live-monitoring', ClinicLiveMonitoring::class);
        Livewire::component('booking.user.laboratory-manager', LaboratoryManager::class);
        Livewire::component('booking.user.laboratory-daily-board', LaboratoryDailyBoard::class);
        Livewire::component('booking.user.client-weekly-schedule', ClientWeeklySchedule::class);

        $widgetsFile = __DIR__ . '/../Config/widgets.php';
        if (file_exists($widgetsFile)) {
            $widgets = require $widgetsFile;
            foreach ($widgets as $key => $definition) {
                WidgetRegistry::register($key, $definition);
            }
        }
        Livewire::component('booking.user.daily-appointments-widget', DailyAppointmentsWidget::class);
        Livewire::component('booking::widgets.daily-appointments', DailyAppointmentsWidget::class);

        if (class_exists(TreatmentPlan::class)) {
            TreatmentPlan::observe(TreatmentPlanObserver::class);
        }

        BookingPayment::observe(BookingPaymentObserver::class);
        Appointment::observe(AppointmentObserver::class);
        BookingService::observe(BookingServiceObserver::class);

        if (class_exists(Client::class)) {
            Client::resolveRelationUsing('weeklySchedule', function ($clientModel) {
                return $clientModel->hasOne(BookingClientSchedule::class, 'client_id');
            });
        }

        // Load migrations unconditionally
        $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/Migrations'));

        // Defer dynamic label loading until views render (after ResolveTenantPath & IdentifyTenant)
        View::composer('*', static function () {
            static::loadDynamicLabels();
        });

        if ($this->app->runningInConsole()) {
            $this->commands([
                BookingInstall::class,
                BookingUpdatePermissions::class,
                BookingCleanupHolds::class,
                BookingHandlePaymentTimeouts::class,
                BookingDispatchReminders::class,
            ]);
        }
    }

    public static function loadDynamicLabels(): void
    {
        static $loadedForTenantKey = null;

        try {
            $tenantKey = class_exists(TenantManager::class)
                ? (string)(app(TenantManager::class)->getTenantId() ?? 'central')
                : 'central';

            if ($loadedForTenantKey === $tenantKey) {
                return;
            }
            $loadedForTenantKey = $tenantKey;

            if (!Schema::hasTable('booking_settings')) {
                return;
            }

            $map = [
                'label_provider' => 'booking.labels.provider',
                'label_providers' => 'booking.labels.providers',
                'label_service' => 'booking.labels.service',
                'label_services' => 'booking.labels.services',
                'label_client' => 'booking.labels.client',
                'label_clients' => 'booking.labels.clients',
            ];

            foreach ($map as $settingKey => $configKey) {
                $val = BookingSetting::getValue($settingKey);
                if ($val) {
                    config([$configKey => $val]);
                }
            }
        } catch (Throwable $e) {
            // Ignore errors if database is not yet set up
        }
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
        $this->app->register(DoctorProfileServiceProvider::class);
    }

    protected function registerConfig(): void
    {
        $this->publishes([
            module_path($this->moduleName, 'Config/config.php') => config_path($this->moduleNameLower . '.php'),
        ], 'config');

        $this->mergeConfigFrom(
            module_path($this->moduleName, 'Config/config.php'),
            $this->moduleNameLower
        );
    }

    protected function registerViews(): void
    {
        $viewPath = resource_path('views/modules/' . $this->moduleNameLower);
        $sourcePath = module_path($this->moduleName, 'resources/views');

        $this->publishes([
            $sourcePath => $viewPath,
        ], 'views');

        $this->loadViewsFrom($sourcePath, $this->moduleNameLower);
    }

    protected function registerTranslations(): void
    {
        $langPath = resource_path('lang/modules/' . $this->moduleNameLower);

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, $this->moduleNameLower);
            $this->loadJsonTranslationsFrom($langPath);
        } else {
            $this->loadTranslationsFrom(module_path($this->moduleName, 'lang'), $this->moduleNameLower);
            $this->loadJsonTranslationsFrom(module_path($this->moduleName, 'lang'));
        }
    }
}

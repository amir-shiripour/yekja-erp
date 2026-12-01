<?php

namespace Modules\Booking\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Services\Modules\BaseModuleInstaller;
use Modules\Booking\Entities\BookingSetting;
use Illuminate\Support\Facades\Schema;
use App\Support\WidgetRegistry;

class BookingServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Booking';
    protected string $moduleNameLower = 'booking';

    public function boot(): void
    {
        $this->registerConfig();
        $this->registerViews();
        $this->registerTranslations();

        // 👈 گیت دسترسی مستقل به بخش لابراتوار (بدون وابستگی به سایر بخش‌های نوبت‌دهی)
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

        // 👈 گیت دسترسی به مانیتورینگ زنده (پشتیبانی از دسترسی سراسری یا پزشکان با دسترسی اختصاصی)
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

        // 👈 گیت دسترسی به صف انتظار (مشروط به فعال بودن صف در تنظیمات و داشتن مجوز نوبت‌دهی)
        Gate::define('booking.queue.access', function ($user) {
            if (!$user) {
                return false;
            }
            if (!\Modules\Booking\Entities\BookingSetting::isQueueEnabled()) {
                return false;
            }
            return $user->can('booking.monitoring.access');
        });

        \Livewire\Livewire::component('booking.user.schedule-manager', \Modules\Booking\App\Livewire\User\ScheduleManager::class);
        \Livewire\Livewire::component('booking.user.booking-waitlist-manager', \Modules\Booking\App\Livewire\User\BookingWaitlistManager::class);
        \Livewire\Livewire::component('booking.user.booking-waitlist-modal', \Modules\Booking\App\Livewire\User\BookingWaitlistModal::class);
        \Livewire\Livewire::component('booking.user.clinic-live-monitoring', \Modules\Booking\App\Livewire\User\ClinicLiveMonitoring::class);
        \Livewire\Livewire::component('modules.booking.app.livewire.user.clinic-live-monitoring', \Modules\Booking\App\Livewire\User\ClinicLiveMonitoring::class);
        \Livewire\Livewire::component('booking.user.laboratory-manager', \Modules\Booking\App\Livewire\User\LaboratoryManager::class);
        \Livewire\Livewire::component('booking.user.laboratory-daily-board', \Modules\Booking\App\Livewire\User\LaboratoryDailyBoard::class);
        \Livewire\Livewire::component('booking.user.client-weekly-schedule', \Modules\Booking\App\Livewire\User\ClientWeeklySchedule::class);

        $widgetsFile = __DIR__ . '/../Config/widgets.php';
        if (file_exists($widgetsFile)) {
            $widgets = require $widgetsFile;
            foreach ($widgets as $key => $definition) {
                WidgetRegistry::register($key, $definition);
            }
        }
        \Livewire\Livewire::component('booking.user.daily-appointments-widget', \Modules\Booking\App\Livewire\Widgets\DailyAppointmentsWidget::class);
        \Livewire\Livewire::component('booking::widgets.daily-appointments', \Modules\Booking\App\Livewire\Widgets\DailyAppointmentsWidget::class);

        if (class_exists(\Modules\Booking\App\Models\TreatmentPlan::class)) {
            \Modules\Booking\App\Models\TreatmentPlan::observe(\Modules\Booking\App\Observers\TreatmentPlanObserver::class);
        }

        \Modules\Booking\Entities\BookingPayment::observe(\Modules\Booking\App\Observers\BookingPaymentObserver::class);
        \Modules\Booking\Entities\Appointment::observe(\Modules\Booking\App\Observers\AppointmentObserver::class);
        \Modules\Booking\Entities\BookingService::observe(\Modules\Booking\App\Observers\BookingServiceObserver::class);

        if (class_exists(\Modules\Clients\Entities\Client::class)) {
            \Modules\Clients\Entities\Client::resolveRelationUsing('weeklySchedule', function ($clientModel) {
                return $clientModel->hasOne(\Modules\Booking\Entities\BookingClientSchedule::class, 'client_id');
            });
        }

        // Load migrations unconditionally
        $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/Migrations'));

        try {
            // Load dynamic labels from DB if table exists - REMOVED BaseModuleInstaller check
            if (Schema::hasTable('booking_settings')) {
                $labelProvider = BookingSetting::getValue('label_provider');
                $labelProviders = BookingSetting::getValue('label_providers');
                $labelService = BookingSetting::getValue('label_service');
                $labelServices = BookingSetting::getValue('label_services');
                $labelClient = BookingSetting::getValue('label_client');
                $labelClients = BookingSetting::getValue('label_clients');

                if ($labelProvider) {
                    config(['booking.labels.provider' => $labelProvider]);
                }
                if ($labelProviders) {
                    config(['booking.labels.providers' => $labelProviders]);
                }
                if ($labelService) {
                    config(['booking.labels.service' => $labelService]);
                }
                if ($labelServices) {
                    config(['booking.labels.services' => $labelServices]);
                }
                if ($labelClient) {
                    config(['booking.labels.client' => $labelClient]);
                }
                if ($labelClients) {
                    config(['booking.labels.clients' => $labelClients]);
                }
            }
        } catch (\Throwable $e) {
            // Ignore errors during boot or if database is not yet set up
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                \Modules\Booking\Console\Commands\BookingInstall::class,
                \Modules\Booking\Console\Commands\BookingUpdatePermissions::class,
                \Modules\Booking\Console\Commands\BookingCleanupHolds::class,
                \Modules\Booking\Console\Commands\BookingHandlePaymentTimeouts::class,
                \Modules\Booking\Console\Commands\BookingDispatchReminders::class,
            ]);
        }
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
        $this->app->register(\Modules\Booking\App\Providers\DoctorProfileServiceProvider::class);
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
        $viewPath   = resource_path('views/modules/' . $this->moduleNameLower);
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

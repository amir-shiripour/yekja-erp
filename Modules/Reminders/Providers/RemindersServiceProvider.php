<?php

namespace Modules\Reminders\Providers;

use App\Support\WidgetRegistry;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Modules\Reminders\Console\ProcessRemindersCommand; // <--- اضافه شده
use Modules\Reminders\Entities\Reminder;
use Modules\Reminders\Events\ReminderChanged;
use App\Services\Modules\BaseModuleInstaller;

class RemindersServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Reminders';
    protected string $moduleNameLower = 'reminders';

    public function boot(): void
    {
        $this->registerConfig();
        $this->registerViews();

        $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/Migrations'));

        // Fix: Use 'Config' instead of 'config' to match directory case sensitivity on Linux
        $widgetsFile = __DIR__ . '/../Config/widgets.php';

        if (file_exists($widgetsFile)) {
            $widgets = require $widgetsFile;

            foreach ($widgets as $key => $definition) {
                WidgetRegistry::register($key, $definition);
            }
        }

        // <--- اضافه شده: ثبت دستورات کنسول
        if ($this->app->runningInConsole()) {
            $this->commands([
                ProcessRemindersCommand::class,
            ]);
        }

        // اطلاع‌رسانی آنی تغییرات یادآوری به ویجت کاربر از طریق WebSocket
        Reminder::saved(function (Reminder $reminder) {
            $this->broadcastReminderChange($reminder, $reminder->wasRecentlyCreated ? 'created' : 'updated');
        });

        Reminder::deleted(function (Reminder $reminder) {
            $this->broadcastReminderChange($reminder, 'deleted');
        });
    }

    protected function broadcastReminderChange(Reminder $reminder, string $action): void
    {
        try {
            $userId = (int) ($reminder->user_id ?? 0);
            if ($userId > 0) {
                ReminderChanged::dispatch($userId, (int) $reminder->getKey(), $action);
            }
        } catch (\Throwable $e) {
            Log::warning('[Reminder] Realtime broadcast failed: ' . $e->getMessage());
        }
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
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
}

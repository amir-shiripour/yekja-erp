<?php

namespace Modules\ContractForge\Console;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Modules\ContractForge\Services\UserContractIssuer;

class IssueUserContracts extends Command
{
    protected $signature = 'contractforge:issue-user-contracts
                            {--user= : فقط برای یک کاربر (شناسه)}
                            {--tenant= : فقط برای کاربران یک مستأجر}
                            {--event=scheduled : رویداد قانون (created یا scheduled)}
                            {--dry-run : فقط بررسی شرایط، بدون ساخت قرارداد}
                            {--limit=0 : حداکثر تعداد کاربر}';

    protected $description = 'اجرای دستی/پیش‌نمایش ارزیابی قوانین قرارداد کاربران (زمان‌بندی از طریق ماژول گردش کار انجام می‌شود)';

    public function handle(UserContractIssuer $issuer): int
    {
        $event = (string) $this->option('event');

        if (! in_array($event, ['created', 'scheduled'], true)) {
            $this->error('رویداد نامعتبر است. مقادیر مجاز: created, scheduled');

            return self::FAILURE;
        }

        $options = [
            'dry_run' => (bool) $this->option('dry-run'),
            'limit' => (int) $this->option('limit'),
        ];

        $manager = app(TenantManager::class);
        $previousTenant = $manager->getTenant();

        try {
            if ($this->option('user')) {
                return $this->handleSingleUser($issuer, (int) $this->option('user'), $event, $options, $manager);
            }

            if ($this->option('tenant')) {
                return $this->handleTenant($issuer, (int) $this->option('tenant'), $event, $options, $manager);
            }

            return $this->handleAll($issuer, $event, $options, $manager);
        } finally {
            $manager->setTenant($previousTenant);
        }
    }

    protected function handleSingleUser(
        UserContractIssuer $issuer,
        int $userId,
        string $event,
        array $options,
        TenantManager $manager
    ): int {
        $user = User::query()->find($userId);

        if (! $user && $this->option('tenant')) {
            $tenant = Tenant::query()->find((int) $this->option('tenant'));
            if ($tenant) {
                $manager->setTenant($tenant);
                $user = User::query()->find($userId);
            }
        }

        if (! $user) {
            $this->error('کاربر یافت نشد: ' . $userId);

            return self::FAILURE;
        }

        $result = $issuer->issueForUser($user, $event, $options);

        $this->line(sprintf(
            'کاربر #%d | مطابق: %d | ساخته‌شده: %d | رد‌شده: %d',
            $result['user_id'],
            $result['matched'],
            $result['created'],
            $result['skipped']
        ));

        foreach ($result['errors'] as $error) {
            $this->warn($error);
        }

        return self::SUCCESS;
    }

    protected function handleTenant(
        UserContractIssuer $issuer,
        int $tenantId,
        string $event,
        array $options,
        TenantManager $manager
    ): int {
        $tenant = Tenant::query()->find($tenantId);

        if (! $tenant) {
            $this->error('مستأجر یافت نشد: ' . $tenantId);

            return self::FAILURE;
        }

        $manager->setTenant($tenant);

        $summary = $issuer->runForAll($event, array_merge($options, ['tenant_id' => $tenant->id]));

        $this->reportSummary($summary, $options);

        return self::SUCCESS;
    }

    protected function handleAll(UserContractIssuer $issuer, string $event, array $options, TenantManager $manager): int
    {
        $summary = $issuer->runForAllTenants($event, $options);

        $this->reportSummary($summary, $options);

        return self::SUCCESS;
    }

    protected function reportSummary(array $summary, array $options): void
    {
        $prefix = ! empty($options['dry_run']) ? '[بررسی خشک] ' : '';

        $this->info(sprintf(
            '%sکاربران بررسی‌شده: %d | قراردادهای ساخته‌شده: %d | خطاها: %d',
            $prefix,
            $summary['users'],
            $summary['created'],
            $summary['errors']
        ));
    }
}

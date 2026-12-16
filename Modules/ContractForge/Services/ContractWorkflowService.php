<?php

namespace Modules\ContractForge\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Bridge between ContractForge and the Workflows module.
 *
 * ContractForge owns "what to issue and for whom" (rules + conditions);
 * Workflows owns "when to run" (SCHEDULE / EVENT triggers + cron).
 */
class ContractWorkflowService
{
    public const ACTION_ISSUE_CONTRACT = 'ISSUE_CONTRACT';

    public const EVENT_CONTRACT_SIGNED = 'contract_signed';

    public const EVENT_CONTRACT_ISSUED = 'contract_issued';

    public const EVENT_CONTRACT_CANCELLED = 'contract_cancelled';

    /**
     * Register ContractForge actions inside the workflow engine.
     * Does nothing when the Workflows module is not installed/enabled.
     */
    public function registerActions(): void
    {
        $registry = 'Modules\\Workflows\\Services\\WorkflowActionRegistry';

        if (! class_exists($registry)) {
            return;
        }

        $registry::register(self::ACTION_ISSUE_CONTRACT, function (array $payload): array {
            $config = (array) ($payload['config'] ?? []);
            $event = (string) ($config['event'] ?? 'scheduled');

            if (! in_array($event, ['created', 'scheduled'], true)) {
                $event = 'scheduled';
            }

            $summary = app(UserContractIssuer::class)->runForAllTenants($event, [
                'limit' => (int) ($config['limit'] ?? 0),
            ]);

            return [
                'status'  => 'success',
                'users'   => $summary['users'],
                'created' => $summary['created'],
                'errors'  => $summary['errors'],
            ];
        });
    }

    /**
     * Workflows that drive contract issuance (used by the module settings page).
     */
    public function workflows(): Collection
    {
        if (! class_exists(\Modules\Workflows\Entities\Workflow::class)) {
            return collect();
        }

        try {
            return \Modules\Workflows\Entities\Workflow::query()
                ->where(function ($query) {
                    $query->where('module', 'contractforge')
                        ->orWhere('key', 'like', 'contractforge_%')
                        ->orWhereHas('stages.actions', function ($actionQuery) {
                            $actionQuery->where('action_type', self::ACTION_ISSUE_CONTRACT);
                        });
                })
                ->with(['triggers', 'stages.actions'])
                ->orderBy('id')
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * Flat tokens used by workflow actions (SMS text, notifications, ...).
     *
     * @return array<string, string|int>
     */
    public function contractTokens(\Modules\ContractForge\App\Models\Contract $contract): array
    {
        try {
            $contract->loadMissing(['user', 'client']);
        } catch (\Throwable $e) {
            // relations are optional
        }

        // Party = whoever the contract was issued for (client for treatment
        // plans, the user themself for user contracts).
        $partyPhone = $contract->client->phone ?? $contract->user?->mobile ?? null;
        $ownerPhone = $contract->user?->mobile ?? $partyPhone;

        return [
            'contract_id'     => (int) $contract->id,
            'contract_number' => (string) ($contract->contract_number ?? ''),
            'contract_title'  => (string) ($contract->title ?? ''),
            'contract_party'  => (string) ($contract->party_name ?? ''),
            'contract_phone'  => (string) ($partyPhone ?? ''),
            'contract_owner_phone' => (string) ($ownerPhone ?? ''),
            'contract_url'    => (string) route('user.contracts.show', $contract->id),
            'contract_date'   => (string) ($contract->created_at?->format('Y/m/d') ?? ''),

            // Values used by the workflow engine's advanced contract filters.
            // Sending them with the payload keeps filtering query-free.
            'contract_status'      => (string) ($contract->status ?? ''),
            'contract_entity_type' => (string) (ContractModuleHelper::entityTypeKeyForModel($contract->contractable_type) ?? ''),
            'contract_template_id' => (int) ($contract->template_id ?? 0),
        ];
    }

    /**
     * Dispatch a domain event to the workflow engine (never breaks the caller).
     */
    public function fire(string $eventKey, string $relatedType, int $relatedId, array $payload = []): void
    {
        try {
            $engine = 'Modules\\Workflows\\Services\\WorkflowEngine';

            if (! class_exists($engine)) {
                return;
            }

            app($engine)->start($eventKey, $relatedType, $relatedId, $payload);
        } catch (\Throwable $e) {
            Log::warning('[ContractForge] workflow dispatch failed: ' . $e->getMessage());
        }
    }

    /**
     * Fire a contract event with its tokens attached.
     */
    public function fireForContract(string $eventKey, \Modules\ContractForge\App\Models\Contract $contract): void
    {
        $this->fire($eventKey, 'CONTRACT', (int) $contract->id, $this->contractTokens($contract));
    }

    /**
     * Human readable trigger description for the settings page.
     */
    public static function triggerLabel(object $trigger): string
    {
        if (($trigger->type ?? '') === 'SCHEDULE') {
            return 'زمان‌بندی: ' . self::scheduleLabel($trigger->config);
        }

        $eventKey = is_array($trigger->config ?? null) ? ($trigger->config['event_key'] ?? null) : null;

        $labels = [
            'contract_issued'    => 'پس از صدور قرارداد',
            'contract_cancelled' => 'پس از لغو قرارداد',
            'contract_signed'    => 'پس از امضای قرارداد',
        ];

        if (is_array($eventKey)) {
            return 'رویداد: ' . implode(', ', array_map(static fn ($key) => $labels[$key] ?? $key, $eventKey));
        }

        return 'رویداد: ' . ($labels[$eventKey] ?? ($eventKey ?: '—'));
    }

    /**
     * Human readable schedule for the settings page.
     */
    public static function scheduleLabel(?array $config): string
    {
        $cron = is_array($config) ? ($config['cron'] ?? null) : null;

        if (! $cron) {
            return 'رویدادی (Event)';
        }

        return match ($cron) {
            '0 3 * * *' => 'هر روز ساعت ۰۳:۰۰',
            '0 4 * * 0' => 'هر یکشنبه ساعت ۰۴:۰۰',
            '0 * * * *' => 'هر ساعت',
            default     => $cron,
        };
    }
}

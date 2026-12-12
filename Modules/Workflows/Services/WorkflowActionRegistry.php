<?php

namespace Modules\Workflows\Services;

use Illuminate\Support\Facades\Log;

/**
 * Lets other modules plug custom actions into the workflow engine without
 * Workflows depending on them (no hard coupling, no module-specific switch cases).
 *
 * A module registers its action type in its service provider:
 *   WorkflowActionRegistry::register('ISSUE_CONTRACT', fn (array $payload) => ...);
 */
class WorkflowActionRegistry
{
    /**
     * @var array<string, callable>
     */
    protected static array $handlers = [];

    public static function register(string $type, callable $handler): void
    {
        static::$handlers[$type] = $handler;
    }

    public static function has(string $type): bool
    {
        return isset(static::$handlers[$type]);
    }

    /**
     * @return array<string>
     */
    public static function types(): array
    {
        return array_keys(static::$handlers);
    }

    /**
     * @return array{status:string}|null
     */
    public static function handle(string $type, array $payload): ?array
    {
        $handler = static::$handlers[$type] ?? null;

        if (! $handler) {
            return null;
        }

        try {
            $result = $handler($payload);

            return is_array($result) ? $result : ['status' => 'success'];
        } catch (\Throwable $e) {
            Log::error("[Workflows] External action '{$type}' failed: " . $e->getMessage(), [
                'action_id' => $payload['action']->id ?? null,
                'instance_id' => $payload['instance']->id ?? null,
            ]);

            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
}

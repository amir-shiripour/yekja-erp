<?php

namespace Modules\ContractForge\Services;

use Illuminate\Support\Str;
use Morilog\Jalali\Jalalian;
use Modules\ContractForge\Contracts\ContractableEntity;
use Modules\ContractForge\App\Models\Contract;
use Modules\ContractForge\App\Models\ContractTemplate;
use Modules\ContractForge\App\Models\ContractRule;
use Modules\ContractForge\App\Models\ContractSetting;

class ContractEngine
{
    /**
     * Trigger auto-creation of contracts based on rules.
     *
     * `$ownerUserId` lets the caller pin the contract owner explicitly (used by
     * entities whose own `user_id` is not the contracting party, e.g. reseller
     * sub-accounts) so the engine never falls back to an unrelated user.
     */
    public static function autoTrigger(string $entityType, object $entity, string $event, ?string $previousStatus = null, ?int $ownerUserId = null): int
    {
        // Rules are tenant-aware in the registry: include global platform rules
        // (tenant_id = null) alongside the current tenant's rules.
        $rules = ContractModuleHelper::autoRuleQueryForCurrentContext()
            ->where('entity_type', $entityType)
            ->where('trigger_event', $event)
            ->where('is_active', true)
            ->where('auto_create', true)
            ->with(['template' => fn ($q) => $q->withoutGlobalScopes()])
            ->orderBy('priority', 'desc')
            ->get();

        $generatedCount = 0;

        foreach ($rules as $rule) {
            $template = $rule->template;

            // A rule may only issue with an active template of its own entity
            // type. KYC templates belong to KYC stages, never to auto rules.
            if (! $template
                || ! $template->is_active
                || ! ContractModuleHelper::templateAllowedForAutoIssuance($template)
                || (string) $template->entity_type !== $entityType
                || (string) ($template->purpose ?? 'general') === 'kyc') {
                continue;
            }

            // Check status if filter is defined
            if (!empty($rule->trigger_statuses)) {
                $rawStatus = $entity->status ?? null;
                $status = $rawStatus instanceof \BackedEnum ? $rawStatus->value : $rawStatus;
                if (!in_array($status, $rule->trigger_statuses)) {
                    continue;
                }
            }

            // Evaluate conditions
            if (!ConditionEvaluator::evaluate($rule->conditions, $entity)) {
                continue;
            }

            // Prevent duplicate contracts from the same rule. The check must
            // bypass the tenant scope: a reseller has no tenant context, while
            // the contract itself carries the sub-account's tenant_id.
            if ($rule->prevent_duplicate) {
                $exists = Contract::withoutGlobalScopes()
                    ->where('rule_id', $rule->id)
                    ->where('contractable_type', get_class($entity))
                    ->where('contractable_id', $entity->id)
                    ->exists();
                if ($exists) {
                    continue;
                }
            }

            // Contracts are issued as 'active' so the party can sign them from
            // their profile (the admin UI no longer has send/sign buttons).
            $initialStatus = 'active';
            self::generate($template, $entity, $rule->id, $ownerUserId, $initialStatus);
            $generatedCount++;
        }

        return $generatedCount;
    }

    /**
     * Generate a new contract from a template and entity.
     */
    public static function generate(ContractTemplate $template, object $entity, ?int $ruleId = null, ?int $userId = null, string $initialStatus = 'draft'): Contract
    {
        $subject = ContractSubjectResolver::resolve($entity);

        if (! $subject) {
            throw new \InvalidArgumentException(
                'موجودیت انتخاب‌شده از قرارداد پشتیبانی نمی‌کند: ' . get_class($entity)
            );
        }

        $blocks = $template->blocks ?: [];
        $number = self::generateNextContractNumber();
        $extraTokens = ['contract_number' => $number];

        if (!empty($blocks)) {
            $renderedBody = self::renderBlocks($blocks, $entity, $extraTokens);
        } else {
            $renderedBody = TokenResolver::resolve($template->body ?? '', $entity, $extraTokens);
        }

        // Add template css if exists
        if (!empty($template->css_style)) {
            $renderedBody = "<style>{$template->css_style}</style>\n" . $renderedBody;
        }

        $clientId = $subject->getContractClientId();
        $title = self::buildContractTitle($template, $subject);

        // Owner of the contract. `user_id` is NOT NULL, so a system/console run
        // must resolve a real, tenant-scoped user instead of a hard-coded id.
        $ownerId = $userId ?: auth()->id();

        if (! $ownerId) {
            $ownerId = (int) ($entity->user_id ?? 0);
        }

        if (! $ownerId) {
            $ownerId = (int) (\App\Models\User::query()->orderBy('id')->value('id') ?: 0);

            if ($ownerId) {
                \Illuminate\Support\Facades\Log::warning(
                    '[ContractForge] Contract issued without an explicit owner; falling back to the first user of the current tenant.',
                    ['entity' => get_class($entity), 'entity_id' => $entity->id ?? null]
                );
            }
        }

        if (! $ownerId) {
            throw new \RuntimeException('صدور قرارداد بدون مشخص بودن مالک امکان‌پذیر نیست.');
        }

        $contract = Contract::create([
            'contract_number' => $number,
            'template_id' => $template->id,
            'rule_id' => $ruleId,
            'contractable_type' => get_class($entity),
            'contractable_id' => $entity->id,
            'client_id' => $clientId,
            'user_id' => $ownerId,
            'tenant_id' => $entity->tenant_id
                ?? auth()->user()?->tenant_id
                ?? app(\App\Tenancy\TenantManager::class)->getTenantId(),
            'title' => $title,
            'blocks_data' => $blocks,
            'rendered_body' => $renderedBody,
            'status' => in_array($initialStatus, ['draft', 'active'], true) ? $initialStatus : 'draft',
            // Snapshot the template-level signing configuration with the contract
            // so later template edits never change the requirements of an
            // already-issued contract.
            'meta' => is_array($template->signing_config) && $template->signing_config !== []
                ? ['signing_config' => $template->signing_config]
                : null,
        ]);

        // Notify the Workflows module once the contract is really issued.
        // Deferred to after commit so an SMS is never sent for a rolled-back row.
        if ($contract->status === 'active') {
            $service = ContractWorkflowService::class;

            \Illuminate\Support\Facades\DB::afterCommit(function () use ($contract, $service) {
                try {
                    app($service)->fireForContract($service::EVENT_CONTRACT_ISSUED, $contract);
                } catch (\Throwable $e) {
                    // notifications must never break contract creation
                }
            });
        }

        return $contract;
    }

    /**
     * Build a human readable contract title without repeating the "قرارداد"
     * prefix when both the template and the subject title start with it.
     */
    public static function buildContractTitle(ContractTemplate $template, object $subject): string
    {
        $templateName = trim((string) ($template->name ?? ''));
        $partyTitle = method_exists($subject, 'getContractTitle')
            ? trim((string) $subject->getContractTitle())
            : '';

        if ($partyTitle === '') {
            return $templateName;
        }

        if (preg_match('/^قرارداد(?:\s+(?:کاربر|زیرمجموعه))?\s*-\s*(.+)$/u', $partyTitle, $m)) {
            $partyTitle = trim($m[1]);
        }

        return $templateName !== '' ? $templateName . ' - ' . $partyTitle : $partyTitle;
    }

    /**
     * Render blocks with tokens substituted.
     */
    public static function renderBlocks(array $blocks, object $entity, array $extraTokens = []): string
    {
        $html = '<div class="contract-container" style="direction: rtl; text-align: right; font-family: inherit;">';
        foreach ($blocks as $block) {
            $type = $block['type'] ?? 'text';
            switch ($type) {
                case 'header':
                    $title = TokenResolver::resolve($block['title'] ?? '', $entity, $extraTokens);
                    $subtitle = TokenResolver::resolve($block['subtitle'] ?? '', $entity, $extraTokens);
                    $align = in_array($block['align'] ?? '', ['right', 'left', 'center']) ? $block['align'] : 'center';
                    $hasBorder = !isset($block['show_border']) || filter_var($block['show_border'], FILTER_VALIDATE_BOOLEAN) || $block['show_border'] === '1' || $block['show_border'] === 1;
                    $borderClass = $hasBorder ? 'border-b border-gray-200 dark:border-gray-700 pb-3' : 'pb-1';
                    $borderStyle = $hasBorder ? 'border-bottom: 1px solid #e2e8f0; padding-bottom: 12px;' : 'padding-bottom: 4px;';
                    $subtitleHtml = !empty($subtitle)
                        ? "<div class='contract-header-subtitle mt-1.5 text-sm text-gray-600 dark:text-gray-400' style='margin-top: 6px; font-size: 13px; color: #64748b; font-weight: normal; text-align: {$align};'>{$subtitle}</div>"
                        : '';
                    $html .= "<div class='contract-header mb-6 {$borderClass}' style='text-align: {$align}; margin-bottom: 24px; {$borderStyle}'>
                        <h2 class='text-xl font-bold text-gray-900 dark:text-gray-100' style='font-size: 20px; font-weight: bold; margin: 0;'>{$title}</h2>
                        {$subtitleHtml}
                    </div>";
                    break;
                case 'heading':
                    $title = TokenResolver::resolve($block['title'] ?? '', $entity, $extraTokens);
                    $level = in_array($block['level'] ?? '', ['h2', 'h3']) ? $block['level'] : 'h2';
                    $align = in_array($block['align'] ?? '', ['right', 'center', 'left']) ? $block['align'] : 'right';
                    $showBorder = !isset($block['show_border']) || filter_var($block['show_border'], FILTER_VALIDATE_BOOLEAN) || $block['show_border'] === '1' || $block['show_border'] === 1;
                    $fontSize = $level === 'h2' ? '16px' : '14px';
                    $borderStyle = '';
                    if ($showBorder) {
                        $borderStyle = $level === 'h2'
                            ? 'border-right: 4px solid #4f46e5; padding-right: 8px;'
                            : 'border-right: 3px solid #6366f1; padding-right: 6px;';
                    }
                    $html .= "<div class='contract-heading my-4' style='text-align: {$align}; margin: 18px 0 10px;'>
                        <{$level} class='font-bold text-gray-900 dark:text-gray-100' style='font-size: {$fontSize}; font-weight: bold; {$borderStyle} margin: 0; display: inline-block;'>{$title}</{$level}>
                    </div>";
                    break;
                case 'text':
                    $content = TokenResolver::resolve($block['content'] ?? '', $entity, $extraTokens);
                    $align = in_array($block['align'] ?? '', ['right', 'center', 'left', 'justify']) ? $block['align'] : 'justify';
                    $html .= "<div class='contract-text mb-4 leading-relaxed' style='margin-bottom: 16px; line-height: 1.8; text-align: {$align}; white-space: pre-wrap;'>" . $content . "</div>";
                    break;
                case 'table':
                    $tokenKey = $block['content'] ?? '';
                    if ($tokenKey === 'technician_signatures_table') {
                        $tableHtml = self::renderTechnicianSignaturesBox($entity, $extraTokens);
                    } else {
                        $subject = ContractSubjectResolver::resolve($entity);
                        $tokens = $subject ? $subject->getContractTokens() : [];
                        if (!empty($extraTokens)) {
                            $tokens = array_merge($tokens, $extraTokens);
                        }
                        $tableHtml = $tokens[$tokenKey] ?? '';
                    }
                    $html .= "<div class='contract-table my-4' style='margin: 16px 0;'>{$tableHtml}</div>";
                    break;
                case 'page_break':
                    $html .= "<div class='page-break' style='page-break-after: always;'></div>";
                    break;
                case 'footer':
                    $content = TokenResolver::resolve($block['content'] ?? '', $entity, $extraTokens);
                    $align = in_array($block['align'] ?? '', ['right', 'center', 'left', 'justify']) ? $block['align'] : 'center';
                    $html .= "<div class='contract-footer mt-8 border-t pt-4 text-sm text-gray-600 dark:text-gray-400' style='margin-top: 32px; border-top: 1px solid #e5e7eb; padding-top: 16px; font-size: 14px; text-align: {$align}; white-space: pre-wrap;'>{$content}</div>";
                    break;
                case 'attachment':
                    $attachmentId = $block['attachment_id'] ?? null;
                    $attachmentCode = $block['attachment_code'] ?? null;
                    $attachment = null;
                    if (!empty($attachmentId)) {
                        $attachment = \Modules\ContractForge\App\Models\ContractAttachment::where('is_active', true)->find($attachmentId);
                    } elseif (!empty($attachmentCode)) {
                        $attachment = \Modules\ContractForge\App\Models\ContractAttachment::where('is_active', true)->where('code', $attachmentCode)->first();
                    }
                    if ($attachment) {
                        $html .= $attachment->renderHtml($entity, $extraTokens, $block['align'] ?? null);
                    }
                    break;
            }
        }
        $html .= '</div>';

        // Resolve inline {attachment:code} tokens anywhere in rendered contract HTML
        if (str_contains($html, '{attachment:')) {
            $html = preg_replace_callback('/\{attachment:([a-zA-Z0-9_\-]+)\}/', function ($matches) use ($entity, $extraTokens) {
                $att = \Modules\ContractForge\App\Models\ContractAttachment::where('is_active', true)
                    ->where('code', $matches[1])
                    ->first();
                return $att ? $att->renderHtml($entity, $extraTokens) : '';
            }, $html);
        }

        return $html;
    }

    /**
     * Render a structured two-column signature box matching the technician PDF layout.
     */
    public static function renderTechnicianSignaturesBox(object $entity, array $extraTokens = []): string
    {
        $techName = e(TokenResolver::resolve('{technician_name}', $entity, $extraTokens));

        return <<<HTML
<table class="signature-grid-table" style="width: 100%; border-collapse: separate; border-spacing: 12px 0; margin: 12px 0; page-break-inside: avoid; direction: rtl;">
    <tr>
        <td style="width: 50%; vertical-align: top; border: 1px solid #cbd5e1; padding: 14px 16px; text-align: right; line-height: 2;">
            <div style="text-align: center; font-weight: bold; margin-bottom: 12px; font-size: 13px;">تکنسین</div>
            <div style="margin-bottom: 10px;">نام و نام خانوادگی: {$techName}</div>
            <div style="margin-bottom: 12px;">امضا: ........................................</div>
            <div style="margin-top: 8px;">
                <span style="display: inline-block; vertical-align: bottom;">اثر انگشت:</span>
                <span style="display: inline-block; width: 66px; height: 82px; border: 1px dashed #9ca3af; vertical-align: middle; margin-right: 6px;"></span>
            </div>
        </td>
        <td style="width: 50%; vertical-align: top; border: 1px solid #cbd5e1; padding: 14px 16px; text-align: right; line-height: 2;">
            <div style="text-align: center; font-weight: bold; margin-bottom: 14px; font-size: 13px;">شرکت زانیار آزادیار سهند</div>
            <div style="display: table; width: 100%; margin-top: 8px;">
                <div style="display: table-cell; width: 50%; vertical-align: top; text-align: right; padding-left: 8px;">
                    <div>آقای برزو ناظری‌راد</div>
                    <div style="margin-top: 34px;">امضا و مهر:</div>
                </div>
                <div style="display: table-cell; width: 50%; vertical-align: top; text-align: right; padding-right: 8px;">
                    <div>آقای محمد براری تنکابنی</div>
                    <div style="margin-top: 34px;">امضا و مهر:</div>
                </div>
            </div>
        </td>
    </tr>
</table>
HTML;
    }

    /**
     * Generate the next contract number based on the current tenant's settings.
     *
     * Concurrency contract:
     *  1. The counter row is created atomically first. Locking a row that does
     *     not exist acquires no lock in InnoDB, so two concurrent issuances
     *     would otherwise race into the unique (tenant_id, key) index.
     *  2. The counter row is then locked with SELECT ... FOR UPDATE and its
     *     value is read from the locked model itself. Re-reading through
     *     ContractSetting::get() would run a non-locking consistent read that,
     *     under REPEATABLE READ, can return the pre-lock snapshot.
     *  3. Deadlocks are retried by the transaction wrapper.
     */
    public static function generateNextContractNumber(): string
    {
        return \Illuminate\Support\Facades\DB::transaction(function () {
            try {
                ContractSetting::query()->firstOrCreate(
                    ['key' => 'number_counter'],
                    ['value' => '1']
                );
            } catch (\Illuminate\Database\UniqueConstraintViolationException) {
                // Another request created the row for this tenant first; it is
                // now visible to the locking read below.
            }

            $counterSetting = ContractSetting::query()
                ->where('key', 'number_counter')
                ->lockForUpdate()
                ->first();

            if (! $counterSetting) {
                // Should be unreachable after firstOrCreate; fail loudly rather
                // than issuing a number from an unlocked default.
                throw new \RuntimeException('شمارنده قرارداد برای این سامانه قابل ایجاد نیست.');
            }

            $options = ContractSetting::query()
                ->whereIn('key', ['number_format', 'number_counter_length'])
                ->get()
                ->keyBy('key');

            $format = (string) self::decodeSettingValue(
                $options->get('number_format')?->value,
                'CON-{YEAR}{MONTH}{DAY}-{COUNTER}'
            );
            $length = max(1, (int) self::decodeSettingValue(
                $options->get('number_counter_length')?->value,
                5
            ));
            $counter = max(1, (int) self::decodeSettingValue($counterSetting->value, 1));

            $now = Jalalian::now();
            $year = $now->format('Y');
            $month = $now->format('m');
            $day = $now->format('d');

            $formattedCounter = str_pad((string) $counter, $length, '0', STR_PAD_LEFT);

            $number = str_replace(
                ['{YEAR}', '{MONTH}', '{DAY}', '{COUNTER}'],
                [$year, $month, $day, $formattedCounter],
                $format
            );

            // Update the locked row inside the same transaction, so a rollback
            // keeps the counter consistent with the issued contract.
            $counterSetting->value = (string) ($counter + 1);
            $counterSetting->save();

            return $number;
        }, 3);
    }

    /**
     * Decode a contract setting value the same way ContractSetting::get() does
     * (JSON values keep decoding, plain strings are returned as-is).
     */
    private static function decodeSettingValue(?string $raw, mixed $default): mixed
    {
        if ($raw === null) {
            return $default;
        }

        $decoded = json_decode($raw, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $raw;
    }

    /**
     * Find a matching template based on active rules.
     */
    public static function findMatchingTemplate(string $entityType, object $entity): ?ContractTemplate
    {
        // Get all active rules for this entity type, ordered by priority
        $rules = ContractRule::where('entity_type', $entityType)
            ->where('is_active', true)
            ->orderBy('priority', 'desc')
            ->get();

        foreach ($rules as $rule) {
            // Check status if filter is defined
            if (!empty($rule->trigger_statuses)) {
                $rawStatus = $entity->status ?? null;
                $status = $rawStatus instanceof \BackedEnum ? $rawStatus->value : $rawStatus;
                if (!in_array($status, $rule->trigger_statuses)) {
                    continue;
                }
            }

            // Evaluate conditions
            if (ConditionEvaluator::evaluate($rule->conditions, $entity)) {
                // Load the template relationship
                return $rule->template;
            }
        }

        // Fallback: If no matching rule, check if rules exist.
        // If rules exist but none match, we should return null (i.e. do not issue).
        // If NO rules exist at all, we can fallback to the first active template.
        $hasRules = ContractRule::where('entity_type', $entityType)->where('is_active', true)->exists();
        if ($hasRules) {
            return null;
        }

        return ContractTemplate::where('entity_type', $entityType)
            ->where('is_active', true)
            ->first();
    }
}

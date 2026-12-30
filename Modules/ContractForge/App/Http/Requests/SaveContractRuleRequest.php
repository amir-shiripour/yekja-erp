<?php

namespace Modules\ContractForge\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modules\ContractForge\App\Models\ContractRule;
use Modules\ContractForge\Services\ConditionFieldRegistry;
use Modules\ContractForge\Services\ContractModuleHelper;

class SaveContractRuleRequest extends FormRequest
{
    /**
     * Historic entity type that maps to the current technician entity.
     */
    protected const ENTITY_ALIASES = [
        'technician_onboarding'    => ['technician_onboarding', 'field_service_technician'],
        'field_service_technician' => ['technician_onboarding', 'field_service_technician'],
    ];

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('contractforge.manage');
    }

    public function rules(): array
    {
        // Scoped to the acting user so `sub_account` (a reseller-only entity)
        // can never be submitted by a plain tenant user.
        $entityTypes = array_keys(ContractModuleHelper::getRuleEntityTypes($this->user()));

        // A stored rule whose entity type is no longer offered (e.g. a module was
        // disabled) must still be savable without silently changing its type.
        $currentRule = $this->route('rule');

        if ($currentRule instanceof ContractRule
            && is_string($currentRule->entity_type)
            && $currentRule->entity_type !== ''
            && ! in_array($currentRule->entity_type, $entityTypes, true)) {
            $entityTypes[] = $currentRule->entity_type;
        }

        return [
            'name'               => ['required', 'string', 'max:255'],
            'template_id'        => ['required', 'integer', 'exists:contract_templates,id'],
            'entity_type'        => ['required', 'string', 'in:' . implode(',', $entityTypes)],
            'trigger_event'      => ['required', 'string'],
            'trigger_statuses'   => ['nullable', 'array'],
            'trigger_statuses.*' => ['nullable'],
            'conditions'         => ['nullable', 'array'],
            'conditions.operator' => ['nullable', 'in:AND,OR'],
            'conditions.rules'   => ['nullable', 'array', 'max:50'],
            'conditions.rules.*.field' => ['required_with:conditions.rules', 'string', 'max:100'],
            'conditions.rules.*.op'    => ['required_with:conditions.rules', 'string', 'in:' . implode(',', ConditionFieldRegistry::OPERATORS)],
            'conditions.rules.*.value' => ['nullable'],
            'priority'           => ['required', 'integer', 'min:-1000', 'max:1000'],
            'prevent_duplicate'  => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->validateTemplateEntityMatch($validator);
                $this->validateTriggerEvent($validator);
                $this->validateConditionFields($validator);
            },
        ];
    }

    /**
     * Sanitized payload used by the controller (never trust raw request input).
     */
    public function payload(): array
    {
        $entityType = (string) $this->input('entity_type');

        return [
            'name'              => trim((string) $this->input('name')),
            'template_id'       => (int) $this->input('template_id'),
            'entity_type'       => $entityType,
            'trigger_event'     => (string) $this->input('trigger_event'),
            'trigger_statuses'  => $this->normalizedStatuses($entityType),
            'conditions'        => $this->normalizedConditions($entityType),
            'priority'          => (int) $this->input('priority', 0),
            'prevent_duplicate' => $this->boolean('prevent_duplicate'),
        ];
    }

    protected function normalizedStatuses(string $entityType): array
    {
        if ($entityType === 'user') {
            return [];
        }

        $statuses = $this->input('trigger_statuses', []);

        if (! is_array($statuses)) {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn ($status) => is_scalar($status) ? (string) $status : '',
            $statuses
        ), static fn ($status) => $status !== ''));
    }

    protected function normalizedConditions(string $entityType): array
    {
        $conditions = $this->input('conditions', []);
        $operator = strtoupper((string) ($conditions['operator'] ?? 'AND')) === 'OR' ? 'OR' : 'AND';
        $rows = is_array($conditions['rules'] ?? null) ? $conditions['rules'] : [];

        $clean = [];

        foreach ($rows as $row) {
            if (! is_array($row) || ! isset($row['field'], $row['op'])) {
                continue;
            }

            $field = (string) $row['field'];
            $op = (string) $row['op'];

            if (! ConditionFieldRegistry::isAllowed($entityType, $field)) {
                continue;
            }

            if (! in_array($op, ConditionFieldRegistry::OPERATORS, true)) {
                continue;
            }

            $value = $row['value'] ?? null;

            if (in_array($field, ConditionFieldRegistry::multiValueFields(), true)) {
                $value = is_array($value)
                    ? array_values(array_filter(array_map('strval', $value), static fn ($v) => $v !== ''))
                    : array_values(array_filter(array_map('trim', explode(',', (string) $value)), static fn ($v) => $v !== ''));
            } elseif (in_array($field, ConditionFieldRegistry::booleanFields(), true)) {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
            } elseif (in_array($field, ConditionFieldRegistry::numericFields(), true)) {
                $value = is_numeric($value) ? (float) $value : 0;
            } elseif (is_scalar($value)) {
                $value = trim((string) $value);
            } else {
                $value = null;
            }

            $clean[] = ['field' => $field, 'op' => $op, 'value' => $value];
        }

        return ['operator' => $operator, 'rules' => $clean];
    }

    protected function validateTemplateEntityMatch(Validator $validator): void
    {
        // Only templates this user may actually use: a rule can never be attached
        // to another reseller's or another tenant's template.
        $template = ContractModuleHelper::templateQueryForUser($this->user())
            ->whereKey((int) $this->input('template_id'))
            ->first();

        $entityType = (string) $this->input('entity_type');

        if (! $template) {
            $validator->errors()->add(
                'template_id',
                'قالب انتخاب‌شده برای شما قابل دسترسی نیست.'
            );

            return;
        }

        $allowed = self::ENTITY_ALIASES[$entityType] ?? [$entityType];

        if (! in_array((string) $template->entity_type, $allowed, true)) {
            $validator->errors()->add(
                'template_id',
                'قالب انتخاب‌شده با نوع موجودیت انتخاب‌شده هم‌خوانی ندارد.'
            );

            return;
        }

        $currentRule = $this->route('rule');
        $keepsExistingTemplate = $currentRule instanceof ContractRule
            && (int) $currentRule->template_id === (int) $template->id;

        if ((string) ($template->purpose ?? 'general') === 'kyc' && ! $keepsExistingTemplate) {
            $validator->errors()->add(
                'template_id',
                'قالب‌های ویژه احراز هویت (KYC) در قوانین تولید خودکار قابل استفاده نیستند. یک قالب عمومی انتخاب کنید.'
            );
        }
    }

    protected function validateTriggerEvent(Validator $validator): void
    {
        $entityType = (string) $this->input('entity_type');
        $event = (string) $this->input('trigger_event');

        $allowed = ContractRule::eventsFor($entityType);

        if (! in_array($event, $allowed, true)) {
            $validator->errors()->add(
                'trigger_event',
                'رویداد انتخاب‌شده برای این نوع موجودیت مجاز نیست.'
            );
        }
    }

    protected function validateConditionFields(Validator $validator): void
    {
        $entityType = (string) $this->input('entity_type');
        $conditions = $this->input('conditions', []);
        $rows = is_array($conditions['rules'] ?? null) ? $conditions['rules'] : [];

        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $field = (string) ($row['field'] ?? '');

            if ($field !== '' && ! ConditionFieldRegistry::isAllowed($entityType, $field)) {
                $validator->errors()->add(
                    'conditions.rules.' . $index . '.field',
                    'فیلد شرط برای این موجودیت مجاز نیست: ' . $field
                );
            }
        }
    }
}

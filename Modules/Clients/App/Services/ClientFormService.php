<?php

namespace Modules\Clients\App\Services;

use App\Support\MobileNumber;
use App\Tenancy\TenantManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Modules\Clients\Entities\ClientForm;
use Modules\Clients\Entities\ClientSetting;

class ClientFormService
{
    protected ?ClientForm $activeForm = null;

    public function __construct()
    {
        $this->activeForm = $this->getActiveForm();
    }

    /**
     * Get the currently active client form (tenant-scoped via TenantScope).
     */
    public function getActiveForm(): ?ClientForm
    {
        $preferredKey = ClientSetting::getValue('default_form_key');
        return ClientForm::active($preferredKey);
    }

    /**
     * Get the fields from the active form's schema.
     */
    public function getFormFields(): array
    {
        if (!$this->activeForm) {
            return [];
        }

        return $this->activeForm->schema['fields'] ?? [];
    }

    /**
     * Fields of the current tenant's active form that are shown on public
     * registration (including system fields such as national_code / email).
     */
    public function registrationFields(): array
    {
        try {
            $form = $this->activeForm ??= $this->getActiveForm();
        } catch (\Throwable $e) {
            return [];
        }

        $fields = $form ? ($form->schema['fields'] ?? []) : [];

        return array_values(array_filter($fields, function ($field) {
            if (empty($field['show_in_registration']) || empty($field['id'])) {
                return false;
            }
            return ! in_array($field['id'], ['username', 'password', 'status_id', 'notes', 'case_number', 'booking_waitlist'], true);
        }));
    }

    /**
     * Fields of the active client form ready for public views.
     */
    public function registrationFieldsForView(): array
    {
        $fields = [];

        foreach ($this->registrationFields() as $field) {
            $fid = $field['id'] ?? null;
            if (! $fid || in_array($fid, ['full_name', 'phone'], true)) {
                continue;
            }
            $fields[] = [
                'id' => $fid,
                'label' => $field['label'] ?? $fid,
                'type' => $field['type'] ?? 'text',
                'required' => ! empty($field['required']),
                'placeholder' => $field['placeholder'] ?? '',
                'options' => $this->fieldOptions($field),
                'multiple' => $this->isMultipleField($field),
            ];
        }

        return $fields;
    }

    /**
     * Whether a field accepts multiple values (checkbox group / multi select / multi file).
     */
    public function isMultipleField(array $field): bool
    {
        $type = $field['type'] ?? 'text';

        if ($type === 'checkbox') {
            return $this->fieldOptions($field) !== [];
        }

        return in_array($type, ['select', 'file'], true) && ! empty($field['multiple']);
    }

    /**
     * Convert Persian/Arabic digits to English for known numeric system fields.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function normalizeRegistrationInput(array $input): array
    {
        foreach (['phone', 'national_code', 'case_number'] as $key) {
            if (isset($input[$key]) && is_string($input[$key])) {
                $input[$key] = trim(MobileNumber::toEnglish($input[$key]));
            }
        }

        return $input;
    }

    /**
     * Build validation rules and messages for the current tenant's registration fields.
     *
     * @param  array<int, string>  $except  Field ids to skip.
     * @param  string  $prefix  Optional key prefix (e.g. "client_data.").
     * @return array{rules: array<string, array<int, mixed>>, messages: array<string, string>}
     */
    public function registrationValidationRules(array $except = [], string $prefix = ''): array
    {
        $rules = [];
        $messages = [];
        $tenantId = app(TenantManager::class)->getTenantId();

        foreach ($this->registrationFields() as $field) {
            $fid = $field['id'];
            if (in_array($fid, $except, true)) {
                continue;
            }

            $key = $prefix . $fid;
            $type = $field['type'] ?? 'text';
            $options = $this->fieldOptions($field);
            $isMultiple = $this->isMultipleField($field);
            $isRequired = ! empty($field['required']);

            $fieldRules = [$isRequired ? 'required' : 'nullable'];

            if ($isMultiple) {
                $fieldRules[] = 'array';
                if ($isRequired) {
                    $fieldRules[] = 'min:1';
                }
            }

            if ($type === 'email') {
                $fieldRules[] = 'email';
            } elseif ($type === 'number') {
                $fieldRules[] = 'numeric';
            } elseif (in_array($type, ['file', 'profile-photo'], true)) {
                $fieldRules[] = 'file';
                $fieldRules[] = 'mimes:jpg,jpeg,png,webp,pdf';
                $fieldRules[] = 'max:' . (! empty($field['max_mb']) ? (int) $field['max_mb'] * 1024 : 5120);
            } elseif (in_array($type, ['select', 'radio'], true) && $options !== [] && empty($field['creatable'])) {
                $fieldRules[] = Rule::in($options);
            }

            if (in_array($type, ['text', 'textarea', 'email', 'tel'], true)) {
                $fieldRules[] = 'string';
                if ($type !== 'textarea') {
                    $fieldRules[] = 'max:255';
                }
            }

            if (in_array($fid, ['email', 'phone', 'national_code'], true)) {
                $uniqueRule = Rule::unique('clients', $fid);
                if ($tenantId) {
                    $uniqueRule->where('tenant_id', $tenantId);
                } else {
                    $uniqueRule->whereNull('tenant_id');
                }
                $fieldRules[] = $uniqueRule;
            }

            $rules[$key] = $fieldRules;

            $label = $field['label'] ?? $fid;
            $messages["{$key}.required"] = "فیلد {$label} الزامی است.";
            $messages["{$key}.unique"] = "این {$label} قبلاً در سیستم ثبت شده است.";
            $messages["{$key}.email"] = "فیلد {$label} باید ایمیل معتبر باشد.";
            $messages["{$key}.numeric"] = "فیلد {$label} باید عدد باشد.";
            $messages["{$key}.in"] = "مقدار فیلد {$label} معتبر نیست.";
            $messages["{$key}.array"] = "مقدار فیلد {$label} نامعتبر است.";
            $messages["{$key}.min"] = "حداقل یک گزینه برای {$label} انتخاب کنید.";
            $messages["{$key}.max"] = in_array($type, ['file', 'profile-photo'], true)
                ? "حجم فایل {$label} نباید بیشتر از ۵ مگابایت باشد."
                : "فیلد {$label} نباید بیشتر از ۲۵۵ کاراکتر باشد.";
            $messages["{$key}.mimes"] = "فرمت فایل {$label} نامعتبر است (فرمت‌های مجاز: jpg, jpeg, png, webp, pdf).";
        }

        return ['rules' => $rules, 'messages' => $messages];
    }

    /**
     * Map submitted registration values into client table columns and custom meta.
     *
     * System fields (email / phone / national_code / full_name) go to their own
     * column; every other field and uploaded file goes to the client's meta JSON.
     *
     * @param  array<string, mixed>  $values  Validated values keyed by field id.
     * @param  array<string, mixed>  $files  Uploaded files keyed by field id.
     * @param  array<int, string>  $except  Field ids to skip.
     * @return array{columns: array<string, mixed>, meta: array<string, mixed>}
     */
    public function splitRegistrationData(array $values, array $files = [], array $except = []): array
    {
        $columns = [];
        $meta = [];

        foreach ($this->registrationFields() as $field) {
            $fid = $field['id'];
            if (in_array($fid, $except, true)) {
                continue;
            }

            $type = $field['type'] ?? 'text';

            if (in_array($type, ['file', 'profile-photo'], true)) {
                $uploaded = $files[$fid] ?? null;
                if ($uploaded instanceof UploadedFile) {
                    $meta[$fid] = $uploaded->store('clients/uploads', 'public');
                } elseif (is_array($uploaded)) {
                    $paths = [];
                    foreach ($uploaded as $file) {
                        if ($file instanceof UploadedFile) {
                            $paths[] = $file->store('clients/uploads', 'public');
                        }
                    }
                    if ($paths !== []) {
                        $meta[$fid] = $paths;
                    }
                }
                continue;
            }

            if (! array_key_exists($fid, $values)) {
                continue;
            }

            $value = $values[$fid];
            if ($value === null || $value === '') {
                continue;
            }

            $column = ClientForm::SYSTEM_FIELDS[$fid]['column'] ?? null;
            if ($column && in_array($column, ['full_name', 'email', 'phone', 'national_code'], true)) {
                $columns[$column] = $value;
            } else {
                $meta[$fid] = $value;
            }
        }

        return ['columns' => $columns, 'meta' => $meta];
    }

    /**
     * Selectable options of a client form field.
     */
    public function fieldOptions(array $field): array
    {
        $raw = $field['options_json'] ?? ($field['options'] ?? null);
        if (is_string($raw) && $raw !== '') {
            $parsed = json_decode($raw, true);
            if (is_array($parsed)) {
                return array_values(array_map('strval', $parsed));
            }
            return array_values(array_filter(array_map('trim', explode("\n", $raw)), fn ($v) => $v !== ''));
        }
        if (is_array($raw)) {
            return array_values(array_map('strval', $raw));
        }
        return [];
    }

    /**
     * Generate validation rules based on the form schema.
     *
     * @param bool $isUpdate Whether this is for an update operation.
     * @param int|null $clientId The ID of the client being updated.
     * @return array
     */
    public function getValidationRules(bool $isUpdate = false, ?int $clientId = null): array
    {
        $rules = [];
        $fields = $this->getFormFields();

        foreach ($fields as $field) {
            $fieldId = $field['id'];
            $fieldRules = [];

            // Handle required fields
            if (isset($field['required']) && $field['required']) {
                $fieldRules[] = 'required';
            } else {
                $fieldRules[] = 'nullable';
            }

            // Handle field types
            switch ($field['type']) {
                case 'email':
                    $fieldRules[] = 'email';
                    break;
                case 'number':
                    $fieldRules[] = 'numeric';
                    break;
                case 'file':
                    $fieldRules[] = 'file';
                    if (isset($field['max_mb'])) {
                        $fieldRules[] = 'max:' . ($field['max_mb'] * 1024);
                    }
                    if (isset($field['accept'])) {
                        $fieldRules[] = 'mimes:' . str_replace('.', '', $field['accept']);
                    }
                    break;
            }

            // Handle system fields with unique constraints
            if (ClientForm::isSystemFieldId($fieldId)) {
                if (in_array($fieldId, ['email', 'phone', 'username', 'national_code'])) {
                    $uniqueRule = Rule::unique('clients', $fieldId);
                    if ($isUpdate && $clientId) {
                        $uniqueRule->ignore($clientId);
                    }
                    $fieldRules[] = $uniqueRule;
                }
            }

            // Add string and max length for text-based inputs
            if (in_array($field['type'], ['text', 'textarea', 'email', 'password'])) {
                $fieldRules[] = 'string';
                if ($field['type'] !== 'textarea') {
                    $fieldRules[] = 'max:255';
                }
            }

            if ($fieldId === 'password' && !$isUpdate) {
                $fieldRules[] = 'confirmed';
                $fieldRules[] = 'min:8';
            }

            $rules[$fieldId] = $fieldRules;
        }

        return $rules;
    }

    /**
     * Save dynamically created options globally to the form schema if enabled.
     *
     * @param array $payload
     * @return void
     */
    public function saveNewOptionsFromPayload(array $payload): void
    {
        $form = $this->activeForm;
        if (!$form) {
            return;
        }

        $fields = $form->schema['fields'] ?? [];
        $schemaUpdated = false;

        foreach ($fields as $index => $field) {
            if (($field['type'] ?? null) !== 'select') {
                continue;
            }

            if (empty($field['creatable']) || empty($field['save_globally'])) {
                continue;
            }

            $fieldId = $field['id'];
            $value = $payload[$fieldId] ?? null;

            if ($value === null || $value === '') {
                continue;
            }

            // Handle both single and multiple values
            $valuesToCheck = is_array($value) ? $value : [$value];
            if (is_string($value) && str_starts_with($value, '[') && str_ends_with($value, ']')) {
                $decoded = json_decode($value, true);
                if (is_array($decoded)) {
                    $valuesToCheck = $decoded;
                }
            }

            // Parse existing options
            $existingOptions = [];
            $optionsJson = $field['options_json'] ?? '';
            if (is_string($optionsJson) && trim($optionsJson) !== '') {
                // Check if it's JSON or lines
                $decoded = json_decode($optionsJson, true);
                if (is_array($decoded)) {
                    $existingOptions = $decoded;
                } else {
                    $lines = array_filter(array_map('trim', explode("\n", $optionsJson)));
                    foreach ($lines as $line) {
                        if (str_contains($line, ':')) {
                            [$k, $v] = array_map('trim', explode(':', $line, 2));
                            $existingOptions[$k] = $v;
                        } else {
                            $existingOptions[$line] = $line;
                        }
                    }
                }
            }

            $optionsChanged = false;
            foreach ($valuesToCheck as $val) {
                $valStr = (string)$val;
                if (!isset($existingOptions[$valStr]) && !in_array($valStr, $existingOptions, true)) {
                    // Option is new, append it
                    $existingOptions[$valStr] = $valStr;
                    $optionsChanged = true;
                }
            }

            if ($optionsChanged) {
                // Re-serialize options back to the original format (lines or JSON)
                // Let's keep it as lines if it was lines, or JSON. If it's empty, default to lines.
                // Let's check if the original was JSON.
                $wasJson = is_string($optionsJson) && str_starts_with(trim($optionsJson), '{');
                if ($wasJson) {
                    $fields[$index]['options_json'] = json_encode($existingOptions, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                } else {
                    $lines = [];
                    foreach ($existingOptions as $k => $v) {
                        if ($k === $v) {
                            $lines[] = $k;
                        } else {
                            $lines[] = "$k:$v";
                        }
                    }
                    $fields[$index]['options_json'] = implode("\n", $lines);
                }
                $schemaUpdated = true;
            }
        }

        if ($schemaUpdated) {
            $schema = $form->schema;
            $schema['fields'] = $fields;
            $form->schema = $schema;
            $form->save();
        }
    }
}

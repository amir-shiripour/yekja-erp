<?php

namespace Modules\ContractForge\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Tenancy\TenantManager;
use Illuminate\Http\Request;
use Modules\Clients\Entities\Client;
use Modules\ContractForge\App\Http\Requests\SaveContractRuleRequest;
use Modules\ContractForge\App\Models\ContractRule;
use Modules\ContractForge\App\Models\ContractTemplate;
use Modules\ContractForge\Services\ConditionFieldRegistry;
use Modules\ContractForge\Services\ContractModuleHelper;
use Spatie\Permission\Models\Role;

class ContractRuleController extends Controller
{
    public function index(Request $request)
    {
        $query = ContractRule::with('template');

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('trigger_event')) {
            $query->where('trigger_event', (string) $request->query('trigger_event'));
        }

        if ($request->filled('prevent_duplicate')) {
            $query->where('prevent_duplicate', $request->query('prevent_duplicate') === '1');
        }

        $perPage = min(100, max(5, (int) $request->query('per_page', 15)));
        $rules = $query->orderBy('priority', 'desc')->paginate($perPage)->withQueryString();

        return view('contractforge::user.rules.index', compact('rules'));
    }

    public function create()
    {
        return view('contractforge::user.rules.create', $this->formData());
    }

    public function store(SaveContractRuleRequest $request)
    {
        ContractRule::create(array_merge($request->payload(), [
            'is_active' => true,
        ]));

        return redirect()->route('user.contracts.rules.index')
            ->with('success', 'قانون قرارداد ساز با موفقیت ایجاد شد.');
    }

    public function edit(ContractRule $rule)
    {
        return view('contractforge::user.rules.edit', array_merge($this->formData(), [
            'rule' => $rule,
        ]));
    }

    public function update(SaveContractRuleRequest $request, ContractRule $rule)
    {
        $rule->update($request->payload());

        return redirect()->route('user.contracts.rules.index')
            ->with('success', 'قانون قرارداد ساز با موفقیت ویرایش شد.');
    }

    public function destroy(ContractRule $rule)
    {
        $rule->delete();

        return redirect()->route('user.contracts.rules.index')
            ->with('success', 'قانون قرارداد ساز با موفقیت حذف شد.');
    }

    public function searchClients(Request $request)
    {
        $q = $request->q;
        if (empty($q)) {
            $clients = class_exists('\Modules\Clients\Entities\Client')
                ? Client::limit(10)->get(['full_name', 'username', 'phone', 'case_number', 'national_code'])
                : collect();
            return response()->json($clients);
        }

        $clients = class_exists('\Modules\Clients\Entities\Client')
            ? Client::where('full_name', 'like', "%{$q}%")
                ->orWhere('username', 'like', "%{$q}%")
                ->orWhere('phone', 'like', "%{$q}%")
                ->orWhere('case_number', 'like', "%{$q}%")
                ->orWhere('national_code', 'like', "%{$q}%")
                ->limit(20)
                ->get(['full_name', 'username', 'phone', 'case_number', 'national_code'])
            : collect();

        return response()->json($clients);
    }

    /**
     * Shared view data for create + edit (single source of truth).
     */
    protected function formData(): array
    {
        // Entity types (and therefore the sub-account section) are scoped to the
        // acting user: a reseller sees its own sub-account type, a plain tenant
        // user never does.
        $user = auth()->user();
        $entityTypes = ContractModuleHelper::getRuleEntityTypes($user);
        $eventsByEntityType = ContractModuleHelper::eventsByEntityType($user);
        // Users are the most common target, so prefer them as the default.
        $defaultEntityType = array_key_exists('user', $entityTypes)
            ? 'user'
            : (array_key_first($entityTypes) ?: 'treatment_plan');
        $events = $eventsByEntityType[$defaultEntityType] ?? [];

        // Auto rules only use general templates. KYC templates are tied to KYC
        // stages and would only confuse the rule builder.
        $currentRule = request()->route('rule');
        $currentTemplateId = $currentRule instanceof ContractRule ? (int) $currentRule->template_id : 0;

        $templates = ContractModuleHelper::templateQueryForUser(auth()->user())
            ->where('is_active', true)
            ->where(function ($q) use ($currentTemplateId): void {
                $q->where('purpose', 'general')
                    ->orWhereNull('purpose');

                if ($currentTemplateId > 0) {
                    $q->orWhere('id', $currentTemplateId);
                }
            })
            ->orderBy('name')
            ->get();

        $statuses = [];

        if (ContractModuleHelper::isModuleActive('Booking') && class_exists('\Modules\Booking\Entities\BookingSetting')) {
            $bookingSetting = \Modules\Booking\Entities\BookingSetting::current();
            $cureStatuses = $bookingSetting->cure_statuses ?? [];
            foreach ($cureStatuses as $st) {
                if (!empty($st['id']) && !empty($st['name'])) {
                    $statuses[$st['id']] = $st['name'];
                }
            }
        }

        if (ContractModuleHelper::isModuleActive('FieldService') && enum_exists('\Modules\FieldService\App\Enums\TechnicianStatus')) {
            foreach (\Modules\FieldService\App\Enums\TechnicianStatus::cases() as $techStatus) {
                $statuses[$techStatus->value] = 'تکنسین: ' . $techStatus->label();
            }
        }

        if (empty($statuses)) {
            $statuses = [
                'draft' => 'پیش‌نویس',
                'confirmed' => 'تأیید شده',
            ];
        }

        if (array_key_exists('sub_account', $entityTypes)) {
            $statuses = array_merge($statuses, [
                'active' => 'زیرمجموعه: فعال',
                'suspended' => 'زیرمجموعه: معلق',
            ]);
        }

        $bookingActive = ContractModuleHelper::isModuleActive('Booking');
        $fieldServiceActive = ContractModuleHelper::isModuleActive('FieldService');

        $clients = ($bookingActive && class_exists('\Modules\Clients\Entities\Client'))
            ? Client::orderBy('full_name')->pluck('full_name')->unique()->toArray()
            : [];

        $paymentOptions = [];
        if ($bookingActive) {
            $activeMethods = function_exists('get_setting') ? json_decode(get_setting('active_payment_methods', '[]'), true) : [];
            if (is_array($activeMethods) && in_array('online', $activeMethods)) {
                $paymentOptions[] = 'پرداخت آنلاین';
            }

            if (function_exists('get_setting') && get_setting('pos_status') === 'active') {
                $posDevices = json_decode(get_setting('pos_devices', '[]'), true) ?: [];
                if (!empty($posDevices)) {
                    foreach ($posDevices as $pos) {
                        $name = $pos['name'] ?? ($pos['device_name'] ?? '');
                        if ($name) {
                            $paymentOptions[] = 'کارتخوان - ' . $name;
                        }
                    }
                } else {
                    $paymentOptions[] = 'کارتخوان';
                }
            }

            if (function_exists('get_setting') && get_setting('bank_transfer_status') === 'active') {
                $accounts = json_decode(get_setting('bank_transfer_accounts', '[]'), true) ?: [];
                if (!empty($accounts)) {
                    foreach ($accounts as $acc) {
                        $bankName = $acc['bank_name'] ?? $acc['name'] ?? '';
                        $accNum = $acc['account_number'] ?? '';
                        if ($bankName) {
                            $paymentOptions[] = 'کارت به کارت - ' . $bankName . ($accNum ? " ($accNum)" : "");
                        }
                    }
                } else {
                    $paymentOptions[] = 'حواله / کارت به کارت';
                }
            }

            if (function_exists('get_setting') && (get_setting('cod_status') === 'active' || true)) {
                $paymentOptions[] = 'نقدی';
            }

            $installmentTypesJson = function_exists('get_setting') ? get_setting('installment_types', '[]') : '[]';
            $installmentTypes = json_decode($installmentTypesJson, true) ?: [];
            foreach ($installmentTypes as $type) {
                if (!empty($type['title'])) {
                    $paymentOptions[] = 'اقساطی - ' . $type['title'];
                }
            }
            $paymentOptions = array_values(array_unique($paymentOptions));
        }

        $conditionFieldsByEntityType = $this->getConditionFieldsByEntityType($bookingActive, $fieldServiceActive);
        $sysCurrency = (function_exists('get_setting') && get_setting('payment_currency', 'toman') === 'toman') ? 'تومان' : 'ریال';

        return [
            'templates' => $templates,
            'entityTypes' => $entityTypes,
            'defaultEntityType' => $defaultEntityType,
            'events' => $events,
            'eventsByEntityType' => $eventsByEntityType,
            'statuses' => $statuses,
            'clients' => $clients,
            'paymentOptions' => $paymentOptions,
            'sysCurrency' => $sysCurrency,
            'conditionFieldsByEntityType' => $conditionFieldsByEntityType,
            'roles' => $this->assignableRoles(),
        ];
    }

    /**
     * Roles that can be targeted by a rule (current tenant + global roles).
     */
    protected function assignableRoles()
    {
        $query = Role::query()->orderBy('name');

        try {
            $tenantId = app(TenantManager::class)->getTenantId();

            if ($tenantId) {
                $query->where(function ($q) use ($tenantId) {
                    $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId);
                });
            }
        } catch (\Throwable $e) {
            // tenancy not booted (console/tests)
        }

        return $query->get(['name', 'display_name']);
    }

    protected function getConditionFieldsByEntityType(bool $bookingActive, bool $fieldServiceActive): array
    {
        $map = [];

        if ($bookingActive) {
            $map['treatment_plan'] = ConditionFieldRegistry::fieldsFor('treatment_plan');
        }

        if ($fieldServiceActive) {
            $techFields = ConditionFieldRegistry::fieldsFor('field_service_technician');

            if (class_exists(\App\Models\CustomUserField::class)) {
                $customFields = \App\Models\CustomUserField::where('role_name', 'technician')->orderBy('id')->get();
                foreach ($customFields as $cf) {
                    $key = array_key_exists($cf->field_name, $techFields) ? 'cf_' . $cf->field_name : $cf->field_name;
                    $techFields[$key] = $cf->label ?: $cf->field_name;
                }
            }

            $map['field_service_technician'] = $techFields;
        }

        $map['user'] = ConditionFieldRegistry::fieldsFor('user');

        // Sub-account conditions are only offered when the entity type itself is
        // available to this user (reseller or platform admin).
        if (array_key_exists('sub_account', ContractModuleHelper::getAvailableEntityTypes(auth()->user()))) {
            $map['sub_account'] = ConditionFieldRegistry::fieldsFor('sub_account');
        }

        return $map;
    }
}

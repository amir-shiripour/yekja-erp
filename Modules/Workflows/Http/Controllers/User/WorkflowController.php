<?php

namespace Modules\Workflows\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Tenancy\TenantManager;
use App\Tenancy\TenantRoleBoundary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Modules\Booking\App\Models\TreatmentPlan;
use Modules\Booking\Entities\Appointment;
use Modules\ClientCalls\Entities\ClientCall;
use Modules\Clients\App\Services\ClientWorkflowService;
use Modules\Clients\Entities\Client;
use Modules\FollowUps\Entities\FollowUp;
use Modules\ResellerHub\App\Models\ResellerInvoice;
use Modules\Services\App\Http\Models\Invoice;
use Modules\Tasks\Entities\Task;
use Modules\Workflows\Entities\Workflow;
use Modules\Workflows\Entities\WorkflowAction;
use Modules\Workflows\Entities\WorkflowInstance;
use Modules\Workflows\Entities\WorkflowStage;
use Modules\Workflows\Entities\WorkflowTrigger;
use Modules\Workflows\Services\WorkflowEngine;
use Modules\Workflows\Support\WorkflowModuleRegistry;
use Spatie\Permission\Models\Role;
use Throwable;

class WorkflowController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('workflows.view');

        $q = Workflow::query()->withCount('stages');

        // Search
        if ($search = $request->get('q')) {
            $q->where(function ($qq) use ($search) {
                $qq->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter by Status
        if ($request->filled('status')) {
            $status = $request->get('status');
            if ($status === 'active') {
                $q->where('is_active', true);
            } elseif ($status === 'inactive') {
                $q->where('is_active', false);
            }
        }

        // Filter by Module (category)
        $activeModule = null;
        if ($request->filled('module')) {
            $requestedModule = (string) $request->get('module');
            if (WorkflowModuleRegistry::exists($requestedModule)) {
                $activeModule = $requestedModule;
                $q->where('module', $activeModule);
            }
        }

        // Filter by Trigger Type
        if ($request->filled('trigger_type')) {
            $triggerType = $request->get('trigger_type');
            $q->whereHas('triggers', function ($query) use ($triggerType) {
                $query->where('type', $triggerType);
            });
        }

        $workflows = $q->orderBy('created_at', 'desc')->paginate(20);

        // Stats
        $stats = [
            'total' => Workflow::count(),
            'active' => Workflow::where('is_active', true)->count(),
            'inactive' => Workflow::where('is_active', false)->count(),
            // 'executed' => \Modules\Workflows\Entities\WorkflowInstance::count(), // If needed
        ];

        $moduleCounts = Workflow::query()
            ->selectRaw('module, COUNT(*) as aggregate')
            ->groupBy('module')
            ->pluck('aggregate', 'module');

        $modules = WorkflowModuleRegistry::available();

        return view('workflows::user.workflows.index', compact('workflows', 'stats', 'modules', 'activeModule', 'moduleCounts'));
    }

    protected function getTriggerOptions(): array
    {
        $triggerOptions = [];

        $bookingSvcFile = base_path('Modules/Booking/Services/AppointmentService.php');
        if (file_exists($bookingSvcFile)) {
            $svc = 'Modules\\Booking\\Services\\AppointmentService';
            if (class_exists($svc) && method_exists($svc, 'workflowTriggerOptions')) {
                $triggerOptions['APPOINTMENT'] = $svc::workflowTriggerOptions();
            }
        }

        $clientSvc = ClientWorkflowService::class;
        if (class_exists($clientSvc) && method_exists($clientSvc, 'workflowTriggerOptions')) {
            $triggerOptions['CLIENT'] = $clientSvc::workflowTriggerOptions();
        }

        if (class_exists(ClientCall::class)) {
            $triggerOptions['CLIENT_CALL'] = [
                'call_created' => 'ثبت تماس جدید',
                'call_updated' => 'بروزرسانی اطلاعات تماس',
                'call_status_changed' => 'تغییر وضعیت تماس',
            ];
        }

        if (class_exists(Task::class)) {
            $triggerOptions['TASK'] = [
                'task_created' => 'ایجاد وظیفه جدید',
                'task_updated' => 'بروزرسانی وظیفه',
                'task_status_changed' => 'تغییر وضعیت وظیفه',
            ];
        }

        if (class_exists(FollowUp::class)) {
            $triggerOptions['FOLLOW_UP'] = [
                'followup_created' => 'ایجاد پیگیری جدید',
                'followup_updated' => 'بروزرسانی پیگیری',
                'followup_status_changed' => 'تغییر وضعیت پیگیری',
            ];
        }

        if (class_exists(Invoice::class)) {
            $triggerOptions['SERVICE'] = [
                'invoice_created' => 'ایجاد فاکتور جدید',
                'invoice_status_changed' => 'تغییر وضعیت فاکتور',
                'invoice_cancelled' => 'لغو فاکتور',
                'invoice_overdue' => 'معوقه شدن فاکتور',
                'payment_created' => 'ثبت پرداخت جدید',
                'payment_cancelled' => 'لغو پرداخت',
                'payment_status_changed' => 'تغییر وضعیت پرداخت',
                'service_created' => 'ایجاد سرویس جدید',
                'service_status_changed' => 'تغییر وضعیت سرویس',
                'order_created' => 'ایجاد سفارش جدید',
                'order_status_changed' => 'تغییر وضعیت سفارش',
            ];
        }

        if (class_exists(ResellerInvoice::class)) {
            $triggerOptions['RESELLER'] = [
                'reseller_invoice_created' => 'ایجاد فاکتور نمایندگی (جدید)',
                'reseller_invoice_paid' => 'تکمیل پرداخت فاکتور نمایندگی',
                'reseller_invoice_unpaid' => 'لغو پرداخت یا عدم پرداخت فاکتور نمایندگی',
                'reseller_invoice_status_changed' => 'تغییر وضعیت فاکتور نمایندگی',
                'reseller_invoice_cancelled' => 'لغو فاکتور نمایندگی',
                'reseller_payment_created' => 'ثبت پرداخت فاکتور نمایندگی',
                'reseller_payment_cancelled' => 'لغو پرداخت فاکتور نمایندگی',
                'reseller_order_created' => 'ایجاد خودکار سفارش نمایندگی (از فاکتور)',
                'reseller_order_status_changed' => 'تغییر وضعیت سفارش نمایندگی',
                'reseller_order_renewed' => 'تمدید سفارش نمایندگی',
            ];
        }

        return $triggerOptions;
    }


    public function create(Request $request)
    {
        Gate::authorize('workflows.create');

        $triggerOptions = $this->getTriggerOptions();
        $usersQuery = User::query()->select(['id', 'name'])->orderBy('name');

        $services = collect();
        if (file_exists(base_path('Modules/Booking/Entities/BookingService.php')) && class_exists('Modules\\Booking\\Entities\\BookingService') && \Illuminate\Support\Facades\Schema::hasTable('booking_services')) {
            try {
                $services = \Modules\Booking\Entities\BookingService::query()->where('status', 'ACTIVE')->get();
            } catch (Throwable $e) {
                $services = collect();
            }
        }

        $tokens = config('workflows.tokens', []);

        $cureStatuses = [];
        $cureAssignableRoles = [];
        if (file_exists(base_path('Modules/Booking/Entities/BookingSetting.php')) && class_exists('Modules\\Booking\\Entities\\BookingSetting') && \Illuminate\Support\Facades\Schema::hasTable('booking_settings')) {
            try {
                $setting = \Modules\Booking\Entities\BookingSetting::current();
                $cureStatuses = $setting?->cure_statuses ?? [];
                if (is_string($cureStatuses)) {
                    $cureStatuses = json_decode($cureStatuses, true) ?: [];
                }
                $cureAssignableRoles = $setting?->cure_assignable_roles ?? [];
                if (is_string($cureAssignableRoles)) {
                    $cureAssignableRoles = json_decode($cureAssignableRoles, true) ?: [];
                }
            } catch (Throwable $e) {
                $cureStatuses = [];
                $cureAssignableRoles = [];
            }
        }

        $tenantManager = app(TenantManager::class);
        $tenantId = $tenantManager->getTenantId();
        $cureRolesQuery = \App\Models\Role::availableForTenant($tenantId)
            ->whereIn('id', (array)$cureAssignableRoles)
            ->orderBy('name');

        if (!auth()->user() || !auth()->user()->hasRole('super-admin')) {
            $usersQuery->whereDoesntHave('roles', function ($q) {
                $q->where('name', 'super-admin');
            });
            $cureRolesQuery->where('name', '!=', 'super-admin');
        }

        $users = $usersQuery->get();
        $cureRoles = !empty($cureAssignableRoles) ? $cureRolesQuery->get() : collect();
        $providers = $this->getBookingProviders();

        $clientStatuses = (class_exists(\Modules\Clients\Entities\ClientStatus::class) && \Illuminate\Support\Facades\Schema::hasTable('client_statuses'))
            ? \Modules\Clients\Entities\ClientStatus::active()->get()
            : collect();

        $serviceModuleStatuses = [];
        if (class_exists(\Modules\Services\App\Http\Models\Status::class) && \Illuminate\Support\Facades\Schema::hasTable('services_statuses')) {
            try {
                $statuses = \Modules\Services\App\Http\Models\Status::all()->groupBy('type');
                $serviceModuleStatuses = [
                    'service' => $statuses->get('service', collect())->toArray(),
                    'invoice' => $statuses->get('invoice', collect())->toArray(),
                    'payment' => $statuses->get('payment', collect())->toArray(),
                    'order' => $statuses->get('order', collect())->toArray(),
                ];
            } catch (Throwable $e) {
                $serviceModuleStatuses = [];
            }
        }

        if ($tenantManager->hasTenant() && class_exists(TenantRoleBoundary::class)) {
            $roles = app(TenantRoleBoundary::class)->getAllowedRoles($tenantId)->sortBy('name')->values();
        } else {
            $rolesQuery = \App\Models\Role::availableForTenant($tenantId)->orderBy('name');
            if (!auth()->user() || !auth()->user()->hasRole('super-admin')) {
                $rolesQuery->where('name', '!=', 'super-admin');
            }
            $roles = $rolesQuery->get();
        }

        $preselectedModule = (string) $request->get('module', WorkflowModuleRegistry::GENERAL);
        if (! WorkflowModuleRegistry::exists($preselectedModule)) {
            $preselectedModule = WorkflowModuleRegistry::GENERAL;
        }

        $moduleOptions = WorkflowModuleRegistry::options([$preselectedModule]);

        return view('workflows::user.workflows.create', compact('triggerOptions', 'services', 'users', 'providers', 'tokens', 'cureStatuses', 'cureAssignableRoles', 'cureRoles', 'clientStatuses', 'serviceModuleStatuses', 'roles', 'moduleOptions', 'preselectedModule'))
            ->with($this->contractFilterOptions());
    }

    /**
     * Options for the ContractForge advanced trigger filters.
     *
     * Returns an empty set when the module is missing/disabled, so the workflow
     * form simply renders without the contract filter card.
     *
     * @return array{contractEntityTypes: array<string, string>, contractTemplates: array<int, string>}
     */
    protected function contractFilterOptions(): array
    {
        $entityTypes = [];
        $templates = [];

        if (class_exists(\Modules\ContractForge\Services\ContractModuleHelper::class)) {
            try {
                $entityTypes = \Modules\ContractForge\Services\ContractModuleHelper::getAvailableEntityTypes();
            } catch (Throwable $e) {
                $entityTypes = [];
            }
        }

        if (class_exists(\Modules\ContractForge\App\Models\ContractTemplate::class)
            && \Illuminate\Support\Facades\Schema::hasTable('contract_templates')) {
            try {
                $templates = \Modules\ContractForge\App\Models\ContractTemplate::query()
                    ->orderBy('name')
                    ->limit(500)
                    ->pluck('name', 'id')
                    ->all();
            } catch (Throwable $e) {
                $templates = [];
            }
        }

        return [
            'contractEntityTypes' => $entityTypes,
            'contractTemplates'   => $templates,
        ];
    }

    public function store(Request $request)
    {
        Gate::authorize('workflows.create');

        // اگر از dropdown انتخاب شده باشد، key را از همان بگیر
        if ($request->filled('key_preset') && $request->key_preset !== '__custom__') {
            $request->merge(['key' => $request->key_preset]);
        }

        $allowedModules = array_keys(WorkflowModuleRegistry::options());

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'key' => ['required', 'string', 'max:255', new \App\Rules\TenantUnique('workflows', 'key')],
            'description' => ['nullable', 'string'],
            'module' => ['nullable', 'string', \Illuminate\Validation\Rule::in($allowedModules)],
            'is_active' => ['boolean'],
            'triggers' => ['nullable', 'array'],
        ]);

        $module = $data['module'] ?? null;

        // "general" is the form's default value, not necessarily a deliberate
        // choice. Let the registry resolve the owning module from the workflow
        // key / trigger types / event keys so the workflow automatically shows
        // up in that module's automation settings. The resolved module must be
        // usable by the current tenant; otherwise it stays in the general bucket.
        if ($module === null || $module === '' || $module === WorkflowModuleRegistry::GENERAL) {
            $triggerTypes = [];
            $eventKeys = [];
            foreach (($data['triggers'] ?? []) as $triggerData) {
                if (! is_array($triggerData)) {
                    continue;
                }
                if (! empty($triggerData['type'])) {
                    $triggerTypes[] = (string) $triggerData['type'];
                }
                $eventKey = $triggerData['config']['event_key'] ?? null;
                if (is_array($eventKey)) {
                    foreach ($eventKey as $item) {
                        if (is_scalar($item)) {
                            $eventKeys[] = (string) $item;
                        }
                    }
                } elseif (is_scalar($eventKey)) {
                    $eventKeys[] = (string) $eventKey;
                }
            }

            $classified = WorkflowModuleRegistry::classify($data['key'], $triggerTypes, $eventKeys);

            $module = $classified !== WorkflowModuleRegistry::GENERAL
                && WorkflowModuleRegistry::isAvailable($classified)
                    ? $classified
                    : WorkflowModuleRegistry::GENERAL;
        }

        $workflow = Workflow::query()->create([
            'name' => $data['name'],
            'key' => $data['key'],
            'description' => $data['description'] ?? null,
            'module' => $module,
            'is_active' => (bool)($data['is_active'] ?? false),
            'created_by' => $request->user()?->id,
        ]);

        if (!empty($data['triggers'])) {
            $this->syncTriggers($workflow, $data['triggers']);
        }

        return redirect()->route('user.workflows.edit', $workflow)->with('success', 'گردش کار ایجاد شد.');
    }

    public function show(Workflow $workflow)
    {
        Gate::authorize('workflows.view');

        $workflow->load(['stages.actions', 'triggers']);

        return view('workflows::user.workflows.show', compact('workflow'));
    }

    public function edit(Workflow $workflow)
    {
        Gate::authorize('workflows.edit');

        $workflow->load(['stages.actions', 'triggers']);
        $triggerOptions = $this->getTriggerOptions();
        $usersQuery = User::query()->select(['id', 'name'])->orderBy('name');

        $services = collect();
        if (file_exists(base_path('Modules/Booking/Entities/BookingService.php')) && class_exists('Modules\\Booking\\Entities\\BookingService') && \Illuminate\Support\Facades\Schema::hasTable('booking_services')) {
            try {
                $services = \Modules\Booking\Entities\BookingService::query()->where('status', 'ACTIVE')->get();
            } catch (Throwable $e) {
                $services = collect();
            }
        }

        // Pass tokens to view
        $tokens = config('workflows.tokens', []);

        $cureStatuses = [];
        $cureAssignableRoles = [];
        if (file_exists(base_path('Modules/Booking/Entities/BookingSetting.php')) && class_exists('Modules\\Booking\\Entities\\BookingSetting') && \Illuminate\Support\Facades\Schema::hasTable('booking_settings')) {
            try {
                $setting = \Modules\Booking\Entities\BookingSetting::current();
                $cureStatuses = $setting?->cure_statuses ?? [];
                if (is_string($cureStatuses)) {
                    $cureStatuses = json_decode($cureStatuses, true) ?: [];
                }
                $cureAssignableRoles = $setting?->cure_assignable_roles ?? [];
                if (is_string($cureAssignableRoles)) {
                    $cureAssignableRoles = json_decode($cureAssignableRoles, true) ?: [];
                }
            } catch (Throwable $e) {
                $cureStatuses = [];
                $cureAssignableRoles = [];
            }
        }

        $tenantManager = app(TenantManager::class);
        $tenantId = $tenantManager->getTenantId();
        $cureRolesQuery = \App\Models\Role::availableForTenant($tenantId)
            ->whereIn('id', (array)$cureAssignableRoles)
            ->orderBy('name');

        if (!auth()->user() || !auth()->user()->hasRole('super-admin')) {
            $usersQuery->whereDoesntHave('roles', function ($q) {
                $q->where('name', 'super-admin');
            });
            $cureRolesQuery->where('name', '!=', 'super-admin');
        }

        $users = $usersQuery->get();
        $cureRoles = !empty($cureAssignableRoles) ? $cureRolesQuery->get() : collect();
        $providers = $this->getBookingProviders();

        $clientStatuses = (class_exists(\Modules\Clients\Entities\ClientStatus::class) && \Illuminate\Support\Facades\Schema::hasTable('client_statuses'))
            ? \Modules\Clients\Entities\ClientStatus::active()->get()
            : collect();

        $serviceModuleStatuses = [];
        if (class_exists(\Modules\Services\App\Http\Models\Status::class) && \Illuminate\Support\Facades\Schema::hasTable('services_statuses')) {
            try {
                $statuses = \Modules\Services\App\Http\Models\Status::all()->groupBy('type');
                $serviceModuleStatuses = [
                    'service' => $statuses->get('service', collect())->toArray(),
                    'invoice' => $statuses->get('invoice', collect())->toArray(),
                    'payment' => $statuses->get('payment', collect())->toArray(),
                    'order' => $statuses->get('order', collect())->toArray(),
                ];
            } catch (Throwable $e) {
                $serviceModuleStatuses = [];
            }
        }

        if ($tenantManager->hasTenant() && class_exists(TenantRoleBoundary::class)) {
            $roles = app(TenantRoleBoundary::class)->getAllowedRoles($tenantId)->sortBy('name')->values();
        } else {
            $rolesQuery = \App\Models\Role::availableForTenant($tenantId)->orderBy('name');
            if (!auth()->user() || !auth()->user()->hasRole('super-admin')) {
                $rolesQuery->where('name', '!=', 'super-admin');
            }
            $roles = $rolesQuery->get();
        }

        $moduleOptions = WorkflowModuleRegistry::options([$workflow->module]);

        return view('workflows::user.workflows.edit', compact('workflow', 'triggerOptions', 'users', 'services', 'providers', 'tokens', 'cureStatuses', 'cureAssignableRoles', 'cureRoles', 'clientStatuses', 'serviceModuleStatuses', 'roles', 'moduleOptions'))
            ->with($this->contractFilterOptions());
    }

    public function update(Request $request, Workflow $workflow)
    {
        Gate::authorize('workflows.edit');

        // اگر از dropdown انتخاب شده باشد، key را از همان بگیر
        if ($request->filled('key_preset') && $request->key_preset !== '__custom__') {
            $request->merge(['key' => $request->key_preset]);
        }

        $allowedModules = array_keys(WorkflowModuleRegistry::options([$workflow->module]));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'key' => ['required', 'string', 'max:255', new \App\Rules\TenantUnique('workflows', 'key', $workflow->id)],
            'description' => ['nullable', 'string'],
            'module' => ['nullable', 'string', \Illuminate\Validation\Rule::in($allowedModules)],
            'is_active' => ['boolean'],
            'triggers' => ['nullable', 'array'],
        ]);

        $workflow->update([
            'name' => $data['name'],
            'key' => $data['key'],
            'description' => $data['description'] ?? null,
            'module' => $data['module'] ?? $workflow->module ?? WorkflowModuleRegistry::GENERAL,
            'is_active' => (bool)($data['is_active'] ?? false),
        ]);

        if (isset($data['triggers'])) {
            $this->syncTriggers($workflow, $data['triggers']);
        }

        return back()->with('success', 'گردش کار به‌روزرسانی شد.');
    }

    protected function syncTriggers(Workflow $workflow, array $triggersData): void
    {
        // For now, we replace all triggers.
        // In a more complex UI, we might update existing ones.
        $workflow->triggers()->delete();

        foreach ($triggersData as $tData) {
            if (empty($tData['type'])) continue;

            $config = $tData['config'] ?? [];

            // Clean up config arrays to remove null/empty elements
            foreach ($config as $cKey => $cVal) {
                if (is_array($cVal)) {
                    $config[$cKey] = array_values(array_filter($cVal, function ($v) {
                        return $v !== null && $v !== '';
                    }));
                }
            }

            $workflow->triggers()->create([
                'type' => $tData['type'],
                'config' => $config,
            ]);
        }
    }

    public function destroy(Workflow $workflow)
    {
        Gate::authorize('workflows.delete');
        $workflow->delete();

        return redirect()->route('user.workflows.index')->with('success', 'گردش کار حذف شد.');
    }

    public function storeStage(Request $request, Workflow $workflow)
    {
        Gate::authorize('workflows.manage');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_initial' => ['boolean'],
            'is_final' => ['boolean'],
        ]);

        $stage = $workflow->stages()->create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_initial' => (bool)($data['is_initial'] ?? false),
            'is_final' => (bool)($data['is_final'] ?? false),
        ]);

        $this->enforceSingleInitialAndFinal($workflow, $stage);

        return back()->with('success', 'مرحله اضافه شد.');
    }

    public function updateStage(Request $request, Workflow $workflow, WorkflowStage $stage)
    {
        Gate::authorize('workflows.manage');

        if ($stage->workflow_id !== $workflow->id) {
            abort(404);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_initial' => ['boolean'],
            'is_final' => ['boolean'],
        ]);

        $stage->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_initial' => (bool)($data['is_initial'] ?? false),
            'is_final' => (bool)($data['is_final'] ?? false),
        ]);

        $this->enforceSingleInitialAndFinal($workflow, $stage);

        return back()->with('success', 'مرحله به‌روزرسانی شد.');
    }

    public function destroyStage(Workflow $workflow, WorkflowStage $stage)
    {
        Gate::authorize('workflows.manage');
        if ($stage->workflow_id !== $workflow->id) {
            abort(404);
        }

        $stage->delete();

        return back()->with('success', 'مرحله حذف شد.');
    }

    public function storeAction(Request $request, Workflow $workflow, WorkflowStage $stage)
    {
        Gate::authorize('workflows.manage');
        if ($stage->workflow_id !== $workflow->id) {
            abort(404);
        }

        $action = $stage->actions()->create($this->validatedActionPayload($request));

        return back()->with('success', 'اکشن اضافه شد.');
    }

    public function updateAction(Request $request, Workflow $workflow, WorkflowStage $stage, WorkflowAction $action)
    {
        Gate::authorize('workflows.manage');
        if ($stage->workflow_id !== $workflow->id || $action->stage_id !== $stage->id) {
            abort(404);
        }

        $action->update($this->validatedActionPayload($request));

        return back()->with('success', 'اکشن به‌روزرسانی شد.');
    }

    public function destroyAction(Workflow $workflow, WorkflowStage $stage, WorkflowAction $action)
    {
        Gate::authorize('workflows.manage');
        if ($stage->workflow_id !== $workflow->id || $action->stage_id !== $stage->id) {
            abort(404);
        }

        $action->delete();

        return back()->with('success', 'اکشن حذف شد.');
    }

    protected function enforceSingleInitialAndFinal(Workflow $workflow, WorkflowStage $stage): void
    {
        if ($stage->is_initial) {
            $workflow->stages()
                ->where('id', '<>', $stage->id)
                ->where('is_initial', true)
                ->update(['is_initial' => false]);
        }

        if ($stage->is_final) {
            $workflow->stages()
                ->where('id', '<>', $stage->id)
                ->where('is_final', true)
                ->update(['is_final' => false]);
        }
    }

    protected function validatedActionPayload(Request $request): array
    {
        $allowedActionTypes = array_values(array_unique(array_merge([
            WorkflowAction::TYPE_CREATE_TASK,
            WorkflowAction::TYPE_CREATE_FOLLOWUP,
            WorkflowAction::TYPE_SEND_NOTIFICATION,
            WorkflowAction::TYPE_SEND_SMS,
            WorkflowAction::TYPE_CHANGE_SERVICE_STATUS,
            WorkflowAction::TYPE_CREATE_INVOICE,
            WorkflowAction::TYPE_CHANGE_RESELLER_STATUS,
            WorkflowAction::TYPE_CREATE_RESELLER_INVOICE,
        ], \Modules\Workflows\Services\WorkflowActionRegistry::types())));

        $data = $request->validate([
            // Rule::in() instead of a comma-joined string: a registered action
            // type containing a comma can never widen the allowed set.
            'action_type' => ['required', 'string', \Illuminate\Validation\Rule::in($allowedActionTypes)],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'config' => ['nullable', 'array'],
        ]);

        $config = $data['config'] ?? [];

        $tenantManager = app(TenantManager::class);
        if (!auth()->user() || !auth()->user()->hasRole('super-admin') || $tenantManager->hasTenant()) {
            if ($data['action_type'] === WorkflowAction::TYPE_SEND_SMS) {
                $targetUserId = $config['target_user_id'] ?? null;
                if ($targetUserId) {
                    $u = User::find($targetUserId);
                    if (!$u || $u->hasRole('super-admin')) {
                        abort(403, 'کاربر انتخاب‌شده مجاز نیست یا متعلق به این مجموعه نمی‌باشد.');
                    }
                }
            } elseif (in_array($data['action_type'], [WorkflowAction::TYPE_CREATE_TASK, WorkflowAction::TYPE_CREATE_FOLLOWUP])) {
                $assigneeId = $config['assignee_id'] ?? null;
                if ($assigneeId) {
                    $u = User::find($assigneeId);
                    if (!$u || $u->hasRole('super-admin')) {
                        abort(403, 'کاربر انتخاب‌شده مجاز نیست یا متعلق به این مجموعه نمی‌باشد.');
                    }
                }
                $assigneeTarget = $config['assignee_target'] ?? '';
                if (str_starts_with($assigneeTarget, 'TREATMENT_PLAN_ROLE_')) {
                    $roleId = (int)str_replace('TREATMENT_PLAN_ROLE_', '', $assigneeTarget);
                    $allowedRole = $tenantManager->hasTenant() && class_exists(TenantRoleBoundary::class)
                        ? app(TenantRoleBoundary::class)->getAllowedRoles($tenantManager->getTenantId())->contains('id', $roleId)
                        : !Role::where('id', $roleId)->where('name', 'super-admin')->exists();
                    if (!$allowedRole) {
                        abort(403, 'شما مجاز به انتخاب این نقش نیستید.');
                    }
                }
            }
        }

        if ($data['action_type'] === WorkflowAction::TYPE_SEND_SMS) {
            $config = [
                'target' => $config['target'] ?? 'APPOINTMENT_CLIENT',
                'target_user_id' => $config['target_user_id'] ?? null,
                'phone' => $config['phone'] ?? null,
                'pattern_key' => $config['pattern_key'] ?? null,
                'message' => $config['message'] ?? null,
                'params' => array_values(array_filter($config['params'] ?? [], fn($v) => $v !== null && $v !== '')),
                'offset_minutes' => isset($config['offset_minutes']) ? (int)$config['offset_minutes'] : null,
            ];
        } elseif (in_array($data['action_type'], [WorkflowAction::TYPE_CREATE_TASK, WorkflowAction::TYPE_CREATE_FOLLOWUP])) {
            $config = [
                'title' => $config['title'] ?? null,
                'description' => $config['description'] ?? null,
                'assignee_target' => $config['assignee_target'] ?? 'CURRENT_USER',
                'assignee_id' => $config['assignee_id'] ?? null,
                'offset_days' => isset($config['offset_days']) ? (int)$config['offset_days'] : 0,
                'priority' => $config['priority'] ?? 'MEDIUM',
                'status' => $config['status'] ?? 'TODO',
            ];
        } elseif ($data['action_type'] === WorkflowAction::TYPE_CHANGE_SERVICE_STATUS) {
            $config = [
                'entity_type' => $config['entity_type'] ?? 'invoice', // invoice | order | payment
                'status_name' => $config['status_name'] ?? null,
                'status_type' => $config['status_type'] ?? null,
            ];
        } elseif ($data['action_type'] === WorkflowAction::TYPE_CHANGE_RESELLER_STATUS) {
            $config = [
                'entity_type' => $config['entity_type'] ?? 'order', // order | invoice
                'status' => $config['status'] ?? ($config['status_name'] ?? 'active'),
            ];
        } elseif ($data['action_type'] === WorkflowAction::TYPE_CREATE_INVOICE) {
            $config = [
                'due_date_offset' => isset($config['due_date_offset']) ? (int)$config['due_date_offset'] : 0,
            ];
        } elseif ($data['action_type'] === WorkflowAction::TYPE_CREATE_RESELLER_INVOICE) {
            $config = [
                'due_date_offset' => isset($config['due_date_offset']) ? (int)$config['due_date_offset'] : 7,
                'billing_cycle' => !empty($config['billing_cycle']) ? (string)$config['billing_cycle'] : null,
            ];
        } elseif ($data['action_type'] === WorkflowAction::TYPE_SEND_NOTIFICATION) {
            $config = [
                'notification_target' => $config['notification_target'] ?? 'CURRENT_USER',
                'notification_target_user_id' => $config['notification_target_user_id'] ?? null,
                'message' => $config['message'] ?? null,
            ];
        }

        return [
            'action_type' => $data['action_type'],
            'sort_order' => $data['sort_order'] ?? 0,
            'config' => $config,
        ];
    }

    public function designer(Workflow $workflow)
    {
        Gate::authorize('workflows.view');

        $workflow->load(['nodes', 'edges']);

        $tenantManager = app(TenantManager::class);
        $tenantId = $tenantManager->getTenantId();
        $rolesQuery = \App\Models\Role::availableForTenant($tenantId)->orderBy('name');
        $usersQuery = User::select('id', 'name', 'email')->orderBy('name');

        $subWorkflows = Workflow::where('id', '!=', $workflow->id)
            ->where('is_active', true)
            ->get();

        $cureStatuses = [];
        $cureAssignableRoles = [];
        if (file_exists(base_path('Modules/Booking/Entities/BookingSetting.php')) && class_exists('Modules\\Booking\\Entities\\BookingSetting') && \Illuminate\Support\Facades\Schema::hasTable('booking_settings')) {
            try {
                $setting = \Modules\Booking\Entities\BookingSetting::current();
                $cureStatuses = $setting?->cure_statuses ?? [];
                $cureAssignableRoles = $setting?->cure_assignable_roles ?? [];
                if (is_string($cureAssignableRoles)) {
                    $cureAssignableRoles = json_decode($cureAssignableRoles, true) ?? [];
                }
            } catch (Throwable $e) {
                $cureStatuses = [];
                $cureAssignableRoles = [];
            }
        }

        $cureRolesQuery = \App\Models\Role::availableForTenant($tenantId)
            ->whereIn('id', (array)$cureAssignableRoles)
            ->orderBy('name');

        if (!auth()->user() || !auth()->user()->hasRole('super-admin')) {
            $rolesQuery->where('name', '!=', 'super-admin');
            $usersQuery->whereDoesntHave('roles', function ($q) {
                $q->where('name', 'super-admin');
            });
            $cureRolesQuery->where('name', '!=', 'super-admin');
        }

        if ($tenantManager->hasTenant() && class_exists(TenantRoleBoundary::class)) {
            $roles = app(TenantRoleBoundary::class)->getAllowedRoles($tenantId)->sortBy('name')->values();
        } else {
            $roles = $rolesQuery->get();
        }
        $users = $usersQuery->get();
        $cureRoles = $cureRolesQuery->get();

        $clientStatuses = class_exists(\Modules\Clients\Entities\ClientStatus::class)
            ? \Modules\Clients\Entities\ClientStatus::active()->get()
            : collect();

        return view('workflows::user.workflows.designer', compact('workflow', 'roles', 'subWorkflows', 'users', 'cureStatuses', 'cureAssignableRoles', 'cureRoles', 'clientStatuses'));
    }

    public function saveGraph(Request $request, Workflow $workflow)
    {
        Gate::authorize('workflows.edit');

        $data = $request->validate([
            'nodes' => ['required', 'array'],
            'nodes.*.id' => ['required'],
            'nodes.*.name' => ['required', 'string'],
            'nodes.*.type' => ['required', 'string'],
            'nodes.*.config' => ['nullable', 'array'],
            'nodes.*.x' => ['nullable', 'numeric'],
            'nodes.*.y' => ['nullable', 'numeric'],
            'edges' => ['nullable', 'array'],
            'edges.*.source_id' => ['required'],
            'edges.*.target_id' => ['required'],
            'edges.*.condition' => ['nullable', 'string'],
        ]);

        $incomingNodes = $data['nodes'];

        $tenantManager = app(TenantManager::class);
        if (!auth()->user() || !auth()->user()->hasRole('super-admin') || $tenantManager->hasTenant()) {
            $superAdminRole = Role::where('name', 'super-admin')->first();
            $superAdminRoleId = $superAdminRole?->id;
            $allowedRoleIds = ($tenantManager->hasTenant() && class_exists(TenantRoleBoundary::class))
                ? app(TenantRoleBoundary::class)->getAllowedRoles($tenantManager->getTenantId())->pluck('id')->map(fn($v) => (int)$v)->all()
                : null;

            $isInvalidUser = function ($userId) {
                if (!$userId) return false;
                $u = User::find($userId);
                return !$u || $u->hasRole('super-admin');
            };

            $isInvalidRole = function ($roleIdOrName) use ($superAdminRoleId, $allowedRoleIds) {
                if (!$roleIdOrName) return false;
                if ($roleIdOrName === 'super-admin' || $roleIdOrName == $superAdminRoleId) {
                    return true;
                }
                if ($allowedRoleIds !== null && is_numeric($roleIdOrName) && !in_array((int)$roleIdOrName, $allowedRoleIds, true)) {
                    return true;
                }
                return false;
            };

            $isSuperAdminTarget = function ($target) use ($isInvalidRole) {
                if (is_string($target) && str_starts_with($target, 'TREATMENT_PLAN_ROLE_')) {
                    $roleId = (int)str_replace('TREATMENT_PLAN_ROLE_', '', $target);
                    return $isInvalidRole($roleId);
                }
                return false;
            };

            foreach ($incomingNodes as $nodeData) {
                $config = $nodeData['config'] ?? [];

                // Check direct fields
                if (isset($config['role_id']) && $isInvalidRole($config['role_id'])) {
                    return response()->json(['success' => false, 'message' => 'شما مجاز به انتخاب این نقش نیستید.'], 422);
                }
                if (isset($config['assignee_id']) && $isInvalidUser($config['assignee_id'])) {
                    return response()->json(['success' => false, 'message' => 'کاربر انتخاب‌شده مجاز نیست یا متعلق به این مجموعه نمی‌باشد.'], 422);
                }
                if (isset($config['target_user_id']) && $isInvalidUser($config['target_user_id'])) {
                    return response()->json(['success' => false, 'message' => 'کاربر انتخاب‌شده مجاز نیست یا متعلق به این مجموعه نمی‌باشد.'], 422);
                }
                if (isset($config['followup_assignee_id']) && $isInvalidUser($config['followup_assignee_id'])) {
                    return response()->json(['success' => false, 'message' => 'کاربر انتخاب‌شده مجاز نیست یا متعلق به این مجموعه نمی‌باشد.'], 422);
                }
                if (isset($config['sms_target_user_id']) && $isInvalidUser($config['sms_target_user_id'])) {
                    return response()->json(['success' => false, 'message' => 'کاربر انتخاب‌شده مجاز نیست یا متعلق به این مجموعه نمی‌باشد.'], 422);
                }
                if (isset($config['assignee_target']) && $isSuperAdminTarget($config['assignee_target'])) {
                    return response()->json(['success' => false, 'message' => 'شما مجاز به انتخاب این نقش نیستید.'], 422);
                }
                if (isset($config['followup_assignee_target']) && $isSuperAdminTarget($config['followup_assignee_target'])) {
                    return response()->json(['success' => false, 'message' => 'شما مجاز به انتخاب این نقش نیستید.'], 422);
                }

                // Check tasks array
                if (isset($config['tasks']) && is_array($config['tasks'])) {
                    foreach ($config['tasks'] as $t) {
                        if (isset($t['assignee_id']) && $isInvalidUser($t['assignee_id'])) {
                            return response()->json(['success' => false, 'message' => 'کاربر انتخاب‌شده مجاز نیست یا متعلق به این مجموعه نمی‌باشد.'], 422);
                        }
                        if (isset($t['role_id']) && $isInvalidRole($t['role_id'])) {
                            return response()->json(['success' => false, 'message' => 'شما مجاز به انتخاب این نقش نیستید.'], 422);
                        }
                        if (isset($t['assignee_target']) && $isSuperAdminTarget($t['assignee_target'])) {
                            return response()->json(['success' => false, 'message' => 'شما مجاز به انتخاب این نقش نیستید.'], 422);
                        }
                    }
                }
            }
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($workflow, $incomingNodes, $data) {
            $existingNodes = $workflow->nodes()->get();

            $incomingIds = [];
            foreach ($incomingNodes as $nodeData) {
                if (is_numeric($nodeData['id'])) {
                    $incomingIds[] = (int)$nodeData['id'];
                }
            }

            $nodesToDelete = $existingNodes->filter(function ($node) use ($incomingIds) {
                return !in_array($node->id, $incomingIds);
            });

            if ($nodesToDelete->isNotEmpty()) {
                $nodeIdsToDelete = $nodesToDelete->pluck('id')->toArray();

                $activeInstancesCount = WorkflowInstance::query()
                    ->where('workflow_id', $workflow->id)
                    ->where('status', WorkflowInstance::STATUS_ACTIVE)
                    ->whereIn('current_node_id', $nodeIdsToDelete)
                    ->count();

                if ($activeInstancesCount > 0) {
                    return response()->json([
                        'success' => false,
                        'message' => 'برخی از گره‌ها به فرآیندهای فعال متصل هستند و حذف آنها باعث اختلال در روند درمان بیماران می‌شود.'
                    ], 422);
                }
            }

            $workflow->edges()->delete();

            if ($nodesToDelete->isNotEmpty()) {
                $workflow->nodes()->whereIn('id', $nodesToDelete->pluck('id'))->delete();
            }

            $idMap = [];

            foreach ($incomingNodes as $nodeData) {
                $config = $nodeData['config'] ?? [];
                $config['x'] = $nodeData['x'] ?? 0;
                $config['y'] = $nodeData['y'] ?? 0;

                if (is_numeric($nodeData['id']) && $existingNodes->contains('id', $nodeData['id'])) {
                    $node = $workflow->nodes()->find($nodeData['id']);
                    $node->update([
                        'name' => $nodeData['name'],
                        'type' => $nodeData['type'],
                        'config' => $config,
                    ]);
                    $idMap[$nodeData['id']] = $node->id;
                } else {
                    $node = $workflow->nodes()->create([
                        'name' => $nodeData['name'],
                        'type' => $nodeData['type'],
                        'config' => $config,
                    ]);
                    $idMap[$nodeData['id']] = $node->id;
                }
            }

            if (!empty($data['edges'])) {
                foreach ($data['edges'] as $edgeData) {
                    $sourceDbId = $idMap[$edgeData['source_id']] ?? null;
                    $targetDbId = $idMap[$edgeData['target_id']] ?? null;

                    if ($sourceDbId && $targetDbId) {
                        $workflow->edges()->create([
                            'source_node_id' => $sourceDbId,
                            'target_node_id' => $targetDbId,
                            'condition' => $edgeData['condition'] ?? null,
                        ]);
                    }
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'طرح گرافیکی گردش‌کار با موفقیت ذخیره شد.'
            ]);
        });
    }

    public function advanceInstance(Request $request, WorkflowInstance $instance, WorkflowEngine $engine)
    {
        Gate::authorize('workflows.edit');
        if ($instance->status !== WorkflowInstance::STATUS_ACTIVE) {
            return response()->json(['success' => false, 'message' => 'فرآیند غیرفعال است.'], 422);
        }

        $context = $engine->buildContextData($instance, $request->all());
        $engine->advance($instance, $context);

        return response()->json([
            'success' => true,
            'message' => 'فرآیند با موفقیت به گام بعدی هدایت شد.'
        ]);
    }

    public function goBackInstance(Request $request, WorkflowInstance $instance, WorkflowEngine $engine)
    {
        Gate::authorize('workflows.edit');
        if ($instance->status !== WorkflowInstance::STATUS_ACTIVE) {
            return response()->json(['success' => false, 'message' => 'فرآیند غیرفعال است.'], 422);
        }

        $engine->goBack($instance);

        return response()->json([
            'success' => true,
            'message' => 'فرآیند یک مرحله به عقب بازگشت.'
        ]);
    }

    public function cancelInstance(WorkflowInstance $instance)
    {
        Gate::authorize('workflows.edit');
        $instance->update([
            'status' => WorkflowInstance::STATUS_CANCELED,
            'completed_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'فرآیند لغو شد.'
        ]);
    }

    public function restartInstance(WorkflowInstance $instance, WorkflowEngine $engine)
    {
        Gate::authorize('workflows.edit');

        // Cancel the current active one
        $instance->update([
            'status' => WorkflowInstance::STATUS_CANCELED,
            'completed_at' => now(),
        ]);

        // Start a new one
        $new = $engine->startNodeWorkflow(
            $instance->workflow,
            $instance->related_type,
            $instance->related_id
        );

        return response()->json([
            'success' => true,
            'message' => 'فرآیند مجدداً راه‌اندازی شد.',
            'instance' => $new
        ]);
    }

    public function getInstances(Request $request)
    {
        Gate::authorize('workflows.view');

        $request->validate([
            'related_type' => 'required|string',
            'related_id' => 'required|integer',
        ]);

        $instances = WorkflowInstance::where('related_type', $request->related_type)
            ->where('related_id', $request->related_id)
            ->whereHas('workflow', function ($wQuery) {
                $wQuery->whereHas('nodes')
                    ->where('key', 'not like', 'system_%')
                    ->where('key', 'not like', 'auto_%');
            })
            ->with([
                'workflow.nodes',
                'workflow.edges',
                'currentNode',
                'logs.user'
            ])
            ->get();

        // Map current node information and return JSON
        $instancesMapped = $instances->map(function ($inst) {
            $currentNode = $inst->currentNode;

            // Fetch active tasks for this instance
            $tasks = Task::where('meta->workflow_instance_id', $inst->id)
                ->with('assignee')
                ->get();

            return [
                'id' => $inst->id,
                'workflow_id' => $inst->workflow_id,
                'workflow_name' => $inst->workflow?->name,
                'status' => $inst->status,
                'current_node_id' => $inst->current_node_id,
                'current_node_name' => $currentNode?->name,
                'current_node_type' => $currentNode?->type,
                'current_node_expression' => $currentNode?->config['condition_expression'] ?? null,
                'currentNode' => $currentNode,
                'nodes' => $inst->workflow?->nodes ?? collect(),
                'edges' => $inst->workflow?->edges ?? collect(),
                'tasks' => $tasks->map(function ($task) {
                    return [
                        'id' => $task->id,
                        'title' => $task->title,
                        'status' => $task->status,
                        'assignee_name' => $task->assignee?->name ?? 'نامشخص',
                        'auto_advance' => $task->meta['auto_advance'] ?? true,
                        'workflow_node_id' => $task->meta['workflow_node_id'] ?? null,
                    ];
                }),
                'logs' => $inst->logs->sortByDesc('id')->values()->map(function ($log) {
                    return [
                        'id' => $log->id,
                        'from_node_id' => $log->from_node_id,
                        'to_node_id' => $log->to_node_id,
                        'transition_type' => $log->transition_type,
                        'run_at' => $log->run_at ? $log->run_at->toIso8601String() : null,
                        'user_name' => $log->user?->name ?? 'سیستم',
                    ];
                })
            ];
        });

        return response()->json([
            'success' => true,
            'instances' => $instancesMapped
        ]);
    }

    public function toggleTask(Request $request, Task $task)
    {
        Gate::authorize('workflows.edit');

        $newStatus = $task->status === Task::STATUS_DONE
            ? Task::STATUS_TODO
            : Task::STATUS_DONE;

        $task->update([
            'status' => $newStatus,
            'completed_at' => $newStatus === Task::STATUS_DONE ? now() : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'وضعیت وظیفه با موفقیت تغییر کرد.',
            'task_status' => $newStatus
        ]);
    }

    public function startInstance(Request $request, WorkflowEngine $engine)
    {
        Gate::authorize('workflows.edit');

        $request->validate([
            'workflow_id' => 'required|exists:workflows,id',
            'related_type' => 'required|string',
            'related_id' => 'required|integer',
        ]);

        $workflow = Workflow::where('id', $request->workflow_id)
            ->where('is_active', true)
            ->whereHas('nodes')
            ->where('key', 'not like', 'system_%')
            ->where('key', 'not like', 'auto_%')
            ->firstOrFail();

        $instance = $engine->startNodeWorkflow($workflow, $request->related_type, $request->related_id);

        return response()->json([
            'success' => true,
            'message' => 'گردش‌کار با موفقیت آغاز شد.',
            'instance' => $instance
        ]);
    }

    public function kanban(Request $request)
    {
        Gate::authorize('workflows.view');

        // Load all active workflows that have nodes
        $workflows = Workflow::where('is_active', true)
            ->whereHas('nodes')
            ->orderBy('name')
            ->get();

        $selectedWorkflowId = $request->get('workflow_id');
        $selectedWorkflow = null;
        $columns = [];
        $instances = [];

        if ($selectedWorkflowId) {
            $selectedWorkflow = Workflow::with(['nodes' => function ($q) {
                $q->whereIn('type', ['ACTION', 'CONDITION', 'SUB_WORKFLOW'])->orderBy('id');
            }])->findOrFail($selectedWorkflowId);

            $columns = $selectedWorkflow->nodes;

            // Fetch active instances of this workflow
            $instances = WorkflowInstance::where('workflow_id', $selectedWorkflowId)
                ->where('status', WorkflowInstance::STATUS_ACTIVE)
                ->with(['currentNode'])
                ->get();

            // For each instance, load the related subject (e.g. Client)
            foreach ($instances as $inst) {
                if ($inst->related_type === 'CLIENT') {
                    $inst->subject = Client::find($inst->related_id);
                } elseif ($inst->related_type === 'APPOINTMENT') {
                    if (file_exists(base_path('Modules/Booking/Entities/Appointment.php')) && class_exists('Modules\\Booking\\Entities\\Appointment')) {
                        $inst->subject = Appointment::with('client')->find($inst->related_id);
                    }
                } elseif ($inst->related_type === 'TREATMENT_PLAN') {
                    if (file_exists(base_path('Modules/Booking/App/Models/TreatmentPlan.php')) && class_exists('Modules\\Booking\\App\\Models\\TreatmentPlan')) {
                        $inst->subject = TreatmentPlan::with('client')->find($inst->related_id);
                    }
                }
            }
        } else {
            // Select the first one by default if available
            if ($workflows->isNotEmpty()) {
                return redirect()->route('user.workflows.kanban', ['workflow_id' => $workflows->first()->id]);
            }
        }

        return view('workflows::user.workflows.kanban', compact('workflows', 'selectedWorkflow', 'columns', 'instances', 'selectedWorkflowId'));
    }

    public function getCanvasData(Request $request)
    {
        Gate::authorize('workflows.view');

        $user = auth()->user();

        // Helper filter for graphical canvas workflows that are not automatic system processes
        $canvasWorkflowFilter = function ($wQuery) {
            $wQuery->whereHas('nodes')
                ->where('key', 'not like', 'system_%')
                ->where('key', 'not like', 'auto_%');
        };

        // Determine if user is Admin or Super Admin
        $isAdmin = $user && ($user->hasRole('super-admin') || $user->hasRole('admin') || $user->can('workflows.manage_all'));

        // Client search filter (if search term 'q' is provided)
        $search = $request->get('q');
        $matchingClientIds = null;
        if ($search) {
            $matchingClientIds = Client::query()
                ->where(function ($qq) use ($search) {
                    $qq->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('national_code', 'like', "%{$search}%")
                        ->orWhere('case_number', 'like', "%{$search}%");
                })
                ->pluck('id');
        }

        // Visible clients subquery for standard visibility
        $userVisibleClientIds = null;
        $userTaskInstanceIds = [];
        if (!$isAdmin && $user) {
            $userVisibleClientIds = Client::visibleForUser($user)->pluck('id');
            $userTaskInstanceIds = Task::where(function ($tq) use ($user) {
                $tq->where('assignee_id', $user->id)->orWhere('creator_id', $user->id);
            })
                ->get()
                ->pluck('meta.workflow_instance_id')
                ->filter()
                ->unique()
                ->toArray();
        }

        // Base query builder closure
        $buildQuery = function ($statusFilter = null) use ($request, $user, $isAdmin, $canvasWorkflowFilter, $matchingClientIds, $userVisibleClientIds, $userTaskInstanceIds) {
            $query = WorkflowInstance::query()
                ->whereHas('workflow', $canvasWorkflowFilter);

            // Status filter
            $status = $statusFilter ?? ($request->filled('status') ? $request->status : 'ACTIVE');
            if ($status && $status !== 'ALL') {
                $query->where('status', $status);
            }

            // Workflow ID filter
            if ($request->filled('workflow_id')) {
                $query->where('workflow_id', $request->workflow_id);
            }

            // Helper for matching workflow instance related clients
            $applyClientRelationFilter = function ($q, $clientIds) {
                $q->where(function ($qInner) use ($clientIds) {
                    $qInner->where(function ($q1) use ($clientIds) {
                        $q1->where('related_type', 'CLIENT')
                            ->whereIn('related_id', $clientIds);
                    })
                        ->orWhere(function ($q2) use ($clientIds) {
                            $q2->where('related_type', 'APPOINTMENT')
                                ->whereIn('related_id', function ($sub) use ($clientIds) {
                                    $sub->select('id')
                                        ->from('appointments')
                                        ->whereIn('client_id', $clientIds);
                                });
                        })
                        ->orWhere(function ($q3) use ($clientIds) {
                            $q3->where('related_type', 'TREATMENT_PLAN')
                                ->whereIn('related_id', function ($sub) use ($clientIds) {
                                    $sub->select('id')
                                        ->from('treatment_plans')
                                        ->whereIn('client_id', $clientIds);
                                });
                        });
                });
            };

            // User scope for non-admins
            if (!$isAdmin && $user) {
                $query->where(function ($q) use ($user, $userVisibleClientIds, $userTaskInstanceIds, $applyClientRelationFilter) {
                    $q->where('created_by', $user->id)
                        ->orWhereHas('logs', function ($lq) use ($user) {
                            $lq->where('user_id', $user->id);
                        });

                    if (!empty($userTaskInstanceIds)) {
                        $q->orWhereIn('id', $userTaskInstanceIds);
                    }

                    if ($userVisibleClientIds && $userVisibleClientIds->isNotEmpty()) {
                        $q->orWhere(function ($subQ) use ($userVisibleClientIds, $applyClientRelationFilter) {
                            $applyClientRelationFilter($subQ, $userVisibleClientIds);
                        });
                    }
                });
            }

            // Search query filter ('q')
            if ($matchingClientIds !== null) {
                $applyClientRelationFilter($query, $matchingClientIds);
            }

            return $query;
        };

        $query = $buildQuery();
        $query->with([
            'workflow.nodes',
            'workflow.edges',
            'currentNode',
            'logs.user'
        ]);

        $instances = $query->orderBy('updated_at', 'desc')->paginate(10);

        // 3. Batch load clients and tasks to avoid N+1 queries
        $instancesGrouped = $instances->getCollection()->groupBy('related_type');

        $clients = collect();
        $appointments = collect();
        $treatmentPlans = collect();

        if (isset($instancesGrouped['CLIENT'])) {
            $clients = Client::whereIn('id', $instancesGrouped['CLIENT']->pluck('related_id'))->get()->keyBy('id');
        }
        if (isset($instancesGrouped['APPOINTMENT']) && file_exists(base_path('Modules/Booking/Entities/Appointment.php')) && class_exists('Modules\\Booking\\Entities\\Appointment')) {
            $appointments = Appointment::with('client')->whereIn('id', $instancesGrouped['APPOINTMENT']->pluck('related_id'))->get()->keyBy('id');
        }
        if (isset($instancesGrouped['TREATMENT_PLAN']) && file_exists(base_path('Modules/Booking/App/Models/TreatmentPlan.php')) && class_exists('Modules\\Booking\\App\\Models\\TreatmentPlan')) {
            $treatmentPlans = TreatmentPlan::with('client')->whereIn('id', $instancesGrouped['TREATMENT_PLAN']->pluck('related_id'))->get()->keyBy('id');
        }

        $instanceIds = $instances->pluck('id');
        $allTasks = Task::whereIn('meta->workflow_instance_id', $instanceIds)
            ->with('assignee')
            ->get()
            ->groupBy(function ($task) {
                return $task->meta['workflow_instance_id'] ?? null;
            });

        // 4. Map instances to rich JSON representation
        $instancesMapped = $instances->getCollection()->map(function ($inst) use ($clients, $appointments, $treatmentPlans, $allTasks) {
            $currentNode = $inst->currentNode;

            // Get client
            $client = null;
            if ($inst->related_type === 'CLIENT') {
                $client = $clients->get($inst->related_id);
            } elseif ($inst->related_type === 'APPOINTMENT') {
                $appt = $appointments->get($inst->related_id);
                $client = $appt?->client;
            } elseif ($inst->related_type === 'TREATMENT_PLAN') {
                $plan = $treatmentPlans->get($inst->related_id);
                $client = $plan?->client;
            }

            $tasks = $allTasks->get($inst->id) ?: collect();

            return [
                'id' => $inst->id,
                'related_type' => $inst->related_type,
                'related_id' => $inst->related_id,
                'workflow_id' => $inst->workflow_id,
                'workflow_name' => $inst->workflow?->name,
                'status' => $inst->status,
                'current_node_id' => $inst->current_node_id,
                'current_node_name' => $currentNode?->name,
                'current_node_type' => $currentNode?->type,
                'current_node_expression' => $currentNode?->config['condition_expression'] ?? null,
                'currentNode' => $currentNode,
                'nodes' => $inst->workflow?->nodes ?? collect(),
                'edges' => $inst->workflow?->edges ?? collect(),
                'tasks' => $tasks->map(function ($task) {
                    return [
                        'id' => $task->id,
                        'title' => $task->title,
                        'status' => $task->status,
                        'assignee_name' => $task->assignee?->name ?? 'نامشخص',
                        'auto_advance' => $task->meta['auto_advance'] ?? true,
                        'workflow_node_id' => $task->meta['workflow_node_id'] ?? null,
                    ];
                }),
                'logs' => $inst->logs->sortByDesc('id')->values()->map(function ($log) {
                    return [
                        'id' => $log->id,
                        'from_node_id' => $log->from_node_id,
                        'to_node_id' => $log->to_node_id,
                        'transition_type' => $log->transition_type,
                        'run_at' => $log->run_at ? $log->run_at->toIso8601String() : null,
                        'user_name' => $log->user?->name ?? 'سیستم',
                    ];
                }),
                'client' => $client ? [
                    'id' => $client->id,
                    'full_name' => $client->full_name,
                    'phone' => $client->phone,
                    'national_code' => $client->national_code,
                    'case_number' => $client->case_number,
                ] : null,
            ];
        });

        // Get total stats for the active filters
        $stats = [
            'active' => $buildQuery('ACTIVE')->count(),
            'completed' => $buildQuery('COMPLETED')->count(),
            'canceled' => $buildQuery('CANCELED')->count(),
        ];

        // Available workflows for dropdown
        $workflows = \Modules\Workflows\Entities\Workflow::where('is_active', true)
            ->whereHas('nodes')
            ->where('key', 'not like', 'system_%')
            ->where('key', 'not like', 'auto_%')
            ->select(['id', 'name'])
            ->get();

        return response()->json([
            'success' => true,
            'instances' => $instancesMapped,
            'stats' => $stats,
            'workflows' => $workflows,
            'pagination' => [
                'total' => $instances->total(),
                'per_page' => $instances->perPage(),
                'current_page' => $instances->currentPage(),
                'last_page' => $instances->lastPage(),
            ],
        ]);
    }

    /**
     * Get providers based on Booking system settings (allowed_roles) and super-admin visibility.
     */
    protected function getBookingProviders(): \Illuminate\Support\Collection
    {
        if (file_exists(base_path('Modules/Booking/Entities/BookingSetting.php')) && class_exists('Modules\\Booking\\Entities\\BookingSetting') && \Illuminate\Support\Facades\Schema::hasTable('booking_settings')) {
            try {
                $setting = \Modules\Booking\Entities\BookingSetting::current();
                $rolesInput = $setting?->allowed_roles ?? [];
                if (is_string($rolesInput)) {
                    $decoded = json_decode($rolesInput, true);
                    $rolesInput = is_array($decoded) ? $decoded : preg_split('/\s*,\s*/', trim($rolesInput), -1, PREG_SPLIT_NO_EMPTY);
                }
                $roleIds = [];
                $roleNames = [];
                if (is_array($rolesInput)) {
                    foreach ($rolesInput as $v) {
                        if (is_numeric($v) && (int)$v > 0) {
                            $roleIds[] = (int)$v;
                        } elseif (is_string($v) && trim($v) !== '') {
                            $roleNames[] = trim($v);
                        }
                    }
                }

                $providersQuery = User::query()->select(['id', 'name'])->orderBy('name');

                if (!empty($roleIds) || !empty($roleNames)) {
                    $providersQuery->whereHas('roles', function ($q) use ($roleIds, $roleNames) {
                        $q->where(function ($subQ) use ($roleIds, $roleNames) {
                            if (!empty($roleIds)) {
                                $subQ->whereIn('id', $roleIds);
                            }
                            if (!empty($roleNames)) {
                                $subQ->orWhereIn('name', $roleNames);
                            }
                        });
                    });
                } else {
                    $tenantManager = app(TenantManager::class);
                    $hasSpTenantCol = \Illuminate\Support\Facades\Schema::hasColumn('booking_service_providers', 'tenant_id');
                    $providersQuery->whereIn('id', function ($q) use ($tenantManager, $hasSpTenantCol) {
                        $q->select('provider_user_id')->from('booking_service_providers');
                        if ($hasSpTenantCol) {
                            if ($tenantManager->hasTenant()) {
                                $q->where('tenant_id', $tenantManager->getTenantId());
                            } else {
                                $q->whereNull('tenant_id');
                            }
                        }
                    });
                }

                if (!auth()->user() || !auth()->user()->hasRole('super-admin')) {
                    $providersQuery->whereDoesntHave('roles', function ($q) {
                        $q->where('name', 'super-admin');
                    });
                }

                return $providersQuery->get();
            } catch (Throwable $e) {
                return collect();
            }
        }

        return collect();
    }
}

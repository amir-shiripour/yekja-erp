<?php

namespace Modules\Clients\App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\User;
use App\Rules\TenantUnique;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Accounting\App\Models\Document;
use Modules\Accounting\App\Models\SourceDocument;
use Modules\Accounting\App\Models\Transaction;
use Modules\Accounting\Entities\Cheque;
use Modules\Booking\Entities\Appointment;
use Modules\Booking\Entities\BookingSetting;
use Modules\Booking\Entities\BookingWaitlist;
use Modules\Clients\Entities\Client;
use Modules\Clients\Entities\ClientForm;
use Modules\Clients\Entities\ClientSetting;
use Modules\Clients\Entities\ClientStatus;
use Modules\Clients\App\Http\Requests\StoreClientRequest;
use Modules\Clients\App\Http\Requests\UpdateClientRequest;
use Modules\Services\App\Http\Models\Invoice;
use Modules\Services\App\Http\Models\Order;
use Modules\Services\App\Http\Models\Payment;
use Modules\Services\App\Http\Models\Status;
use Modules\Settings\Entities\Setting;
use Modules\Wallet\App\Models\Wallet;
use Modules\Wallet\App\Services\WalletService;
use Modules\Workflows\Entities\Workflow;

class ClientController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:clients.view')->only(['index', 'show']);
        $this->middleware('permission:clients.create')->only(['create', 'store']);
        $this->middleware('permission:clients.edit')->only(['edit', 'update']);
        $this->middleware('permission:clients.delete')->only(['destroy', 'restore', 'forceDelete']);
    }


    public function index(Request $request)
    {
        session(['clients_index_url' => $request->fullUrl()]);

        $user = auth()->user();
        $isTrash = $request->has('trashed') && $request->trashed == '1';

        $query = Client::visibleForUser($user)
            ->with(['creator', 'status', 'calls.user']);

        if ($isTrash) {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $searchTerm = $request->input('search');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('full_name', 'like', "%{$searchTerm}%")
                    ->orWhere('username', 'like', "%{$searchTerm}%")
                    ->orWhere('email', 'like', "%{$searchTerm}%")
                    ->orWhere('phone', 'like', "%{$searchTerm}%")
                    ->orWhere('case_number', 'like', "%{$searchTerm}%")
                    ->orWhere('national_code', 'like', "%{$searchTerm}%");
            });
        }

        if ($request->filled('created_by')) {
            $query->where('created_by', $request->input('created_by'));
        }

        if ($request->filled('status_id')) {
            $query->where('status_id', $request->input('status_id'));
        }

        $sort = $request->input('sort', 'newest');
        switch ($sort) {
            case 'oldest':
                $query->orderBy('id', 'asc');
                break;
            case 'name_asc':
                $query->orderBy('full_name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('full_name', 'desc');
                break;
            case 'newest':
            default:
                $query->orderBy('id', 'desc');
                break;
        }

        $clients = $query->paginate(12)
            ->appends($request->query());

        $users = User::all();
        $statuses = ClientStatus::all();
        $isBookingQueueEnabled = $this->isBookingQueueEnabled();

        return view('clients::user.clients.index', compact('clients', 'users', 'statuses', 'isBookingQueueEnabled'));
    }

    public function create()
    {
        return view('clients::user.clients.create');
    }


    public function store(StoreClientRequest $request)
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => ['nullable', 'email', new TenantUnique('clients', 'email')],
            'phone' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $data['created_by'] = auth()->id();

        Client::create($data);

        return redirect()
            ->to(session('clients_index_url', route('user.clients.index')))
            ->with('success', 'Client created.');
    }


    protected function ensureVisible(Client $client): void
    {
        $user = auth()->user();

        if (!$client->isVisibleFor($user)) {
            abort(403, 'شما به این پرونده دسترسی ندارید.');
        }
    }

    public function show(Client $client)
    {
        $this->ensureVisible($client);

        $relations = ['creator', 'status'];

        $clientCallsModule = Module::where('slug', 'clientcalls')->first();
        if ($clientCallsModule && $clientCallsModule->installed && $clientCallsModule->active && \Schema::hasTable('client_calls')) {
            $relations[] = 'calls.user';
        }

        $followUpsModule = Module::where('slug', 'followups')->first();
        if ($followUpsModule && $followUpsModule->installed && $followUpsModule->active && \Schema::hasTable('tasks')) {
            $relations[] = 'followUps.assignee';
        }

        $client->load($relations);
        $keyFromSettings = ClientSetting::getValue('default_form_key');
        $activeForm = ClientForm::active($keyFromSettings);

        $clientOrders = collect([]);
        $clientOrderStats = ['count' => 0, 'active' => 0, 'total' => 0, 'renewal_total' => 0];
        $orderStatuses = collect([]);
        $clientInvoices = collect([]);
        $clientInvoiceStats = ['count' => 0, 'total' => 0, 'paid' => 0, 'due' => 0];

        $perPage = max(5, min(100, (int) request('per_page', 10)));

        if (class_exists(Order::class)) {
            try {
                if (class_exists(Status::class)) {
                    $orderStatuses = Status::where('type', 'order')->orderBy('sort_order')->get();
                }

                $ordersBaseQuery = Order::where('customer_id', $client->id);
                $activeStatusIds = Status::where('type', 'order')
                    ->where('name', 'LIKE', '%فعال%')
                    ->where('name', 'NOT LIKE', '%غیر%')
                    ->pluck('id');

                $clientOrderStats = [
                    'count' => (clone $ordersBaseQuery)->count(),
                    'active' => (clone $ordersBaseQuery)->whereIn('status_id', $activeStatusIds)->count(),
                    'total' => (int)(clone $ordersBaseQuery)->sum('total_amount'),
                    'renewal_total' => (int)(clone $ordersBaseQuery)->where('renewal_price', '>', 0)->sum('renewal_price'),
                ];

                $orderRelations = ['customer', 'status', 'service.category', 'invoice.payments'];
                if (Order::isDirectAdminActive()) {
                    $orderRelations[] = 'hostingAccount';
                }
                if (Order::isDomainManagerActive()) {
                    $orderRelations[] = 'domainRecord';
                }

                $clientOrders = (clone $ordersBaseQuery)
                    ->with($orderRelations)
                    ->orderByDesc('invoice_id')
                    ->orderBy('id', 'asc')
                    ->paginate($perPage, ['*'], 'orders_page')
                    ->withQueryString()
                    ->fragment('orders');
            } catch (Exception $e) {
                $clientOrders = collect([]);
                $clientOrderStats = ['count' => 0, 'active' => 0, 'total' => 0, 'renewal_total' => 0];
            }
        }

        if (class_exists(Invoice::class)) {
            try {
                $invoiceBaseQuery = Invoice::where('customer_id', $client->id)
                    ->whereNotNull('invoice_number');

                $mergedStatusIds = Status::where('name', 'LIKE', '%ادغام%')->pluck('id');
                $statsQuery = (clone $invoiceBaseQuery);
                if ($mergedStatusIds->isNotEmpty()) {
                    $statsQuery->whereNotIn('status_id', $mergedStatusIds);
                }
                $statsInvoices = $statsQuery->with('status')->get(['id', 'total', 'paid_amount', 'status_id']);

                $clientInvoiceStats = [
                    'count' => (clone $invoiceBaseQuery)->count(),
                    'total' => (int)$statsInvoices->sum('total'),
                    'paid' => (int)$statsInvoices->reject(fn($inv) => $inv->isCanceled())->sum('paid_amount'),
                    'due' => (int)$statsInvoices->sum(fn($inv) => $inv->remainingAmount()),
                ];

                $clientInvoices = (clone $invoiceBaseQuery)
                    ->with(['customer', 'status', 'service', 'payments'])
                    ->latest()
                    ->paginate($perPage, ['*'], 'invoices_page')
                    ->withQueryString()
                    ->fragment('invoices');
            } catch (Exception $e) {
                $clientInvoices = collect([]);
                $clientInvoiceStats = ['count' => 0, 'total' => 0, 'paid' => 0, 'due' => 0];
            }
        }

        // ── Workflows & Booking Module check ──────────────────────────────
        $bookingModule = Module::where('slug', 'booking')->first();
        $workflowsModule = Module::where('slug', 'workflows')->first();

        $isBookingActive = $bookingModule && $bookingModule->installed && $bookingModule->active;
        $isWorkflowsActive = $workflowsModule && $workflowsModule->installed && $workflowsModule->active;

        $availableWorkflows = collect([]);
        if ($isWorkflowsActive && class_exists(Workflow::class) && \Schema::hasTable('workflows')) {
            try {
                $availableWorkflows = Workflow::where('is_active', true)
                    ->whereHas('nodes')
                    ->where('key', 'not like', 'system_%')
                    ->where('key', 'not like', 'auto_%')
                    ->orderBy('name')
                    ->get();
            } catch (Exception $e) {
                $availableWorkflows = collect([]);
            }
        }

        // ── Accounting Module check ───────────────────────────────────
        $accountingModule = Module::where('slug', 'accounting')->first();
        $isAccountingActive = $accountingModule && $accountingModule->installed && $accountingModule->active;
        $accountingDocuments = collect([]);
        $clientAccountingStats = [
            'documents_count' => 0,
            'transactions_count' => 0,
            'total_turnover' => 0,
            'system_docs_count' => 0,
            'manual_docs_count' => 0,
        ];

        if ($isAccountingActive && class_exists(Document::class)) {
            try {
                $docIds = collect();

                // 1. Documents where documentable is Accounting\Invoice for this client
                if (class_exists(\Modules\Accounting\Entities\Invoice::class)) {
                    $accInvoicesIds = \Modules\Accounting\Entities\Invoice::where('client_id', $client->id)->pluck('id')->toArray();
                    if (!empty($accInvoicesIds)) {
                        $ids = Document::where('documentable_type', \Modules\Accounting\Entities\Invoice::class)
                            ->whereIn('documentable_id', $accInvoicesIds)
                            ->pluck('id')->toArray();
                        $docIds = $docIds->merge($ids);
                    }
                }

                // 2. Documents where documentable is Cheque for this client
                if (class_exists(Cheque::class) && \Schema::hasColumn('accounting_cheques', 'client_id')) {
                    $chequeIds = Cheque::where('client_id', $client->id)->pluck('id')->toArray();
                    if (!empty($chequeIds)) {
                        $ids = Document::where('documentable_type', Cheque::class)
                            ->whereIn('documentable_id', $chequeIds)
                            ->pluck('id')->toArray();
                        $docIds = $docIds->merge($ids);
                    }
                }

                // 3. Documents through SourceDocument -> Payment -> Services\Invoice
                if (class_exists(Payment::class) && class_exists(Invoice::class)) {
                    $paymentIds = Payment::whereHas('invoice', function ($q) use ($client) {
                        $q->where('customer_id', $client->id);
                    })->pluck('id')->toArray();

                    if (!empty($paymentIds)) {
                        $ids = SourceDocument::where('sourceable_type', Payment::class)
                            ->whereIn('sourceable_id', $paymentIds)
                            ->pluck('document_id')->toArray();
                        $docIds = $docIds->merge($ids);
                    }
                }

                // 4. Documents through SourceDocument -> Services\Invoice
                if (class_exists(Invoice::class)) {
                    $srvInvoicesIds = Invoice::where('customer_id', $client->id)->pluck('id')->toArray();

                    if (!empty($srvInvoicesIds)) {
                        $ids = SourceDocument::where('sourceable_type', Invoice::class)
                            ->whereIn('sourceable_id', $srvInvoicesIds)
                            ->pluck('document_id')->toArray();
                        $directIds = Document::where('documentable_type', Invoice::class)
                            ->whereIn('documentable_id', $srvInvoicesIds)
                            ->pluck('id')->toArray();
                        $docIds = $docIds->merge($directIds);
                    }
                }

                // 5. Documents through SourceDocument -> Services\Order
                if (class_exists(Order::class)) {
                    $srvOrderIds = Order::where('customer_id', $client->id)->pluck('id')->toArray();

                    if (!empty($srvOrderIds)) {
                        $ids = SourceDocument::where('sourceable_type', Order::class)
                            ->whereIn('sourceable_id', $srvOrderIds)
                            ->pluck('document_id')->toArray();
                        $docIds = $docIds->merge($ids);
                    }
                }

                // 6. Direct documents where documentable is Client
                $directClientDocIds = Document::where('documentable_type', $client->getMorphClass())
                    ->where('documentable_id', $client->id)
                    ->pluck('id')->toArray();
                $docIds = $docIds->merge($directClientDocIds);

                $uniqueDocIds = $docIds->unique()->filter()->values()->toArray();

                if (!empty($uniqueDocIds)) {
                    $clientAccountingStats['documents_count'] = count($uniqueDocIds);
                    if (class_exists(Transaction::class)) {
                        $clientAccountingStats['transactions_count'] = Transaction::whereIn('document_id', $uniqueDocIds)->count();
                        $clientAccountingStats['total_turnover'] = (int)Transaction::whereIn('document_id', $uniqueDocIds)->sum('debit');
                    }
                    $systemDocsCount = class_exists(SourceDocument::class)
                        ? SourceDocument::whereIn('document_id', $uniqueDocIds)->count()
                        : 0;
                    $clientAccountingStats['system_docs_count'] = $systemDocsCount;
                    $clientAccountingStats['manual_docs_count'] = max(0, count($uniqueDocIds) - $systemDocsCount);

                    $accountingDocuments = Document::with(['transactions', 'sourceDocument'])
                        ->whereIn('id', $uniqueDocIds)
                        ->latest('document_date')
                        ->latest('id')
                        ->paginate($perPage, ['*'], 'transactions_page')
                        ->withQueryString()
                        ->fragment('transactions');
                }
            } catch (Exception $e) {
                \Log::error('Accounting documents error in ClientController: ' . $e->getMessage());
                // Keep it empty on error
            }
        }

        // ── Booking Waitlists check ──────────────────────────────────
        $isBookingQueueEnabled = $this->isBookingQueueEnabled();
        $clientWaitlists = collect([]);
        if ($isBookingQueueEnabled && class_exists(BookingWaitlist::class)) {
            try {
                $clientWaitlists = BookingWaitlist::with(['service', 'provider'])
                    ->where('client_id', $client->id)
                    ->whereIn('status', [
                        BookingWaitlist::STATUS_WAITING,
                        BookingWaitlist::STATUS_NOTIFIED,
                        BookingWaitlist::STATUS_IN_PROGRESS
                    ])
                    ->get()
                    ->sortBy(fn($item) => $item->queue_rank ?? $item->position ?? 0)
                    ->values();
            } catch (Exception $e) {
                $clientWaitlists = collect([]);
            }
        }

        // ── Booking Appointments check ──────────────────────────────
        $clientAppointments = collect([]);
        $clientAppointmentStats = [
            'total' => 0,
            'confirmed' => 0,
            'done' => 0,
            'pending' => 0,
            'canceled' => 0,
        ];
        $bookingAppointmentStatuses = [];
        if ($isBookingActive && class_exists(Appointment::class)) {
            try {
                if (class_exists(\Modules\Booking\Entities\BookingSetting::class)) {
                    $bookingAppointmentStatuses = \Modules\Booking\Entities\BookingSetting::current()->appointment_statuses ?? [];
                }

                $appBaseQuery = Appointment::query()->where('client_id', $client->id);
                $clientAppointmentStats = [
                    'total' => (clone $appBaseQuery)->count(),
                    'confirmed' => (clone $appBaseQuery)->where('status', Appointment::STATUS_CONFIRMED)->count(),
                    'done' => (clone $appBaseQuery)->where('status', Appointment::STATUS_DONE)->count(),
                    'pending' => (clone $appBaseQuery)->whereIn('status', [Appointment::STATUS_PENDING, Appointment::STATUS_PENDING_PAYMENT])->count(),
                    'canceled' => (clone $appBaseQuery)->whereIn('status', [
                        Appointment::STATUS_CANCELED_BY_CLIENT,
                        Appointment::STATUS_CANCELED_BY_ADMIN,
                        Appointment::STATUS_NO_SHOW,
                    ])->count(),
                ];

                $clientAppointments = (clone $appBaseQuery)
                    ->with(['service', 'provider', 'payments'])
                    ->orderByDesc('start_at_utc')
                    ->paginate($perPage, ['*'], 'appointments_page')
                    ->withQueryString()
                    ->fragment('appointments');
            } catch (Exception $e) {
                $clientAppointments = collect([]);
            }
        }
        // ── Wallet Module check ─────────────────────────────────────
        $walletModule = Module::where('slug', 'wallet')->first();
        $isWalletActive = ($walletModule && $walletModule->installed && $walletModule->active)
            || (\Nwidart\Modules\Facades\Module::has('Wallet') && \Nwidart\Modules\Facades\Module::isEnabled('Wallet'));

        $clientWallet = null;
        $clientWalletTransactions = collect([]);
        $clientWalletTransactionsCount = 0;

        if ($isWalletActive && class_exists(Wallet::class)) {
            try {
                if (class_exists(WalletService::class)) {
                    $clientWallet = app(WalletService::class)->getOrCreateWallet($client);
                } else {
                    $clientWallet = Wallet::where('holder_type', $client->getMorphClass())
                        ->where('holder_id', $client->id)
                        ->first();
                }

                if ($clientWallet) {
                    $clientWalletTransactionsCount = $clientWallet->transactions()->count();
                    $clientWalletTransactions = $clientWallet->transactions()
                        ->latest()
                        ->paginate($perPage, ['*'], 'wallet_page')
                        ->withQueryString()
                        ->fragment('wallet');
                }
            } catch (Exception $e) {
                $clientWallet = null;
                $clientWalletTransactions = collect([]);
            }
        }

        // ── Booking Laboratory Orders check ─────────────────────────
        $clientLabOrders = collect([]);
        $clientLabStats = [
            'total' => 0,
            'in_progress' => 0,
            'received' => 0,
            'delivered' => 0,
        ];
        if ($isBookingActive && class_exists(\Modules\Booking\Entities\BookingLaboratoryOrder::class)) {
            try {
                $labBaseQuery = $client->laboratoryOrders();
                $clientLabStats = [
                    'total' => (clone $labBaseQuery)->count(),
                    'in_progress' => (clone $labBaseQuery)->whereIn('status', ['registered', 'sent_to_lab', 'in_progress', 'returned_to_lab', 'overdue'])->count(),
                    'received' => (clone $labBaseQuery)->where('status', 'received')->count(),
                    'delivered' => (clone $labBaseQuery)->where('status', 'delivered')->count(),
                ];
                $clientLabOrders = (clone $labBaseQuery)
                    ->with(['stages', 'doctor'])
                    ->latest()
                    ->paginate($perPage, ['*'], 'lab_page')
                    ->withQueryString()
                    ->fragment('laboratory');
            } catch (Exception $e) {
                $clientLabOrders = collect([]);
            }
        }

        $currency = class_exists(Setting::class)
            ? (Setting::where('key', 'currency')->value('value') ?? 'toman')
            : 'toman';

        return view('clients::user.clients.show', compact(
            'client', 'activeForm', 'clientOrders', 'clientOrderStats', 'orderStatuses', 'clientInvoices', 'clientInvoiceStats',
            'bookingModule', 'workflowsModule', 'availableWorkflows',
            'accountingModule', 'accountingDocuments', 'clientAccountingStats',
            'isBookingQueueEnabled', 'clientWaitlists',
            'clientAppointments', 'clientAppointmentStats', 'bookingAppointmentStatuses',
            'clientLabOrders', 'clientLabStats',
            'walletModule', 'clientWallet', 'clientWalletTransactions', 'clientWalletTransactionsCount',
            'currency'
        ));
    }

    public function edit(Client $client)
    {
        $this->ensureVisible($client);

        return view('clients::user.clients.edit', compact('client'));
    }

    public function update(UpdateClientRequest $request, Client $client)
    {
        $this->ensureVisible($client);

        $data = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => "nullable|email|unique:clients,email,{$client->id}",
            'phone' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $client->update($data);

        return redirect()
            ->to(session('clients_index_url', route('user.clients.index')))
            ->with('success', 'Client updated.');
    }

    public function destroy(Client $client)
    {
        $this->ensureVisible($client);

        $client->delete();

        return back()->with('success', 'مشتری با موفقیت به سطل زباله منتقل شد.');
    }

    public function restore($id)
    {
        $client = Client::onlyTrashed()->findOrFail($id);
        $this->ensureVisible($client);

        $client->restore();

        return redirect()->route('user.clients.index', ['trashed' => 1])->with('success', 'مشتری با موفقیت بازیابی شد.');
    }

    public function forceDelete($id)
    {
        $client = Client::onlyTrashed()->findOrFail($id);
        $this->ensureVisible($client);

        $client->forceDelete();

        return redirect()->route('user.clients.index', ['trashed' => 1])->with('success', 'مشتری برای همیشه حذف شد.');
    }

    public function bulkUpdate(Request $request)
    {
        $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', new \App\Rules\TenantExists('clients', 'id')],
            'action' => ['required', 'string', 'in:status,delete,restore,force_delete'],
            'status_id' => ['required_if:action,status', 'nullable', 'integer', new \App\Rules\TenantExists('client_statuses', 'id', allowNullTenant: true)],
        ]);

        $ids = array_values(array_unique(array_map('intval', $request->input('ids'))));
        $action = $request->input('action');
        $user = auth()->user();

        if ($action === 'status') {
            if (!$user->can('clients.edit')) {
                abort(403);
            }
            $statusId = $request->input('status_id');
            $count = DB::transaction(function () use ($user, $ids, $statusId): int {
                $clients = Client::visibleForUser($user)->whereIn('id', $ids)->get();
                foreach ($clients as $client) {
                    $client->update(['status_id' => $statusId]);
                }

                return $clients->count();
            });

            return redirect()->to(session('clients_index_url', route('user.clients.index')))->with('success', "وضعیت {$count} مشتری با موفقیت تغییر کرد.");
        } elseif ($action === 'delete') {
            if (!$user->can('clients.delete')) {
                abort(403);
            }
            $count = DB::transaction(function () use ($user, $ids): int {
                $clients = Client::visibleForUser($user)->whereIn('id', $ids)->get();
                foreach ($clients as $client) {
                    $client->delete();
                }

                return $clients->count();
            });

            return redirect()->to(session('clients_index_url', route('user.clients.index')))->with('success', "تعداد {$count} مشتری با موفقیت به سطل زباله منتقل شد.");
        } elseif ($action === 'restore') {
            if (!$user->can('clients.delete')) {
                abort(403);
            }
            $count = DB::transaction(function () use ($user, $ids): int {
                $clients = Client::onlyTrashed()->visibleForUser($user)->whereIn('id', $ids)->get();
                foreach ($clients as $client) {
                    $client->restore();
                }

                return $clients->count();
            });

            return redirect()->to(session('clients_index_url', route('user.clients.index', ['trashed' => 1])))->with('success', "تعداد {$count} مشتری با موفقیت بازیابی شد.");
        } elseif ($action === 'force_delete') {
            if (!$user->can('clients.delete')) {
                abort(403);
            }
            $count = DB::transaction(function () use ($user, $ids): int {
                $clients = Client::onlyTrashed()->visibleForUser($user)->whereIn('id', $ids)->get();
                foreach ($clients as $client) {
                    $client->forceDelete();
                }

                return $clients->count();
            });

            return redirect()->to(session('clients_index_url', route('user.clients.index', ['trashed' => 1])))->with('success', "تعداد {$count} مشتری برای همیشه حذف شد.");
        }

        return redirect()->to(session('clients_index_url', route('user.clients.index')));
    }

    public function quickStore(Request $request)
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => ['nullable', 'email', new TenantUnique('clients', 'email')],
            'phone' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $data['created_by'] = auth()->id();

        $client = Client::create($data);
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'مشتری با موفقیت ایجاد شد.',
                'client' => $client->only(['id', 'full_name', 'email', 'phone']),
            ], 201);
        }

        return redirect()
            ->to(session('clients_index_url', route('user.clients.index')))
            ->with('success', 'Client created.');
    }

    public function search(Request $request)
    {
        $query = $request->get('q', '');
        $ids = $request->get('ids', '');
        $limit = min((int)$request->get('limit', 20), 50); // حداکثر 50 نتیجه

        $user = auth()->user();

        $clientsQuery = Client::query()->visibleForUser($user);

        if ($ids) {
            $idsArray = array_filter(array_map('intval', explode(',', $ids)));
            if (!empty($idsArray)) {
                $clientsQuery->whereIn('id', $idsArray);
            }
        } elseif ($query) {
            $clientsQuery->where(function ($subQuery) use ($query) {
                $subQuery->where('full_name', 'like', "%{$query}%")
                    ->orWhere('national_code', 'like', "%{$query}%")
                    ->orWhere('phone', 'like', "%{$query}%")
                    ->orWhere('case_number', 'like', "%{$query}%");
            });
        } else {
            return response()->json([
                'results' => [],
                'total' => 0,
            ]);
        }

        $clients = $clientsQuery
            ->select('id', 'full_name', 'national_code', 'phone', 'case_number')
            ->orderBy('full_name')
            ->limit($limit)
            ->get()
            ->map(function ($client) {
                $labelParts = [$client->full_name];
                if ($client->national_code) {
                    $labelParts[] = "کد ملی: {$client->national_code}";
                }
                if ($client->phone) {
                    $labelParts[] = "تلفن: {$client->phone}";
                }
                if ($client->case_number) {
                    $labelParts[] = "پرونده: {$client->case_number}";
                }

                return [
                    'id' => $client->id,
                    'value' => (string)$client->id,
                    'label' => implode(' | ', $labelParts),
                    'full_name' => $client->full_name,
                    'national_code' => $client->national_code,
                    'phone' => $client->phone,
                    'case_number' => $client->case_number,
                ];
            });

        return response()->json([
            'results' => $clients,
            'total' => $clients->count(),
        ]);
    }

    protected function isBookingQueueEnabled(): bool
    {
        $bookingModule = Module::where('slug', 'booking')->first();
        if (!$bookingModule || !$bookingModule->installed || !$bookingModule->active) {
            return false;
        }

        if (!class_exists(BookingWaitlist::class) || !class_exists(BookingSetting::class) || !BookingSetting::isQueueEnabled()) {
            return false;
        }

        $keyFromSettings = ClientSetting::getValue('default_form_key');
        $activeForm = ClientForm::active($keyFromSettings);
        if (!$activeForm || !isset($activeForm->schema['fields']) || !is_array($activeForm->schema['fields'])) {
            return false;
        }

        foreach ($activeForm->schema['fields'] as $f) {
            if (($f['id'] ?? '') === 'booking_waitlist') {
                return true;
            }
        }

        return false;
    }
}

<?php

namespace Modules\ResellerHub\App\Http\Controllers;

use App\Auth\TenantLoginHandoff;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Payment\GatewayCallback;
use App\Tenancy\TenantManager;
use App\Tenancy\TenantRoleBoundary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Modules\ResellerHub\App\Enums\InvoiceStatus;
use Modules\ResellerHub\App\Events\InvoicePaid;
use Modules\ResellerHub\App\Events\PaymentRecorded;
use Modules\ResellerHub\App\Helpers\ResellerHelper;
use Modules\ResellerHub\App\Jobs\ProvisionTenantJob;
use Modules\ResellerHub\App\Models\ResellerInvoice;
use Modules\ResellerHub\App\Models\ResellerInvoicePayment;
use Modules\ResellerHub\App\Services\Gateway\PaymentGatewayFactory;
use Modules\ResellerHub\App\Services\Payment\GatewayAmountResolver;
use Modules\ResellerHub\App\Services\Payment\PaymentReturnTokenService;
use Modules\ResellerHub\App\Services\ResellerBillingService;
use Spatie\Permission\Models\Role;
use Throwable;

class PortalCheckoutController extends Controller
{
    public function __construct(
        protected ?PaymentGatewayFactory $gatewayFactory = null,
        protected ?GatewayAmountResolver $amounts = null
    )
    {
        $this->gatewayFactory = $gatewayFactory ?: app(PaymentGatewayFactory::class);
        $this->amounts = $amounts ?: app(GatewayAmountResolver::class);
    }

    /**
     * Handle payment verification callback from online gateways.
     */
    public function verify(Request $request): RedirectResponse|Response
    {
        $invoiceId = $request->route('invoice') ?: $request->query('invoice') ?: $request->input('invoice');

        if (!$invoiceId) {
            Log::error('[PortalCheckoutController] Verify callback received without invoice ID.', $request->all());
            return $this->paymentFailed(null, __('resellerhub::messages.portal.missing_invoice'));
        }

        /** @var ResellerInvoice|null $invoice */
        $invoice = ResellerInvoice::with(['payments', 'tenant.subAccount.user'])->find($invoiceId);

        if (!$invoice) {
            Log::error("[PortalCheckoutController] Invoice #$invoiceId not found during gateway verification.");
            return $this->paymentFailed($invoice, __('resellerhub::messages.portal.invoice_not_found'));
        }

        Log::info(json_encode([
            'checkout_id' => $invoice->meta['checkout_id'] ?? $invoice->invoice_number,
            'invoice_id' => $invoice->id,
            'tenant_id' => $invoice->tenant_id,
            'stage' => 'verify_received',
        ], JSON_UNESCAPED_UNICODE));

        $customerUser = $invoice->customerUser();
        $meta = is_array($invoice->meta) ? $invoice->meta : [];
        $gateway = (string)($meta['gateway'] ?? '');

        if ($gateway === '') {
            $candidate = (string)(
            $request->route('gateway')
                ?: $request->query('gateway')
                ?: $request->input('gateway')
                    ?: ''
            );

            $gateway = ($candidate !== '' && ResellerHelper::isGatewayActive($candidate)) ? $candidate : '';
        }

        if ($gateway === '') {
            Log::error("[PortalCheckoutController] Rejected verification for invoice #{$invoiceId}: no valid gateway.", [
                'meta_gateway' => $meta['gateway'] ?? null,
                'requested_gateway' => $request->input('gateway'),
            ]);

            return $this->paymentFailed($invoice, __('resellerhub::messages.portal.no_gateway'));
        }

        // If invoice is already paid (e.g. user refreshed the page or duplicate callback)
        if ($invoice->isPaid()) {
            Log::info("[PortalCheckoutController] Invoice #$invoiceId is already paid.");

            [$payer, $isBuyer] = $this->resolvePayer($request, $invoice);

            if (!$payer) {
                return redirect()->route('login')
                    ->with('success', __('resellerhub::messages.portal.payment_success'));
            }

            return $this->redirectAfterSettledPayment($invoice, $payer, $isBuyer);
        }

        if ($invoice->isCancelled()) {
            Log::warning("[PortalCheckoutController] Invoice #$invoiceId is cancelled; rejecting gateway verification.");

            return $this->paymentFailed($invoice, __('resellerhub::messages.invoices.cannot_pay_cancelled'));
        }

        // Same rules as the booking gateway: the callback must belong to the
        // authority issued for this invoice, and an explicit bank cancellation
        // is rejected before calling the gateway again.
        $callback = GatewayCallback::parse($gateway, $request->all());
        $storedAuthority = trim((string) ($meta['gateway_authority'] ?? ''));
        if ($storedAuthority !== '' && !GatewayCallback::authorityMatches($storedAuthority, $gateway, $request->all())) {
            Log::warning("[PortalCheckoutController] Rejected verification for invoice #{$invoiceId}: callback authority does not match the issued authority.", [
                'gateway' => $gateway,
            ]);

            return $this->paymentFailed($invoice, __('resellerhub::messages.portal.payment_verify_error'));
        }

        if ($callback['failed']) {
            Log::info("[PortalCheckoutController] Payment cancelled by customer for invoice #{$invoiceId}.", [
                'gateway' => $gateway,
            ]);

            return $this->paymentFailed($invoice, __('resellerhub::messages.portal.payment_failed'));
        }

        $dataToVerify = array_merge($request->all(), [
            'Amount' => (float)$this->amounts->forInvoice($invoice)['amount'],
            'invoice_id' => $invoice->id,
            'order_id' => $invoice->id,
        ]);

        try {
            $paymentService = $this->gatewayFactory->make($gateway);
            $result = $paymentService->verifyPayment($dataToVerify);

            $isSuccess = !empty($result['success']) || (isset($result['status']) && $result['status'] === 'success');

            if ($isSuccess) {
                $refId = (string)($result['ref_id'] ?? $result['reference_id'] ?? $result['authority'] ?? '');

                if ($refId === '') {
                    Log::error("[PortalCheckoutController] Gateway {$gateway} reported success without a transaction reference for invoice #{$invoiceId}.");

                    return $this->paymentFailed($invoice, __('resellerhub::messages.portal.payment_verify_error'));
                }

                if (ResellerInvoicePayment::isTransactionSettledElsewhere($gateway, $refId, $invoice->id)) {
                    Log::critical("[PortalCheckoutController] Security Alert: Transaction {$refId} on gateway {$gateway} is already settled on another invoice. Blocked replay attempt on invoice #{$invoiceId}.");

                    return $this->paymentFailed($invoice, __('resellerhub::messages.portal.payment_verify_error'));
                }

                if (!empty($result['is_duplicate']) && !ResellerInvoicePayment::forInvoiceAndTransaction($invoice->id, $refId)->exists()) {
                    Log::warning("[PortalCheckoutController] Gateway reported transaction {$refId} as already verified, but it is not registered for invoice #{$invoiceId}. Settlement refused.");

                    return $this->paymentFailed($invoice, __('resellerhub::messages.portal.payment_verify_error'));
                }

                $reportedAmount = $result['amount'] ?? $result['Amount'] ?? null;
                if (!is_numeric($reportedAmount)) {
                    Log::critical("[PortalCheckoutController] Security Alert: Gateway {$gateway} did not report verified amount for invoice #{$invoiceId}. Verification rejected.");

                    return $this->paymentFailed($invoice, __('resellerhub::messages.portal.payment_verify_error'));
                }

                $reported = (int)round((float)$reportedAmount);
                $expected = $this->amounts->forInvoice($invoice)['amount'];

                if (abs($reported - $expected) > 1) {
                    Log::critical("[PortalCheckoutController] Security Alert: Amount mismatch on invoice #{$invoiceId}: gateway={$reported}, expected={$expected}.");

                    return $this->paymentFailed($invoice, __('resellerhub::messages.portal.payment_verify_error'));
                }

                $gatewayLabel = ResellerHelper::getGatewayName($gateway);
                $settledPayment = null;
                $settled = DB::transaction(static function () use ($invoice, $refId, $gateway, $gatewayLabel, $customerUser, &$settledPayment) {
                    /** @var ResellerInvoice|null $locked */
                    $locked = ResellerInvoice::query()->whereKey($invoice->getKey())->lockForUpdate()->first();

                    if (!$locked || $locked->isPaid()) {
                        return false;
                    }

                    // 1. Mark invoice as paid
                    $locked->update([
                        'status' => InvoiceStatus::PAID->value,
                        'paid_at' => now(),
                        'paid_amount' => $locked->total,
                        'payment_method' => 'online',
                        'transaction_ref' => $refId,
                    ]);

                    // 2. Record payment in invoice payments history
                    $settledPayment = ResellerInvoicePayment::forInvoiceAndTransaction($locked->id, $refId)->first();
                    if (!$settledPayment) {
                        $settledPayment = ResellerInvoicePayment::create([
                            'invoice_id' => $locked->id,
                            'user_id' => $customerUser?->id,
                            'amount' => $locked->total,
                            'method' => 'online',
                            'gateway' => $gateway,
                            'paid_at' => now(),
                            'transaction_id' => $refId,
                            'status' => 'paid',
                            'notes' => __('resellerhub::messages.portal.payment_history_note', ['gateway' => $gatewayLabel]),
                        ]);
                    }

                    // 3. Ensure order conversion and activation
                    if (class_exists(ResellerBillingService::class)) {
                        $billingService = app(ResellerBillingService::class);
                        if (!$locked->order()->exists()) {
                            $billingService->convertInvoiceToOrder($locked);
                        } else {
                            $billingService->syncOrdersForInvoice($locked);
                        }
                    }

                    return true;
                }, 3);

                if ($settled) {
                    $invoice->refresh();
                    $this->dispatchSettlementEvents($invoice, $settledPayment);
                }

                // 4. Establish the buyer's session (bank callbacks may arrive
                // without the central session cookie) and hand off to the workspace.
                [$payer, $isBuyer] = $this->resolvePayer($request, $invoice);

                if (!$payer) {
                    Log::warning("[PortalCheckoutController] Invoice #$invoiceId settled but the returning browser could not be authenticated.", [
                        'invoice_id' => $invoice->id,
                    ]);

                    return redirect()->route('login')
                        ->with('success', __('resellerhub::messages.portal.payment_success'));
                }

                return $this->redirectAfterSettledPayment($invoice, $payer, $isBuyer);
            }

            $errorMessage = $result['message'] ?? __('resellerhub::messages.portal.payment_failed');
            Log::warning("[PortalCheckoutController] Payment verification failed for invoice #{$invoiceId}: {$errorMessage}", [
                'gateway' => $gateway,
                'result' => $result,
            ]);

            return $this->paymentFailed($invoice, $errorMessage);

        } catch (Throwable $e) {
            Log::error("[PortalCheckoutController] Exception verifying payment for invoice #{$invoiceId}: " . $e->getMessage(), [
                'gateway' => $gateway,
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->paymentFailed($invoice, __('resellerhub::messages.portal.payment_verify_error'));
        }
    }

    /**
     * Work out who is on the other side of the payment callback.
     *
     * The bank may POST back cross-site (so the central session cookie is not
     * sent) or the user may already have a session. A valid one-time return
     * token issued at payment initiation proves this browser is the buyer and
     * is consumed here; a missing or foreign session never logs anyone in.
     *
     * @return array{0: ?User, 1: bool} [payer, isBuyer]
     */
    protected function resolvePayer(Request $request, ResellerInvoice $invoice): array
    {
        $tokenBuyer = app(PaymentReturnTokenService::class)->consume($request, $invoice);
        $current = Auth::user();

        if ($current) {
            if ($this->isBuyer($current, $invoice)) {
                return [$current, true];
            }

            // The ticket proves the buyer is the owner of this browser.
            if ($tokenBuyer && (int)$tokenBuyer->id !== (int)$current->id) {
                $this->loginCentrally($request, $tokenBuyer);
                return [$tokenBuyer, true];
            }

            return [$current, false];
        }

        if ($tokenBuyer) {
            $this->loginCentrally($request, $tokenBuyer);
            return [$tokenBuyer, true];
        }

        return [null, false];
    }

    protected function loginCentrally(Request $request, User $user): void
    {
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
        }

        Auth::guard('web')->login($user, false);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }
    }

    protected function isBuyer(User $user, ResellerInvoice $invoice): bool
    {
        $meta = is_array($invoice->meta) ? $invoice->meta : [];
        $buyerId = (int)($meta['buyer_user_id'] ?? 0);

        if ($buyerId > 0) {
            return (int)$user->id === $buyerId;
        }

        $customer = $invoice->customerUser();
        if ($customer && (int)$customer->id === (int)$user->id) {
            return true;
        }

        $subAccount = $invoice->tenant?->subAccount;
        if ($subAccount && (int)$subAccount->user_id === (int)$user->id) {
            return true;
        }

        return false;
    }

    /**
     * Send the payer to the next step after a settled invoice.
     * The workspace runs in its own session, so the splash page points at the
     * authenticated "enter" endpoint which issues a fresh SSO handoff.
     */
    protected function redirectAfterSettledPayment(ResellerInvoice $invoice, User $payer, bool $isBuyer): RedirectResponse
    {
        $successMessage = __('resellerhub::messages.portal.payment_success');

        if ($isBuyer && $invoice->tenant_id) {
            $tenant = Tenant::find($invoice->tenant_id);

            // Order settlement flips fresh purchases to "active" before the
            // provisioning job runs, so only the job's completion marker —
            // not the tenant status — may skip the loader.
            if ($tenant && $tenant->isActive() && $tenant->hasCompletedProvisioning()) {
                $enterUrl = route('portal.post-payment.enter', ['invoice' => $invoice->id]);

                return redirect()->route('splash.registered', ['redirect_url' => $enterUrl])
                    ->with('success', $successMessage);
            }

            if ($tenant) {
                ProvisionTenantJob::dispatch($tenant->id)->afterCommit();

                return redirect()
                    ->route('portal.onboarding.loading', ['tenant' => $tenant->id]);
            }
        }

        if ($isBuyer) {
            return redirect()->route('user.dashboard')
                ->with('success', __('resellerhub::messages.portal.payment_processing'));
        }

        // A reseller / platform operator paid on behalf of the customer.
        if (Route::has('reseller.invoices.show') && method_exists($payer, 'can') && $payer->can('view', $invoice)) {
            return redirect()->route('reseller.invoices.show', $invoice->id)
                ->with('success', $successMessage);
        }

        return redirect()->route('user.dashboard')->with('success', $successMessage);
    }

    /**
     * Authenticated bridge between the central splash page and the workspace
     * dashboard. It verifies the signed-in user is entitled to the tenant,
     * issues a fresh single-use TenantLoginHandoff ticket and opens the
     * workspace session without asking for credentials again.
     */
    public function enterTenant(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $boundary = app(TenantRoleBoundary::class);

        // Platform staff and any account carrying a platform-only role are
        // permanently outside workspaces: they can never be attached as a
        // tenant admin through the payment return bridge.
        if ($boundary->isPlatformStaff($user) || $boundary->hasPlatformOnlyRole($user)) {
            Log::warning('[security] Blocked platform staff from entering a tenant workspace.', [
                'user_id' => $user->id,
                'tenant_id' => $user->tenant_id,
                'roles' => $boundary->platformRolesOn($user),
            ]);

            return redirect()->route('login')
                ->with('error', __('resellerhub::messages.portal.payment_verify_error'));
        }

        $invoice = null;
        $tenant = null;

        if ($request->filled('invoice')) {
            $invoice = ResellerInvoice::with(['tenant.subAccount'])->find($request->query('invoice'));

            if (!$invoice) {
                abort(404);
            }

            if (!$this->isBuyer($user, $invoice)) {
                Log::warning('[PortalCheckoutController] Blocked workspace entry for non-buyer user.', [
                    'user_id' => $user->id,
                    'invoice_id' => $invoice->id,
                ]);

                return redirect()->route('login')
                    ->with('error', __('resellerhub::messages.portal.payment_verify_error'));
            }

            $tenant = $invoice->tenant;
        } elseif ($request->filled('tenant')) {
            $tenant = Tenant::with('subAccount')->find($request->query('tenant'));

            $allowed = $tenant
                && (int)$user->tenant_id === (int)$tenant->id
                && $boundary->hasValidTenantIdentity($user);

            // A checkout buyer is still a central account until this bridge
            // links them; the tenant's settled invoice proves the purchase,
            // so let the linking step below bind them instead of bouncing
            // straight to the login page.
            if (!$allowed && $tenant) {
                $invoice = $tenant->invoices()->latest('id')->first();
                $allowed = $invoice && $this->isBuyer($user, $invoice);
            }

            if (!$tenant || !$allowed) {
                Log::warning('[PortalCheckoutController] Blocked workspace entry for non-member user.', [
                    'user_id' => $user->id,
                    'tenant_id' => $request->query('tenant'),
                ]);

                return redirect()->route('login')
                    ->with('error', __('resellerhub::messages.portal.payment_verify_error'));
            }
        }

        if (!$tenant || !$tenant->isActive()) {
            return redirect()->route('user.dashboard');
        }

        // The buyer may have paid before provisioning linked the account to the
        // workspace; link it now (with the admin role) so the handoff can work.
        if ((int)$user->tenant_id !== (int)$tenant->id) {
            $subAccount = $tenant->subAccount;
            $linkedBySubAccount = $subAccount && (int)$subAccount->user_id === (int)$user->id;

            if (!$linkedBySubAccount && !($invoice && $this->isBuyer($user, $invoice))) {
                return redirect()->route('login')
                    ->with('error', __('resellerhub::messages.portal.payment_verify_error'));
            }

            if (!$boundary->canBindToTenant($user, (int)$tenant->id)) {
                Log::warning('[security] Blocked invalid tenant binding during handoff.', [
                    'user_id' => $user->id,
                    'tenant_id' => $tenant->id,
                    'current_tenant_id' => $user->tenant_id,
                    'roles' => $boundary->platformRolesOn($user),
                ]);

                return redirect()->route('login')
                    ->with('error', __('resellerhub::messages.portal.payment_verify_error'));
            }

            $user->forceFill(['tenant_id' => $tenant->id])->save();

            // Defensive cleanup: a workspace member must never keep a
            // platform-only role inherited from a previous assignment.
            $boundary->stripPlatformOnlyRoles($user);

            try {
                $role = Role::firstOrCreate(
                    ['name' => 'admin', 'guard_name' => config('auth.defaults.guard', 'web')],
                    ['display_name' => 'مدیر سیستم']
                );
                if (method_exists($user, 'assignRole') && !$user->hasRole('admin')) {
                    $user->assignRole($role);
                }
            } catch (Throwable $e) {
                Log::warning('[PortalCheckoutController] Could not assign admin role during handoff: ' . $e->getMessage());
            }
        }

        $handoffUrl = app(TenantLoginHandoff::class)->url($user, $tenant);

        if (!$handoffUrl) {
            return redirect()->to(
                app(TenantManager::class)->getTenantUrl($tenant, 'user/dashboard')
            );
        }

        // The workspace session now owns the sign-in; end the central one.
        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->away($handoffUrl);
    }

    /**
     * Failed-payment page; its button goes back to step 1 of the checkout with the same package and period.
     */
    private function paymentFailed(?ResellerInvoice $invoice, string $message): Response
    {
        $meta = is_array($invoice?->meta) ? $invoice->meta : [];

        return response()->view('errors.payment-failed', [
            'message' => $message,
            'redirect' => route('portal.checkout.index', array_filter([
                'package' => $meta['package_id'] ?? null,
                'period' => $meta['billing_period'] ?? null,
            ])),
        ]);
    }

    /**
     * Domain events for a settled package purchase (workflows, audit trail,
     * accounting listeners). Mirrors the panel invoice payment path; failures
     * are isolated so a listener problem never undoes a paid invoice.
     */
    protected function dispatchSettlementEvents(ResellerInvoice $invoice, ?ResellerInvoicePayment $payment): void
    {
        if (!$payment) {
            return;
        }

        try {
            event(new PaymentRecorded($payment));
            if ($invoice->isPaid()) {
                event(new InvoicePaid($invoice, $payment));
            }
        } catch (Throwable $e) {
            Log::warning('[PortalCheckoutController] Payment event dispatch failed: ' . $e->getMessage(), [
                'invoice_id' => $invoice->id,
                'payment_id' => $payment->id,
            ]);
        }
    }

    /**
     * Persist the gateway initiation data (authority + gateway order id) on the
     * invoice so the callback can be matched to the exact payment attempt.
     */
    protected function rememberGatewayInitiation(ResellerInvoice $invoice, string $gateway, array $result): void
    {
        $meta = is_array($invoice->meta) ? $invoice->meta : [];
        $meta['gateway'] = $gateway;
        $meta['gateway_authority'] = (string) ($result['authority'] ?? '');
        if (!empty($result['order_id'])) {
            $meta['gateway_order_id'] = (string) $result['order_id'];
        }

        $invoice->meta = $meta;
        $invoice->save();
    }

    /**
     * Customer-facing online bank payment page/trigger for an invoice.
     * Strictly reads active online bank gateways from settings.
     */
    public function payInvoice(Request $request, $invoiceId): View|RedirectResponse
    {
        /** @var ResellerInvoice $invoice */
        $invoice = ResellerInvoice::with(['tenant.subAccount', 'package'])->findOrFail($invoiceId);

        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $this->authorize('view', $invoice);

        if ($invoice->isPaid()) {
            return redirect()->route('reseller.invoices.print', $invoice->id);
        }

        if ($request->has('print') || $request->has('view')) {
            return redirect()->route('reseller.invoices.print', $invoice->id);
        }

        // Strictly fetch active online payment gateways from settings
        $availableGateways = ResellerHelper::getAvailableGateways();

        if (empty($availableGateways)) {
            return back()->with('error', __('resellerhub::messages.portal.no_gateway'));
        }

        $selectedGateway = $request->query('gateway') ?: $request->input('gateway');

        // If gateway explicitly specified, proceed directly to payment
        if ($selectedGateway && isset($availableGateways[$selectedGateway])) {
            return $this->initiateGatewayPayment($invoice, $selectedGateway, $user);
        }

        if (count($availableGateways) === 1) {
            return $this->initiateGatewayPayment($invoice, array_key_first($availableGateways), $user);
        }

        // Multiple active gateways: render clean, minimal customer checkout view
        return view('resellerhub::portal.pay-invoice', [
            'invoice' => $invoice,
            'availableGateways' => $availableGateways,
            'defaultGateway' => ResellerHelper::getDefaultGateway(),
            'user' => $user,
        ]);
    }

    /**
     * Process chosen online bank gateway payment.
     */
    public function processInvoicePayment(Request $request, $invoiceId): RedirectResponse
    {
        /** @var ResellerInvoice $invoice */
        $invoice = ResellerInvoice::with(['tenant.subAccount', 'package'])->findOrFail($invoiceId);

        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $this->authorize('pay', $invoice);

        if ($invoice->isPaid()) {
            return redirect()->route('user.dashboard')
                ->with('success', __('resellerhub::messages.portal.already_settled'));
        }

        $availableGateways = ResellerHelper::getAvailableGateways();
        $gateway = $request->input('gateway') ?: ResellerHelper::getDefaultGateway();

        if (!isset($availableGateways[$gateway])) {
            $gateway = !empty($availableGateways) ? array_key_first($availableGateways) : null;
        }

        if (!$gateway) {
            return back()->with('error', __('resellerhub::messages.portal.no_gateway_available'));
        }

        return $this->initiateGatewayPayment($invoice, $gateway, $user);
    }

    /**
     * Connect to the selected bank gateway via PaymentService and redirect away to bank.
     */
    protected function initiateGatewayPayment(ResellerInvoice $invoice, string $gateway, User $user): RedirectResponse
    {
        try {
            $paymentService = $this->gatewayFactory->make($gateway);
            $returnToken = app(PaymentReturnTokenService::class)->issue($invoice, $user);
            $verifyUrl = route('portal.checkout.verify', [
                'invoice' => $invoice->id,
                'gateway' => $gateway,
                'return_token' => $returnToken,
            ]);

            $meta = $invoice->meta ?: [];
            $meta['gateway'] = $gateway;
            $meta['gateway_name'] = ResellerHelper::getGatewayName($gateway);
            if (empty($meta['buyer_user_id'])) {
                $meta['buyer_user_id'] = $user->id;
            }
            $invoice->meta = $meta;
            $invoice->save();

            $result = $paymentService->requestPayment(
                (float)$this->amounts->forInvoice($invoice)['amount'],
                __('resellerhub::messages.portal.order_payment_title', ['number' => $invoice->invoice_number]),
                $user->email ?? $invoice->sub_account_email ?? '',
                $user->mobile ?: $invoice->sub_account_mobile,
                $verifyUrl
            );

            if (!empty($result['success']) && !empty($result['payment_url'])) {
                $this->rememberGatewayInitiation($invoice, $gateway, $result);

                return redirect()->away($result['payment_url']);
            }

            $gatewayLabel = ResellerHelper::getGatewayName($gateway);
            $msg = $result['message'] ?? 'Error';
            return back()->with('error', __('resellerhub::messages.portal.gateway_connection_error', ['gateway' => $gatewayLabel, 'message' => $msg]));
        } catch (Throwable $e) {
            Log::error("[PortalCheckoutController] Error initiating payment for invoice #$invoice->id: " . $e->getMessage(), [
                'gateway' => $gateway,
                'trace' => $e->getTraceAsString(),
            ]);
            return back()->with('error', __('resellerhub::messages.portal.gateway_server_error'));
        }
    }
}

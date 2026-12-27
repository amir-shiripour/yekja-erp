<?php

namespace Modules\ContractForge\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\ContractForge\App\Models\Contract;
use Modules\ContractForge\App\Models\ContractTemplate;
use Modules\ContractForge\Services\ContractEngine;
use Modules\ContractForge\Services\ContractModuleHelper;
use Modules\ContractForge\Services\ContractSigningService;
use Modules\ContractForge\Services\TokenResolver;
use Modules\ResellerHub\App\Models\ResellerSubAccount;
use Spatie\Browsershot\Browsershot;

class ContractController extends Controller
{
    /**
     * Statuses where the contract can still be signed or cancelled.
     */
    public const SIGNABLE_STATUSES = ['draft', 'active', 'pending_signature'];

    public function index(Request $request)
    {
        $query = ContractModuleHelper::contractQueryForUser(auth()->user())
            ->with(['template', 'client', 'user']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('contract_number', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%");
            });
        }

        $contracts = $query->orderBy('created_at', 'desc')->paginate(15);

        // Subaccount contracts are a reseller-only capability: the issuance
        // panel and its template list are only ever built for a reseller (or a
        // platform admin). Everyone else gets empty data and no UI.
        $canIssueSubAccountContracts = ContractModuleHelper::isPlatformAdmin()
            || ContractModuleHelper::ownResellerId() !== null;

        $subAccountTemplates = collect();

        if ($canIssueSubAccountContracts) {
            $subAccountTemplates = ContractModuleHelper::templateQueryForUser()
                ->where('entity_type', 'sub_account')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']);
        }

        return view('contractforge::user.contracts.index', compact(
            'contracts',
            'canIssueSubAccountContracts',
            'subAccountTemplates'
        ));
    }

    /**
     * Subaccount search for the issuance modal.
     *
     * Returns ONLY the sub-accounts owned by the acting reseller (platform
     * admins may search everything). Never leaks another reseller's data.
     */
    public function searchSubAccounts(Request $request)
    {
        $actor = auth()->user();

        if (! $actor) {
            abort(403);
        }

        $isPlatformAdmin = ContractModuleHelper::isPlatformAdmin($actor);
        $resellerId = ContractModuleHelper::ownResellerId($actor);

        if (! $isPlatformAdmin && $resellerId === null) {
            abort(403, 'شما مجاز به دسترسی به زیرمجموعه‌ها نیستید.');
        }

        $term = trim((string) $request->query('q', ''));

        $query = ResellerSubAccount::query()
            ->withoutGlobalScopes()
            ->when(! $isPlatformAdmin, fn ($q) => $q->where('reseller_id', (int) $resellerId))
            ->when($term !== '', function ($q) use ($term): void {
                $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $term) . '%';
                $q->where(function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('mobile', 'like', $like)
                        ->orWhere('company_name', 'like', $like);
                });
            })
            ->orderBy('name')
            ->limit(20);

        $results = $query->get(['id', 'name', 'email', 'mobile', 'company_name', 'status'])
            ->map(static fn ($row) => [
                'id' => (int) $row->id,
                'name' => (string) ($row->name ?? ''),
                'email' => (string) ($row->email ?? ''),
                'mobile' => (string) ($row->mobile ?? ''),
                'company_name' => (string) ($row->company_name ?? ''),
                'status' => (string) ($row->status ?? ''),
            ])
            ->values();

        return response()->json(['data' => $results]);
    }

    public function show(Contract $contract, ContractSigningService $signingService)
    {
        $this->authorizeContractRead($contract);
        $signatureLogs = $contract->signatureLogs()->with('user')->limit(25)->get();
        $signatureCertificateHtml = $signingService->renderCertificateHtml($contract);

        return view('contractforge::user.contracts.show', compact('contract', 'signatureLogs', 'signatureCertificateHtml'));
    }

    protected function authorizeContractRead(Contract $contract): void
    {
        $user = auth()->user();
        if (!$user) {
            abort(403);
        }

        if (ContractModuleHelper::isPlatformAdmin($user)) {
            return;
        }

        if ((int) $contract->user_id === (int) $user->id && in_array($contract->status, ['active', 'pending_signature', 'signed'], true)) {
            return;
        }

        $entity = \Modules\ContractForge\Services\ContractSubjectResolver::forContractSafe($contract);

        // Sub-account contracts are strictly scoped to the owning reseller and
        // to the sub-account's own user (who must be able to sign it). No tenant
        // fallback: a coincidence of tenant ids must not grant access.
        if ($entity instanceof ResellerSubAccount) {
            $resellerId = ContractModuleHelper::ownResellerId($user);

            if ($resellerId !== null && (int) $entity->reseller_id === $resellerId) {
                return;
            }

            if ((int) ($entity->user_id ?? 0) === (int) $user->id
                && in_array($contract->status, ['active', 'pending_signature', 'signed'], true)) {
                return;
            }

            abort(403, 'شما دسترسی مشاهده این قرارداد را ندارید.');
        }

        $tenantId = $contract->tenant_id !== null ? (int) $contract->tenant_id : null;

        if ($tenantId !== null && $user->tenant_id !== null && (int) $user->tenant_id === $tenantId) {
            return;
        }

        $resellerId = ContractModuleHelper::currentResellerId($user);
        if ($tenantId !== null && $resellerId !== null) {
            $tenant = \App\Models\Tenant::query()->withoutGlobalScopes()->find($tenantId);
            if ($tenant && (int) $tenant->reseller_id === $resellerId) {
                return;
            }
        }

        if ($entity && isset($entity->user_id) && (int) $entity->user_id === (int) $user->id && in_array($contract->status, ['active', 'pending_signature', 'signed'], true)) {
            return;
        }

        abort(403, 'شما دسترسی مشاهده این قرارداد را ندارید.');
    }

    public function signatureImage(Contract $contract)
    {
        $this->authorizeContractRead($contract);

        $path = data_get($contract->meta, 'signature_path');

        // Defense in depth: the path comes from stored JSON, so reject anything
        // that is not a plain relative storage path (no traversal, no absolute paths).
        if (! is_string($path) || $path === '' || str_contains($path, '..') || str_starts_with($path, '/') || str_contains($path, "\0")) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return response(Storage::disk('local')->get($path), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'inline; filename="signature.png"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function print(Contract $contract, ContractSigningService $signingService)
    {
        $this->authorizeContractRead($contract);
        $signatureCertificateHtml = $signingService->renderCertificateHtml($contract);
        return view('contractforge::user.contracts.print', compact('contract', 'signatureCertificateHtml'));
    }

    public function pdf(Contract $contract, ContractSigningService $signingService)
    {
        $this->authorizeContractRead($contract);
        $signatureCertificateHtml = $signingService->renderCertificateHtml($contract);
        // Add minimal print container styles to body
        $html = view('contractforge::user.contracts.pdf', compact('contract', 'signatureCertificateHtml'))->render();

        try {
            $browsershot = Browsershot::html($html);
            $this->configureBrowsershot($browsershot);

            $pdf = $browsershot
                ->format('A4')
                ->margins(10, 10, 10, 10)
                ->showBackground()
                ->waitUntilNetworkIdle()
                ->pdf();

            return response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="contract_' . $contract->contract_number . '.pdf"',
            ]);
        } catch (\Throwable $e) {
            return back()->with('error', 'خطا در تولید PDF: ' . $e->getMessage());
        }
    }

    /**
     * Resolve node/npm/chrome binaries portably (env override first, then the
     * common per-OS install locations) instead of hard-coding Windows paths.
     */
    protected function configureBrowsershot(Browsershot $browsershot): void
    {
        $firstExisting = static function (array $candidates): ?string {
            foreach ($candidates as $candidate) {
                if (is_string($candidate) && $candidate !== '' && is_file($candidate)) {
                    return $candidate;
                }
            }

            return null;
        };

        $node = $firstExisting(array_filter([
            env('BROWSERSHOT_NODE_BINARY'),
            'C:\\Program Files\\nodejs\\node.exe',
            '/usr/bin/node',
            '/usr/local/bin/node',
        ]));

        $npm = $firstExisting(array_filter([
            env('BROWSERSHOT_NPM_BINARY'),
            'C:\\Program Files\\nodejs\\npm.cmd',
            '/usr/bin/npm',
            '/usr/local/bin/npm',
        ]));

        $chromeCandidates = PHP_OS_FAMILY === 'Windows'
            ? [
                'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
                'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
                'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
                'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
            ]
            : (PHP_OS_FAMILY === 'Darwin'
                ? [
                    '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
                    '/Applications/Chromium.app/Contents/MacOS/Chromium',
                ]
                : [
                    '/usr/bin/google-chrome',
                    '/usr/bin/chromium',
                    '/usr/bin/chromium-browser',
                ]);

        $chrome = $firstExisting(array_filter(array_merge(
            [env('BROWSERSHOT_CHROME_PATH')],
            $chromeCandidates
        )));

        if ($node !== null) {
            $browsershot->setNodeBinary($node);
        }
        if ($npm !== null) {
            $browsershot->setNpmBinary($npm);
        }
        if ($chrome !== null) {
            $browsershot->setChromePath($chrome);
        }

        if (PHP_OS_FAMILY !== 'Windows') {
            $browsershot->noSandbox()->setOption('args', ['--disable-web-security']);
        }

        $nodeModules = base_path('node_modules');
        if (is_dir($nodeModules)) {
            $browsershot->setNodeModulePath($nodeModules);
        }
    }

    public function sendToSign(Contract $contract)
    {
        $this->authorizeContractRead($contract);
        if (! in_array($contract->status, ['draft', 'active'], true)) {
            return back()->with('error', 'وضعیت فعلی قرارداد امکان ارسال برای امضا را ندارد.');
        }

        $contract->update([
            'status' => 'pending_signature',
        ]);

        return back()->with('success', 'قرارداد با وضعیت «در انتظار امضا» برای طرف قرارداد ارسال شد.');
    }

    public function cancel(Contract $contract)
    {
        $this->authorizeContractRead($contract);
        if (! in_array($contract->status, self::SIGNABLE_STATUSES, true)) {
            return back()->with('error', 'این قرارداد در وضعیت فعلی قابل لغو نیست.');
        }

        $contract->update([
            'status' => 'cancelled',
        ]);

        app(\Modules\ContractForge\Services\ContractWorkflowService::class)
            ->fireForContract(\Modules\ContractForge\Services\ContractWorkflowService::EVENT_CONTRACT_CANCELLED, $contract);

        return back()->with('success', 'قرارداد با موفقیت لغو شد.');
    }

    public function destroy(Contract $contract)
    {
        $this->authorizeContractRead($contract);
        $contract->delete();
        return redirect()->route('user.contracts.index')
            ->with('success', 'قرارداد با موفقیت حذف شد.');
    }

    public function generateManual(Request $request)
    {
        $actor = auth()->user();
        $availableTypes = array_keys(ContractModuleHelper::getAvailableEntityTypes($actor));

        $request->validate([
            'template_id'    => 'required|exists:contract_templates,id',
            'entity_id'      => 'required|integer|min:1',
            'entity_type'    => 'required|string|in:' . implode(',', $availableTypes ?: ['none']),
            'initial_status' => 'nullable|in:draft,active',
        ]);

        $template = ContractModuleHelper::templateQueryForUser($actor)
            ->whereKey($request->template_id)
            ->first();

        // Explicit tenant/reseller authorization: a reseller can only issue
        // contracts for users (or entities) under their own sub-tenants.
        $entity = ContractModuleHelper::resolveEntityForUser(
            (string) $request->entity_type,
            (int) $request->entity_id,
            $actor,
        );

        if (! $template) {
            return back()->with('error', 'قالب قرارداد انتخاب‌شده برای شما قابل دسترسی نیست.');
        }

        if (! $entity) {
            return back()->with('error', 'موجودیت نامعتبر است یا ماژول مرتبط غیرفعال می‌باشد.');
        }

        // Sub-account contracts are a reseller-only capability. Enforced again
        // here (not only in the entity resolver) so a forged request can never
        // reach ContractEngine.
        if ((string) $request->entity_type === 'sub_account') {
            if (! ContractModuleHelper::isPlatformAdmin($actor)
                && ContractModuleHelper::ownResellerId($actor) === null) {
                abort(403, 'شما مجاز به صدور قرارداد برای زیرمجموعه نیستید.');
            }
        }

        if (($template->entity_type ?? null) !== $request->entity_type) {
            return back()->with('error', 'قالب انتخاب‌شده برای این نوع موجودیت طراحی نشده است.');
        }

        $initialStatus = $request->input('initial_status', 'active');

        try {
            $contract = ContractEngine::generate($template, $entity, null, null, $initialStatus);
            return redirect()->route('user.contracts.show', $contract->id)
                ->with('success', 'قرارداد جدید با موفقیت ایجاد شد.');
        } catch (\Exception $e) {
            return back()->with('error', 'خطا در ایجاد قرارداد: ' . $e->getMessage());
        }
    }

    public function regenerate(Contract $contract)
    {
        $this->authorizeContractRead($contract);
        if (in_array($contract->status, ['signed', 'cancelled'], true)) {
            return back()->with('error', 'قرارداد امضا شده یا لغو شده قابل بروزرسانی نیست.');
        }

        $template = $contract->template;
        $entity = \Modules\ContractForge\Services\ContractSubjectResolver::forContractSafe($contract);

        if (!$template || !$entity) {
            return back()->with('error', 'قالب قرارداد یا موجودیت مرتبط یافت نشد.');
        }

        try {
            $blocks = $template->blocks ?: [];

            if (!empty($blocks)) {
                $renderedBody = ContractEngine::renderBlocks($blocks, $entity);
            } else {
                $renderedBody = TokenResolver::resolve($template->body ?? '', $entity);
            }

            if (!empty($template->css_style)) {
                $renderedBody = "<style>{$template->css_style}</style>\n" . $renderedBody;
            }

            $title = ContractEngine::buildContractTitle($template, $entity);

            $contract->update([
                'blocks_data' => $blocks,
                'rendered_body' => $renderedBody,
                'title' => $title,
            ]);

            return back()->with('success', 'محتوای قرارداد بر اساس آخرین تغییرات اطلاعات موجودیت و قالب قرارداد بروزرسانی شد.');
        } catch (\Exception $e) {
            return back()->with('error', 'خطا در بروزرسانی قرارداد: ' . $e->getMessage());
        }
    }
}

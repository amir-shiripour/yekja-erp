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
use Spatie\Browsershot\Browsershot;

class ContractController extends Controller
{
    /**
     * Statuses where the contract can still be signed or cancelled.
     */
    public const SIGNABLE_STATUSES = ['draft', 'active', 'pending_signature'];

    public function index(Request $request)
    {
        $query = Contract::with(['template', 'client', 'user']);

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
        return view('contractforge::user.contracts.index', compact('contracts'));
    }

    public function show(Contract $contract, ContractSigningService $signingService)
    {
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

        if ($user->can('contractforge.view')) {
            return;
        }

        if ((int) $contract->user_id === (int) $user->id && in_array($contract->status, ['active', 'pending_signature', 'signed'], true)) {
            return;
        }

        $entity = \Modules\ContractForge\Services\ContractSubjectResolver::forContractSafe($contract);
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

            // Match exact core statement PDF settings
            if (PHP_OS_FAMILY === 'Windows') {
                $browsershot->setNodeBinary('C:\\Program Files\\nodejs\\node.exe')
                    ->setNpmBinary('C:\\Program Files\\nodejs\\npm.cmd')
                    ->setChromePath('C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe');
            } else {
                $browsershot->noSandbox()
                    ->setOption('args', ['--disable-web-security'])
                    ->setNodeModulePath(base_path('node_modules'))
                    ->setChromePath('/usr/bin/google-chrome');
            }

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
        } catch (\Exception $e) {
            return back()->with('error', 'خطا در تولید PDF: ' . $e->getMessage());
        }
    }

    public function sign(Contract $contract)
    {
        if (! in_array($contract->status, self::SIGNABLE_STATUSES, true)) {
            return back()->with('error', 'این قرارداد در وضعیت فعلی قابل امضا نیست.');
        }

        $contract->update([
            'status' => 'signed',
            'signed_at' => now(),
        ]);

        // Same flat token payload as every other contract event (never pass the
        // model itself: it would end up serialized inside the workflow context).
        app(\Modules\ContractForge\Services\ContractWorkflowService::class)
            ->fireForContract(\Modules\ContractForge\Services\ContractWorkflowService::EVENT_CONTRACT_SIGNED, $contract);

        return back()->with('success', 'قرارداد با موفقیت به عنوان امضا شده ثبت شد.');
    }

    public function sendToSign(Contract $contract)
    {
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
        $contract->delete();
        return redirect()->route('user.contracts.index')
            ->with('success', 'قرارداد با موفقیت حذف شد.');
    }

    public function generateManual(Request $request)
    {
        $availableTypes = array_keys(ContractModuleHelper::getAvailableEntityTypes());

        $request->validate([
            'template_id'    => 'required|exists:contract_templates,id',
            'entity_id'      => 'required|integer|min:1',
            'entity_type'    => 'required|string|in:' . implode(',', $availableTypes ?: ['none']),
            'initial_status' => 'nullable|in:draft,active',
        ]);

        $template = ContractTemplate::findOrFail($request->template_id);

        // Every branch resolves through a tenant-aware model, so a manager can
        // never issue a contract for an entity outside their own tenant.
        $entity = match ($request->entity_type) {
            'user' => \App\Models\User::query()->findOrFail($request->entity_id),
            'treatment_plan' => ContractModuleHelper::isModuleActive('Booking')
                ? \Modules\Booking\App\Models\TreatmentPlan::query()->findOrFail($request->entity_id)
                : null,
            'field_service_technician' => ContractModuleHelper::isModuleActive('FieldService')
                ? \Modules\FieldService\App\Models\Technician::query()->findOrFail($request->entity_id)
                : null,
            default => null,
        };

        if (! $entity) {
            return back()->with('error', 'موجودیت نامعتبر است یا ماژول مرتبط غیرفعال می‌باشد.');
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

            $title = $template->name . ' - ' . (method_exists($entity, 'getContractTitle') ? $entity->getContractTitle() : '');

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

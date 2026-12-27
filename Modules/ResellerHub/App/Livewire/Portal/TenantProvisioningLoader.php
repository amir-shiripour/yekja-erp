<?php

namespace Modules\ResellerHub\App\Livewire\Portal;

use App\Models\Tenant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\ResellerHub\App\Jobs\ProvisionTenantJob;

#[Layout('layouts.guest')]
class TenantProvisioningLoader extends Component
{
    public int $tenantId = 0;
    public int $progress = 15;
    public string $step = 'init';
    public string $message = 'در حال راه‌اندازی و تخصیص زیردامنه سامانه...';
    public bool $completed = false;
    public ?string $redirectUrl = null;

    public function mount(?int $tenant = null)
    {
        $this->tenantId = $tenant ?: (int)request()->query('tenant', 0);

        if (!$this->tenantId) {
            $user = Auth::user();
            if ($user && $user->tenant_id) {
                $this->tenantId = (int)$user->tenant_id;
            }
        }

        if (!$this->tenantId) {
            return redirect()->route('login', ['intent' => 'signup']);
        }

        $cached = Cache::get("tenant_provisioning_progress_{$this->tenantId}");
        if (!$cached) {
            // Dispatch provisioning job if not already initiated; with the
            // sync queue driver it can finish inline, so re-read afterwards.
            ProvisionTenantJob::dispatch($this->tenantId);
            $cached = Cache::get("tenant_provisioning_progress_{$this->tenantId}");
        }
        if ($cached) {
            $this->progress = (int)($cached['progress'] ?? 15);
            $this->step = (string)($cached['step'] ?? 'init');
            $this->message = (string)($cached['message'] ?? 'در حال آماده‌سازی سامانه...');
            $this->redirectUrl = $cached['redirect_url'] ?? null;
            $this->completed = !empty($cached['completed']);
        }

        // Skip the animation only when provisioning truly completed; order
        // settlement activates the tenant earlier, so isActive() alone
        // would hide the loader on every fresh purchase.
        $tenantModel = Tenant::find($this->tenantId);
        if ($tenantModel && $tenantModel->isActive() && $tenantModel->hasCompletedProvisioning()) {
            $this->progress = 100;
            $this->completed = true;
            $this->message = 'سامانه شما با موفقیت آماده شد!';
            $this->redirectUrl = $this->completionRedirectUrl();
        }
    }

    /**
     * The workspace dashboard lives in its own session; the splash page must
     * go through the authenticated handoff bridge, never straight to the
     * dashboard (which would bounce the user to the login page).
     */
    protected function completionRedirectUrl(): string
    {
        $enterUrl = route('portal.post-payment.enter', ['tenant' => $this->tenantId]);

        return route('splash.registered', ['redirect_url' => $enterUrl]);
    }

    #[On('echo-private:tenants.{tenantId},TenantProvisioningProgress')]
    public function onProgressUpdated($payload)
    {
        if (!empty($payload['progress'])) {
            $this->progress = (int)$payload['progress'];
        }
        if (!empty($payload['step'])) {
            $this->step = (string)$payload['step'];
        }
        if (!empty($payload['message'])) {
            $this->message = (string)$payload['message'];
        }
        if (!empty($payload['redirect_url'])) {
            $this->redirectUrl = (string)$payload['redirect_url'];
        }
        if ($this->progress >= 100 || !empty($payload['completed'])) {
            $this->completed = true;
            $this->redirectUrl = $this->completionRedirectUrl();
        }
    }

    public function checkProgress()
    {
        $cached = Cache::get("tenant_provisioning_progress_{$this->tenantId}");
        if ($cached) {
            $this->progress = (int)($cached['progress'] ?? $this->progress);
            $this->step = (string)($cached['step'] ?? $this->step);
            $this->message = (string)($cached['message'] ?? $this->message);
            if (!empty($cached['redirect_url'])) {
                $this->redirectUrl = (string)$cached['redirect_url'];
            }
            if (!empty($cached['completed'])) {
                $this->completed = true;
            }
        }

        $tenantModel = Tenant::find($this->tenantId);
        if (($tenantModel && $tenantModel->isActive() && $tenantModel->hasCompletedProvisioning())
            || $this->progress >= 100
            || $this->completed) {
            $this->progress = 100;
            $this->completed = true;
            $this->message = 'سامانه شما با موفقیت آماده شد!';
            $this->redirectUrl = $this->completionRedirectUrl();
        }
    }

    public function render()
    {
        return view('resellerhub::livewire.portal.tenant-provisioning-loader');
    }
}

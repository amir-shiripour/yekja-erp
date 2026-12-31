<?php

namespace App\Auth;

use App\Models\User;
use App\Support\MobileNumber;
use App\Tenancy\Scopes\TenantUserScope;
use App\Tenancy\TenantRoleBoundary;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\ResellerHub\App\Services\Portal\WorkspaceRegistrationService;
use Spatie\Permission\Models\Role;
use Throwable;

/**
 * One place that creates a self-service account and its workspace.
 *
 * Both the unified OTP sign-up and the classic /register form call this
 * service. Without ResellerHub (single tenant install) the account is still
 * created and the caller decides where to redirect. With ResellerHub the
 * workspace is created before the user is logged in, so a failed provisioning
 * never leaves a half-made account behind.
 */
class SignupService
{
    public function workspaceAvailable(): bool
    {
        $class = WorkspaceRegistrationService::class;

        if (!class_exists($class)) {
            return false;
        }

        try {
            return app($class)->isAvailable();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Create the user, assign the signup role and store custom fields in one
     * database transaction.
     *
     * @param  array{name: string, mobile?: ?string, email: string, password?: ?string, tenant_id?: ?int}  $attributes
     * @param  array<string, mixed>  $customFields
     */
    public function createAccount(array $attributes, ?Role $role = null, array $customFields = []): User
    {
        return DB::transaction(function () use ($attributes, $role, $customFields) {
            $tenantId = $attributes['tenant_id'] ?? null;
            $boundary = app(TenantRoleBoundary::class);

            // Public sign-up may only ever receive a boundary-safe role. A
            // tenant-bound account must never carry a platform-only role, and
            // platform-only roles (including the shared ceiling "admin") are
            // not self-service registration roles at all.
            if ($role) {
                if (!$boundary->isPublicRegistrationRole((string) $role->name)) {
                    throw new \InvalidArgumentException('Role is not allowed for public registration.');
                }

                if ($tenantId !== null && $boundary->isPlatformOnlyRole((string) $role->name)) {
                    throw new \InvalidArgumentException('Platform role cannot be assigned to a workspace member.');
                }
            }

            $generatedPassword = empty($attributes['password']);

            $user = User::create([
                'name' => trim((string) $attributes['name']),
                'mobile' => $attributes['mobile'] ?? null,
                'email' => $attributes['email'],
                'password' => $attributes['password'] ?? Hash::make(Str::random(40)),
                'tenant_id' => $tenantId,
            ]);

            // A generated password is unknown to its owner: they may set their
            // own password later from the profile without the current one.
            if ($generatedPassword) {
                $user->forceFill(['password_generated' => true])->save();
            }

            // Direct workspace sign-up starts with no role: provisioning then
            // gives the user the "admin" role inside the new workspace.
            if ($role) {
                $user->assignRole($role);
            }

            foreach ($customFields as $fieldName => $value) {
                $user->customValues()->create([
                    'field_name' => $fieldName,
                    'field_value' => is_array($value) ? json_encode($value) : $value,
                ]);
            }

            return $user;
        });
    }

    /**
     * Create a mobile-only account with a random password and placeholder
     * e-mail. Shared by OTP sign-up and the checkout identity gate so both
     * entry points create exactly the same account shape.
     */
    public function createMobileAccount(string $name, string $mobile, ?Role $role = null): User
    {
        $mobile = MobileNumber::normalize($mobile);

        return $this->createAccount([
            'name' => trim($name),
            'mobile' => $mobile,
            'email' => $this->placeholderEmail($mobile),
        ], $role);
    }

    /**
     * Create the tenant/sub-account for a fresh account. Returns the URL to
     * continue the journey, or null when provisioning failed or is unavailable.
     */
    public function provisionWorkspace(User $user): ?string
    {
        if (!$this->workspaceAvailable()) {
            return null;
        }

        $boundary = app(TenantRoleBoundary::class);

        if (!empty($user->tenant_id)
            || $boundary->isPlatformStaff($user)
            || $boundary->hasPlatformOnlyRole($user)
            || !$boundary->canBindToTenant($user, null)) {
            return null;
        }

        try {
            return app(WorkspaceRegistrationService::class)->register($user);
        } catch (Throwable $e) {
            Log::error('[signup] Workspace provisioning failed: ' . $e->getMessage(), [
                'user_id' => $user->id,
            ]);

            return null;
        }
    }

    /**
     * Remove an account when workspace provisioning failed, so the visitor can
     * retry the same phone number without a half-made user blocking it.
     */
    public function deleteAccount(User $user): void
    {
        try {
            DB::transaction(function () use ($user) {
                if (method_exists($user, 'syncRoles')) {
                    $user->syncRoles([]);
                }

                if (method_exists($user, 'customValues')) {
                    $user->customValues()->delete();
                }

                $user->delete();
            });
        } catch (Throwable $e) {
            Log::error('[signup] Account rollback failed: ' . $e->getMessage(), [
                'user_id' => $user->id,
            ]);
        }
    }

    /**
     * A deterministic placeholder e-mail for OTP-only accounts. If the plain
     * address is already taken by an unrelated record, a random suffix keeps
     * the unique index safe.
     */
    public function placeholderEmail(string $mobile): string
    {
        $mobile = MobileNumber::normalize($mobile);
        $base = $mobile . '@users.local';

        if (!$this->emailTaken($base)) {
            return $base;
        }

        for ($i = 0; $i < 5; $i++) {
            $candidate = $mobile . '.' . Str::lower(Str::random(6)) . '@users.local';

            if (!$this->emailTaken($candidate)) {
                return $candidate;
            }
        }

        return $mobile . '.' . Str::lower(Str::random(12)) . '@users.local';
    }

    protected function emailTaken(string $email): bool
    {
        return User::withoutGlobalScope(TenantUserScope::class)
            ->whereRaw('LOWER(email) = ?', [Str::lower($email)])
            ->exists();
    }
}

<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\MobileNumber;
use App\Tenancy\PlatformOperatorContext;
use App\Tenancy\Scopes\TenantUserScope;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Tenancy\TenantRoleBoundary;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Modules\Booking\App\Models\DoctorProfile;
use Modules\Booking\Entities\BookingSetting;
use Modules\Clients\Entities\Client;
use Modules\Market\App\Models\Order;
use Modules\ResellerHub\App\Models\Reseller;
use Nwidart\Modules\Facades\Module;
use Spatie\Permission\Traits\HasRoles;
use Modules\Booking\App\Models\DoctorMedia;
use Modules\Market\Traits\HasMarketVendor;
use Modules\Wallet\App\Traits\HasWallet;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use HasProfilePhoto;
    use Notifiable;
    use HasMarketVendor;
    use TwoFactorAuthenticatable;
    use HasRoles {
        hasPermissionTo as spatieHasPermissionTo;
    }
    use HasWallet;

    /**
     * Roles and permissions are shared rows in one database, so the system role
     * "admin" also carries platform permissions (resellerhub.*, modules.*, ...).
     * A user who belongs to a tenant is a workspace member: platform-only
     * permissions are denied for them on every host, even when a route or a
     * Blade check forgets its own guard. This is the single funnel every
     * authorization check goes through (`$user->can()`, `@can`, the `permission`
     * middleware, and Spatie's own gate hook).
     */
    public function hasPermissionTo($permission, $guardName = null): bool
    {
        // Fail closed first: a tenant-bound account that still carries a
        // platform-only role is corrupt and never gains any ability, not even
        // while an impersonation marker is present.
        if (!empty($this->tenant_id)
            && app(TenantRoleBoundary::class)->hasPlatformOnlyRole($this)) {
            return false;
        }

        if ($this->tenant_id
            && is_string($permission)
            && app(TenantRoleBoundary::class)->isPlatformModuleAbility($permission)
            && app(PlatformOperatorContext::class)->isImpersonatingOperator()) {
            return true;
        }

        if ($this->isWorkspaceMemberDenied($permission)) {
            return false;
        }

        return $this->spatieHasPermissionTo($permission, $guardName);
    }

    protected function isWorkspaceMemberDenied($permission): bool
    {
        if (empty($this->tenant_id)) {
            return false;
        }

        if ($permission instanceof \BackedEnum) {
            $permission = $permission->value;
        }

        if (!is_string($permission)) {
            return false;
        }

        $boundary = app(TenantRoleBoundary::class);

        // A tenant member can never carry a platform-only role. Fail closed on
        // a corrupted legacy row until the repair migration / role update runs.
        if ($boundary->hasPlatformOnlyRole($this)) {
            return true;
        }

        if ($boundary->isPlatformAbility($permission)) {
            return true;
        }

        // Platform-module pages are visible only to the platform operator
        // while impersonating a tenant (login-as from a super-admin).
        if ($boundary->isPlatformModuleAbility($permission)) {
            return !app(PlatformOperatorContext::class)->isImpersonatingOperator();
        }

        return false;
    }

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantUserScope());
    }

    /**
     * Stored mobile numbers always use the 09XXXXXXXXX form, so a login or
     * sign-up never misses an account because of spaces, +98 or Persian digits.
     */
    protected function mobile(): Attribute
    {
        return Attribute::make(
            set: static function ($value) {
                if ($value === null || trim((string) $value) === '') {
                    return null;
                }

                $normalized = MobileNumber::normalize((string) $value);

                return $normalized !== '' ? $normalized : $value;
            }
        );
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'mobile',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'remember_token_issued_at' => 'datetime',
        'password' => 'hashed',
        'password_generated' => 'boolean',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
    ];

    /**
     * The clients that belong to the user.
     */
    public function clients()
    {
        return $this->belongsToMany(Client::class, 'client_user', 'user_id', 'client_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }


    public function customValues()
    {
        return $this->hasMany(\App\Models\UserCustomValue::class);
    }

    // Relationships and accessors for market vendor are loaded via HasMarketVendor trait.


    public function superiors()
    {
        return $this->belongsToMany(User::class, 'user_relationships', 'user_id', 'related_user_id')
            ->withPivot('relation_type')
            ->withTimestamps();
    }


    public function subordinates()
    {
        return $this->belongsToMany(User::class, 'user_relationships', 'related_user_id', 'user_id')
            ->withPivot('relation_type')
            ->withTimestamps();
    }

    /**
     * Get the default profile photo URL if no profile photo has been uploaded.
     *
     * @return string
     */
    protected function defaultProfilePhotoUrl()
    {
        /*
        $name = trim(collect(explode(' ', $this->name))->map(function ($segment) {
            return mb_substr($segment, 0, 1);
        })->join(' '));

        return 'https://ui-avatars.com/api/?name='.urlencode($name).'&color=7F9CF5&background=EBF4FF';
        */
        return asset('img/profile-sir.png');
    }

    public function profile(): HasOne
    {
        return $this->hasOne(DoctorProfile::class, 'user_id');

    }

    public function canAccessDoctorTab(): bool
    {
        if (!Module::has('Booking') || !Module::isEnabled('Booking')) {
            return false;
        }

        if ($this->hasRole('doctor')) {
            return true;
        }

        try {
            if (!class_exists(BookingSetting::class)) {
                return false;
            }

            $settings = BookingSetting::current();
            if (!$settings) {
                return false;
            }

            $rolesInput = $settings->allowed_roles;
            if (is_string($rolesInput)) {
                $decoded = json_decode($rolesInput, true);
                $rolesInput = is_array($decoded) ? $decoded : preg_split('/\s*,\s*/', trim($rolesInput), -1, PREG_SPLIT_NO_EMPTY);
            }

            if (!is_array($rolesInput) || empty($rolesInput)) {
                return false;
            }

            $roleIds = [];
            $roleNames = [];
            foreach ($rolesInput as $v) {
                if (is_numeric($v) && (int)$v > 0) {
                    $roleIds[] = (int)$v;
                } elseif (is_string($v) && trim($v) !== '') {
                    $roleNames[] = trim($v);
                }
            }

            if (empty($roleIds) && empty($roleNames)) {
                return false;
            }

            return $this->roles->contains(function ($role) use ($roleIds, $roleNames) {
                return in_array((int)$role->id, $roleIds, true) || in_array($role->name, $roleNames, true);
            });
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function doctorMedia()
    {
        return $this->hasMany(DoctorMedia::class, 'user_id', 'id');
    }

    public function reseller(): HasOne
    {
        return $this->hasOne(Reseller::class, 'user_id');
    }
}

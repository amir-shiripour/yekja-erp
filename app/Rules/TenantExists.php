<?php

declare(strict_types=1);

namespace App\Rules;

use App\Tenancy\TenantManager;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TenantExists implements ValidationRule
{
    protected static array $hasColumnCache = [];

    public function __construct(
        protected string $table,
        protected string $column = 'id',
        protected bool $allowNullTenant = false
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $query = DB::table($this->table)->where($this->column, $value);

        if (!isset(static::$hasColumnCache[$this->table])) {
            static::$hasColumnCache[$this->table] = Schema::hasColumn($this->table, 'tenant_id');
        }

        if (static::$hasColumnCache[$this->table]) {
            /** @var TenantManager $tenantManager */
            $tenantManager = app(TenantManager::class);

            if ($tenantManager->hasTenant()) {
                $tenantId = $tenantManager->getTenantId();
                if ($this->allowNullTenant) {
                    $query->where(function ($q) use ($tenantId) {
                        $q->where('tenant_id', $tenantId)
                          ->orWhereNull('tenant_id');
                    });
                } else {
                    $query->where('tenant_id', $tenantId);
                }
            } else {
                $query->whereNull('tenant_id');
            }
        }

        if (!$query->exists()) {
            $fail(__('validation.exists', ['attribute' => $attribute]));
        }
    }
}

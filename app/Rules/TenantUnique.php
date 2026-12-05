<?php

declare(strict_types=1);

namespace App\Rules;

use App\Tenancy\TenantManager;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TenantUnique implements ValidationRule
{
    protected static array $hasColumnCache = [];

    public function __construct(
        protected string $table,
        protected string $column,
        protected mixed $ignoreId = null,
        protected string $idColumn = 'id'
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $query = DB::table($this->table)->where($this->column, $value);

        if ($this->ignoreId !== null) {
            $query->where($this->idColumn, '!=', $this->ignoreId);
        }

        if (!isset(static::$hasColumnCache[$this->table])) {
            static::$hasColumnCache[$this->table] = Schema::hasColumn($this->table, 'tenant_id');
        }

        if (static::$hasColumnCache[$this->table]) {
            /** @var TenantManager $tenantManager */
            $tenantManager = app(TenantManager::class);

            if ($tenantManager->hasTenant()) {
                $query->where('tenant_id', $tenantManager->getTenantId());
            } else {
                $query->whereNull('tenant_id');
            }
        }

        if ($query->exists()) {
            $fail(__('validation.unique', ['attribute' => $attribute]));
        }
    }
}

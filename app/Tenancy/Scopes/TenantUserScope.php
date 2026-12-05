<?php

declare(strict_types=1);

namespace App\Tenancy\Scopes;

use App\Tenancy\TenantManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Schema;

class TenantUserScope implements Scope
{
    protected static array $hasColumnCache = [];

    public function apply(Builder $builder, Model $model): void
    {
        /** @var TenantManager $tenantManager */
        $tenantManager = app(TenantManager::class);

        if ($tenantManager->isBypassed() || !$tenantManager->hasTenant()) {
            return;
        }

        $table = $model->getTable();
        if (!isset(static::$hasColumnCache[$table])) {
            static::$hasColumnCache[$table] = Schema::hasColumn($table, 'tenant_id');
        }

        if (!static::$hasColumnCache[$table]) {
            return;
        }

        $builder->where($model->qualifyColumn('tenant_id'), $tenantManager->getTenantId());
    }

    public function extend(Builder $builder): void
    {
        $builder->macro('withoutTenancy', function (Builder $builder) {
            return $builder->withoutGlobalScope(TenantUserScope::class);
        });
    }
}

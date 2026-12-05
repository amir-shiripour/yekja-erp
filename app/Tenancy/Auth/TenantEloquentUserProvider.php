<?php

declare(strict_types=1);

namespace App\Tenancy\Auth;

use App\Tenancy\Scopes\TenantUserScope;
use Illuminate\Auth\EloquentUserProvider;

class TenantEloquentUserProvider extends EloquentUserProvider
{
    /**
     * Get a new query builder for the model instance without TenantUserScope
     * so authentication hydration works across central, super-admin, and tenant contexts.
     */
    protected function newModelQuery($model = null)
    {
        return parent::newModelQuery($model)->withoutGlobalScope(TenantUserScope::class);
    }
}

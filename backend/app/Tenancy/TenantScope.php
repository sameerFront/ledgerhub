<?php

namespace App\Tenancy;

use App\Tenancy\Exceptions\NoCurrentTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Limits every query to the current tenant. Without one the query throws
 * ({@see NoCurrentTenant}); it never falls back to "all tenants".
 */
class TenantScope implements Scope
{
    /**
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where($model->qualifyColumn('tenant_id'), app(CurrentTenant::class)->getOrFail()->id);
    }
}

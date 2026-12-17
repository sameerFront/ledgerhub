<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use App\Tenancy\CurrentTenant;
use App\Tenancy\Exceptions\TenantMismatch;
use App\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * For every model whose table has a `tenant_id` column:
 * - queries only see the current tenant's rows;
 * - new rows get the current tenant's id;
 * - writing another tenant's row throws.
 *
 * @property int $tenant_id
 *
 * @phpstan-require-extends Model
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (self $model): void {
            $model->tenant_id ??= $model->defaultTenantId();
            $model->assertOwnedByCurrentTenant();
        });

        static::updating(function (self $model): void {
            if ($model->isDirty('tenant_id')) {
                throw new TenantMismatch($model);
            }

            $model->assertOwnedByCurrentTenant();
        });

        static::deleting(fn (self $model) => $model->assertOwnedByCurrentTenant());
    }

    public function initializeBelongsToTenant(): void
    {
        $this->mergeCasts(['tenant_id' => 'integer']);
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * The only way to query across companies. Keep it rare and easy to grep for.
     *
     * @param  Builder<static>  $query
     */
    public function scopeWithoutTenancy(Builder $query): void
    {
        $query->withoutGlobalScope(TenantScope::class);
    }

    /**
     * Tenant for a new row that wasn't given one explicitly.
     */
    protected function defaultTenantId(): ?int
    {
        return app(CurrentTenant::class)->getOrFail()->id;
    }

    /**
     * Saves and deletes don't go through global scopes, so check the instance.
     * Without a current tenant the row came from an explicit withoutTenancy().
     */
    protected function assertOwnedByCurrentTenant(): void
    {
        $currentId = app(CurrentTenant::class)->id();

        if ($currentId !== null && $this->tenant_id !== $currentId) {
            throw new TenantMismatch($this);
        }
    }
}

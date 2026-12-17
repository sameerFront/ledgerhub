<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Tenancy\CurrentTenant;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

/**
 * Audit log entry, visible only inside its company.
 *
 * Entries without a company exist (a failed login, a sign-up): they are stored
 * with a null tenant_id, which no company can see.
 */
class Activity extends SpatieActivity
{
    use BelongsToTenant;

    /**
     * Login, logout and profile changes happen outside a company, so they are
     * filed under the one the person is working in.
     */
    protected function defaultTenantId(): ?int
    {
        $causer = $this->causer;

        return app(CurrentTenant::class)->id()
            ?? ($causer instanceof User ? $causer->current_tenant_id : null);
    }
}

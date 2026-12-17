<?php

namespace App\Tenancy\Exceptions;

use LogicException;

/**
 * Tenant-owned data was touched without a current tenant. This is a bug, so it
 * fails loudly instead of quietly returning every company's rows.
 */
class NoCurrentTenant extends LogicException
{
    public function __construct()
    {
        parent::__construct('No current tenant is set. Use the "tenant" middleware, CurrentTenant::run(), or an explicit withoutTenancy() query.');
    }
}

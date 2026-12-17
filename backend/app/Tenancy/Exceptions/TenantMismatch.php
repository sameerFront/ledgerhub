<?php

namespace App\Tenancy\Exceptions;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * A record of one company was about to be written while working for another.
 */
class TenantMismatch extends LogicException
{
    public function __construct(Model $model)
    {
        parent::__construct(sprintf('%s belongs to a different tenant than the current one.', $model::class));
    }
}

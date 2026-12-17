<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Tenancy\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the current tenant from users.current_tenant_id, re-checking membership
 * on every request. Runs after authentication and before route model binding
 * (see bootstrap/app.php), so bound models are already scoped.
 */
class ResolveTenant
{
    public function __construct(private readonly CurrentTenant $currentTenant) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        $tenant = $user?->activeTenant();

        abort_if($tenant === null, Response::HTTP_FORBIDDEN, __('tenancy.no_active_company'));

        $this->currentTenant->set($tenant);

        return $next($request);
    }
}

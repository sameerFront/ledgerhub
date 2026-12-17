<?php

use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');

/**
 * Sign in through the SPA as a member of the tenant, working in it.
 * An existing membership is updated to the given role.
 */
function actingInTenant(User $user, Tenant $tenant, TenantRole $role = TenantRole::Owner): TestCase
{
    $user->tenants()->syncWithoutDetaching([$tenant->id => ['role' => $role]]);
    $user->switchTo($tenant);

    return test()->actingAs($user, 'web')->fromSpa();
}

/**
 * Run the callback with the tenant set, as a request of one of its members would.
 *
 * @template TReturn
 *
 * @param  callable(): TReturn  $callback
 * @return TReturn
 */
function inTenant(Tenant $tenant, callable $callback): mixed
{
    return app(CurrentTenant::class)->run($tenant, $callback);
}

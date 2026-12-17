<?php

use App\Enums\Permission;
use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\CurrentTenant;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['api', 'auth:sanctum', 'tenant'])
        ->get('/api/test-tenant', fn (CurrentTenant $current) => ['id' => $current->id()]);
});

it('works in the company the user selected', function () {
    [$first, $second] = Tenant::factory()->count(2)->create()->all();
    $user = User::factory()->memberOf($first)->memberOf($second, TenantRole::Viewer)->create();

    $this->actingAs($user, 'web')->fromSpa()->getJson('/api/test-tenant')
        ->assertOk()
        ->assertExactJson(['id' => $second->id]);
});

it('rejects guests before looking for a company', function () {
    $this->fromSpa()->getJson('/api/test-tenant')->assertUnauthorized();
});

it('forbids users without a company', function () {
    $this->actingAs(User::factory()->create(), 'web')->fromSpa()->getJson('/api/test-tenant')
        ->assertForbidden()
        ->assertJsonPath('message', __('tenancy.no_active_company'));
});

it('forbids a selected company the user is not a member of', function () {
    $user = User::factory()->create();
    $user->switchTo(Tenant::factory()->create());

    $this->actingAs($user, 'web')->fromSpa()->getJson('/api/test-tenant')->assertForbidden();
});

it('locks a removed member out on the next request', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->memberOf($tenant)->create();
    $tenant->users()->detach($user);

    $this->actingAs($user->fresh(), 'web')->fromSpa()->getJson('/api/test-tenant')->assertForbidden();
});

it('grants permissions by the role in the current company only', function () {
    [$owned, $viewed] = Tenant::factory()->count(2)->create()->all();
    $user = User::factory()->memberOf($owned)->memberOf($viewed, TenantRole::Viewer)->create();
    $can = fn () => $user->can(Permission::ActivityView->value);

    expect(inTenant($owned, $can))->toBeTrue()
        ->and(inTenant($viewed, $can))->toBeFalse()
        ->and(inTenant(Tenant::factory()->create(), $can))->toBeFalse()
        ->and($can())->toBeFalse();
});

it('maps roles to permissions', function (TenantRole $role, array $expected) {
    expect($role->permissions())->toBe($expected);
})->with([
    'owner' => [TenantRole::Owner, Permission::cases()],
    'accountant' => [TenantRole::Accountant, [Permission::DashboardView, Permission::ActivityView]],
    'viewer' => [TenantRole::Viewer, [Permission::DashboardView]],
]);

it('selects the first company on login when the saved one is gone', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->memberOf($tenant)->create();
    $user->switchTo(Tenant::factory()->create());

    $this->fromSpa()->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('data.current_tenant.id', $tenant->id)
        ->assertJsonPath('data.current_tenant.role', 'owner');

    expect($user->fresh()->current_tenant_id)->toBe($tenant->id);
});

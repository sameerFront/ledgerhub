<?php

use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;

it('lists only my companies, with my role in each', function () {
    $acme = Tenant::factory()->create(['name' => 'Acme']);
    $baghdad = Tenant::factory()->create(['name' => 'Baghdad']);
    Tenant::factory()->create(['name' => 'Somebody else']);
    $user = User::factory()->memberOf($baghdad)->memberOf($acme, TenantRole::Viewer)->create();

    $this->actingAs($user, 'web')->fromSpa()->getJson('/api/tenants')
        ->assertOk()
        ->assertJsonPath('data.*.name', ['Acme', 'Baghdad'])
        ->assertJsonPath('data.*.role', ['viewer', 'owner']);
});

it('switches company and returns the permissions there', function () {
    [$owned, $viewed] = Tenant::factory()->count(2)->create()->all();
    $user = User::factory()->memberOf($viewed, TenantRole::Viewer)->memberOf($owned)->create();

    $this->actingAs($user, 'web')->fromSpa()->postJson("/api/tenants/{$viewed->id}/switch")
        ->assertOk()
        ->assertJsonPath('data.current_tenant.id', $viewed->id)
        ->assertJsonPath('data.permissions', ['dashboard.view']);

    expect($user->fresh()->current_tenant_id)->toBe($viewed->id);
});

it('cannot switch to a company the user does not belong to', function () {
    $mine = Tenant::factory()->create();
    $user = User::factory()->memberOf($mine)->create();
    $http = $this->actingAs($user, 'web')->fromSpa();

    $http->postJson('/api/tenants/'.Tenant::factory()->create()->id.'/switch')->assertNotFound();
    $http->postJson('/api/tenants/999999/switch')->assertNotFound();

    expect($user->fresh()->current_tenant_id)->toBe($mine->id);
});

it('lets a user without a current company choose one', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->memberOf($tenant)->create();
    $user->forceFill(['current_tenant_id' => null])->save();

    $this->actingAs($user, 'web')->fromSpa()->postJson("/api/tenants/{$tenant->id}/switch")->assertOk();
});

it('rejects guests', function (string $method, string $uri) {
    $this->fromSpa()->json($method, $uri)->assertUnauthorized();
})->with([['GET', '/api/tenants'], ['POST', '/api/tenants/1/switch'], ['GET', '/api/tenant'], ['PUT', '/api/tenant']]);

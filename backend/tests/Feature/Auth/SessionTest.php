<?php

use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;

it('issues the CSRF cookie for the SPA', function () {
    $this->fromSpa()->get('/sanctum/csrf-cookie')
        ->assertNoContent()
        ->assertCookie('XSRF-TOKEN');
});

it('returns 401 for guests asking for the current user', function () {
    $this->fromSpa()->getJson('/api/user')->assertUnauthorized();
});

it('returns the current user resource', function () {
    $tenant = Tenant::factory()->create(['currency' => 'IQD', 'tax_rate' => 1500]);
    $user = User::factory()->memberOf($tenant, TenantRole::Accountant)->create();

    $this->actingAs($user, 'web')
        ->fromSpa()
        ->getJson('/api/user')
        ->assertOk()
        ->assertExactJson(['data' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            'avatar_url' => null,
            'created_at' => $user->created_at?->toIso8601String(),
            'current_tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'currency' => 'IQD',
                'tax_rate' => 1500,
                'logo_url' => null,
                'role' => 'accountant',
            ],
            'permissions' => ['dashboard.view', 'activity.view'],
        ]]);
});

it('returns no permissions without a company', function () {
    $this->actingAs(User::factory()->create(), 'web')
        ->fromSpa()
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('data.current_tenant', null)
        ->assertJsonPath('data.permissions', []);
});

it('logs out and invalidates the session', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'web');

    $this->fromSpa()->postJson('/api/logout')->assertNoContent();

    $this->assertGuest('web');

    app('auth')->forgetGuards();
    $this->fromSpa()->getJson('/api/user')->assertUnauthorized();
});

it('requires authentication to log out', function () {
    $this->fromSpa()->postJson('/api/logout')->assertUnauthorized();
});

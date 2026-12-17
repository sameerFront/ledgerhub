<?php

use App\Actions\Tenancy\CreateTenant;
use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('creates a company owned by the user and switches to it', function () {
    $user = User::factory()->create();

    $tenant = app(CreateTenant::class)->handle($user, ['name' => 'Acme Studio']);

    expect($tenant->slug)->toBe('acme-studio')
        ->and($tenant->currency)->toBe('USD')
        ->and($tenant->tax_rate)->toBe(0)
        ->and($user->roleIn($tenant))->toBe(TenantRole::Owner)
        ->and($user->fresh()->current_tenant_id)->toBe($tenant->id);
});

it('always finds a unique slug', function (string $name) {
    $user = User::factory()->create();
    $slugs = collect(range(1, 3))->map(fn () => app(CreateTenant::class)->handle($user, ['name' => $name])->slug);

    expect($slugs->filter()->unique())->toHaveCount(3);
})->with(['Acme Studio', 'شركة بغداد', '🚀']);

it('seeds demo companies with a different role per company, and can run twice', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(count(DatabaseSeeder::DEMO_USERS))
        ->and(Tenant::count())->toBe(count(DatabaseSeeder::DEMO_TENANTS));

    foreach (DatabaseSeeder::DEMO_TENANTS as $demo) {
        $tenant = Tenant::query()->where('name', $demo['name'])->sole();

        expect($tenant->users)->toHaveCount(count($demo['members']));

        foreach ($demo['members'] as $email => $role) {
            expect(User::query()->where('email', $email)->sole()->roleIn($tenant))->toBe($role);
        }
    }
});

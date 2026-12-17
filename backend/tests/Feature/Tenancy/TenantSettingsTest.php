<?php

use App\Actions\Tenancy\UpdateTenantLogo;
use App\Enums\TenantRole;
use App\Http\Requests\Tenancy\UpdateTenantLogoRequest;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(UpdateTenantLogo::DISK);
    $this->tenant = Tenant::factory()->create(['name' => 'Old name']);
    $this->user = User::factory()->create();
});

$payload = fn (array $overrides = []) => ['name' => 'New name', 'currency' => 'IQD', 'tax_rate' => 1550, ...$overrides];

it('shows the settings to every member', function (TenantRole $role) {
    actingInTenant($this->user, $this->tenant, $role)->getJson('/api/tenant')
        ->assertOk()
        ->assertJsonPath('data.name', 'Old name')
        ->assertJsonPath('data.role', $role->value);
})->with(TenantRole::cases());

it('lets an owner update only their current company', function () use ($payload) {
    $other = Tenant::factory()->create(['name' => 'Untouched']);

    actingInTenant($this->user, $this->tenant)->putJson('/api/tenant', $payload(['id' => $other->id, 'slug' => 'hacked']))
        ->assertOk()
        ->assertJsonPath('data.name', 'New name')
        ->assertJsonPath('data.currency', 'IQD')
        ->assertJsonPath('data.tax_rate', 1550)
        ->assertJsonPath('data.slug', $this->tenant->slug);

    expect($this->tenant->fresh()->name)->toBe('New name')
        ->and($other->fresh()->name)->toBe('Untouched');
});

it('forbids changes by anyone but an owner', function (TenantRole $role) use ($payload) {
    $http = actingInTenant($this->user, $this->tenant, $role);

    $http->putJson('/api/tenant', $payload())->assertForbidden();
    $http->postJson('/api/tenant/logo', ['logo' => UploadedFile::fake()->image('logo.png')])->assertForbidden();
    $http->deleteJson('/api/tenant/logo')->assertForbidden();

    expect($this->tenant->fresh()->name)->toBe('Old name');
})->with([TenantRole::Accountant, TenantRole::Viewer]);

it('validates the settings', function (array $overrides, string $field) use ($payload) {
    actingInTenant($this->user, $this->tenant)->putJson('/api/tenant', $payload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'unknown currency' => [['currency' => 'XXX'], 'currency'],
    'fractional tax rate' => [['tax_rate' => 15.5], 'tax_rate'],
    'negative tax rate' => [['tax_rate' => -1], 'tax_rate'],
    'tax rate above 100%' => [['tax_rate' => 10001], 'tax_rate'],
]);

it('replaces and removes the logo', function () {
    $disk = Storage::disk(UpdateTenantLogo::DISK);
    $http = actingInTenant($this->user, $this->tenant);

    $http->postJson('/api/tenant/logo', ['logo' => UploadedFile::fake()->image('first.png')])
        ->assertOk()
        ->assertJsonPath('data.logo_url', fn (string $url) => str_contains($url, '/storage/logos/'));
    $first = $this->tenant->fresh()->logo_path;
    $disk->assertExists($first);

    $http->postJson('/api/tenant/logo', ['logo' => UploadedFile::fake()->image('second.png')])->assertOk();
    $second = $this->tenant->fresh()->logo_path;
    $disk->assertMissing($first);
    $disk->assertExists($second);

    $http->deleteJson('/api/tenant/logo')->assertOk()->assertJsonPath('data.logo_url', null);
    $http->deleteJson('/api/tenant/logo')->assertOk();
    $disk->assertMissing($second);
});

it('rejects files that are not a reasonable image', function (Closure $file) {
    actingInTenant($this->user, $this->tenant)->postJson('/api/tenant/logo', ['logo' => $file()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('logo');
})->with([
    'nothing' => [fn () => null],
    'pdf' => [fn () => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf')],
    'svg' => [fn () => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')],
    'too large' => [fn () => UploadedFile::fake()->image('logo.png')->size(UpdateTenantLogoRequest::MAX_KILOBYTES + 1)],
]);

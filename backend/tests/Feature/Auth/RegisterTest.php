<?php

use App\Actions\Tenancy\CreateTenant;
use App\Enums\Permission;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;

$payload = fn (array $overrides = []) => [
    'name' => 'Sara Ahmed',
    'company_name' => 'Sara Trading',
    'email' => 'sara@example.com',
    'password' => 'password123',
    'password_confirmation' => 'password123',
    ...$overrides,
];

it('registers a user, logs them in and returns the user resource', function () use ($payload) {
    Event::fake([Registered::class]);

    $this->fromSpa()->postJson('/api/register', $payload())
        ->assertCreated()
        ->assertExactJsonStructure(['data' => ['id', 'name', 'email', 'email_verified_at', 'avatar_url', 'created_at', 'current_tenant', 'permissions']])
        ->assertJsonPath('data.email', 'sara@example.com')
        ->assertJsonPath('data.current_tenant.name', 'Sara Trading')
        ->assertJsonPath('data.current_tenant.role', 'owner')
        ->assertJsonPath('data.permissions', Permission::values());

    $user = User::where('email', 'sara@example.com')->firstOrFail();

    $this->assertAuthenticatedAs($user, 'web');
    expect(Hash::check('password123', $user->password))->toBeTrue();
    Event::assertDispatched(Registered::class, fn (Registered $event) => $event->user->is($user));
});

it('creates neither the user nor the company when one of them fails', function () use ($payload) {
    $this->mock(CreateTenant::class)->shouldReceive('handle')->andThrow(new RuntimeException('Boom'));

    $this->fromSpa()->postJson('/api/register', $payload())->assertServerError();

    expect(User::count())->toBe(0)->and(Tenant::count())->toBe(0);
    $this->assertGuest('web');
});

it('validates the registration payload', function (array $overrides, string $field) use ($payload) {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->fromSpa()->postJson('/api/register', $payload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    $this->assertGuest('web');
})->with([
    'missing name' => [['name' => ''], 'name'],
    'missing company name' => [['company_name' => ''], 'company_name'],
    'invalid email' => [['email' => 'not-an-email'], 'email'],
    'uppercase email' => [['email' => 'Sara@Example.com'], 'email'],
    'taken email' => [['email' => 'taken@example.com'], 'email'],
    'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
    'unconfirmed password' => [['password_confirmation' => 'different123'], 'password'],
]);

it('rejects session auth requests that are not from the SPA', function () use ($payload) {
    $this->postJson('/api/register', $payload())
        ->assertBadRequest()
        ->assertJsonPath('message', fn (string $message) => str_contains($message, 'stateful'));

    expect(User::count())->toBe(0);
});

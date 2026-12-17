<?php

use App\Models\Tenant;
use App\Models\User;

/**
 * Two companies, a record in each, and the Owner of company A signed in.
 *
 * @param  array{uri: string, create: Closure, payload: array<string, mixed>, routes?: Closure}  $resource
 */
function isolationScenario(array $resource): array
{
    ($resource['routes'] ?? fn () => null)();

    [$ours, $theirs] = Tenant::factory()->count(2)->create()->all();

    return [
        'own' => inTenant($ours, $resource['create']),
        'foreign' => inTenant($theirs, $resource['create']),
        'http' => actingInTenant(User::factory()->create(), $ours),
    ];
}

it('lists only records of the current company', function (array $resource) {
    ['own' => $own, 'http' => $http] = isolationScenario($resource);

    $http->getJson($resource['uri'])
        ->assertOk()
        ->assertJsonPath('data.*.id', [$own->getKey()]);
})->with('tenant-owned resources');

it('answers 404 for records of another company', function (array $resource, string $method) {
    ['foreign' => $foreign, 'http' => $http] = isolationScenario($resource);
    $before = $foreign->newQueryWithoutScopes()->findOrFail($foreign->getKey())->getRawOriginal();

    $http->json($method, "{$resource['uri']}/{$foreign->getKey()}", $method === 'PUT' ? $resource['payload'] : [])
        ->assertNotFound();

    expect($foreign->newQueryWithoutScopes()->find($foreign->getKey())?->getRawOriginal())->toBe($before);
})->with('tenant-owned resources')->with(['GET', 'PUT', 'DELETE']);

it('still reaches records of the own company', function (array $resource) {
    // Guards the 404s above: they must come from tenancy, not from a wrong URI.
    ['own' => $own, 'http' => $http] = isolationScenario($resource);
    $uri = "{$resource['uri']}/{$own->getKey()}";

    $http->getJson($uri)->assertOk();
    $http->putJson($uri, $resource['payload'])->assertOk();
    $http->deleteJson($uri)->assertSuccessful();
})->with('tenant-owned resources');

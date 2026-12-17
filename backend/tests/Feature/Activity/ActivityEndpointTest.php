<?php

use App\Enums\TenantRole;
use App\Models\Activity;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * An Owner with an empty log (factories log "created" entries).
 */
function freshOwner(): User
{
    $owner = User::factory()->memberOf(Tenant::factory()->create())->create(['name' => 'Ada Owner']);
    Activity::withoutTenancy()->delete();

    return $owner;
}

function logActivity(string $logName, string $event, ?User $causer = null, ?User $subject = null, ?Carbon $at = null): Activity
{
    $logger = activity($logName)->event($event)->withProperties(['ip' => '127.0.0.1']);

    $causer ? $logger->causedBy($causer) : $logger->causedByAnonymous();

    if ($subject) {
        $logger->performedOn($subject);
    }

    if ($at) {
        $logger->createdAt($at);
    }

    /** @var Activity */
    return $logger->log($event);
}

it('rejects guests', function () {
    $this->fromSpa()->getJson('/api/activity')->assertUnauthorized();
});

it('forbids users without the activity.view permission', function () {
    $this->actingAs(User::factory()->memberOf(Tenant::factory()->create(), TenantRole::Viewer)->create(), 'web')
        ->fromSpa()
        ->getJson('/api/activity')
        ->assertForbidden();
});

it('is available to owners and accountants', function (TenantRole $role) {
    $this->actingAs(User::factory()->memberOf(Tenant::factory()->create(), $role)->create(), 'web')
        ->fromSpa()
        ->getJson('/api/activity')
        ->assertOk();
})->with([TenantRole::Owner, TenantRole::Accountant]);

it('returns activity resources in a paginated collection', function () {
    $owner = freshOwner();
    $subject = User::factory()->create();
    Activity::withoutTenancy()->delete();
    $activity = logActivity('users', 'updated', $owner, $subject);

    $this->actingAs($owner, 'web')
        ->fromSpa()
        ->getJson('/api/activity')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [['id', 'log_name', 'event', 'description', 'subject_type', 'subject_id', 'causer', 'properties', 'changes', 'created_at']],
            'links' => ['first', 'last', 'prev', 'next'],
            'meta' => ['current_page', 'last_page', 'per_page', 'total'],
        ])
        ->assertJsonPath('data.0', [
            'id' => $activity->id,
            'log_name' => 'users',
            'event' => 'updated',
            'description' => 'updated',
            'subject_type' => 'User',
            'subject_id' => $subject->id,
            'causer' => ['id' => $owner->id, 'name' => 'Ada Owner'],
            'properties' => ['ip' => '127.0.0.1'],
            'changes' => [],
            'created_at' => $activity->created_at->toIso8601String(),
        ])
        ->assertJsonPath('meta.per_page', 15)
        ->assertJsonPath('meta.total', 1);
});

it('returns null causer and subject for anonymous entries of the company', function () {
    $owner = freshOwner();
    inTenant($owner->activeTenant(), fn () => logActivity('auth', 'login_failed'));

    $this->actingAs($owner, 'web')
        ->fromSpa()
        ->getJson('/api/activity')
        ->assertOk()
        ->assertJsonPath('data.0.causer', null)
        ->assertJsonPath('data.0.subject_type', null)
        ->assertJsonPath('data.0.subject_id', null);
});

it('lists the newest entries first', function () {
    $owner = freshOwner();
    $old = logActivity('auth', 'login', $owner, at: now()->subDays(2));
    $newest = logActivity('auth', 'logout', $owner, at: now());
    $middle = logActivity('auth', 'login', $owner, at: now()->subDay());

    $this->actingAs($owner, 'web')
        ->fromSpa()
        ->getJson('/api/activity')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$newest->id, $middle->id, $old->id]);
});

it('filters by causer, event and log name', function (array $query, array $expectedEvents) {
    $owner = freshOwner();
    $other = User::factory()->memberOf($owner->activeTenant())->create();
    Activity::withoutTenancy()->delete();

    logActivity('auth', 'login', $owner, at: now()->subMinutes(4));
    logActivity('auth', 'logout', $owner, at: now()->subMinutes(3));
    logActivity('auth', 'login', $other, at: now()->subMinutes(2));
    logActivity('users', 'updated', $owner, $other, at: now()->subMinute());

    $query = array_map(fn ($value) => $value === ':other' ? $other->id : $value, $query);

    $this->actingAs($owner, 'web')
        ->fromSpa()
        ->getJson('/api/activity?'.http_build_query(['filter' => $query]))
        ->assertOk()
        ->assertJsonPath('data.*.event', $expectedEvents);
})->with([
    'causer' => [['causer_id' => ':other'], ['login']],
    'event' => [['event' => 'login'], ['login', 'login']],
    'log name' => [['log_name' => 'users'], ['updated']],
    'combined' => [['log_name' => 'auth', 'event' => 'logout'], ['logout']],
]);

it('paginates with a custom page size', function () {
    $owner = freshOwner();
    foreach (range(1, 5) as $i) {
        logActivity('auth', 'login', $owner, at: now()->subMinutes($i));
    }

    $this->actingAs($owner, 'web')
        ->fromSpa()
        ->getJson('/api/activity?per_page=2&page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.total', 5)
        ->assertJsonPath('meta.last_page', 3);
});

it('validates the query parameters', function (array $query, string $error) {
    if (($query['filter']['causer_id'] ?? null) === ':outsider') {
        $query['filter']['causer_id'] = User::factory()->create()->id;
    }

    $this->actingAs(freshOwner(), 'web')
        ->fromSpa()
        ->getJson('/api/activity?'.http_build_query($query))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$error]);
})->with([
    'unknown causer' => [['filter' => ['causer_id' => 999999]], 'filter.causer_id'],
    'causer outside the company' => [['filter' => ['causer_id' => ':outsider']], 'filter.causer_id'],
    'non-integer causer' => [['filter' => ['causer_id' => 'abc']], 'filter.causer_id'],
    'event too long' => [['filter' => ['event' => str_repeat('a', 51)]], 'filter.event'],
    'unknown log name' => [['filter' => ['log_name' => 'billing']], 'filter.log_name'],
    'per_page too small' => [['per_page' => 0], 'per_page'],
    'per_page too large' => [['per_page' => 101], 'per_page'],
]);

it('runs a constant number of queries regardless of the number of entries', function () {
    $owner = freshOwner();
    $users = User::factory()->count(3)->memberOf($owner->activeTenant())->create();
    Activity::withoutTenancy()->delete();

    $seed = function (int $count) use ($users) {
        foreach (range(1, $count) as $i) {
            logActivity('users', 'updated', $users[$i % 3], $users[($i + 1) % 3]);
        }
    };

    $countQueries = function () use ($owner): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($owner, 'web')->fromSpa()->getJson('/api/activity?per_page=100')->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $seed(3);
    $withThree = $countQueries();

    $seed(12);
    $withFifteen = $countQueries();

    expect($withFifteen)->toBe($withThree);
});

it('never shows entries of another company or without a company', function () {
    $owner = freshOwner();
    $outsider = User::factory()->memberOf(Tenant::factory()->create())->create();
    Activity::withoutTenancy()->delete();

    $visible = logActivity('auth', 'login', $owner);
    logActivity('auth', 'login', $outsider);
    logActivity('auth', 'login_failed');

    $this->actingAs($owner, 'web')
        ->fromSpa()
        ->getJson('/api/activity')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$visible->id]);
});

<?php

use App\Models\Tenant;
use App\Tenancy\CurrentTenant;
use App\Tenancy\Exceptions\NoCurrentTenant;
use App\Tenancy\Exceptions\TenantMismatch;
use Tests\Fixtures\Models\Note;

beforeEach(function () {
    [$this->ours, $this->theirs] = Tenant::factory()->count(2)->create()->all();
    $this->ourNote = inTenant($this->ours, fn () => Note::create(['body' => 'Ours']));
    $this->theirNote = inTenant($this->theirs, fn () => Note::create(['body' => 'Theirs']));
});

it('fills in the current tenant when creating', function () {
    expect($this->ourNote->tenant_id)->toBe($this->ours->id)
        ->and($this->ourNote->tenant->is($this->ours))->toBeTrue();
});

it('refuses to query or create without a current tenant', function (Closure $action) {
    expect($action)->toThrow(NoCurrentTenant::class);
})->with([
    'list' => [fn () => Note::all()],
    'find' => [fn () => Note::find(1)],
    'mass update' => [fn () => Note::query()->update(['body' => 'x'])],
    'mass delete' => [fn () => Note::query()->delete()],
    'create' => [fn () => Note::create(['body' => 'x'])],
]);

it('sees every tenant only through withoutTenancy()', function () {
    expect(Note::withoutTenancy()->orderBy('id')->pluck('body')->all())->toBe(['Ours', 'Theirs'])
        ->and(inTenant($this->ours, fn () => Note::pluck('body')->all()))->toBe(['Ours']);
});

it('keeps mass updates and deletes inside the tenant', function () {
    inTenant($this->ours, function () {
        Note::query()->update(['body' => 'Updated']);
        Note::query()->delete();
    });

    expect(Note::withoutTenancy()->pluck('body')->all())->toBe(['Theirs']);
});

it('refuses to write a record of another tenant', function (Closure $write) {
    expect(fn () => inTenant($this->ours, fn () => $write($this->theirNote, $this->theirs)))
        ->toThrow(TenantMismatch::class);

    expect(Note::withoutTenancy()->findOrFail($this->theirNote->id)->body)->toBe('Theirs');
})->with([
    'update' => [fn (Note $note) => $note->update(['body' => 'x'])],
    'delete' => [fn (Note $note) => $note->delete()],
    'create with a foreign id' => [fn (Note $note, Tenant $theirs) => (new Note)->forceFill(['body' => 'x', 'tenant_id' => $theirs->id])->save()],
]);

it('never moves a record to another tenant', function () {
    $this->ourNote->tenant_id = $this->theirs->id;

    expect(fn () => $this->ourNote->save())->toThrow(TenantMismatch::class);
});

it('ignores a mass-assigned tenant_id', function () {
    $note = inTenant($this->ours, fn () => Note::create(['body' => 'x', 'tenant_id' => $this->theirs->id]));

    expect($note->tenant_id)->toBe($this->ours->id);
});

it('restores the previous tenant after run(), even when it throws', function () {
    $current = app(CurrentTenant::class);
    $current->set($this->ours);

    $current->run($this->theirs, fn () => expect($current->id())->toBe($this->theirs->id));
    expect($current->id())->toBe($this->ours->id);

    rescue(fn () => $current->run($this->theirs, fn () => throw new RuntimeException), report: false);
    expect($current->id())->toBe($this->ours->id);
});

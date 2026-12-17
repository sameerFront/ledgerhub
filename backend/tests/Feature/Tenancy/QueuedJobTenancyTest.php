<?php

use App\Models\Tenant;
use App\Tenancy\CurrentTenant;
use App\Tenancy\Exceptions\NoCurrentTenant;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Fixtures\Jobs\RecordVisibleNotes;
use Tests\Fixtures\Models\Note;

beforeEach(function () {
    // A real worker: the sync driver would simply inherit the caller's tenant.
    config(['queue.default' => 'database']);

    [$this->ours, $this->theirs] = Tenant::factory()->count(2)->create()->all();
    $this->ourNote = inTenant($this->ours, fn () => Note::create(['body' => 'Ours']));
    $this->theirNote = inTenant($this->theirs, fn () => Note::create(['body' => 'Theirs']));
});

function dispatchIn(Tenant $tenant, Note $note): void
{
    // A block, not an arrow function: see CurrentTenant::run().
    inTenant($tenant, function () use ($note): void {
        RecordVisibleNotes::dispatch($note);
    });
}

function workOnce(): void
{
    Artisan::call('queue:work', ['connection' => 'database', '--once' => true, '--tries' => 1, '--sleep' => 0]);
}

it('runs a job in the tenant that dispatched it', function () {
    dispatchIn($this->ours, $this->ourNote);
    dispatchIn($this->theirs, $this->theirNote);

    workOnce();
    expect(Cache::get('visible-notes'))->toBe(['carried' => 'Ours', 'all' => ['Ours']]);

    workOnce();
    expect(Cache::get('visible-notes'))->toBe(['carried' => 'Theirs', 'all' => ['Theirs']]);
});

it('reloads tenant-owned relations of the models a job carries', function () {
    $reply = inTenant($this->ours, fn () => Note::create(['body' => 'Reply', 'parent_id' => $this->ourNote->id])->load('parent'));
    dispatchIn($this->ours, $reply);

    workOnce();

    expect(Cache::get('visible-notes')['carried'])->toBe('Reply')
        ->and(DB::table('failed_jobs')->count())->toBe(0);
});

it('fails a job that needs a tenant but was dispatched without one', function () {
    RecordVisibleNotes::dispatch($this->ourNote);
    app(CurrentTenant::class)->set($this->theirs); // left over from an earlier job

    workOnce();

    expect(Cache::get('visible-notes'))->toBeNull()
        ->and(DB::table('failed_jobs')->sole()->exception)->toContain(NoCurrentTenant::class);
});

it('fails a job whose tenant was deleted', function () {
    dispatchIn($this->ours, $this->ourNote);
    $this->ours->delete();

    workOnce();

    expect(Cache::get('visible-notes'))->toBeNull()
        ->and(DB::table('failed_jobs')->count())->toBe(1);
});

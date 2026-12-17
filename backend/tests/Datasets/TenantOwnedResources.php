<?php

use Illuminate\Support\Facades\Route;
use Tests\Fixtures\Models\Note;

/**
 * Every tenant-owned API resource, tested for isolation in
 * tests/Feature/Tenancy/IsolationTest.php. Add one line per new resource:
 *
 * - uri:     collection URI (records live at {uri}/{id})
 * - create:  creates a record in the current tenant
 * - payload: valid body for PUT {uri}/{id}
 * - routes:  (optional) registers routes that only exist in tests
 */
dataset('tenant-owned resources', [
    'notes (test fixture)' => [[
        'uri' => '/api/test-notes',
        'create' => fn () => Note::create(['body' => 'Original']),
        'payload' => ['body' => 'Changed'],
        'routes' => function () {
            Route::middleware(['api', 'auth:sanctum', 'tenant'])->prefix('api')->group(function () {
                Route::get('/test-notes', fn () => ['data' => Note::all()]);
                Route::get('/test-notes/{note}', fn (Note $note) => ['data' => $note]);
                Route::put('/test-notes/{note}', function (Note $note) {
                    $note->update(request()->only('body'));

                    return ['data' => $note];
                });
                Route::delete('/test-notes/{note}', function (Note $note) {
                    $note->delete();

                    return response()->noContent();
                });
            });
        },
    ]],
]);

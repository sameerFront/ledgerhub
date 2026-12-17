<?php

use App\Models\Activity;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/** Tables with a tenant_id that must not be tenant-scoped, and why. */
const UNSCOPED_TABLES = [
    'tenant_user', // decides which companies a user may enter
    'test_notes', // test fixture, its model lives in tests/
];

it('scopes every table that has a tenant_id', function () {
    $scopedTables = collect(File::files(app_path('Models')))
        ->map(fn (SplFileInfo $file) => 'App\\Models\\'.$file->getBasename('.php'))
        ->filter(fn (string $class) => is_subclass_of($class, Model::class)
            && in_array(BelongsToTenant::class, class_uses_recursive($class), true))
        ->map(fn (string $class) => (new $class)->getTable());

    $tenantTables = collect(Schema::getTableListing(Schema::getCurrentSchemaName(), schemaQualified: false))
        ->filter(fn (string $table) => Schema::hasColumn($table, 'tenant_id'));

    expect($tenantTables)->toContain('activity_log')
        ->and($tenantTables->diff($scopedTables)->diff(UNSCOPED_TABLES)->values()->all())->toBe([]);
});

it('uses the tenant-aware activity model', function () {
    expect(config('activitylog.activity_model'))->toBe(Activity::class);
});

it('only bypasses tenancy through withoutTenancy()', function () {
    $offenders = collect(File::allFiles(app_path()))
        ->reject(fn (SplFileInfo $file) => $file->getFilename() === 'BelongsToTenant.php')
        ->filter(fn (SplFileInfo $file) => preg_match(
            '/withoutGlobalScopes?\(|newQueryWithoutScopes?\(|Spatie\\\\Activitylog\\\\Models\\\\Activity;/',
            File::get($file->getPathname()),
        ) === 1)
        ->map(fn (SplFileInfo $file) => $file->getRelativePathname())
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});

<?php

use App\Enums\Permission;
use App\Http\Controllers\Api\MyTenantsController;
use App\Http\Controllers\Api\TenantController;
use Illuminate\Support\Facades\Route;

// Not behind "tenant": this is how a user without a current company gets one.
Route::middleware('auth:sanctum')->controller(MyTenantsController::class)->group(function () {
    Route::get('/tenants', 'index')->name('tenants.index');
    Route::post('/tenants/{tenant}/switch', 'switch')->whereNumber('tenant')->name('tenants.switch');
});

Route::middleware(['auth:sanctum', 'tenant'])
    ->prefix('tenant')
    ->name('tenant.')
    ->controller(TenantController::class)
    ->group(function () {
        Route::get('/', 'show')->name('show');

        Route::middleware('can:'.Permission::TenantUpdate->value)->group(function () {
            Route::put('/', 'update')->name('update');
            Route::post('/logo', 'updateLogo')->name('logo.update');
            Route::delete('/logo', 'destroyLogo')->name('logo.destroy');
        });
    });

<?php

namespace App\Http\Controllers\Api;

use App\Actions\Tenancy\DeleteTenantLogo;
use App\Actions\Tenancy\UpdateTenantLogo;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenancy\UpdateTenantLogoRequest;
use App\Http\Requests\Tenancy\UpdateTenantRequest;
use App\Http\Resources\TenantResource;
use App\Tenancy\CurrentTenant;
use Illuminate\Http\UploadedFile;

/**
 * Settings of the current company.
 */
class TenantController extends Controller
{
    public function __construct(private readonly CurrentTenant $currentTenant) {}

    public function show(): TenantResource
    {
        return TenantResource::make($this->currentTenant->getOrFail());
    }

    public function update(UpdateTenantRequest $request): TenantResource
    {
        $tenant = $this->currentTenant->getOrFail();
        $tenant->update($request->validated());

        return TenantResource::make($tenant);
    }

    public function updateLogo(UpdateTenantLogoRequest $request, UpdateTenantLogo $updateLogo): TenantResource
    {
        /** @var UploadedFile $logo */
        $logo = $request->file('logo');

        return TenantResource::make($updateLogo->handle($this->currentTenant->getOrFail(), $logo));
    }

    public function destroyLogo(DeleteTenantLogo $deleteLogo): TenantResource
    {
        return TenantResource::make($deleteLogo->handle($this->currentTenant->getOrFail()));
    }
}

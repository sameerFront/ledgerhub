<?php

namespace App\Actions\Tenancy;

use App\Models\Tenant;
use Illuminate\Support\Facades\Storage;

class DeleteTenantLogo
{
    public function handle(Tenant $tenant): Tenant
    {
        $path = $tenant->logo_path;

        if ($path !== null) {
            $tenant->logo_path = null;
            $tenant->save();

            Storage::disk(UpdateTenantLogo::DISK)->delete($path);
        }

        return $tenant;
    }
}

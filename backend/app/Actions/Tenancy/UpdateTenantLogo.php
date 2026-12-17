<?php

namespace App\Actions\Tenancy;

use App\Models\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class UpdateTenantLogo
{
    public const DIRECTORY = 'logos';

    public const DISK = 'public';

    /**
     * Store the image under a random name and replace the previous logo.
     */
    public function handle(Tenant $tenant, UploadedFile $file): Tenant
    {
        $path = $file->store(self::DIRECTORY, self::DISK);

        if ($path === false) {
            throw new RuntimeException('The logo could not be stored.');
        }

        $previous = $tenant->logo_path;

        $tenant->logo_path = $path;
        $tenant->save();

        // Only remove the old file once the new path is persisted.
        if ($previous !== null) {
            Storage::disk(self::DISK)->delete($previous);
        }

        return $tenant;
    }
}

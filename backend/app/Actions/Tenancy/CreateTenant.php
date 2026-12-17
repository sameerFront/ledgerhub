<?php

namespace App\Actions\Tenancy;

use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateTenant
{
    /**
     * Create a company owned by the user and make it their current one.
     *
     * @param  array{name: string, currency?: string, tax_rate?: int}  $data
     */
    public function handle(User $owner, array $data): Tenant
    {
        return DB::transaction(function () use ($owner, $data): Tenant {
            $tenant = new Tenant($data);
            $tenant->slug = $this->uniqueSlug($data['name']);
            $tenant->save();

            $owner->tenants()->attach($tenant, ['role' => TenantRole::Owner]);
            $owner->switchTo($tenant);

            return $tenant;
        });
    }

    private function uniqueSlug(string $name): string
    {
        // Names without any transliterable character (e.g. emoji) have no slug.
        $slug = Str::limit(Str::slug($name), 80, '') ?: 'company';

        return Tenant::query()->where('slug', $slug)->exists()
            ? $slug.'-'.Str::lower(Str::random(8))
            : $slug;
    }
}

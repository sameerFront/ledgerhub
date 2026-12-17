<?php

namespace App\Http\Resources;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A company as seen by one of its members: load it through User::tenants(), so
 * that `role` is the role of that member.
 *
 * @mixin Tenant
 */
class TenantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'currency' => $this->currency,
            'tax_rate' => $this->tax_rate,
            'logo_url' => $this->logo_url,
            'role' => $this->membership?->role,
        ];
    }
}

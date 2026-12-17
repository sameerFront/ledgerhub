<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TenantResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The companies the signed-in user belongs to.
 */
class MyTenantsController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return TenantResource::collection($this->user($request)->tenants()->orderBy('name')->get());
    }

    /**
     * Returns the user, because their permissions change with the company.
     * Looked up among their own companies: any other id is a 404.
     */
    public function switch(Request $request, int $tenant): UserResource
    {
        $user = $this->user($request);
        $user->switchTo($user->tenants()->findOrFail($tenant));

        return UserResource::make($user);
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}

<?php

namespace App\Tenancy;

use App\Models\Tenant;
use App\Tenancy\Exceptions\NoCurrentTenant;

/**
 * The company this request, job or command works for.
 *
 * Bound as a scoped singleton, so it never outlives a request or a queued job.
 */
class CurrentTenant
{
    private ?Tenant $tenant = null;

    public function set(Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function forget(): void
    {
        $this->tenant = null;
    }

    public function get(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    /**
     * @throws NoCurrentTenant
     */
    public function getOrFail(): Tenant
    {
        return $this->tenant ?? throw new NoCurrentTenant;
    }

    /**
     * Run the callback inside another tenant, then go back to the previous one.
     *
     * Don't return a job's dispatch() from the callback (as `fn () => Job::dispatch()`
     * does): it is only sent once the returned object is destroyed, after run().
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function run(Tenant $tenant, callable $callback): mixed
    {
        $previous = $this->tenant;
        $this->tenant = $tenant;

        try {
            return $callback();
        } finally {
            $this->tenant = $previous;
        }
    }
}

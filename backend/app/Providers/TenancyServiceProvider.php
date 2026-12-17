<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\CurrentTenant;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CurrentTenant::class);
    }

    public function boot(): void
    {
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $user->hasPermission($permission));
        }

        $this->runJobsInTheirTenant();
    }

    /**
     * Every queued job, mail and notification remembers the tenant it was
     * dispatched in, so no job class can forget to. It is restored on
     * JobProcessing rather than in a job middleware: Laravel reloads the models
     * a job carries, and their loaded relations, before its middleware runs, and
     * the relation queries are tenant-scoped.
     */
    private function runJobsInTheirTenant(): void
    {
        Queue::createPayloadUsing(fn (): array => ['tenant_id' => app(CurrentTenant::class)->id()]);

        Event::listen(function (JobProcessing $event): void {
            $currentTenant = app(CurrentTenant::class);
            $tenantId = $event->job->payload()['tenant_id'] ?? null;

            if ($tenantId === $currentTenant->id()) {
                return;
            }

            $tenant = $tenantId === null ? null : Tenant::query()->find($tenantId);

            // A deleted tenant leaves none set, so the job fails closed.
            $tenant === null ? $currentTenant->forget() : $currentTenant->set($tenant);
        });
    }
}

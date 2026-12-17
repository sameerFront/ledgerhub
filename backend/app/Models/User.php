<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\TenantRole;
use App\Notifications\Auth\QueuedResetPassword;
use App\Notifications\Auth\QueuedVerifyEmail;
use App\Tenancy\CurrentTenant;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Users are soft deleted: the row (and its audit trail) is kept, while the
 * default scope hides it from the auth provider, so a deleted user can't log
 * in and any session they still hold resolves to a guest (401).
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property int|null $current_tenant_id
 * @property string|null $avatar_path
 * @property-read string|null $avatar_url
 * @property-read Collection<int, Tenant> $tenants
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable, SoftDeletes;

    /**
     * Auth emails go through the queue so requests don't wait on the mail server.
     * The worker doesn't see the request, so the locale negotiated for it
     * (SetLocale middleware) is stored on the notification.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify((new QueuedVerifyEmail)->locale(App::getLocale()));
    }

    /**
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify((new QueuedResetPassword($token))->locale(App::getLocale()));
    }

    /**
     * Companies the user belongs to, each with its `membership` (role).
     *
     * @return BelongsToMany<Tenant, $this, Membership, 'membership'>
     */
    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class)
            ->using(Membership::class)
            ->as('membership')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * The company the user is working in, or null when none was chosen or they
     * are no longer a member of it: current_tenant_id alone proves nothing.
     */
    public function activeTenant(): ?Tenant
    {
        return $this->tenants->firstWhere('id', $this->current_tenant_id);
    }

    /**
     * Callers must check membership first (or have just created it).
     */
    public function switchTo(Tenant $tenant): void
    {
        $this->current_tenant_id = $tenant->id;
        $this->save();
        $this->unsetRelation('tenants');
    }

    public function roleIn(Tenant $tenant): ?TenantRole
    {
        return $this->tenants->firstWhere('id', $tenant->id)?->membership?->role;
    }

    /**
     * Whether the user's role in the current tenant grants the permission.
     * Backs the Gate, so `can:…` middleware and policies can rely on it.
     */
    public function hasPermission(Permission $permission): bool
    {
        $tenant = app(CurrentTenant::class)->get();

        return $tenant !== null && ($this->roleIn($tenant)?->allows($permission) ?? false);
    }

    /**
     * Audit trail for profile changes (created / updated / deleted, log "users").
     * Only an explicit allow-list is logged, so secrets such as the password
     * hash or remember token can never end up in the activity log.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('users')
            ->logOnly(['name', 'email', 'email_verified_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Public URL of the avatar stored on the "public" disk, if any.
     *
     * @return Attribute<string|null, never>
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => $this->avatar_path !== null
                ? Storage::disk('public')->url($this->avatar_path)
                : null,
        );
    }
}

<?php

namespace Database\Seeders;

use App\Actions\Tenancy\CreateTenant;
use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Demo accounts (password: "password").
     */
    public const DEMO_USERS = [
        ['name' => 'Omar Hassan', 'email' => 'owner@example.com'],
        ['name' => 'Lina Karim', 'email' => 'accountant@example.com'],
        ['name' => 'Sam Carter', 'email' => 'viewer@example.com'],
    ];

    /**
     * Demo companies. The first member creates the company, so is its Owner;
     * roles differ per company on purpose, to show that they belong to it.
     */
    public const DEMO_TENANTS = [
        [
            'name' => 'Baghdad Trading Co.',
            'currency' => 'IQD',
            'tax_rate' => 0,
            'members' => [
                'owner@example.com' => TenantRole::Owner,
                'accountant@example.com' => TenantRole::Accountant,
                'viewer@example.com' => TenantRole::Viewer,
            ],
        ],
        [
            'name' => 'Acme Studio',
            'currency' => 'USD',
            'tax_rate' => 825,
            'members' => [
                'accountant@example.com' => TenantRole::Owner,
                'owner@example.com' => TenantRole::Viewer,
            ],
        ],
    ];

    public function run(CreateTenant $createTenant): void
    {
        foreach (self::DEMO_USERS as $demo) {
            User::firstOrCreate(
                ['email' => $demo['email']],
                ['name' => $demo['name'], 'password' => 'password', 'email_verified_at' => now()],
            );
        }

        foreach (self::DEMO_TENANTS as $demo) {
            if (Tenant::query()->where('name', $demo['name'])->exists()) {
                continue;
            }

            $members = User::query()->whereIn('email', array_keys($demo['members']))->get()->keyBy('email');

            $tenant = $createTenant->handle($members[array_key_first($demo['members'])], [
                'name' => $demo['name'],
                'currency' => $demo['currency'],
                'tax_rate' => $demo['tax_rate'],
            ]);

            foreach ($demo['members'] as $email => $role) {
                $tenant->users()->syncWithoutDetaching([$members[$email]->id => ['role' => $role]]);
            }
        }

        // Everyone starts in the first company.
        $first = Tenant::query()->where('name', self::DEMO_TENANTS[0]['name'])->firstOrFail();
        User::query()->whereIn('email', array_column(self::DEMO_USERS, 'email'))->get()
            ->each(fn (User $user) => $user->switchTo($first));
    }
}

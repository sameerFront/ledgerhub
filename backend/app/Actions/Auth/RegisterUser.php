<?php

namespace App\Actions\Auth;

use App\Actions\Tenancy\CreateTenant;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;

class RegisterUser
{
    public function __construct(private readonly CreateTenant $createTenant) {}

    /**
     * Create the user together with the company they own.
     *
     * @param  array{name: string, company_name: string, email: string, password: string}  $data
     */
    public function handle(array $data): User
    {
        $user = DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $this->createTenant->handle($user, ['name' => $data['company_name']]);

            return $user;
        });

        // The verification email hooks into this event.
        event(new Registered($user));

        return $user;
    }
}

<?php

namespace Modules\Core\Console\Users;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Modules\Core\Models\Permission;
use Modules\Core\Models\Role;

use function Laravel\Prompts\multiselect;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('core:users.create')]
#[Description('Create a user')]
class CreateUserCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $firstName = text('First Name');
        $lastName = text('Last Name');
        $username = text('Username', required: true);
        $email = text('Email', required: true);
        $password = password('Password');

        $roles = multiselect('Roles', Role::all()->pluck('name', 'id'));
        $permissions = multiselect('Permissions', Permission::all()->pluck('name', 'id'));

        $user = userModel()->create([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'username' => $username,
            'email' => $email,
            'password' => $password,
        ]);

        $user->roles()->attach($roles);
        $user->permissions()->attach($permissions);

        $this->info('User created successfully');
    }
}

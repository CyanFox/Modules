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

#[Signature('core:users.update {username}')]
#[Description('Update a user')]
class UpdateUserCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $user = userModel()->where('username', $this->argument('username'))->firstOrFail();

        $firstName = text('First Name', default: $user->first_name);
        $lastName = text('Last Name', default: $user->last_name);
        $username = text('Username', default: $user->username);
        $email = text('Email', default: $user->email);
        $password = password('Password', hint: 'Leave blank to keep current password');
        $roles = multiselect('Roles', Role::all()->pluck('name', 'id'), $user->roles->pluck('id'));
        $permissions = multiselect('Permissions', Permission::all()->pluck('name', 'id'), $user->permissions->pluck('id'));

        $user->update([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'username' => $username,
            'email' => $email,
        ]);

        if ($password) {
            $user->update(['password' => $password]);
        }

        $user->roles()->sync($roles);
        $user->permissions()->sync($permissions);

        $this->info('User updated successfully');
    }
}

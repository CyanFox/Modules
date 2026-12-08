<?php

namespace Modules\Core\Console\Roles;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Modules\Core\Models\Permission;
use Modules\Core\Models\Role;

use function Laravel\Prompts\multiselect;
use function Laravel\Prompts\text;

#[Signature('core:roles.create')]
#[Description('Create a new role')]
class CreateRoleCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $name = text('Name');
        $guardName = text('Guard Name', default: 'web');
        $permissions = multiselect('Permissions', Permission::all()->pluck('name', 'id'));

        $role = Role::create([
            'name' => $name,
            'guard_name' => $guardName,
        ]);

        $role->syncPermissions($permissions);

        $this->info('Role created successfully');
    }
}

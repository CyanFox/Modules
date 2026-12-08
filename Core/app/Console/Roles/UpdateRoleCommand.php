<?php

namespace Modules\Core\Console\Roles;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Modules\Core\Models\Permission;
use Modules\Core\Models\Role;

use function Laravel\Prompts\multiselect;
use function Laravel\Prompts\text;

#[Signature('core:roles.update {name}')]
#[Description('Update a role')]
class UpdateRoleCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $role = Role::where('name', $this->argument('name'))->firstOrFail();

        $name = text('Name', default: $role->name);
        $guardName = text('Guard Name', default: $role->guard_name);
        $permissions = multiselect('Permissions', Permission::all()->pluck('name', 'id'), default: $role->permissions->pluck('id')->toArray());

        $role->update([
            'name' => $name,
            'guard_name' => $guardName,
        ]);

        $role->syncPermissions($permissions);

        $this->info('Role updated successfully');
    }
}

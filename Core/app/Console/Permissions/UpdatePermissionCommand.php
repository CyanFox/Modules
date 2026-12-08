<?php

namespace Modules\Core\Console\Permissions;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Modules\Core\Models\Permission;

use function Laravel\Prompts\text;

#[Signature('core:permissions.update {name}')]
#[Description('Update a permission')]
class UpdatePermissionCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $permission = Permission::where('name', $this->argument('name'))->firstOrFail();

        $name = text('Name', default: $permission->name);
        $guardName = text('Guard Name', default: $permission->guard_name);

        $permission->update([
            'name' => $name,
            'guard_name' => $guardName,
        ]);
        $this->info('Permission updated successfully');
    }
}

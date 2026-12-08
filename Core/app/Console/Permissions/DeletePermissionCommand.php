<?php

namespace Modules\Core\Console\Permissions;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Modules\Core\Models\Permission;

#[Signature('core:permissions.delete {name}')]
#[Description('Delete a permission')]
class DeletePermissionCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $permission = Permission::where('name', $this->argument('name'))->firstOrFail();

        $permission->delete();
        $this->info('Permission deleted successfully');
    }
}

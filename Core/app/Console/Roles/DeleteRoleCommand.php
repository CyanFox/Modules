<?php

namespace Modules\Core\Console\Roles;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Modules\Core\Models\Role;

#[Signature('core:roles.delete {name}')]
#[Description('Delete a role')]
class DeleteRoleCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $role = Role::where('name', $this->argument('name'))->firstOrFail();

        $role->delete();
        $this->info('Role deleted successfully');
    }
}

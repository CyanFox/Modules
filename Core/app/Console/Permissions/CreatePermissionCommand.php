<?php

namespace Modules\Core\Console\Permissions;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Modules\Core\Models\Permission;

use function Laravel\Prompts\text;

#[Signature('core:permissions.create')]
#[Description('Create a new permission')]
class CreatePermissionCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $name = text('Name');
        $guardName = text('Guard Name', default: 'web');

        Permission::create([
            'name' => $name,
            'guard_name' => $guardName,
        ]);

        $this->info('Permission created successfully');
    }
}

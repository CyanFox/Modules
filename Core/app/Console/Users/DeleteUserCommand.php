<?php

namespace Modules\Core\Console\Users;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('core:users.delete {username}')]
#[Description('Delete a user')]
class DeleteUserCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $user = userModel()->where('username', $this->argument('username'))->firstOrFail();
        $user->delete();
        $this->info('User deleted successfully');
    }
}

<?php

namespace Modules\Announcements\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Blade;
use RealZone22\LaraHooks\Facades\LaraHooks;

class AnnouncementsServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Announcements';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'announcements';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    // protected array $commands = [];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [EventServiceProvider::class, RouteServiceProvider::class];

    /**
     * Define module schedules.
     *
     * @param $schedule
     */
    // protected function configureSchedules(Schedule $schedule): void
    // {
    //     $schedule->command('inspire')->hourly();
    // }

    public function boot(): void
    {
        if (!app()->runningInConsole()) {
            LaraHooks::listen(
                's.admin.sidebar.items',
                function () {
                    if (auth()->check() && auth()->user()->can('admin.dashboard')) {
                        return Blade::render('<x-admin::sidebar.item icon="icon-megaphone" route="admin.announcements">' . __('announcements::announcements.tab_title') . '</x-admin::sidebar.item>');
                    }

                    return null;
                },
                15,
            );

            LaraHooks::listen(
                's.dashboard.dashboard',
                function () {
                    return Blade::render('@livewire("announcements::dashboard")');
                },
                15,
            );

            app()->booted(function () {
                app('spotlight')->addItem([
                    'title' => 'announcements::announcements.tab_title',
                    'icon' => 'icon-megaphone',
                    'url' => route('admin.announcements'),
                    'permissions' => 'admin.announcements',
                    'module' => modules()->getModule('Announcements')->getName(),
                ]);
            });
        }

        parent::boot();
    }
}

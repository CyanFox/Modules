<?php

use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;
use Masmerise\Toaster\Toaster;
use Modules\Announcements\Models\Announcement;

new class extends Component
{
    use WithFileUploads;

    public $title;

    public $icon = 'megaphone';

    public $color = 'info';

    public $description;

    public $dismissible = false;

    public $disabled = false;

    public $files = [];

    public $roles = [];

    public $permissions = [];

    public $users = [];

    public function createAnnouncement()
    {
        $this->validate([
            'title' => 'required',
            'icon' => 'required',
            'color' => 'required|in:primary,secondary,success,danger,warning,info',
            'dismissible' => 'nullable|boolean',
            'disabled' => 'nullable|boolean',
            'files' => 'array',
            'roles' => 'array|exists:roles,id',
            'permissions' => 'array|exists:permissions,id',
            'users' => 'array|exists:users,id',
        ]);

        $announcement = Announcement::create([
            'title' => $this->title,
            'icon' => $this->normalizeIcon(),
            'color' => $this->color,
            'description' => $this->description,
            'dismissible' => $this->dismissible,
            'disabled' => $this->disabled,
        ]);

        foreach ($this->files as $file) {
            $announcement->addMedia($file)->toMediaCollection('files');
        }

        foreach ($this->roles as $roleId) {
            $announcement->access()->create([
                'role_id' => $roleId,
                'announcement_id' => $announcement->id,
            ]);
        }

        foreach ($this->permissions as $permission) {
            $announcement->access()->create([
                'permission_id' => $permission,
                'announcement_id' => $announcement->id,
            ]);
        }

        foreach ($this->users as $user) {
            $announcement->access()->create([
                'user_id' => $user,
                'announcement_id' => $announcement->id,
            ]);
        }

        Toaster::success(__('announcements::announcements.create.notifications.created'));

        $this->redirect(route('admin.announcements'), true);
    }

    private function normalizeIcon(): ?string
    {
        if (! $this->icon) {
            return null;
        }

        if (str_starts_with($this->icon, 'bi') || str_starts_with($this->icon, 'icon-')) {
            return $this->icon;
        }

        return 'icon-'.$this->icon;
    }

    public function render(): View
    {
        return $this->view()
            ->layout('admin::layouts.app', ['breadcrumbs' => [['label' => __('admin::admin.admin'), 'url' => route('admin.dashboard')], ['label' => __('announcements::announcements.tab_title'), 'url' => route('admin.announcements')],
                ['label' => __('announcements::announcements.create.tab_title'), 'last' => true]]])
            ->title(__('announcements::announcements.create.tab_title'));
    }
};

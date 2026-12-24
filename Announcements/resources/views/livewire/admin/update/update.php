<?php

use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;
use Masmerise\Toaster\Toaster;
use Modules\Announcements\Models\Announcement;
use Modules\Core\Traits\WithConfirmation;

new class extends Component
{
    use WithConfirmation, WithFileUploads;

    public $announcementId;

    public $announcement;

    public $title;

    public $icon = 'megaphone';

    public $color = 'info';

    public $description;

    public $dismissible = false;

    public $disabled = false;

    public $files = [];

    public $uploadedFiles = [];

    public $roles = [];

    public $permissions = [];

    public $users = [];

    public function updateAnnouncement()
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

        $this->announcement->update([
            'title' => $this->title,
            'icon' => $this->normalizeIcon(),
            'color' => $this->color,
            'description' => $this->description,
            'dismissible' => $this->dismissible,
            'disabled' => $this->disabled,
        ]);

        foreach ($this->files as $file) {
            $this->announcement->addMedia($file)->toMediaCollection('files');
        }

        $this->announcement->access()->delete();

        foreach ($this->roles as $roleId) {
            $this->announcement->access()->create([
                'role_id' => $roleId,
                'announcement_id' => $this->announcementId,
            ]);
        }

        foreach ($this->permissions as $permission) {
            $this->announcement->access()->create([
                'permission_id' => $permission,
                'announcement_id' => $this->announcementId,
            ]);
        }

        foreach ($this->users as $user) {
            $this->announcement->access()->create([
                'user_id' => $user,
                'announcement_id' => $this->announcementId,
            ]);
        }

        Toaster::success(__('announcements::announcements.update.notifications.updated'));

        $this->redirect(route('admin.announcements'), true);
    }

    public function deleteFile($mediaId, $confirmed = false)
    {
        if ($confirmed) {
            $media = $this->announcement->media()->where('id', $mediaId)->first();

            if (! $media || ! $media->delete()) {
                Toaster::error(__('messages.notifications.something_went_wrong'));

                return;
            }

            Toaster::success(__('announcements::announcements.update.notifications.file_deleted'));

            $this->redirect(url()->previous(), true);

            return;
        }

        $this->dialog()
            ->question(__('announcements::announcements.update.delete_file.title'),
                __('announcements::announcements.update.delete_file.description'))
            ->icon('icon-triangle-alert')
            ->confirm(__('announcements::announcements.update.delete_file.buttons.delete'), 'danger')
            ->method('deleteFile', $mediaId, true)
            ->send();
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

    public function mount()
    {
        $this->announcement = Announcement::find($this->announcementId);
        if (! $this->announcement) {
            abort(404);
        }

        $this->title = $this->announcement->title;
        $this->icon = str_replace('icon-', '', $this->announcement->icon);
        $this->color = $this->announcement->color;
        $this->description = $this->announcement->description;
        $this->dismissible = (bool) $this->announcement->dismissible;
        $this->disabled = (bool) $this->announcement->disabled;

        $this->roles = $this->announcement->access->whereNotNull('role_id')->pluck('role_id')->toArray();
        $this->permissions = $this->announcement->access->whereNotNull('permission_id')->pluck('permission_id')->toArray();
        $this->users = $this->announcement->access->whereNotNull('user_id')->pluck('user_id')->toArray();

        $this->uploadedFiles = $this->announcement->getMedia('files')->map(function ($media) {
            return [
                'id' => $media->id,
                'name' => $media->file_name,
                'size' => formatFileSize($media->size),
            ];
        })->toArray();
    }

    public function render(): View
    {
        return $this->view()
            ->layout('admin::layouts.app', ['breadcrumbs' => [['label' => __('admin::admin.admin'), 'url' => route('admin.dashboard')], ['label' => __('announcements::announcements.tab_title'), 'url' => route('admin.announcements')],
                ['label' => __('announcements::announcements.update.tab_title'), 'last' => true]]])
            ->title(__('announcements::announcements.update.tab_title'));
    }
};

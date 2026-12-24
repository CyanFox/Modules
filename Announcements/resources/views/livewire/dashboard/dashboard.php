<?php

namespace Modules\Announcements\Livewire;

use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Session;
use Livewire\Component;
use Modules\Announcements\Models\Announcement;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

new class extends Component
{
    public $announcements = [];

    public $hasDismissed = false;

    #[Session]
    public $showDismissed = false;

    public function downloadFile($mediaId)
    {
        $media = Media::find($mediaId);

        if (! $media || $media->collection_name !== 'files') {
            return null;
        }

        return response()->download($media->getPath(), $media->file_name);
    }

    public function dismissAnnouncement($announcementId, $dismissed = true)
    {
        $announcement = Announcement::find($announcementId);

        if ($announcement) {
            if (! $dismissed) {
                $announcement->dismissed()->where('user_id', auth()->id())->delete();
            } else {
                $announcement->dismissed()->create([
                    'user_id' => auth()->id(),
                ]);
            }

            $this->redirect(route('dashboard'), true);
        }
    }

    public function toggleShowDismissed()
    {
        $this->showDismissed = ! $this->showDismissed;

        $this->mount();
    }

    public function mount()
    {
        $dismissedWhere = fn (Builder $query) => $query->where('user_id', auth()->id());

        $this->hasDismissed = $this->announcementQuery()
            ->whereHas('dismissed', $dismissedWhere)
            ->exists();

        $query = $this->announcementQuery();

        if (! $this->showDismissed) {
            $query->whereDoesntHave('dismissed', $dismissedWhere);
        }

        $this->announcements = $query
            ->with(['access', 'media', 'dismissed'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    private function announcementQuery(): Builder
    {
        return Announcement::query()
            ->where('disabled', false)
            ->where(function ($query) {
                $query->whereHas('access', function ($q) {
                    $q->where(function ($subquery) {
                        $subquery->where('user_id', auth()->id())
                            ->orWhereIn('role_id', auth()->user()->roles->pluck('id'))
                            ->orWhereIn('permission_id', auth()->user()->permissions->pluck('id'));
                    });
                })->orWhereDoesntHave('access');
            });
    }
};

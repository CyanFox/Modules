<?php

namespace Modules\Announcements\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * @mixin IdeHelperAnnouncement
 */
class Announcement extends Model implements HasMedia
{
    use LogsActivity, InteractsWithMedia;

    protected $fillable = [
        'title',
        'icon',
        'color',
        'description',
        'dismissible',
        'disabled',
    ];

    public function access(): HasMany
    {
        return $this->hasMany(AnnouncementAccess::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('files');
    }

    public function dismissed(): HasMany
    {
        return $this->hasMany(DismissedAnnouncement::class);
    }

    public function getDisplayName()
    {
        return $this->title;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->setDescriptionForEvent(function ($eventName) {
                return 'announcement_'.$eventName;
            });
    }
}

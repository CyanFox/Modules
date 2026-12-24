<?php

namespace Modules\Announcements\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Core\Models\Permission;
use Modules\Core\Models\Role;

/**
 * @mixin IdeHelperAnnouncementAccess
 */
class AnnouncementAccess extends Model
{
    protected $table = 'announcement_access';

    protected $fillable = [
        'announcement_id',
        'role_id',
        'permission_id',
        'user_id',
    ];

    public function announcement()
    {
        return $this->belongsTo(Announcement::class);
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function permission()
    {
        return $this->belongsTo(Permission::class, 'permission_id');
    }

    public function user()
    {
        return $this->belongsTo(userModel(), 'user_id');
    }
}

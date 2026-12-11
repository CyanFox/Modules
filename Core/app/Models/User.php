<?php

declare(strict_types=1);

namespace Modules\Core\Models;

use Eloquent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Lab404\Impersonate\Models\Impersonate;
use Laravel\Sanctum\HasApiTokens;
use Modules\Core\Events\Users\UserCreatedEvent;
use Spatie\Activitylog\Models\Activity;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\LaravelPasskeys\Models\Concerns\HasPasskeys;
use Spatie\LaravelPasskeys\Models\Concerns\InteractsWithPasskeys;
use Spatie\LaravelPasskeys\Models\Passkey;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;
use Tether\Core\Mutation\Mutation;
use Tether\Server\Traits\Syncable;

/**
 * @property int $id
 * @property string|null $first_name
 * @property string|null $last_name
 * @property string $username
 * @property string $email
 * @property string|null $password
 * @property string $theme
 * @property string $language
 * @property bool $disabled
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read int|null $activities_as_subject_count
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read Collection<int, Passkey> $passkeys
 * @property-read int|null $passkeys_count
 * @property-read Collection<int, Permission> $permissions
 * @property-read int|null $permissions_count
 * @property-read Collection<int, Role> $roles
 * @property-read int|null $roles_count
 * @property-read Collection<int, Permission> $teams
 * @property-read int|null $teams_count
 *
 * @method static Builder<static>|User newModelQuery()
 * @method static Builder<static>|User newQuery()
 * @method static Builder<static>|User permission($permissions, bool $without = false)
 * @method static Builder<static>|User query()
 * @method static Builder<static>|User role($roles, ?string $guard = null, bool $without = false)
 * @method static Builder<static>|User team($teams, bool $without = false)
 * @method static Builder<static>|User whereCreatedAt($value)
 * @method static Builder<static>|User whereDisabled($value)
 * @method static Builder<static>|User whereEmail($value)
 * @method static Builder<static>|User whereFirstName($value)
 * @method static Builder<static>|User whereId($value)
 * @method static Builder<static>|User whereLanguage($value)
 * @method static Builder<static>|User whereLastName($value)
 * @method static Builder<static>|User wherePassword($value)
 * @method static Builder<static>|User whereRememberToken($value)
 * @method static Builder<static>|User whereTheme($value)
 * @method static Builder<static>|User whereUpdatedAt($value)
 * @method static Builder<static>|User whereUsername($value)
 * @method static Builder<static>|User withoutPermission($permissions)
 * @method static Builder<static>|User withoutRole($roles, ?string $guard = null)
 * @method static Builder<static>|User withoutTeam($teams)
 *
 * @property-read MediaCollection<int, Media> $media
 * @property-read int|null $media_count
 * @property-read Collection<int, Session> $sessions
 * @property-read int|null $sessions_count
 * @property-read Collection<int, PersonalAccessToken> $tokens
 * @property-read int|null $tokens_count
 * @property-read Collection<int, UserSetting> $userSettings
 * @property-read int|null $user_settings_count
 *
 * @mixin Eloquent
 * @mixin IdeHelperUser
 */
class User extends Authenticatable implements HasMedia, HasPasskeys
{
    use HasApiTokens, HasRoles, Impersonate, InteractsWithMedia, InteractsWithPasskeys, LogsActivity, Notifiable, Syncable;

    protected array $syncableExcept = ['password', 'remember_token'];

    protected $fillable = [
        'first_name',
        'last_name',
        'username',
        'email',
        'password',
        'theme',
        'language',
        'disabled',
        'last_activity',
    ];

    protected $casts = [
        'disabled' => 'boolean',
        'password' => 'hashed',
        'last_activity' => 'datetime',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }

    public function userSettings(): HasMany
    {
        return $this->hasMany(UserSetting::class);
    }

    /**
     * The user's personal access tokens (using the project's token model).
     *
     * @return MorphMany<PersonalAccessToken, $this>
     */
    public function tokens(): MorphMany
    {
        return $this->morphMany(PersonalAccessToken::class, 'tokenable');
    }

    public function getPasskeyDisplayName(): string
    {
        return $this->getDisplayName();
    }

    public function canImpersonate()
    {
        return $this->can('core.impersonate');
    }

    public function canBeImpersonated()
    {
        return $this->can('core.impersonate.immune');
    }

    public static function tetherScope(Builder $query, string $clientId, Request $request): Builder
    {
        return $query->where('id', $request->user()->id);
    }

    public static function tetherPushAuthorize(Mutation $mutation, ?Model $record, Request $request): bool
    {
        return $record !== null && $record->is($request->user());
    }

    public function getDisplayName(): string
    {
        if ($this->first_name || $this->last_name) {
            return $this->first_name.' '.$this->last_name;
        }

        return $this->username;
    }

    public function getAvatar()
    {
        if (userSettings('core.custom_avatar_url', $this->id)) {
            return e(userSettings('core.custom_avatar_url', $this->id));
        }

        if ($this->hasMedia('avatar')) {
            return $this->getFirstMediaUrl('avatar', 'avatar');
        }

        $placeholders = [
            '{email}' => $this->email,
            '{email_md5}' => md5($this->email),
            '{username}' => $this->username,
            '{first_name}' => $this->first_name,
            '{last_name}' => $this->last_name,
        ];

        return str_replace(array_keys($placeholders), array_values($placeholders), settings('core.default_avatar_url'));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logExcept($this->hidden)
            ->dontLogIfAttributesChangedOnly(['updated_at', 'last_activity'])
            ->setDescriptionForEvent(function ($eventName) {
                if (array_keys($this->getChanges()) === ['password']) {
                    return 'user.password.'.$eventName;
                }

                return 'user.'.$eventName;
            });
    }

    protected static function boot()
    {
        parent::boot();

        static::created(function (User $user): void {
            UserCreatedEvent::dispatch($user);
        });
    }
}
